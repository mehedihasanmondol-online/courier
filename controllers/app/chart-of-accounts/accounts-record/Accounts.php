<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 4:58 PM
 */

class Accounts
{
    public $model;
    public $assistant;

    use \App\Accounts\Model\AccountsTrait;

    public function __construct($connector=null)
    {
        $this->model = new App\Accounts\Model\Accounts();
        $this->assistant = new CommonAssistant($connector);
    }



    public function create(){
        //save accounts
        $this->assistant->crud->creator("accounts",$this->assistant->crud->prepare_insert_data($this->model,$this));

        $this->id = $this->assistant->crud->last_insert_id();
    }
    public function get_branch_item_source_ids_by_date($start_date,$end_date){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsServiceIdView());
        $sql = "where  DATE(accounts.time)>=:start_date and DATE(accounts.time)<=:end_date  and accounts.service_id like :source_id group by accounts.service_id";
        $sql_data = array(
            ":start_date" => $start_date,
            ":end_date" => $end_date,
            ":source_id" => (new IdInformation())->id_type('branch_item')."%",
        );
        $source_ids = array();
        foreach ($this->assistant->crud->retriever("accounts",$columns,$sql,$sql_data,true) as $item){
            $source_ids[] = $item['service_id'];
        }
        return $source_ids;
    }


    public function get_document_accounts($document_id,$business_type_id=null){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsDocumentView());
        $sql = "left join accounts_heads on accounts_heads.id = accounts.account_id 
        where document_id = :document_id ";
        $data = array(
            ":document_id" => $document_id,
        );

        if ($business_type_id){
            $sql .= " and accounts_heads.business_type_id = :business_type_id ";
            $data[':business_type_id'] = $business_type_id;
        }
        return $this->assistant->crud->retriever("accounts",$columns,$sql,$data,true);
    }

    public function get_accounts($account_id,$transaction_method,$additional_service_id,$branch_id="",$user_id=""){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsView());
        $sql = " 
        where account_id = :account_id and transaction_method = :transaction_method  and additional_service_id = :additional_service_id  ";
        $data = array(
            ":account_id" => $account_id,
            ":transaction_method" => $transaction_method,
            ":additional_service_id" => $additional_service_id,
        );

        if ($branch_id){
            $sql .= " and branch_id = :branch_id ";
            $data[':branch_id'] = $branch_id;
        }
        if ($user_id){
            $sql .= " and user_id = :user_id ";
            $data[':user_id'] = $user_id;
        }

        return $this->assistant->crud->retriever("accounts",$columns,$sql,$data,true);
    }


    public function get_report_accounts($account_ids,$branch_ids,$user_ids,$service_ids,$transaction_method,$start_date,$end_date,$additional_service_ids=array(),$connector_ids=array(),$user_id_view=false,$skip=0,$limit=0,$with_name_description=false,$inventory_type=0,$size=0){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsReportView());
        $join_sql = "";
        if ($with_name_description){
            $join_sql = " left join accounts_heads on accounts_heads.id = accounts.account_id
                left join secondary_accounts on secondary_accounts.id = accounts_heads.secondary_account_id  
                left join primary_accounts on primary_accounts.id = secondary_accounts.primary_account_id 
                ";
        }

        if ($inventory_type and $size){
            $join_sql .= "
             left join combined_additional_stocks on combined_additional_stocks.combined_stock_id = accounts.additional_service_id  
             
             left join item_inventory_types  on item_inventory_types.id = combined_additional_stocks.inventory_type_id 
             
             left join item_sizes  on item_sizes.id = combined_additional_stocks.size_id 
          
             
            ";

        }

        elseif ($inventory_type){
            $join_sql .= "
             left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = accounts.additional_service_id  
             
             left join item_inventory_types  on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
             
            ";

        }
        elseif ($size){
            $join_sql .= "
             left join branch_item_sizes on branch_item_sizes.branch_item_size_id = accounts.additional_service_id  
             
             left join item_sizes  on item_sizes.id = branch_item_sizes.item_size_id 
             
            ";

        }
        


        $sql = " $join_sql
                left join documents on documents.document_id = accounts.document_id 
                
                where accounts.id > :initial
                ";

        if ($user_id_view){
            $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsSourceIdView());
        }
        if ($with_name_description){
            $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsReportViewWithNameDescription());

        }


        $sql_data = array(
            ":initial" => 0,
        );

        if ($account_ids){
            $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
            $sql .= " and accounts.account_id in ($join_account_ids) ";
        }

        if ($branch_ids){
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and accounts.branch_id in ($join_branch_ids) ";
        }

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and accounts.user_id in ($join_user_ids) ";
        }

        if ($service_ids){
            $join_service_ids = $this->assistant->crud->sql_in_maker($service_ids);
            $sql .= " and accounts.service_id in ($join_service_ids) ";
        }


        if (!$size and !$inventory_type){
            if (!$additional_service_ids){
                $additional_service_ids[] = "";
            }
        }


        if (!$connector_ids){
            $connector_ids[] = "";
        }


        if ($additional_service_ids){
            $join_additional_service_ids = $this->assistant->crud->sql_in_maker($additional_service_ids);
            $sql .= " and accounts.additional_service_id in ($join_additional_service_ids) ";
        }
        
        if ($connector_ids){
            $join_connector_ids = $this->assistant->crud->sql_in_maker($connector_ids);
            $sql .= " and accounts.connector_id in ($join_connector_ids) ";
        }

        if ($inventory_type){
            $sql .= " and item_inventory_types.inventory_type_id = :inventory_type  ";
            $sql_data[':inventory_type'] = $inventory_type;
        }
        if ($size){
            $sql .= " and item_sizes.size_id = :size_id  ";
            $sql_data[':size_id'] = $size;
        }




        if ($transaction_method){
            $sql .= " and accounts.transaction_method = :transaction_method ";
            $sql_data[':transaction_method'] = $transaction_method;
        }

        if ($start_date){
            $sql .= ' and DATE(accounts.time)>=:start_date ';
            $sql_data[':start_date'] = $start_date;
        }

        if ($end_date){
            $sql .= ' and DATE(accounts.time)<=:end_date ';
            $sql_data[':end_date'] = $end_date;
        }

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }

        return $this->assistant->crud->retriever("accounts",$columns,$sql,$sql_data,true);
    }

    public function get_branch_item_user_ids_by_date($start_date,$end_date){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsSourceIdView());
        $sql = "where  DATE(accounts.time)>=:start_date and DATE(accounts.time)<=:end_date  and accounts.user_id like :user_id group by accounts.user_id";
        $sql_data = array(
            ":start_date" => $start_date,
            ":end_date" => $end_date,
            ":user_id" => (new IdInformation())->id_type('branch_item')."%",
        );
        $user_ids = array();
        foreach ($this->assistant->crud->retriever("accounts",$columns,$sql,$sql_data,true) as $item){
            $user_ids[] = $item['user_id'];
        }
        return $user_ids;
    }

    public function get_branch_item_size_user_ids_by_date($start_date,$end_date){
        $columns = $this->assistant->crud->columns_by_model(new App\Accounts\Model\AccountsSourceIdView());
        $sql = "where  DATE(accounts.time)>=:start_date and DATE(accounts.time)<=:end_date  and accounts.user_id like :user_id group by accounts.user_id";
        $sql_data = array(
            ":start_date" => $start_date,
            ":end_date" => $end_date,
            ":user_id" => (new IdInformation())->id_type('branch_item_size')."%",
        );
        $user_ids = array();
        foreach ($this->assistant->crud->retriever("accounts",$columns,$sql,$sql_data,true) as $item){
            $user_ids[] = $item['user_id'];
        }
        return $user_ids;
    }







}
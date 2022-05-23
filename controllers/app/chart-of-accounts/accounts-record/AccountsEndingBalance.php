<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 6:14 PM
 */

class AccountsEndingBalance
{
    public $model;
    public $assistant;

    use \App\AccountsEndingBalance\Model\AccountsEndingBalanceTrait;

    public $assigned = 0;
    public function __construct($connector=null)
    {
        $this->model = new App\AccountsEndingBalance\Model\AccountsEndingBalance();
        $this->assistant = new CommonAssistant($connector);
    }

    public function update_properties($branch_id,$user_id,$service_id,$account_id,$date,$additional_service_id,$connector_id){

        $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceView());
        $sql = "
        where accounts_ending_balances.branch_id = :branch_id and accounts_ending_balances.user_id = :user_id and accounts_ending_balances.additional_service_id = :additional_service_id and 
        accounts_ending_balances.account_id = :account_id and  accounts_ending_balances.service_id = :service_id and  accounts_ending_balances.connector_id = :connector_id and  
        date(accounts_ending_balances.time) = :date ";
        $result = $this->assistant->crud->retriever("accounts_ending_balances",$columns,$sql,array(
            ":branch_id" => $branch_id,
            ":user_id" => $user_id,
            ":additional_service_id" => $additional_service_id,
            ":service_id" => $service_id,
            ":account_id" => $account_id,
            ":connector_id" => $connector_id,
            ":date" => $date,
        ));


        foreach ($result as $key => $value){
            $this->$key = $value;
        }


        if ($result){
            $this->assigned = 1;

        }
        else{
            $this->assigned = 0;
            $this->branch_id = $branch_id;
            $this->user_id = $user_id;
            $this->account_id = $account_id;
            $this->additional_service_id = $additional_service_id;
            $this->service_id = $service_id;
            $this->connector_id = $connector_id;

            $this->accural_balance = 0;
            $this->cash_balance = 0;
            $this->cash_equivalent_balance = 0;
            $this->total_accural_balance_credit = 0;
            $this->total_accural_balance_debit = 0;
            $this->total_cash_equivalent_balance_credit = 0;
            $this->total_cash_equivalent_balance_debit = 0;
            $this->total_cash_balance_credit = 0;
            $this->total_cash_balance_debit = 0;

        }


        return true;
    }

    public function get_first_entry_date(){
        $result = $this->assistant->crud->retriever("accounts","date(time) as date","limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_last_entry_date(){
        $result = $this->assistant->crud->retriever("accounts","date(time) as date","order by time desc limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

//    public function get_ending_balances($account_ids,$branch_ids,$user_ids,$transaction_method,$date,$additional_service_ids=array()){
//        $columns = "*";
//        if ($transaction_method == 'accural'){
//            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceAccuralReportView());
//        }
//        elseif ($transaction_method == 'cash'){
//            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashReportView());
//        }
//        elseif ($transaction_method == 'cash_equivalent'){
//            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashEquivalentReportView());
//        }
//
//
//        $sql = "
//
//            where accounts_ending_balances.id > :initial
//            ";
//        $sql_data = array(
//            ":initial" => 0,
//        );
//
//        if (!$additional_service_ids){
//            $additional_service_ids[] = "";
//        }
//        if (!$branch_ids){
//            $branch_ids[] = "";
//        }
//        if (!$user_ids){
//            $user_ids[] = "";
//        }
//
//
//        if ($account_ids){
//            $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
//            $sql .= " and accounts_ending_balances.account_id in ($join_account_ids) ";
//        }
//
//
//        if ($branch_ids){
//            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
//            $sql .= " and accounts_ending_balances.branch_id in ($join_branch_ids) ";
//        }
//
//        if ($user_ids){
//            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
//            $sql .= " and accounts_ending_balances.user_id in ($join_user_ids) ";
//        }
//
//
//        if ($additional_service_ids){
//            $join_additional_service_ids = $this->assistant->crud->sql_in_maker($additional_service_ids);
//            $sql .= " and accounts_ending_balances.additional_service_id in ($join_additional_service_ids) ";
//        }
//
//        if ($date){
//            $sql .= ' and DATE(accounts_ending_balances.time) = :date ';
//            $sql_data[':date'] = $date;
//        }
//        else{
//            throw new Exception("Date empty");
//        }
//
//
//        $last_ending_balances = $this->assistant->crud->retriever("accounts_ending_balances",$columns,$sql,$sql_data,true);
//
//        return $last_ending_balances;
//    }

    public function get_ending_balances($account_ids,$branch_ids,$user_ids,$service_ids,$transaction_method,$date,$additional_service_ids=array(),$connector_ids=array(),$inventory_type=0,$size=0){

        return $this->v3_get_ending_balances($account_ids,$branch_ids,$user_ids,$service_ids,$transaction_method,$date,$additional_service_ids=array(),$connector_ids=array(),$inventory_type,$size);
    }

    public function v2_get_ending_balances($account_ids,$branch_ids,$user_ids,$service_ids,$transaction_method,$date,$additional_service_ids=array(),$connector_ids=array()){

        $columns = "*";
        if ($transaction_method == 'accural'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceAccuralReportView());
        }
        elseif ($transaction_method == 'cash'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashReportView());
        }
        elseif ($transaction_method == 'cash_equivalent'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashEquivalentReportView());
        }



        if (!$additional_service_ids){
            $additional_service_ids[] = "";
        }

        if (!$connector_ids){
            $connector_ids[] = "";
        }
        if (!$service_ids){
            $service_ids[] = "";
        }


        if (!$branch_ids){
            $branch_ids[] = "";
        }
        if (!$user_ids){
            $user_ids[] = "";
        }


        if ($date){
        }
        else{
            throw new Exception("Date empty");
        }

        $additional_sql_array = array();


        foreach ($account_ids as $account_id){
            foreach ($branch_ids as $branch_id){
                foreach ($user_ids as $user_id){
                    foreach ($service_ids as $service_id) {
                        foreach ($additional_service_ids as $additional_service_id) {
                            foreach ($connector_ids as $connector_id) {
                                $additional_sql_array[] = " id in( select id from (
                                select id from accounts_ending_balances where 
                                account_id = '$account_id' and 
                                branch_id = '$branch_id' and 
                                user_id = '$user_id' and 
                                service_id = '$service_id' and 
                                additional_service_id = '$additional_service_id' and 
                                connector_id = '$connector_id' and 
                                DATE(accounts_ending_balances.time) <= '$date'  order by time desc limit 1 
                                 ) as ids )";
                            }
                        }
                    }

                }

            }


        }

        $additional_sql = join(" or ",$additional_sql_array);

        $sql = " where $additional_sql ";
        $data = array(
        );
        if (!$account_ids){
            return array();
        }
        $last_ending_balances = $this->assistant->crud->retriever("accounts_ending_balances",$columns,$sql,$data,true);

        return $last_ending_balances;
    }
    public function v3_get_ending_balances($account_ids,$branch_ids,$user_ids,$service_ids,$transaction_method,$date,$additional_service_ids=array(),$connector_ids=array(),$inventory_type=0,$size=0){
        $columns = "*";
        if ($transaction_method == 'accural'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceAccuralReportView());
        }
        elseif ($transaction_method == 'cash'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashReportView());
        }
        elseif ($transaction_method == 'cash_equivalent'){
            $columns = $this->assistant->crud->columns_by_model(new App\AccountsEndingBalance\Model\AccountsEndingBalanceCashEquivalentReportView());
        }

        $join_sql = "";
        if ($inventory_type and $size){
            $join_sql .= "
             left join combined_additional_stocks on combined_additional_stocks.combined_stock_id = sub_table.additional_service_id  
             
             left join item_inventory_types  on item_inventory_types.id = combined_additional_stocks.inventory_type_id 
             
             left join item_sizes  on item_sizes.id = combined_additional_stocks.size_id 
          
             
            ";
        }
        elseif ($inventory_type){
            $join_sql .= "
             left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = sub_table.additional_service_id  
             
             left join item_inventory_types  on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
             
            ";

        }
        elseif ($size){
            $join_sql .= "
             left join branch_item_sizes on branch_item_sizes.branch_item_size_id = sub_table.additional_service_id  
             
             left join item_sizes  on item_sizes.id = branch_item_sizes.item_size_id 
             
            ";

        }



        $sql = "
            $join_sql
            where sub_table.id > :initial
            ";
        $sql_data = array(
            ":initial" => 0,
        );

        if (!$size and !$inventory_type){
            if (!$additional_service_ids){
                $additional_service_ids[] = "";
            }
        }

        if (!$connector_ids){
            $connector_ids[] = "";
        }

        if (!$branch_ids){
            $branch_ids[] = "";
        }
        if (!$user_ids){
            $user_ids[] = "";
        }

        if (!$service_ids){
            $service_ids[] = "";
        }



        if ($account_ids){
            $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
            $sql .= " and sub_table.account_id in ($join_account_ids) ";
        }


        if ($branch_ids){
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and sub_table.branch_id in ($join_branch_ids) ";
        }

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and sub_table.user_id in ($join_user_ids) ";
        }
        if ($service_ids){
            $join_service_ids = $this->assistant->crud->sql_in_maker($service_ids);
            $sql .= " and sub_table.service_id in ($join_service_ids) ";
        }



        if ($additional_service_ids){
            $join_additional_service_ids = $this->assistant->crud->sql_in_maker($additional_service_ids);
            $sql .= " and sub_table.additional_service_id in ($join_additional_service_ids) ";
        }
        if ($connector_ids){
            $join_connector_ids = $this->assistant->crud->sql_in_maker($connector_ids);
            $sql .= " and sub_table.connector_id in ($join_connector_ids) ";
        }

        if ($inventory_type){
            $sql .= " and item_inventory_types.inventory_type_id = :inventory_type  ";
            $sql_data[':inventory_type'] = $inventory_type;
        }
        if ($size){
            $sql .= " and item_sizes.size_id = :size_id  ";
            $sql_data[':size_id'] = $size;
        }





        if ($date){
            $sql .= ' and DATE(sub_table.time) <= :date ';
            $sql_data[':date'] = $date;
        }
        else{
            throw new Exception("Date empty");
        }

        $group_by = array("sub_table.account_id");
        if ($inventory_type and $size){
            $group_by[] = "sub_table.additional_service_id";
        }

        if ($service_ids){
            $group_by[] = "sub_table.service_id";
        }
        $join_group_by = join(",",$group_by);
        $sql = " where id in( select max(sub_table.id) as m_id from accounts_ending_balances as sub_table $sql 
        group by  $join_group_by
        ) ";

        $last_ending_balances = $this->assistant->crud->retriever("accounts_ending_balances",$columns,$sql,$sql_data,true);

        return $last_ending_balances;
    }

    public function create(){
        //save accounts ending balances
        $this->assistant->crud->creator("accounts_ending_balances",$this->assistant->crud->prepare_insert_data($this->model,$this));

        $this->id = $this->assistant->crud->last_insert_id();
        return true;
    }

    public function update(){
        return $this->assistant->crud->modifier("accounts_ending_balances","where id = :id",array(
            "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
            "condition_data" => array(
                ":id" => $this->id
            )
        ));
    }

    public function assign(){
        if ($this->assigned){
            return $this->update();
        }
        else{
            return $this->create();
        }
    }

    public function ending_balance_updater($limit,$search_date){
        $debugger = new Debugger();
        $last_sl = 0;
        $continue = 1;
        $assistant = $this->assistant;
        $ending_balance_instance = $this;
        $just_time = date("H:i:s");

        try{
            while (true){
                new MysqlTransaction(function ($transaction) use(&$debugger,&$last_sl,$limit,&$continue,$assistant,$ending_balance_instance,$search_date,$just_time){

                    $offset = $last_sl;

                    $sql = " limit $offset,$limit";
                    $columns = $assistant->crud->columns_by_model(new App\AccountsLastUpdate\Model\AccountsLastUpdateListView());
                    $items = $assistant->crud->retriever("accounts_last_updates", $columns, $sql, array(

                    ), true);

                    if (!$items){
                        $continue = 0;
                    }
                    else{
                        $last_sl += $limit;
                    }


                    foreach ($items as $item){

                        $ending_balance_instance->update_properties($item['branch_id'],$item['user_id'],$item['account_id'],$search_date,$item['additional_service_id']);

                        $ending_balance_instance->account_id = $item['account_id'];
                        $ending_balance_instance->branch_id = $item['branch_id'];
                        $ending_balance_instance->user_id = $item['user_id'];
                        $ending_balance_instance->additional_service_id = $item['additional_service_id'];
                        if (!$ending_balance_instance->assigned){
                            $ending_balance_instance->time = $search_date." ".$just_time;
                            $ending_balance_instance->cash_balance = $item['cash_balance'];
                            $ending_balance_instance->total_cash_balance_credit = $item['total_cash_balance_credit'];
                            $ending_balance_instance->total_cash_balance_debit= $item['total_cash_balance_debit'];
                            $ending_balance_instance->accural_balance= $item['accural_balance'];
                            $ending_balance_instance->total_accural_balance_credit = $item['total_accural_balance_credit'];
                            $ending_balance_instance->total_accural_balance_debit = $item['total_accural_balance_debit'];
                            $ending_balance_instance->cash_equivalent_balance = $item['cash_equivalent_balance'];
                            $ending_balance_instance->total_cash_equivalent_balance_credit = $item['total_cash_equivalent_balance_credit'];
                            $ending_balance_instance->total_cash_equivalent_balance_debit = $item['total_cash_equivalent_balance_debit'];

                            $ending_balance_instance->assign();
                        }
                    }

                    $transaction->status = 1;

                },function ($transaction) use (&$debugger){ /// on error call back
                    $debugger->add_error($transaction->error);
                },$assistant->crud->connector);

                if ($debugger->issue_found()){
                    $continue = 0;
                }

                if (!$continue){
                    break;
                }

            }
        }catch (Exception $exception){
            $debugger->add_message($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;

    }

}
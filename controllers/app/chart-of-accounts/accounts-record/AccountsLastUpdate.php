<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 5:41 PM
 */

class AccountsLastUpdate
{
    public $model;
    public $assistant;

    use \App\AccountsLastUpdate\Model\AccountsLastUpdateTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\AccountsLastUpdate\Model\AccountsLastUpdate();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($account_id,$branch_id,$user_id,$service_id,$additional_service_id="",$connector_id=""){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountsLastUpdate\Model\AccountsLastUpdateView());
        $sql = "where account_id = :account_id  and branch_id = :branch_id and 
        user_id = :user_id  and 
        service_id = :service_id  and 
        connector_id = :connector_id  and 
        additional_service_id = :additional_service_id ";
        $data = array(
            ":account_id" => $account_id,
            ":branch_id" => $branch_id,
            ":user_id" => $user_id,
            ":service_id" => $service_id,
            ":connector_id" => $connector_id,
            ":additional_service_id" => $additional_service_id,
        );
        $result = $this->assistant->crud->retriever("accounts_last_updates",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->account_id = $account_id;
            $this->branch_id = $branch_id;
            $this->user_id = $user_id;
            $this->service_id = $service_id;
            $this->additional_service_id = $additional_service_id;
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

    public function get_accounts_last_updates($account_ids,$branch_id,$user_ids,$service_ids,$columns_model="half",$additional_service_ids = array(),$connector_ids=array()){
        $user_ids[] = "";
        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
        $join_branch_ids = $this->assistant->crud->sql_in_maker(array($branch_id,""));
        $join_service_ids = $this->assistant->crud->sql_in_maker($service_ids);
        $sql = " 
        where accounts_last_updates.account_id in($join_account_ids) and  
        accounts_last_updates.user_id in($join_user_ids) and 
        accounts_last_updates.service_id in($join_service_ids) and 
        
        branch_id in($join_branch_ids) 
        ";
        $sql_data = array(
        );

        if (!$additional_service_ids){
            $additional_service_ids = array("");
        }
        if ($additional_service_ids){
            $join_additional_service_ids = $this->assistant->crud->sql_in_maker($additional_service_ids);
            $sql .= " and accounts_last_updates.additional_service_id in($join_additional_service_ids) ";

        }
        
        if (!$connector_ids){
            $connector_ids = array("");
        }
        if ($connector_ids){
            $join_connector_ids = $this->assistant->crud->sql_in_maker($connector_ids);
            $sql .= " and accounts_last_updates.connector_id in($join_connector_ids) ";

        }
        

        $columns = $this->assistant->crud->columns_by_model(new App\AccountsLastUpdate\Model\AccountsLastUpdateView());

        return $this->assistant->crud->retriever("accounts_last_updates",$columns,$sql,$sql_data,true);
    }


    public function add(){
        return $this->assistant->crud->creator("accounts_last_updates",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function update(){
        $sql = "where branch_id = :branch_id and 
        user_id = :user_id and 
        service_id = :service_id and 
        connector_id = :connector_id and 
        account_id = :account_id ";
        return $this->assistant->crud->modifier("accounts_last_updates",$sql,array(
            "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
            "condition_data" => array(
                ":branch_id" => $this->branch_id,
                ":user_id" => $this->user_id,
                ":additional_service_id" => $this->additional_service_id,
                ":account_id" => $this->account_id,
                ":service_id" => $this->service_id,
                ":connector_id" => $this->connector_id,
            )
        ));
    }

    public function increase_values($accural_balance,$cash_equivalent_balance,$cash_balance,$total_accural_balance_credit,$total_cash_equivalent_balance_credit,$total_cash_balance_credit,$total_accural_balance_debit,$total_cash_equivalent_balance_debit,$total_cash_balance_debit){

        $columns = array(
            "accural_balance" => $accural_balance,
            "cash_equivalent_balance" => $cash_equivalent_balance,
            "cash_balance" => $cash_balance,
            "total_accural_balance_credit" => $total_accural_balance_credit,
            "total_cash_equivalent_balance_credit" => $total_cash_equivalent_balance_credit,
            "total_cash_balance_credit" => $total_cash_balance_credit,
            "total_accural_balance_debit" => $total_accural_balance_debit,
            "total_cash_equivalent_balance_debit" => $total_cash_equivalent_balance_debit,
            "total_cash_balance_debit" => $total_cash_balance_debit
        );

        $sql_data = array(
            ":branch_id" => $this->branch_id,
            ":user_id" => $this->user_id,
            ":service_id" => $this->service_id,
            ":connector_id" => $this->connector_id,
            ":account_id" => $this->account_id,
            ":additional_service_id" => $this->additional_service_id,
        );


        $update_list = array();
        foreach ($columns as $column => $value){
            if ($value){
                $update_list[] = $column." = ".$column." + :".$column;
                $sql_data[':'.$column] = $value;
            }
        }

        $join_update_columns = join(", ",$update_list);
        $sql = " $join_update_columns
        where branch_id = :branch_id and user_id = :user_id and 
        account_id = :account_id  and 
        service_id = :service_id  and 
        connector_id = :connector_id  and 
        additional_service_id = :additional_service_id ";
        if (!$update_list){
            return true;
        }

        return $this->assistant->crud->modifier("accounts_last_updates",$sql,$sql_data);
    }



    public function assign(){
        $result = false;
        if ($this->assigned){
            $result = $this->update();
        }
        else{
            $result = $this->add();
        }
        return $result;
    }


}
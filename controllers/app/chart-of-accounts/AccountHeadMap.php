<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/23/2021
 * Time: 2:47 PM
 */

class AccountHeadMap
{
    public $model;
    public $assistant;

    use \App\AccountHeadMap\Model\AccountHeadMapTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\AccountHeadMap\Model\AccountHeadMap();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($document_type_option_id,$account_id,$document_element_id=0){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHeadMap\Model\AccountHeadMapView());
        $sql = "
        where accounts_head_map.document_type_option_id = :document_type_option_id and accounts_head_map.account_id = :account_id ";
        $sql_data = array(
            ":document_type_option_id" => $document_type_option_id,
            ":account_id" => $account_id,
        );
        if ($document_element_id){
            $sql .= " and accounts_head_map.document_element_id = :document_element_id ";
            $sql_data[':document_element_id'] = $document_element_id;
        }
        $result = $this->assistant->crud->retriever("accounts_head_map",$columns,$sql,$sql_data);


        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }

        return true;
    }



    public function get_accounts_head_map(){
        return $this->assistant->crud->object_vars_by_model(new App\AccountHeadMap\Model\AccountHeadMapView(),$this);
    }

    public function get_accounts_head_maps($account_ids,$document_type_option_ids,$document_element_ids=array()){
        $debugger = new Debugger();
        if (gettype($account_ids) != 'array'){
            $account_ids = explode(",",$account_ids);
        }
        if (gettype($document_element_ids) != 'array'){
            $document_element_ids = explode(",",$document_element_ids);
        }


        if (gettype($document_type_option_ids) != 'array'){
            $document_type_option_ids = explode(",",$document_type_option_ids);
        }


        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $join_document_type_option_ids = $this->assistant->crud->sql_in_maker($document_type_option_ids);
        $join_document_element_ids = $this->assistant->crud->sql_in_maker($document_element_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHeadMap\Model\AccountHeadMapListView());
        $sql = " left join accounts_default_map on accounts_default_map.document_type_option_id = accounts_head_map.document_type_option_id and 
        accounts_default_map.accounts_head_map_id  = accounts_head_map.id 
         where  accounts_head_map.account_id in($join_account_ids) and accounts_head_map.document_type_option_id in($join_document_type_option_ids) ";
        $data = array(
        );
        if ($document_element_ids){
            $sql .= " and accounts_head_map.document_element_id in($join_document_element_ids) ";
        }

        $result = $this->assistant->crud->retriever("accounts_head_map",$columns,$sql,$data,true);


        $debugger->status = 1;
        $debugger->data = $result;
        return $debugger;

    }

    public function create(){
        //save accounts head
        $this->assistant->crud->creator("accounts_head_map",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }

    public function add(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                $this->create();
                $this->id = $this->assistant->crud->last_insert_id();
                $debugger_instance->add_property("id",$this->id);

                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_accounts_head_map();

                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }

    public function update(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে id field আছে
            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['document_type_option_id'] ?? $this->document_type_option_id,$_REQUEST['account_id'] ?? $this->account_id,$_REQUEST['document_element_id'] ?? $this->document_element_id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //update account head map
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("accounts_head_map",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                $debugger_instance->add_property("id",$this->id);
                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_accounts_head_map();

                    $debugger_instance->status = 1;
                    $transaction->status = 1;

                    $debugger_instance->add_message("Updated");
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'transaction_method' => 'required',
            'transaction_type' => 'required',
            'adjustment_account_id' => 'required',
            'document_element_id' => 'required',
            'adjustment_transaction_type' => 'required',
            'account_id' => 'required',
            'business_type_id' => 'required',
        ];
        $validation = $validation_instance->validate($rules);
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){

        $this->document_type_option_id = $_REQUEST['document_type_option_id'] ?? $this->document_type_option_id;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;
        $this->account_id = $_REQUEST['account_id'] ?? $this->account_id;
        $this->document_element_id = $_REQUEST['document_element_id'] ?? $this->document_element_id;
        $this->transaction_method = $_REQUEST['transaction_method'] ?? $this->transaction_method;
        $this->transaction_type = $_REQUEST['transaction_type'] ?? $this->transaction_type;
        $this->adjustment_account_id = $_REQUEST['adjustment_account_id'] ?? $this->adjustment_account_id;
        $this->adjustment_transaction_type = $_REQUEST['adjustment_transaction_type'] ?? $this->adjustment_transaction_type;


        return true;
    }

    public function assign(){
        $result = array();
        if ($this->assigned){
            $result = $this->update();
        }
        else{
            $result = $this->add();
        }
        return $result;
    }

    public function remove_map($map_id){
        $debugger = new Debugger();

        try{
            $result = $this->assistant->crud->deleter("accounts_head_map","where id = :id",array(
                ":id" => $map_id
            ));
            if ($result){
                $debugger->status = 1;
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }


}
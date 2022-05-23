<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/24/2021
 * Time: 1:20 PM
 */

class AccountsDefaultMap
{
    public $model;
    public $assistant;

    use \App\AccountsDefaultMap\Model\AccountsDefaultMapTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\AccountsDefaultMap\Model\AccountsDefaultMap();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($document_type_option_id,$secondary_account_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountsDefaultMap\Model\AccountsDefaultMapView());
        $sql = "
        where accounts_default_map.document_type_option_id = :document_type_option_id and accounts_default_map.secondary_account_id = :secondary_account_id ";
        $result = $this->assistant->crud->retriever("accounts_default_map",$columns,$sql,array(
            ":document_type_option_id" => $document_type_option_id,
            ":secondary_account_id" => $secondary_account_id,
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }

        return true;
    }
    public function get_accounts_default_map(){
        return $this->assistant->crud->object_vars_by_model(new App\AccountsDefaultMap\Model\AccountsDefaultMapView(),$this);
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

                //save accounts default map
                $this->assistant->crud->creator("accounts_default_map",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $this->id = $this->assistant->crud->last_insert_id();
                $debugger_instance->add_property("id",$this->id);

                if (!$debugger_instance->issue_found()){

                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message('Default map updated');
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
            $this->update_properties($_REQUEST['document_type_option_id'] ?? $this->document_type_option_id,$_REQUEST['secondary_account_id'] ?? $this->secondary_account_id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                //update account default map
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("accounts_default_map",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                $debugger_instance->add_property("id",$this->id);
                if (!$debugger_instance->issue_found()){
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
            'account_id' => 'required',
            'secondary_account_id' => 'required',
            'document_type_option_id' => 'required',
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

    public function get_default_maps($secondary_account_id,$business_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountsDefaultMap\Model\AccountsDefaultMapsView());
        $sql = "left join accounts_head_map on accounts_head_map.id = accounts_default_map.accounts_head_map_id 
        where accounts_head_map.business_type_id = :business_type_id and accounts_default_map.secondary_account_id = :secondary_account_id ";
        return $result = $this->assistant->crud->retriever("accounts_default_map",$columns,$sql,array(
            ":business_type_id" => $business_type_id,
            ":secondary_account_id" => $secondary_account_id,
        ),true);
    }


    public function form_data_collection(){

        $this->document_type_option_id = $_REQUEST['document_type_option_id'] ?? $this->document_type_option_id;
        $this->secondary_account_id = $_REQUEST['secondary_account_id'] ?? $this->secondary_account_id;
        $this->accounts_head_map_id = $_REQUEST['account_id'] ?? $this->accounts_head_map_id;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;

        $account_head_map_instance = new AccountHeadMap($this->assistant->crud->connection);

        $account_head_map_instance->update_properties($this->document_type_option_id,$this->accounts_head_map_id);
        $this->accounts_head_map_id = $account_head_map_instance->id;
        if (!$this->accounts_head_map_id){
            throw new Exception("Save the map first");
        }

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
    public function remove_default_map($map_id){
        $debugger = new Debugger();

        try{
            $result = $this->assistant->crud->deleter("accounts_default_map","where id = :id",array(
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
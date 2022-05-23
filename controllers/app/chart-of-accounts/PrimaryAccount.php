<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/19/2021
 * Time: 12:00 PM
 */

class PrimaryAccount
{
    public $model;
    public $assistant;

    use \App\PrimaryAccount\Model\PrimaryAccountTrait;

    public function __construct($connection=null)
    {
        $this->model = new App\PrimaryAccount\Model\PrimaryAccount();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\PrimaryAccount\Model\PrimaryAccountView());
        $sql = "
        where primary_accounts.id = :id ";
        $result = $this->assistant->crud->retriever("primary_accounts",$columns,$sql,array(
            ":id" => $id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;
    }

    public function get_primary_account(){
        return $this->assistant->crud->object_vars_by_model(new App\PrimaryAccount\Model\PrimaryAccountView(),$this);
    }

    public function get_primary_accounts($business_type_id){
        $debugger = new Debugger();
        $columns = $this->assistant->crud->columns_by_model(new App\PrimaryAccount\Model\PrimaryAccountListView());
        $sql = " 
         where  primary_accounts.active != :delete and primary_accounts.business_type_id = :business_type_id";
        $data = array(
            ":delete" => 2,
            ":business_type_id" => $business_type_id,
        );

        $result = $this->assistant->crud->retriever("primary_accounts",$columns,$sql,$data,true);
        $debugger->status = 1;
        $debugger->data = $result;
        return $debugger;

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

            /// Name duplicate  কিনা চেক করে নিতে হবে। // step 3
            if ($this->is_name_exist()){
                $debugger_instance->add_message("Name already used");
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //save primary account
                $this->assistant->crud->creator("primary_accounts",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $this->id = $this->assistant->crud->last_insert_id();
                $debugger_instance->add_property("id",$this->id);

                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_primary_account();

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
            $this->update_properties($_REQUEST['id'] ?? $this->id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// Name duplicate  কিনা চেক করে নিতে হবে। // step 3

            if ($this->is_name_exist()){
                $debugger_instance->add_message("Name already used");
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //update business category
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("primary_accounts",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                $debugger_instance->add_property("id",$this->id);
                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_primary_account();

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
    public function is_name_exist(){
        $sql = " where name = :name and active != :active and business_type_id = :business_type_id ";

        $sql_data = array(
            ":name" => $this->name,
            ":business_type_id" => $this->business_type_id,
            ":active" => 2,
        );

        /// editable is true name will be with not self id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }
        return $this->assistant->crud->retriever("primary_accounts","id",$sql,$sql_data);

    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'name' => 'required',
            'business_type_id' => 'required',
            'parent_id' => 'required',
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

        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->id = $_REQUEST['id'] ?? $this->id;
        $this->description = $_REQUEST['comment'] ?? $this->description;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;
        $this->active = 1;
        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }

    public function delete($id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;

                $this->update_properties($id);
                $debugger->add_property('description',$this->name);

                $this->assistant->crud->modifier("primary_accounts","where id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $id
                    )
                ));

                $secondary_account_delete = (new SecondaryAccount($this->assistant->crud->connection))->delete_by_primary_account($id);
                if (!$secondary_account_delete->status){
                    $debugger->merge_issues_from_other($secondary_account_delete);
                }
                else{
                    $transaction->status = 1;
                }


            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message("Delete successful");
        }
        return $debugger;
    }
}

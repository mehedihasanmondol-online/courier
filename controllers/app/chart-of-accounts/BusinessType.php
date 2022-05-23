<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/18/2021
 * Time: 9:28 PM
 */

class BusinessType
{
    public $model;
    public $assistant;

    use \App\BusinessType\Model\BusinessTypeTrait;

    public $primary_accounts = array();
    public $secondary_accounts = array();

    public function __construct($connection=null)
    {
        $this->model = new App\BusinessType\Model\BusinessType();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($id,$other_properties = false,$other_option=array()){
        $columns = $this->assistant->crud->columns_by_model(new App\BusinessType\Model\BusinessTypeView());
        $sql = "
        where business_categories.id = :id ";
        $result = $this->assistant->crud->retriever("business_categories",$columns,$sql,array(
            ":id" => $id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        $document_type_option_id = $other_option['document_type_option_id'] ?? null;

        if ($other_properties){
            $initial_accounts_instance = new InitialAccountHead();
            $initial_accounts_instance->get($this->id,$document_type_option_id);
            $this->primary_accounts = $initial_accounts_instance->primary_accounts;
            $this->secondary_accounts = $initial_accounts_instance->secondary_accounts;
        }
        return true;
    }


    public function get_business_type(){
        return $this->assistant->crud->object_vars_by_model(new App\BusinessType\Model\BusinessTypePropertyView(),$this);
    }
    public function get_business_types($stock_type=0){
        $columns = $this->assistant->crud->columns_by_model(new App\BusinessType\Model\BusinessTypeView());
        $sql = "
        where business_categories.stock_category = :stock_category and business_categories.active != :delete ";
        return $this->assistant->crud->retriever("business_categories",$columns,$sql,array(
            ":stock_category" => $stock_type,
            ":delete" => 2,
        ),true);

    }

    public function get_all_business_types(){
        $columns = $this->assistant->crud->columns_by_model(new App\BusinessType\Model\BusinessTypeView());
        $sql = "
        where business_categories.active != :delete ";
        return $this->assistant->crud->retriever("business_categories",$columns,$sql,array(

            ":delete" => 2,
        ),true);

    }


    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("business_categories");
        try{
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\BusinessType\Model\BusinessTypeDataTableView());

        $sql = " 
         where  business_categories.active != :delete and $data_table->like_sql 
         $data_table->order_sql
         ";
        $data = array(
            ":delete" => 2,
        );
        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);
        $debugger->status = 1;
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

                //save business type
                $this->assistant->crud->creator("business_categories",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $debugger_instance->add_property("id",$this->assistant->crud->last_insert_id());

                if (!$debugger_instance->issue_found()){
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

            // যেহেতু edit request তাই Form data এর মধ্যে user_id field আছে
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
                $this->assistant->crud->modifier("business_categories",$sql,array(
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
    public function is_name_exist(){
        $sql = " where name = :name and active != :active ";

        $sql_data = array(
            ":name" => $this->name,
            ":active" => 2,
        );

        /// editable is true name will be with not self id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }
        return $this->assistant->crud->retriever("business_categories","id",$sql,$sql_data);

    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'name' => 'required',
//            'settings' => 'required',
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
    public function update_stock_chart_of_accounts(){

    }
    public function form_data_collection(){

        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->id = $_REQUEST['id'] ?? $this->id;
        $this->settings = $_REQUEST['settings'] ?? $this->settings;
        $this->active = 1;

        $this->stock_category = 0;
        $this->stock_category = $_REQUEST['stock_category'] ?? $this->stock_category;

        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }


    public function delete($id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($id){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assistant->crud->modifier("business_categories","where id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $id
                    )
                ));
                $transaction->status = 1;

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
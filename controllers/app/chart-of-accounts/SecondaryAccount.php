<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/19/2021
 * Time: 12:00 PM
 */

class SecondaryAccount
{
    public $model;
    public $assistant;

    use \App\SecondaryAccount\Model\SecondaryAccountTrait;

    public $parent_id = "";
    public function __construct($connection=null)
    {
        $this->model = new App\SecondaryAccount\Model\SecondaryAccount();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountView());
        $sql = "
        where secondary_accounts.id = :id ";
        $result = $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,array(
            ":id" => $id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->parent_id = $result['primary_account_id'];
        }

        return true;
    }

    public function get_secondary_account(){
        return $this->assistant->crud->object_vars_by_model(new App\SecondaryAccount\Model\SecondaryAccountView(),$this);
    }

    public function get_secondary_accounts($business_type_id){
        $debugger = new Debugger();
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountListView());
        $sql = "left join primary_accounts on primary_accounts.id = secondary_accounts.primary_account_id and primary_accounts.active = :primary_active 
         left join document_elements_in_accounts on document_elements_in_accounts.accounts_id = secondary_accounts.id 
        and document_elements_in_accounts.business_type_id = :join_business_type_id and document_elements_in_accounts.account_selection_type = :account_selection_type
        
        where  secondary_accounts.active != :delete and secondary_accounts.business_type_id = :business_type_id group by secondary_accounts.id  ";
        $data = array(
            ":delete" => 2,
            ":primary_active" => 1,
            ":account_selection_type" => 'secondary_account',
            ":business_type_id" => $business_type_id,
            ":join_business_type_id" => $business_type_id,
        );

        $result = $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,$data,true);
        $debugger->status = 1;
        $debugger->data = $result;
        return $debugger;

    }

    public function get_simple_secondary_accounts($business_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountView());
        $sql = "  where secondary_accounts.business_type_id = :business_type_id ";
        $data = array(
            ":business_type_id" => $business_type_id,
        );

        return $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,$data,true);


    }

    public function get_secondary_accounts_by_primary($primary_account_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountView());
        $sql = "  where secondary_accounts.primary_account_id = :primary_account_id ";
        $data = array(
            ":primary_account_id" => $primary_account_id,
        );

        return $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,$data,true);


    }


    public function get_simple_secondary_accounts_by_ids($account_ids){
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountView());
        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $sql = "  where secondary_accounts.id in($join_account_ids) ";
        $data = array(

        );

        return $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,$data,true);


    }



    public function get_secondary_accounts_with_default_map($business_type_id,$document_type_option_id){
        $debugger = new Debugger();
        $columns = $this->assistant->crud->columns_by_model(new App\SecondaryAccount\Model\SecondaryAccountListDefaultMapView());
        $sql = " left join primary_accounts on primary_accounts.id = secondary_accounts.primary_account_id and primary_accounts.active = :primary_active 
        left join accounts_default_map on accounts_default_map.secondary_account_id = secondary_accounts.id and accounts_default_map.document_type_option_id = '$document_type_option_id' 
         where  secondary_accounts.active != :delete and secondary_accounts.business_type_id = :business_type_id group by secondary_accounts.id having parent_exist > 0";
        $data = array(
            ":delete" => 2,
            ":primary_active" => 1,
            ":business_type_id" => $business_type_id,
        );


        $result = $this->assistant->crud->retriever("secondary_accounts",$columns,$sql,$data,true);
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
                $this->assistant->crud->creator("secondary_accounts",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $this->id = $this->assistant->crud->last_insert_id();
                $debugger_instance->add_property("id",$this->id);

                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_secondary_account();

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

                //update secondary account
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("secondary_accounts",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                $debugger_instance->add_property("id",$this->id);
                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_secondary_account();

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
        $sql = " where name = :name and business_type_id = :business_type_id and primary_account_id = :primary_account_id and active != :active ";

        $sql_data = array(
            ":name" => $this->name,
            ":business_type_id" => $this->business_type_id,
            ":primary_account_id" => $this->primary_account_id,
            ":active" => 2,
        );

        /// editable is true name will be with not self id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }
        return $this->assistant->crud->retriever("secondary_accounts","id",$sql,$sql_data);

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
        $this->primary_account_id = $_REQUEST['parent_id'] ?? $this->primary_account_id;
        $this->parent_id = $this->primary_account_id;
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

                $this->assistant->crud->modifier("secondary_accounts","where id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $id
                    )
                ));

                $account_head_delete = (new AccountHead($this->assistant->crud->connection))->delete_by_secondary_account($id);
                if (!$account_head_delete->status){
                    $debugger->merge_issues_from_other($account_head_delete);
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
    public function delete_by_primary_account($primary_account_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($primary_account_id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;
                $account_head = new AccountHead($this->assistant->crud->connection);

                $secondary_accounts_by_primary = $this->get_secondary_accounts_by_primary($primary_account_id);
                foreach ($secondary_accounts_by_primary as $item){
                    $account_head_delete = $account_head->delete_by_secondary_account($item['id']);
                    if (!$account_head_delete->status){
                        $debugger->merge_issues_from_other($account_head_delete);
                    }
                }

                if (!$debugger->issue_found()){
                    $this->assistant->crud->modifier("secondary_accounts","where primary_account_id = :id",array(
                        "updates" => array(
                            "active" => 2
                        ),
                        "condition_data" => array(
                            ":id" => $primary_account_id
                        )
                    ));
                }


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
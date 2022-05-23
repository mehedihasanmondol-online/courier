<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/4/2021
 * Time: 9:11 AM
 */

trait CustomerVendorBalanceUpdateTrait
{
    public function update_balance_form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'user_id'                  => 'required',
            'amount'                  => 'required|numeric',
        ];
        $rules = array_merge($rules,$update_rules);


        $validation = $validation_instance->validate($rules);

        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }
    public function update_balance_form_data_collection(){

        $this->amount = $_REQUEST['amount'] ?? $this->amount;
        $this->user_id = $_REQUEST['user_id'] ?? $this->user_id;

        return true;
    }

    public function generate_accounts_for_balance_update(){
        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->create_document(6,18,$this->assistant->client->logged_branch_id(),$this->user_id);



        $id_information_instance = new IdInformation();
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$document_instance->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),18);

        $document_element_id = 0;

        if ($id_information_instance->id_type_name($this->user_id) == "customer"){
            $document_element_id = 60;
        }
        else{
            $document_element_id = 78;
        }


        $accounts_manager_instance->add_registry($document_element_id,$this->user_id,'',$this->amount,"Balance increment ");

        return $accounts_manager_instance->execute();
    }

    public function balance_increment(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->update_balance_form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }


            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->update_balance_form_data_collection();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->generate_accounts_for_balance_update();
                $this->update_properties($this->user_id);
                $debugger_instance->add_property('balance',$this->balance);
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
}
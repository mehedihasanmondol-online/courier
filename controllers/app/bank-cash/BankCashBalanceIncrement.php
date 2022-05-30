<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/19/2021
 * Time: 2:24 PM
 */

class BankCashBalanceIncrement
{
    public $assistant;
    public $model;

    use \App\BankCashIncrement\Model\BankCashIncrementTrait;

    public $account_id = 0;
    public $document_type_id = 6;
    public $document_type_option_id = 19;


    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\BankCashIncrement\Model\BankCashIncrement();
    }

    public function update_balance_form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'account_id'                  => 'required',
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
        $this->account_id = $_REQUEST['account_id'] ?? $this->account_id;

        return true;
    }

    public function create(){
        //save
        $this->assistant->crud->creator("bank_cash_increments",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function generate_accounts_for_balance_update(){
        $document_creator = (new common($this->assistant->crud->connection))->document_creator('opening_balance','bank_cash',$this->assistant->client->logged_branch_id());
        $document_row_id = $document_creator["row_id"];
        $document_id = $document_creator["document_id"];

        $this->document_id  = $document_id;

        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $account_head_instance->update_properties($this->account_id);

        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);

        $document_element_id = 61;

        $accounts_manager_instance->add_registry($document_element_id,'','',$this->amount,"Balance increment ",'','',0,$this->account_id,$account_head_instance->bank_type);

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
                $this->create();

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
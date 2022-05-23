<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/19/2021
 * Time: 1:58 PM
 */

class ImportBankCash
{
    public $assistant;

    public $file = "";
    public $items = array();
    public $secondary_account_id = 0;
    public $settings;
    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
        $this->secondary_account_id = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'file' => 'required|uploaded_file:0,100M,xlsx'
        ];
        $rules = array_merge($rules,$update_rules);

        $validation = $validation_instance->validate($rules,array(

        ));
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){
        $this->file = $_FILES['file']['tmp_name'];
        return true;
    }

    public function file_parse(){
        $xlsx = SimpleXLSX::parse($this->file);
        if ($xlsx){
            $rows = $xlsx->rows();

            // first row as columns names
            $first_row = $rows[0];
            $columns = array_flip($first_row);

            // delete first row
            unset($rows[0]);

            foreach ($rows as $row){
                $this->items[] = array(
                    "name" => $row[$columns['name']],
                    "type" => $row[$columns['type']],
                    "opening_balance" => $row[$columns['opening_balance']],
                    "active" => $row[$columns['active']],
                    "description" => $row[$columns['description']],

                );

            }

        }

    }

    public function save_items(){

        $debugger = new Debugger();
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $bank_cash_increment_instance = new BankCashBalanceIncrement($this->assistant->crud->connection);
        if (!$this->secondary_account_id){
            throw new Exception("Bank cash accounts mask not set");
        }

        foreach ($this->items as $index => $item){
            $_REQUEST['name'] = $item['name'];
            $_REQUEST['comment'] = $item['description'];
            $_REQUEST['bank_type'] = $item['type'];
            $_REQUEST['opening_balance'] = $item['opening_balance'];
            $_REQUEST['active'] = $item['active'];
            $_REQUEST['auto_map'] = true;
            $_REQUEST['business_type_id'] = $this->settings->business_type_id;
            $_REQUEST['secondary_account_id'] = $this->secondary_account_id;

            $save_account = $account_head_instance->add();
            if (!$save_account->status){
                $debugger->add_message('<span class="uk-text-bold">Issue found row number is '.($index + 2)).'</span>';
                $debugger->merge_issues_from_other($save_account);
            }
            else{
                if ($item['opening_balance']){
                    $_REQUEST['account_id'] = $save_account->id;
                    $_REQUEST['amount'] = $item['opening_balance'];
                    $balance_update = $bank_cash_increment_instance->balance_increment();
                    if (!$balance_update->status){
                        $debugger->merge_issues_from_other($balance_update);
                    }

                }
            }
        }
        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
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

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            $this->file_parse();

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $save = $this->save_items();
                if (!$save->status){
                    $debugger_instance->merge_issues_from_other($save);
                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('import done');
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
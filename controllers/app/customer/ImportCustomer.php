<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/2/2021
 * Time: 2:24 PM
 */

class ImportCustomer
{
    public $assistant;

    public $file = "";
    public $users = array();
    public $mobile_numbers = array();

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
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
                $this->users[] = array(
                    "name" => $row[$columns['name']],
                    "contact_person" => $row[$columns['contact_person']],
                    "address" => $row[$columns['address']],
                    "mobile" => $row[$columns['mobile']],
                    "active" => $row[$columns['active']],
                    "second_contact" => $row[$columns['second_contact']],
                    "opening_balance" => $row[$columns['opening_balance']],
                );

                $this->mobile_numbers[] = substr($row[$columns['mobile']],-10);

            }

        }

    }

    public function mobile_number_validation(){
        $debugger = new Debugger();
        $profile_instance = new Profile($this->assistant->crud->connection);
        foreach ($this->mobile_numbers as $mobile_number){
            $profile_instance->mobile = $mobile_number;
            if ($profile_instance->is_mobile_exist()){
                $debugger->add_message($mobile_number." Cell/Phone Exist");
            }
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;
    }

    public function save_users(){
        $debugger = new Debugger();
        $customer_instance = new Customer($this->assistant->crud->connection);
        foreach ($this->users as $index => $item){
            $_REQUEST['name'] = $item['name'];
            $_REQUEST['active'] = $item['active'];
            $_REQUEST['address_line_1'] = $item['address'];
            $_REQUEST['mobile'] = $item['mobile'];
            $_REQUEST['second_contact'] = $item['second_contact'];
            $_REQUEST['contact_person'] = $item['contact_person'];

            $customer_add = $customer_instance->add();
            if (!$customer_add->status){
                $debugger->add_message('<span class="uk-text-bold">Issue found row number is '.($index + 2)).'</span>';
                $debugger->merge_issues_from_other($customer_add);
            }
            else{
                if ($item['opening_balance']){
                    $_REQUEST['user_id'] = $customer_add->user_id;
                    $_REQUEST['amount'] = $item['opening_balance'];
                    $balance_update = $customer_instance->balance_increment();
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
//            $mobile_validation = $this->mobile_number_validation();
//            if (!$mobile_validation->status){
//                $debugger_instance->merge_issues_from_other($mobile_validation);
//                return $debugger_instance;
//            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $save = $this->save_users();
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
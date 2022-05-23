<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/31/2021
 * Time: 7:46 PM
 */
use Rah\Danpu\Dump;
use Rah\Danpu\Import;

class ImportAccountsRequirement extends Connection
{
    public $assistant;

    public $file = "";

    public $tables = array();

    public function __construct($connection = null)
    {
        parent::__construct();
        $this->assistant = new CommonAssistant($this->connection);
        $this->tables = (new AccountsRequirement())->included_tables;
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'file' => 'required|uploaded_file:0,10M',
            'file.name' => 'required|extension:sql',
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

    public function clear_before_data(){
        if ($this->file){
            $tables = array();
            foreach ($this->tables as $table_name){
                $tables[] = "`".$table_name."`";
            }
            $drop_sql = "DROP TABLE IF EXISTS ".join(",",$tables).";";
            $this->assistant->crud->connection->exec($drop_sql);
        }
    }

    public function save_new_data(){
        if ($this->file){
            $dump = new Dump;
            $dump
                ->file($this->file)
                ->dsn("$this->db_engine:dbname=$this->name_of_db;host=$this->host_of_db")
                ->user($this->name_of_db_user)
                ->pass($this->password_of_user)
                ->tmp(PROJECT_ROOT.'initializer/customer-db/tmp');

            new Import($dump);
        }
    }

    public function import(){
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
                $this->clear_before_data();
                $this->save_new_data();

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
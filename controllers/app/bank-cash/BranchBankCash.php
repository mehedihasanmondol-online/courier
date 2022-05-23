<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/4/2021
 * Time: 7:01 PM
 */

class BranchBankCash
{
    public $model;
    public $assistant;

    use \App\BranchBankCash\Model\BranchBankTrait;

    public $assigned = 0;
    public $status = 0;

    public function __construct($connection = null)
    {

        $this->model = new App\BranchBankCash\Model\BranchBankCash();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($bank_id){
        $columns = $this->assistant->crud->columns_by_model(new App\BranchBankCash\Model\BranchBankCashView());
        $sql = "where bank_id = :id and branch_id = :branch_id";
        $data = array(
            ":id" => $bank_id,
            ":branch_id" => $this->assistant->client->logged_branch_id(),
        );

        $result = $this->assistant->crud->retriever("branch_bank_cashes",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        return true;

    }


    public function get_branch_bank_cash(){
        return $this->assistant->crud->object_vars_by_model(new App\BranchBankCash\Model\BranchBankCashView(),$this);
    }

    public function create(){
        $result = $this->assistant->crud->creator("branch_bank_cashes",$this->assistant->crud->prepare_insert_data($this->model,$this));
        $this->id = $this->assistant->crud->last_insert_id();
        return $result;
    }

    public function update_assign(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['id'] ?? $this->id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->assign();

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
    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'status'                  => 'required',
            'id'                  => 'required',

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

        $this->status = $_REQUEST['status'] ?? $this->status;
        $this->bank_id = $_REQUEST['id'] ?? $this->bank_id;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = $this->status;
        $this->branch_id = $this->assistant->client->logged_branch_id();

        return true;
    }

    public function update(){
        $sql = "where id=:id";
        return $this->assistant->crud->modifier("branch_bank_cashes",$sql,array(
            'updates' => array(
                "active" => $this->active
            ),
            "condition_data" => array(
                ":id" => $this->id,
            )
        ));
    }

    public function assign(){
        $result = false;
        if ($this->assigned){
            $result = $this->update();
        }
        else{
            $result = $this->create();
        }
        return $result;
    }


}
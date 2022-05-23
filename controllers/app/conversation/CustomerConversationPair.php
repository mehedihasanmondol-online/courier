<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 12/25/2021
 * Time: 2:08 PM
 */

class CustomerConversationPair
{
    public $model;
    public $assistant;

    use \App\CustomerConversationPair\Model\CustomerConversationPairTrait;

    public function __construct($connection=null)
    {
        $this->model = new App\CustomerConversationPair\Model\CustomerConversationPair();
        $this->assistant = new CommonAssistant($connection);

    }


    public function create(){
        $this->last_time = $this->assistant->time->current_time_stamp();
        $save = $this->assistant->crud->creator("customer_conversation_pairs",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return $save;
    }

    public function update(){
        return $this->assistant->crud->modifier("customer_conversation_pairs","where owner = :owner and peer = :peer and title = :title",array(
            "updates" => array(
                "last_time" => $this->last_time
            ),
            "condition_data" => array(
                ":owner" => $this->owner,
                ":peer" => $this->peer,
                ":title" => $this->title
            )
        ));

    }


    public function create_pairs(){
        $this->create();
        $this->owner = $this->peer;
        $this->peer = $this->assistant->client->logged_user_id();
        $this->create();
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
                $this->create_pairs();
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

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'peer'                  => 'required',
            'title'                  => 'required',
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


        $this->peer = $_REQUEST['peer'] ?? $this->peer;
        $this->title = $_REQUEST['title'] ?? $this->title;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $this->owner = $this->assistant->client->logged_user_id();

        return true;
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/9/2022
 * Time: 2:06 PM
 */
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class PushPullSubscription
{
    public $model;
    public $assistant;

    use \System\PushPullSubscription\Model\PushPullSubscriptionTrait;

    public $assigned = 0;

    public $subscription_array = array();
    public function __construct($connection = null)
    {

        $this->model = new System\PushPullSubscription\Model\PushPullSubscription();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new System\PushPullSubscription\Model\PushPullSubscriptionView());
        $sql = "where device_id = :device_id and user_id = :user_id ";
        $data = array(
            ":device_id" => $this->assistant->client->logged_user_device(),
            ":user_id" => $user_id
        );
        $result = $this->assistant->crud->retriever("push_pull_subscriptions",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->active = 1;
        }
        return true;

    }

    public function get_subscriptions($customer_ids){
        $join_customer_ids = $this->assistant->crud->sql_in_maker($customer_ids);
        $columns = $this->assistant->crud->columns_by_model(new System\PushPullSubscription\Model\PushPullSubscriptionView());

        return $this->assistant->crud->retriever("push_pull_subscriptions",$columns,"where user_id in($join_customer_ids) and active = :active",array(
            ":active" => 1
        ),true);
    }
    public function create(){
        return $this->assistant->crud->creator("push_pull_subscriptions",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function update(){
        $this->active = 1;
        return $this->assistant->crud->modifier("push_pull_subscriptions","where device_id = :device_id and user_id = :user_id",array(
            "updates" => array(
                "endpoint" => $this->endpoint,
                "publicKey" => $this->publicKey,
                "authToken" => $this->authToken,
                "contentEncoding" => $this->contentEncoding,
                "active" => $this->active,
            ),
            "condition_data" => array(
                ":user_id" => $this->user_id,
                ":device_id" => $this->device_id
            )
        ));
    }

    public function deactivate_subscription($id){
        return $this->assistant->crud->modifier("push_pull_subscriptions","where id = :id",array(
            "updates" => array(
                "active" => 0,
            ),
            "condition_data" => array(
                ":id" => $id,
            )
        ));
    }

    public function assign(){
        $result = false;
        if ($this->assigned){
            $this->update();
        }
        else{
            $result = $this->create();
        }
        return $result;
    }

    public function subscription(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে type field আছে
            // Default value দিয়ে দিলাম

            $this->update_properties($this->assistant->client->logged_user_id());

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->assign();

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('Subscription done');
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
            'endpoint'                  => 'required',
            'publicKey'                 => 'required',
            'authToken'                 => 'required',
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
        $this->endpoint = $_REQUEST['endpoint'] ?? $this->endpoint;
        $this->publicKey = $_REQUEST['publicKey'] ?? $this->publicKey;
        $this->authToken = $_REQUEST['authToken'] ?? $this->authToken;
        $this->contentEncoding = $_REQUEST['contentEncoding'] ?? $this->contentEncoding;
        $this->user_id = $this->assistant->client->logged_user_id();
        $this->device_id = $this->assistant->client->logged_user_device();
        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }

}
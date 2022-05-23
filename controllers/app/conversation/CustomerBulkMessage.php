<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/6/2022
 * Time: 3:05 PM
 */

class CustomerBulkMessage
{
    public $assistant;
    public $model;

    use \App\CustomerBulkMessage\Model\CustomerBulkMessageTrait;

    public $customer_ids = array();
    public $selected_customer_ids = array();

    public $template_param_values = array(
        "company_name" => "",
        "branch_address" => "",
        "branch_name" => "",
    );

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\CustomerBulkMessage\Model\CustomerBulkMessage();

    }

    public function make_pairs(){
        $pair_instance = new CustomerConversationPair($this->assistant->crud->connection);
        $logged_user_id = $this->assistant->client->logged_user_id();
        $current_time = $this->assistant->time->current_time_stamp();
        foreach ($this->selected_customer_ids as $customer_id){
            $pair_instance->title = $this->title;
            $pair_instance->last_time = $current_time;
            $pair_instance->time = $current_time;

            $pair_instance->owner = $logged_user_id;
            $pair_instance->peer = $customer_id;
            $pair_instance->create();

            $pair_instance->owner = $customer_id;
            $pair_instance->peer = $logged_user_id;
            $pair_instance->create();


        }
    }

    public function send_messages(){
        $conversation_instance_instance = new CustomerConversation($this->assistant->crud->connection);
        $logged_user_id = $this->assistant->client->logged_user_id();
        $current_time = $this->assistant->time->current_time_stamp();

        foreach ($this->selected_customer_ids as $customer_id){
            $conversation_instance_instance->title = $this->title;
            $conversation_instance_instance->message = $this->message;
            $conversation_instance_instance->time = $current_time;
            $conversation_instance_instance->active = 1;
            $conversation_instance_instance->message_category = 'promotion';

            $conversation_instance_instance->receiver = $customer_id;
            $conversation_instance_instance->sender = $logged_user_id;

            $conversation_instance_instance->create();


        }
    }

    public function send_push_pull_notifications(){
        $array_instance = new ArrayAction();
        $current_time = $this->assistant->time->current_time_stamp();
        $subscriptions = (new PushPullSubscription($this->assistant->crud->connection))->get_subscriptions($this->selected_customer_ids);
        $notification_instance = new PushPullNotification($this->assistant->crud->connection);
        foreach ($this->selected_customer_ids as $customer_id){
            $filter_subscriptions = $array_instance->query_in_array($subscriptions,array(
                "user_id" => $customer_id
            ),true);

            foreach ($filter_subscriptions as $index => $subscription){
                $notification_instance->message = $this->message;
                $notification_instance->subscription_id = $subscription['id'];
                $notification_instance->time = $current_time;
                $notification_instance->active = 1;
                $notification_instance->campaign_id = $this->id;
                $notification_instance->countable_row = $index ? 0 : 1;
                $notification_instance->data = json_encode(array(
                    "title" => $this->title,
                    "message_category" => 'promotion',
                    "sender" => $this->sender,
                ));
                $notification_instance->create();
            }
        }
    }

    public function create(){
        //save message
        $this->assistant->crud->creator("customer_conversation_bulk",$this->assistant->crud->prepare_insert_data($this->model,$this));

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
            $this->template_data_set();

            if ($this->is_title_exist()){
                $debugger_instance->add_message("Title exist");
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //create pairs
                $this->make_pairs();

                ///send messages
                $this->send_messages();


                //create bulk record
                $this->create();

                $this->id = $this->assistant->crud->last_insert_id();

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('Bulk message send');
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){
            ////we don't need to show error for notification send. cause if failed resend option will be available
            try{
                $this->send_push_pull_notifications();
                (new PushPullNotification($this->assistant->crud->connection))->send_campaign_notifications($this->id);
            }catch (Exception $exception){

            }
        }

        return $debugger_instance;
    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'message'                  => 'required',
            'title'                  => 'required',
            'customer_ids'                  => 'array|required',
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


        $this->message = $_REQUEST['message'] ?? $this->message;
        $this->title = $_REQUEST['title'] ?? $this->title;
        $this->selected_customer_ids = $_REQUEST['customer_ids'] ?? $this->selected_customer_ids;
        if ($this->selected_customer_ids[0] == 'all'){
            $customer_instance = new Customer($this->assistant->crud->connection);
            $customers = $customer_instance->estimate_customers()->data;
            $this->selected_customer_ids = array();
            foreach ($customers as $customer){
                $this->selected_customer_ids[] = $customer['user_id'];
            }
        }
        $this->total_customer = count($this->selected_customer_ids);
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $this->sender = $this->assistant->client->logged_user_id();


        return true;
    }
    public function template_data_set(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $branch_instance = new Branch($this->assistant->crud->connection);
        $branch_instance->update_properties($this->assistant->client->logged_branch_id());

        $setting_instance->update_property();

        $this->template_param_values['branch_name'] = $branch_instance->name;
        $this->template_param_values['branch_address'] = $branch_instance->address;
        $this->template_param_values['company_name'] = $setting_instance->company_name;

        $template_maker = new Mustache_Engine(array(
            'escape' => function($value) {
                return $value;
            }
        ));

        $this->message = $template_maker->render($this->message,$this->template_param_values);


        return true;
    }

    public function is_title_exist(){
        if (!$this->title){
            return false;
        }
        $sql = " where title = :title and sender = :sender and active != :active  ";

        $sql_data = array(
            ":title" => $this->title,
            ":sender" => $this->assistant->client->logged_user_id(),
            ":active" => 2,
        );

        return $this->assistant->crud->retriever("customer_conversation_bulk","id",$sql,$sql_data);

    }

    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("customer_conversation_bulk");
        try{
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\CustomerBulkMessage\Model\CustomerBulkMessageDataTableView());

        $sql = " 
         where  customer_conversation_bulk.active != :delete and $data_table->like_sql 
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

    public function update_total_seen($title,$sender,$amount=1){
        $sql = "total_seen = total_seen + :new_amount where title = :title and sender = :sender";
        return $this->assistant->crud->modifier("customer_conversation_bulk",$sql,array(
            ":new_amount" => $amount,
            ":title" => $title,
            ":sender" => $sender
        ));
    }
    public function update_total_notification_delivered($id,$amount=1){
        $sql = "total_push_pull_delivered = total_push_pull_delivered + :new_amount where id = :id";
        return $this->assistant->crud->modifier("customer_conversation_bulk",$sql,array(
            ":new_amount" => $amount,
            ":id" => $id,
        ));
    }


}
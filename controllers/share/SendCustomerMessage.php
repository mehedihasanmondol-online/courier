<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/10/2022
 * Time: 12:29 PM
 */

class SendCustomerMessageAndNotification
{

    public $assistant;

    public $message = "";
    public $message_title = "";
    public $notification_title = "";
    public $sender = "";
    public $receiver = "";
    public $message_category = "";
    public $template_render_params = array();
    public $icon = "static/app/assets/img/default/logo.png";
    public $vibrate = array();
    public $data = array();

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    public function create_pair(){
        $pair_instance = new CustomerConversationPair($this->assistant->crud->connection);
        $pair_instance->title = $this->message_title;

        $pair_instance->owner = $this->sender;
        $pair_instance->peer = $this->receiver;
        $pair_instance->create();

        $pair_instance->owner = $this->receiver;
        $pair_instance->peer = $this->sender;
        $pair_instance->create();
    }

    public function send_push_notification(){
        $push_pull_notification_instance = new PushPullNotification($this->assistant->crud->connection);
        $subscriptions = (new PushPullSubscription($this->assistant->crud->connection))->get_subscriptions(array($this->receiver));
        $time = $this->assistant->time->current_time_stamp();
        foreach ($subscriptions as $subscription){
            $push_pull_notification_instance->add_notification_in_que($subscription['id'],array(
                "message" => $this->message,
                "title" => $this->notification_title,
                "icon" => $this->icon,
                "data" => $this->data,
                "vibrate" => $this->vibrate
            ),$time);
        }
        return true;
    }

    public function update_pair_time(){
        $customer_conversation_pair_instance = new CustomerConversationPair($this->assistant->crud->connection);
        ///pair 1
        $customer_conversation_pair_instance->title = $this->message_title;
        $customer_conversation_pair_instance->owner = $this->sender;
        $customer_conversation_pair_instance->peer = $this->receiver;
        $customer_conversation_pair_instance->last_time = $this->assistant->time->current_time_stamp();
        $customer_conversation_pair_instance->update();
        //pair 2
        $customer_conversation_pair_instance->owner = $this->receiver;
        $customer_conversation_pair_instance->peer = $this->sender;
        $customer_conversation_pair_instance->update();
        return true;

    }

    public function send_message(){


        $conversation_instance = new CustomerConversation($this->assistant->crud->connection);
        $conversation_instance->message_category = $this->message_category;
        $conversation_instance->message = $this->message;
        $conversation_instance->receiver = $this->receiver;
        $conversation_instance->sender = $this->sender;
        $conversation_instance->title = $this->message_title;
        $conversation_instance->time = $this->assistant->time->current_time_stamp();
        $conversation_instance->active = 1;

        $conversation_instance->create();

        return true;
    }

    public function template_data_set(){
        $template_maker = new Mustache_Engine(array(
            'escape' => function($value) {
                return $value;
            }
        ));

        $this->message = $template_maker->render($this->message,$this->template_render_params);


        return true;
    }

    public function execution(){
        $this->template_data_set();
        $this->send_push_notification();
        $this->send_message();
        $this->update_pair_time();
        return true;
    }
}
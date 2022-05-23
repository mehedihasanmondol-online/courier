<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/9/2022
 * Time: 2:06 PM
 */
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class PushPullNotification
{
    public $model;
    public $assistant;

    use \System\PushPullNotification\Model\PushPullNotificationTrait;

    public $assigned = 0;

    public $subscription_array = array();
    public function __construct($connection = null)
    {

        $this->model = new System\PushPullNotification\Model\PushPullNotification();
        $this->assistant = new CommonAssistant($connection);

    }


    public function get_undelivered_notifications($campaign_id,$limit=0){
        $columns = $this->assistant->crud->columns_by_model(new System\PushPullNotification\Model\PushPullNotificationUndeliveredView());
        $sql = "left join push_pull_subscriptions on push_pull_subscriptions.id = push_pull_notifications.subscription_id 
        where campaign_id = :campaign_id and delivered = :undelivered and push_pull_subscriptions.active = :active";
        if ($limit){
            $sql .= " limit $limit ";
        }

        return $this->assistant->crud->retriever("push_pull_notifications",$columns,$sql,array(
            ":campaign_id" => $campaign_id,
            ":undelivered" => 0,
            ":active" => 1,
        ),true);
    }

    public function create(){
        return $this->assistant->crud->creator("push_pull_notifications",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function update_delivered($id){
        return $this->assistant->crud->modifier("push_pull_notifications","where id = :id",array(
            "updates" => array(
                "delivered" => 1
            ),
            "condition_data" => array(
                ":id" => $id
            )
        ));

    }

    public function add_notification_in_que($subscription_id,$data,$time){
        $notification_instance = new PushPullNotification($this->assistant->crud->connection);
        $notification_instance->message = $data['message'] ?? '';
        $notification_instance->subscription_id = $subscription_id;
        $notification_instance->time = $time;
        $notification_instance->active = 1;
        $notification_instance->campaign_id = 0;
        $notification_instance->countable_row = 0;
        $notification_instance->data = json_encode($data);
        $notification_instance->create();

    }

    public function send_notification($subscription_array,$data){
        $result = false;
        $subscription = Subscription::create($subscription_array);
        $server_instance = new Server();
        $public_key = file_get_contents(PROJECT_ROOT.'static/system/push-pull-secret-keys/public_key.txt');
        $private_key = file_get_contents(PROJECT_ROOT.'static/system/push-pull-secret-keys/private_key.txt');
        $auth = array(
            'VAPID' => array(
                'subject' => $server_instance->site_protocol()."://".$this->assistant->client->main_domain()."/home",
                'publicKey' => $public_key, // don't forget that your public key also lives in app.js
                'privateKey' => $private_key, // in the real world, this would be in a secret file
            ),
        );

        $webPush = new WebPush($auth);
        $webPush->setReuseVAPIDHeaders(true);

        $data['message'] = strip_tags(str_replace("&nbsp;"," ",($data['message'] ?? '')));

        $report = $webPush->sendOneNotification(
            $subscription,
            json_encode($data)
        );

        // handle eventual errors here, and remove the subscription from your server if it is expired
        $endpoint = $report->getRequest()->getUri()->__toString();

        if ($report->isSuccess()) {
            $result = true;
        }
//        else {
//            echo "[x] Message failed to sent for subscription {$endpoint}: {$report->getReason()}";
//
//            // also available (to get more info)
//
//            /** @var \Psr\Http\Message\RequestInterface $requestToPushService */
//            $requestToPushService = $report->getRequest();
//
//            /** @var \Psr\Http\Message\ResponseInterface $responseOfPushService */
//            $responseOfPushService = $report->getResponse();
//
//            /** @var string $failReason */
//            $failReason = $report->getReason();
//
//            /** @var bool $isTheEndpointWrongOrExpired */
//            $isTheEndpointWrongOrExpired = $report->isSubscriptionExpired();
//
//
//        }
        return $result;

    }

    public function send_campaign_notifications($campaign_id,$limit=0){
        $result = false;
        $notifications = $this->get_undelivered_notifications($campaign_id,$limit);
//        $this->assistant->print_line(count($notifications));
        $customer_bulk_message_instance = new CustomerBulkMessage($this->assistant->crud->connection);
        $total_success = 0;
        $setting_instance = new Setting($this->assistant->crud->connection);
        $subscription_instance = new PushPullSubscription($this->assistant->crud->connection);


        foreach ($notifications as $notification){
            $data = json_decode($notification['data'],true);
            $status = $this->send_notification(array(
                "endpoint" => $notification['endpoint'],
                "publicKey" => $notification['publicKey'],
                "authToken" => $notification['authToken'],
                "contentEncoding" => $notification['contentEncoding'],
            ), array(
                "message" => $notification['message'],
                "title" => $data['title'] ?? '',
                "icon" => $setting_instance->logo,
                "data" => $data,
                "vibrate" => $data['title'] ?? array()
                ));

            if ($status){
                $this->update_delivered($notification['id']);
                $total_success++;
            }
            else{
                $subscription_instance->deactivate_subscription($notification['subscription_id']);
            }

            if ($status and $notification['countable_row'] and $notification['campaign_id']){
                $customer_bulk_message_instance->update_total_notification_delivered($notification['campaign_id']);
            }
        }


        if (count($notifications) == $total_success){
            $result = true;
        }
        return $result;
    }
    public function send_campaign_notifications_from_request(){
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
                if (!$this->send_campaign_notifications($this->campaign_id)){
                    $debugger_instance->add_message('Notification send failed');
                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('Notification send done');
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
            'campaign_id'                  => 'required',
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
        $this->campaign_id = $_REQUEST['campaign_id'] ?? $this->campaign_id;

        return true;
    }

}
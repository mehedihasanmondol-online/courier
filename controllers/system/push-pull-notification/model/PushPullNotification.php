<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/9/2022
 * Time: 2:02 PM
 */

namespace System\PushPullNotification\Model;

trait PushPullNotificationTrait{
    public $id = "";
    public $subscription_id = "";
    public $campaign_id = "";
    public $message = "";
    public $data = "";
    public $time = "";
    public $active = "";
    public $delivered = "";
    public $countable_row = "";
}

class PushPullNotification{
    use PushPullNotificationTrait;
}

class PushPullNotificationSchema implements \ModelInterface
{
    use PushPullNotificationTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class PushPullNotificationView extends PushPullNotification {
    public function __construct()
    {
        $this->id = "push_pull_notifications.id";
        $this->subscription_id = "push_pull_notifications.subscription_id";
        $this->message = "push_pull_notifications.message";


    }
}

class PushPullNotificationUndeliveredView extends PushPullNotification {
    public $endpoint = "push_pull_subscriptions.endpoint";
    public $publicKey = "push_pull_subscriptions.publicKey";
    public $authToken = "push_pull_subscriptions.authToken";
    public $user_id = "push_pull_subscriptions.user_id";
    public $contentEncoding = "push_pull_subscriptions.contentEncoding";
    public function __construct()
    {
        $this->id = "push_pull_notifications.id";
        $this->subscription_id = "push_pull_notifications.subscription_id";
        $this->message = "push_pull_notifications.message";
        $this->campaign_id = "push_pull_notifications.campaign_id";
        $this->data = "push_pull_notifications.data";
        $this->countable_row = "push_pull_notifications.countable_row";


    }
}

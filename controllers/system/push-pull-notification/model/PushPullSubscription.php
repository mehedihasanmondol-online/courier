<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/9/2022
 * Time: 2:02 PM
 */

namespace System\PushPullSubscription\Model;

trait PushPullSubscriptionTrait{
    public $id = "";
    public $endpoint = "";
    public $publicKey = "";
    public $authToken = "";
    public $contentEncoding = "";
    public $user_id = "";
    public $device_id = "";
    public $time = "";
    public $active = "";
}
class PushPullSubscription{
    use PushPullSubscriptionTrait;
}
class PushPullSubscriptionSchema implements \ModelInterface
{
    use PushPullSubscriptionTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}
class PushPullSubscriptionView extends PushPullSubscription {
    public function __construct()
    {
        $this->id = "push_pull_subscriptions.id";
        $this->endpoint = "push_pull_subscriptions.endpoint";
        $this->publicKey = "push_pull_subscriptions.publicKey";
        $this->authToken = "push_pull_subscriptions.authToken";
        $this->user_id = "push_pull_subscriptions.user_id";
        $this->contentEncoding = "push_pull_subscriptions.contentEncoding";

    }
}

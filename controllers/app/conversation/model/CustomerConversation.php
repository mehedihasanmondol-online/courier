<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 12/25/2021
 * Time: 2:04 PM
 */

namespace App\CustomerConversation\Model;


trait CustomerConversationTrait{
    public $id = "";
    public $title = "";
    public $message = "";
    public $sender = "";
    public $receiver = "";
    public $time = "";
    public $active = "";
    public $message_category = "";
    public $seen = "";
    public $file = "";
}
class CustomerConversation{
    use CustomerConversationTrait;
}
class CustomerConversationSchema implements \ModelInterface
{
    use CustomerConversationTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class CustomerConversationView extends CustomerConversation {

    public function __construct()
    {
        $this->title = "customer_conversation.title";
        $this->time = "customer_conversation.time";
        $this->seen = "customer_conversation.seen";
        $this->file = "customer_conversation.file";
        $this->message = "customer_conversation.message";


    }
}
class CustomerConversationSeenView extends CustomerConversation {

    public function __construct()
    {
        $this->title = "customer_conversation.title";
        $this->sender = "customer_conversation.sender";


    }
}

class CustomerConversationChatHeadListView extends CustomerConversation {
    public $avatar = "static/app/assets/img/default/notification.png";
    public $peer = "customer_conversation_pairs.peer";
    public $last_time = "customer_conversation_pairs.last_time";
    public $box_type = "'customer' as box_type";
    public $pair = "1 as pair";

    public function __construct()
    {
        $this->title = "customer_conversation_pairs.title";
        $this->avatar = "case when profiles.id is null then '".$this->avatar."' else profiles.image end as avatar";

    }
}

class SupportConversationChatHeadListView extends CustomerConversation {
    public $avatar = "static/app/assets/img/default/notification.png";
    public $peer = "customers.user_id as peer";
    public $last_time = "customer_conversation_pairs.last_time";
    public $customer_time = "customers.time as customer_time";
    public $flag = "profiles.name as flag";
    public $box_type = "'admin' as box_type";
    public $pair = "case when customer_conversation_pairs.id is null then 0 else 1 end as pair";
    public function __construct()
    {
        $this->title = "customer_conversation_pairs.title";
        $this->avatar = "profiles.image as avatar";

    }
}


class CustomerConversationChatLastView extends CustomerConversation {

    public $avatar = "static/app/assets/img/default/notification.png";
    public function __construct()
    {
        $this->id = "customer_conversation.id";
        $this->message = "customer_conversation.message";
        $this->seen = "customer_conversation.seen";
        $this->file = "customer_conversation.file";
        $this->time = "customer_conversation.time";
        $this->sender = "customer_conversation.sender";
        $this->receiver = "customer_conversation.receiver";
        $this->avatar = "case when profiles.id is null then '".$this->avatar."' else profiles.image end as avatar";

    }
}

class CustomerConversationNewMessageView extends CustomerConversation {

    public $peer_name = "profiles.name as peer_name";
    public $avatar = "static/app/assets/img/default/notification.png";
    public $total = "count(customer_conversation.id) as total";
    public function __construct()
    {
        $this->id = "customer_conversation.id";
        $this->message = "customer_conversation.message";
        $this->title = "customer_conversation.title";
        $this->file = "customer_conversation.file";
        $this->time = "customer_conversation.time";
        $this->sender = "customer_conversation.sender";
        $this->receiver = "customer_conversation.receiver";
        $this->avatar = "case when profiles.id is null then '".$this->avatar."' else profiles.image end as avatar";

    }
}


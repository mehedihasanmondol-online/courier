<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 12/25/2021
 * Time: 2:04 PM
 */

namespace App\CustomerConversationPair\Model;


trait CustomerConversationPairTrait{
    public $id = "";
    public $title = "";
    public $owner = "";
    public $peer = "";
    public $time = "";
    public $last_time = "";
    public $active = "";
}

class CustomerConversationPair{
    use CustomerConversationPairTrait;
}
class CustomerConversationPairSchema implements \ModelInterface
{
    use CustomerConversationPairTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class CustomerConversationPairView extends CustomerConversationPair {

    public function __construct()
    {
        $this->title = "customer_conversation_pair.title";
        $this->last_time = "customer_conversation_pair.last_time";
        $this->peer= "customer_conversation_pair.peer";

    }
}

class CustomerConversationPairChatHeadListView extends CustomerConversationPair {
    public $avatar = "static/app/assets/img/default/notification.png";
    public function __construct()
    {
        $this->peer = "customer_conversation_pair.peer";
        $this->title = "customer_conversation_pair.title";
        $this->last_time = "customer_conversation_pair.last_time";
        $this->avatar = "case when profiles.id is null then '".$this->avatar."' else profiles.image end as avatar";

    }
}


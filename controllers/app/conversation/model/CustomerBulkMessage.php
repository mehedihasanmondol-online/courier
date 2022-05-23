<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 12/25/2021
 * Time: 2:04 PM
 */

namespace App\CustomerBulkMessage\Model;


trait CustomerBulkMessageTrait{
    public $id = "";
    public $title = "";
    public $sender = "";
    public $time = "";
    public $active = "";
    public $total_customer = "";
    public $total_seen = "";
    public $total_push_pull_delivered = "";
    public $message = "";
}

class CustomerBulkMessage{
    use CustomerBulkMessageTrait;
}
class CustomerBulkMessageSchema implements \ModelInterface
{
    use CustomerBulkMessageTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class CustomerBulkMessageView extends CustomerBulkMessage {

    public function __construct()
    {
        $this->title = "customer_conversation_pair.title";
        $this->last_time = "customer_conversation_pair.last_time";
        $this->peer= "customer_conversation_pair.peer";

    }
}

class CustomerBulkMessageDataTableView extends CustomerBulkMessage {

    public function __construct()
    {
        $this->id = "customer_conversation_bulk.id";
        $this->title = "customer_conversation_bulk.title";
        $this->message = "customer_conversation_bulk.message";
        $this->total_customer = "customer_conversation_bulk.total_customer";
        $this->total_seen = "customer_conversation_bulk.total_seen";
        $this->time = "customer_conversation_bulk.time";
        $this->total_push_pull_delivered = "customer_conversation_bulk.total_push_pull_delivered";

    }
}


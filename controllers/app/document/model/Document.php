<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/31/2021
 * Time: 10:15 AM
 */

namespace App\Document\Model;

trait DocumentTrait{
    public $id = "";
    public $branch_id = "";
    public $document_id = "";
    public $type = "";
    public $type_option = "";
    public $member_id = "";
    public $receiver_id = "";
    public $creator_id = "";
    public $payment_status = "";
    public $delivery_status = "";
    public $requisition_status = "";
    public $check_status = "";
    public $active = "";
    public $time = "";
}

class Document
{
    use DocumentTrait;
}

class DocumentSchema implements \ModelInterface {
    use DocumentTrait;
    public function get_schema(){
        /// to be continue when available time

//        $this->type = new \ModelFieldDesigner("type","30","varchar","index","");
//        $this->type_option = new \ModelFieldDesigner("type","30","varchar","index","");
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DocumentView extends Document {
    public function __construct()
    {
        $this->document_id = "documents.document_id";
        $this->branch_id = "documents.branch_id";
        $this->creator_id = "documents.creator_id";
        $this->receiver_id = "documents.receiver_id";
        $this->member_id = "documents.member_id";
        $this->active = "documents.active";
        $this->type_option = "documents.type_option";
        $this->payment_status = "documents.payment_status";
        $this->requisition_status = "documents.requisition_status";
    }
}

class DocumentUnpaidView extends Document {
    public function __construct()
    {
        $this->document_id = "documents.document_id";
        $this->receiver_id = "documents.receiver_id";
        $this->payment_status = "documents.payment_status";
    }
}
class DocumentSuggestView extends Document {
    public function __construct()
    {
        $this->document_id = "documents.document_id";
        $this->receiver_id = "documents.receiver_id";
        $this->member_id = "documents.member_id";
        $this->time = "documents.time";
    }
}

class UserDocumentView extends Document {
    public function __construct()
    {
        $this->document_id = "documents.document_id";
        $this->member_id = "documents.member_id";
        $this->type_option = "documents.type_option";
        $this->type = "documents.type";
    }
}

class DocumentActionSwitch{
    public $delete = 0;
    public $clone = 0;
    public $edit = 0;
    public $cancel = 0;
    public $return = 0;
    public $change = 0;
    public $check = 0;
    public $delivery = 0;
    public $payment = 0;
    public $confirm = 0;
    public $lc = 0;

    public $total_available_action = 0;
    public function get_action_data(){
        foreach (get_object_vars($this) as $key => $value){
            if ($value){
                $this->total_available_action++;
            }
        }

        return array("total_available_action" => $this->total_available_action);
    }
}
class DocumentDashboardView extends Document {
    public $creator_name = "profiles.name as creator_name";
    public function __construct()
    {
        $this->document_id = "documents.document_id";
        $this->member_id = "documents.member_id";
        $this->type = "documents.type";
        $this->type_option = "documents.type_option";
        $this->payment_status = "documents.payment_status";
        $this->requisition_status = "documents.requisition_status";
        $this->delivery_status = "documents.delivery_status";
        $this->time = "documents.time";
    }
}

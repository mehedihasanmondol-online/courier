<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/16/2021
 * Time: 12:53 PM
 */

namespace App\StockInDraft\Model;

trait StockInDraftTrait{
    public $id = "";
    public $document_id = "";
    public $grand_total = "";
    public $actual_total_price = "";
    public $total_labor_cost = "";
    public $total_transport_cost = "";
    public $net_payable_amount = "";
    public $issue_date = "";
    public $note = "";
    public $memo_number = "";
    public $receive_document_id = "";
    public $receive_branch_id = "";
}

class StockInDraft
{
    use StockInDraftTrait;
}

class StockInDraftSchema implements \ModelInterface {
    use StockInDraftTrait;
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

class StockInDraftView extends StockInDraft {
    public function __construct()
    {
        $this->document_id = "requisition_drafts.document_id";
        $this->receive_document_id = "requisition_drafts.receive_document_id";
        $this->actual_total_price = "requisition_drafts.actual_total_price";

        $this->grand_total = "requisition_drafts.grand_total";
        $this->issue_date = "requisition_drafts.issue_date";
        $this->memo_number = "requisition_drafts.memo_number";
        $this->net_payable_amount = "requisition_drafts.net_payable_amount";
        $this->note = "requisition_drafts.note";

        $this->total_labor_cost = "requisition_drafts.total_labor_cost";
        $this->total_transport_cost = "requisition_drafts.total_transport_cost";
        $this->receive_branch_id = "requisition_drafts.receive_branch_id";

    }
}


class StockInDraftDocumentView extends StockInDraftView {
    public $member_id = "documents.member_id";
    public $receive_member_id = "receive_document.member_id as receive_member_id";
    public $time = "documents.time";
    public $branch_id = "documents.branch_id";
    public $check_status = "documents.check_status";
    public $requisition_status = "documents.requisition_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $sender_branch_name = "branches.name as sender_branch_name";
    public $sender_branch_address = "branches.address as sender_branch_address";

    public $receiver_branch_name = "receive_branch.name as receiver_branch_name";
    public $receiver_branch_address = "receive_branch.address as receiver_branch_address";




    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
    }
}

class StockInDraftDocumentCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $coordinator_names = "";
    public $coordinator_ids = "";
    public $items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $status_update_switch = 0;
    public $date_format_issue_date = "";
    public $activities = array();
}


class StockInDraftBasicView extends StockInDraft {
    public $receiver_name = "receive_branch.name as receiver_name";
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $requisition_status = "documents.requisition_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "requisition_drafts.document_id";
        $this->memo_number = "requisition_drafts.memo_number";
    }
}
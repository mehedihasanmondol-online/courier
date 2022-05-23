<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/15/2021
 * Time: 8:58 AM
 */

namespace App\StockIn\Model;

trait StockInTrait{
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
}

class StockIn
{
    use StockInTrait;
}

class RequisitionSchema implements \ModelInterface {
    use StockInTrait;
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

class StockInView extends StockIn {
    public function __construct()
    {
        $this->document_id = "requisitions.document_id";
        $this->receive_document_id = "requisitions.receive_document_id";
        $this->actual_total_price = "requisitions.actual_total_price";

        $this->grand_total = "requisitions.grand_total";
        $this->issue_date = "requisitions.issue_date";
        $this->memo_number = "requisitions.memo_number";
        $this->net_payable_amount = "requisitions.net_payable_amount";
        $this->note = "requisitions.note";

        $this->total_labor_cost = "requisitions.total_labor_cost";
        $this->total_transport_cost = "requisitions.total_transport_cost";

    }
}

class StockInDocumentView extends StockInView {
    public $member_id = "documents.member_id";
    public $receive_member_id = "receive_document.member_id as receive_member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $requisition_status = "documents.requisition_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $branch_id = "documents.branch_id";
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

class StockInDocumentCustomPropertyView{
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


class StockInBasicView extends StockIn {
    public $receiver_name = "receive_branch.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $requisition_status = "documents.requisition_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "requisitions.document_id";
        $this->memo_number = "requisitions.memo_number";
    }
}
class ReceiveBasicView extends StockInBasicView {
    public $receiver_name = "branches.name as receiver_name";

}

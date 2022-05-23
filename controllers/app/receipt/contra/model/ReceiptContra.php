<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/3/2021
 * Time: 11:18 AM
 */

namespace App\ReceiptContra\Model;

trait ReceiptContraTrait{
    public $id = "";
    public $document_id = "";
    public $receive_document_id = "";
    public $amount = "";
    public $issue_date = "";
    public $note = "";
    public $memo_number = "";
    public $bank_id = "";
    public $receive_bank_id = "";
}


class ReceiptContra
{
    use ReceiptContraTrait;
}

class ReceiptContraSchema implements \ModelInterface {
    use ReceiptContraTrait;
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

class ReceiptContraView extends ReceiptContra {
    public function __construct()
    {
        $this->document_id = "receipts_contra.document_id";
        $this->receive_document_id = "receipts_contra.receive_document_id";

        $this->issue_date = "receipts_contra.issue_date";
        $this->memo_number = "receipts_contra.memo_number";
        $this->note = "receipts_contra.note";

        $this->amount = "receipts_contra.amount";

    }
}

class ReceiptContraDocumentView extends ReceiptContraView {
    public $member_id = "documents.member_id";
    public $receive_member_id = "receive_document.member_id as receive_member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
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
    public $bank_name = "bank_info.name as bank_name";
    public $receive_bank_name = "receive_bank_info.name as receive_bank_name";




    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
    }
}

class ReceiptContraDocumentCustomPropertyView{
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
    public $date_format_issue_date = "";
    public $activities = array();
}


class ReceiptContraBasicView extends ReceiptContra {
    public $receiver_name = "receive_branch.name as receiver_name";
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "receipts_contra.document_id";
        $this->memo_number = "receipts_contra.memo_number";
    }
}
class ContraReceiveBasicView extends ReceiptContraBasicView {
    public $receiver_name = "branches.name as receiver_name";

}

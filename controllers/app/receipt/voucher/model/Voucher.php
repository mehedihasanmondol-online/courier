<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/14/2021
 * Time: 2:20 PM
 */

namespace App\Voucher\Model;


trait VoucherTrait{
    public $id = "";
    public $document_id = "";
    public $net_payable_amount = "";
    public $grand_total = "";
    public $total_paid_amount = "";
    public $bank_reconciliation = "";
    public $issue_date = "";
    public $note = "";
    public $memo_number = "";
    public $reference_profile_id = "";
}

class Voucher
{
    use VoucherTrait;
}

class VoucherSchema implements \ModelInterface {
    use VoucherTrait;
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


class VoucherView extends Voucher {
    public function __construct()
    {
        $this->document_id = "receipts.document_id";

        $this->issue_date = "receipts.issue_date";
        $this->memo_number = "receipts.memo_number";
        $this->net_payable_amount = "receipts.net_payable_amount";
        $this->bank_reconciliation = "receipts.bank_reconciliation";
        $this->grand_total = "receipts.grand_total";
        $this->total_paid_amount = "receipts.total_paid_amount";
        $this->note = "receipts.note";
        $this->reference_profile_id = "receipts.reference_profile_id";


    }
}

class VoucherDocumentView extends VoucherView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $branch_id = "documents.branch_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
    }
}

class VoucherDocumentCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $date_format_issue_date = "";
    public $activities = array();
    public $remain_adjustment_amount = 0;
    public $payment_amount = 0;
    public $payment_switch = 0;
    public $payment_button_text = 'Collection';
    public $payments = array();
}

class VoucherBasicView extends Voucher {
    public $member_id = "documents.member_id";
    public $receiver_name = "profiles.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "receipts.document_id";
        $this->memo_number = "receipts.memo_number";
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/12/2021
 * Time: 12:56 AM
 */

namespace App\PurchaseReturn\Model;

trait PurchaseReturnTrait{
    public $id = "";
    public $document_id = "";
    public $document_id_of = "";
    public $issue_date = "";
    public $net_payable_amount = "";
    public $round_amount = "";
    public $policy_reduce = "";
    public $total_fine = "";
    public $note = "";
    public $grand_total = "";
    public $total_policy_reduce = "";
    public $total_paid_amount = "";
    public $bank_reconciliation = "";

}


class PurchaseReturn
{
    use PurchaseReturnTrait;
}

class PurchaseReturnSchema implements \ModelInterface {
    use PurchaseReturnTrait;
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

class PurchaseReturnView extends PurchaseReturn {
    public function __construct()
    {
        $this->document_id = "bill_purchase_returns.document_id";
        $this->document_id_of = "bill_purchase_returns.document_id_of";
        $this->issue_date = "bill_purchase_returns.issue_date";
        $this->net_payable_amount = "bill_purchase_returns.net_payable_amount";
        $this->round_amount = "bill_purchase_returns.round_amount";
        $this->policy_reduce = "bill_purchase_returns.policy_reduce";
        $this->total_policy_reduce = "bill_purchase_returns.total_policy_reduce";
        $this->total_paid_amount = "bill_purchase_returns.total_paid_amount";
        $this->total_fine = "bill_purchase_returns.total_fine";
        $this->note = "bill_purchase_returns.note";
        $this->grand_total = "bill_purchase_returns.grand_total";
        $this->bank_reconciliation = "bill_purchase_returns.bank_reconciliation";
    }
}
class PurchaseReturnDocumentView extends PurchaseReturnView {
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
}

class PurchaseReturnCustomPropertyView{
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
    public $payment_amount = 0;
    public $payment_switch = 0;
    public $payment_button_text = 'Collection';
    public $activities = array();
    public $payments = array();
}

class PurchaseReturnBasicView extends PurchaseReturn {
    public $company_name = "vendor_profile.name as receiver_name";
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "bill_purchase_returns.document_id";
    }
}

class PurchaseReturnDeleteView extends PurchaseReturn {
    public function __construct()
    {
        $this->document_id = "bill_purchase_returns.document_id";
        $this->net_payable_amount = "bill_purchase_returns.net_payable_amount";
        $this->note = "bill_purchase_returns.note";

    }
}

class PurchaseReturnActivityBasicView {
    public $document_id = "bill_purchase_returns.document_id";

}

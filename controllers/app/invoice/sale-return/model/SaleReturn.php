<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/18/2021
 * Time: 3:27 PM
 */

namespace App\SaleReturn\Model;

trait SaleReturnTrait{
    public $id = "";
    public $document_id = "";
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


class SaleReturn
{
    use SaleReturnTrait;
}

class SaleReturnSchema implements \ModelInterface {
    use SaleReturnTrait;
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

class SaleReturnView extends SaleReturn {
    public function __construct()
    {
        $this->document_id = "invoice_sale_returns.document_id";
        $this->issue_date = "invoice_sale_returns.issue_date";
        $this->net_payable_amount = "invoice_sale_returns.net_payable_amount";
        $this->round_amount = "invoice_sale_returns.round_amount";
        $this->policy_reduce = "invoice_sale_returns.policy_reduce";
        $this->total_policy_reduce = "invoice_sale_returns.total_policy_reduce";
        $this->total_paid_amount = "invoice_sale_returns.total_paid_amount";
        $this->total_fine = "invoice_sale_returns.total_fine";
        $this->note = "invoice_sale_returns.note";
        $this->grand_total = "invoice_sale_returns.grand_total";
        $this->bank_reconciliation = "invoice_sale_returns.bank_reconciliation";
    }
}

class SaleReturnDocumentView extends SaleReturnView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";
    public $branch_id = "documents.branch_id";
}

class SaleReturnCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $items = array();
    public $activities = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $date_format_issue_date = "";
    public $payment_amount = 0;
    public $payment_switch = 0;
    public $payment_button_text = 'Payment';
    public $payments = array();
}


class SaleReturnBasicView extends SaleReturn {
    public $company_name = "customer_profile.name as receiver_name";
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "invoice_sale_returns.document_id";
    }
}
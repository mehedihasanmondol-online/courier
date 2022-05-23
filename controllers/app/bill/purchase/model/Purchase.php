<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/11/2021
 * Time: 12:16 PM
 */

namespace App\Purchase\Model;

trait PurchaseTrait{
    public $id = "";
    public $document_id = "";
    public $grand_total = "";
    public $actual_total_price = "";
    public $total_vat = "";
    public $total_labor_cost = "";
    public $total_transport_cost = "";
    public $total_commission = "";
    public $net_payable_amount = "";
    public $round_amount = "";
    public $issue_date = "";
    public $due_day = "";
    public $due_date = "";
    public $note = "";
    public $discount = "";
    public $discount_type = "";
    public $flat_discount = "";
    public $total_paid_amount = "";
    public $total_return_amount = "";
    public $payment_modes = "";
    public $bank_reconciliation = "";
    public $notify_date = "";
    public $memo_number = "";
    public $lc_number = "";
    public $lc_date = "";
    public $exchange_rate = "";
    public $exchange_currency = "";
}

class Purchase
{
    use PurchaseTrait;
}
class PurchaseSchema implements \ModelInterface {
    use PurchaseTrait;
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

class PurchaseView extends Purchase {
    public function __construct()
    {
        $this->document_id = "bill_purchases.document_id";
        $this->actual_total_price = "bill_purchases.actual_total_price";
        $this->bank_reconciliation = "bill_purchases.bank_reconciliation";

        $this->discount = "bill_purchases.discount";
        $this->discount_type = "bill_purchases.discount_type";
        $this->flat_discount = "bill_purchases.flat_discount";
        $this->grand_total = "bill_purchases.grand_total";
        $this->issue_date = "bill_purchases.issue_date";
        $this->memo_number = "bill_purchases.memo_number";
        $this->net_payable_amount = "bill_purchases.net_payable_amount";
        $this->note = "bill_purchases.note";
        $this->round_amount = "bill_purchases.round_amount";
        $this->total_vat = "bill_purchases.total_vat";
        $this->total_paid_amount = "bill_purchases.total_paid_amount";
        $this->total_return_amount = "bill_purchases.total_return_amount";
        $this->total_labor_cost = "bill_purchases.total_labor_cost";
        $this->total_transport_cost = "bill_purchases.total_transport_cost";
        $this->due_day = "bill_purchases.due_day";
    }
}

class PurchaseDocumentView extends PurchaseView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $payment_status = "documents.payment_status";
    public $check_status = "documents.check_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $branch_id = "documents.branch_id";
    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
        $this->exchange_currency = 'bill_purchases.exchange_currency';
        $this->exchange_rate = 'bill_purchases.exchange_rate';
        $this->lc_date = 'bill_purchases.lc_date';
        $this->lc_number = 'bill_purchases.lc_number';
    }
}

class PurchaseDocumentCustomPropertyView{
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
    public $return_adjustment = 0;
    public $lc_available = 0;
    public $lc_view = 0;
    public $customization = 0;
    public $date_format_issue_date = "";
    public $activities = array();
    public $payment_amount = 0;
    public $payment_switch = 0;
    public $payment_button_text = 'Payment';
    public $payments = array();
}

class PurchaseBasicView extends Purchase {
    public $company_name = "vendor_profile.name as receiver_name";
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "bill_purchases.document_id";
        $this->memo_number = "bill_purchases.memo_number";
    }
}

class PurchaseDashboardView extends Purchase {
    public $date = "HOUR(documents.time) as date";
    public function __construct()
    {
        $this->net_payable_amount = "bill_purchases.net_payable_amount as amount";
    }
}

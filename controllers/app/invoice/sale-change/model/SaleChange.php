<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/19/2021
 * Time: 8:29 AM
 */

namespace App\SaleChange\Model;

trait SaleChangeTrait{
    public $id = "";
    public $document_id = "";
    public $change_in_total = "";
    public $change_out_total = "";
    public $grand_total = "";
    public $net_payable_amount = "";
    public $round_amount = "";
    public $note = "";
    public $total_paid_amount = "";
    public $issue_date = "";
    public $bank_reconciliation = "";
    public $payment_amount = "";
    public $payment_type = "";

}


class SaleChange
{
    use SaleChangeTrait;
}

class SaleChangeSchema implements \ModelInterface {
    use SaleChangeTrait;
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

class SaleChangeView extends SaleChange {
    public function __construct()
    {
        $this->document_id = "invoice_delivery_changes.document_id";
        $this->net_payable_amount = "invoice_delivery_changes.net_payable_amount";
        $this->bank_reconciliation = "invoice_delivery_changes.bank_reconciliation";
        $this->issue_date = "invoice_delivery_changes.issue_date";
        $this->change_in_total = "invoice_delivery_changes.change_in_total";
        $this->change_out_total = "invoice_delivery_changes.change_out_total";
        $this->grand_total = "invoice_delivery_changes.grand_total";
        $this->total_paid_amount = "invoice_delivery_changes.total_paid_amount";
        $this->round_amount = "invoice_delivery_changes.round_amount";
        $this->note = "invoice_delivery_changes.note";
        $this->payment_amount = "invoice_delivery_changes.payment_amount";
        $this->payment_type = "invoice_delivery_changes.payment_type";

    }
}

class SaleChangeDocumentView extends SaleChangeView {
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


class SaleChangeCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $change_in_items = array();
    public $change_out_items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $date_format_issue_date = "";
    public $payment_amount = 0;
    public $payment_switch = 0;
    public $payment_button_text = 'Collection';
    public $payments = array();
    public $activities = array();
}

class SaleChangeBasicView extends SaleChange {
    public $company_name = "customer_profile.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "invoice_delivery_changes.document_id";
    }
}
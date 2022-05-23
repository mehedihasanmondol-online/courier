<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 8:12 AM
 */

namespace App\SaleDraft\Model;


use App\Sale\Model\SaleTrait;

class SaleDraft
{
    use SaleTrait;
}

class SaleDraftSchema implements \ModelInterface {
    use SaleTrait;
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


class SaleDraftView extends SaleDraft {
    public function __construct()
    {
        $this->document_id = "invoice_draft_sales.document_id";
        $this->actual_total_price = "invoice_draft_sales.actual_total_price";
        $this->bank_reconciliation = "invoice_draft_sales.bank_reconciliation";
        $this->bonus_total = "invoice_draft_sales.bonus_total";
        $this->discount = "invoice_draft_sales.discount";
        $this->discount_type = "invoice_draft_sales.discount_type";
        $this->flat_discount = "invoice_draft_sales.flat_discount";
        $this->grand_total = "invoice_draft_sales.grand_total";
        $this->issue_date = "invoice_draft_sales.issue_date";
        $this->memo_number = "invoice_draft_sales.memo_number";
        $this->net_payable_amount = "invoice_draft_sales.net_payable_amount";
        $this->note = "invoice_draft_sales.note";
        $this->round_amount = "invoice_draft_sales.round_amount";
        $this->vat = "invoice_draft_sales.vat";
        $this->vat_type = "invoice_draft_sales.vat_type";
        $this->total_vat = "invoice_draft_sales.total_vat";
        $this->total_paid_amount = "invoice_draft_sales.total_paid_amount";
        $this->total_labor_cost = "invoice_draft_sales.total_labor_cost";
        $this->total_transport_cost = "invoice_draft_sales.total_transport_cost";
        $this->due_day = "invoice_draft_sales.due_day";
    }
}

class SaleDraftCopyView extends SaleDraftView {
    public function __construct()
    {
        parent::__construct();
        $this->document_id = "";
    }
}




class SaleDraftDocumentView extends SaleDraftView {
    public $receiver_id = "documents.receiver_id";


}

class SaleDocumentCustomPropertyView{
    public $document_type_option_name = "";
    public $coordinator_ids = "";
    public $items = array();
    public $support_images = "";
    public $support_image_available = 0;
    public $date_format_issue_date = "";
}

class SaleDraftBasicView extends SaleDraft {
    public $company_name = "customer_profile.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "invoice_draft_sales.document_id";
    }
}

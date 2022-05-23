<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/31/2021
 * Time: 4:57 PM
 */

namespace App\SaleItem\Model;

trait SaleItemTrait{
    public $id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $unit_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $flat_rate = "";
    public $rate = "";
    public $line_total = "";
    public $vat = "";
    public $flat_vat = "";
    public $vat_type = "";
    public $grand_line_total = "";
    public $return_quantity = "";
    public $delivered_quantity = "";
    public $purchase_price_data = "";
    public $line_purchase_price = "";
    public $changed_quantity = "";
    public $canceled_quantity = "";
    public $bonus_quantity = "";
    public $bonus_amount = "";
    public $bonus_id = "";
    public $delivered_bonus_quantity = "";
}

class SaleItem
{
    use SaleItemTrait;
}

class SaleItemSchema implements \ModelInterface {
    use SaleItemTrait;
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

class SaleItemCopyView extends SaleItem {
    public function __construct()
    {
        $this->quantity = "invoice_sale_items.quantity";
        $this->bonus_quantity = "invoice_sale_items.bonus_quantity";
        $this->branch_item_id = "invoice_sale_items.branch_item_id";
        $this->unit_id = "invoice_sale_items.unit_id";
        $this->branch_item_size_id = "invoice_sale_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_sale_items.branch_item_inventory_type_id";
        $this->rate = "invoice_sale_items.rate";
        $this->flat_vat = "invoice_sale_items.flat_vat";
        $this->vat_type = "invoice_sale_items.vat_type";
    }
}

class SaleItemView extends SaleItem {
    public function __construct()
    {
        $this->quantity = "invoice_sale_items.quantity";
        $this->rate = "invoice_sale_items.rate";
        $this->line_total = "invoice_sale_items.line_total";
        $this->vat = "invoice_sale_items.vat";
        $this->grand_line_total = "invoice_sale_items.grand_line_total";
    }
}

class SaleItemDocumentView extends SaleItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public function __construct()
    {
        $this->unit_id = "invoice_sale_items.unit_id";
        $this->branch_item_size_id = "invoice_sale_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "invoice_sale_items.branch_item_inventory_type_id";
        $this->document_id = "invoice_sale_items.document_id";
        $this->quantity = "invoice_sale_items.quantity";
        $this->branch_item_id = "invoice_sale_items.branch_item_id";
        $this->flat_quantity = "invoice_sale_items.flat_quantity";
        $this->rate = "invoice_sale_items.rate";
        $this->line_total = "invoice_sale_items.line_total";
        $this->vat = "invoice_sale_items.vat";
        $this->flat_vat = "invoice_sale_items.flat_vat";
        $this->grand_line_total = "invoice_sale_items.grand_line_total";
        $this->bonus_quantity = "invoice_sale_items.bonus_quantity";
        $this->return_quantity = "invoice_sale_items.return_quantity";
        $this->changed_quantity = "invoice_sale_items.changed_quantity";
        $this->canceled_quantity = "invoice_sale_items.canceled_quantity";
        $this->delivered_quantity = "invoice_sale_items.delivered_quantity";
        $this->delivered_bonus_quantity = "invoice_sale_items.delivered_bonus_quantity";
    }
}

class SaleItemDocumentCustomPropertyView{
    public $return_possibility = 0;
    public $line_action = 0;
    public $adjustable_quantity = 0;
    public $undelivered_bonus_quantity = 0;
    public $selected_unit_adjustable_quantity = 0;
    public $selected_unit_bonus_quantity = 0;
    public $rack = true;
}


class SaleActualReportView extends SaleItem {
    public $cancel_amount = "invoice_sale_items.flat_rate * invoice_sale_items.canceled_quantity as cancel_amount";
    public $return_amount = "invoice_sale_items.flat_rate * invoice_sale_items.return_quantity as return_amount";
    public $change_amount = "invoice_sale_items.flat_rate * invoice_sale_items.changed_quantity as change_amount";

    public $brand = "brand_tag.tag as brand";
    public $receiver_name = "customer_profile.name as receiver_name";
    public $receiver_address = "customers.address as receiver_address";
    public $sale_person_name = "sale_person_profile.name as sale_person_name";
    public $model_number = "items.model_number";
    public $style = "items.style";
    public $item_name = "items.name as item_name";
    public $item_id = "items.item_id";
    public $default_unit_name = "item_units.unit_name as default_unit_name";
    public $time = "documents.time";
    public $issue_date = "invoice_sales.issue_date";
    public $document_member_id = "documents.member_id as document_member_id ";
    public $size = "size_tag.tag as size";

    public function __construct()
    {
        $this->flat_rate = "invoice_sale_items.flat_rate";
        $this->flat_quantity = "invoice_sale_items.flat_quantity";
        $this->line_total = "invoice_sale_items.line_total";
        $this->document_id = "invoice_sale_items.document_id";
        $this->bonus_amount = "invoice_sale_items.flat_rate * invoice_sale_items.bonus_quantity as bonus_amount";
    }
}

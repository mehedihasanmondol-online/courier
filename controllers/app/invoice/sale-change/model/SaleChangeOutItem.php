<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/19/2021
 * Time: 8:58 AM
 */

namespace App\SaleChangeOutItem\Model;


use App\SaleChange\Model\SaleChangeView;

trait SaleChangeOutItemTrait{
    public $id = "";
    public $document_id = "";
    public $challan_id = "";
    public $branch_item_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
    public $unit_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $rate = "";
    public $flat_rate = "";
    public $line_total = "";

}


class SaleChangeOutItem
{
    use SaleChangeOutItemTrait;
}

class SaleChangeOutItemSchema implements \ModelInterface {
    use SaleChangeOutItemTrait;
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

class SaleChangeOutItemView extends SaleChangeOutItem {
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_change_out_items.branch_item_id";
        $this->quantity = "invoice_delivery_change_out_items.quantity";
        $this->unit_id = "invoice_delivery_change_out_items.unit_id";
        $this->document_id = "invoice_delivery_change_out_items.document_id";
    }
}

class SaleChangeOutItemDocumentView extends SaleChangeOutItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $name = "items.name";
    public $item_id = "items.item_id";
    public $default_unit_id = "items.default_unit_id";
    public $bangla_item_name = "items.bangla_item_name";
    public $challan_member_id = "challan_document.member_id as challan_member_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_change_out_items.branch_item_id";
        $this->quantity = "invoice_delivery_change_out_items.quantity";
        $this->unit_id = "invoice_delivery_change_out_items.unit_id";
        $this->document_id = "invoice_delivery_change_out_items.document_id";
        $this->flat_quantity = "invoice_delivery_change_out_items.flat_quantity";
        $this->line_total = "invoice_delivery_change_out_items.line_total";
        $this->rate = "invoice_delivery_change_out_items.rate";
        $this->challan_id = "invoice_delivery_change_out_items.challan_id";

    }
}

class SaleChangeOutItemSaleDocumentView extends SaleChangeOutItemDocumentView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
}


class SaleChangeOutReportView extends SaleChangeOutItem {
    public $brand = "brand_tag.tag as brand";
    public $receiver_name = "customer_profile.name as receiver_name";
    public $receiver_address = "customers.address as receiver_address";
    public $sale_person_name = "sale_person_profile.name as sale_person_name";
    public $model_number = "items.model_number";
    public $item_name = "items.name as item_name";
    public $item_id = "items.item_id";
    public $default_unit_name = "item_units.unit_name as default_unit_name";
    public $time = "documents.time";
    public $document_member_id = "documents.member_id as document_member_id ";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";

    public function __construct()
    {
        $this->flat_rate = "invoice_delivery_change_out_items.flat_rate";
        $this->flat_quantity = "invoice_delivery_change_out_items.flat_quantity";
        $this->line_total = "invoice_delivery_change_out_items.flat_rate * invoice_delivery_change_out_items.flat_quantity as line_total";
        $this->document_id = "invoice_delivery_change_out_items.document_id";
        
    }
}

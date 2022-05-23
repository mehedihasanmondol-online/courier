<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/19/2021
 * Time: 8:47 AM
 */

namespace App\SaleChangeInItem\Model;

trait SaleChangeInItemTrait{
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


class SaleChangeInItem
{
    use SaleChangeInItemTrait;
}
class SaleChangeInItemSchema implements \ModelInterface {
    use SaleChangeInItemTrait;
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

class SaleChangeInItemView extends SaleChangeInItem {
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_change_in_items.branch_item_id";
        $this->quantity = "invoice_delivery_change_in_items.quantity";
        $this->unit_id = "invoice_delivery_change_in_items.unit_id";
        $this->document_id = "invoice_delivery_change_in_items.document_id";
    }
}

class SaleChangeInItemDocumentView extends SaleChangeInItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $name = "items.name";
    public $item_id = "items.item_id";
    public $default_unit_id = "items.default_unit_id";
    public $bangla_item_name = "items.bangla_item_name";
    public $challan_member_id = "challan_document.member_id as challan_member_id";
    public $sale_document_id = "invoice_delivery_challans.document_id_of as sale_document_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public function __construct()
    {
        $this->branch_item_id = "invoice_delivery_change_in_items.branch_item_id";
        $this->quantity = "invoice_delivery_change_in_items.quantity";
        $this->unit_id = "invoice_delivery_change_in_items.unit_id";
        $this->document_id = "invoice_delivery_change_in_items.document_id";
        $this->flat_quantity = "invoice_delivery_change_in_items.flat_quantity";
        $this->line_total = "invoice_delivery_change_in_items.line_total";
        $this->rate = "invoice_delivery_change_in_items.rate";
        $this->challan_id = "invoice_delivery_change_in_items.challan_id";

    }
}

class SaleChangeInItemSaleDocumentView extends SaleChangeInItemDocumentView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
}

class SaleChangeInItemBasicView {
    public $sale_document_id = "invoice_delivery_change_in_items.document_id";

}
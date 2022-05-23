<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/18/2021
 * Time: 3:43 PM
 */

namespace App\SaleReturnItem\Model;

trait SaleReturnItemTrait{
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
    public $line_total = "";

}


class SaleReturnItem
{
    use SaleReturnItemTrait;
}

class SaleReturnItemSchema implements \ModelInterface {
    use SaleReturnItemTrait;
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

class SaleReturnItemView extends SaleReturnItem {
    public function __construct()
    {
        $this->branch_item_id = "invoice_sale_return_items.branch_item_id";
        $this->quantity = "invoice_sale_return_items.quantity";
        $this->unit_id = "invoice_sale_return_items.unit_id";
        $this->document_id = "invoice_sale_return_items.document_id";
    }
}

class SaleReturnItemDocumentView extends SaleReturnItem {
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
        $this->branch_item_id = "invoice_sale_return_items.branch_item_id";
        $this->quantity = "invoice_sale_return_items.quantity";
        $this->unit_id = "invoice_sale_return_items.unit_id";
        $this->document_id = "invoice_sale_return_items.document_id";
        $this->flat_quantity = "invoice_sale_return_items.flat_quantity";
        $this->line_total = "invoice_sale_return_items.line_total";
        $this->rate = "invoice_sale_return_items.rate";
        $this->challan_id = "invoice_sale_return_items.challan_id";

    }
}
class SaleReturnItemSaleDocumentView extends SaleReturnItemDocumentView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";

}


class SaleReturnItemBasicView {
    public $document_id = "invoice_sale_return_items.document_id";

}
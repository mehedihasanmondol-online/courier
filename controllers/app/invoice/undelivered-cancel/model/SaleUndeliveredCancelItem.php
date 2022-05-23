<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/13/2021
 * Time: 2:37 PM
 */

namespace App\SaleUndeliveredCancelItem\Model;

use App\SaleUndeliveredCancel\Model\SaleUndeliveredCancelView;

trait SaleUndeliveredCancelItemTrait{
    public $id = "";
    public $unit_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $rate = "";
    public $line_total = "";
    public $remarks = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";

}


class SaleUndeliveredCancelItem
{
    use SaleUndeliveredCancelItemTrait;
}

class SaleUndeliveredCancelItemSchema implements \ModelInterface {
    use SaleUndeliveredCancelItemTrait;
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

class SaleUndeliveredCancelItemView extends SaleUndeliveredCancelItem {
    public function __construct()
    {
        $this->document_id = "invoice_undelivered_cancel_records.document_id";
        $this->quantity = "invoice_undelivered_cancel_items.quantity";
        $this->unit_id = "invoice_undelivered_cancel_items.unit_id";

    }
}

class SaleUndeliveredCancelItemDocumentView extends SaleUndeliveredCancelItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $name = "items.name";
    public $item_id = "items.item_id";
    public $default_unit_id = "items.default_unit_id";
    public $bangla_item_name = "items.bangla_item_name";
    public $sale_document_id = "invoice_undelivered_cancel_records.document_id_of as sale_document_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public function __construct()
    {
        $this->document_id = "invoice_undelivered_cancel_items.document_id";
        $this->branch_item_id = "invoice_undelivered_cancel_items.branch_item_id";
        $this->quantity = "invoice_undelivered_cancel_items.quantity";
        $this->unit_id = "invoice_undelivered_cancel_items.unit_id";
        $this->flat_quantity = "invoice_undelivered_cancel_items.flat_quantity";
        $this->rate = "invoice_undelivered_cancel_items.rate";
        $this->line_total = "invoice_undelivered_cancel_items.line_total";
        $this->remarks = "invoice_undelivered_cancel_items.remarks";

    }
}

class SaleUndeliveredCancelItemSaleDocumentView extends SaleUndeliveredCancelItemDocumentView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";

}


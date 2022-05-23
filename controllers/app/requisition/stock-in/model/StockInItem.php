<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/15/2021
 * Time: 9:10 AM
 */

namespace App\StockInItem\Model;

trait StockInItemTrait{
    public $id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $unit_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $rate = "";
    public $line_total = "";
    public $grand_line_total = "";
    public $delivered_quantity = "";
    public $delivered_unit_id = "";
}

class StockInItem
{
    use StockInItemTrait;
}

class StockInItemSchema implements \ModelInterface {
    use StockInItemTrait;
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

class StockInItemView extends StockInItem {
    public function __construct()
    {
        $this->quantity = "requisition_items.quantity";
        $this->rate = "requisition_items.rate";
        $this->line_total = "requisition_items.line_total";
        $this->grand_line_total = "requisition_items.grand_line_total";
    }
}

class StockInItemDocumentView extends StockInItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $delivered_unit_name = "delivered_unit.unit_name delivered_unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public function __construct()
    {
        $this->unit_id = "requisition_items.unit_id";
        $this->document_id = "requisition_items.document_id";
        $this->quantity = "requisition_items.quantity";
        $this->branch_item_id = "requisition_items.branch_item_id";
        $this->flat_quantity = "requisition_items.flat_quantity";
        $this->rate = "requisition_items.rate";
        $this->line_total = "requisition_items.line_total";
        $this->grand_line_total = "requisition_items.grand_line_total";
        $this->delivered_quantity = "requisition_items.delivered_quantity";
        $this->delivered_unit_id = "requisition_items.delivered_unit_id";
    }
}


<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/16/2021
 * Time: 11:01 PM
 */

namespace App\StockInDraftItem\Model;

trait StockInDraftItemTrait{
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

class StockInDraftItem
{
    use StockInDraftItemTrait;
}

class StockInDraftItemSchema implements \ModelInterface {
    use StockInDraftItemTrait;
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

class StockInDraftItemView extends StockInDraftItem {
    public function __construct()
    {
        $this->quantity = "requisition_draft_items.quantity";
        $this->rate = "requisition_draft_items.rate";
        $this->line_total = "requisition_draft_items.line_total";
        $this->grand_line_total = "requisition_draft_items.grand_line_total";
    }
}

class StockInDraftItemDocumentView extends StockInDraftItem {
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
        $this->unit_id = "requisition_draft_items.unit_id";
        $this->document_id = "requisition_draft_items.document_id";
        $this->quantity = "requisition_draft_items.quantity";
        $this->branch_item_id = "requisition_draft_items.branch_item_id";
        $this->flat_quantity = "requisition_draft_items.flat_quantity";
        $this->rate = "requisition_draft_items.rate";
        $this->line_total = "requisition_draft_items.line_total";
        $this->grand_line_total = "requisition_draft_items.grand_line_total";
        $this->delivered_quantity = "requisition_draft_items.delivered_quantity";
        $this->delivered_unit_id = "requisition_draft_items.delivered_unit_id";
    }
}

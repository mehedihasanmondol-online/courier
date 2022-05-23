<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/12/2021
 * Time: 2:00 PM
 */

namespace App\TransferItem\Model;

trait TransferItemTrait{
    public $id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
    public $unit_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $rate = "";
    public $line_total = "";
    public $grand_line_total = "";
}

class TransferItem
{
    use TransferItemTrait;
}
class TransferItemSchema implements \ModelInterface {
    use TransferItemTrait;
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

class TransferItemView extends TransferItem {
    public function __construct()
    {
        $this->quantity = "bill_transfer_items.quantity";
        $this->rate = "bill_transfer_items.rate";
        $this->line_total = "bill_transfer_items.line_total";
        $this->grand_line_total = "bill_transfer_items.grand_line_total";
    }
}

class TransferItemDocumentView extends TransferItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $size = "size_tag.tag as size";
    public $inventory_type = "inventory_type_tag.tag as inventory_type";
    public $document_member_id = "documents.member_id as document_member_id";
    public function __construct()
    {
        $this->unit_id = "bill_transfer_items.unit_id";
        $this->document_id = "bill_transfer_items.document_id";
        $this->quantity = "bill_transfer_items.quantity";
        $this->branch_item_id = "bill_transfer_items.branch_item_id";
        $this->flat_quantity = "bill_transfer_items.flat_quantity";
        $this->rate = "bill_transfer_items.rate";
        $this->line_total = "bill_transfer_items.line_total";
        $this->grand_line_total = "bill_transfer_items.grand_line_total";
    }
}


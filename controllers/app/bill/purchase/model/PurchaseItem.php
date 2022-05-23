<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/11/2021
 * Time: 4:10 PM
 */

namespace App\PurchaseItem\Model;

trait PurchaseItemTrait{
    public $id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $unit_id = "";
    public $quantity = "";
    public $flat_quantity = "";
    public $rate = "";
    public $line_total = "";
    public $vat = "";
    public $vat_amount = "";
    public $vat_type = "";
    public $grand_line_total = "";
    public $return_quantity = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
}

class PurchaseItem
{
    use PurchaseItemTrait;
}

class PurchaseItemSchema implements \ModelInterface {
    use PurchaseItemTrait;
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
class PurchaseItemView extends PurchaseItem {
    public function __construct()
    {
        $this->quantity = "bill_purchase_items.quantity";
        $this->rate = "bill_purchase_items.rate";
        $this->line_total = "bill_purchase_items.line_total";
        $this->vat = "bill_purchase_items.vat";
        $this->grand_line_total = "bill_purchase_items.grand_line_total";
    }
}

class PurchaseItemDocumentView extends PurchaseItem {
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
        $this->unit_id = "bill_purchase_items.unit_id";
        $this->branch_item_size_id = "bill_purchase_items.branch_item_size_id";
        $this->branch_item_inventory_type_id = "bill_purchase_items.branch_item_inventory_type_id";
        $this->document_id = "bill_purchase_items.document_id";
        $this->quantity = "bill_purchase_items.quantity";
        $this->branch_item_id = "bill_purchase_items.branch_item_id";
        $this->flat_quantity = "bill_purchase_items.flat_quantity";
        $this->rate = "bill_purchase_items.rate";
        $this->line_total = "bill_purchase_items.line_total";
        $this->vat = "bill_purchase_items.vat";
        $this->grand_line_total = "bill_purchase_items.grand_line_total";
        $this->return_quantity = "bill_purchase_items.return_quantity";
    }
}

class PurchaseItemDocumentCustomPropertyView{
    public $returnable_quantity = 0;
    public $line_action = 0;
    public $selected_unit_returnable_quantity = 0;
}

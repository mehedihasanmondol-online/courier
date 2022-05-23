<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:50 PM
 */

namespace App\DamageItem\Model;


trait DamageItemTrait{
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
}


class DamageItem
{
    use DamageItemTrait;
}
class DamageItemSchema implements \ModelInterface {
    use DamageItemTrait;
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
class DamageItemView extends DamageItem {
    public function __construct()
    {
        $this->quantity = "bill_damage_out_items.quantity";
        $this->rate = "bill_damage_out_items.rate";
        $this->line_total = "bill_damage_out_items.line_total";
    }
}

class DamageItemDocumentView extends DamageItem {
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
        $this->unit_id = "bill_damage_out_items.unit_id";
        $this->document_id = "bill_damage_out_items.document_id";
        $this->quantity = "bill_damage_out_items.quantity";
        $this->branch_item_id = "bill_damage_out_items.branch_item_id";
        $this->flat_quantity = "bill_damage_out_items.flat_quantity";
        $this->rate = "bill_damage_out_items.rate";
        $this->line_total = "bill_damage_out_items.line_total";
    }
}


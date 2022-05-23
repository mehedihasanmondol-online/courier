<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:50 PM
 */

namespace App\RawToFinishGoodsItem\Model;


trait RawToFinishGoodsItemTrait{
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


class RawToFinishGoodsItem
{
    use RawToFinishGoodsItemTrait;
}
class RawToFinishGoodsItemSchema implements \ModelInterface {
    use RawToFinishGoodsItemTrait;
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
class RawToFinishGoodsItemView extends RawToFinishGoodsItem {
    public function __construct($table_name="manufacture_raw_to_finish_goods_items")
    {
        $this->quantity = $table_name.".quantity";
        $this->rate = $table_name.".rate";
        $this->line_total = $table_name.".line_total";
    }
}

class RawToFinishGoodsItemDocumentView extends RawToFinishGoodsItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public $size = "size_tag.tag as size";
    public function __construct($table_name="manufacture_raw_to_finish_goods_items")
    {
        $this->unit_id = $table_name.".unit_id";
        $this->document_id = $table_name.".document_id";
        $this->quantity = $table_name.".quantity";
        $this->branch_item_id = "$table_name.branch_item_id";
        $this->branch_item_inventory_type_id = "$table_name.branch_item_inventory_type_id";
        $this->branch_item_size_id = "$table_name.branch_item_size_id";
        $this->flat_quantity = "$table_name.flat_quantity";
        $this->rate = "$table_name.rate";
        $this->line_total = "$table_name.line_total";
    }
}


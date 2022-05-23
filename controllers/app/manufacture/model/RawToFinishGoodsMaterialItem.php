<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:50 PM
 */

namespace App\FinishGoodsRawMaterialItem\Model;

use App\RawToFinishGoodsItem\Model\RawToFinishGoodsItemTrait;

class FinishGoodsRawMaterialItem
{
    use RawToFinishGoodsItemTrait;
}
class FinishGoodsRawMaterialItemSchema implements \ModelInterface {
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
class FinishGoodsRawMaterialItemView extends FinishGoodsRawMaterialItem {
    public function __construct()
    {
        $this->quantity = "manufacture_finish_goods_raw_material_items.quantity";
        $this->rate = "manufacture_finish_goods_raw_material_items.rate";
        $this->line_total = "manufacture_finish_goods_raw_material_items.line_total";
    }
}

class FinishGoodsRawMaterialItemDocumentView extends FinishGoodsRawMaterialItem {
    public $brand = "brand_tag.tag as brand";
    public $unit_name = "item_units.unit_name";
    public $default_unit_name = "default_unit_info.unit_name as default_unit_name";
    public $name = "items.name";
    public $bangla_item_name = "items.bangla_item_name";
    public $default_unit_id = "items.default_unit_id";
    public $item_id = "items.item_id";
    public $document_member_id = "documents.member_id as document_member_id";
    public $size = "size_tag.tag as size";
    public function __construct()
    {
        $this->unit_id = "manufacture_finish_goods_raw_material_items.unit_id";
        $this->document_id = "manufacture_finish_goods_raw_material_items.document_id";
        $this->quantity = "manufacture_finish_goods_raw_material_items.quantity";
        $this->branch_item_id = "manufacture_finish_goods_raw_material_items.branch_item_id";
        $this->flat_quantity = "manufacture_finish_goods_raw_material_items.flat_quantity";
        $this->rate = "manufacture_finish_goods_raw_material_items.rate";
        $this->line_total = "manufacture_finish_goods_raw_material_items.line_total";
    }
}


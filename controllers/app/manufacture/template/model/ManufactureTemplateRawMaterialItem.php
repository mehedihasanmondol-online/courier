<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 8:25 AM
 */

namespace App\ManufactureTemplateRawMaterial\Model;

use App\ManufactureTemplateFinishGoods\Model\ManufactureTemplateFinishGoodsTrait;

trait ManufactureTemplateRawMaterialTrait{
    use ManufactureTemplateFinishGoodsTrait;
}

class ManufactureTemplateRawMaterial
{
    use ManufactureTemplateRawMaterialTrait;
}
class ManufactureTemplateRawMaterialSchema implements \ModelInterface {
    use ManufactureTemplateRawMaterialTrait;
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

class ManufactureTemplateRawMaterialView extends ManufactureTemplateRawMaterial {
    public $size = "size_tag.tag as size";
    public $unit = "item_units.unit_name as unit";
    public $item_name = "items.name as item_name";
    public function __construct()
    {
        $this->template_row_id = "manufacture_template_raw_materials.template_row_id";
        $this->item_id = "manufacture_template_raw_materials.item_id";
        $this->quantity = "manufacture_template_raw_materials.quantity";
        $this->size_id = "manufacture_template_raw_materials.size_id";
        $this->unit_id = "manufacture_template_raw_materials.unit_id";
    }
}

class ManufactureTemplateRawMaterialBranchItemView extends ManufactureTemplateRawMaterial {
    public $branch_item_id = "branch_items.branch_item_id";
    public $branch_item_size_id = "branch_item_sizes.branch_item_size_id";
    public $rate = "items.purchase_price as rate";
    public function __construct()
    {
        $this->template_row_id = "manufacture_template_raw_materials.template_row_id";
        $this->quantity = "manufacture_template_raw_materials.quantity";
        $this->unit_id = "manufacture_template_raw_materials.unit_id";
    }
}

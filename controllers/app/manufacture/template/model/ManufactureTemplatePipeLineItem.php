<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 8:25 AM
 */

namespace App\ManufactureTemplatePipeLineItem\Model;

use App\ManufactureTemplateFinishGoods\Model\ManufactureTemplateFinishGoodsTrait;

trait ManufactureTemplatePipeLineItemTrait{
    use ManufactureTemplateFinishGoodsTrait;
}

class ManufactureTemplatePipeLineItem
{
    use ManufactureTemplatePipeLineItemTrait;
}
class ManufactureTemplatePipeLineItemSchema implements \ModelInterface {
    use ManufactureTemplatePipeLineItemTrait;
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

class ManufactureTemplatePipeLineItemView extends ManufactureTemplatePipeLineItem {
    public $size = "size_tag.tag as size";
    public $unit = "item_units.unit_name as unit";
    public $item_name = "items.name as item_name";
    public function __construct()
    {
        $this->template_row_id = "manufacture_template_pipeline_items.template_row_id";
        $this->item_id = "manufacture_template_pipeline_items.item_id";
        $this->quantity = "manufacture_template_pipeline_items.quantity";
        $this->size_id = "manufacture_template_pipeline_items.size_id";
        $this->unit_id = "manufacture_template_pipeline_items.unit_id";
    }
}

class ManufactureTemplatePipeLineItemBranchItemView extends ManufactureTemplatePipeLineItem {
    public $branch_item_id = "branch_items.branch_item_id";
    public $branch_item_size_id = "branch_item_sizes.branch_item_size_id";
    public $rate = "items.purchase_price as rate";
    public function __construct()
    {
        $this->template_row_id = "manufacture_template_pipeline_items.template_row_id";
        $this->quantity = "manufacture_template_pipeline_items.quantity";
        $this->unit_id = "manufacture_template_pipeline_items.unit_id";
    }
}

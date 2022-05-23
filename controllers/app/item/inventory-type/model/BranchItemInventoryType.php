<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:50 AM
 */

namespace App\BranchItemInventoryType\Model;

trait BranchItemInventoryTypeTrait{
    public $id = "";
    public $branch_id = "";
    public $item_id = "";
    public $item_inventory_type_id = "";
    public $branch_item_inventory_type_id = "";
    public $branch_item_id = "";
    public $stock = "";
    public $stock_value = "";
    public $time = "";
    public $active = "";
}

class BranchItemInventoryType
{
    use BranchItemInventoryTypeTrait;
}

class BranchItemInventoryTypeSchema implements \ModelInterface{
    use BranchItemInventoryTypeTrait;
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

class BranchItemInventoryTypeView {
    use BranchItemInventoryTypeTrait;
    public $inventory_type_name = 'inventory_type_tag.tag as inventory_type_name';
    public $inventory_type = 'inventory_type_tag.tag as inventory_type';
    public function __construct()
    {
        $this->branch_item_id = "branch_item_inventory_types.branch_item_id";
        $this->branch_item_inventory_type_id = "branch_item_inventory_types.branch_item_inventory_type_id";
        $this->item_inventory_type_id = "branch_item_inventory_types.item_inventory_type_id";
        $this->item_id = "branch_item_inventory_types.item_id";
        $this->branch_id = "branch_item_inventory_types.branch_id";
        $this->active = "branch_item_inventory_types.active";
        $this->stock = "stock_update.accural_balance as stock";

    }
}

class BranchItemInventoryTypeBranchItemView {
    use BranchItemInventoryTypeTrait;
    public $inventory_type = "inventory_type_tag.tag as inventory_type";

    public function __construct()
    {
        $this->branch_item_id = "branch_item_inventory_types.branch_item_id";
        $this->branch_item_inventory_type_id = "branch_item_inventory_types.branch_item_inventory_type_id";
        $this->item_inventory_type_id = "branch_item_inventory_types.item_inventory_type_id";
        $this->item_id = "branch_item_inventory_types.item_id";
        $this->stock = "branch_item_inventory_types.stock";

    }
}


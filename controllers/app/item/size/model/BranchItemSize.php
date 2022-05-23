<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:50 AM
 */

namespace App\BranchItemSize\Model;

trait BranchItemSizeTrait{
    public $id = "";
    public $branch_id = "";
    public $item_id = "";
    public $item_size_id = "";
    public $branch_item_size_id = "";
    public $branch_item_id = "";
    public $stock = "";
    public $stock_value = "";
    public $time = "";
    public $active = "";
}

class BranchItemSize
{
    use BranchItemSizeTrait;
}

class BranchItemSizeSchema implements \ModelInterface{
    use BranchItemSizeTrait;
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

class BranchItemSizeView {
    use BranchItemSizeTrait;
    public $size_name = 'size_tag.tag as size_name';
    public $size = 'size_tag.tag as size';
    public function __construct()
    {
        $this->branch_item_id = "branch_item_sizes.branch_item_id";
        $this->branch_item_size_id = "branch_item_sizes.branch_item_size_id";
        $this->item_size_id = "branch_item_sizes.item_size_id";
        $this->item_id = "branch_item_sizes.item_id";
        $this->branch_id = "branch_item_sizes.branch_id";
        $this->active = "branch_item_sizes.active";
        $this->stock = "stock_update.accural_balance as stock";

    }
}

class BranchItemSizeBranchItemView {
    use BranchItemSizeTrait;
    public $size = "size_tag.tag as size";

    public function __construct()
    {
        $this->branch_item_id = "branch_item_sizes.branch_item_id";
        $this->branch_item_size_id = "branch_item_sizes.branch_item_size_id";
        $this->item_size_id = "branch_item_sizes.item_size_id";
        $this->item_id = "branch_item_sizes.item_id";
        $this->stock = "branch_item_sizes.stock";

    }
}


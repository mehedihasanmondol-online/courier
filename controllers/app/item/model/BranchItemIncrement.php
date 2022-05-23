<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/9/2021
 * Time: 9:12 AM
 */

namespace App\BranchItemIncrement\Model;

trait BranchItemIncrementTrait{
    public $id = "";
    public $branch_item_id = "";
    public $quantity = "";
    public $unit_id = "";
    public $flat_quantity = "";
    public $time = "";
    public $rate = "";
    public $document_id = "";
    public $branch_item_size_id = "";
    public $branch_item_inventory_type_id = "";
}

class BranchItemIncrement
{
    use BranchItemIncrementTrait;
}

class BranchItemIncrementSchema implements \ModelInterface{
    use BranchItemIncrementTrait;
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

class BranchItemIncrementView {
    use BranchItemIncrementTrait;

    public function __construct()
    {
        $this->quantity = "branch_item_increments.quantity";
        $this->rate = "branch_item_increments.rate";
        $this->time = "branch_item_increments.time";

    }
}

class BranchItemIncrementMigrationView {
    use BranchItemIncrementTrait;

    public function __construct()
    {
        $this->branch_item_id = "branch_item_increments.branch_item_id";
        $this->unit_id = "branch_item_increments.unit_id";
        $this->flat_quantity = "branch_item_increments.flat_quantity";
        $this->quantity = "branch_item_increments.quantity";
        $this->rate = "branch_item_increments.rate";
        $this->branch_item_size_id = "branch_item_increments.branch_item_size_id";
        $this->branch_item_inventory_type_id = "branch_item_increments.branch_item_inventory_type_id";
        $this->document_id = "branch_item_increments.document_id";

    }
}

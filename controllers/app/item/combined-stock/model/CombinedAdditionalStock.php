<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:50 AM
 */

namespace App\CombinedAdditionalStock\Model;

trait CombinedAdditionalStockTrait{
    public $id = "";
    public $combined_stock_id = "";
    public $branch_item_id = "";
    public $size_id = "";
    public $inventory_type_id = "";
    public $stock = "";
    public $stock_value = "";
    public $active = "";
    public $item_id = "";
    public $branch_id = "";
}

class CombinedAdditionalStock
{
    use CombinedAdditionalStockTrait;
}

class CombinedAdditionalStockSchema implements \ModelInterface{
    use CombinedAdditionalStockTrait;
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

class CombinedAdditionalStockView {
    use CombinedAdditionalStockTrait;
    public function __construct()
    {
        $this->branch_item_id = "combined_additional_stocks.branch_item_id";
        $this->size_id = "combined_additional_stocks.size_id";
        $this->inventory_type_id = "combined_additional_stocks.inventory_type_id";
        $this->combined_stock_id = "combined_additional_stocks.combined_stock_id";
        $this->stock = "stock_update.accural_balance as stock";

    }
}

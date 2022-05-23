<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/25/2021
 * Time: 10:51 AM
 */

namespace App\DocumentBaseStock\Model;

trait DocumentBaseStockTrait{
    public $id = "";
    public $branch_id = "";
    public $document_id = "";
    public $branch_item_id = "";
    public $additional_stock_id = "";
    public $stock = "";
    public $rate = "";
    public $active = "";
}


class DocumentBaseStock
{
    use DocumentBaseStockTrait;
}

class DocumentBaseStockSchema implements \ModelInterface{
    use DocumentBaseStockTrait;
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


class DocumentBaseStockView {
    use DocumentBaseStockTrait;

    public function __construct($table_name='document_base_stocks')
    {
        $this->id = "$table_name.id";
        $this->branch_item_id = "$table_name.branch_item_id";
        $this->additional_stock_id = "$table_name.additional_stock_id";
        $this->stock = "$table_name.stock";
        $this->rate = "$table_name.rate";

    }
}

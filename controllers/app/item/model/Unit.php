<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

namespace App\Unit\Model;

trait UnitTrait
{
    public $id = "";
    public $item_id = "";
    public $unit_name = "";
    public $unit_amount = "";
    public $active = "";
    public $time = "";

}


class Unit
{
    use UnitTrait;
}

class UnitSchema implements \ModelInterface{
    use UnitTrait;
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

class UnitView {
    use UnitTrait;

    public function __construct()
    {
        $this->id = "item_units.id";
        $this->unit_name = "item_units.unit_name";
        $this->unit_amount = "item_units.unit_amount";

    }
}

class UnitListView {
    use UnitTrait;

    public function __construct()
    {
        $this->id = "item_units.id";
        $this->item_id = "item_units.item_id";
        $this->unit_name = "item_units.unit_name";
        $this->unit_amount = "item_units.unit_amount";

    }
}


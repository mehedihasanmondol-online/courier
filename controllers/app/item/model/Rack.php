<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

namespace App\Rack\Model;

trait RackTrait
{
    public $id = "";
    public $item_id = "";
    public $rack_id = "";
    public $active = "";
    public $time = "";

}


class Rack
{
    use RackTrait;
}

class RackSchema implements \ModelInterface{
    use RackTrait;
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

class RackView {
    use RackTrait;

    public $rack_name = "tags.tag as rack_name";
    public function __construct()
    {
        $this->rack_id = "item_racks.rack_id";

    }
}

class RackDataTableView {
    use RackTrait;

    public $rack_name = "tags.tag as rack_name";
    public function __construct()
    {
        $this->rack_id = "item_racks.rack_id";
        $this->item_id = "item_racks.item_id";

    }
}


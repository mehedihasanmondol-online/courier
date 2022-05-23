<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

namespace App\ItemInventoryType\Model;

trait ItemInventoryTypeTrait
{
    public $id = "";
    public $item_id = "";
    public $inventory_type_id = "";
    public $active = "";
    public $time = "";

}


class ItemInventoryType
{
    use ItemInventoryTypeTrait;
}

class ItemInventoryTypeSchema implements \ModelInterface{
    use ItemInventoryTypeTrait;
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

class ItemInventoryTypeView {
    use ItemInventoryTypeTrait;
    public $inventory_type = "inventory_type_tag.tag as inventory_type";

    public function __construct()
    {
        $this->inventory_type_id = "item_inventory_types.inventory_type_id";
        $this->item_id = "item_inventory_types.item_id";
        $this->id = "item_inventory_types.id";

    }
}




<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

namespace App\ItemSize\Model;

trait ItemSizeTrait
{
    public $id = "";
    public $item_id = "";
    public $size_id = "";
    public $active = "";
    public $time = "";

}


class ItemSize
{
    use ItemSizeTrait;
}

class ItemSizeSchema implements \ModelInterface{
    use ItemSizeTrait;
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

class ItemSizeView {
    use ItemSizeTrait;
    public $size = "size_tag.tag as size";

    public function __construct()
    {
        $this->size_id = "item_sizes.size_id";
        $this->item_id = "item_sizes.item_id";
        $this->id = "item_sizes.id";

    }
}




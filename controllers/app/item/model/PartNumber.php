<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

namespace App\PartNumber\Model;

trait PartNumberTrait
{
    public $id = "";
    public $item_id = "";
    public $part_number_id = "";
    public $active = "";
    public $time = "";

}


class PartNumber
{
    use PartNumberTrait;
}

class PartNumberSchema implements \ModelInterface{
    use PartNumberTrait;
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

class PartNumberView {
    use PartNumberTrait;

    public $part_number = "tags.tag as part_number";
    public function __construct()
    {
        $this->part_number_id = "item_part_numbers.part_number_id";

    }
}

class PartNumberDataTableView {
    use PartNumberTrait;

    public $part_number = "tags.tag as part_number";
    public function __construct()
    {
        $this->part_number_id = "item_part_numbers.part_number_id";
        $this->item_id = "item_part_numbers.item_id";

    }
}


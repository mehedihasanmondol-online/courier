<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/18/2021
 * Time: 9:20 PM
 */

namespace App\BusinessType\Model;

trait BusinessTypeTrait{
    public $id = "";
    public $name = "";
    public $settings = "";
    public $active = "";
    public $time = "";
    public $stock_category = "";

}
class BusinessType
{
    use BusinessTypeTrait;
}

class BusinessTypeSchema implements \ModelInterface {
    use BusinessTypeTrait;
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

class BusinessTypeView extends BusinessType {
    public function __construct()
    {
        $this->name = "business_categories.name";
        $this->id = "business_categories.id";
        $this->stock_category = "business_categories.stock_category";
        $this->settings = "business_categories.settings";
    }
}

class BusinessTypePropertyView extends BusinessTypeView {
    public $primary_accounts = true;
    public $secondary_accounts = true;
}

class BusinessTypeDataTableView extends BusinessType {
    public function __construct()
    {
        $this->name = "business_categories.name";
        $this->active = "business_categories.active";
        $this->time = "business_categories.time";
        $this->id = "business_categories.id";
    }
}

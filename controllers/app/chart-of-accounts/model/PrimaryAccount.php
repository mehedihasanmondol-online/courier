<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/19/2021
 * Time: 12:01 PM
 */

namespace App\PrimaryAccount\Model;

trait PrimaryAccountTrait{
    public $id = "";
    public $business_type_id = "";
    public $description = "";
    public $icon = "";
    public $name = "";
    public $active = "";
    public $time = "";
}

class PrimaryAccount
{
    use PrimaryAccountTrait;
}
class PrimaryAccountSchema implements \ModelInterface {
    use PrimaryAccountTrait;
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

class PrimaryAccountView extends PrimaryAccount {
    public function __construct()
    {
        $this->name = "primary_accounts.name";
        $this->business_type_id = "primary_accounts.business_type_id";
        $this->id = "primary_accounts.id";
        $this->description = "primary_accounts.description";
    }
}
class PrimaryAccountListView extends PrimaryAccount {
    public function __construct()
    {
        $this->name = "primary_accounts.name";
        $this->business_type_id = "primary_accounts.business_type_id";
        $this->id = "primary_accounts.id";
        $this->description = "primary_accounts.description";
    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/6/2021
 * Time: 10:26 PM
 */

namespace App\AccountsMask\Model;

trait AccountsMaskTrait{
    public $id = "";
    public $mask = "";
    public $accounts_id = "";
    public $business_type_id = "";

}

class AccountsMask
{
    use AccountsMaskTrait;
}


class AccountsMaskSchema implements \ModelInterface {
    use AccountsMaskTrait;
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

class AccountsMaskView extends AccountsMask {
    public function __construct()
    {
        $this->id = "accounts_mask.id";
        $this->mask = "accounts_mask.mask";
        $this->accounts_id = "accounts_mask.accounts_id";
    }
}

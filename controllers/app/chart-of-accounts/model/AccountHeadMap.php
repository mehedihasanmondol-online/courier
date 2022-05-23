<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/23/2021
 * Time: 2:40 PM
 */

namespace App\AccountHeadMap\Model;

trait AccountHeadMapTrait{
    public $id = "";
    public $business_type_id = "";
    public $account_id = ""; // as left side for map
    public $document_type_option_id = "";
    public $document_element_id = "";
    public $transaction_method = "";  ///left side and right side
    public $transaction_type = ""; //left side
    public $adjustment_account_id = ""; //right side
    public $adjustment_transaction_type = ""; // right side

}

class AccountHeadMap
{
    use AccountHeadMapTrait;
}

class AccountHeadMapSchema implements \ModelInterface {
    use AccountHeadMapTrait;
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
class AccountHeadMapView extends AccountHeadMap {
    public function __construct()
    {
        $this->id = "accounts_head_map.id";
        $this->business_type_id = "accounts_head_map.business_type_id";
        $this->account_id = "accounts_head_map.account_id";
        $this->document_type_option_id = "accounts_head_map.document_type_option_id";
        $this->transaction_method = "accounts_head_map.transaction_method";
        $this->transaction_type = "accounts_head_map.transaction_type";
        $this->adjustment_account_id = "accounts_head_map.adjustment_account_id";
        $this->adjustment_transaction_type = "accounts_head_map.adjustment_transaction_type";
    }
}

class AccountHeadMapListView extends AccountHeadMap {
    public $default_map = "accounts_default_map.accounts_head_map_id";
    public $default_map_id = "accounts_default_map.id as default_map_id";
    public function __construct()
    {
        $this->id = "accounts_head_map.id";
        $this->business_type_id = "accounts_head_map.business_type_id";
        $this->account_id = "accounts_head_map.account_id";
        $this->document_type_option_id = "accounts_head_map.document_type_option_id";
        $this->document_element_id = "accounts_head_map.document_element_id";
        $this->transaction_method = "accounts_head_map.transaction_method";
        $this->transaction_type = "accounts_head_map.transaction_type";
        $this->adjustment_account_id = "accounts_head_map.adjustment_account_id";
        $this->adjustment_transaction_type = "accounts_head_map.adjustment_transaction_type";
    }
}




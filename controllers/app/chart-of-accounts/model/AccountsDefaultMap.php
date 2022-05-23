<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/24/2021
 * Time: 1:15 PM
 */

namespace App\AccountsDefaultMap\Model;

trait AccountsDefaultMapTrait{
    public $id = "";
    public $secondary_account_id = "";
    public $document_type_option_id = "";
    public $accounts_head_map_id = "";
    public $business_type_id = "";

}

class AccountsDefaultMap
{
    use AccountsDefaultMapTrait;
}

class AccountsDefaultMapSchema implements \ModelInterface {
    use AccountsDefaultMapTrait;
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

class AccountsDefaultMapView extends AccountsDefaultMap {
    public function __construct()
    {
        $this->id = "accounts_default_map.id";
        $this->secondary_account_id = "accounts_default_map.secondary_account_id";
        $this->document_type_option_id = "accounts_default_map.document_type_option_id";
        $this->accounts_head_map_id = "accounts_default_map.accounts_head_map_id";

    }
}


class AccountsDefaultMapsView extends AccountsDefaultMap {
    public $transaction_method = "accounts_head_map.transaction_method";
    public $account_id = "accounts_head_map.account_id";
    public $transaction_type = "accounts_head_map.transaction_type";
    public $adjustment_account_id = "accounts_head_map.adjustment_account_id";
    public $adjustment_transaction_type = "accounts_head_map.adjustment_transaction_type";
    public function __construct()
    {
        $this->secondary_account_id = "accounts_default_map.secondary_account_id";
        $this->document_type_option_id = "accounts_head_map.document_type_option_id";
        $this->business_type_id = "accounts_default_map.business_type_id";

    }
}


<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/14/2021
 * Time: 2:29 PM
 */

namespace App\VoucherItem\Model;

trait VoucherItemTrait{
    public $id = "";
    public $document_id = "";
    public $account_id = "";
    public $amount = "";
}


class VoucherItem
{
    use VoucherItemTrait;
}

class VoucherItemSchema implements \ModelInterface {
    use VoucherItemTrait;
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
class VoucherItemView extends VoucherItem {
    public function __construct()
    {
        $this->account_id = "receipt_items.account_id";
        $this->amount = "receipt_items.amount";
    }
}

class VoucherItemDocumentView extends VoucherItem {
    public $account_name = "account_info.name as account_name";
    public function __construct()
    {
        $this->document_id = "receipt_items.document_id";
        $this->account_id = "receipt_items.account_id";
        $this->amount = "receipt_items.amount";

    }
}



<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/4/2021
 * Time: 6:57 PM
 */

namespace App\BankCashIncrement\Model;

trait BankCashIncrementTrait{
    public $id = "";
    public $document_id = "";
    public $bank_id = "";
    public $amount = "";
    public $active = "";
    public $time = "";

}


class BankCashIncrement
{
    use BankCashIncrementTrait;
}

class BankCashIncrementSchema implements \ModelInterface
{
    use BankCashIncrementTrait;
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

class BankCashIncrementView extends BankCashIncrement {
    public function __construct()
    {
        $this->id = "bank_cash_increments.id";
        $this->amount = "bank_cash_increments.amount";
        $this->bank_id = "bank_cash_increments.bank_id";


    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/4/2021
 * Time: 6:57 PM
 */

namespace App\BranchBankCash\Model;

trait BranchBankTrait{
    public $id = "";
    public $branch_id = "";
    public $bank_id = "";
    public $active = "";
    public $time = "";

}


class BranchBankCash
{
    use BranchBankTrait;
}

class BranchBankCashSchema implements \ModelInterface
{
    use BranchBankTrait;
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

class BranchBankCashView extends BranchBankCash {
    public function __construct()
    {
        $this->id = "branch_bank_cashes.id";
        $this->branch_id = "branch_bank_cashes.branch_id";
        $this->bank_id = "branch_bank_cashes.bank_id";


    }
}

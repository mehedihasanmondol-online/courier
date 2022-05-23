<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 5:12 PM
 */

namespace App\AccountsLastUpdate\Model;

trait AccountsLastUpdateTrait{
    public $id = "";
    public $account_id = "";
    public $branch_id = "";
    public $user_id = "";
    public $service_id = "";
    public $additional_service_id = "";
    public $connector_id = "";
    public $accural_balance = "";
    public $cash_equivalent_balance = "";
    public $cash_balance = "";
    public $total_accural_balance_credit = "";
    public $total_cash_equivalent_balance_credit = "";
    public $total_cash_balance_credit = "";
    public $total_accural_balance_debit = "";
    public $total_cash_equivalent_balance_debit = "";
    public $total_cash_balance_debit = "";

}

class AccountsLastUpdate
{
    use AccountsLastUpdateTrait;
}

class AccountsLastUpdateSchema implements \ModelInterface {
    use AccountsLastUpdateTrait;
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

class AccountsLastUpdateView extends AccountsLastUpdate {
    public function __construct()
    {
        $this->id = "accounts_last_updates.id";
        $this->branch_id = "accounts_last_updates.branch_id";
        $this->account_id = "accounts_last_updates.account_id";
        $this->user_id = "accounts_last_updates.user_id";
        $this->service_id = "accounts_last_updates.service_id";
        $this->additional_service_id = "accounts_last_updates.additional_service_id";
        $this->connector_id = "accounts_last_updates.connector_id";

        $this->accural_balance = "accounts_last_updates.accural_balance";
        $this->cash_equivalent_balance = "accounts_last_updates.cash_equivalent_balance";
        $this->cash_balance = "accounts_last_updates.cash_balance";
        $this->total_accural_balance_credit = "accounts_last_updates.total_accural_balance_credit";
        $this->total_accural_balance_debit = "accounts_last_updates.total_accural_balance_debit";
        $this->total_cash_equivalent_balance_credit = "accounts_last_updates.total_cash_equivalent_balance_credit";
        $this->total_cash_equivalent_balance_debit = "accounts_last_updates.total_cash_equivalent_balance_debit";
        $this->total_cash_balance_credit = "accounts_last_updates.total_cash_balance_credit";
        $this->total_cash_balance_debit = "accounts_last_updates.total_cash_balance_debit";

    }
}

class AccountsLastUpdateListView extends AccountsLastUpdate {
    public function __construct()
    {
        $this->branch_id = "accounts_last_updates.branch_id";
        $this->account_id = "accounts_last_updates.account_id";
        $this->user_id = "accounts_last_updates.user_id";
        $this->additional_service_id = "accounts_last_updates.additional_service_id";
        $this->accural_balance = "accounts_last_updates.accural_balance";
        $this->cash_equivalent_balance = "accounts_last_updates.cash_equivalent_balance";
        $this->cash_balance = "accounts_last_updates.cash_balance";
        $this->total_accural_balance_credit = "accounts_last_updates.total_accural_balance_credit";
        $this->total_accural_balance_debit = "accounts_last_updates.total_accural_balance_debit";
        $this->total_cash_equivalent_balance_credit = "accounts_last_updates.total_cash_equivalent_balance_credit";
        $this->total_cash_equivalent_balance_debit = "accounts_last_updates.total_cash_equivalent_balance_debit";
        $this->total_cash_balance_credit = "accounts_last_updates.total_cash_balance_credit";
        $this->total_cash_balance_debit = "accounts_last_updates.total_cash_balance_debit";
    }
}


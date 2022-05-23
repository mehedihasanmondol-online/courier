<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 5:59 PM
 */

namespace App\AccountsEndingBalance\Model;

trait AccountsEndingBalanceTrait{
    public $id = "";
    public $user_id = "";
    public $service_id = "";
    public $additional_service_id = "";
    public $connector_id = "";
    public $account_id = "";
    public $branch_id = "";
    public $time = "";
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

class AccountsEndingBalance
{
    use AccountsEndingBalanceTrait;
}

class AccountsEndingBalanceSchema implements \ModelInterface {
    use AccountsEndingBalanceTrait;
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

class AccountsEndingBalanceView extends AccountsEndingBalance {
    public function __construct()
    {
        $this->id = "accounts_ending_balances.id";
        $this->user_id = "accounts_ending_balances.user_id";
        $this->service_id = "accounts_ending_balances.service_id";
        $this->additional_service_id = "accounts_ending_balances.additional_service_id";
        $this->connector_id = "accounts_ending_balances.connector_id";
        $this->account_id = "accounts_ending_balances.account_id";
        $this->branch_id = "accounts_ending_balances.branch_id";
        $this->time = "accounts_ending_balances.time";

        $this->accural_balance = "accounts_ending_balances.accural_balance";
        $this->cash_equivalent_balance = "accounts_ending_balances.cash_equivalent_balance";
        $this->cash_balance = "accounts_ending_balances.cash_balance";
        $this->total_accural_balance_credit = "accounts_ending_balances.total_accural_balance_credit";
        $this->total_accural_balance_debit = "accounts_ending_balances.total_accural_balance_debit";
        $this->total_cash_equivalent_balance_credit = "accounts_ending_balances.total_cash_equivalent_balance_credit";
        $this->total_cash_equivalent_balance_debit = "accounts_ending_balances.total_cash_equivalent_balance_debit";
        $this->total_cash_balance_credit = "accounts_ending_balances.total_cash_balance_credit";
        $this->total_cash_balance_debit = "accounts_ending_balances.total_cash_balance_debit";

    }
}

class AccountsEndingBalanceAccuralReportView extends AccountsEndingBalance {
    public $amount = "accounts_ending_balances.accural_balance as amount";
    public $total_debit = "accounts_ending_balances.total_accural_balance_debit as total_debit";
    public $total_credit = "accounts_ending_balances.total_accural_balance_credit as total_credit";
    public function __construct()
    {
        $this->id = "accounts_ending_balances.id";
        $this->user_id = "accounts_ending_balances.user_id";
        $this->account_id = "accounts_ending_balances.account_id";
        $this->branch_id = "accounts_ending_balances.branch_id";

        $this->time = "accounts_ending_balances.time";
        
    }
}
class AccountsEndingBalanceCashReportView extends AccountsEndingBalance {
    public $amount = "accounts_ending_balances.cash_balance as amount";
    public $total_debit = "accounts_ending_balances.total_cash_balance_debit as total_debit";
    public $total_credit = "accounts_ending_balances.total_cash_balance_credit as total_credit";
    public function __construct()
    {
        $this->id = "accounts_ending_balances.id";
        $this->user_id = "accounts_ending_balances.user_id";
        $this->account_id = "accounts_ending_balances.account_id";
        $this->branch_id = "accounts_ending_balances.branch_id";

        $this->time = "accounts_ending_balances.time";
        
    }
}

class AccountsEndingBalanceCashEquivalentReportView extends AccountsEndingBalance {
    public $amount = "accounts_ending_balances.cash_equivalent_balance as amount";
    public $total_debit = "accounts_ending_balances.total_cash_equivalent_balance_debit as total_debit";
    public $total_credit = "accounts_ending_balances.total_cash_equivalent_balance_credit as total_credit";
    public function __construct()
    {
        $this->id = "accounts_ending_balances.id";
        $this->user_id = "accounts_ending_balances.user_id";
        $this->account_id = "accounts_ending_balances.account_id";
        $this->branch_id = "accounts_ending_balances.branch_id";

        $this->time = "accounts_ending_balances.time";
        
    }
}


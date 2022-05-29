<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/20/2021
 * Time: 2:07 PM
 */

class Dashboard
{
    public $assistant;

    public $secondary_account_id;
    public $settings;
    public $start_date = "";
    public $end_date = "";
    public $account_ids = array();
    public $branch_ids = array();
    public $user_ids = array();
    public $transaction_method = '';
    public $limit = 0;

    public $bank_account_ids = array();
    public $receivable_account_ids = array();
    public $payable_account_ids = array();
    public $delivery_charge_account_ids = array();
    public $cod_commission_account_ids = array();

    public $parcel_account_ids = array();
    public $delivered_account_ids = array();
    public $pending_account_ids = array();
    public $return_account_ids = array();
    public $cash_account_ids = array();

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();

        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
        $this->secondary_account_id = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

        $account_types_data = (new AccountHead($this->assistant->crud->connection))->get_secondary_accounts_heads($this->secondary_account_id);
        foreach ($account_types_data as $account_type){
            $this->cash_account_ids[] = $account_type['id'];
        }

        $this->payable_account_ids[] = $accounts_mask_instance->get_mask_account_id("accounts_payable",$get_mask_list);
        $this->receivable_account_ids[] = $accounts_mask_instance->get_mask_account_id("accounts_receivable",$get_mask_list);
        $this->delivery_charge_account_ids[] = $accounts_mask_instance->get_mask_account_id("delivery_charge",$get_mask_list);
        $this->cod_commission_account_ids[] = $accounts_mask_instance->get_mask_account_id("cod_commission",$get_mask_list);


        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->stock_business_type_id);
        $this->delivered_account_ids[] = $accounts_mask_instance->get_mask_account_id("delivered",$get_mask_list);
        $this->parcel_account_ids[] = $accounts_mask_instance->get_mask_account_id("parcel",$get_mask_list);
        $this->pending_account_ids[] = $accounts_mask_instance->get_mask_account_id("pending",$get_mask_list);
        $this->return_account_ids[] = $accounts_mask_instance->get_mask_account_id("return",$get_mask_list);



        $this->start_date = date("Y-m-d");
        $this->end_date = $this->start_date;



    }

    public function get_total($account_ids,$endings){
        $array_instance = new ArrayAction();
        $total = 0;
        foreach ($account_ids as $account_id){
            foreach ($array_instance->filter_in_array($endings,array("account_id" => $account_id)) as $ending){
                $total += $ending['amount'];
            }
        }
        return $total;
    }

    public function get_report($offset=0){
        $debugger = new Debugger();


        try{

            $finance_account_ids = array_merge($this->cod_commission_account_ids,$this->receivable_account_ids,$this->payable_account_ids,$this->delivery_charge_account_ids);
            $stock_account_ids = array_merge($this->parcel_account_ids,$this->delivered_account_ids,$this->pending_account_ids,$this->return_account_ids);
            $finance_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances($finance_account_ids,$this->branch_ids,$this->user_ids,array(), "accural",$this->start_date);
            $bank_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances($this->bank_account_ids,$this->branch_ids,$this->user_ids,array(), "cash_equivalent",$this->start_date);
            $stock_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances($stock_account_ids,$this->branch_ids,$this->user_ids,array(), "accural",$this->start_date);

            $array_instance = new ArrayAction();
            $bank_debit = 0;
            $bank_credit = 0;
            foreach ($this->bank_account_ids as $account_id){
                foreach ($array_instance->filter_in_array($bank_ending_balances,array("account_id" => $account_id)) as $ending){
                    $bank_debit += $ending['total_debit'];
                    $bank_credit += $ending['total_credit'];
                }
            }

            $debugger->data = array(
                array(
                    "name" => "Payable",
                    "total" => $this->get_total($this->payable_account_ids,$finance_ending_balances)
                ),
                array(
                    "name" => "Receivable",
                    "total" => $this->get_total($this->receivable_account_ids,$finance_ending_balances)
                ),
                array(
                    "name" => "Earning",
                    "total" => $this->get_total($this->delivery_charge_account_ids,$finance_ending_balances) + $this->get_total($this->cod_commission_account_ids,$finance_ending_balances)
                ),
                array(
                    "name" => "Parcel",
                    "total" => $this->get_total($this->parcel_account_ids,$stock_ending_balances)
                ),
                array(
                    "name" => "Delivered",
                    "total" => $this->get_total($this->delivered_account_ids,$stock_ending_balances)
                ),
                array(
                    "name" => "Pending",
                    "total" => $this->get_total($this->pending_account_ids,$stock_ending_balances)
                ),
                array(
                    "name" => "Return",
                    "total" => $this->get_total($this->return_account_ids,$stock_ending_balances)
                ),
                array(
                    "name" => "Cash in",
                    "total" => $bank_debit
                ),
                array(
                    "name" => "Cash out",
                    "total" => $bank_credit
                ),


            );

            $debugger->status = 1;



        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }
}
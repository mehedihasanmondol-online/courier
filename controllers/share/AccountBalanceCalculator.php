<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 3/1/2022
 * Time: 10:33 AM
 */

class AccountBalanceCalculator
{
    public $assistant;
    public $assets_names;
    public $expense_names;
    public $array_instance;
    public function __construct($assistant)
    {
        if (!$assistant){
            $this->assistant = new CommonAssistant();
        }

        $account_alternate_name_instance = new AccountsAlternativeName();

        $this->assets_names = $account_alternate_name_instance->assets_names;
        $this->expense_names =$account_alternate_name_instance->expense_names;
        $this->array_instance = new ArrayAction();

    }

    public function calculate($starting_balance,$entries,$data_generate=false,$primary_account_name=""){

        $result = array(
            "starting" => $starting_balance,
            "ending" => $starting_balance,
            "total_debit" => 0,
            "total_credit" => 0,
            "change" => 0,
            "data" => array()
        );

        foreach ($entries as $index => $item){
            if (
                strlen($this->array_instance->index_number_in_list($this->assets_names,strtolower($item['primary_account_name'] ?? $primary_account_name))) or
                strlen($this->array_instance->index_number_in_list($this->expense_names,strtolower($item['primary_account_name'] ?? $primary_account_name)))
            ){
                if ($item['transaction_type'] == "debit"){
                    $result['ending'] += $item['amount'];
                    $result['total_debit'] += $item['amount'];
                    $result['change'] += $item['amount'];

                }
                else{
                    $result['ending'] -= $item['amount'];
                    $result['change'] -= $item['amount'];
                    $result['total_credit'] += $item['amount'];
                }
            }
            else{
                if ($item['transaction_type'] == "credit"){
                    $result['ending'] += $item['amount'];
                    $result['change'] += $item['amount'];
                    $result['total_credit'] += $item['amount'];
                }
                else{
                    $result['ending'] -= $item['amount'];
                    $result['change'] -= $item['amount'];
                    $result['total_debit'] += $item['amount'];
                }
            }
            if ($data_generate){
                $entries[$index]['line_balance'] = $this->assistant->number->amount($result['ending']);
            }
        }

        if ($data_generate){
            $result['data'] = $entries;
        }
        return $result;




    }
}
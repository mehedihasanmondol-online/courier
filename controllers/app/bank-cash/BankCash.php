<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 7:56 PM
 */

class BankCash
{

    function bank_cash_types($type=""){
        $array_instance = new ArrayAction();
        $data = array(
            array(
                "name" => "Bank",
                "label" => "bank",
            ),
            array(
                "name" => "Mobile bank",
                "label" => "mobile_bank",
            ),
            array(
                "name" => "Cash",
                "label" => "cash",
            ),
//            array(
//                "name" => "Wallet",
//                "label" => "self",
//            ),
//            array(
//                "name" => "Cash on delivery",
//                "label" => "cash_on_delivery",
//            ),


        );
        if ($type){
            $keys = array(
                "label" => $type
            );
            $filter = $array_instance->filter_in_array($data,$keys,false);
            return $filter;
        }
        else{
            return $data;
        }
    }

    function get_bank_cashes($branch_id){
        $debugger = new Debugger();
        $debugger->data = (new AccountHead())->bank_type_heads($branch_id);
        $debugger->status = 1;
        return $debugger;
    }
}
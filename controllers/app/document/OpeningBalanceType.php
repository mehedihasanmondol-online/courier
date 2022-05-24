<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:23 AM
 */

class OpeningBalanceType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Opening balance",6,"opening_balance");

//        $this->add_document_option("stock",17,"stock",( new OpeningBalanceStockOption())->options);
        $this->add_document_option("user",18,"user",( new OpeningBalanceUserOption())->options);
        $this->add_document_option("bank cash",19,"bank_cash",( new OpeningBalanceBankCashOption())->options);
    }

    function set_document_meta($name, $id,$label)
    {
        // TODO: Implement set_document_meta() method.
        $this->set_meta($name,$id,$label);
    }

    function add_document_option($name, $id,$label,$options=array())
    {
        // TODO: Implement add_document_option() method.
        $this->add_option($name,$id,$label,$options);
    }
}
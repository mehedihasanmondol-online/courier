<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 12:19 PM
 */

class WithdrawalType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Withdrawal",9,"withdrawal");
        $this->add_document_option("Merchant withdrawal",42,"merchant",( new MerchantOption())->options,array());
        $this->add_document_option("Rider withdrawal",43,"rider",( new RiderOption())->options,array());
        $this->add_document_option("Payment",44,"payment_withdrawal",( new PaymentWithdrawalOption())->options,array());

    }

    function set_document_meta($name, $id,$label)
    {
        // TODO: Implement set_document_meta() method.
        $this->set_meta($name,$id,$label);
    }
    function add_document_option($name, $id,$label,$options=array(),$switches=array())
    {
        // TODO: Implement add_document_option() method.
        $this->add_option($name,$id,$label,$options,$switches);
    }
}

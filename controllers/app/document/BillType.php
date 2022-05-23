<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:31 PM
 */

class BillType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Purchase",2,"bill");

        $this->add_document_option("Bill",6,"purchase",( new PurchaseBillOption())->options,(new PurchaseBillOptionSwitch())->switch_list());
        $this->add_document_option("Purchase return",7,"return",(new PurchaseReturnOption())->options,(new PurchaseReturnOptionSwitch())->switch_list());
        $this->add_document_option("Stock transfer",8,"transfer",(new TransferBillOption())->options,(new TransferBillOptionSwitch())->switch_list());
        $this->add_document_option("Stock received",9,"receive",(new ReceiveBillOption())->options);
        $this->add_document_option("Damage memo",10,"damage",(new MerchantOption())->options,(new DamageOutOptionSwitch())->switch_list());
//        $this->add_document_option("Bill money receipt",33,"bill_money_receipt",array(),array());
//        $this->add_document_option("Return money receipt",34,"bill_return_money_receipt",array(),array());
    }

    function set_document_meta($name, $id, $label)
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
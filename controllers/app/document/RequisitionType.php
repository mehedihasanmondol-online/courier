<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:50 PM
 */

class RequisitionType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Requisition",3,"requisition");

//        $this->add_document_option("Sale requisition",11,"sale",( new SaleRequisitionOption())->options);
        $this->add_document_option("Stock in voucher",12,"stock-in",(new StockInVoucherOption())->options,(new StockInOptionSwitch())->switch_list());
        $this->add_document_option("Stock out voucher",13,"stock-out",(new StockOutVoucherOption())->options,(new StockOutOptionSwitch())->switch_list());

        $this->add_document_option("Stock in receive",23,"stock-in-receive",(new StockInVoucherReceiveOption())->options);
        $this->add_document_option("Stock out receive",24,"stock-out-receive",(new StockOutReceiveVoucherOption())->options);
        $this->add_document_option("Stock in draft",25,"stock-in-draft",array(),(new StockInDraftOptionSwitch())->switch_list());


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
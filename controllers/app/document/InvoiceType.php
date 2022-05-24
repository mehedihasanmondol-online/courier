<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 12:19 PM
 */

class InvoiceType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Sales",1,"invoice");

        $this->add_document_option("Parcel",1,"courier",( new CourierInvoiceOption())->options,array());
        $this->add_document_option("Request",2,"courier_request",array(),array());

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

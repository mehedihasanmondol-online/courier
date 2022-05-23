<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:02 AM
 */

class PaymentType implements DocumentTypeMeta
{
    use DocumentTypeMetaTrait;
    public function __construct()
    {
        $this->set_document_meta("Payment",7,"payment");

        $this->add_document_option("1",22,"all",array());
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
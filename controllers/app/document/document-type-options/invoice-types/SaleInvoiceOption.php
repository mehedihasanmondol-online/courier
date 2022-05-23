<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 2:53 PM
 */

class SaleInvoiceOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("transport cost",1);
            $this->add_element("discount",2);
            $this->add_element("vat",3);
            $this->add_element("item",4);
            $this->add_element("collection",5,'secondary_account');
            $this->add_element("round amount",6);
            $this->add_element("labor cost",62);

        }

    }

}
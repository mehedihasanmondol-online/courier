<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:35 PM
 */

class PurchaseBillOption 
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("transport cost",23);
            $this->add_element("labor cost",64);
            $this->add_element("discount",24);
            $this->add_element("vat",25);
            $this->add_element("item",26);
            $this->add_element("Payment",28,'secondary_account');
            $this->add_element("round amount",29);
            $this->add_element("Inventory value",101);
        }
        else{
            $this->add_element("stock item",27);
//            $this->add_element("size stock item",84);
        }

    }
}
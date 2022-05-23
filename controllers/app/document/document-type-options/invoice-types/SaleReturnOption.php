<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:04 PM
 */

class SaleReturnOption 
{
    use DocumentElementMetaTrait;

    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",8);
            $this->add_element("policy reduce",10);
            $this->add_element("payment",11,'secondary_account');
            $this->add_element("round amount",12);
            $this->add_element("Inventory value",105);
        }
        else{
            $this->add_element("stock item",9);
//            $this->add_element("size stock item",92);
        }

    }
}
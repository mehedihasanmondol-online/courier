<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:40 PM
 */

class PurchaseReturnOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",30);
            $this->add_element("Return fine",32);
            $this->add_element("collection",33,'secondary_account');
            $this->add_element("round amount",34);
            $this->add_element("Purchase price or inventory value",71);
//            $this->add_element("Inventory value",102);
        }
        else{
            $this->add_element("stock item",31);
//            $this->add_element("size stock item",85);
        }




    }

}
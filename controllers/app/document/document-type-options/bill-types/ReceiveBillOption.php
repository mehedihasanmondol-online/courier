<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:46 PM
 */

class ReceiveBillOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Inventory value",39);
//            $this->add_element("round amount",41);
        }
        else{
            $this->add_element("stock item",40);
//            $this->add_element("size stock item",86);
        }


    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:26 AM
 */

class OpeningBalanceStockOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Inventory value",58);
        }
        else{
            $this->add_element("stock",59);
//            $this->add_element("size stock",95);
        }


    }

   
}
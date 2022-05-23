<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:48 PM
 */

class DamageOutOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
//            $this->add_element("Inventory value",42);
            $this->add_element("Purchase price or inventory value",70);
        }
        else{
            $this->add_element("stock item",43);
//            $this->add_element("size stock item",83);
        }

    }
}
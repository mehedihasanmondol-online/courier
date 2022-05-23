<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:00 AM
 */

class StockOutReceiveVoucherOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",68);
        }
        else{
            $this->add_element("size stock item",99);
        }
    }
    
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:59 PM
 */

class StockInVoucherReceiveOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",66);
        }
        else{
            $this->add_element("stock item",67);
            $this->add_element("size stock item",97);
        }


    }
    
}
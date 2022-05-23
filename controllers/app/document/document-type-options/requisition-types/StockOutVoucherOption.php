<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:00 AM
 */

class StockOutVoucherOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",48);
            $this->add_element("Purchase price",75);
        }
        else{
            $this->add_element("size stock item",100);
        }
    }
    
}
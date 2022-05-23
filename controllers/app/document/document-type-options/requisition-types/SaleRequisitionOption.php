<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:56 PM
 */

class SaleRequisitionOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("item",44);
        }
        else{
            $this->add_element("stock item",45);
            $this->add_element("size stock item",96);
        }


    }
    
}
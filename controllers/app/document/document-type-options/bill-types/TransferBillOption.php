<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:43 PM
 */

class TransferBillOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
//            $this->add_element("Inventory value",35);
//            $this->add_element("transport cost",37);
//            $this->add_element("round amount",38);
//            $this->add_element("labor amount",65);
            $this->add_element("Purchase price or inventory value",72);
        }
        else{
            $this->add_element("stock item",36);
//            $this->add_element("size stock item",87);
        }


    }

}
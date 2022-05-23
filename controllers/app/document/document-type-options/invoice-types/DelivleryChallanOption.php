<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:26 PM
 */

class DelivleryChallanOption 
{
    use DocumentElementMetaTrait;

    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Purchase price or inventory value",73);

        }
        else{
            $this->add_element("stock item",7);
            $this->add_element("bonus stock item",63);

//            $this->add_element("size stock item",90);
//            $this->add_element("bonus size stock item",91);


        }

    }

    
}
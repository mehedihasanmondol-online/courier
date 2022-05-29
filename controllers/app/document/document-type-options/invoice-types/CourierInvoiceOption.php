<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 2:53 PM
 */

class CourierInvoiceOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("delivery charge",1);
            $this->add_element("cash on delivery commission",2);
            $this->add_element("collection",3,'secondary_account');
            $this->add_element("Pickup rider commission",4);
            $this->add_element("return fine",5);
            $this->add_element("return fine commission",6);
            $this->add_element("Delivery rider commission",7);

        }
        else{
            $this->add_element("parcel",120);
            $this->add_element("delivered",121);
            $this->add_element("pending",122);
            $this->add_element("return",123);


        }


    }

}
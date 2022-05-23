<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:10 PM
 */

class DeliveryChangeOption 
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("change in item",13);
            $this->add_element("change out item",15);
            $this->add_element("payment",17,'secondary_account');
            $this->add_element("collection",18,'secondary_account');
            $this->add_element("payment round amount",19);
            $this->add_element("collection round amount",20);
            $this->add_element("Purchase price or change out inventory value",74);

            $this->add_element("change in inventory value",103);
//            $this->add_element("change out inventory value",104);
        }
        else{
            $this->add_element("change in stock item",14);
            $this->add_element("change out stock item",16);

//            $this->add_element("change in size stock item",88);
//            $this->add_element("change out size stock item",89);

        }

    }

}
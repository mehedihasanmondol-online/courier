<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:48 PM
 */

class RiderOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Pickup rider withdrawal",117);
            $this->add_element("Delivery rider withdrawal",119);
        }
    }
}
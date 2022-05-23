<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:27 AM
 */

class OpeningBalanceUserOption 
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial") {
            $this->add_element("customer balance", 60);
            $this->add_element("supplier balance", 78);
        }
    }

  
}
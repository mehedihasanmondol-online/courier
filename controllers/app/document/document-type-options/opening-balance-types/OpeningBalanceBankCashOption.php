<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:30 AM
 */

class OpeningBalanceBankCashOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial") {
            $this->add_element("balance", 61, 'secondary_account');
        }
    }
    
}
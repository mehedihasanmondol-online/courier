<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 11:48 PM
 */

class MerchantOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Merchant withdrawal",116);
        }


    }
}
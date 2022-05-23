<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/15/2021
 * Time: 9:16 AM
 */

class TransferEarningOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("amount",79);
        }

    }
}
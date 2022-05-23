<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:05 AM
 */

class RawToPipeLineOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Raw materials",106);
            $this->add_element("Pipeline",107);
        }
        else{
            $this->add_element("Raw materials stock",108);
            $this->add_element("Pipeline stock",109);
        }


    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:05 AM
 */

class PipeLineToFinishGoodsOption
{
    use DocumentElementMetaTrait;
    public function __construct()
    {
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial"){
            $this->add_element("Pipeline",112);
            $this->add_element("Finish goods",113);
        }
        else{
            $this->add_element("Pipeline stock",114);
            $this->add_element("Finish goods stock",115);
        }


    }

}
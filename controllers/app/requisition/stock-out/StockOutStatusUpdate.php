<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/16/2021
 * Time: 11:41 AM
 */

class StockOutStatusUpdate extends StockInStatusUpdate
{

    public function __construct($connection = null)
    {
        parent::__construct($connection);
        $this->document_type_option_id = 13;
        $this->receive_document_type_option_id = 24;
    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/14/2021
 * Time: 8:29 PM
 */

class ReceiptCollectionFromCustomer extends ReceiptCollection
{
    public function __construct($connection = null)
    {
        parent::__construct($connection);
        $this->document_type_option_id = 29;
    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/8/2021
 * Time: 8:47 AM
 */

class ToBeReceivedBalanceReport extends ToBePaidBalanceReport
{
    public function __construct($connection = null)
    {
        parent::__construct($connection);
        $this->alternate = true;
    }

}
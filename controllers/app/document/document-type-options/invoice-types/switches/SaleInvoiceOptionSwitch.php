<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/18/2021
 * Time: 1:45 PM
 */

class SaleInvoiceOptionSwitch extends \App\Document\Model\DocumentActionSwitch
{
    use DocumentOptionSwitchIdTrait;

    public function __construct()
    {
        $this->delete = 1;
        $this->cancel = 1;
        $this->delivery = 1;
        $this->edit = 1;
        $this->check = 1;
        $this->clone = 1;
        $this->payment = 1;
    }

}
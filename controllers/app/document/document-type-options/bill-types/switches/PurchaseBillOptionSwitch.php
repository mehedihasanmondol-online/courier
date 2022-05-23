<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/18/2021
 * Time: 4:00 PM
 */

class PurchaseBillOptionSwitch extends \App\Document\Model\DocumentActionSwitch
{
    use DocumentOptionSwitchIdTrait;

    public function __construct()
    {
        $this->delete = 1;
        $this->edit = 1;
        $this->check = 1;
        $this->payment = 1;
        $this->return = 1;
        $this->lc = 1;
    }
}
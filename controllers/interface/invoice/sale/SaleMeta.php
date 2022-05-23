<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/10/2021
 * Time: 3:30 PM
 */


class SaleMeta
{
}

class SaleChangeViewMeta
{
    public $delivered_items = array();
    public $undelivered_items = array();
    public $cancel_items = array();
    public $return_items = array();
    public $change_in_items = array();
    public $change_out_items = array();
    public $payments = array();

    public $undelivered_available = 0;
    public $all_change_available = 0;

}


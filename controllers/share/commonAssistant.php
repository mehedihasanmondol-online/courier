<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 6:15 PM
 */

class CommonAssistant
{
    public $crud;
    public $time;
    public $client;
    public $number;

    function __construct($connection=null)
    {
        $this->crud = new Crud($connection);
        $this->time = new Time();
        $this->client = new Client();
        $this->number = new NumberAction();
    }
    function print_line($value){
        print_r("<br>".$value);
    }
    function print_array($value){
        echo "<pre>";
        print_r($value);
    }


}
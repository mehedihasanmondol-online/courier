<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/20/2021
 * Time: 2:44 PM
 */

class DashboardCardMeta
{
    public $data = array();
    public $name = "";
    public $total = "";
    public $link = "#";
    public $card_type = "";

    public function __construct($name,$data,$total,$card_type='peity_visitors',$link='#')
    {
        $this->data = $data;
        $this->card_type = $card_type;
        $this->total = $total;
        $this->name = $name;
        $this->link = $link;

    }

    public function get_meta(){
        return get_object_vars($this);
    }
}
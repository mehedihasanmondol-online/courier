<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/7/2022
 * Time: 6:48 AM
 */

class PageRequirementModel
{
    public $transactions_type = "";
    public $user_id = "";
    public $start_date = "";
    public $end_date = "";
    public $account_id = "";
    public $branch_id = "";

    public function __construct($transactions_type,$user_id,$start_date,$end_date,$account_id,$branch_id)
    {
        $this->transactions_type  = $transactions_type;
        $this->user_id = $user_id;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->account_id = $account_id;
        $this->branch_id = $branch_id;

    }

    public function get_data(){
        return get_object_vars($this);
    }
}
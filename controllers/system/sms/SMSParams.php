<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 5/29/2022
 * Time: 9:23 AM
 */

class SMSParams
{
    public $company_name = "";
    public $total_amount = "";
    public $confirmation_code = "";
    public $due_amount = "";
    public $issue_date = "";
    public $document_number = "";
    public $branch_name = "";
    public $user_name = "";
    public $payment_status = "";
    public $document_type = "";
    public $document_sub_type = "";
    public $document_preview_link = "";

    public function get_data(){
        return get_object_vars($this);
    }
}
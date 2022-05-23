<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/10/2022
 * Time: 12:29 PM
 */

class SystemNotificationTemplateParams
{

    public $company_name = "";
    public $total_amount = "";
    public $due_amount = "";
    public $issue_date = "";
    public $user_name = "";
    public $payment_status = "";
    public $document_member_id= "";


    public function get_params(){
        return get_object_vars($this);
    }
}
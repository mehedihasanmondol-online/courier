<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/9/2021
 * Time: 11:24 AM
 */

namespace System\AppRenderRequirement\Model;

class AppRenderRequirement
{

    public function get_schema(){
        /// to be continue when available time

//        $this->type = new \ModelFieldDesigner("type","30","varchar","index","");
//        $this->type_option = new \ModelFieldDesigner("type","30","varchar","index","");
    }
}

class AppRenderRequirementPropertyView{
    public $is_main_domain = true;
    public $is_online_host = true;
    public $main_domain = true;
    public $site_protocol = true;
    public $sub_domain = true;
    public $company_balance = true;
    public $accounts_map = true;
    public $accounts_category = true;
    public $sales_taxes_category_id = true;
    public $id_types = true;
    public $id_type_option = true;
    public $member_id_prefix = true;
    public $referral_token = true;
    public $access_page_components = true;
    public $software_info = true;
    public $user_settings = true;
    public $document_types = true;
    public $cron_types = true;
    public $bank_cash_types = true;
    public $payment_modes = true;
    public $logged_user = true;
    public $logged_user_id = true;
    public $logged_customer_id = true;
    public $activate_worker = true;
    public $logged_branch_id = true;
    public $branches = true;
    public $last_activate_branch = true;
    public $logged_branch = true;
    public $status = true;
    public $document_status_list = true;
    public $profile_tag_types = true;
    public $inventory_types = true;
    public $stock_types = true;
}
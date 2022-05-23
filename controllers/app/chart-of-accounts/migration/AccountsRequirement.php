<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/28/2021
 * Time: 12:20 PM
 */

class AccountsRequirement
{
    public $included_tables = array(
        "accounts_default_map",
        "accounts_heads",
        "accounts_head_map",
        "accounts_mask",
        "accounts_report_templates",
        "business_categories",
        "document_elements_in_accounts",
        "primary_accounts",
        "secondary_accounts",
    );
}
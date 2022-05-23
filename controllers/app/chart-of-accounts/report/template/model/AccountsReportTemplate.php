<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/14/2021
 * Time: 12:32 PM
 */

namespace App\AccountsReportTemplate\Model;

trait AccountsReportTemplateTrait{
    public $id = "";
    public $template = "";
    public $mask = "";
    public $accounts_id = "";
    public $business_type_id = "";

}

class AccountsReportTemplate
{
    use AccountsReportTemplateTrait;
}

class AccountsReportTemplateSchema implements \ModelInterface {
    use AccountsReportTemplateTrait;
    public function get_schema(){
        /// to be continue when available time

//        $this->type = new \ModelFieldDesigner("type","30","varchar","index","");
//        $this->type_option = new \ModelFieldDesigner("type","30","varchar","index","");
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class AccountsReportTemplateView extends AccountsReportTemplate {
    public function __construct()
    {
        $this->id = "accounts_report_templates.id";
        $this->mask = "accounts_report_templates.mask";
        $this->accounts_id = "accounts_report_templates.accounts_id";
    }
}

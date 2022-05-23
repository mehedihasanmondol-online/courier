<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 1:27 PM
 */

namespace System\Setting\Model;

trait SettingTrait{
    public $id = "";
    public $type = "";
    public $type_option = "";
    public $value = '';
    public $user_id = "";
    public $device = "";
    public $time = "";
}
class Setting{
    use SettingTrait;
}
class SettingSchema implements \ModelInterface
{
    use SettingTrait;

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

class SettingView
{
    public $type = "settings.type";
    public $value = "settings.value";
}
class SettingPropertyView{
    public $title = true;
    public $currency = true;
    public $time_zone = true;
    public $time_format = true;
    public $logo = true;
    public $login_banner = true;
    public $favicon = true;
    public $email = true;
    public $company_name = true;
    public $construction_mode  =true;
    public $https = true;
    public $host_manager = true;
    public $multiple_branch = true;
    public $business_type_id = true;
    public $stock_business_type_id = true;
    public $app_active_status = true;
    public $invoice_optional_inputs = true;
    public $doctor_and_patient = true;
}

class BranchSettingPropertyView{
    public $branch_types = true;
}

class DocumentSettingPropertyView{
    public $required_documents = true;
}


class PosSettingPropertyView{
    public $pos = true;
}
class EngagementSettingPropertyView{
    public $engagement = true;
}

class InvoiceInputSettingPropertyView{
    public $invoice_optional_inputs = true;
}

class ItemAdditionalFieldsSettingPropertyView{
    public $item_additional_fields = true;
}

class DoctorAndPatientSettingPropertyView{
    public $doctor_and_patient = true;
}

class CustomerBulkMessageTemplateSettingPropertyView{
    public $customer_bulk_message_templates = true;
    public $customer_bulk_promotion_switches = true;
}


class AboutPageSettingPropertyView{
    public $about_page_seo = true;
    public $about_page_rsc = true;
    public $about_page_thread = true;
    public $about_page_price_info = true;
    public $about_page_banner_bg = true;
    public $about_page_socials = true;
    public $about_page_footer_links = true;
    public $about_page_brand_heading = true;
    public $about_page_call_to_action = true;
    public $about_page_custom_price_logo = true;
}




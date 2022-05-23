<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 1:55 PM
 */

class TableDataDecoder
{
    public $number_params = array();
    public $json_params = array();
    public function __construct()
    {
        $this->number_params = array(
            "https",
            "recurring_service",
            "service_notification",
            "due_notification",
            "multiple_branch",
            "pos",
            "engagement",
            "about_page_default_price_plan",
            "doctor_and_patient",
        );
        $this->json_params = array(
            "construction_mode",
            "item_additional_fields",
            "customer_bulk_message_templates",
            "customer_bulk_promotion_switches",
            "about_page_call_to_action",
            "about_page_price_info",
            "about_page_thread",
            "branch_types",
            "referral_bonus",
            "sms",
            "invoice_optional_inputs",
            "required_documents",
            "document_authorization",
            "pos_print_width",
            "about_page_rsc",
            "about_page_seo",
            "about_page_footer_links",
            "about_page_socials",
            "pos_print_notes",
            "about_page_attention",
            "pos_print_logo",
            "offline",
            "balance_sheet_template",
            "cash_flow_template",
            "store_account_template",
            "about_page_banner",
            "about_page_text_section_1",
            "about_page_text_section_2",
            "about_page_contact",
            "about_page_copyright_section",
        );

    }

    function settings_merge($new_db_settings_result,$default_settings=array()){
        $array_action = new ArrayAction();
        $software_info = $default_settings;

        foreach ($default_settings as $key => $value){
            $filter_keys = array(
                "type" => "software_".$key
            );
            $filter = $array_action->filter_in_array($new_db_settings_result,$filter_keys,false);
            if($filter){
                if(strlen($array_action->index_number_in_list($this->number_params,$key))){
                    $software_info[$key] = floatval($filter['value']);
                }
                elseif(strlen($array_action->index_number_in_list($this->json_params,$key))){
                    $software_info[$key] = array_merge($value,json_decode($filter['value'],true));
                }
                else{
                    $software_info[$key] = $filter['value'];
                }

            }

        }

        return $software_info;
    }
}
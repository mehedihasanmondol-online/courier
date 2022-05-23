<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 7:24 PM
 */

class Setting
{
    public $model;
    public $assistant;

    use \System\Setting\Model\SettingTrait;

    public $title = "Erp from page71.org";
    public $currency = "$";
    public $time_zone = "Asia/Dhaka";
    public $time_format = "d m Y";
    public $logo = "static/app/assets/img/default/no-image.png";
    public $login_banner = "static/app/assets/img/default/no-image.png";
    public $favicon = "favicon.ico";
    public $email = "info@page71.org";
    public $company_name = "page71.org";
    public $construction_mode;
    public $https = 0;
    public $host_manager = 'vesta';
    public $multiple_branch = 1;
    public $business_type_id = 0;
    public $stock_business_type_id = 0;
    public $branch_types = array();
    public $item_additional_fields = array();
    public $required_documents = array();
    public $assigned = 0;
    public $pos = 0;
    public $engagement = 0;
    public $app_active_status = 0;
    public $invoice_optional_inputs = array();
    public $customer_bulk_message_templates = array();
    public $customer_bulk_promotion_switches = array();

    public $form_issue_date_is_current_date = 0;
    public $doctor_and_patient = 0;

    public $file = "";

    function __construct($connection=null)
    {
        $this->model = new System\Setting\Model\Setting();
        $this->assistant = new CommonAssistant($connection);

        $this->construction_mode = array(
            "active" => 0,
            "date" => date("Y-m-d"),
            "time" => date("H:i"),
        );

        $this->invoice_optional_inputs = array(
            "vat_type" => "item", // invoice,item
            "vat" => 0,
            "add_item" => 0
        );

    }

    function update_property(){
        $default_setting = $this->get_setting();
        return $this->property_updater($default_setting);
    }

    function property_updater($default_setting){
        $query_labels = array();
        foreach ($default_setting as $key => $value){
            $query_labels[] = "software_".$key;
        }


        $sql = "where type_option = :type_option and (user_row_id = :user_row_id or user_row_id = :empty)  and type in(".$this->assistant->crud->sql_in_maker($query_labels).")";
        $sql_data = array(
            ":type_option" => "",
            ":user_row_id" => "",
            ":empty" => "",
        );

        $columns = $this->assistant->crud->columns_by_model(new System\Setting\Model\SettingView);
        $find = $this->assistant->crud->retriever("settings",$columns,$sql,$sql_data,true);

        $decoder = new TableDataDecoder();
        $new_setting = $decoder->settings_merge($find,$default_setting);
        foreach ($new_setting as $key => $value){
            $this->$key = $value;
        }
        return true;
    }


    function update_branch_types_property(){
        foreach ((new Branch($this->assistant->crud->connection))->branch_types as $branch_type){
            $this->branch_types[$branch_type['label']] = 1;
        }
        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\BranchSettingPropertyView(),$this);
        
        return $this->property_updater($default_setting);
    }

    function update_item_additional_fields_property(){
        $this->item_additional_fields = array(
            "model_number" => 1,
            "size" => 1,
            "style" => 1,
            "rack" => 1,
            "parts_number" => 1,
            "country_of_origin" => 1
        );
        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\ItemAdditionalFieldsSettingPropertyView(),$this);

        return $this->property_updater($default_setting);
    }


    function update_required_document_property(){
        $document_types = (new DocumentTypeSetter($this->assistant->crud->connection,false))->document_types;

        foreach ($document_types as $document_type){

            $option_data = array();
            foreach ($document_type['options'] as $option){
                $option_data[$option['label']] = 1;
            }
            $this->required_documents[$document_type['label']] = $option_data;
        }

        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\DocumentSettingPropertyView(),$this);


        return $this->property_updater($default_setting);
    }
    function update_pos_property(){
        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\PosSettingPropertyView(),$this);
        return $this->property_updater($default_setting);
    }

    function update_doctor_and_patient_property(){
        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\DoctorAndPatientSettingPropertyView(),$this);
        return $this->property_updater($default_setting);
    }

    function update_engagement_property(){
        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\EngagementSettingPropertyView(),$this);
        return $this->property_updater($default_setting);
    }

    function update_customer_bulk_message_template_property(){
        $this->customer_bulk_message_templates = array(
            "welcome" => "Welcome",
            "wish" => "Wish",
            "invoice_created" => "Invoice Created",
            "invoice_delivered" => "Invoice Delivered",
            "invoice_over_notice" => "Invoice Over Notice",
            "invoice_payment_reminder" => "Invoice Payment Reminder",
            "invoice_canceled" => "Invoice Canceled",

        );

        foreach ($this->customer_bulk_message_templates as $key => $value){
            $this->customer_bulk_promotion_switches[$key] = 0;
        }

        $default_setting = $this->assistant->crud->object_vars_by_model(new System\Setting\Model\CustomerBulkMessageTemplateSettingPropertyView(),$this);

        return $this->property_updater($default_setting);
    }



    function get_setting(){
        return $this->assistant->crud->object_vars_by_model(new System\Setting\Model\SettingPropertyView(),$this);
    }

    function get_all_setting(){
        return array_merge(
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\SettingPropertyView(),$this),
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\BranchSettingPropertyView(),$this),
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\DocumentSettingPropertyView(),$this),
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\PosSettingPropertyView(),$this),
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\EngagementSettingPropertyView(),$this),
            $this->assistant->crud->object_vars_by_model(new System\Setting\Model\ItemAdditionalFieldsSettingPropertyView(),$this)
        );
    }


    public function create(){
        return $this->assistant->crud->creator("settings",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function update(){

        $array_action = new ArrayAction();
        $data_decoder = new TableDataDecoder();
        $setting_type = str_replace("software_","",$this->type);
        if(strlen($array_action->index_number_in_list($data_decoder->json_params,$setting_type))){
            $method_name = 'update_'.$setting_type.'_property';
            if (method_exists($this,$method_name)){
                $this->$method_name();
            }

            $current_value = json_decode($this->value,true);
            $default_value = $this->$setting_type;
            $this->value = json_encode(array_merge($default_value,$current_value));
        }

        $sql = "where type=:type and type_option=:type_option and user_id=:user_id and device=:device";
        return $this->assistant->crud->modifier("settings",$sql,array(
            'updates' => array(
                "value" => $this->value
            ),
            "condition_data" => array(
                ":type" => $this->type,
                ":type_option" => $this->type_option,
                ":user_id" => $this->user_id,
                ":device" => $this->device,
            )
        ));
    }

    public function update_properties($type,$type_option,$user_id,$device){
        $columns = $this->assistant->crud->columns_by_model(new System\Setting\Model\SettingView());
        $sql = "where type = :type  and type_option = :type_option  and user_id = :user_id and device = :device ";
        $data = array(
            ":type" => $type,
            ":type_option" => $type_option,
            ":user_id" => $user_id,
            ":device" => $device
        );

        $result = $this->assistant->crud->retriever("settings",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->type = $type;
            $this->type_option = $type_option;
            $this->user_id = $user_id;
            $this->device = $device;
            $this->time = $this->assistant->time->current_time_stamp();
        }
        return true;

    }

    public function assign(){
        $result = false;
        if ($this->assigned){
            $result = $this->update();
        }
        else{
            $result = $this->create();
        }
        return $result;
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'type'                  => 'required',
//            'value'                 => 'required',
        ];

        $rules = array_merge($rules,$update_rules);


        $validation = $validation_instance->validate($rules);
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){
        $this->type = $_REQUEST['type'] ?? $this->type;
        $this->value = $_REQUEST['value'] ?? $this->value;
        return true;
    }

    public function save_images(){
        $debugger = new Debugger();
        if ($this->type == "software_favicon" or $this->type == "software_logo"  or $this->type == "software_login_banner" or $this->type == "software_share_image" ) {
            $file_instance = new FileAction();
            $before_file = $_REQUEST['before_file'] ?? '';
            if (!$before_file){
                $debugger->add_error("Before file missing");
            }

            //upload  image
            $upload__image = $file_instance->image_uploader("image",$this->type);
            if ($upload__image->status){
                $upload_data = $upload__image->data;
                $this->value = $upload_data['file_path'];
            }
            else{
                $this->value = $before_file;
            }
            $this->file = $this->value;
            if ($this->type == "software_logo"){
                copy(PROJECT_ROOT.$this->file,PROJECT_ROOT."static/app/assets/img/default/default-logo.png");
            }

        }


        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }
    public function update_from_request($by_user=false){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation(array(
                "password" => "min:8"
            ));
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে type field আছে
            // Default value দিয়ে দিলাম
            $user_id = "";
            $device = "";
            $type_option = "";
            if ($by_user){
                $user_id = $this->assistant->client->logged_user_id();
                $device = $this->assistant->client->logged_user_device();
                $type_option = 'controller';
            }

            $this->update_properties($_REQUEST['type'] ?? $this->type,$type_option,$user_id,$device);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            $image_upload = $this->save_images();
            if (!$image_upload->status){
                $debugger_instance->merge_issues_from_other($image_upload);
            }


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->assign();

                /// cron delete and add for invoice auto delete
                if ($this->type){
                    $type_explode = explode("software_",$this->type);
                    $type = $type_explode[1] ?? '';

                    $array_instance = new ArrayAction();
                    $cron_instance = new CronReport($this->assistant->crud->connection);
                    $cron_info = $array_instance->query_in_array($cron_instance->cron_types,array(
                        "label" => $type
                    ));

                    if ($cron_info and (new Server())->is_online_host()){
                        $cron_manager = new CronManager();
                        $cron_manager->cron_delete($cron_info['command']);
                        if ($this->value){

                            $value_decode = json_decode($this->value,true);
                            $value_decode['day'] = empty($value_decode['day']) ? 0 : $value_decode['day'];
                            $value_decode['hour'] = empty($value_decode['hour']) ? 0 : $value_decode['hour'];
                            $value_decode['active'] = empty($value_decode['active']) ? 0 : $value_decode['hour'];

                            if ($value_decode['day'] or $value_decode['hour']){
                                if ($value_decode['active']){
                                    if ($value_decode['day'] == 1 ){
                                        $value_decode['day'] = "*";
                                    }
                                    elseif ($value_decode['day'] > 1){
                                        $value_decode['day'] = "*/".$value_decode['day'];
                                    }
                                    elseif ($value_decode['day'] < 1){
                                        if ($value_decode['hour'] == 1){
                                            $value_decode['day'] = "*";
                                            $value_decode['hour'] = "*";
                                        }
                                        elseif ($value_decode['hour'] > 1){
                                            $value_decode['day'] = "*";
                                            $value_decode['hour'] = "*/".$value_decode['hour'];
                                        }
                                    }

                                    $cron_manager->cron_add($cron_info['command'],array(
                                        "hour" => $value_decode['hour'],
                                        "day" => $value_decode['day'],
                                        "minute" => 0,
                                    ));
                                }

                            }

                        }
                    }


                }

                if ($this->file){
                    $debugger_instance->add_property("file",$this->file);
                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('updated');
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }


    public function stock_additional_filed_switch($item_additional_fields_setting_data,$stock_type_data){
        $result = false;
        foreach ($stock_type_data as $item){
            if (($item_additional_fields_setting_data[$item['additional_field_key']] ?? '')){
                $result = true;
                break;
            }
        }
        return $result;
    }

    public function is_manufacture_switch_on(){
        $result = 0;
        foreach (($this->required_documents['manufacture'] ?? array()) as $key => $value){
            if ($value){
                $result = 1;
                break;
            }

        }
        return $result;
    }

    public function is_all_additional_stock_active(){
        $result = 0;
        $stock_type_data = (new ItemStockType())->types;
        $total_active = 0;
        foreach ($stock_type_data as $stock_type){
            if (($this->item_additional_fields[$stock_type['additional_field_key']] ?? '')){
                $total_active++;
            }
        }
        if ($total_active == count($stock_type_data)){
            $result = 1;
        }

        return $result;
    }


    public function set_manufacture_item_additional_field(){
        if ($this->is_manufacture_switch_on()){
            $this->item_additional_fields['inventory_type'] = 1;
        }
        else{
            $this->item_additional_fields['inventory_type'] = 0;
        }
        return true;
    }

}
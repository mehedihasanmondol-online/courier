<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/29/2021
 * Time: 9:30 PM
 */

class SettingsByProfile
{
    public $model;
    public $assistant;

    public $type = "";
    public $value = "";
    public $type_option = "controller";

    public $pos_layout_type = "grid";
    public $payment_method = "";

    function __construct($connection=null)
    {
        $this->model = new System\Setting\Model\Setting();
        $this->assistant = new CommonAssistant($connection);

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

        $sql = "where type_option = :type_option and user_id = :user_id and type in(".$this->assistant->crud->sql_in_maker($query_labels).")";
        $sql_data = array(
            ":type_option" => "controller",
            ":user_id" => $this->assistant->client->logged_user_id(),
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

    function get_setting(){
        return $this->assistant->crud->object_vars_by_model(new \App\Profile\Model\ControllerSettingPropertyView(),$this);
    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'type'                  => 'required',
            'value'                 => 'required',
        ];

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

    public function settings_by_controller(){
        $debugger = new Debugger();
        $this->update_property();
        $debugger->data = $this->get_setting();
        $debugger->status = 1;
        return $debugger;
    }

    public function update(){
        $settings_instance = new Setting($this->assistant->crud->connection);
        $settings_instance->update_properties($this->type,$this->type_option,$this->assistant->client->logged_user_id(),$this->assistant->client->logged_user_device());
        $settings_instance->value = $this->value;
        return $settings_instance->assign();
    }

    public function update_from_request(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->update();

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
}
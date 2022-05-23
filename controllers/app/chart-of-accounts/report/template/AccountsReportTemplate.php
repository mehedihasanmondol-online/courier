<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/14/2021
 * Time: 12:58 PM
 */

class AccountsReportTemplate
{
    public $model;
    public $assistant;

    use \App\AccountsReportTemplate\Model\AccountsReportTemplateTrait;

    public $request_list = array();
    public $mask_names = array();
    public $account_ids = array();
    public $settings;
    public $templates = array(
        "cash_flow" => array("operating_activities","investing_activities","financing_activities"),
        "voucher_accounts" => array("payment","payment_to_supplier","collection","collection_from_customer"),
        "voucher_user_accounts" => array("payment","collection"),
        "voucher_other_accounts" => array("payment","collection"),

    );
    public $template = "";
    public function __construct($connection=null)
    {
        $this->model = new App\AccountsReportTemplate\Model\AccountsReportTemplate();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();

        $this->business_type_id = $this->settings->business_type_id;
    }

    public function get_accounts_mask_list($template,$mask=null){
        $array_instance = new ArrayAction();
        $columns = $this->assistant->crud->columns_by_model(new App\AccountsReportTemplate\Model\AccountsReportTemplateView());
        $sql = "where template = :template and business_type_id = :business_type_id ";
        $data = array(
            ":template" => $template,
            ":business_type_id" => $this->settings->business_type_id,
        );

        if ($mask){
            $sql .= " and mask = :mask ";
            $data[':mask'] = $mask;
        }

        $result = $this->assistant->crud->retriever("accounts_report_templates",$columns,$sql,$data,true);
        $model_list = $this->mask_list($template);
        foreach ($model_list as $index => $model){
            $account_ids = array();
            foreach ($array_instance->query_in_array($result,array("mask" => $model['mask']),true) as $item){
                $account_ids[] = $item['accounts_id'];
            }


            $model_list[$index]['accounts_ids'] = join(",",$account_ids);
        }
        return $model_list;
    }

    public function clear_accounts_mask_list($template){
        $sql = "where template = :template and  business_type_id = :business_type_id ";
        return $this->assistant->crud->deleter("accounts_report_templates",$sql,array(
            ":template" => $template,
            ":business_type_id" => $this->settings->business_type_id,
        ));

    }
    public function create(){
        return $this->assistant->crud->creator("accounts_report_templates",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function update(){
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
                $this->clear_accounts_mask_list($this->template);

                foreach ($this->request_list as $item){
                    $this->mask = $item['mask'];
                    foreach ($item['account_ids'] as $account_id){
                        $this->accounts_id = $account_id;
                        $this->create();
                    }

                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message("Updated");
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
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'mask_names.*' => 'required',
            'template' => 'required',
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
    public function mask_list($template){
        $result = array();

        $template_requirement = $this->templates[$template] ?? array();
        if ($template_requirement){
            foreach ($template_requirement as $mask){
                $result[] = (new AccountsMaskMeta($mask,"secondary_account"))->get_meta();
            }
        }

        return $result;

    }

    public function form_data_collection(){

        $this->mask_names = $_REQUEST['mask_names'] ?? $this->mask_names;
        $this->template = $_REQUEST['template'] ?? $this->template;

        foreach ($this->mask_names as $index => $mask){
            $account_ids = $_REQUEST[$mask."_"."account_ids"] ?? 0;
            if ($account_ids){
                $this->request_list[] = array(
                    "mask" => $mask,
                    "account_ids" => $account_ids,
                );
            }
        }

        return true;
    }


    public function get_mask_account_id($mask,$mask_list){
        $array_instance = new ArrayAction();
        $result = 0;
        $filter = $array_instance->query_in_array($mask_list,array(
            "mask" => $mask
        ));
        if ($filter){
            $result = $filter['accounts_id'];
        }
        return $result;
    }
}
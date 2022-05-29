<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/6/2021
 * Time: 10:31 PM
 */

class AccountsMask
{
    public $model;
    public $assistant;

    use \App\AccountsMask\Model\AccountsMaskTrait;

    public $request_list = array();
    public $mask_names = array();
    public $account_ids = array();
    public function __construct($connection=null)
    {
        $this->model = new App\AccountsMask\Model\AccountsMask();
        $this->assistant = new CommonAssistant($connection);
    }

    public function get_accounts_mask_list($business_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountsMask\Model\AccountsMaskView());
        $sql = "where business_type_id = :business_type_id ";
        $data = array(
            ":business_type_id" => $business_type_id,
        );
        return $this->assistant->crud->retriever("accounts_mask",$columns,$sql,$data,true);

    }

    public function clear_accounts_mask_list($business_type_id){
        $sql = "where business_type_id = :business_type_id ";
        return $this->assistant->crud->deleter("accounts_mask",$sql,array(
            ":business_type_id" => $business_type_id
        ));

    }
    public function create(){
        return $this->assistant->crud->creator("accounts_mask",$this->assistant->crud->prepare_insert_data($this->model,$this));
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
                $this->clear_accounts_mask_list($this->business_type_id);

                foreach ($this->request_list as $item){
                    $this->mask = $item['mask'];
                    $this->accounts_id = $item['account_id'];
                    $this->create();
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
            'account_ids' => 'array',
            'business_type_id' => 'required',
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
    public function mask_list(){
        $business_type_id = $_REQUEST['business_type_id'] ?? null;
        $business_type_instance = new BusinessType($this->assistant->crud->connection);
        $business_type_instance->update_properties($business_type_id);
        if ($business_type_instance->stock_category){
            return array(
                (new AccountsMaskMeta("parcel"))->get_meta(),
                (new AccountsMaskMeta("delivered"))->get_meta(),
                (new AccountsMaskMeta("pending"))->get_meta(),
                (new AccountsMaskMeta("return"))->get_meta(),
            );
        }
        else{
            return array(
                (new AccountsMaskMeta("cost_of_goods_sold","secondary_account"))->get_meta(),
                (new AccountsMaskMeta("operating_expense","secondary_account"))->get_meta(),
                (new AccountsMaskMeta("operating_expense_other","secondary_account"))->get_meta(),
                (new AccountsMaskMeta("accounts_receivable"))->get_meta(),
                (new AccountsMaskMeta("accounts_payable"))->get_meta(),
                (new AccountsMaskMeta("bank_cash","secondary_account"))->get_meta(),
                (new AccountsMaskMeta("sale"))->get_meta(),
                (new AccountsMaskMeta("purchase"))->get_meta(),
                (new AccountsMaskMeta("inventory"))->get_meta(),
                (new AccountsMaskMeta("sales_tax"))->get_meta(),
                (new AccountsMaskMeta("delivery_charge"))->get_meta(),
                (new AccountsMaskMeta("cod_commission"))->get_meta(),
            );
        }

    }

    public function form_data_collection(){

        $this->mask_names = $_REQUEST['mask_names'] ?? $this->mask_names;
        $this->account_ids = $_REQUEST['account_ids'] ?? $this->account_ids;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;

        $mask_list = $this->mask_list();
        $array_instance = new ArrayAction();
        foreach ($this->mask_names as $index => $mask){
            $account_id = $this->account_ids[$index] ?? 0;
            if ($account_id){
                $filter = $array_instance->query_in_array($mask_list,array(
                    "mask" => $mask
                ));

                $this->request_list[] = array(
                    "mask" => $filter['mask'],
                    "account_id" => $account_id,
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

    public function get_stock_account(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $get_mask_list = $this->get_accounts_mask_list($setting_instance->stock_business_type_id);
        $stock_account = $this->get_mask_account_id("stock",$get_mask_list);
        return $stock_account;

    }
    public function get_receivable_account(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $get_mask_list = $this->get_accounts_mask_list($setting_instance->business_type_id);
        $stock_account = $this->get_mask_account_id("accounts_receivable",$get_mask_list);
        return $stock_account;

    }
    public function get_payable_account(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $get_mask_list = $this->get_accounts_mask_list($setting_instance->business_type_id);
        $stock_account = $this->get_mask_account_id("accounts_payable",$get_mask_list);
        return $stock_account;

    }

    public function get_mask_id_by_label($label){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $get_mask_list = $this->get_accounts_mask_list($setting_instance->business_type_id);
        $stock_account = $this->get_mask_account_id($label,$get_mask_list);
        return $stock_account;

    }



    public function get_size_stock_account(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();

        $get_mask_list = $this->get_accounts_mask_list($setting_instance->stock_business_type_id);
        $stock_account = $this->get_mask_account_id("size_stock",$get_mask_list);
        return $stock_account;

    }

}
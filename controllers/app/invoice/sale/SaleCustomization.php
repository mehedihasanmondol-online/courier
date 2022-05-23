<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/8/2021
 * Time: 7:08 AM
 */

class SaleCustomization
{
    public $model;
    public $assistant;

    public $document_id = "";
    public $issue_date = "";
    public $branch_item_ids = array();
    public $item_ids = array();

    public $delivery_items = array();
    public $requisition_items = array();
    public $receiver_id = "";
    public $invoice_member_id = "";
    public $invoice_due_amount = 0;
    public $invoice_total_amount = 0;
    public $invoice_payment_status = 0;
    public $invoice_issue_date = "0000-00-00";
    public $invoice_customer_name = "";
    public $manufacture = 0;


    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
    }


    public function send_push_pull_message(){

        $system_notification_params_instance = new SystemNotificationTemplateParams();
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_customer_bulk_message_template_property();
        $setting_instance->update_property();
        $message_instance = new SendCustomerMessageAndNotification($this->assistant->crud->connection);
        $message_instance->sender = $this->document_id;
        $message_instance->receiver = $this->receiver_id;
        $message_instance->message = $setting_instance->customer_bulk_message_templates['invoice_delivered'] ?? '';
        $message_instance->message_title = $this->invoice_member_id;
        $message_instance->notification_title = "Delivery challan";
        $message_instance->message_category = 'notify';
        $message_instance->icon = $setting_instance->logo;

        $system_notification_params_instance->document_member_id = $this->invoice_member_id;
        $system_notification_params_instance->payment_status = (new DocumentStatusDefinition())->get_payment_status($this->invoice_payment_status);
        $system_notification_params_instance->issue_date = $this->invoice_issue_date;
        $system_notification_params_instance->user_name = $this->invoice_customer_name;
        $system_notification_params_instance->company_name = $setting_instance->company_name;
        $system_notification_params_instance->total_amount = $this->invoice_total_amount;
        $system_notification_params_instance->due_amount = $this->invoice_due_amount;

        $message_instance->template_render_params = $system_notification_params_instance->get_params();

        $message_instance->execution();
    }

    public function invoice_customization(){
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


            ///if customization on
            $sale_instance = new Sale($this->assistant->crud->connection);

            $sale_data = $sale_instance->get_sale_document($this->document_id);
            if ($sale_data){
                $this->invoice_member_id = $sale_data['member_id'];
                $this->receiver_id = $sale_data['receiver_id'];
                $this->invoice_due_amount = $sale_data['payment_amount'];
                $this->invoice_total_amount = $sale_data['net_payable_amount'];
                $this->invoice_payment_status = $sale_data['payment_status'];
                $this->invoice_issue_date = $sale_data['date_format_issue_date'];
                $this->invoice_customer_name = $sale_data['receiver_company_name'];
            }


            $customization_switch = $sale_data['customization'] ?? 0;
            if (!$customization_switch){
//                $debugger_instance->add_message('Customization has been off');
            }

            $this->form_item_data_collection();
            //// validate is delivery item,requisition item quantity value is valid
            $this->validate_quantity_of_items();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            $validate_item_quantity = $this->validate_quantity_of_items();
            if (!$validate_item_quantity->status){
                $debugger_instance->merge_issues_from_other($validate_item_quantity);
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance,$sale_data){
                $this->assistant->crud->connection = $transaction->connection;

                $delivery_challan_instance = new DeliveryChallan($this->assistant->crud->connection,$this->document_id,$this->delivery_items);
                $delivery_challan_instance->doctor = $sale_data['doctor_id'] ?? '';
                $delivery_challan_instance->sale_person = $sale_data['sale_person_id'];
                $delivery_challan_instance->sales_coordinator_ids = explode(",",$sale_data['coordinator_ids']);
                $delivered = $delivery_challan_instance->add();
                if ($delivered->status){
                    $debugger_instance->add_property("document_id",$this->document_id);
                    $debugger_instance->add_property("delivery_status",$delivered->delivery_status);

                    if (!$debugger_instance->issue_found()){
                        $debugger_instance->add_property('stock_updates',(new BranchItem($this->assistant->crud->connection))->get_stocks($this->branch_item_ids));


                        $debugger_instance->status = 1;
                        $transaction->status = 1;
                    }
                }
                else{
                    $debugger_instance->merge_issues_from_other($delivered);
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
                $debugger_instance->status = 0;
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){
            try{
                $this->send_push_pull_message();
            }catch (Exception $exception){}

        }

        return $debugger_instance;
    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
            'branch_item_id' => 'array|required',
            'branch_item_id.*' => 'required',
        ];

        $validation = $validation_instance->validate($rules,array(

        ));
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){
        $id_information_instance = new IdInformation();
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->branch_item_ids = $_REQUEST['branch_item_id'] ?? $this->branch_item_ids;

        foreach ($this->branch_item_ids as $branch_item_id){
            $this->item_ids[] = $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"));
        }


        return true;
    }



    public function form_item_data_collection(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_item_additional_fields_property();
        $setting_instance->update_required_document_property();
        $setting_instance->set_manufacture_item_additional_field();
        $this->manufacture = $setting_instance->is_manufacture_switch_on();
        $array_instance = new ArrayAction();
        $logged_branch_id = $this->assistant->client->logged_branch_id();
        $item_unit_instance = new Unit($this->assistant->crud->connection);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $sale_items = $sale_item_instance->get_sale_items($this->document_id);
        $item_stocks = $branch_item_instance->get_stocks($this->branch_item_ids);
        $items_units = $item_unit_instance->get_multiple_item_units($this->item_ids);

        $stock_type_instance = new ItemStockType();

        $branch_item_sizes = array();
        if ($setting_instance->item_additional_fields['size']){
            $branch_item_sizes = (new BranchItemSize($this->assistant->crud->connection))->get_multiple_branch_item_sizes($this->branch_item_ids);
        }
        
        $branch_item_inventory_types = array();
        if ($this->manufacture){
            $branch_item_inventory_types = (new BranchItemInventoryType($this->assistant->crud->connection))->get_multiple_branch_item_inventory_types($this->branch_item_ids);
        }

        $combined_stocks = array();
        if ($this->manufacture and $setting_instance->item_additional_fields['size']) {
            $combined_stocks = (new CombinedAdditionalStock($this->assistant->crud->connection))->get_multiple_combined_additional_stocks($this->branch_item_ids);
        }

        $stock_wise_data = array(
            "sizes" => $branch_item_sizes,
            "inventory_types" => $branch_item_inventory_types,
            "combined_stocks" => $combined_stocks,
        );
        

        foreach ($this->branch_item_ids as $branch_item_index => $branch_item_id){
            $sale_item = $array_instance->query_in_array($sale_items,array(
                "branch_item_id" => $branch_item_id
            ));
            $stock_process = $_REQUEST[$branch_item_id."_stock_out_select"] ?? false;
            if ($stock_process and $sale_item){
                $centers = $_REQUEST[$branch_item_id."_stock_out_center"] ?? array();
                $center_quantities = $_REQUEST[$branch_item_id."_stock_out_quantity"] ?? array();
                foreach ($centers as $index => $center_id){
                    $quantity = $center_quantities[$index] ?? 0;
                    if ($logged_branch_id == $center_id){
                        $stock_item = $array_instance->query_in_array($item_stocks,array(
                            "branch_item_id" => $branch_item_id
                        ));

                        if ($stock_item){
                            $flat_quantity = $item_unit_instance->item_unit_quantity($quantity,$sale_item['unit_id'],"default",$array_instance->filter_in_array($items_units,array(
                                "item_id" => $this->item_ids[$branch_item_index]
                            )),$stock_item['default_unit_id']);

                            $flat_rate = $item_unit_instance->item_unit_quantity($sale_item['rate'],$sale_item['unit_id'],"default",$array_instance->filter_in_array($items_units,array(
                                "item_id" => $this->item_ids[$branch_item_index]
                            )),$stock_item['default_unit_id']);

                            $delivery_item = array(
                                "branch_item_id" => $branch_item_id,
                                "item_id" => $this->item_ids[$branch_item_index],
                                "branch_id" => $center_id,
                                "quantity" => $quantity,
                                "unit_id" => $sale_item['unit_id'],
                                "branch_item_size_id" => $sale_item['branch_item_size_id'] ?? '',
                                "branch_item_inventory_type_id" => $sale_item['branch_item_inventory_type_id'] ?? '',
                                "rate" => $sale_item['rate'],
                                "default_unit_id" => $stock_item['default_unit_id'],
                                "name" => $sale_item['name'],
                                "size" =>  '',
                                "inventory_type" => '',
                                "combined_stock_id" => '',
                                "invoice_bonus_available" => $sale_item['bonus_quantity'] ? 1 : 0,
                                "flat_quantity" => $flat_quantity,
                                "flat_rate" => $flat_rate,
                                "bonus_quantity" => 0,
                            );


                            $stock_ids = array(
                                "branch_item_size_id" => $sale_item['branch_item_size_id'],
                                "branch_item_id" => $branch_item_id,
                                "branch_item_inventory_type_id" => $sale_item['branch_item_inventory_type_id'],
                                
                            );

                            $stock_validation = $stock_type_instance->validation($setting_instance,$stock_wise_data,$stock_item,$stock_ids,$flat_quantity);
                            foreach ($stock_validation as $key => $value){
                                $delivery_item[$key] = $value;
                            }

                            $this->delivery_items[] = $delivery_item;


                            if ($flat_quantity > $sale_item['adjustable_quantity']){
                                throw new Exception("Too more adjustments in ".$sale_item['name']);
                            }
                        }
                        else{
                            throw new Exception("Stock item not found of ");
                        }
                    }
                }

            }
        }

    }
    public function validate_quantity_of_items(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            '*.quantity'            => 'required|numeric|positive_number',
        ];

        $validation = $validation_instance->validate($rules,array(),$this->delivery_items);
        if (!$validation->status){
            $debugger_instance->add_message('Delivery data error');
            $debugger_instance->messages = $validation->messages;
        }

        if (!$debugger_instance->issue_found()){
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }
}
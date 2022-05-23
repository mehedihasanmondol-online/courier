<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/31/2021
 * Time: 12:44 PM
 */

class Sale
{
    public $model;
    public $assistant;

    use \App\Sale\Model\SaleTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;
    use DocumentDuplicateItemRemover;

    public $document_type_option_id = 1;
    public $document_type_id = 1;
    public $table_name = "invoice_sales";

    public $items = array();
    public $branch_item_ids = array();
    public $branch_items = array();
    public $item_ids = array();
    public $item_units = array();
    public $promotion_rules = array();
    public $receiver_id = "";
    public $member_id = "";
    public $sales_coordinator_ids = array();
    public $sale_person = "";
    public $doctor = "";

    public $edit_sale_info;

    public $doctor_institute = "";
    public $settings;
    public $manufacture = 0;

    public function __construct($connection = null)
    {
        $this->model = new App\Sale\Model\Sale();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->settings->set_manufacture_item_additional_field();
        $this->manufacture = $this->settings->is_manufacture_switch_on();

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\SaleView());
        $sql = "
        where invoice_sales.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }
    public function get_first_entry_date(){
        $sql = " order by issue_date asc 
         limit 1";
        $result = $this->assistant->crud->retriever("invoice_sales","date(issue_date) as date",$sql,array(

        ));
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_last_entry_date(){
        $sql = "where type = :type and type_option = :type_option and active != :delete 
         order by time desc limit 1";
        $result = $this->assistant->crud->retriever("documents","date(time) as date",$sql,array(
            ":type" => 1,
            ":type_option" => 1,
            ":delete" => 2
        ));
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_sale(){
        return $this->assistant->crud->object_vars_by_model(new App\Sale\Model\SaleView(),$this);
    }



    public function get_user_documents($user_id){
        $debugger = new Debugger();
        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\UserDocumentView());
        $sql = " left join documents on documents.document_id = invoice_sales.document_id 
        where documents.receiver_id = :receiver_id and documents.active != :delete ";
        $data = array(
            ":receiver_id" => $user_id,
            ":delete" => 2,
        );
        $document_type_option = (new Document($this->assistant->crud->connection))->document_type_option_info($this->document_type_id,$this->document_type_option_id);

        $debugger->data = $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data,true);
        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['type'] = $document_type_option->type_label;
            $debugger->data[$index]['type_option'] = $document_type_option->type_option_label;
        }
        $debugger->status = 1;
        return $debugger;

    }

    public function connector_user_ids($document_id){
        $connector_ids = array();

        try{

            $sale_record_instance = new SaleRecord($this->assistant->crud->connection);
            $sale_record_instance->update_properties($document_id);
            if ($sale_record_instance->assigned){
                $connector_ids[] = $sale_record_instance->user_id;
            }

            $doctor_instance = new DoctorSaleRecord($this->assistant->crud->connection);
            $doctor_instance->update_properties($document_id);
            if ($doctor_instance->assigned){
                $connector_ids[] = $doctor_instance->user_id;
            }

            $connector_ids = array_merge($connector_ids,explode(",",(new Coordinator($this->assistant->crud->connection))->get_coordinator_ids($document_id)));

        }catch (Exception $exception){

        }



        return $connector_ids;


    }



    public function get_net_payable_amount(){
        return $this->assistant->number->amount($this->net_payable_amount - ($this->total_paid_amount + $this->total_return_amount + $this->total_cancel_amount));
    }

    public function get_sale_document($document_id,$only_calculation_fields=false){
        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\SaleDocumentView());
        $sql = " left join documents on documents.document_id = invoice_sales.document_id 
        
        left join user_sales_records on user_sales_records.document_id = invoice_sales.document_id 
        
        left join checked_documents on checked_documents.document_id = invoice_sales.document_id 
        where invoice_sales.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $sale_document = new \App\Sale\Model\SaleDocumentView();

        $find = $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data);
        $this->update_properties($document_id);
        foreach ($find as $key => $value){
            $sale_document->$key = $value;
        }

        if (!$find){
            return array();
        }
        $sale_document->net_payable_amount = $this->assistant->number->amount($sale_document->net_payable_amount);


        $sale_document->total_paid_amount = $this->assistant->number->amount($sale_document->total_paid_amount,2);
        $sale_document->grand_total = $this->assistant->number->amount($sale_document->grand_total,2);
        $sale_document->round_amount= $this->assistant->number->amount($sale_document->round_amount,2);
        $sale_document->bonus_total= $this->assistant->number->amount($sale_document->bonus_total,2);
        $sale_document->actual_total_price= $this->assistant->number->amount($sale_document->actual_total_price,2);
        $sale_document->flat_discount= $this->assistant->number->amount($sale_document->flat_discount + $sale_document->adjustment_discount,2);
        $sale_document->total_vat= $this->assistant->number->amount($sale_document->total_vat,2);
        $sale_document->total_transport_cost= $this->assistant->number->amount($sale_document->total_transport_cost,2);
        $sale_document->total_labor_cost= $this->assistant->number->amount($sale_document->total_labor_cost,2);
        $sale_document->adjustment_discount= $this->assistant->number->amount($sale_document->adjustment_discount,2);


        $sale_document_custom_property_view = new \App\Sale\Model\SaleDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $invoice_instance = new InvoiceType();
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($invoice_instance->options,array(
            "id" => $this->document_type_option_id
        ));

        if ($filter){
            $sale_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        $document_action_permissions = array();
        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();

        if (!$only_calculation_fields){
            $sale_document_custom_property_view->different_date = 0;
            $sale_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$sale_document->time);
            $sale_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$sale_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$sale_document->time) != $this->assistant->time->text_date_time("Y-m-d",$sale_document->issue_date)){
                $sale_document_custom_property_view->different_date = 1;
                $sale_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$sale_document->time);

            }
            $sale_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $sale_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$sale_document->issue_date);

            if ($sale_document->check_status_text){
                $sale_document->check_status_text = $string_instance->readable_text($sale_document->check_status_text);
            }
            $coordinators = $coordinator_instance->get_coordinators($document_id);
            $sale_document_custom_property_view->coordinator_names = $coordinator_instance->get_coordinator_names($document_id,$coordinators);
            $sale_document_custom_property_view->coordinator_ids = $coordinator_instance->get_coordinator_ids($document_id,$coordinators);
            $sale_document_custom_property_view->items = $sale_item_instance->get_sale_items($document_id);
            $sale_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($sale_document->net_payable_amount);
            $sale_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($sale_document_custom_property_view->support_images){
                $sale_document_custom_property_view->support_image_available = 1;
            }


            $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);



            foreach ($document_action_permissions as $action => $value){
                $document_action_instance->$action = $value;
            }

            $document_action_instance->delivery = 0;
            $document_action_instance->payment = 0;

            /*এখানে action permission গুলো pagecomponent permission থেকে নিবো।
            আর dropdown available calculation এর জন্য document action switch ব্যবহার করব, যেহেতু pagecomponent permission দিয়ে
            document action switch update করছি। তাই dropdown এর জন্য যা প্রয়োজন তাছাড়াও অতিরিক্ত switch on হয়ে যাচ্ছে, তাই
             যে switch গুলো প্রয়োজন নেই সেগুলো manually off করে দিচ্ছি।
            */

            if (!$sale_document_custom_property_view->stock_customization){
                $document_action_instance->cancel = 0;
            }

            if (!($document_action_permissions['payment'] ?? 0)){
                $sale_document_custom_property_view->payment_switch = 0;
            }

            if ($array_instance->query_in_array($sale_document_custom_property_view->items,array("adjustable_quantity" => 0),false,">")){
                $sale_document_custom_property_view->stock_customization = 1;
            }

            if ($sale_document_custom_property_view->stock_customization or $sale_document_custom_property_view->return_adjustment){
                $sale_document_custom_property_view->customization = 1;
            }
            $sale_document_custom_property_view->activities = $this->get_activities($document_id);


        }

        $sale_document_custom_property_view->payment_amount = $this->assistant->number->amount($this->get_net_payable_amount());
        $sale_document_custom_property_view->payment_switch = 1;
        if ($sale_document_custom_property_view->payment_amount <= 0){
            $sale_document_custom_property_view->payment_switch = 0;
        }



        $result = array();
        if ($only_calculation_fields){
            $result = array_merge($this->assistant->crud->object_vars_by_model(new \App\Sale\Model\SaleDocumentView(),$sale_document),
                get_object_vars($sale_document_custom_property_view)
            );
        }
        else{
            $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($sale_document->receiver_id,$sale_document->creator_id,$sale_document->check_user_id,$sale_document->sale_person_id,$sale_document->branch_id);

            if ($this->settings->doctor_and_patient){
                $maintainer_info = array_merge($maintainer_info,array_merge(array(
                    "doctor_name" => '',
                    "doctor_institute_name" => ''
                ),
                (new DoctorSaleRecord($this->assistant->crud->connection))->sale_record_info($sale_document->document_id))
                );
            }

            $result = array_merge($this->assistant->crud->object_vars_by_model(new \App\Sale\Model\SaleDocumentView(),$sale_document),
                get_object_vars($sale_document_custom_property_view),
                $this->document_change_view_data($document_id),
                $maintainer_info,
                $document_action_instance->get_action_data(),
                $document_action_permissions);
        }
        return $result;

    }
    public function get_activities($document_id){
        $challan_records = (new DeliveryChallan($this->assistant->crud->connection))->get_challan_basic_records($document_id,false);
        $cancel_records = (new UndeliveredCancel($this->assistant->crud->connection))->get_cancel_basic_records($document_id,false);
        $change_in_items = (new SaleChangeInItem($this->assistant->crud->connection))->get_sale_change_in_items_basic($document_id);
        $return_items = (new SaleReturnItem($this->assistant->crud->connection))->get_sale_return_items_basic($document_id);
        $payment_records = (new Payment($this->assistant->crud->connection))->get_payments_basic($document_id);
        $affected_ids = array($document_id);
        foreach ($challan_records as $item){
            $affected_ids[] = $item['document_id'];
        }
        foreach ($cancel_records as $item){
            $affected_ids[] = $item['document_id'];
        }
        foreach ($change_in_items as $item){
            $affected_ids[] = $item['document_id'];
        }
        foreach ($return_items as $item){
            $affected_ids[] = $item['document_id'];
        }
        foreach ($payment_records as $item){
            $affected_ids[] = $item['document_id'];
        }

        $affected_ids = array_unique($affected_ids);

        return (new Activity($this->assistant->crud->connection))->get_list(array('affected_ids'=>$affected_ids))->data;


    }

    public function get_overdue_sales($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $due_date = $requirement['due_date'] ?? '';

        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\SaleOverDueView());
        $sql = "left join documents on documents.document_id = invoice_sales.document_id 
        
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
         ";
        $sql .= "where documents.active != :delete and documents.payment_status != :payment_status and invoice_sales.due_date = :due_date  ";
        $data = array(
            ":delete" => 2,
            ":due_date" => $due_date,
            ":payment_status" => 1,
        );


        if ($limit){
            $sql .= "  limit $limit ";
        }

        $debugger->data = $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data,true);

        $status_definition_instance = new DocumentStatusDefinition();
        foreach ($debugger->data as $index => $item){
            $this->net_payable_amount = $item['net_payable_amount'];
            $this->total_paid_amount = $item['total_paid_amount'];
            $this->total_cancel_amount = $item['total_cancel_amount'];
            $this->total_return_amount = $item['total_return_amount'];

            $debugger->data[$index]['net_payable_amount'] = $this->assistant->number->amount($item['net_payable_amount']);
            $debugger->data[$index]['due_amount'] = $this->get_net_payable_amount();
            $debugger->data[$index]['payment_status'] = $status_definition_instance->get_payment_status($item['payment_status']);
        }
        $debugger->status = 1;
        return $debugger;

    }

    public function get_list($requirement=array(),$limit=0,$skip=0,$pos=false){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\SaleBasicView());
        $sql = "left join documents on documents.document_id = invoice_sales.document_id 
        
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id ";
        $sql .= "where documents.active != :delete  ";
        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and invoice_sales.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }
        if (!$document_id){
            $sql .= '  and documents.branch_id = :branch_id ';
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            creator_profile.name like :sale_person_keyword or 
            customer_profile.name like :customer_keyword or 
            invoice_sales.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":sale_person_keyword" => "%$search_keyword%",
                ":customer_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by invoice_sales.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
                $debugger->data[$index]['delivery_status_switch'] = 1;
                $debugger->data[$index]['payment_status_switch'] = 1;
                $debugger->data[$index]['document_check_switch'] = 1;
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['delivery_status_switch'] = 1;
            $debugger->data['document_check_switch'] = 1;
            $debugger->data['payment_status_switch'] = 1;
        }

        $debugger->status = 1;
        return $debugger;

    }
    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }


    public function today_sales(){
        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\SaleDashboardView());
        $sql = "left join documents on documents.document_id = invoice_sales.document_id 
        where documents.active != :delete and date(documents.time) = :date";
        $data = array(
            ":delete" => 2,
            ":date" => date("Y-m-d"),
        );
        $logged_user_type = $this->assistant->client->logged_user_type();
        if ($logged_user_type and $logged_user_type == "admin"){
            $branch_ids = (new Access($this->assistant->crud->connection))->my_permitted_branches();
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and documents.branch_id in($join_branch_ids) ";
        }


        return $this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data,true);
    }


    public function dashboard_card(){
        $report_instance = new ReportAction();

        $report_data = $report_instance->make_peity_visitor_data($this->today_sales());
        return (new DashboardCardMeta("Sale",$report_data->data,$report_data->total))->get_meta();

    }

    public function document_change_view_data($document_id){

        $change_view = new SaleChangeViewMeta();

        $delivery_challan_instance = new DeliveryChallanItem($this->assistant->crud->connection);
        $undelivered_sale_instance = new SaleUndelivered($this->assistant->crud->connection);
        $return_item_instance = new SaleReturnItem($this->assistant->crud->connection);
        $change_in_item_instance = new SaleChangeInItem($this->assistant->crud->connection);
        $change_out_item_instance = new SaleChangeOutItem($this->assistant->crud->connection);
        $cancel_item_instance = new UndeliveredCancelItem($this->assistant->crud->connection);
        $change_view->delivered_items = $delivery_challan_instance->get_sale_delivery_challan_items($document_id);
        $change_view->undelivered_items = $undelivered_sale_instance->get_undelivered_sale_items($document_id);
        $change_view->return_items = $return_item_instance->get_sale_return_items($document_id);
        $change_view->change_in_items = $change_in_item_instance->get_sale_change_in_items($document_id);
        $change_view->change_out_items = $change_out_item_instance->get_sale_change_out_items($document_id);
        $change_view->cancel_items = $cancel_item_instance->get_sale_cancel_items($document_id);
        $change_view->payments = (new Payment($this->assistant->crud->connection))->get_payment_records($document_id);

        if ($change_view->undelivered_items){
            $change_view->undelivered_available = 1;
        }
        if ($change_view->delivered_items or $change_view->payments or $change_view->undelivered_items or $change_view->return_items or $change_view->change_in_items or $change_view->change_out_items or $change_view->cancel_items){
            $change_view->all_change_available = 1;
        }

        return get_object_vars($change_view);
    }

    public function send_push_pull_message(){
        $template_params_instance = new SystemNotificationTemplateParams();
        $profile_instance = new Profile($this->assistant->crud->connection);
        $profile_instance->update_properties($this->receiver_id);

        $this->settings->update_customer_bulk_message_template_property();
        $message_instance = new SendCustomerMessageAndNotification($this->assistant->crud->connection);
        $message_instance->sender = $this->document_id;
        $message_instance->receiver = $this->receiver_id;
        $message_instance->message = $this->settings->customer_bulk_message_templates['invoice_created'] ?? '';
        $message_instance->notification_title = "Invoice created";
        $message_instance->message_title = $this->member_id;
        $message_instance->message_category = 'notify';
        $message_instance->icon = $this->settings->logo;


        $template_params_instance->total_amount = $this->net_payable_amount;
        $template_params_instance->due_amount = $this->get_net_payable_amount();
        $template_params_instance->company_name = $this->settings->company_name;
        $template_params_instance->user_name = $profile_instance->name;
        $template_params_instance->issue_date = $this->issue_date;
        $template_params_instance->payment_status = (new DocumentStatusDefinition())->get_payment_status(0);
        $template_params_instance->document_member_id = $this->member_id;


        $message_instance->template_render_params = $template_params_instance->get_params();
        $message_instance->create_pair();

        $message_instance->execution();
    }

    public function create(){
        //save invoice sale
        $this->assistant->crud->creator("invoice_sales",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'issue_date' => 'required|date',
            'receiver_id' => 'required',
            'type_option' => 'required',
            'document_type' => 'required',
            'due_day' => 'integer|positive_number',
            'discount' => 'numeric|positive_number',
            'transport_cost' => 'numeric|positive_number',
            'labor_cost' => 'numeric|positive_number',

            //// sale items
            'branch_item_id' => 'array|required',
            "branch_item_id.*" => "required",
            "rate" => "array",
            "rate.*" => "required|numeric|positive_number",
            "quantity" => "array",
            "quantity.*" => "required|numeric|positive_number",

            "item_unit" => "array",
            "item_unit.*" => "required",

            "item_size" => "array",
            "item_size.*" => "required",

            "item_inventory_type" => "array",
            "item_inventory_type.*" => "required",



        ];

        if (!$this->settings->item_additional_fields['size']){
            unset($rules['item_size']);
            unset($rules['item_size.*']);
        }
        if (!$this->manufacture){
            unset($rules['item_inventory_type']);
            unset($rules['item_inventory_type.*']);
        }
        

        $validation = $validation_instance->validate($rules,array(

        ));


        if ($this->receiver_id){
            $profile_instance = new Profile($this->assistant->crud->connection);
            $profile_instance->update_properties($this->receiver_id);
            if (!$profile_instance->assigned){
                $debugger_instance->add_error("Customer not assigned");
                $validation->status = 0;
            }

        }

        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }



    public function form_item_data_collection(){
        $id_information_instance = new IdInformation();
        $array_instance = new ArrayAction();
        $unit_instance = new Unit($this->assistant->crud->connection);
        $promotion_rule_instance = new PromotionRule($this->assistant->crud->connection);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $this->branch_item_ids = $_REQUEST['branch_item_id'] ?? array();

        $item_quantities = $_REQUEST['quantity'] ?? array();
        $item_units = $_REQUEST['item_unit'] ?? array();
        $item_sizes = $_REQUEST['item_size'] ?? array();
        $item_inventory_types = $_REQUEST['item_inventory_type'] ?? array();
        $item_rates = $_REQUEST['rate'] ?? array();

        $this->branch_items = $branch_item_instance->get_stocks($this->branch_item_ids,true);

        $stock_type_instance = new ItemStockType();

        $branch_item_sizes = array();

        if ($this->settings->item_additional_fields['size']) {
            $branch_item_sizes = (new BranchItemSize($this->assistant->crud->connection))->get_branch_item_size_details($item_sizes);
        }
        
        $branch_item_inventory_types = array();
        if ($this->manufacture) {
            $branch_item_inventory_types = (new BranchItemInventoryType($this->assistant->crud->connection))->get_branch_item_inventory_type_details($item_inventory_types);
        }

        $combined_stocks = array();
        if ($this->manufacture and $this->settings->item_additional_fields['size']) {
            $combined_stocks = (new CombinedAdditionalStock($this->assistant->crud->connection))->get_multiple_combined_additional_stocks($this->branch_item_ids);
        }

        $stock_wise_data = array(
            "sizes" => $branch_item_sizes,
            "inventory_types" => $branch_item_inventory_types,
            "combined_stocks" => $combined_stocks,
        );
        

        foreach ($this->branch_item_ids as $index => $branch_item_id){
            //filter branch item
            $filter = $array_instance->query_in_array($this->branch_items,array(
                "branch_item_id" => $branch_item_id
            ));
            if (!$filter){
                throw new Exception("Branch item not found");
            }


            $this->items[] = array(
                "branch_item_id" => $branch_item_id,
                "quantity" => $item_quantities[$index],
                "rate" => $item_rates[$index],
                "unit_id" => $item_units[$index],
                "branch_item_size_id" => $item_sizes[$index] ?? 0,
                "branch_item_inventory_type_id" => $item_inventory_types[$index] ?? 0,
                "default_unit_id" => $filter['default_unit_id'],
                "name" => $filter['name'],
                "size" => '',
                "inventory_type" => '',
                "combined_stock_id" => '',
                "promotion_status" => $filter['promotion_status'],
                "promotion_category" => $filter['promotion_category'],
                "vat" => $filter['vat_amount'],
                "vat_type" => $filter['vat_type'],
                "item_id" => $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"))
            ); /// flat quantity,line total,grand total,offer total etc added in calculation function

            $this->item_ids[] = $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"));
        }


        $this->item_units = $unit_instance->get_multiple_item_units($this->item_ids);
        $this->promotion_rules = $promotion_rule_instance->get_multiple_item_promotion_rules($this->item_ids);

        foreach ($this->items as $index => $item){

            $this->items[$index]['flat_quantity'] = $unit_instance->item_unit_quantity($item['quantity'],$item['unit_id'],"default",
                $array_instance->query_in_array($this->item_units,array(
                    "item_id" => $item['item_id']
                ),true),
                $item['default_unit_id']
            );

            $this->items[$index]['flat_rate'] = $unit_instance->item_unit_price($item['rate'],$item['unit_id'],"default",
                $array_instance->query_in_array($this->item_units,array(
                    "item_id" => $item['item_id']
                ),true),
                $item['default_unit_id']
            );
            $item = $this->items[$index];

            $stock_ids = array(
                "branch_item_size_id" => $item['branch_item_size_id'],
                "branch_item_id" => $item['branch_item_id'],
                "branch_item_inventory_type_id" => $item['branch_item_inventory_type_id'],

            );


            $stock_validation = $stock_type_instance->validation($this->settings,$stock_wise_data,$filter,$stock_ids,$item['flat_quantity'],false);
            foreach ($stock_validation as $key => $value){
                $this->items[$index][$key] = $value;
            }
        }



    }
    public function calculation(){
        $number_instance = new NumberAction();

        $calculated_data = array(
            "grand_total" => 0,
            "actual_total" => 0,
            "total_purchase_price" => 0,
            "total_vat" => 0,
            "discount" => 0,
            "net_payable_amount" => 0,
            "total_bonus_amount" => 0,
            "round_amount" => 0,
        );

        foreach ($this->items as $index => $item){
            $line_calculation = $this->line_calculation($item);
            $calculated_data['actual_total'] += $line_calculation['line_total'];
            $calculated_data['grand_total'] += $line_calculation['grand_total'];
            $calculated_data['total_bonus_amount'] += $line_calculation['bonus_amount'];
            $calculated_data['total_vat'] += $line_calculation['flat_vat'];


            ///update item fields
            $this->items[$index]['line_total'] = $line_calculation['line_total'];
            $this->items[$index]['grand_total'] = $line_calculation['grand_total'];
            $this->items[$index]['vat'] = $line_calculation['vat'];
            $this->items[$index]['vat_type'] = $line_calculation['vat_type'];
            $this->items[$index]['flat_vat'] = $line_calculation['flat_vat'];
            $this->items[$index]['bonus_id'] = $line_calculation['bonus_id'];
            $this->items[$index]['bonus_amount'] = $line_calculation['bonus_amount'];
            $this->items[$index]['bonus_quantity'] = $line_calculation['bonus_quantity'];


        }

        if ($this->settings->invoice_optional_inputs['vat'] and $this->settings->invoice_optional_inputs['vat_type'] == 'invoice'){
            $calculated_data['total_vat'] = $this->vat;

            if ($this->vat_type == 'percent'){
                $calculated_data['total_vat'] = ($calculated_data['actual_total'] * $this->vat ) / 100;
            }
            $calculated_data['grand_total'] += $calculated_data['total_vat'];
        }

        $this->grand_total = ($calculated_data['grand_total'] + $this->total_transport_cost + $this->total_labor_cost) - $calculated_data['total_bonus_amount'];
        $this->actual_total_price = $calculated_data['actual_total'];
        $this->bonus_total = $calculated_data['total_bonus_amount'];
        $this->total_vat = $calculated_data['total_vat'];
        $this->flat_discount = $number_instance->percent_or_flat_amount($this->discount,$this->grand_total,$this->discount_type);

        $this->net_payable_amount = $this->grand_total - $this->flat_discount;
        $round_figure = $number_instance->round($this->net_payable_amount);
        $this->round_amount = $round_figure['round_amount'];
        $this->net_payable_amount = $round_figure['amount'];


        return $calculated_data;
    }

    public function line_calculation($item){
        $number_action = new NumberAction();
        $item_instance = new Item($this->assistant->crud->connection);
        $line_total_data = array(
            "line_total" => 0,
            "rate" => 0,
            "quantity" => 0,
            "labor_cost" => 0,
            "commission" => 0,
            "vat" => 0,
            "vat_type" => 0,
            "flat_vat" => 0,
            "grand_total" => 0,
            "discount" => 0,
            "name" => 0,
            "bonus_quantity" => 0,
            "bonus_amount" => 0,
            "bonus_id" => 0,
        );
        $line_total_data['rate'] = $item['rate'];
        $line_total_data['quantity'] = $item['quantity'];

        $line_total_data['line_total'] = $number_action->amount($line_total_data['rate'] * $line_total_data['quantity']);

        if ($this->settings->invoice_optional_inputs['vat'] and $this->settings->invoice_optional_inputs['vat_type'] == 'item'){
            $line_total_data['vat'] = $item['vat'];
            $line_total_data['vat_type'] = $item['vat_type'];
            $line_total_data['flat_vat'] = $item['vat'];

            if ($item['vat_type'] == 'percent'){
                $line_total_data['flat_vat'] = ($line_total_data['line_total'] * $item['vat'])/100;
            }
        }



        $bonus_calculation = $item_instance->item_bonus_calculation(array_merge($item,array(
            "flat_quantity" => $item['flat_quantity'],
            "flat_rate" => $item['flat_rate'],
            "rate" => $line_total_data['rate']
        )),$this->promotion_rules);

        $line_total_data['bonus_id'] = $bonus_calculation['bonus_id'];
        $line_total_data['bonus_quantity'] = $bonus_calculation['bonus_quantity'];
        $line_total_data['bonus_amount'] = $bonus_calculation['bonus_amount'];
        if ($bonus_calculation['bonus_quantity']){
            $line_total_data['line_total'] += $bonus_calculation['bonus_amount'];
        }

        $line_total_data['grand_total'] = $line_total_data['line_total'] + $line_total_data['flat_vat'];

        return $line_total_data;
    }


    public function form_data_collection(){
        $this->duplication_remove_of_request_items();
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->due_day = $_REQUEST['due_day'] ?? $this->due_day;
        $this->due_day = empty($this->due_day) ? 0 : $this->due_day;
        $this->receiver_id = $_REQUEST['receiver_id'] ?? $this->receiver_id;
        $this->sale_person = $_REQUEST['sale_person'] ?? $this->sale_person;
        $this->doctor = $_REQUEST['doctor'] ?? $this->doctor;
        $this->doctor_institute = $_REQUEST['doctor_institute'] ?? $this->doctor_institute;
        $this->discount = $_REQUEST['discount'] ?? $this->discount;
        $this->discount = empty($this->discount) ? 0 : $this->discount;
        $this->discount_type = $_REQUEST['discount_type'] ?? $this->discount_type;
        
        $this->vat = $_REQUEST['vat'] ?? $this->vat;
        $this->vat = empty($this->vat) ? 0 : $this->vat;
        $this->vat_type = $_REQUEST['vat_type'] ?? $this->vat_type;
        
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;
        $this->sales_coordinator_ids = $_REQUEST['coordinator'] ?? $this->sales_coordinator_ids;
        $this->total_labor_cost = $_REQUEST['labor_cost'] ?? $this->total_labor_cost;
        $this->total_labor_cost = empty($this->total_labor_cost) ? 0 : $this->total_labor_cost;
        $this->total_transport_cost = $_REQUEST['transport_cost'] ?? $this->total_transport_cost;
        $this->total_transport_cost = empty($this->total_transport_cost) ? 0 : $this->total_transport_cost;
        $this->deliverable = 1;

        if (!$this->due_day){
            $this->due_day = 1;
        }
        $this->due_date = $this->assistant->time->due_date($this->issue_date,$this->due_day);
        $this->notify_date = $this->due_date;

        $this->total_paid_amount = 0;
        $this->total_return_amount = 0;
        $this->total_cancel_amount = 0;
        $this->change_total = 0;

        return true;
    }

    public function generate_accounts(){
        $setting_instance = $this->settings;
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);

        foreach ($this->items as $item){
            $advance_sources = array();
            $description = $item['name'];
            if ($this->settings->item_additional_fields['size'] and $this->manufacture){
                $advance_sources[] = $item['combined_stock_id'];
                $description .= ' - '.$item['size'];
                $description .= " - ".$item['inventory_type'];
            }
            elseif ($this->settings->item_additional_fields['size']){
                $advance_sources[] = $item['branch_item_size_id'];
                $description .= ' - '.$item['size'];
            }

            elseif ($this->manufacture){
                $advance_sources[] = $item['branch_item_inventory_type_id'];
                $description .= " - ".$item['inventory_type'];
            }

            // item
            $accounts_manager_instance->add_registry(
                4,
                $this->receiver_id,
                $item['branch_item_id'],
                $item['line_total'],
                "Sale item ".$description,join(',',$advance_sources),
                join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person)))
            );
            // vat
            $accounts_manager_instance->add_registry(3,
                $this->receiver_id,
                $item['branch_item_id'],
                $item['flat_vat'],
                "Sale item vat ".$description,
                join(',',$advance_sources),
                join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person)))
            );
        }

        /// invoice base vat accounts entry
        if ($this->settings->invoice_optional_inputs['vat'] and $this->settings->invoice_optional_inputs['vat_type'] == 'invoice'){
            // vat
            $accounts_manager_instance->add_registry(3,$this->receiver_id,'',$this->total_vat,"Sale vat ",'',
                join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))));
        }

        $accounts_manager_instance->add_registry(62,$this->receiver_id,'',$this->total_labor_cost,"Labor cost ",'',
            join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))));

        $accounts_manager_instance->add_registry(1,$this->receiver_id,'',$this->total_transport_cost,"Transport cost ",'',
            join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))));

        $accounts_manager_instance->add_registry(6,$this->receiver_id,'',$this->round_amount,"Sale Round amount ",'',
            join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))));

        $accounts_manager_instance->add_registry(2,$this->receiver_id,'',$this->flat_discount,"Sale discount ",'',
            join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))));

        return $accounts_manager_instance->execute();
    }

    public function save_sale_items(){
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        foreach ($this->items as $item){
            $sale_item_instance->branch_item_id = $item['branch_item_id'];
            $sale_item_instance->quantity = $item['quantity'];
            $sale_item_instance->flat_quantity = $item['flat_quantity'];
            $sale_item_instance->flat_rate = $item['flat_rate'];
            $sale_item_instance->rate = $item['rate'];
            $sale_item_instance->line_total = $item['line_total'];
            $sale_item_instance->grand_line_total = $item['grand_total'];
            $sale_item_instance->bonus_id = $item['bonus_id'];
            $sale_item_instance->bonus_amount = $item['bonus_amount'];
            $sale_item_instance->bonus_quantity = $item['bonus_quantity'];
            $sale_item_instance->unit_id = $item['unit_id'];
            $sale_item_instance->branch_item_size_id = $item['branch_item_size_id'];
            $sale_item_instance->branch_item_inventory_type_id = $item['branch_item_inventory_type_id'];
            $sale_item_instance->document_id = $this->document_id;
            $sale_item_instance->vat = $item['vat'];
            $sale_item_instance->vat_type = $item['vat_type'];
            $sale_item_instance->flat_vat = $item['flat_vat'];

            $sale_item_instance->create();
        }
        return true;
    }
    public function sale_person_record(){
        if ($this->sale_person){
            $sale_record_instance = new SaleRecord($this->assistant->crud->connection);
            $sale_record_instance->user_id = $this->sale_person;
            $sale_record_instance->document_id = $this->document_id;
            $sale_record_instance->create();
        }
        return true;
    }

    public function doctor_sale_person_record(){
        if ($this->doctor){
            $doctor_sale_record_instance = new DoctorSaleRecord($this->assistant->crud->connection);
            $doctor_sale_record_instance->user_id = $this->doctor;
            $doctor_sale_record_instance->institute_id = $this->doctor_institute;
            $doctor_sale_record_instance->document_id = $this->document_id;
            $doctor_sale_record_instance->create();
        }
        return true;
    }

    public function save_coordinators(){
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        foreach ($this->sales_coordinator_ids as $coordinator_id){
            $coordinator_instance->document_id = $this->document_id;
            $coordinator_instance->coordinator = $coordinator_id;
            $coordinator_instance->create();
        }
    }


    public function add(){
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
            $this->form_item_data_collection();

            $this->calculation();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->assistant->client->logged_branch_id(),$this->receiver_id);
                $this->document_id = $document_info->document_id;
                $this->member_id = $document_info->member_id;

                /// save invoice sale information
                $this->create();

                //save invoice items information
                $this->save_sale_items();

                /// sale person  record
                $this->sale_person_record();
                if ($this->settings->doctor_and_patient){
                    $this->doctor_sale_person_record();
                }


                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }
                // save coordinators record
                $this->save_coordinators();

                //update sale person of customer
                $customer_instance = new Customer($this->assistant->crud->connection);
                $customer_instance->sale_person_update($this->sale_person,$this->receiver_id);


                /// save accounts entries
                $generate_accounts = $this->generate_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }

                $this->save_activity($this->document_id,"add");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
                $debugger_instance->status = 0;
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){

            $debugger_instance->data = $this->get_basic($this->document_id);

            $item_updates = array();

            $debugger_instance->add_property('item_updates',$item_updates);
            $debugger_instance->add_property("customer_update",array(
                "sale_person_id" => $this->sale_person,
                "customer_id" => $this->receiver_id
            ));
            try{
                $this->send_push_pull_message();
            }catch (Exception $exception){}

        }

        return $debugger_instance;
    }
    public function edit_form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
            'labor_cost' => 'numeric|positive_number',
            'transport_cost' => 'numeric|positive_number',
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

    public function edit_form_data_collection(){
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->sales_coordinator_ids = $_REQUEST['coordinator'] ?? $this->sales_coordinator_ids;
        $this->sale_person = $_REQUEST['sale_person'] ?? $this->sale_person;
        $this->total_labor_cost = $_REQUEST['labor_cost'] ?? $this->total_labor_cost;
        $this->total_labor_cost = empty($this->total_labor_cost) ? 0 : $this->total_labor_cost;
        $this->total_transport_cost = $_REQUEST['transport_cost'] ?? $this->total_transport_cost;
        $this->total_transport_cost = empty($this->total_transport_cost) ? 0 : $this->total_transport_cost;
        $this->adjustment_discount = $_REQUEST['adjustment_discount'] ?? $this->adjustment_discount;
        $this->adjustment_discount = empty($this->adjustment_discount) ? 0 : $this->adjustment_discount;

        $this->doctor = $_REQUEST['doctor'] ?? $this->doctor;
        $this->doctor_institute = $_REQUEST['doctor_institute'] ?? $this->doctor_institute;

        return true;
    }

    public function edit_calculation(){
        /// sale instance নতুন করে নিতে হবে। কারন update properties করলে form থেকে যে ডাটা পেয়েছি তা হারিয়ে যাবে।
        $sale_instance = new Sale($this->assistant->crud->connection);
        $sale_instance->update_properties($this->document_id);
        $this->edit_sale_info = $sale_instance->get_sale();
        if ($this->document_id){
            $this->grand_total = $sale_instance->grand_total - ($sale_instance->total_labor_cost + $sale_instance->total_transport_cost) + ($this->total_transport_cost + $this->total_labor_cost);
            $this->net_payable_amount = $this->grand_total - $sale_instance->flat_discount;

            if ($this->net_payable_amount < $this->adjustment_discount){
                throw new Exception("Rounding discount not more that ".$this->net_payable_amount);
            }
            $this->net_payable_amount -= $this->adjustment_discount;


            $round_figure = $this->assistant->number->round($this->net_payable_amount);
            $this->round_amount = $round_figure['round_amount'];
            $this->net_payable_amount = $round_figure['amount'];

        }
        else{
            throw new Exception("Document information not found");
        }


    }
    public function generate_edit_accounts(){
        $number_instance = $this->assistant->number;
        $setting_instance = $this->settings;
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);

        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->update_properties($this->document_id);

        if ($this->edit_sale_info['total_labor_cost']){
            //reverse accounts entry for labor cost
            $accounts_manager_instance->add_registry(62,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_sale_info['total_labor_cost']),"Labor cost reverse");
        }
        if ($this->edit_sale_info['total_transport_cost']){
            //reverse accounts entry for transport cost
            $accounts_manager_instance->add_registry(1,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_sale_info['total_transport_cost']),"Transport cost reverse");
        }

        if ($this->edit_sale_info['round_amount']){
            //reverse accounts entry for round amount
            $accounts_manager_instance->add_registry(6,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_sale_info['round_amount']),"Round amount reverse");
        }

        if ($this->edit_sale_info['adjustment_discount']){
            //reverse accounts entry for adjustment_discount
            $accounts_manager_instance->add_registry(2,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_sale_info['adjustment_discount']),"Adjustment discount reverse");
        }


        // new account entry for labor cost
        $accounts_manager_instance->add_registry(62,$document_instance->receiver_id,'',$this->total_labor_cost,"Labor cost ");
        // new account entry for transport cost
        $accounts_manager_instance->add_registry(1,$document_instance->receiver_id,'',$this->total_transport_cost,"Transport cost ");
        // new account entry for round amount
        $accounts_manager_instance->add_registry(6,$document_instance->receiver_id,'',$this->round_amount,"Round amount ");
        // new account entry for adjustment_discount
        $accounts_manager_instance->add_registry(2,$document_instance->receiver_id,'',$this->adjustment_discount,"Adjustment discount amount ");


        return $accounts_manager_instance->execute();
    }

    public function edit_basic(){
        return $this->assistant->crud->modifier("invoice_sales","where document_id = :document_id",array(
            "updates" => array(
                "grand_total" => $this->grand_total,
                "net_payable_amount" => $this->net_payable_amount,
                "round_amount" => $this->round_amount,
                "total_labor_cost" => $this->total_labor_cost,
                "total_transport_cost" => $this->total_transport_cost,
                "adjustment_discount" => $this->adjustment_discount,
                "note" => $this->note,
                "memo_number" => $this->memo_number
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id
            )
        ));
    }
    public function remove_coordinators(){
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        return $coordinator_instance->remove_coordinators($this->document_id);
    }
    public function edit_sale_person(){
        $sale_record_instance = new SaleRecord($this->assistant->crud->connection);
        $sale_record_instance->user_id = $this->sale_person;
        $sale_record_instance->document_id = $this->document_id;
        $sale_record_instance->update();
    }
    
    public function edit_doctor_sale_person(){
        $doctor_sale_record_instance = new DoctorSaleRecord($this->assistant->crud->connection);
        $doctor_sale_record_instance->user_id = $this->doctor;
        $doctor_sale_record_instance->institute_id = $this->doctor_institute;
        $doctor_sale_record_instance->document_id = $this->document_id;
        $doctor_sale_record_instance->update();
    }


    public function edit(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->edit_form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->edit_form_data_collection();

            $this->edit_calculation();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $this->edit_sale_person();
                if ($this->settings->doctor_and_patient){
                    $this->edit_doctor_sale_person();
                }

                /// update invoice sale information
                $this->edit_basic();

                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }

                //remove before coordinators
                $this->remove_coordinators();

                // save coordinators record
                $this->save_coordinators();

                /// save accounts entries
                $generate_accounts = $this->generate_edit_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }
                $this->save_activity($this->document_id,"edit");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message("Updated");
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
                $debugger_instance->status =0;
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }



    public function update_deliverable_status($document_id,$status){
        return $this->assistant->crud->modifier("invoice_sales","where document_id = :document_id",array(
            "updates" => array(
                "deliverable" => $status
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
    }

    public function delete($document_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($document_id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;
                $this->update_properties($document_id);
                $this->is_delete_possible($document_id);

                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->update_properties($document_id);
                $delete_accounts_adjustment = (new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$document_instance->branch_id,$document_instance->type_option))->execute();

                if (!$delete_accounts_adjustment->status){
                    $debugger->merge_issues_from_other($delete_accounts_adjustment);
                }
                else{
                    $document_instance->delete($document_id);
                    $this->save_activity($document_id,"delete");
                }

                $debugger->add_property('document_id',$document_id);
                $debugger->add_property('description',$document_instance->member_id);


                if (!$debugger->issue_found()){
                    $transaction->status = 1;
                    $debugger->status = 1;
                    $debugger->add_message("Delete successful");
                }

            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
                $debugger->status = 0;
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }


    public function is_delete_possible($document_id){
        $challan_instance = new DeliveryChallan($this->assistant->crud->connection);
        $cancel_instance = new UndeliveredCancel($this->assistant->crud->connection);

        $get_challan_records = $challan_instance->get_challan_basic_records($document_id);
        $get_cancel_records = $cancel_instance->get_cancel_basic_records($document_id);

        if ($get_cancel_records){
            throw new Exception("Not allow for Undelivered cancel available");
        }
        if ($get_challan_records){
            throw new Exception("Not allow for Delivery challan available");
        }

    }

    public function paid_amount_increment($amount,$document_id){
        return $this->assistant->crud->modifier("invoice_sales","total_paid_amount = total_paid_amount + :amount where document_id = :document_id",array(
            ":amount" => $amount,
            ":document_id" => $document_id
        ));

    }
    public function assign_delivered_status($document_id){
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $sale_items = $sale_item_instance->get_sale_items($document_id);

        $total_item = 0;
        $total_adjusted = 0;
        $total_canceled = 0;

        foreach ($sale_items as $item){
            $total_item += $item['flat_quantity'];
            $total_adjusted += $item['delivered_quantity'] + $item['canceled_quantity'];
            $total_canceled += $item['canceled_quantity'];
        }

        $status = 0;
        if ($total_adjusted < $total_item){
            if ($total_adjusted){
                $status = 2;
            }
        }
        elseif ($total_adjusted == $total_item){
            $status = 1;
        }

        if ($total_canceled == $total_item){
            $status = 3;
        }


        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->update_delivery_status($document_id,$status);


        if ($status == 3 or $status == 1){
            $this->update_deliverable_status($document_id,0);
        }
        return $status;

    }

    public function assign_payment_status($document_id){
        $this->update_properties($document_id);
        $status = 0;

        $net_payable_amount = $this->get_net_payable_amount();

        if ($net_payable_amount <= 0){
            $status = 1;
        }
        else if ($net_payable_amount > 0 and $this->total_paid_amount > 0){
            $status = 2;
        }

        if ($this->net_payable_amount <= $this->total_cancel_amount){
            $status = 3;
        }

        (new Document($this->assistant->crud->connection))->update_payment_status($document_id,$status);

        return $status;

    }

    public function update_reconciliation_status($document_id,$status){
        return $this->assistant->crud->modifier("invoice_sales","where document_id = :document_id",array(
            "updates" => array(
                "bank_reconciliation" => $status
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
    }



}
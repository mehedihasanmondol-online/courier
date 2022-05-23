<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/11/2021
 * Time: 4:00 PM
 */

class Purchase
{
    public $model;
    public $assistant;

    use \App\Purchase\Model\PurchaseTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;
    use DocumentDuplicateItemRemover;

    public $document_type_option_id = 6;
    public $document_type_id = 2;
    public $table_name = "bill_purchases";

    public $items = array();
    public $branch_item_ids = array();
    public $branch_items = array();
    public $item_ids = array();
    public $item_units = array();
    public $receiver_id = "";
    public $sales_coordinator_ids = array();
    public $edit_purchase_info;
    public $settings;
    public $manufacture = 0;
    public $lc = 0;


    public function __construct($connection = null)
    {
        $this->model = new App\Purchase\Model\Purchase();
        $this->assistant = new CommonAssistant($connection);

        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->settings->set_manufacture_item_additional_field();
        $this->manufacture = $this->settings->is_manufacture_switch_on();

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Purchase\Model\PurchaseView());
        $sql = "
        where bill_purchases.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("bill_purchases",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_purchase(){
        return $this->assistant->crud->object_vars_by_model(new App\Purchase\Model\PurchaseView(),$this);
    }

    public function get_net_payable_amount(){
        return $this->assistant->number->amount($this->net_payable_amount - ($this->total_paid_amount + $this->total_return_amount));
    }

    public function get_activities($document_id){
        $returns = (new PurchaseReturn($this->assistant->crud->connection))->get_return_basic_records($document_id);
        $payment_records = (new Payment($this->assistant->crud->connection))->get_payments_basic($document_id);
        $affected_ids = array($document_id);
        foreach ($returns as $item){
            $affected_ids[] = $item['document_id'];
        }

        foreach ($payment_records as $item){
            $affected_ids[] = $item['document_id'];
        }

        $affected_ids = array_unique($affected_ids);

        return (new Activity($this->assistant->crud->connection))->get_list(array('affected_ids'=>$affected_ids))->data;


    }

    public function lc_price($amount,$exchange_rate){
        $price = 0;
        if ($this->assistant->number->is_divisional($amount,$exchange_rate)){
            $price = $this->assistant->number->amount($amount / $exchange_rate,2);
        }
        return $price;
    }

    public function get_purchase_document($document_id,$only_calculation_fields=false){
        $columns = $this->assistant->crud->columns_by_model(new App\Purchase\Model\PurchaseDocumentView());
        $sql = " left join documents on documents.document_id = bill_purchases.document_id 
        
        left join checked_documents on checked_documents.document_id = bill_purchases.document_id 
        where bill_purchases.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $purchase_document = new \App\Purchase\Model\PurchaseDocumentView();

        $this->update_properties($document_id);

        foreach ($this->assistant->crud->retriever("bill_purchases",$columns,$sql,$data) as $key => $value){
            $purchase_document->$key = $value;
        }

        $purchase_document->exchange_rate = $this->assistant->number->amount($purchase_document->exchange_rate);
        $purchase_document->lc_date = $purchase_document->lc_date == "0000-00-00" ? '' : $purchase_document->lc_date;

        if ($purchase_document->lc_date){
            $purchase_document->lc_date = $this->assistant->time->text_date_time("j M, Y ",$purchase_document->lc_date." 00:00:00");
        }

//        $this->assistant->print_array($_REQUEST);
        $lc = $_REQUEST['lc'] ?? false;

        if ($only_calculation_fields){
            $lc = false;
        }

        if ($lc){
            $purchase_document->net_payable_amount = $this->lc_price($purchase_document->net_payable_amount,$purchase_document->exchange_rate);
            $purchase_document->total_paid_amount = $this->lc_price($purchase_document->total_paid_amount,$purchase_document->exchange_rate);
            $purchase_document->grand_total = $this->lc_price($purchase_document->grand_total,$purchase_document->exchange_rate);
            $purchase_document->round_amount = $this->lc_price($purchase_document->round_amount,$purchase_document->exchange_rate);
            $purchase_document->flat_discount = $this->lc_price($purchase_document->flat_discount,$purchase_document->exchange_rate);
            $purchase_document->actual_total_price = $this->lc_price($purchase_document->actual_total_price,$purchase_document->exchange_rate);
            $purchase_document->total_vat = $this->lc_price($purchase_document->total_vat,$purchase_document->exchange_rate);
            $purchase_document->total_transport_cost = $this->lc_price($purchase_document->total_transport_cost,$purchase_document->exchange_rate);
            $purchase_document->total_labor_cost = $this->lc_price($purchase_document->total_labor_cost,$purchase_document->exchange_rate);
        }



        $purchase_document->net_payable_amount = $this->assistant->number->amount($purchase_document->net_payable_amount);


        $purchase_document->total_paid_amount = $this->assistant->number->amount($purchase_document->total_paid_amount,2);
        $purchase_document->grand_total = $this->assistant->number->amount($purchase_document->grand_total,2);
        $purchase_document->round_amount= $this->assistant->number->amount($purchase_document->round_amount,2);
        $purchase_document->flat_discount= $this->assistant->number->amount($purchase_document->flat_discount,2);
        $purchase_document->actual_total_price= $this->assistant->number->amount($purchase_document->actual_total_price,2);
        $purchase_document->total_vat= $this->assistant->number->amount($purchase_document->total_vat,2);
        $purchase_document->total_transport_cost= $this->assistant->number->amount($purchase_document->total_transport_cost,2);
        $purchase_document->total_labor_cost= $this->assistant->number->amount($purchase_document->total_labor_cost,2);


        $purchase_document_custom_property_view = new \App\purchase\Model\purchaseDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $bill_instance = new BillType();
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $purchase_item_instance = new PurchaseItem($this->assistant->crud->connection);
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($bill_instance->options,array(
            "id" => 6 /// 6 = purchase
        ));

        if ($filter){
            $purchase_document_custom_property_view->document_type_option_name = $filter['name'];
        }

        $document_action_permissions = array();

        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();

        if (!$only_calculation_fields){
            $purchase_document_custom_property_view->different_date = 0;
            $purchase_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$purchase_document->time);
            $purchase_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$purchase_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$purchase_document->time) != $this->assistant->time->text_date_time("Y-m-d",$purchase_document->issue_date)){
                $purchase_document_custom_property_view->different_date = 1;
                $purchase_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$purchase_document->time);

            }
            $purchase_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $purchase_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$purchase_document->issue_date);

            if ($purchase_document->check_status_text){
                $purchase_document->check_status_text = $string_instance->readable_text($purchase_document->check_status_text);
            }
            $coordinators = $coordinator_instance->get_coordinators($document_id);
            $purchase_document_custom_property_view->coordinator_names = $coordinator_instance->get_coordinator_names($document_id,$coordinators);
            $purchase_document_custom_property_view->coordinator_ids = $coordinator_instance->get_coordinator_ids($document_id,$coordinators);
            $purchase_document_custom_property_view->items = $purchase_item_instance->get_purchase_items($document_id);
            if ($lc){
                foreach ($purchase_document_custom_property_view->items as $index => $item){
                    $purchase_document_custom_property_view->items[$index]['rate'] = $this->lc_price($item['rate'],$purchase_document->exchange_rate);
                    $purchase_document_custom_property_view->items[$index]['line_total'] = $this->lc_price($item['line_total'],$purchase_document->exchange_rate);
                    $purchase_document_custom_property_view->items[$index]['grand_line_total'] = $this->lc_price($item['grand_line_total'],$purchase_document->exchange_rate);
                }

            }
            $purchase_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($purchase_document->net_payable_amount);
            $purchase_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($purchase_document_custom_property_view->support_images){
                $purchase_document_custom_property_view->support_image_available = 1;
            }

            if ($array_instance->query_in_array($purchase_document_custom_property_view->items,array("returnable_quantity" => 0),false,">")){
                $purchase_document_custom_property_view->return_adjustment = 1;
            }

            if ($purchase_document_custom_property_view->return_adjustment){
                $purchase_document_custom_property_view->customization = 1;
            }

            $purchase_document_custom_property_view->payments = (new Payment($this->assistant->crud->connection))->get_payment_records($document_id);

            $purchase_document_custom_property_view->activities = $this->get_activities($document_id);

            $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);



            foreach ($document_action_permissions as $action => $value){
                $document_action_instance->$action = $value;
            }


            if ($purchase_document->exchange_rate and $document_action_permissions['lc']){
                $purchase_document_custom_property_view->lc_available = 1;
            }
            else{
                $purchase_document_custom_property_view->lc_available = 0;
            }

            if ($lc){
                $purchase_document_custom_property_view->lc_view = 1;
            }



            $document_action_instance->payment = 0;
            $document_action_instance->return = 0;



        }

        $purchase_document_custom_property_view->payment_amount = $this->assistant->number->amount($this->get_net_payable_amount());
        $purchase_document_custom_property_view->payment_switch = 1;
        if ($purchase_document_custom_property_view->payment_amount <= 0){
            $purchase_document_custom_property_view->payment_switch = 0;
        }

        if ($lc){
            $purchase_document_custom_property_view->payment_switch = 0;
            $purchase_document_custom_property_view->return_adjustment = 0;
            $purchase_document_custom_property_view->payments = array();
        }


        /*এখানে action permission গুলো pagecomponent permission থেকে নিবো।
        আর dropdown available calculation এর জন্য document action switch ব্যবহার করব, যেহেতু pagecomponent permission দিয়ে
        document action switch update করছি। তাই dropdown এর জন্য যা প্রয়োজন তাছাড়াও অতিরিক্ত switch on হয়ে যাচ্ছে, তাই
         যে switch গুলো প্রয়োজন নেই সেগুলো manually off করে দিচ্ছি।
        */

        $result = array();
        if ($only_calculation_fields){
            $result = array_merge($this->assistant->crud->object_vars_by_model(new \App\purchase\Model\purchaseDocumentView(), $purchase_document),
                get_object_vars($purchase_document_custom_property_view));
        }
        else{
            $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($purchase_document->receiver_id,$purchase_document->creator_id,$purchase_document->check_user_id,"",$purchase_document->branch_id);

            $result = array_merge($this->assistant->crud->object_vars_by_model(new \App\purchase\Model\purchaseDocumentView(),
                $purchase_document),
                get_object_vars($purchase_document_custom_property_view),
                $maintainer_info,
                $document_action_instance->get_action_data(),
                $document_action_permissions);
        }

        return $result;
    }

    public function get_list($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Purchase\Model\PurchaseBasicView());
        $sql = "left join documents on documents.document_id = bill_purchases.document_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
        left join profiles as vendor_profile on vendor_profile.user_id = documents.receiver_id 
        where documents.active != :delete ";
        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and bill_purchases.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }
        if (!$document_id){
            $sql .= '  and documents.branch_id = :branch_id ';
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            vendor_profile.name like :vendor_keyword or 
            bill_purchases.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":vendor_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by bill_purchases.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("bill_purchases",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
                $debugger->data[$index]['payment_status_switch'] = 1;
                $debugger->data[$index]['document_check_switch'] = 1;
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['document_check_switch'] = 1;
            $debugger->data['payment_status_switch'] = 1;
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }

    public function today_purchases(){
        $columns = $this->assistant->crud->columns_by_model(new App\Purchase\Model\PurchaseDashboardView());
        $sql = "left join documents on documents.document_id = bill_purchases.document_id 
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

        return $this->assistant->crud->retriever("bill_purchases",$columns,$sql,$data,true);
    }

    public function dashboard_card(){
        $report_instance = new ReportAction();
        $report_data = $report_instance->make_peity_visitor_data($this->today_purchases());

        return (new DashboardCardMeta("Purchase",$report_data->data,$report_data->total))->get_meta();
    }

    public function create(){
        //save bill purchase
        $this->assistant->crud->creator("bill_purchases",$this->assistant->crud->prepare_insert_data($this->model,$this));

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
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $this->branch_item_ids = $_REQUEST['branch_item_id'] ?? array();

        $item_quantities = $_REQUEST['quantity'] ?? array();
        $item_units = $_REQUEST['item_unit'] ?? array();
        $item_rates = $_REQUEST['rate'] ?? array();
        $item_sizes = $_REQUEST['item_size'] ?? array();
        $item_inventory_types = $_REQUEST['item_inventory_type'] ?? array();

        $stock_type_instance = new ItemStockType();

        $branch_item_sizes = array();
        if ($this->settings->item_additional_fields['size']) {
            $branch_item_sizes = (new BranchItemSize($this->assistant->crud->connection))->get_branch_item_size_details($item_sizes);
        }

        $branch_item_inventory_types = array();
        if ($this->manufacture){
            $branch_item_inventory_types = (new BranchItemInventoryType($this->assistant->crud->connection))->get_multiple_branch_item_inventory_types($this->branch_item_ids);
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


        $this->branch_items = $branch_item_instance->get_stocks($this->branch_item_ids,true);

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
                "branch_item_size_id" => $item_sizes[$index] ?? 0,
                "branch_item_inventory_type_id" => $item_inventory_types[$index] ?? 0,
                "unit_id" => $item_units[$index],
                "default_unit_id" => $filter['default_unit_id'],
                "name" => $filter['name'],
                "size" => '',
                "inventory_type" => '',
                "combined_stock_id" => '',
                "promotion_status" => $filter['promotion_status'],
                "promotion_category" => $filter['promotion_category'],
                "item_id" => $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"))
            ); /// flat quantity,line total,grand total,offer total etc added in calculation function

            $this->item_ids[] = $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"));
        }


        $this->item_units = $unit_instance->get_multiple_item_units($this->item_ids);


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
            "total_vat" => 0,
            "discount" => 0,
            "net_payable_amount" => 0,
            "round_amount" => 0,
        );

        foreach ($this->items as $index => $item){
            $line_calculation = $this->line_calculation($item);
            $calculated_data['actual_total'] += $line_calculation['line_total'];
            $calculated_data['grand_total'] += $line_calculation['grand_total'];


            ///update item fields
            $this->items[$index]['line_total'] = $line_calculation['line_total'];
            $this->items[$index]['grand_total'] = $line_calculation['grand_total'];
            $this->items[$index]['vat'] = $line_calculation['vat'];


        }

        $this->grand_total = $calculated_data['grand_total'] + $this->total_transport_cost + $this->total_labor_cost;
        $this->actual_total_price = $calculated_data['actual_total'];
        $this->flat_discount = $number_instance->percent_or_flat_amount($this->discount,$this->grand_total,$this->discount_type);

        $this->net_payable_amount = $this->grand_total - $this->flat_discount;
        $round_figure = $number_instance->round($this->net_payable_amount);
        $this->round_amount = $round_figure['round_amount'];
        $this->net_payable_amount = $round_figure['amount'];


        return $calculated_data;
    }

    public function line_calculation($item){
        $number_action = new NumberAction();
        $line_total_data = array(
            "line_total" => 0,
            "rate" => 0,
            "quantity" => 0,
            "labor_cost" => 0,
            "commission" => 0,
            "vat" => 0,
            "grand_total" => 0,
            "discount" => 0,
            "name" => 0,
        );
        $line_total_data['rate'] = $item['rate'];
        $line_total_data['quantity'] = $item['quantity'];
        $line_total_data['line_total'] = $number_action->amount($line_total_data['rate'] * $line_total_data['quantity']);

        $line_total_data['grand_total'] = $line_total_data['line_total'];



        return $line_total_data;
    }

    public function form_data_collection(){
        $this->duplication_remove_of_request_items();
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->due_day = $_REQUEST['due_day'] ?? $this->due_day;
        $this->due_day = empty($this->due_day) ? 0 : $this->due_day;
        $this->receiver_id = $_REQUEST['receiver_id'] ?? $this->receiver_id;
        $this->discount = $_REQUEST['discount'] ?? $this->discount;
        $this->discount = empty($this->discount) ? 0 : $this->discount;
        $this->discount_type = $_REQUEST['discount_type'] ?? $this->discount_type;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;
        $this->sales_coordinator_ids = $_REQUEST['coordinator'] ?? $this->sales_coordinator_ids;
        $this->total_labor_cost = $_REQUEST['labor_cost'] ?? $this->total_labor_cost;
        $this->total_labor_cost = empty($this->total_labor_cost) ? 0 : $this->total_labor_cost;
        $this->total_transport_cost = $_REQUEST['transport_cost'] ?? $this->total_transport_cost;
        $this->total_transport_cost = empty($this->total_transport_cost) ? 0 : $this->total_transport_cost;
        $this->lc_number = $_REQUEST['lc_number'] ?? $this->lc_number;
        $this->lc_date = $_REQUEST['lc_date'] ?? $this->lc_date;
        $this->exchange_currency = $_REQUEST['exchange_currency'] ?? $this->exchange_currency;
        $this->exchange_rate = $_REQUEST['exchange_rate'] ?? $this->exchange_rate;
        $this->exchange_rate = !$this->exchange_rate ? 0 : $this->exchange_rate;
        $this->exchange_currency = !$this->exchange_currency ? '$' : $this->exchange_currency;

        $this->lc = $_REQUEST['lc'] ?? $this->lc;
        if (!$this->lc){
            $this->lc_number = "";
            $this->lc_date = "";
            $this->exchange_currency = "";
            $this->exchange_rate = "";
        }

        return true;
    }

    public function generate_financial_accounts(){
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

            // item account entry
            $accounts_manager_instance->add_registry(26,$this->receiver_id,$item['branch_item_id'],$item['line_total'],"Purchase item ".$description,join(',',$advance_sources),join(",",$this->sales_coordinator_ids));

            //inventory value
            $accounts_manager_instance->add_registry(101,$this->receiver_id,$item['branch_item_id'],$item['line_total'],"Purchase item ".$description,join(',',$advance_sources),join(",",$this->sales_coordinator_ids));
            // vat
            $accounts_manager_instance->add_registry(25,$this->receiver_id,$item['branch_item_id'],$item['vat'],"Purchase item vat ".$description,join(',',$advance_sources),join(",",$this->sales_coordinator_ids));
        }

        //labor cost account entry
        $accounts_manager_instance->add_registry(64,$this->receiver_id,'',$this->total_labor_cost,"Labor cost ",'',join(",",$this->sales_coordinator_ids));
        // transport cost
        $accounts_manager_instance->add_registry(23,$this->receiver_id,'',$this->total_transport_cost,"Transport cost ",'',join(",",$this->sales_coordinator_ids));
        // round amount account entry
        $accounts_manager_instance->add_registry(29,$this->receiver_id,'',$this->round_amount,"Purchase Round amount ",'',join(",",$this->sales_coordinator_ids));
        //discount account entry
        $accounts_manager_instance->add_registry(24,$this->receiver_id,'',$this->flat_discount,"Purchase discount ",'',join(",",$this->sales_coordinator_ids));

        return $accounts_manager_instance->execute();
    }

    public function generate_stock_accounts(){
        $setting_instance = $this->settings;
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->stock_business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);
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

            // item stock account entry
            $accounts_manager_instance->add_registry(27,$this->receiver_id,$item['branch_item_id'],$item['flat_quantity'],"Purchase item ".$description,join(',',$advance_sources),join(",",$this->sales_coordinator_ids),$item['flat_rate']);

        }

        return $accounts_manager_instance->execute();
    }

    public function save_purchase_items(){
        $purchase_item_instance = new PurchaseItem($this->assistant->crud->connection);
        $purchase_item_instance->document_id = $this->document_id;
        foreach ($this->items as $item){
            $purchase_item_instance->branch_item_id = $item['branch_item_id'];
            $purchase_item_instance->branch_item_size_id = $item['branch_item_size_id'];
            $purchase_item_instance->branch_item_inventory_type_id = $item['branch_item_inventory_type_id'];
            $purchase_item_instance->quantity = $item['quantity'];
            $purchase_item_instance->flat_quantity = $item['flat_quantity'];
            $purchase_item_instance->rate = $item['rate'];
            $purchase_item_instance->line_total = $item['line_total'];
            $purchase_item_instance->grand_line_total = $item['grand_total'];
            $purchase_item_instance->unit_id = $item['unit_id'];
            $purchase_item_instance->vat_type = 'flat';

            $purchase_item_instance->create();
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

    public function lc_last_update(){

        if ($this->exchange_rate == ''){
            return true;
        }

        $last_update_instance = new LastUpdate($this->assistant->crud->connection);
        $last_update_instance->update_properties("lc",'bill');
        $last_update_instance->value = json_encode(array(
            "exchange_rate" => $this->exchange_rate,
            "exchange_currency" => $this->exchange_currency,
        ));

        return $last_update_instance->assign();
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

                /// save bill purchase information
                $this->create();

                //save bill items information
                $this->save_purchase_items();

                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }

                // save coordinators record
                $this->save_coordinators();


                /// save financial accounts entries
                $generate_accounts = $this->generate_financial_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }

                /// save stock accounts entries
                $generate_accounts = $this->generate_stock_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }


                $this->save_activity($this->document_id,"add");

                $this->lc_last_update();

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_property('stock_updates',(new BranchItem($this->assistant->crud->connection))->get_stocks($this->branch_item_ids));

                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){
            $debugger_instance->data = $this->get_basic($this->document_id);
        }

        return $debugger_instance;
    }

    public function paid_amount_increment($amount,$document_id){
        return $this->assistant->crud->modifier("bill_purchases","total_paid_amount = total_paid_amount + :amount where document_id = :document_id",array(
            ":amount" => $amount,
            ":document_id" => $document_id
        ));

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

        (new Document($this->assistant->crud->connection))->update_payment_status($document_id,$status);

        return $status;

    }
    public function update_reconciliation_status($document_id,$status){
        return $this->assistant->crud->modifier("bill_purchases","where document_id = :document_id",array(
            "updates" => array(
                "bank_reconciliation" => $status
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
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
        $this->total_labor_cost = $_REQUEST['labor_cost'] ?? $this->total_labor_cost;
        $this->total_labor_cost = empty($this->total_labor_cost) ? 0 : $this->total_labor_cost;
        $this->total_transport_cost = $_REQUEST['transport_cost'] ?? $this->total_transport_cost;
        $this->total_transport_cost = empty($this->total_transport_cost) ? 0 : $this->total_transport_cost;

        $this->lc_number = $_REQUEST['lc_number'] ?? $this->lc_number;
        $this->lc_date = $_REQUEST['lc_date'] ?? $this->lc_date;
        $this->exchange_currency = $_REQUEST['exchange_currency'] ?? $this->exchange_currency;
        $this->exchange_rate = $_REQUEST['exchange_rate'] ?? $this->exchange_rate;
        $this->exchange_rate = !$this->exchange_rate ? 0 : $this->exchange_rate;
        $this->exchange_currency = !$this->exchange_currency ? '$' : $this->exchange_currency;

        return true;
    }

    public function edit_calculation(){
        /// purchase instance নতুন করে নিতে হবে। কারন update properties করলে form থেকে যে ডাটা পেয়েছি তা হারিয়ে যাবে।
        $purchase_instance = new Purchase($this->assistant->crud->connection);
        $purchase_instance->update_properties($this->document_id);
        $this->edit_purchase_info = $purchase_instance->get_purchase();
        if ($this->document_id){
            $this->grand_total = $purchase_instance->grand_total - ($purchase_instance->total_labor_cost + $purchase_instance->total_transport_cost) + ($this->total_transport_cost + $this->total_labor_cost);
            $this->net_payable_amount = $this->grand_total - $purchase_instance->flat_discount;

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

        if ($this->edit_purchase_info['total_labor_cost']){
            //reverse accounts entry for labor cost
            $accounts_manager_instance->add_registry(64,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_purchase_info['total_labor_cost']),"Labor cost reverse");
        }
        if ($this->edit_purchase_info['total_transport_cost']){
            //reverse accounts entry for transport cost
            $accounts_manager_instance->add_registry(23,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_purchase_info['total_transport_cost']),"Transport cost reverse");
        }

        if ($this->edit_purchase_info['round_amount']){
            //reverse accounts entry for round amount
            $accounts_manager_instance->add_registry(29,$document_instance->receiver_id,'',$number_instance->negative_number($this->edit_purchase_info['round_amount']),"Purchase Round amount reverse");
        }

        // new account entry for labor cost
        $accounts_manager_instance->add_registry(64,$document_instance->receiver_id,'',$this->total_labor_cost,"Labor cost ");
        // new account entry for transport cost
        $accounts_manager_instance->add_registry(23,$document_instance->receiver_id,'',$this->total_transport_cost,"Transport cost ");
        // new account entry for round amount
        $accounts_manager_instance->add_registry(29,$document_instance->receiver_id,'',$this->round_amount,"Purchase Round amount ");


        return $accounts_manager_instance->execute();
    }

    public function edit_basic(){
        return $this->assistant->crud->modifier("bill_purchases","where document_id = :document_id",array(
            "updates" => array(
                "grand_total" => $this->grand_total,
                "net_payable_amount" => $this->net_payable_amount,
                "round_amount" => $this->round_amount,
                "total_labor_cost" => $this->total_labor_cost,
                "total_transport_cost" => $this->total_transport_cost,
                "note" => $this->note,
                "memo_number" => $this->memo_number,
                "lc_number" => $this->lc_number,
                "lc_date" => $this->lc_date,
                "exchange_rate" => $this->exchange_rate,
                "exchange_currency" => $this->exchange_currency,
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

                $this->lc_last_update();

                $this->save_activity($this->document_id,"edit");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message("Updated");
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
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
        $purchase_instance = new PurchaseReturn($this->assistant->crud->connection);

        $get_return_records = $purchase_instance->get_return_basic_records($document_id);

        if ($get_return_records){
            throw new Exception("Not allow for return available");
        }

    }


}
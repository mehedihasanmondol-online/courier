<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/15/2021
 * Time: 9:11 AM
 */

class StockIn
{
    public $model;
    public $assistant;

    use \App\StockIn\Model\StockInTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 12;
    public $document_type_id = 3;

    public $receive_document_type_option_id = 23;

    public $table_name = "requisitions";

    public $items = array();
    public $branch_item_ids = array();
    public $branch_items = array();
    public $item_ids = array();
    public $item_units = array();
    public $receiver_id = "";
    public $sales_coordinator_ids = array();
    public $edit_purchase_info;
    public $branch_id = '';

    public function __construct($connection = null)
    {
        $this->model = new App\StockIn\Model\StockIn();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\StockIn\Model\StockInView());
        $sql = "
        where requisitions.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("requisitions",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_stock_in(){
        return $this->assistant->crud->object_vars_by_model(new App\StockIn\Model\StockInView(),$this);
    }


    public function get_stock_in_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\StockIn\Model\StockInDocumentView());
        $sql = " left join documents on documents.document_id = requisitions.document_id 
        left join documents as receive_document on receive_document.document_id = requisitions.receive_document_id 
        left join branches on branches.branch_id = documents.branch_id 
        left join branches as receive_branch on receive_branch.branch_id = receive_document.branch_id 
        left join checked_documents on checked_documents.document_id = requisitions.document_id 
        where requisitions.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $requisition_document = new \App\StockIn\Model\StockInDocumentView();

        foreach ($this->assistant->crud->retriever("requisitions",$columns,$sql,$data) as $key => $value){
            $requisition_document->$key = $value;
        }
        $requisition_document->net_payable_amount = $this->assistant->number->amount($requisition_document->net_payable_amount);


        $requisition_document->grand_total = $this->assistant->number->amount($requisition_document->grand_total,2);
        $requisition_document->actual_total_price= $this->assistant->number->amount($requisition_document->actual_total_price,2);
        $requisition_document->total_transport_cost= $this->assistant->number->amount($requisition_document->total_transport_cost,2);
        $requisition_document->total_labor_cost= $this->assistant->number->amount($requisition_document->total_labor_cost,2);


        $requisition_document_custom_property_view = new \App\StockIn\Model\StockInDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $bill_instance = new RequisitionType();
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $requisition_item_instance = new StockInItem($this->assistant->crud->connection);
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($bill_instance->options,array(
            "id" => $this->document_type_option_id ///
        ));

        if ($filter){
            $requisition_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($requisition_document->document_id){
            $requisition_document_custom_property_view->different_date = 0;
            $requisition_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$requisition_document->time);
            $requisition_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$requisition_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$requisition_document->time) != $this->assistant->time->text_date_time("Y-m-d",$requisition_document->issue_date)){
                $requisition_document_custom_property_view->different_date = 1;
                $requisition_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$requisition_document->time);

            }
            $requisition_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $requisition_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$requisition_document->issue_date);

            if ($requisition_document->check_status_text){
                $requisition_document->check_status_text = $string_instance->readable_text($requisition_document->check_status_text);
            }
            $coordinators = $coordinator_instance->get_coordinators($document_id);
            $requisition_document_custom_property_view->coordinator_names = $coordinator_instance->get_coordinator_names($document_id,$coordinators);
            $requisition_document_custom_property_view->coordinator_ids = $coordinator_instance->get_coordinator_ids($document_id,$coordinators);
            $requisition_document_custom_property_view->items = $requisition_item_instance->get_requisition_items($document_id);
            $requisition_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($requisition_document->net_payable_amount);
            $requisition_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($requisition_document_custom_property_view->support_images){
                $requisition_document_custom_property_view->support_image_available = 1;
            }
//            if ($this->document_type_option_id == 23){
            if (true){
                $requisition_document_custom_property_view->status_update_switch = 1;
            }

        }


        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);


        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();
        foreach ($document_action_permissions as $action => $value){
            $document_action_instance->$action = $value;
        }

        $document_action_instance->confirm = 0;

        /*এখানে action permission গুলো pagecomponent permission থেকে নিবো।
        আর dropdown available calculation এর জন্য document action switch ব্যবহার করব, যেহেতু pagecomponent permission দিয়ে
        document action switch update করছি। তাই dropdown এর জন্য যা প্রয়োজন তাছাড়াও অতিরিক্ত switch on হয়ে যাচ্ছে, তাই
         যে switch গুলো প্রয়োজন নেই সেগুলো manually off করে দিচ্ছি।
        */

        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($requisition_document->receiver_id,$requisition_document->creator_id,$requisition_document->check_user_id,"",$requisition_document->branch_id);
        return array_merge($this->assistant->crud->object_vars_by_model(new \App\StockIn\Model\StockInDocumentView(),
            $requisition_document),
            get_object_vars($requisition_document_custom_property_view),
            $maintainer_info,
            $document_action_instance->get_action_data(),
            $document_action_permissions);
    }

    public function get_list($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\StockIn\Model\StockInBasicView());

        $sql = "left join documents on documents.document_id = requisitions.document_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  ";
        if ($this->document_type_option_id == 23 || $this->document_type_option_id == 24){
            $columns = $this->assistant->crud->columns_by_model(new App\StockIn\Model\ReceiveBasicView());
            $sql .= "left join branches on branches.branch_id = documents.branch_id ";

        }
        $sql .= "left join documents as receive_document on receive_document.document_id = requisitions.receive_document_id 
        left join branches as receive_branch on receive_branch.branch_id = receive_document.branch_id 
        where documents.active != :delete and documents.type_option = :type_option ";


        $data = array(
            ":delete" => 2,
            ":type_option" => $this->document_type_option_id,
        );
        if ($document_id){
            $sql .= ' and requisitions.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }


        if (!$document_id){
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();

            if ($this->document_type_option_id == 12 || $this->document_type_option_id == 13){
                $sql .= ' and documents.branch_id = :branch_id ';

            }
            elseif ($this->document_type_option_id == 23 || $this->document_type_option_id == 24){
                $sql .= ' and receive_document.branch_id = :branch_id ';
            }
        }

        if ($this->document_type_option_id == 23){
            $data[':type_option'] = 12;
        }
        if ($this->document_type_option_id == 24){
            $data[':type_option'] = 13;
        }



        if ($search_keyword){
            $sql .= " and 
            ( 
            receive_branch.name like :receiver_keyword or 
            requisitions.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":receiver_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by requisitions.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("requisitions",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
                $debugger->data[$index]['document_check_switch'] = 1;
                $debugger->data[$index]['document_requisition_switch'] = 1;
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['document_check_switch'] = 1;
            $debugger->data['document_requisition_switch'] = 1;
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }

    public function create(){
        //save bill StockIn
        $this->assistant->crud->creator("requisitions",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'issue_date' => 'required|date',
            'branch' => 'required',
            'transport_cost' => 'numeric|positive_number',
            'labor_cost' => 'numeric|positive_number',

            //// StockIn items
            'branch_item_id' => 'array|required',
            "branch_item_id.*" => "required",
            "rate" => "array",
            "rate.*" => "required|numeric|positive_number",
            "quantity" => "array",
            "quantity.*" => "required|numeric|positive_number",

            "item_unit" => "array",
            "item_unit.*" => "required",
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

    public function duplication_remove_of_request_items(){
        $array_instance = new ArrayAction();

        /// item duplication কত বার হয়েছে তা বের করে নিয়ে duplication item সবগুলির  quantity যোগ করে unique item এর  quantity update করে দিতে হবে।

        $merge_data = array();
        foreach ($_REQUEST['branch_item_id'] as $index => $branch_item_id){
            $quantity = $_REQUEST['quantity'][$index];
            $unit_id = $_REQUEST['item_unit'][$index];
            $key = $branch_item_id."_".$unit_id;
            if (isset($merge_data[$key])){
                $merge_data[$key]['quantity'] += $quantity;
                $merge_data[$key]['time_of_item'] += 1;
            }
            else{
                $merge_data[$key] = array(
                    "quantity" => $quantity,
                    "time_of_item" => 1,
                    "unit_id" => $unit_id,
                    "branch_item_id" => $branch_item_id,
                    "rate" => $_REQUEST['rate'][$index],
                );
            }
        }

        $_REQUEST['branch_item_id'] = array();
        $_REQUEST['quantity'] = array();
        $_REQUEST['item_unit'] = array();
        $_REQUEST['rate'] = array();

        $i = 0;
        foreach ($merge_data as $key => $item){
            $_REQUEST['branch_item_id'][$i] = $item['branch_item_id'];
            $_REQUEST['quantity'][$i] = $item['quantity'];
            $_REQUEST['item_unit'][$i] = $item['unit_id'];
            $_REQUEST['rate'][$i] = $item['rate'];

            $i++;
        }

        return true;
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
                "unit_id" => $item_units[$index],
                "default_unit_id" => $filter['default_unit_id'],
                "name" => $filter['name'],
                "promotion_status" => $filter['promotion_status'],
                "promotion_category" => $filter['promotion_category'],
                "item_id" => $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"))
            ); /// flat quantity,line total,grand total,offer total etc added in calculation function

            $this->item_ids[] = $id_information_instance->number_to_id($id_information_instance->id_info($branch_item_id,"option"));
        }



        $this->item_units = $unit_instance->get_multiple_item_units($this->item_ids);
    }

    public function calculation(){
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
            $this->items[$index]['flat_quantity'] = $line_calculation['flat_quantity'];
            $this->items[$index]['line_total'] = $line_calculation['line_total'];
            $this->items[$index]['grand_total'] = $line_calculation['grand_total'];


        }

        $this->grand_total = $calculated_data['grand_total'] + $this->total_transport_cost + $this->total_labor_cost;
        $this->actual_total_price = $calculated_data['actual_total'];

        $this->net_payable_amount = $this->grand_total;



        return $calculated_data;
    }

    public function line_calculation($item){
        $unit_instance = new Unit($this->assistant->crud->connection);
        $array_instance = new ArrayAction();
        $number_action = new NumberAction();
        $line_total_data = array(
            "line_total" => 0,
            "rate" => 0,
            "flat_rate" => 0,
            "quantity" => 0,
            "flat_quantity" => 0,
            "labor_cost" => 0,
            "grand_total" => 0,
            "name" => 0,
        );
        $line_total_data['rate'] = $item['rate'];
        $line_total_data['quantity'] = $item['quantity'];
        $line_total_data['flat_quantity'] = $unit_instance->item_unit_quantity($item['quantity'],$item['unit_id'],"default",
            $array_instance->query_in_array($this->item_units,array(
                "item_id" => $item['item_id']
            ),true),
            $item['default_unit_id']
        );

        $line_total_data['flat_rate'] = $unit_instance->item_unit_price($item['rate'],$item['unit_id'],"default",
            $array_instance->query_in_array($this->item_units,array(
                "item_id" => $item['item_id']
            ),true),
            $item['default_unit_id']
        );

        $line_total_data['line_total'] = $number_action->amount($line_total_data['rate'] * $line_total_data['quantity']);

        $line_total_data['grand_total'] = $line_total_data['line_total'];


        return $line_total_data;
    }

    public function form_data_collection(){
        $this->duplication_remove_of_request_items();
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->branch_id = $_REQUEST['branch'] ?? $this->branch_id;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;
        $this->sales_coordinator_ids = $_REQUEST['coordinator'] ?? $this->sales_coordinator_ids;
        $this->total_labor_cost = $_REQUEST['labor_cost'] ?? $this->total_labor_cost;
        $this->total_labor_cost = empty($this->total_labor_cost) ? 0 : $this->total_labor_cost;
        $this->total_transport_cost = $_REQUEST['transport_cost'] ?? $this->total_transport_cost;
        $this->total_transport_cost = empty($this->total_transport_cost) ? 0 : $this->total_transport_cost;


        return true;
    }


    public function generate_financial_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);
        $element_map_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);
        $elements_map = $element_map_instance->get_element_maps($setting_instance->business_type_id,$this->document_type_option_id);

        $item_account_id = $element_map_instance->get_element_account_id(46,$elements_map);

        foreach ($this->items as $item){
            // item account entry
            $accounts_manager_instance->add_registry($item_account_id,46,$this->receiver_id,$item['line_total'],"Stock in item ".$item['name'],$item['branch_item_id']);
        }

        return $accounts_manager_instance->execute();
    }
    public function generate_receive_financial_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->receive_document_id,$setting_instance->business_type_id,$this->branch_id,$this->receive_document_type_option_id);
        $element_map_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);
        $elements_map = $element_map_instance->get_element_maps($setting_instance->business_type_id,$this->receive_document_type_option_id);

        $item_account_id = $element_map_instance->get_element_account_id(66,$elements_map);

        foreach ($this->items as $item){
            // item account entry
            $accounts_manager_instance->add_registry($item_account_id,66,$this->receiver_id,$item['line_total'],"Stock in receive item ".$item['name'],$item['branch_item_id']);

        }


        return $accounts_manager_instance->execute();
    }

    public function generate_stock_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->stock_business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);
        $element_map_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);
        $elements_map = $element_map_instance->get_element_maps($setting_instance->stock_business_type_id,$this->document_type_option_id);

        $stock_item_account_id = $element_map_instance->get_element_account_id(47,$elements_map);

        foreach ($this->items as $item){
            // item stock account entry
            $accounts_manager_instance->add_registry($stock_item_account_id,47,$item['branch_item_id'],$item['flat_quantity'],"stock in item ".$item['name'],$item['branch_item_id']);

        }

        return $accounts_manager_instance->execute();
    }

    public function generate_receive_stock_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->receive_document_id,$setting_instance->stock_business_type_id,$this->branch_id,$this->receive_document_type_option_id);
        $element_map_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);
        $elements_map = $element_map_instance->get_element_maps($setting_instance->stock_business_type_id,$this->receive_document_type_option_id);

        $stock_item_account_id = $element_map_instance->get_element_account_id(67,$elements_map);

        foreach ($this->items as $item){
            // item stock account entry
            $accounts_manager_instance->add_registry($stock_item_account_id,67,$item['branch_item_id'],$item['flat_quantity'],"Stock in receive item ".$item['name'],$item['branch_item_id']);

        }

        return $accounts_manager_instance->execute();
    }


    public function save_requisition_items(){
        $purchase_item_instance = new StockInItem($this->assistant->crud->connection);
        $purchase_item_instance->document_id = $this->document_id;
        foreach ($this->items as $item){
            $purchase_item_instance->branch_item_id = $item['branch_item_id'];
            $purchase_item_instance->quantity = $item['quantity'];
            $purchase_item_instance->flat_quantity = $item['flat_quantity'];
            $purchase_item_instance->rate = $item['rate'];
            $purchase_item_instance->line_total = $item['line_total'];
            $purchase_item_instance->grand_line_total = $item['grand_total'];
            $purchase_item_instance->unit_id = $item['unit_id'];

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

                $document_info = $document_instance->create_document($this->document_type_id,$this->receive_document_type_option_id,$this->branch_id,$this->receiver_id);
                $this->receive_document_id = $document_info->document_id;


                /// save bill StockIn information
                $this->create();

                //save StockIn items information
                $this->save_requisition_items();

                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }

                // save coordinators record
                $this->save_coordinators();

                $this->save_activity($this->document_id,"add");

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




    public function edit_form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
//            'labor_cost' => 'numeric|positive_number',
//            'transport_cost' => 'numeric|positive_number',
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

        return true;
    }

    public function edit_calculation(){
        /// purchase instance নতুন করে নিতে হবে। কারন update properties করলে form থেকে যে ডাটা পেয়েছি তা হারিয়ে যাবে।
//        $purchase_instance = new Purchase($this->assistant->crud->connection);
//        $purchase_instance->update_properties($this->document_id);
//        $this->edit_purchase_info = $purchase_instance->get_purchase();
//        if ($this->document_id){
//            $this->grand_total = $purchase_instance->grand_total - ($purchase_instance->total_labor_cost + $purchase_instance->total_transport_cost) + ($this->total_transport_cost + $this->total_labor_cost);
//            $this->net_payable_amount = $this->grand_total - $purchase_instance->flat_discount;
//
//            $round_figure = $this->assistant->number->round($this->net_payable_amount);
//            $this->round_amount = $round_figure['round_amount'];
//            $this->net_payable_amount = $round_figure['amount'];
//
//        }
//        else{
//            throw new Exception("Document information not found");
//        }


    }
    public function generate_edit_accounts(){
//        $number_instance = new NumberAction();
//        $setting_instance = new Setting($this->assistant->crud->connection);
//        $setting_instance->update_property();
//        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);
//        $element_map_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);
//        $elements_map = $element_map_instance->get_element_maps($setting_instance->business_type_id,$this->document_type_option_id);
//
//        $labor_cost_account_id = $element_map_instance->get_element_account_id(64,$elements_map);
//        $transport_cost_account_id = $element_map_instance->get_element_account_id(23,$elements_map);
//        $round_amount_account_id = $element_map_instance->get_element_account_id(29,$elements_map);
//
//        $document_instance = new Document($this->assistant->crud->connection);
//        $document_instance->update_properties($this->document_id);
//
//        if ($this->edit_purchase_info['total_labor_cost']){
//            //reverse accounts entry for labor cost
//            $accounts_manager_instance->add_registry($labor_cost_account_id,64,$document_instance->receiver_id,$number_instance->negative_number($this->edit_purchase_info['total_labor_cost']),"Labor cost reverse");
//        }
//        if ($this->edit_purchase_info['total_transport_cost']){
//            //reverse accounts entry for transport cost
//            $accounts_manager_instance->add_registry($transport_cost_account_id,23,$document_instance->receiver_id,$number_instance->negative_number($this->edit_purchase_info['total_transport_cost']),"Transport cost reverse");
//        }
//
//        if ($this->edit_purchase_info['round_amount']){
//            //reverse accounts entry for round amount
//            $accounts_manager_instance->add_registry($round_amount_account_id,29,$document_instance->receiver_id,$number_instance->negative_number($this->edit_purchase_info['round_amount']),"Purchase Round amount reverse");
//        }
//
//        // new account entry for labor cost
//        $accounts_manager_instance->add_registry($labor_cost_account_id,64,$document_instance->receiver_id,$this->total_labor_cost,"Labor cost ");
//        // new account entry for transport cost
//        $accounts_manager_instance->add_registry($transport_cost_account_id,23,$document_instance->receiver_id,$this->total_transport_cost,"Transport cost ");
//        // new account entry for round amount
//        $accounts_manager_instance->add_registry($round_amount_account_id,29,$document_instance->receiver_id,$this->round_amount,"Purchase Round amount ");
//
//
//        return $accounts_manager_instance->execute();
    }

    public function edit_basic(){
        return $this->assistant->crud->modifier("requisitions","where document_id = :document_id",array(
            "updates" => array(
//                "grand_total" => $this->grand_total,
//                "net_payable_amount" => $this->net_payable_amount,
//                "round_amount" => $this->round_amount,
//                "total_labor_cost" => $this->total_labor_cost,
//                "total_transport_cost" => $this->total_transport_cost,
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
//                $generate_accounts = $this->generate_edit_accounts();
//                if (!$generate_accounts->status){
//                    $debugger_instance->merge_issues_from_other($generate_accounts);
//                }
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

                $settings = new Setting($this->assistant->crud->connection);
                $settings->update_property();
                $this->update_properties($document_id);

                $finance_accounts_adjustment_instance = new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$settings->business_type_id);

                $finance = $finance_accounts_adjustment_instance->execute();
                if (!$finance->status){
                    $debugger->merge_issues_from_other($finance);
                }

                $stock_accounts_adjustment_instance = new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$settings->stock_business_type_id);

                $stock = $stock_accounts_adjustment_instance->execute();
                if (!$stock->status){
                    $debugger->merge_issues_from_other($stock);
                }

                /// receive reverse accounts entry
                $finance_accounts_adjustment_instance = new AccountsDeleteAdjustment($this->assistant->crud->connection,$this->receive_document_id,$settings->business_type_id);

                $finance = $finance_accounts_adjustment_instance->execute();
                if (!$finance->status){
                    $debugger->merge_issues_from_other($finance);
                }

                $stock_accounts_adjustment_instance = new AccountsDeleteAdjustment($this->assistant->crud->connection,$this->receive_document_id,$settings->stock_business_type_id);

                $stock = $stock_accounts_adjustment_instance->execute();
                if (!$stock->status){
                    $debugger->merge_issues_from_other($stock);
                }


                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->delete($document_id);
                $document_instance->delete($this->receive_document_id);
                $this->save_activity($document_id,"delete");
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


}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/8/2021
 * Time: 11:48 AM
 */

class DeliveryChallan
{
    public $model;
    public $assistant;

    use \App\DeliveryChallan\Model\DeliveryChallanTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 3;
    public $document_type_id = 1;
    public $table_name = "invoice_delivery_challans";
    public $document_id = '';
    public $sale_document_id = '';
    public $branch_id = "";

    public $items = array();
    public $items_units = array();
    public $item_ids = array();
    public $branch_item_ids = array();

    public $sale_document_info;
    public $manufacture = 0;

    public $sales_coordinator_ids = array();
    public $sale_person = "";
    public $doctor = "";

    public function __construct($connection = null,$sale_document_id="",$items=array())
    {
        $this->model = new App\DeliveryChallan\Model\DeliveryChallan();
        $this->assistant = new CommonAssistant($connection);
        $this->sale_document_id = $sale_document_id;
        $this->document_id_of = $this->sale_document_id;
        $this->items = $items;
        foreach ($this->items as $item){
            $this->item_ids[] = $item['item_id'];
        }

        $this->sale_document_info = new Document($this->assistant->crud->connection);
        $this->sale_document_info->update_properties($sale_document_id);
        $this->branch_id = $this->sale_document_info->branch_id;



    }
    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallan\Model\DeliveryChallanView());
        $sql = "
        where invoice_delivery_challans.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("invoice_delivery_challans",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_delivery_challan(){
        return $this->assistant->crud->object_vars_by_model(new App\DeliveryChallan\Model\DeliveryChallanView(),$this);
    }

    public function get_challan_document($document_id){

        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallan\Model\DeliveryChallanDocumentView());
        $sql = " left join documents on documents.document_id = invoice_delivery_challans.document_id 
        left join branches on branches.branch_id = documents.branch_id 
        left join invoice_sales on invoice_sales.document_id = invoice_delivery_challans.document_id_of 
        left join documents as invoice_document on invoice_document.document_id = invoice_sales.document_id 
        
        left join user_sales_records on user_sales_records.document_id = invoice_sales.document_id 
        
        left join checked_documents on checked_documents.document_id = invoice_delivery_challans.document_id 
        where invoice_delivery_challans.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $challan_document = new \App\DeliveryChallan\Model\DeliveryChallanDocumentView();


        foreach ($this->assistant->crud->retriever("invoice_delivery_challans",$columns,$sql,$data) as $key => $value){
            $challan_document->$key = $value;
        }


        $challan_document_custom_property_view = new \App\DeliveryChallan\Model\DeliveryChallanCustomPropertyView();
        $array_instance = new ArrayAction();
        $invoice_instance = new InvoiceType();
        $challan_item_instance = new DeliveryChallanItem($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($invoice_instance->options,array(
            "id" => $challan_document->document_type_option
        ));

        if ($filter){
            $challan_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($challan_document->document_id){
            $challan_document_custom_property_view->different_date = 0;
            $challan_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$challan_document->time);
            $challan_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$challan_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$challan_document->time) != $this->assistant->time->text_date_time("Y-m-d",$challan_document->issue_date)){
                $challan_document_custom_property_view->different_date = 1;
                $challan_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$challan_document->time);

            }
            $challan_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $challan_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$challan_document->issue_date);
            
            $challan_document_custom_property_view->items = $challan_item_instance->get_delivery_challan_items($document_id);

            if ($array_instance->query_in_array($challan_document_custom_property_view->items,array("line_action" => 0),false,">")){
                $challan_document_custom_property_view->stock_customization = 1;
            }

            if ($array_instance->query_in_array($this->items,array("return_possibility" => 0))){
                $challan_document_custom_property_view->return_adjustment = 1;
            }
            if ($challan_document_custom_property_view->stock_customization or $challan_document_custom_property_view->return_adjustment){
                $challan_document_custom_property_view->customization = 1;
            }
            
        }

        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);



        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($challan_document->receiver_id,$challan_document->creator_id,$challan_document->check_user_id,$challan_document->sale_person_id,$challan_document->branch_id);

        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();

        foreach ($document_action_permissions as $action => $value){
            $document_action_instance->$action = $value;
        }

        return array_merge($this->assistant->crud->object_vars_by_model(new \App\DeliveryChallan\Model\DeliveryChallanDocumentView(),$challan_document),
            get_object_vars($challan_document_custom_property_view),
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

        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallan\Model\DeliveryChallanBasicView());
        $sql = "left join documents on documents.document_id = invoice_delivery_challans.document_id 
        left join invoice_sales on invoice_sales.document_id = invoice_delivery_challans.document_id_of 
        left join documents as invoice_document on invoice_document.document_id = invoice_sales.document_id 
       
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
        
        where documents.active != :delete ";
        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and invoice_delivery_challans.document_id = :document_id ';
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
            invoice_document.member_id like :invoice_member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":sale_person_keyword" => "%$search_keyword%",
                ":customer_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":invoice_member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }

        if ($limit and !$document_id){
            $sql .= " order by invoice_delivery_challans.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("invoice_delivery_challans",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
        }

        $debugger->status = 1;
        return $debugger;

    }
    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }

    public function create(){
        //save delivery challan
        $this->assistant->crud->creator("invoice_delivery_challans",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function save_challan_items(){
        $array_instance = new ArrayAction();
        $challan_item_instance = new DeliveryChallanItem($this->assistant->crud->connection);
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $sale_items = $sale_item_instance->get_sale_items($this->sale_document_id);

        $unit_instance = new Unit($this->assistant->crud->connection);
        $this->items_units = $unit_instance->get_multiple_item_units($this->item_ids);

        foreach ($this->items as $index => $item){
            $sale_item = $array_instance->query_in_array($sale_items,array(
                "branch_item_id" => $item['branch_item_id']
            ));
            if (!$sale_item){
                throw new Exception("Sale item not found or ".$item['name']);
            }

            $challan_item_instance->document_id = $this->document_id;
            $challan_item_instance->branch_item_id = $item['branch_item_id'];
            $challan_item_instance->quantity = $item['quantity'];
            $challan_item_instance->unit_id = $item['unit_id'];
            $challan_item_instance->flat_quantity = $item['flat_quantity'];
            $challan_item_instance->branch_item_size_id = $item['branch_item_size_id'] ?? 0;
            $challan_item_instance->branch_item_inventory_type_id = $item['branch_item_inventory_type_id'] ?? 0;
            $challan_item_instance->rate = $item['rate'];
            $challan_item_instance->line_total = $item['rate'] * $item['quantity'];
            $challan_item_instance->invoice_bonus_quantity_available = $item['invoice_bonus_available'];


            $current_total_delivered = $sale_item['delivered_quantity'] + $item['flat_quantity'];
            $net_deliverable_quantity = $sale_item['flat_quantity'] - $sale_item['delivered_quantity'];
            $current_bonus_quantity = 0;
            if ($current_total_delivered > $sale_item['flat_quantity']){
                $current_bonus_quantity = $item['flat_quantity'] - $net_deliverable_quantity;
                $challan_item_instance->flat_quantity = $net_deliverable_quantity;
                $challan_item_instance->quantity = $unit_instance->item_unit_quantity($challan_item_instance->flat_quantity,$item['default_unit_id'],$item['unit_id'],$array_instance->query_in_array($this->items_units,array(
                    "item_id" => $item['item_id']
                    ),true
                ),$item['default_unit_id']);

            }


            $challan_item_instance->bonus_quantity = $current_bonus_quantity;

            $this->items[$index]['bonus_quantity'] = $challan_item_instance->bonus_quantity;
            $this->items[$index]['flat_quantity'] = $challan_item_instance->flat_quantity;

            $challan_item_instance->create();

            /// sale item delivered quantity update
            $sale_item_instance->item_delivered_increment($challan_item_instance->flat_quantity,$item['branch_item_id'],$this->sale_document_id);

            /// sale item bonus delivered quantity update
            if ($challan_item_instance->bonus_quantity){
                $sale_item_instance->item_bonus_delivered_increment($challan_item_instance->bonus_quantity,$item['branch_item_id'],$this->sale_document_id);
            }

        }



    }


    public function calculation(){
        $this->total_amount = 0;
        foreach ($this->items as $item){
            $this->total_amount += $item['rate'] * $item['quantity'];
        }
    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'issue_date' => 'date',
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
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;

        return true;
    }

    public function generate_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $setting_instance->update_item_additional_fields_property();
        $setting_instance->update_required_document_property();
        $setting_instance->set_manufacture_item_additional_field();
        $this->manufacture = $setting_instance->is_manufacture_switch_on();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->stock_business_type_id,$this->branch_id,$this->document_type_option_id);

        foreach ($this->items as $item){
            $advance_sources = array();
            // item stock account entry
            $description = $item['name'];
            if ($setting_instance->item_additional_fields['size'] and $this->manufacture){
                $advance_sources[] = $item['combined_stock_id'];
                $description .= ' - '.$item['size'];
                $description .= " - ".$item['inventory_type'];
            }
            elseif ($setting_instance->item_additional_fields['size']){
                $advance_sources[] = $item['branch_item_size_id'];
                $description .= ' - '.$item['size'];
            }

            elseif ($this->manufacture){
                $advance_sources[] = $item['branch_item_inventory_type_id'];
                $description .= " - ".$item['inventory_type'];
            }

            $accounts_manager_instance->add_registry(7,'',$item['branch_item_id'],$item['flat_quantity'],"Delivery item ".$description,
                join(',',$advance_sources),
                join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))),
                $item['flat_rate']);
            if ($item['bonus_quantity']){
                //bonus item stock account entry
                $accounts_manager_instance->add_registry(63,'',$item['branch_item_id'],$item['bonus_quantity'],"Delivery bonus item ".$description,
                    join(',',$advance_sources),
                    join(",",array_merge($this->sales_coordinator_ids,array($this->doctor,$this->sale_person))),
                    $item['flat_rate']);
            }

        }

        return $accounts_manager_instance->execute();
    }




    public function add(){
        $debugger_instance = new Debugger();

        try{
            $this->calculation();
            $validation = $this->form_data_validation();
            if (!$validation->status){
                $debugger_instance->merge_issues_from_other($validation);
                return $debugger_instance;
            }
            $this->form_data_collection();


            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->branch_id,$this->sale_document_info->receiver_id);
                $this->document_id = $document_info->document_id;

                /// save challan information
                $this->create();

                //save challan items information
                $this->save_challan_items();

                /// save accounts entries
                $generate_accounts = $this->generate_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }
                $this->save_activity($this->document_id,"add");

                $sale_instance = new Sale($this->assistant->crud->connection);
                $debugger_instance->add_property('delivery_status',$sale_instance->assign_delivered_status($this->sale_document_id));

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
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

    public function get_challan_basic_records($sale_document_id,$without_delete=true){
        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallan\Model\DeliveryChallanView());
        $sql = " left join documents on documents.document_id = invoice_delivery_challans.document_id 
        where invoice_delivery_challans.document_id_of = :sale_document_id";
        $data = array(
            ":sale_document_id" => $sale_document_id,
        );

        if ($without_delete){
            $sql .= " and documents.active != :delete ";
            $data[':delete'] = 2;
        }
        return $this->assistant->crud->retriever("invoice_delivery_challans",$columns,$sql,$data,true);
    }

    public function delete($document_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($document_id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;
                $this->update_properties($document_id);
                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->update_properties($document_id);
                $delete_accounts_adjustment = (new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$document_instance->branch_id,$document_instance->type_option))->execute();

                if (!$delete_accounts_adjustment->status){
                    $debugger->merge_issues_from_other($delete_accounts_adjustment);
                }
                else{
                    $this->decrement_delivered_items($document_id);

                    $document_instance->delete($document_id);
                    $this->save_activity($document_id,"delete");
                }
                $debugger->add_property('document_id',$document_id);
                $debugger->add_property('description',$document_instance->member_id);


                if (!$debugger->issue_found()){
                    $debugger->add_property('stock_updates',(new BranchItem($this->assistant->crud->connection))->get_stocks($this->branch_item_ids));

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

    public function is_delete_possible($challan_items){
        $return_available = 0;
        $change_available = 0;
        foreach ($challan_items as $item){
            if ($this->assistant->number->amount($item['return_quantity'])){
                $return_available = 1;
                break;
            }
            if ($this->assistant->number->amount($item['change_in_quantity'])){
                $change_available = 1;
                break;
            }

        }
        if ($return_available){
            throw new Exception("Not allow for return available");
        }
        if ($change_available){
            throw new Exception("Not allow for change available");
        }


    }
    public function decrement_delivered_items($document_id){
        $challan_item_instance = new DeliveryChallanItem($this->assistant->crud->connection);
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);

        $challan_items = $challan_item_instance->get_delivery_challan_items($document_id);
        $this->is_delete_possible($challan_items);
        $sale_document_ids = array();
        foreach ($challan_items as $item){
            $item['flat_quantity'] = $this->assistant->number->negative_number($item['flat_quantity']);
            $item['bonus_quantity'] = $this->assistant->number->negative_number($item['bonus_quantity']);
            $sale_item_instance->item_delivered_increment($this->assistant->number->amount($item['flat_quantity']),$item['branch_item_id'],$item['sale_document_id']);
            $sale_item_instance->item_bonus_delivered_increment($this->assistant->number->amount($item['bonus_quantity']),$item['branch_item_id'],$item['sale_document_id']);
            $sale_document_ids[] = $item['sale_document_id'];
            $this->branch_item_ids[] = $item['branch_item_id'];
        }

        $sale_document_ids = array_unique($sale_document_ids);
        if ($sale_document_ids){
            $sale_instance = new Sale($this->assistant->crud->connection);
            foreach ($sale_document_ids as $sale_document_id){
                $sale_instance->assign_delivered_status($sale_document_id);
            }
        }

    }
}
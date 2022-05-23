<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/13/2021
 * Time: 11:06 AM
 */

class SaleUndelivered
{

    public $assistant;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    public function get_list($requirement=array(),$limit=0,$skip=0){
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
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
        where documents.active != :delete  and invoice_sales.deliverable = :deliverable_status and documents.branch_id = :branch_id ";
        $data = array(
            ":delete" => 2,
            ":branch_id" => $this->assistant->client->logged_branch_id(),
            ":deliverable_status" => 1,
        );
        if ($document_id){
            $sql .= ' and invoice_sales.document_id = :document_id ';
            $data[':document_id'] = $document_id;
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
                $debugger->data[$index]['delivery_status_switch'] = 0;
                $debugger->data[$index]['document_check_switch'] = 0;
                $debugger->data[$index]['member_id'] = "U".$item['member_id'];
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['delivery_status_switch'] = 0;
            $debugger->data['document_check_switch'] = 0;
            $debugger->data['member_id'] = "U".$debugger->data['member_id'];
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function get_undelivered_sale_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Sale\Model\UndeliveredSaleDocumentView());
        $sql = " left join documents on documents.document_id = invoice_sales.document_id 
      
        left join user_sales_records on user_sales_records.document_id = invoice_sales.document_id 

        where invoice_sales.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );


        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $sale_document = new \App\Sale\Model\UndeliveredSaleDocumentView();

        foreach ($this->assistant->crud->retriever("invoice_sales",$columns,$sql,$data) as $key => $value){
            $sale_document->$key = $value;
        }

        $sale_document_custom_property_view = new \App\Sale\Model\UndeliveredSaleDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $invoice_instance = new InvoiceType();
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($invoice_instance->options,array(
            "id" => 20 /// 1 = sale
        ));

        if ($filter){
            $sale_document_custom_property_view->document_type_option_name = $filter['name'];
        }

        if ($sale_document->document_id){
            $sale_document_custom_property_view->different_date = 0;
            $sale_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$sale_document->time);
            $sale_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$sale_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$sale_document->time) != $this->assistant->time->text_date_time("Y-m-d",$sale_document->issue_date)){
                $sale_document_custom_property_view->different_date = 1;
                $sale_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$sale_document->time);

            }
            $sale_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $sale_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$sale_document->issue_date);

            $coordinators = $coordinator_instance->get_coordinators($document_id);
            $sale_document_custom_property_view->coordinator_names = $coordinator_instance->get_coordinator_names($document_id,$coordinators);
            $sale_document_custom_property_view->coordinator_ids = $coordinator_instance->get_coordinator_ids($document_id,$coordinators);
            $sale_document_custom_property_view->items = $this->get_undelivered_sale_items($document_id);
            $sale_document_custom_property_view->sale_member_id = $sale_document->member_id;
            $sale_document->member_id = "U".$sale_document->member_id;

        }
        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($sale_document->receiver_id,$sale_document->creator_id,$sale_document->check_user_id,$sale_document->sale_person_id,$sale_document->branch_id);

        return array_merge($this->assistant->crud->object_vars_by_model(new \App\Sale\Model\UndeliveredSaleDocumentView(),$sale_document),get_object_vars($sale_document_custom_property_view),$maintainer_info);
    }

    public function get_undelivered_sale_items($document_id){
        $items = array();
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $sale_items = $sale_item_instance->get_sale_items($document_id);
        $item_ids = array();
        foreach ($sale_items as $item){
            $item_ids[] = $item['item_id'];
        }
        $array_instance = new ArrayAction();
        $unit_instance = new Unit($this->assistant->crud->connection);
        $items_units = $unit_instance->get_multiple_item_units($item_ids);
        $number_instance = new NumberAction();
        foreach ($sale_items as $item){
            if ($item['adjustable_quantity']){
                $new_item = array(
                    "undelivered_quantity" => $number_instance->amount($item['adjustable_quantity'] - ($item['bonus_quantity'] - $item['delivered_bonus_quantity'])),
                    "name" => $item['name'],
                    "bangla_item_name" => $item['bangla_item_name'],
                    "size" => $item['size'],
                    "inventory_type" => $item['inventory_type'],
                    "unit_id" => $item['unit_id'],
                    "default_unit_id" => $item['default_unit_id'],
                    "rate" => $item['rate'],
                    "branch_item_id" => $item['branch_item_id'],
                    "branch_item_size_id" => $item['branch_item_size_id'],
                    "branch_item_inventory_type_id" => $item['branch_item_inventory_type_id'],
                    "item_id" => $item['item_id'],
                    "brand" => $item['brand'],
                    "default_unit_name" => $item['default_unit_name'],
                    "unit_name" => $item['unit_name'],
                    "document_member_id" => $item['document_member_id'],
                    "document_id" => $item['document_id'],
                    "undelivered_bonus_quantity" => $item['undelivered_bonus_quantity'],
                    "line_action" => $number_instance->amount($item['adjustable_quantity'] - ($item['bonus_quantity'] - $item['delivered_bonus_quantity'])) ? 1 : 0
                );
                $new_item['line_action'] = $new_item['undelivered_quantity'] ? 1 : 0;

                //// flat quantities value will be an copy by selected unit
                $new_item['selected_unit_undelivered_quantity'] = $unit_instance->item_unit_quantity($new_item['undelivered_quantity'],$item['default_unit_id'],$item['unit_id'],$array_instance->query_in_array(
                    $items_units,array(
                    "item_id" => $item['item_id']
                ),true
                ),$item['default_unit_id']);

                $new_item['selected_unit_undelivered_bonus_quantity'] = $unit_instance->item_unit_quantity($new_item['undelivered_bonus_quantity'],$item['default_unit_id'],$item['unit_id'],$array_instance->query_in_array(
                    $items_units,array(
                    "item_id" => $item['item_id']
                ),true
                ),$item['default_unit_id']);


                $items[] = $new_item;
            }
        }
        return $items;
    }

}
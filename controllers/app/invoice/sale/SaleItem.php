<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/2/2021
 * Time: 1:23 PM
 */

class SaleItem
{
    public $model;
    public $assistant;

    use \App\SaleItem\Model\SaleItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\SaleItem\Model\SaleItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("invoice_sale_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_copy_sale_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SaleItem\Model\SaleItemCopyView());
        $sql = " 
        where invoice_sale_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        return $result = $this->assistant->crud->retriever("invoice_sale_items",$columns,$sql,$data,true);
    }

    public function get_sale_items($document_id){
        $unit_instance = new Unit($this->assistant->crud->connection);
        $array_instance = new ArrayAction();
        $columns = $this->assistant->crud->columns_by_model(new App\SaleItem\Model\SaleItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = invoice_sale_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = invoice_sale_items.unit_id  
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join documents on documents.document_id = invoice_sale_items.document_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_sale_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_sale_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        where invoice_sale_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("invoice_sale_items",$columns,$sql,$data,true);

        $item_ids = array();

        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }
        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        $racks = (new Rack($this->assistant->crud->connection))->get_multiple_item_racks($item_ids);
        foreach ($result as $index => $item){
            $sale_document_item = new \App\SaleItem\Model\SaleItemDocumentView();
            foreach ($item as $key => $value){
                $sale_document_item->$key = $value;
            }
            $sale_document_item->delivered_quantity = $this->assistant->number->amount($sale_document_item->delivered_quantity);
            $sale_document_item->bonus_quantity = $this->assistant->number->amount($sale_document_item->bonus_quantity);
            $sale_document_item->return_quantity = $this->assistant->number->amount($sale_document_item->return_quantity);
            $sale_document_item->canceled_quantity = $this->assistant->number->amount($sale_document_item->canceled_quantity);
            $sale_document_item->flat_quantity = $this->assistant->number->amount($sale_document_item->flat_quantity);
            $sale_document_item->quantity = $this->assistant->number->amount($sale_document_item->quantity);
            $sale_document_item->delivered_bonus_quantity = $this->assistant->number->amount($sale_document_item->delivered_bonus_quantity);

            $sale_document_item->rate = $this->assistant->number->amount($sale_document_item->rate,2);
            $sale_document_item->line_total = $this->assistant->number->amount($sale_document_item->line_total,2);
            $sale_document_item->flat_vat = $this->assistant->number->amount($sale_document_item->flat_vat,2);
            $sale_document_item->grand_line_total = $this->assistant->number->amount($sale_document_item->grand_line_total,2);


            $sale_document_item_custom_view = new \App\SaleItem\Model\SaleItemDocumentCustomPropertyView();

            $sale_document_item_custom_view->adjustable_quantity = $this->assistant->number->amount($sale_document_item->flat_quantity + $sale_document_item->bonus_quantity - ( $sale_document_item->delivered_quantity + $sale_document_item->canceled_quantity + $sale_document_item->delivered_bonus_quantity ));
            if ($sale_document_item->delivered_quantity and $sale_document_item->return_quantity < $sale_document_item->delivered_quantity  + $sale_document_item->delivered_bonus_quantity){
                $sale_document_item_custom_view->return_possibility = 1;
            }

            if ($sale_document_item_custom_view->adjustable_quantity <= 0 ){
                $sale_document_item_custom_view->adjustable_quantity = 0;
            }

            if ($sale_document_item_custom_view->adjustable_quantity or $sale_document_item_custom_view->return_possibility){
                $sale_document_item_custom_view->line_action = 1;
            }
            $sale_document_item_custom_view->undelivered_bonus_quantity = $this->assistant->number->amount($sale_document_item->bonus_quantity - $sale_document_item->delivered_bonus_quantity);


            //// flat quantities value will be an copy by selected unit
            $sale_document_item_custom_view->selected_unit_adjustable_quantity = $unit_instance->item_unit_quantity($sale_document_item_custom_view->adjustable_quantity,$sale_document_item->default_unit_id,$sale_document_item->unit_id,$array_instance->query_in_array(
                $items_units,array(
                    "item_id" => $sale_document_item->item_id
            ),true
            ),$sale_document_item->default_unit_id);

            $sale_document_item_custom_view->selected_unit_bonus_quantity = $unit_instance->item_unit_quantity($sale_document_item->bonus_quantity,$sale_document_item->default_unit_id,"default",$array_instance->query_in_array($items_units,array(
                "item_id" => $sale_document_item->item_id
            ),true),$sale_document_item->default_unit_id);

            $rack_names = array();
            foreach ($racks as $rack){
                $rack_names[] = $rack['rack_name'];
            }
            if (!$rack_names){
                $rack_names[] = "Uncategorized";

            }
            $sale_document_item_custom_view->rack = join(",",$rack_names);



            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\SaleItem\Model\SaleItemDocumentView(),$sale_document_item),get_object_vars($sale_document_item_custom_view));

        }
        return $result;

    }
    public function get_sale_report_data($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $start_date = $requirement['start_date'] ?? '';
        $end_date = $requirement['end_date'] ?? '';
        $receiver_id = $requirement['receiver_id'] ?? '';
        $sale_person_id = $requirement['sale_person_id'] ?? '';
        $branch_id = $requirement['branch_id'] ?? '';
        $item_id = $requirement['item_id'] ?? '';
        $date_type = $requirement['date_type'] ?? '';
        $group_id = $requirement['group_id'] ?? '';
        $category_id = $requirement['category_id'] ?? '';
        $size_id = $requirement['size_id'] ?? '';
        $inventory_type_id = $requirement['inventory_type_id'] ?? '';
        $brand_id = $requirement['brand_id'] ?? '';


        $columns = $this->assistant->crud->columns_by_model(new App\SaleItem\Model\SaleActualReportView());
        $sql = " left join documents on documents.document_id = invoice_sale_items.document_id 
        left join invoice_sales on invoice_sales.document_id = invoice_sale_items.document_id 
        left join user_sales_records on user_sales_records.document_id = invoice_sale_items.document_id 
        left join profiles as sale_person_profile on sale_person_profile.user_id = user_sales_records.user_id 
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        left join customers on customers.user_id = documents.receiver_id 
        left join branch_items on branch_items.branch_item_id = invoice_sale_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = items.default_unit_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_sale_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_sale_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        
        where  documents.active != :delete ";
        $data = array(
            ":delete" => 2,
        );

        if ($date_type == 'issue_date'){
            if ($start_date){
                $sql .= " and DATE(invoice_sales.issue_date)>=:start_date ";
                $data[':start_date'] = $start_date;

            }

            if ($end_date){
                $sql .= " and DATE(invoice_sales.issue_date)<=:end_date ";
                $data[':end_date'] = $end_date;

            }
        }
        else{
            if ($start_date){
                $sql .= " and DATE(documents.time)>=:start_date ";
                $data[':start_date'] = $start_date;

            }

            if ($end_date){
                $sql .= " and DATE(documents.time)<=:end_date ";
                $data[':end_date'] = $end_date;

            }
        }




        if ($receiver_id){
            $sql .= " and documents.receiver_id = :user_id ";
            $data[':user_id'] = $receiver_id;

        }
        if ($item_id){
            $sql .= " and items.item_id = :item_id ";
            $data[':item_id'] = $item_id;

        }

        if ($sale_person_id){
            $sql .= " and user_sales_records.user_id = :sale_person_id ";
            $data[':sale_person_id'] = $sale_person_id;

        }

        if ($branch_id){
            $sql .= " and documents.branch_id = :branch_id ";
            $data[':branch_id'] = $branch_id;

        }
        
        if ($group_id){
            $sql .= " and items.group_id = :group_id ";
            $data[':group_id'] = $group_id;

        }

        if ($brand_id){
            $sql .= " and items.brand_id = :brand_id ";
            $data[':brand_id'] = $brand_id;

        }

        if ($category_id){
            $sql .= " and items.category_id = :category_id ";
            $data[':category_id'] = $category_id;

        }
        
        if ($size_id){
            $sql .= " and item_sizes.size_id = :size_id ";
            $data[':size_id'] = $size_id;

        }

        if ($inventory_type_id){
            $sql .= " and item_inventory_types.inventory_type_id = :inventory_type_id ";
            $data[':inventory_type_id'] = $inventory_type_id;

        }


        


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("invoice_sale_items",$columns,$sql,$data,true);
        $document_type_option = (new Document($this->assistant->crud->connection))->document_type_option_info(1,1);

        $invoice_total = 0;
        $return_total = 0;
        $bonus_total = 0;
        $change_total = 0;
        $cancel_total = 0;

        foreach ($debugger->data as $index => $item){
            if ($date_type == 'issue_date'){
                $debugger->data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['issue_date']);
            }
            else{
                $debugger->data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);
            }
            $debugger->data[$index]['flat_rate'] = $this->assistant->number->amount($item['flat_rate'],2);
            $debugger->data[$index]['cancel_amount'] = $this->assistant->number->amount($item['cancel_amount'],2);
            $debugger->data[$index]['return_amount'] = $this->assistant->number->amount($item['return_amount'],2);
            $debugger->data[$index]['change_amount'] = $this->assistant->number->amount($item['change_amount'],2);
            $debugger->data[$index]['flat_quantity'] = $this->assistant->number->amount($item['flat_quantity'],2);
            $debugger->data[$index]['line_total'] = $this->assistant->number->amount($item['line_total'],2);
            $debugger->data[$index]['bonus_amount'] = $this->assistant->number->amount($item['bonus_amount'],2);
            $debugger->data[$index]['document_type'] = $document_type_option->type_label;
            $debugger->data[$index]['document_type_option'] = $document_type_option->type_option_label;

            $invoice_total += $item['line_total'];
            $return_total += $item['return_amount'];
            $change_total += $item['change_amount'];
            $cancel_total += $item['cancel_amount'];
            $bonus_total += $item['bonus_amount'];
        }

        $debugger->add_property('invoice_total',$invoice_total);
        $debugger->add_property('return_total',$return_total);
        $debugger->add_property('bonus_total',$bonus_total);
        $debugger->add_property('change_total',$change_total);
        $debugger->add_property('cancel_total',$cancel_total);


        $debugger->status = 1;

        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", 0 ? 0 : 1);
        return $debugger;

    }



    public function item_delivered_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_sale_items","delivered_quantity = delivered_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }

    public function item_bonus_delivered_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_sale_items","delivered_bonus_quantity = delivered_bonus_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }

    public function item_canceled_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_sale_items","canceled_quantity = canceled_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }

    public function item_return_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_sale_items","return_quantity = return_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }
    public function item_change_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_sale_items","changed_quantity = changed_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }



}
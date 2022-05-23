<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/8/2021
 * Time: 1:43 PM
 */

class DeliveryChallanItem
{
    public $model;
    public $assistant;

    use \App\DeliveryChallanItem\Model\DeliveryChallanItemTrait;


    public function __construct($connection = null)
    {
        $this->model = new App\DeliveryChallanItem\Model\DeliveryChallanItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        $this->assistant->crud->creator("invoice_delivery_challan_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }

    public function get_delivery_challan_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallanItem\Model\DeliveryChallanItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = invoice_delivery_challan_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = invoice_delivery_challan_items.unit_id  
        left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_challan_items.document_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_challan_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_challan_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        where invoice_delivery_challan_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("invoice_delivery_challan_items",$columns,$sql,$data,true);
        $item_ids = array();


        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }
        $unit_instance = new Unit($this->assistant->crud->connection);
        $array_instance = new ArrayAction();

        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        foreach ($result as $index => $item){
            $delivery_challan_document_item = new \App\DeliveryChallanItem\Model\DeliveryChallanItemDocumentView();
            foreach ($item as $key => $value){
                $delivery_challan_document_item->$key = $value;
            }
            $delivery_challan_document_item->flat_quantity = $this->assistant->number->amount($delivery_challan_document_item->flat_quantity);
            $delivery_challan_document_item->quantity = $this->assistant->number->amount($delivery_challan_document_item->quantity);
            $delivery_challan_document_item->bonus_quantity = $this->assistant->number->amount($delivery_challan_document_item->bonus_quantity);
            $delivery_challan_document_item->change_in_quantity = $this->assistant->number->amount($delivery_challan_document_item->change_in_quantity);
            $delivery_challan_document_item->return_quantity = $this->assistant->number->amount($delivery_challan_document_item->return_quantity);

            $delivery_challan_document_item_custom_property_view = new \App\DeliveryChallanItem\Model\DeliveryChallanDocumentItemCustomPropertyView();

            $delivery_challan_document_item_custom_property_view->selected_unit_bonus_quantity = $unit_instance->item_unit_quantity($delivery_challan_document_item->bonus_quantity,$delivery_challan_document_item->default_unit_id,"default",$array_instance->query_in_array($items_units,array(
                "item_id" => $delivery_challan_document_item->item_id
            ),true),$delivery_challan_document_item->default_unit_id);

            $delivery_challan_document_item_custom_property_view->adjustable_quantity = $delivery_challan_document_item->flat_quantity - ($delivery_challan_document_item->change_in_quantity + $delivery_challan_document_item->return_quantity);

            if ($delivery_challan_document_item->invoice_bonus_quantity_available){
                $delivery_challan_document_item_custom_property_view->adjustable_quantity = 0;
            }

            if ($delivery_challan_document_item_custom_property_view->adjustable_quantity){
                $delivery_challan_document_item_custom_property_view->line_action = 1;
            }

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\DeliveryChallanItem\Model\DeliveryChallanItemDocumentView(),$delivery_challan_document_item),get_object_vars($delivery_challan_document_item_custom_property_view));


        }
        return $result;

    }

    public function get_sale_delivery_challan_items($sale_document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallanItem\Model\DeliveryChallanItemDocumentChangeView());
        $sql = " left join branch_items on branch_items.branch_item_id = invoice_delivery_challan_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = invoice_delivery_challan_items.unit_id  
        left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_challan_items.document_id 
        left join documents on documents.document_id = invoice_delivery_challan_items.document_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_challan_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_challan_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        where invoice_delivery_challans.document_id_of = :document_id and documents.active != :delete";
        $data = array(
            ":document_id" => $sale_document_id,
            ":delete" => 2,
        );
        $result = $this->assistant->crud->retriever("invoice_delivery_challan_items",$columns,$sql,$data,true);

        $item_ids = array();

        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }

        $array_instance = new ArrayAction();
        $unit_instance = new Unit($this->assistant->crud->connection);
        $items_units = $unit_instance->get_multiple_item_units($item_ids);
        foreach ($result as $index => $item){
            $result[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);
            $result[$index]['quantity'] = $this->assistant->number->amount($item['quantity']);
            //// flat quantities value will be an copy by selected unit

            $result[$index]['selected_unit_bonus_quantity'] = $unit_instance->item_unit_quantity($result[$index]['bonus_quantity'],$item['default_unit_id'],$item['unit_id'],$array_instance->query_in_array(
                $items_units,array(
                "item_id" => $item['item_id']
            ),true
            ),$item['default_unit_id']);


        }
        return $result;

    }

    public function get_returnable_items($receiver_id,$branch_item_ids,$document_ids=array()){

        $exclude_document_ids = $_REQUEST['exclude_document_ids'] ?? '';
        if (gettype($exclude_document_ids) != 'array'){
            $exclude_document_ids = explode(",",$exclude_document_ids);
        }

        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $join_branch_item_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);
        
        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallanItem\Model\DeliveryChallanItemReturnableView());
        $sql = " left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_challan_items.document_id 
        left join documents as sale_document on sale_document.document_id = invoice_delivery_challans.document_id_of 
        left join documents on documents.document_id = invoice_delivery_challan_items.document_id 
        left join branch_items on branch_items.branch_item_id = invoice_delivery_challan_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join item_units on item_units.id = invoice_delivery_challan_items.unit_id  
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_challan_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_challan_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        
        where documents.receiver_id = :receiver_id and invoice_delivery_challan_items.branch_item_id in($join_branch_item_ids) and 
        documents.branch_id = :branch_id and documents.active != :delete 
        
        ";
        $data = array(
            ":receiver_id" => $receiver_id,
            ":delete" => 2,
            ":branch_id" => $this->assistant->client->logged_branch_id(),
        );
        if ($exclude_document_ids){
            $join_document_ids = $this->assistant->crud->sql_in_maker($exclude_document_ids);
            $sql .= " and invoice_delivery_challan_items.document_id not in($join_document_ids) ";
        }

        if ($document_ids){
            $join_document_ids = $this->assistant->crud->sql_in_maker($document_ids);
            $sql .= " and invoice_delivery_challan_items.document_id in($join_document_ids) ";
        }

        
        $sql .= ' having adjustable_quantity > 0 order by documents.time desc ';
        $result = $this->assistant->crud->retriever("invoice_delivery_challan_items",$columns,$sql,$data,true);
        $item_ids = array();
        $array_instance = new ArrayAction();
        $unit_instance = new Unit($this->assistant->crud->connection);

        foreach ($result as $index => $item){
            $item_ids[] = $item['item_id'];
        }

        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        foreach ($result as $index => $item){
            $delivery_challan_returnable_item = new \App\DeliveryChallanItem\Model\DeliveryChallanItemReturnableView();
            foreach ($item as $key => $value){
                $delivery_challan_returnable_item->$key = $value;
            }
            $delivery_challan_returnable_item->adjustable_quantity = $this->assistant->number->amount($delivery_challan_returnable_item->adjustable_quantity);
            $delivery_challan_returnable_item->rate = $this->assistant->number->amount($delivery_challan_returnable_item->rate);
            $delivery_challan_returnable_item->time = $this->assistant->time->text_date_time(TIME_FORMAT,$delivery_challan_returnable_item->time);

            $delivery_challan_returnable_item_custom_property_view = new \App\DeliveryChallanItem\Model\DeliveryChallanItemReturnableCustomPropertyView();

            $delivery_challan_returnable_item_custom_property_view->selected_unit_adjustable_quantity = $unit_instance->item_unit_quantity($delivery_challan_returnable_item->adjustable_quantity,$delivery_challan_returnable_item->default_unit_id,$delivery_challan_returnable_item->unit_id,$array_instance->query_in_array($items_units,array(
                "item_id" => $delivery_challan_returnable_item->item_id
            ),true),$delivery_challan_returnable_item->default_unit_id);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\DeliveryChallanItem\Model\DeliveryChallanItemReturnableView(),$delivery_challan_returnable_item),get_object_vars($delivery_challan_returnable_item_custom_property_view));


        }
        return $result;
    }
    public function get_changeable_items($receiver_id,$branch_item_ids,$document_ids=array()){

        $exclude_document_ids = $_REQUEST['exclude_document_ids'] ?? '';
        if (gettype($exclude_document_ids) != 'array'){
            $exclude_document_ids = explode(",",$exclude_document_ids);
        }

        if (gettype($branch_item_ids) != 'array'){
            $branch_item_ids = explode(",",$branch_item_ids);
        }
        $join_branch_item_ids = $this->assistant->crud->sql_in_maker($branch_item_ids);

        $columns = $this->assistant->crud->columns_by_model(new App\DeliveryChallanItem\Model\DeliveryChallanItemChangeableView());
        $sql = " left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_challan_items.document_id 
        left join documents as sale_document on sale_document.document_id = invoice_delivery_challans.document_id_of 
        left join documents on documents.document_id = invoice_delivery_challan_items.document_id 
        left join branch_items on branch_items.branch_item_id = invoice_delivery_challan_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join item_units on item_units.id = invoice_delivery_challan_items.unit_id  
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_challan_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_challan_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        where documents.receiver_id = :receiver_id and invoice_delivery_challan_items.branch_item_id in($join_branch_item_ids) and documents.branch_id = :branch_id 
        
        ";
        $data = array(
            ":receiver_id" => $receiver_id,
            ":branch_id" => $this->assistant->client->logged_branch_id(),
        );
        if ($exclude_document_ids){
            $join_document_ids = $this->assistant->crud->sql_in_maker($exclude_document_ids);
            $sql .= " and invoice_delivery_challan_items.document_id not in($join_document_ids) ";
        }

        if ($document_ids){
            $join_document_ids = $this->assistant->crud->sql_in_maker($document_ids);
            $sql .= " and invoice_delivery_challan_items.document_id in($join_document_ids) ";
        }


        $sql .= ' having adjustable_quantity > 0 order by documents.time desc ';
        $result = $this->assistant->crud->retriever("invoice_delivery_challan_items",$columns,$sql,$data,true);
        $item_ids = array();
        $array_instance = new ArrayAction();
        $unit_instance = new Unit($this->assistant->crud->connection);

        foreach ($result as $index => $item){
            $item_ids[] = $item['item_id'];
        }

        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        foreach ($result as $index => $item){
            $delivery_challan_changeable_item = new \App\DeliveryChallanItem\Model\DeliveryChallanItemChangeableView();
            foreach ($item as $key => $value){
                $delivery_challan_changeable_item->$key = $value;
            }
            $delivery_challan_changeable_item->adjustable_quantity = $this->assistant->number->amount($delivery_challan_changeable_item->adjustable_quantity);
            $delivery_challan_changeable_item->rate = $this->assistant->number->amount($delivery_challan_changeable_item->rate);
            $delivery_challan_changeable_item->time = $this->assistant->time->text_date_time(TIME_FORMAT,$delivery_challan_changeable_item->time);

            $delivery_challan_changeable_item_custom_property_view = new \App\DeliveryChallanItem\Model\DeliveryChallanItemChangeableCustomPropertyView();

            $delivery_challan_changeable_item_custom_property_view->selected_unit_adjustable_quantity = $unit_instance->item_unit_quantity($delivery_challan_changeable_item->adjustable_quantity,$delivery_challan_changeable_item->default_unit_id,$delivery_challan_changeable_item->unit_id,$array_instance->query_in_array($items_units,array(
                "item_id" => $delivery_challan_changeable_item->item_id
            ),true),$delivery_challan_changeable_item->default_unit_id);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\DeliveryChallanItem\Model\DeliveryChallanItemChangeableView(),$delivery_challan_changeable_item),get_object_vars($delivery_challan_changeable_item_custom_property_view));


        }
        return $result;
    }


    public function item_return_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_delivery_challan_items","return_quantity = return_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }

    public function item_change_in_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_delivery_challan_items","change_in_quantity = change_in_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }
    public function item_change_out_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("invoice_delivery_challan_items","change_out_quantity = change_out_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }



}
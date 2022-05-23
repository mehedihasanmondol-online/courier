<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/19/2021
 * Time: 11:59 AM
 */

class SaleChangeInItem
{
    public $model;
    public $assistant;

    use \App\SaleChangeInItem\Model\SaleChangeInItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\SaleChangeInItem\Model\SaleChangeInItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        $this->assistant->crud->creator("invoice_delivery_change_in_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }

    public function get_change_in_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\SaleChangeInItem\Model\SaleChangeInItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = invoice_delivery_change_in_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = invoice_delivery_change_in_items.unit_id  
        left join documents as challan_document on challan_document.document_id = invoice_delivery_change_in_items.challan_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_change_in_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_change_in_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_change_in_items.challan_id 
        where invoice_delivery_change_in_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("invoice_delivery_change_in_items",$columns,$sql,$data,true);

        foreach ($result as $index => $item){
            $change_in_document_item = new \App\SaleChangeInItem\Model\SaleChangeInItemDocumentView();
            foreach ($item as $key => $value){
                $change_in_document_item->$key = $value;
            }
            $change_in_document_item->line_total = $this->assistant->number->amount($change_in_document_item->line_total,2);
            $change_in_document_item->rate = $this->assistant->number->amount($change_in_document_item->rate,2);
            $change_in_document_item->quantity = $this->assistant->number->amount($change_in_document_item->quantity);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\SaleChangeInItem\Model\SaleChangeInItemDocumentView(),$change_in_document_item));

        }

        return $result;

    }

    public function get_sale_change_in_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\SaleChangeInItem\Model\SaleChangeInItemSaleDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = invoice_delivery_change_in_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = invoice_delivery_change_in_items.unit_id  
        left join documents as challan_document on challan_document.document_id = invoice_delivery_change_in_items.challan_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = invoice_delivery_change_in_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = invoice_delivery_change_in_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_change_in_items.challan_id 
        left join invoice_sales on invoice_delivery_challans.document_id_of = invoice_sales.document_id  
        
        left join documents on documents.document_id = invoice_delivery_change_in_items.document_id 
        where invoice_sales.document_id = :document_id and documents.active != :delete";
        $data = array(
            ":document_id" => $document_id,
            ":delete" => 2,
        );
        $result = $this->assistant->crud->retriever("invoice_delivery_change_in_items",$columns,$sql,$data,true);

        foreach ($result as $index => $item){
            $change_in_document_item = new \App\SaleChangeInItem\Model\SaleChangeInItemSaleDocumentView();
            foreach ($item as $key => $value){
                $change_in_document_item->$key = $value;
            }
            $change_in_document_item->time = $this->assistant->time->text_date_time(TIME_FORMAT,$change_in_document_item->time);
            $change_in_document_item->line_total = $this->assistant->number->amount($change_in_document_item->line_total,2);
            $change_in_document_item->rate = $this->assistant->number->amount($change_in_document_item->rate,2);
            $change_in_document_item->quantity = $this->assistant->number->amount($change_in_document_item->quantity);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\SaleChangeInItem\Model\SaleChangeInItemSaleDocumentView(),$change_in_document_item));

        }

        return $result;

    }
    public function get_sale_change_in_items_basic($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\SaleChangeInItem\Model\SaleChangeInItemBasicView());
        $sql = " 
        left join invoice_delivery_challans on invoice_delivery_challans.document_id = invoice_delivery_change_in_items.challan_id 
       
        where invoice_delivery_challans.document_id_of = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        return $this->assistant->crud->retriever("invoice_delivery_change_in_items",$columns,$sql,$data,true);

    }


}
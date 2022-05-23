<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/12/2021
 * Time: 1:06 AM
 */

class PurchaseReturnItem
{
    public $model;
    public $assistant;

    use \App\PurchaseReturnItem\Model\PurchaseReturnItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\PurchaseReturnItem\Model\PurchaseReturnItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        $this->assistant->crud->creator("bill_purchase_return_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }

    public function get_return_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\PurchaseReturnItem\Model\PurchaseReturnItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = bill_purchase_return_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = bill_purchase_return_items.unit_id  
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = bill_purchase_return_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = bill_purchase_return_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        where bill_purchase_return_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("bill_purchase_return_items",$columns,$sql,$data,true);

        foreach ($result as $index => $item){
            $return_document_item = new \App\PurchaseReturnItem\Model\PurchaseReturnItemDocumentView();
            foreach ($item as $key => $value){
                $return_document_item->$key = $value;
            }
            $return_document_item->flat_quantity = $this->assistant->number->amount($return_document_item->flat_quantity);
            $return_document_item->quantity = $this->assistant->number->amount($return_document_item->quantity);
            $return_document_item->rate = $this->assistant->number->amount($return_document_item->rate,2);
            $return_document_item->line_total = $this->assistant->number->amount($return_document_item->line_total,2);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\PurchaseReturnItem\Model\PurchaseReturnItemDocumentView(),$return_document_item));

        }
        return $result;

    }



}
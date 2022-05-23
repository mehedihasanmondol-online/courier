<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/11/2021
 * Time: 4:18 PM
 */

class PurchaseItem
{
    public $model;
    public $assistant;

    use \App\PurchaseItem\Model\PurchaseItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\PurchaseItem\Model\PurchaseItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("bill_purchase_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_purchase_items($document_id){
        $unit_instance = new Unit($this->assistant->crud->connection);
        $array_instance = new ArrayAction();
        $columns = $this->assistant->crud->columns_by_model(new App\PurchaseItem\Model\PurchaseItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = bill_purchase_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = bill_purchase_items.unit_id  
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join documents on documents.document_id = bill_purchase_items.document_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = bill_purchase_items.branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        left join branch_item_inventory_types on branch_item_inventory_types.branch_item_inventory_type_id = bill_purchase_items.branch_item_inventory_type_id 
        left join item_inventory_types on item_inventory_types.id = branch_item_inventory_types.item_inventory_type_id 
        left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        
        
        
        where bill_purchase_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("bill_purchase_items",$columns,$sql,$data,true);

        $item_ids = array();

        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }
        $items_units = $unit_instance->get_multiple_item_units($item_ids);

        foreach ($result as $index => $item){
            $purchase_document_item = new \App\PurchaseItem\Model\PurchaseItemDocumentView();
            foreach ($item as $key => $value){
                $purchase_document_item->$key = $value;
            }
            $purchase_document_item->return_quantity = $this->assistant->number->amount($purchase_document_item->return_quantity);
            $purchase_document_item->flat_quantity = $this->assistant->number->amount($purchase_document_item->flat_quantity);
            $purchase_document_item->quantity = $this->assistant->number->amount($purchase_document_item->quantity);

            $purchase_document_item->rate = $this->assistant->number->amount($purchase_document_item->rate,2);
            $purchase_document_item->line_total = $this->assistant->number->amount($purchase_document_item->line_total,2);
            $purchase_document_item->vat = $this->assistant->number->amount($purchase_document_item->vat,2);
            $purchase_document_item->grand_line_total = $this->assistant->number->amount($purchase_document_item->grand_line_total,2);


            $purchase_document_item_custom_view = new \App\PurchaseItem\Model\PurchaseItemDocumentCustomPropertyView();

            $purchase_document_item_custom_view->returnable_quantity = $this->assistant->number->amount($purchase_document_item->flat_quantity - $purchase_document_item->return_quantity);

            if ($purchase_document_item_custom_view->returnable_quantity){
                $purchase_document_item_custom_view->line_action = 1;
            }

            //// flat quantities value will be an copy by selected unit
            $purchase_document_item_custom_view->selected_unit_returnable_quantity = $unit_instance->item_unit_quantity($purchase_document_item_custom_view->returnable_quantity,$purchase_document_item->default_unit_id,$purchase_document_item->unit_id,$array_instance->query_in_array(
                $items_units,array(
                "item_id" => $purchase_document_item->item_id
            ),true
            ),$purchase_document_item->default_unit_id);


            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\purchaseItem\Model\purchaseItemDocumentView(),$purchase_document_item),get_object_vars($purchase_document_item_custom_view));

        }
        return $result;

    }
    public function item_return_increment($flat_quantity,$branch_item_id,$document_id){
        return $this->assistant->crud->modifier("bill_purchase_items","return_quantity = return_quantity + :flat_quantity where document_id = :document_id and branch_item_id = :branch_item_id",array(
            ":flat_quantity" => $flat_quantity,
            ":branch_item_id" => $branch_item_id,
            ":document_id" => $document_id
        ));

    }

}
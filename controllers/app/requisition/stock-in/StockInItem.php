<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/15/2021
 * Time: 10:05 AM
 */

class StockInItem
{
    public $model;
    public $assistant;

    use \App\StockInItem\Model\StockInItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\StockInItem\Model\StockInItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("requisition_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_requisition_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\StockInItem\Model\StockInItemDocumentView());
        $sql = " left join branch_items on branch_items.branch_item_id = requisition_items.branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = requisition_items.unit_id  
        left join item_units as delivered_unit on delivered_unit.id = requisition_items.delivered_unit_id  
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join documents on documents.document_id = requisition_items.document_id 
        where requisition_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("requisition_items",$columns,$sql,$data,true);

        $item_ids = array();

        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }

        foreach ($result as $index => $item){
            $requisition_document_item = new \App\StockInItem\Model\StockInItemDocumentView();
            foreach ($item as $key => $value){
                $requisition_document_item->$key = $value;
            }
            $requisition_document_item->flat_quantity = $this->assistant->number->amount($requisition_document_item->flat_quantity);
            $requisition_document_item->quantity = $this->assistant->number->amount($requisition_document_item->quantity);
            $requisition_document_item->delivered_quantity = $this->assistant->number->amount($requisition_document_item->delivered_quantity);

            $requisition_document_item->rate = $this->assistant->number->amount($requisition_document_item->rate,2);
            $requisition_document_item->line_total = $this->assistant->number->amount($requisition_document_item->line_total,2);
            $requisition_document_item->grand_line_total = $this->assistant->number->amount($requisition_document_item->grand_line_total,2);


            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\StockInItem\Model\StockInItemDocumentView(),$requisition_document_item));

        }

        return $result;

    }

    public function update_delivered_quantity($branch_item_id,$document_id,$quantity,$unit_id){
        return $this->assistant->crud->modifier("requisition_items","where branch_item_id = :branch_item_id and document_id = :document_id",array(
            "updates" => array(
                "delivered_quantity" => $quantity,
                "delivered_unit_id" => $unit_id,
            ),
            "condition_data" => array(
                ":branch_item_id" => $branch_item_id,
                ":document_id" => $document_id
            )
        ));
    }

}
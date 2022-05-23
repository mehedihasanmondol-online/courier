<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 9:39 AM
 */

class SaleDraftItem
{
    public $model;
    public $assistant;

    use \App\SaleItem\Model\SaleItemTrait;
    public function __construct($connection = null)
    {
        $this->model = new App\SaleDraftItem\Model\SaleDraftItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("invoice_draft_sale_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_draft_sale_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SaleDraftItem\Model\SaleDraftCopyItemView());
        $sql = " 
        where invoice_draft_sale_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("invoice_draft_sale_items",$columns,$sql,$data,true);
        foreach ($result as $index => $item) {
            $sale_draft_document_item = new \App\SaleDraftItem\Model\SaleDraftCopyItemView();
            foreach ($item as $key => $value) {
                $sale_draft_document_item->$key = $value;
            }

            $sale_draft_document_item->quantity = $this->assistant->number->amount($sale_draft_document_item->quantity);

            $sale_draft_document_item->rate = $this->assistant->number->amount($sale_draft_document_item->rate, 2);
            $sale_draft_document_item->flat_vat = $this->assistant->number->amount($sale_draft_document_item->flat_vat, 2);

            $result[$index] = $this->assistant->crud->object_vars_by_model(new \App\SaleDraftItem\Model\SaleDraftCopyItemView(),$sale_draft_document_item);
        }
        return $result;
    }
    public function remove_draft_sale_items($document_id){
        return $this->assistant->crud->deleter("invoice_draft_sale_items","where document_id = :document_id",array(
            ":document_id" => $document_id
        ));
    }

}
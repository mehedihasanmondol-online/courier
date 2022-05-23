<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/14/2021
 * Time: 2:36 PM
 */

class ReceiptCollectionItem
{
    public $model;
    public $assistant;

    use \App\VoucherItem\Model\VoucherItemTrait;

    public function __construct($connection = null)
    {
        $this->model = new App\VoucherItem\Model\VoucherItem();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("receipt_items",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_receipt_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\VoucherItem\Model\VoucherItemDocumentView());
        $sql = "left join accounts_heads as account_info on account_info.id = receipt_items.account_id 
        where receipt_items.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever("receipt_items",$columns,$sql,$data,true);

        foreach ($result as $index => $item){
            $damage_document_item = new \App\VoucherItem\Model\VoucherItemDocumentView();
            foreach ($item as $key => $value){
                $damage_document_item->$key = $value;
            }

            $damage_document_item->amount = $this->assistant->number->amount($damage_document_item->amount,2);

            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\VoucherItem\Model\VoucherItemDocumentView(),$damage_document_item));

        }
        return $result;

    }

    public function accounts_payment_description($document_id){
        $heads = array();
        foreach ($this->get_receipt_items($document_id) as $item){
            $heads[] = $item['account_name'];
        }
        return join(", ",$heads);
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:52 PM
 */

class RawToFinishGoodsItem
{
    public $model;
    public $assistant;

    use \App\RawToFinishGoodsItem\Model\RawToFinishGoodsItemTrait;

    public $table_name = "manufacture_raw_to_finish_goods_items";

    public function __construct($connection = null,$table_name="")
    {
        $this->model = new App\RawToFinishGoodsItem\Model\RawToFinishGoodsItem();
        $this->assistant = new CommonAssistant($connection);
        if ($table_name){
            $this->table_name = $table_name;
        }

    }

    public function create(){
        return $this->assistant->crud->creator($this->table_name,$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function get_manufacture_items($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\RawToFinishGoodsItem\Model\RawToFinishGoodsItemDocumentView($this->table_name));
        $sql = " left join branch_items on branch_items.branch_item_id = ".$this->table_name.".branch_item_id 
        left join items on items.item_id = branch_items.item_id 
        left join tags as brand_tag on brand_tag.id = items.brand_id 
        left join item_units on item_units.id = ".$this->table_name.".unit_id  
        left join item_units as default_unit_info on default_unit_info.id = items.default_unit_id 
        left join documents on documents.document_id = ".$this->table_name.".document_id 
        
        left join branch_item_sizes on branch_item_sizes.branch_item_size_id = ".$this->table_name.".branch_item_size_id 
        left join item_sizes on item_sizes.id = branch_item_sizes.item_size_id 
        left join tags as size_tag on size_tag.id = item_sizes.size_id 
        
        where ".$this->table_name.".document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );
        $result = $this->assistant->crud->retriever($this->table_name,$columns,$sql,$data,true);

        $item_ids = array();

        foreach ($result as $item){
            $item_ids[] = $item['item_id'];
        }

        foreach ($result as $index => $item){
            $manufacture_item_document_item = new \App\RawToFinishGoodsItem\Model\RawToFinishGoodsItemDocumentView();
            foreach ($item as $key => $value){
                $manufacture_item_document_item->$key = $value;
            }
            $manufacture_item_document_item->flat_quantity = $this->assistant->number->amount($manufacture_item_document_item->flat_quantity);
            $manufacture_item_document_item->quantity = $this->assistant->number->amount($manufacture_item_document_item->quantity);

            $manufacture_item_document_item->rate = $this->assistant->number->amount($manufacture_item_document_item->rate,2);
            $manufacture_item_document_item->line_total = $this->assistant->number->amount($manufacture_item_document_item->line_total,2);


            $result[$index] = array_merge($this->assistant->crud->object_vars_by_model(new \App\RawToFinishGoodsItem\Model\RawToFinishGoodsItemDocumentView(),$manufacture_item_document_item));

        }
        return $result;

    }
}
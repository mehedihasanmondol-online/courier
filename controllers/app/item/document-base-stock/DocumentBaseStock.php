<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/25/2021
 * Time: 10:59 AM
 */

class DocumentBaseStock
{
    public $model;
    public $assistant;

    use \App\DocumentBaseStock\Model\DocumentBaseStockTrait;

    public $table_name = "document_base_stocks";
    public $assigned = 0;

    public function __construct($connection = null,$table_name="")
    {
        $this->model = new App\DocumentBaseStock\Model\DocumentBaseStock();
        $this->assistant = new CommonAssistant($connection);

        if ($table_name){
            $this->table_name = $table_name;
        }
    }

    public function update_properties($document_id,$branch_item_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\DocumentBaseStock\Model\DocumentBaseStockView());
        $sql = "
        where document_id = :document_id and branch_item_id = :branch_item_id";
        $result = $this->assistant->crud->retriever($this->table_name,$columns,$sql,array(
            ":document_id" => $document_id,
            ":branch_item_id" => $branch_item_id,
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->document_id = $document_id;
            $this->branch_item_id = $branch_item_id;
        }

        return true;
    }

    public function create(){
        //save
        $this->assistant->crud->creator($this->table_name,$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function get_expected_stock($branch_item_id,$offset,$limit){
        $columns = $this->assistant->crud->columns_by_model(new \App\DocumentBaseStock\Model\DocumentBaseStockView($this->table_name));
        $sql = "where branch_item_id = :branch_item_id and stock > :empty limit $offset,$limit ";
        $data = array(
            ":branch_item_id" => $branch_item_id,
            ":empty" => 0,
        );

        return $this->assistant->crud->retriever($this->table_name,$columns,$sql,$data,true);

    }

}
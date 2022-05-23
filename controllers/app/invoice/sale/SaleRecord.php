<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/5/2021
 * Time: 2:35 PM
 */

class SaleRecord
{
    public $model;
    public $assistant;

    use \App\SaleRecord\Model\SaleRecordTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\SaleRecord\Model\SaleRecord();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\SaleRecord\Model\SaleRecordView());
        $sql = "
        where user_sales_records.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("user_sales_records",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
        }

        return true;

    }

    public function create(){
        $this->assistant->crud->creator("user_sales_records",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }
    public function update(){
        return $this->assistant->crud->modifier("user_sales_records","where document_id = :document_id",array(
            "updates" => array(
                "user_id" => $this->user_id
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id
            )
        ));
    }

}
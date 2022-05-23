<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/5/2021
 * Time: 2:35 PM
 */

class DoctorSaleRecord
{
    public $model;
    public $assistant;

    use \App\DoctorSaleRecord\Model\DoctorSaleRecordTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\DoctorSaleRecord\Model\DoctorSaleRecord();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\DoctorSaleRecord\Model\DoctorSaleRecordView());
        $sql = "
        where doctor_sale_records.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("doctor_sale_records",$columns,$sql,$data);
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
        $this->assistant->crud->creator("doctor_sale_records",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }
    public function update(){
        return $this->assistant->crud->modifier("doctor_sale_records","where document_id = :document_id",array(
            "updates" => array(
                "user_id" => $this->user_id,
                "institute_id" => $this->institute_id,
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id
            )
        ));
    }

    public function sale_record_info($document_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\DoctorSaleRecord\Model\DoctorSaleRecordView());

        $sql = "left join profiles as doctor_profile on doctor_profile.user_id = doctor_sale_records.user_id 
        left join tags as institute_tag on institute_tag.id = doctor_sale_records.institute_id 
        where document_id = :document_id
        ";
        return $this->assistant->crud->retriever("doctor_sale_records",$columns,$sql,array(
            ":document_id" => $document_id
        ));
    }

}
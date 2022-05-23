<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:23 AM
 */

class AutoPayment
{
    private $model;
    public $assistant;

    use \App\AutoPayment\Model\AutoPaymentTrait;
    use ActivityActionTrait;
    

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\AutoPayment\Model\AutoPayment();

    }
    

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AutoPayment\Model\AutoPaymentView());
        $sql = "
        where auto_payments.document_id = :document_id ";
        $result = $this->assistant->crud->retriever("auto_payments",$columns,$sql,array(
            ":document_id" => $document_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;
    }

    public function get_payments($receipt_document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AutoPayment\Model\AutoPaymentView());
        $sql = "left join payments on payments.document_id = auto_payments.payment_document_id 
        where auto_payments.receipt_document_id = :document_id  ";
        return $this->assistant->crud->retriever("auto_payments",$columns,$sql,array(
            ":document_id" => $receipt_document_id,
        ),true);

    }


    public function create(){
        //save AutoPayment
        return $this->assistant->crud->creator("auto_payments",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function delete_by_receipt_id($receipt_document_id){
        return $this->assistant->crud->deleter("auto_payments","where receipt_document_id=:document_id",array(
            ":document_id" => $receipt_document_id
        ));
    }


}
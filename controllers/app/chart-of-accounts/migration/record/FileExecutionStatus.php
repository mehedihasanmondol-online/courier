<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/14/2021
 * Time: 12:58 PM
 */

class FileExecutionStatus
{
    public $model;
    public $assistant;

    use \App\FileExecutionStatus\Model\FileExecutionStatusTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\FileExecutionStatus\Model\FileExecutionStatus();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties(){
        $columns = $this->assistant->crud->columns_by_model(new App\FileExecutionStatus\Model\FileExecutionStatusView());
        $sql = "";
        $result = $this->assistant->crud->retriever("file_execution_status",$columns,$sql,array());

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
        return $this->assistant->crud->creator("file_execution_status",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

}
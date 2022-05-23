<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/2/2021
 * Time: 10:05 AM
 */

class Coordinator
{
    public $model;
    public $assistant;

    use \App\Coordinator\Model\CoordinatorTrait;

    public function __construct($connection=null)
    {
        $this->model = new App\Coordinator\Model\Coordinator();
        $this->assistant = new CommonAssistant($connection);
    }

    public function create(){
        $this->assistant->crud->creator("document_coordinators",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }

    public function get_coordinators($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Coordinator\Model\CoordinatorView());
        $sql = "left join profiles as coordinator_profile on coordinator_profile.user_id = document_coordinators.coordinator 
        where document_coordinators.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        return $this->assistant->crud->retriever("document_coordinators",$columns,$sql,$data,true);
    }

    public function get_coordinator_names($document_id,$coordinators=array()){
        $coordinator_names = array();
        if (!$coordinators){
            $coordinators = $this->get_coordinators($document_id);
        }

        foreach ($coordinators as $coordinator){
            $coordinator_names[] = $coordinator['coordinator_name'];
        }
        return join(", ",$coordinator_names);
    }

    public function get_coordinator_ids($document_id,$coordinators=array()){
        $coordinator_ids = array();
        if (!$coordinators){
            $coordinators = $this->get_coordinators($document_id);
        }

        foreach ($coordinators as $coordinator){
            $coordinator_ids[] = $coordinator['coordinator'];
        }
        return join(",",$coordinator_ids);
    }
    public function remove_coordinators($document_id){
        return $this->assistant->crud->deleter("document_coordinators","where document_id = :document_id",array(
            ":document_id" => $document_id
        ));
    }

}
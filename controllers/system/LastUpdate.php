<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/10/2021
 * Time: 10:20 AM
 */

class LastUpdate
{
    public $model;
    public $assistant;

    use \System\LastUpdate\Model\LastUpdateTrait;

    public $assigned = 0;

    public function __construct($connection = null)
    {

        $this->model = new System\LastUpdate\Model\LastUpdate();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($type,$type_option="",$user_id="",$device=""){
        $columns = $this->assistant->crud->columns_by_model(new System\LastUpdate\Model\LastUpdateView());
        $sql = "where type = :type ";
        $data = array(
            ":type" => $type,
        );
        if ($type_option){
            $sql .= " and type_option = :type_option ";
            $data[':type_option'] = $type_option;
        }
        if ($user_id){
            $sql .= " and user_id = :user_id ";
            $data[':user_id'] = $user_id;
        }
        if ($device){
            $sql .= " and device = :device ";
            $data[':device'] = $device;
        }

        $result = $this->assistant->crud->retriever("last_updates",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{
            $time_instance = new Time();

            $this->assigned = 0;
            $this->type = $type;
            $this->type_option = $type_option;
            $this->user_id = $user_id;
            $this->device = $device;
            $this->time = $time_instance->current_time_stamp();
        }
        return true;

    }

    public function lc_update(){
        $debugger = new Debugger();
        $this->update_properties("lc","bill");
        if ($this->assigned){
            $debugger->data = json_decode($this->get_last_update()['value'],true);
            $debugger->status = 1;
        }
        return $debugger;
    }


    public function get_last_update(){
        return $this->assistant->crud->object_vars_by_model(new System\LastUpdate\Model\LastUpdateView(),$this);
    }

    public function add(){
        return $this->assistant->crud->creator("last_updates",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function update(){
        $sql = "where type=:type and type_option=:type_option and user_id=:user_id and device=:device";
        return $this->assistant->crud->modifier("last_updates",$sql,array(
            'updates' => array(
                "value" => $this->value
            ),
            "condition_data" => array(
                ":type" => $this->type,
                ":type_option" => $this->type_option,
                ":device" => $this->device,
                ":user_id" => $this->user_id,
            )
        ));
    }

    public function assign(){
        $result = false;
        if ($this->assigned){
            $result = $this->update();
        }
        else{
            $result = $this->add();
        }
        return $result;
    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

class Rack
{
    public $model;
    public $assistant;

    use \App\Rack\Model\RackTrait;
    public function __construct($connection = null)
    {

        $this->model = new App\Rack\Model\Rack();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\Rack\Model\RackView());
        $sql = "
        where item_racks.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("item_racks",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        
        return true;

    }
    public function get_rack(){
        return $this->assistant->crud->object_vars_by_model(new \App\Rack\Model\RackView(),$this);
    }

    public function get_racks($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Rack\Model\RackView());
        $sql = "left join tags on tags.id = item_racks.rack_id 
        where item_racks.item_id = :item_id and item_racks.active = :active ";
        $data = array(
            ":active" => 1,
            ":item_id" => $item_id,
        );
        $result = $this->assistant->crud->retriever("item_racks",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_item_racks($item_ids){
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\Rack\Model\RackDataTableView());
        $sql = "left join tags on tags.id = item_racks.rack_id 
        where item_racks.item_id in($join_ids) and item_racks.active = :active ";
        $data = array(
            ":active" => 1,
        );
        if (!$item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("item_racks",$columns,$sql,$data,true);
    }


    public function delete_racks($item_id){
        return $this->assistant->crud->deleter("item_racks","where item_id = :item_id",array(
            ":item_id" => $item_id
        ));
    }


    public function create(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $save = $this->assistant->crud->creator("item_racks",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return $save;
    }


}
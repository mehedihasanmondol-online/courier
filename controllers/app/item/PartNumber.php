<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

class PartNumber
{
    public $model;
    public $assistant;

    use \App\PartNumber\Model\PartNumberTrait;
    public function __construct($connection = null)
    {

        $this->model = new App\PartNumber\Model\PartNumber();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\PartNumber\Model\PartNumberView());
        $sql = "
        where item_part_numbers.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("item_part_numbers",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        
        return true;

    }
    public function get_part_number(){
        return $this->assistant->crud->object_vars_by_model(new \App\PartNumber\Model\PartNumberView(),$this);
    }

    public function get_part_numbers($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\PartNumber\Model\PartNumberView());
        $sql = "left join tags on tags.id = item_part_numbers.part_number_id 
        where item_part_numbers.item_id = :item_id and item_part_numbers.active = :active ";
        $data = array(
            ":active" => 1,
            ":item_id" => $item_id,
        );
        $result = $this->assistant->crud->retriever("item_part_numbers",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_item_part_numbers($item_ids){
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\PartNumber\Model\PartNumberDataTableView());
        $sql = "left join tags on tags.id = item_part_numbers.part_number_id 
        where item_part_numbers.item_id in($join_ids) and item_part_numbers.active = :active ";
        $data = array(
            ":active" => 1,
        );
        if (!$item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("item_part_numbers",$columns,$sql,$data,true);
    }


    public function delete_part_numbers($item_id){
        return $this->assistant->crud->deleter("item_part_numbers","where item_id = :item_id",array(
            ":item_id" => $item_id
        ));
    }


    public function create(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $save = $this->assistant->crud->creator("item_part_numbers",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return $save;
    }


}
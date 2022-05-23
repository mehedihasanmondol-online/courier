<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

class ItemInventoryType
{
    public $model;
    public $assistant;

    use \App\ItemInventoryType\Model\ItemInventoryTypeTrait;

    public $recommended_tags = array(
        "raw_material" => "Raw material",
        "pipeline" => "Pipeline",
        "finish_goods" => "Finish goods",

    );


    public function __construct($connection = null)
    {

        $this->model = new App\ItemInventoryType\Model\ItemInventoryType();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\ItemInventoryType\Model\ItemInventoryTypeView());
        $sql = "
        where item_inventory_types.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("item_inventory_types",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        
        return true;

    }

    public function get_item_inventory_type(){
        return $this->assistant->crud->object_vars_by_model(new \App\ItemInventoryType\Model\ItemInventoryTypeView(),$this);
    }

    public function get_item_inventory_types($item_id,$active=1){
        $columns = $this->assistant->crud->columns_by_model(new App\ItemInventoryType\Model\ItemInventoryTypeView());
        $sql = "left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        where item_inventory_types.item_id = :item_id  ";
        $data = array(
            ":item_id" => $item_id,
        );

        if ($active){
            $sql .= " and item_inventory_types.active = :active ";
            $data[':active'] = $active;
        }

        $result = $this->assistant->crud->retriever("item_inventory_types",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_item_inventory_types($item_ids){
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\ItemInventoryType\Model\ItemInventoryTypeView());
        $sql = "left join tags as inventory_type_tag on inventory_type_tag.id = item_inventory_types.inventory_type_id 
        where item_inventory_types.item_id in($join_ids) ";
        $data = array(
        );
        if (!$item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("item_inventory_types",$columns,$sql,$data,true);
    }


    public function delete_item_inventory_types($item_id){
        return $this->assistant->crud->modifier("item_inventory_types","where item_id = :item_id",array(
            "updates" => array(
                "active" => 2
            ),
            "condition_data" => array(
                ":item_id" => $item_id
            )
        ));
    }

    public function active_item_inventory_type($inventory_type_id,$item_id){
        return $this->assistant->crud->modifier("item_inventory_types","where inventory_type_id = :inventory_type_id and item_id = :item_id",array(
            "updates" => array(
                "active" => 1
            ),
            "condition_data" => array(
                ":inventory_type_id" => $inventory_type_id,
                ":item_id" => $item_id,
            )
        ));
    }



    public function create(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $save = $this->assistant->crud->creator("item_inventory_types",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return $save;
    }



}
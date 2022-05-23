<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

class ItemSize
{
    public $model;
    public $assistant;

    use \App\ItemSize\Model\ItemSizeTrait;
    public function __construct($connection = null)
    {

        $this->model = new App\ItemSize\Model\ItemSize();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\ItemSize\Model\ItemSizeView());
        $sql = "
        where item_sizes.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("item_sizes",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        
        return true;

    }

    public function get_item_size(){
        return $this->assistant->crud->object_vars_by_model(new \App\ItemSize\Model\ItemSizeView(),$this);
    }

    public function get_item_sizes($item_id,$active = 1){
        $columns = $this->assistant->crud->columns_by_model(new App\ItemSize\Model\ItemSizeView());
        $sql = "left join tags as size_tag on size_tag.id = item_sizes.size_id 
        where item_sizes.item_id = :item_id  ";
        $data = array(
            ":item_id" => $item_id,
        );
        if ($active){
            $sql .= " and item_sizes.active = :active ";
            $data[':active'] = $active;
        }

        $result = $this->assistant->crud->retriever("item_sizes",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_item_sizes($item_ids){
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\ItemSize\Model\ItemSizeView());
        $sql = "left join tags as size_tag on size_tag.id = item_sizes.size_id 
        where item_sizes.item_id in($join_ids) ";
        $data = array(
        );
        if (!$item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("item_sizes",$columns,$sql,$data,true);
    }


    public function delete_item_sizes($item_id){
        return $this->assistant->crud->modifier("item_sizes","where item_id = :item_id",array(
            "updates" => array(
                "active" => 2
            ),
            "condition_data" => array(
                ":item_id" => $item_id
            )
        ));
    }

    public function active_item_size($size_id,$item_id){
        return $this->assistant->crud->modifier("item_sizes","where size_id = :size_id and item_id = :item_id",array(
            "updates" => array(
                "active" => 1
            ),
            "condition_data" => array(
                ":size_id" => $size_id,
                ":item_id" => $item_id,
            )
        ));
    }



    public function create(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $save = $this->assistant->crud->creator("item_sizes",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return $save;
    }



}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 9:04 AM
 */

class Unit
{
    public $model;
    public $assistant;

    use \App\Unit\Model\UnitTrait;
    public function __construct($connection = null)
    {

        $this->model = new App\Unit\Model\Unit();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\Unit\Model\UnitView());
        $sql = "
        where item_units.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("item_units",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        $this->unit_amount = $this->assistant->number->amount($this->unit_amount,2);

        return true;

    }
    public function get_unit(){
        return $this->assistant->crud->object_vars_by_model(new \App\Unit\Model\UnitView(),$this);
    }

    public function get_units($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Unit\Model\UnitView());
        $sql = "where item_id = :item_id and active = :active ";
        $data = array(
            ":active" => 1,
            ":item_id" => $item_id,
        );
        $result = $this->assistant->crud->retriever("item_units",$columns,$sql,$data,true);
        foreach ($result as $index => $item){
            $result[$index]['unit_amount'] = $this->assistant->number->amount($item['unit_amount'],2);
        }
        return $result;
    }

    public function get_multiple_item_units($item_ids){
        if (gettype($item_ids) != 'array'){
            $item_ids = explode(",",$item_ids);
        }
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\Unit\Model\UnitListView());
        $sql = "where item_id in($join_ids) and active = :active ";
        $data = array(
            ":active" => 1,
        );
        if (!$item_ids){
            return array();
        }
        return $this->assistant->crud->retriever("item_units",$columns,$sql,$data,true);
    }

    function item_unit_quantity($quantity,$input_unit_id,$output_unit_id="default",$units=array(),$default_unit_id = 0,$unit_name_print=false){
        $array_instance = new ArrayAction();
        $output_unit_name = "";
        $default_unit_amount = $output_unit_amount = $input_unit_amount = 0;

        if (!$units){
            throw new Exception("Units undefined");
        }

        if (!$default_unit_id){
            throw new Exception("Default unit id undefined");
        }

        $default_unit_info = $array_instance->query_in_array($units,array(
            "id" => $default_unit_id
        ));

        if ($default_unit_info){
            $default_unit_amount = $default_unit_info['unit_amount'];
        }
        else{
            throw new Exception("Default unit info not found");
        }

        if($output_unit_id=="default"){
            $output_unit_id=$default_unit_id;
        }
        if($input_unit_id=="default"){
            $input_unit_id=$default_unit_id;
        }

        $output_unit_info = $array_instance->query_in_array($units,array(
            "id" => $output_unit_id
        ));

        if ($output_unit_info){
            $output_unit_amount = $output_unit_info['unit_amount'];
            $output_unit_name = $output_unit_info['unit_name'];
        }
        else{
            throw new Exception("Output unit info not found");
        }

        $input_unit_info = $array_instance->query_in_array($units,array(
            "id" => $input_unit_id
        ));

        if ($input_unit_info){
            $input_unit_amount = $input_unit_info['unit_amount'];
        }
        else{
            throw new Exception("Input unit info not found");
        }

        $item_unit_qnt=($default_unit_amount/$input_unit_amount)*$quantity*$output_unit_amount;

        if($unit_name_print){
            $item_unit_qnt=$item_unit_qnt." ".$output_unit_name;
        }
        return $item_unit_qnt;

    }

    function item_unit_price($price,$input_unit_id,$output_unit_id="default",$units=array(),$default_unit_id = 0,$unit_name_print=false){
        $array_instance = new ArrayAction();

        $output_unit_name = "";
        $default_unit_amount = $output_unit_amount = $input_unit_amount = 0;

        if (!$units){
            throw new Exception("Units undefined");
        }

        if (!$default_unit_id){
            throw new Exception("Default unit id undefined");
        }

        $default_unit_info = $array_instance->query_in_array($units,array(
            "id" => $default_unit_id
        ),false);
        if ($default_unit_info){
            $default_unit_amount = $default_unit_info['unit_amount'];
        }
        else{
            throw new Exception("Default unit info not found");
        }

        if($output_unit_id=="default"){
            $output_unit_id=$default_unit_id;
        }
        if($input_unit_id=="default"){
            $input_unit_id=$default_unit_id;
        }
        $output_unit_info = $array_instance->query_in_array($units,array(
            "id" => $output_unit_id
        ),false);
        if ($output_unit_info){
            $output_unit_amount = $output_unit_info['unit_amount'];
            $output_unit_name = $output_unit_info['unit_name'];
        }
        else{
            throw new Exception("Output unit info not found");
        }
        $input_unit_info = $array_instance->query_in_array($units,array(
            "id" => $input_unit_id
        ),false);
        if ($input_unit_info){
            $input_unit_amount = $input_unit_info['unit_amount'];
        }
        else{
            throw new Exception("Input unit info not found");
        }

        $item_unit_price=($default_unit_amount/$output_unit_amount)*$price*$input_unit_amount;

        if($unit_name_print){
            $item_unit_price=$item_unit_price." ".$output_unit_name;
        }
        return $item_unit_price;

    }


    public function create(){
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $save = $this->assistant->crud->creator("item_units",$this->assistant->crud->prepare_insert_data($this->model,$this));
        $this->id = $this->assistant->crud->last_insert_id();
        return $save;
    }
    public function add(){
        $debugger = new Debugger();

        try{
            $validation = $this->form_data_validator();
            if (!$validation->status){
                $debugger->merge_issues_from_other($validation);
            }
            else{
                $this->form_data_collection();
                if ($this->is_name_exist()){
                    $debugger->add_message("This name already exist");
                    return $debugger;
                }

                $this->create();
                $this->id = $this->assistant->crud->last_insert_id();
                if (!$debugger->issue_found()){
                    $this->update_properties($this->id);
                    $debugger->data = $this->get_unit();

                    $debugger->status = 1;
                    $debugger->add_message('Unit added');
                }
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }
    public function update_request(){
        $debugger = new Debugger();

        try{
            $validation = $this->form_data_validator(array(
                "item_id" => "",
                "unit_id" => "required"
            ));
            if (!$validation->status){
                $debugger->merge_issues_from_other($validation);
            }
            else{
                $this->form_data_collection();
                if ($this->is_name_exist()){
                    $debugger->add_message("This name already exist");
                    return $debugger;
                }

                $this->update();

                if (!$debugger->issue_found()){
                    $debugger->data = $this->get_unit();

                    $debugger->status = 1;
                    $debugger->add_message('Unit updated');
                }
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }
        return $debugger;
    }

    public function form_data_validator($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'unit_name' => 'required',
            'unit_amount' => 'required|numeric',
            'item_id' => 'required',
        ];
        $rules = array_merge($rules,$update_rules);

        $validation = $validation_instance->validate($rules,array(

        ));
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function is_name_exist(){

        $sql = " where item_id = :item_id and unit_name = :unit_name and active != :active ";

        $sql_data = array(
            ":unit_name" => $this->unit_name,
            ":item_id" => $this->item_id,
            ":active" => 2,
        );
        /// editable is true will be with not self  id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }


        return $this->assistant->crud->retriever("item_units","id",$sql,$sql_data,false);

    }

    public function form_data_collection(){

        $this->item_id = $_REQUEST['item_id'] ?? $this->item_id;
        $this->unit_name = $_REQUEST['unit_name'] ?? $this->unit_name;
        $this->unit_amount = $_REQUEST['unit_amount'] ?? $this->unit_amount;
        $this->id = $_REQUEST['unit_id'] ?? $this->id;

        return true;
    }

    public function update(){
        $sql = "where id = :id";
        return $this->assistant->crud->modifier("item_units",$sql,array(
            'updates' => array(
                "unit_name" => $this->unit_name,
                "unit_amount" => $this->unit_amount,
            ),
            "condition_data" => array(
                ":id" => $this->id,
            )
        ));
    }

}
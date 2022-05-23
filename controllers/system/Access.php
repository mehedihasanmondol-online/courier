<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 1:29 PM
 */

class Access
{
    public $model;
    public $assistant;

    use \System\Access\Model\AccessTrait;

    public $assigned = 0;

    public function __construct($connection = null)
    {

        $this->model = new System\Access\Model\Access();
        $this->assistant = new CommonAssistant($connection);

    }
    public function update_properties($user_id,$type,$type_option,$value,$active=0){
        $columns = $this->assistant->crud->columns_by_model(new System\Access\Model\AccessView());
        $sql = "where type = :type  and type_option = :type_option  and user_id = :user_id and value = :value ";
        $data = array(
            ":type" => $type,
            ":type_option" => $type_option,
            ":user_id" => $user_id,
            ":value" => $value
        );
        $result = $this->assistant->crud->retriever("accesses",$columns,$sql,$data);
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
            $this->value = $value;
            $this->active = $active;
            $this->time = $time_instance->current_time_stamp();
        }
        return true;

    }

    public function get_accesses($user_id,$type,$type_option){
        $columns = $this->assistant->crud->columns_by_model(new System\Access\Model\AccessListView());
        $sql = "where type = :type  and type_option = :type_option  and user_id = :user_id and active = :active ";
        $data = array(
            ":type" => $type,
            ":type_option" => $type_option,
            ":user_id" => $user_id,
            ":active" => 1,
        );
        return $this->assistant->crud->retriever("accesses",$columns,$sql,$data,true);


    }
    public function my_permitted_branches(){
        $branch_ids = array();
        $access_instance = new Access($this->assistant->crud->connection);
        $user_id = $this->assistant->client->logged_user_id();

        $permission_branches = $access_instance->get_accesses($user_id,"permission_branch","admin");

        foreach ($permission_branches as $branch){
            $branch_ids[] = $branch['value'];
        }
        return $branch_ids;
    }

    public function get_access_values($user_id,$type,$type_option,$values){
        $join_values = $this->assistant->crud->sql_in_maker($values);
        $columns = $this->assistant->crud->columns_by_model(new System\Access\Model\AccessStatusView());
        $sql = "where type = :type  and type_option = :type_option  and user_id = :user_id and value in($join_values) ";
        $data = array(
            ":type" => $type,
            ":type_option" => $type_option,
            ":user_id" => $user_id,
        );
        return $this->assistant->crud->retriever("accesses",$columns,$sql,$data,true);


    }


    public function clear_accesses($user_id,$types=array(),$type_options=array()){
        $join_types = $this->assistant->crud->sql_in_maker($types);
        $join_type_options = $this->assistant->crud->sql_in_maker($type_options);
        $sql = "where type in($join_types) and type_option in($join_type_options) and user_id = :user_id ";
        return $this->assistant->crud->deleter("accesses",$sql,array(
            ":user_id" => $user_id
        ));

    }
    public function get_access(){
        return $this->assistant->crud->object_vars_by_model(new System\Access\Model\AccessView(),$this);
    }

    public function add(){
       return $this->assistant->crud->creator("accesses",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function update(){
        $sql = "where type=:type and type_option=:type_option and user_id=:user_id and value=:value";
        return $this->assistant->crud->modifier("accesses",$sql,array(
            'updates' => array(
                "active" => $this->value
            ),
            "condition_data" => array(
                ":type" => $this->type,
                ":type_option" => $this->type_option,
                ":user_id" => $this->user_id,
                ":value" => $this->value,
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
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 8:00 PM
 */

class ProfileTag
{
    private $model;
    public $assistant;

    use \App\ProfileTag\Model\ProfileTagTrait;

    public $recommended_tags = array(
        "sale_reference" => "Sale",
        "assign_by" => "Assign",
        "coordinator" => "Coordinator",
    );

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\ProfileTag\Model\ProfileTag();
    }


    public function create(){
        return $this->assistant->crud->creator("profile_tags",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function get_tags($user_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\ProfileTag\Model\ProfileTagView());
        $sql = "left join tags on tags.id = profile_tags.tag_id 
        where profile_tags.user_id = :user_id ";
        $data = array(
            ":user_id" => $user_id,
        );
        $result = $this->assistant->crud->retriever("profile_tags",$columns,$sql,$data,true);

        return $result;
    }

    public function get_multiple_tags($user_ids){
        $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
        $columns = $this->assistant->crud->columns_by_model(new \App\ProfileTag\Model\ProfileTagView());
        $sql = "left join tags on tags.id = profile_tags.tag_id 
        where profile_tags.user_id in($join_user_ids) ";
        $data = array(

        );
        $result = $this->assistant->crud->retriever("profile_tags",$columns,$sql,$data,true);

        return $result;
    }


    public function delete_tags($user_id){
        return $this->assistant->crud->deleter("profile_tags","where user_id = :user_id",array(
            ":user_id" => $user_id
        ));
    }




}
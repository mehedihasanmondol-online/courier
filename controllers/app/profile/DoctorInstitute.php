<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 8:00 PM
 */

class DoctorInstitute
{
    private $model;
    public $assistant;

    use \App\DoctorInstitute\Model\DoctorInstituteTrait;

    public $recommended_tags = array(
        "sale_reference" => "Sale",
        "assign_by" => "Assign",
        "coordinator" => "Coordinator",
    );

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\DoctorInstitute\Model\DoctorInstitute();
    }


    public function create(){
        return $this->assistant->crud->creator("doctor_institutes",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }
    public function get_tags($user_id){
        $columns = $this->assistant->crud->columns_by_model(new \App\DoctorInstitute\Model\DoctorInstituteView());
        $sql = "left join tags on tags.id = doctor_institutes.tag_id 
        where doctor_institutes.user_id = :user_id ";
        $data = array(
            ":user_id" => $user_id,
        );
        $result = $this->assistant->crud->retriever("doctor_institutes",$columns,$sql,$data,true);

        return $result;
    }

    public function delete_tags($user_id){
        return $this->assistant->crud->deleter("doctor_institutes","where user_id = :user_id",array(
            ":user_id" => $user_id
        ));
    }




}
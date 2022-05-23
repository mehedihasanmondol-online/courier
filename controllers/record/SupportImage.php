<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/2/2021
 * Time: 1:02 PM
 */

class SupportImage
{
    public $model;
    public $assistant;

    use \Record\SupportImage\Model\SupportImageTrait;

    public function __construct($connection=null)
    {
        $this->model = new Record\SupportImage\Model\SupportImage();
        $this->assistant = new CommonAssistant($connection);
    }
    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new Record\SupportImage\Model\SupportImageView());
        $sql = "
        where support_images.id = :id";
        $data = array(
            ":id" => $id,
        );

        $result = $this->assistant->crud->retriever("support_images",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function create(){
        $this->assistant->crud->creator("support_images",$this->assistant->crud->prepare_insert_data($this->model,$this));
        return true;
    }
    public function get_images($support_id){
        $columns = $this->assistant->crud->columns_by_model(new Record\SupportImage\Model\SupportImageView());
        $sql = "where support_images.support_id = :support_id";
        $data = array(
            ":support_id" => $support_id,
        );

        return $this->assistant->crud->retriever("support_images",$columns,$sql,$data,true);
    }
    public function delete($id){
        $debugger = new Debugger();
        $file_instance = new FileAction();
        $this->update_properties($id);

        try{
            $this->assistant->crud->deleter("support_images","where id = :id",array(
                ":id" => $id
            ));
            $file_instance->file_deleter($this->image);


        }catch (Exception $exception){
            $debugger->add_message($exception->getMessage());
        }
        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message('Delete success');
        }

        return $debugger;
    }

    public function change_support_id($old_id,$new_id){
        $this->assistant->crud->modifier("support_images","where support_id = :old_support_id",array(
            "updates" => array(
                "support_id" => $new_id
            ),
            "condition_data" => array(
                ":old_support_id" => $old_id
            )
        ));
    }

}
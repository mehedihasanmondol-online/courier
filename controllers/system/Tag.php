<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 5:15 PM
 */

class Tag
{
    public $model;
    public $assistant;

    use \System\Tag\Model\TagTrait;

    public $assigned = 0;

    public function __construct($connection = null)
    {

        $this->model = new System\Tag\Model\Tag();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new System\Tag\Model\TagView());
        $sql = "where id = :id";
        $data = array(
            ":id" => $id,
        );
        $result = $this->assistant->crud->retriever("tags",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
        }
        return true;

    }
    public function update_properties_by_tag($tag,$type){
        $columns = $this->assistant->crud->columns_by_model(new System\Tag\Model\TagView());
        $sql = "where type = :type and tag = :tag and active != :delete";
        $data = array(
            ":type" => $type,
            ":tag" => $tag,
            ":delete" => 2,
        );
        $result = $this->assistant->crud->retriever("tags",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->type = $type;
            $this->tag = $tag;
        }
        return true;

    }

    public function get_tag(){
        return $this->assistant->crud->object_vars_by_model(new System\Tag\Model\TagView(),$this);
    }

    public function add(){
        $this->active = 1;
        $result = $this->assistant->crud->creator("tags",$this->assistant->crud->prepare_insert_data($this->model,$this));
        $this->id = $this->assistant->crud->last_insert_id();
        return $result;
    }

    public function add_multiple($tags,$type){
        $debugger = new Debugger();
        try{
            $inserted_ids = array();
            new MysqlTransaction(function ($transaction) use(&$debugger,$tags,$type,&$inserted_ids){
                $tag_instance = new Tag($this->assistant->crud->connection);
                $time = $this->assistant->time->current_time_stamp();
                foreach ($tags as $tag){
                    $tag_instance->tag = $tag;
                    $tag_instance->type = $type;
                    $tag_instance->time = $time;
                    $tag_instance->active = 1;

                    $tag_instance->update_properties_by_tag($tag,$type);
                    $tag_instance->assign();
                }

                $transaction->status = 1;
            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

            $debugger->data = $this->get_list_by_tags($tags,$type);
            if ($debugger->data){
                $debugger->status = 1;
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }

    public function update(){
        $sql = "where id=:id";
        return $this->assistant->crud->modifier("tags",$sql,array(
            'updates' => array(
                "tag" => $this->tag
            ),
            "condition_data" => array(
                ":id" => $this->id,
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

    public function get_tags($type=""){
        $debugger_instance = new Debugger();
        $columns = $this->assistant->crud->columns_by_model(new System\Tag\Model\TagListView());
        $sql = " where active=:active ";
        $data = array(
            ":active" => 1
        );
        if ($type){
            $sql .= " and type = :type ";
            $data[':type'] = $type;
        }
        $debugger_instance->data = $this->assistant->crud->retriever("tags",$columns,$sql,$data,true);
        $debugger_instance->status = 1;
        return $debugger_instance;
    }

    public function get_list_by_tags($tags,$type){
        $join_tags = $this->assistant->crud->sql_in_maker($tags);
        $columns = $this->assistant->crud->columns_by_model(new System\Tag\Model\TagListView());
        $sql = " where active=:active and tag in($join_tags) and type = :type";
        $data = array(
            ":active" => 1,
            ":type" => $type
        );
        return $this->assistant->crud->retriever("tags",$columns,$sql,$data,true);
    }

    public function get_list_by_tag_ids($tag_ids){
        $join_tags = $this->assistant->crud->sql_in_maker($tag_ids);
        $columns = $this->assistant->crud->columns_by_model(new System\Tag\Model\TagListView());
        $sql = " where active!=:active and id in($join_tags)";
        $data = array(
            ":active" => 2,
        );
        return $this->assistant->crud->retriever("tags",$columns,$sql,$data,true);
    }




}
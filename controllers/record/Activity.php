<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 6:41 PM
 */
/** activity icon will based on id type name   **/
class Activity
{
    public $model;
    public $assistant;

    use \Record\Activity\Model\ActivityTrait;


    public function __construct($connection = null)
    {

        $this->model = new Record\Activity\Model\Activity();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("activities",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function get_icon($action){
        $icon_list = array(
            "add" => "add_circle_outline",
            "edit" => "create",
            "delete" => "delete",
            "payment" => "credit_card",
            "check" => "check",
        );

        return $icon_list[$action] ?? 'info';
    }

    public function get_list($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $affected_ids = $requirement['affected_ids'] ?? '';
        if (gettype($affected_ids) != 'array'){
            $affected_ids = explode(",",$affected_ids);
        }

        $columns = $this->assistant->crud->columns_by_model(new Record\Activity\Model\ActivityView());
        $sql = "left join profiles on profiles.user_id = activities.user_id 
        where activities.id > :initial ";
        $data = array(
            ":initial" => 0
        );

        if ($affected_ids){
            $join_affected_ids = $this->assistant->crud->sql_in_maker($affected_ids);
            $sql .= " and activities.affected_id in($join_affected_ids) ";
        }

        $sql .= " order by activities.time desc  ";

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("activities",$columns,$sql,$data,true);

        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time("",$item['time']);
            $debugger->data[$index]['icon'] = $this->get_icon($item['action']);
        }

        $debugger->status = 1;
        return $debugger;

    }


}
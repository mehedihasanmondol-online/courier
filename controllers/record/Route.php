<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 6:41 PM
 */

class Route
{
    public $model;
    public $assistant;

    use \Record\Route\Model\RouteTrait;

    public function __construct($connection = null)
    {

        $this->model = new Record\Route\Model\Route();
        $this->assistant = new CommonAssistant($connection);

    }

    function add_routed_history(){
        $return_object = array(
            "status" => 0,
            "errors" => array(),
            "messages" => array()
        );

        $client = new Client();
        $time_instance = new Time();
        $logged_user_id = $client->logged_user_id();
        $page_name = "";
        if (isset($_REQUEST['page'])){
            $page_name = $_REQUEST['page'];
        }

        if ($logged_user_id && $page_name){
            try {
                $save = $this->assistant->crud->creator("routed_history",array(
                    "user_id" => $logged_user_id,
                    "page" => $page_name,
                    "time" => $time_instance->current_time_stamp(),
                    "active" => 1
                ));
                if ($save){
                    $return_object['status'] = 1;
                }
                else{
                    $return_object['errors'][] = "Routed history not saved";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
        }


        return $return_object;
    }

    public function get_first_entry_date(){
        $result = $this->assistant->crud->retriever("routed_history","date(time) as date","limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_last_entry_date(){
        $result = $this->assistant->crud->retriever("routed_history","date(time) as date","order by time desc limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_history($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $start_date = $requirement['start_date'] ?? '';
        $end_date = $requirement['end_date'] ?? '';
        $user_id = $requirement['user_id'] ?? '';


        $columns = $this->assistant->crud->columns_by_model(new Record\Route\Model\RouteReportView());
        $sql = " left join profiles on profiles.user_id = routed_history.user_id 
        left join admins on admins.user_id = routed_history.user_id 
        left join tags as designation_tag on designation_tag.id = admins.designation  
        where  routed_history.active != :delete ";
        $data = array(
            ":delete" => 2,
        );

        if ($start_date){
            $sql .= " and DATE(routed_history.time)>=:start_date ";
            $data[':start_date'] = $start_date;

        }

        if ($end_date){
            $sql .= " and DATE(routed_history.time)<=:end_date ";
            $data[':end_date'] = $end_date;

        }

        if ($user_id){
            $sql .= " and routed_history.user_id = :user_id ";
            $data[':user_id'] = $user_id;

        }

        $logged_user_type = $this->assistant->client->logged_user_type();
        if ($logged_user_type !== "system_designer"){
            $sql .= "  and routed_history.user_id not like :system_user   ";
            $data[':system_user'] = (new IdInformation())->id_type('system_designer')."%";
        }

        $sql .= " order by routed_history.time desc ";


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("routed_history",$columns,$sql,$data,true);
        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time("",$item['time']);
        }
        $debugger->status = 1;

        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_id ? 0 : 1);
        return $debugger;

    }

    public function total_user(){
        $sql = "
        where routed_history.user_id not like :system_user group by user_id ";
        $data = array(
            ":system_user" => (new IdInformation())->id_type('system_designer')."%"
        );

        return $this->assistant->crud->data_counter("routed_history",$sql,$data);


    }

}
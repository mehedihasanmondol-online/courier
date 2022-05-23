<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 6:41 PM
 */
/** DeleteReason icon will based on id type name   **/
class DeleteReason
{
    public $model;
    public $assistant;

    use \Record\DeleteReason\Model\DeleteReasonTrait;


    public function __construct($connection = null)
    {

        $this->model = new Record\DeleteReason\Model\DeleteReason();
        $this->assistant = new CommonAssistant($connection);

    }

    public function create(){
        return $this->assistant->crud->creator("delete_reasons",$this->assistant->crud->prepare_insert_data($this->model,$this));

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

    public function get_first_entry_date(){
        $result = $this->assistant->crud->retriever("delete_reasons","date(time) as date","limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_last_entry_date(){
        $result = $this->assistant->crud->retriever("delete_reasons","date(time) as date","order by time desc limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_history($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $string_instance = new StringAction();
        $start_date = $requirement['start_date'] ?? '';
        $end_date = $requirement['end_date'] ?? '';
        $user_id = $requirement['user_id'] ?? '';


        $columns = $this->assistant->crud->columns_by_model(new \Record\DeleteReason\Model\DeleteReasonReportView());
        $sql = " left join profiles on profiles.user_id = delete_reasons.user_id 
        left join admins on admins.user_id = delete_reasons.user_id 
        left join tags as designation_tag on designation_tag.id = admins.designation  
        where  delete_reasons.active != :delete ";
        $data = array(
            ":delete" => 2,
        );

        if ($start_date){
            $sql .= " and DATE(delete_reasons.time)>=:start_date ";
            $data[':start_date'] = $start_date;

        }

        if ($end_date){
            $sql .= " and DATE(delete_reasons.time)<=:end_date ";
            $data[':end_date'] = $end_date;

        }

        if ($user_id){
            $sql .= " and delete_reasons.user_id = :user_id ";
            $data[':user_id'] = $user_id;

        }

        $logged_user_type = $this->assistant->client->logged_user_type();
        if ($logged_user_type !== "system_designer"){
            $sql .= "  and delete_reasons.user_id not like :system_user   ";
            $data[':system_user'] = (new IdInformation())->id_type('system_designer')."%";
        }

        $sql .= " order by delete_reasons.time desc ";


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("delete_reasons",$columns,$sql,$data,true);
        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time("",$item['time']);
            $debugger->data[$index]['delete_type'] = $string_instance->readable_text($item['delete_type']);
        }
        $debugger->status = 1;

        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_id ? 0 : 1);
        return $debugger;

    }

    public function add(){
        $debugger_instance = new Debugger();
        try{

            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();
            $this->create();
            $debugger_instance->status = 1;
            $debugger_instance->add_message('Delete reason added');

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'reason' => 'required',
            'description' => 'required',
            'password' => 'required',
            'table_name' => 'required',
            'affected_id' => 'required',
            'delete_type' => 'required',
        ];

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

    public function form_data_collection(){


        $this->reason = $_REQUEST['reason'] ?? $this->reason;
        $this->description = $_REQUEST['description'] ?? $this->description;
        $this->table_name = $_REQUEST['table_name'] ?? $this->table_name;
        $this->affected_id = $_REQUEST['affected_id'] ?? $this->affected_id;
        $this->delete_type = $_REQUEST['delete_type'] ?? $this->delete_type;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->active = 1;
        $this->user_id = $this->assistant->client->logged_user_id();

        return true;
    }

}
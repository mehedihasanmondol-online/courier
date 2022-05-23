<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/10/2021
 * Time: 2:02 PM
 */

class CheckDocument
{
    public $model;
    public $assistant;

    use \App\CheckDocument\Model\CheckDocumentTrait;
    use ActivityActionTrait;

    public $status_type = "";
    public $other_status = 0;

    public $document_type_option_id = 0;
    public $document_type_id = 0;
    public $table_name = "checked_documents";

    public $assigned = 0;
    public function __construct($connection = null)
    {

        $this->model = new App\CheckDocument\Model\CheckDocument();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\CheckDocument\Model\CheckDocumentView());
        $sql = "where document_id = :document_id ";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("checked_documents",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->document_id = $document_id;
        }
        return true;

    }



    public function get_history($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $start_date = $requirement['start_date'] ?? '';
        $end_date = $requirement['end_date'] ?? '';
        $branch_id = $requirement['branch_id'] ?? '';
        $status_type = $requirement['status_type'] ?? '';
        $document_type_id = $requirement['document_type_id'] ?? '';
        $document_type_option_id = $requirement['document_type_option_id'] ?? '';


        $columns = $this->assistant->crud->columns_by_model(new \App\CheckDocument\Model\CheckDocumentReportView());
        $sql = " left join checked_documents on documents.document_id = checked_documents.document_id 
        where  documents.active != :delete ";
        $data = array(
            ":delete" => 2,
        );

        if ($start_date){
            $sql .= " and DATE(documents.time)>=:start_date ";
            $data[':start_date'] = $start_date;

        }

        if ($end_date){
            $sql .= " and DATE(documents.time)<=:end_date ";
            $data[':end_date'] = $end_date;

        }

        if ($branch_id){
            $sql .= " and documents.branch_id = :branch_id ";
            $data[':branch_id'] = $branch_id;

        }

        if ($document_type_id){
            $sql .= " and documents.type = :type ";
            $data[':type'] = $document_type_id;

        }

        if ($document_type_option_id){
            $sql .= " and documents.type_option = :type_option ";
            $data[':type_option'] = $document_type_option_id;

        }


        $status_code = array(
            "pending" => 0,
            "doubtful" => 2,
            "verified" => 1
        );

        if ($status_type){

            $sql .= " and documents.check_status = :check_status ";
            $data[':check_status'] = $status_code[$status_type];

        }

        $sql .= " order by documents.time desc ";

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("documents",$columns,$sql,$data,true);
        $document_types = (new DocumentType($this->assistant->crud->connection))->document_types;
        $array_instance = new ArrayAction();
        foreach ($debugger->data as $index => $item){
            $type_label = "";
            $type_option_label = "";
            $document_type = $array_instance->query_in_array($document_types,array(
                "id" => $item['type']
            ));
            if ($document_type){
                $type_label = $document_type['label'];
                $option = $array_instance->query_in_array($document_type['options'],array(
                    "id" => $item['type_option']
                ));
                if ($option){
                    $type_option_label = $option['label'];
                }
            }
            $debugger->data[$index]['type'] = $type_label;
            $debugger->data[$index]['type_option'] = $type_option_label;
            $debugger->data[$index]['status'] = $item['status'] ?? "Pending";
            $debugger->data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);
        }

        $debugger->status = 1;

        $debugger->add_property("limit", $limit);
        return $debugger;

    }

    public function get_last_update(){
        return $this->assistant->crud->object_vars_by_model(new App\CheckDocument\Model\CheckDocumentView(),$this);
    }

    public function create(){
        return $this->assistant->crud->creator("checked_documents",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }


    public function update(){
        $sql = "where document_id = :document_id";
        return $this->assistant->crud->modifier("checked_documents",$sql,array(
            'updates' => array(
                "status" => $this->status,
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id,
            )
        ));
    }

    public function assign(){
        $result = false;
        if ($this->assigned){
            $result = $this->update();

        }
        else{
            $result = $this->create();
        }
        return $result;
    }

    public function set_document_check_status(){
        $status_digit = 0;
        if ($this->status == 'verified'){
            $status_digit = 1;
        }
        elseif($this->status){
            $status_digit = 2;
        }
        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->update_check_status($this->document_id,$status_digit);
    }

    public function assign_status(){
        $debugger = new Debugger();
        try{
            $validation = $this->form_data_validator();
            if (!$validation->status){
                $debugger->merge_issues_from_other($validation);
                return $debugger;
            }
            $this->update_properties($_REQUEST['document_id'] ?? $this->document_id);
            $this->form_data_collection();


            new MysqlTransaction(function ($transaction) use(&$debugger){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assign();
                $this->set_document_check_status();

                $this->save_activity($this->document_id,"check");
                $debugger->add_property('check_status',$this->status == 'verified' ? 'Verified' : 'Doubtful');
                if (!$debugger->issue_found()){

                    $debugger->add_message('checked');
                    $debugger->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger){/// on error call back
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);
            


        }catch (Exception $exception){
            $debugger->add_message($exception->getMessage());
        }
        return $debugger;
    }

    public function form_data_validator(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'status_type' => 'required',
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

        $this->other_status = $_REQUEST['other_status'] ?? $this->other_status;
        $this->status_type = $_REQUEST['status_type'] ?? $this->status_type;
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->user_id = $this->assistant->client->logged_user_id();
        $this->status = $this->status_type;
        if ($this->status == "other"){
            $this->status = $this->other_status;
            if (!$this->other_status){
                throw new Exception("Reason required");
            }
        }

        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->update_properties($this->document_id);
        $this->document_type_id = $document_instance->type;
        $this->document_type_option_id = $document_instance->type_option;


        return true;
    }


}
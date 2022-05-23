<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 11/2/2021
 * Time: 9:44 AM
 */

class AuditReport
{
    public $assistant;

    public $start_date = "";
    public $end_date = "";
    public $document_type_id = 0;
    public $branch_id = "";
    public $document_type_option_id = 0;
    public $status_type = 0;

    public $branch_ids = array();

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'status_type' => 'required',
            'document_type' => 'required',
            'document_type_option' => 'required',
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

    public function form_data_collection(){

        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->status_type = $_REQUEST['status_type'] ?? $this->status_type;
        $this->document_type_id = $_REQUEST['document_type'] ?? $this->document_type_id;
        $this->document_type_option_id = $_REQUEST['document_type_option'] ?? $this->document_type_option_id;
        $this->branch_id = $_REQUEST['branch_id'] ?? $this->branch_id;
        if ($this->branch_id == 'all'){
            $this->branch_id = "";
        }

        return true;
    }

    public function get_report($export=false){
        $debugger = new Debugger();

        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger->merge_issues_from_other($validation_result);
                return $debugger;
            }

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            $string_instance = new StringAction();
            $array_instance = new ArrayAction();
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_property();
            $company_name = $setting_instance->company_name;
            $report_info = "<h4>$company_name</h4>";
            $report_info_array = array($company_name);

            if ($this->branch_id){
                $branch_instance = new Branch($this->assistant->crud->connection);
                $branch_instance->update_properties($this->branch_id);
                $report_info .= "<p>".$string_instance->readable_text($branch_instance->type).": ".$branch_instance->name;
                $report_info_array[] = $string_instance->readable_text($branch_instance->type).": ".$branch_instance->name;
            }
            else{
                $report_info .= "<p>Branch: All";
                $report_info_array[] = "Branch: All";
            }
            if ($this->status_type){
                $report_info .= "<p>Type: ".$string_instance->readable_text($this->status_type);
                $report_info_array[] = "Branch: ".$string_instance->readable_text($this->status_type);
            }

            if ($this->document_type_id){
                $document_type = $array_instance->query_in_array((new DocumentType($this->assistant->crud->connection))->document_types,array(
                    "id" => $this->document_type_id
                ));
                if ($document_type){
                    $report_info .= "<p>Document type: ".$document_type['name'];
                    $report_info_array[] = "Document type: ".$document_type['name'];
                    $document_type_option = $array_instance->query_in_array($document_type['options'],array(
                        "id" => $this->document_type_option_id
                    ));
                    if ($document_type_option){
                        $report_info .= "<p>Document type option: ".$document_type_option['name'];
                        $report_info_array[] = "Document type option: ".$document_type_option['name'];
                    }

                }

            }

            $report_info .= "<p>Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");
            $report_info_array[] = "Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");



            $debugger->add_property('report_info',$report_info);

            $footer_text = "";
            $profile_instance = new Profile($this->assistant->crud->connection);
            $profile_instance->update_properties($this->assistant->client->logged_user_id());
            $footer_text .= "Generated by ".$profile_instance->name;
            $footer_text .= " - on ".date("M d,Y H:i:s A");
            $debugger->add_property('print_time',$footer_text);


            $debugger->data = (new CheckDocument($this->assistant->crud->connection))->get_history(array(
                "start_date" => $this->start_date,
                "end_date" => $this->end_date,
                "branch_id" => $this->branch_id,
                "status_type" => $this->status_type,
                "document_type_id" => $this->document_type_id,
                "document_type_option_id" => $this->document_type_option_id,
            ))->data;

            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $excel_rows[] = array("simple_row" => "Audit report");
                    foreach ($report_info_array as $line){
                        $excel_rows[] = array("simple_row" => $line);
                    }
                    $excel_rows[] = $debugger->data;

                    try{
                        $result = $excel_file_instance->excel_file_maker_by_group($excel_rows,"Audit report");
                        if ($result->status){
                            $debugger = $result;

                        }

                    }catch (Exception $exception){
                        $debugger->add_error($exception->getMessage());
                    }
                }
                else{
                    $debugger->add_message("Data not found");
                }
            }

            if (!$debugger->issue_found()){
                $debugger->status = 1;
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }
}
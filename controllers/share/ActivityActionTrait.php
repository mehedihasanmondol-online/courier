<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/21/2021
 * Time: 10:49 PM
 */

trait ActivityActionTrait
{

    public function save_activity($document_id,$action){

        $action_key_pair = array(
            "add" => "added",
            "delete" => "deleted",
            "edit" => "edited",
            "check" => "checked",
        );
        $activity_instance = new Activity($this->assistant->crud->connection);
        $document_instance = new Document($this->assistant->crud->connection);
        $type_option_info = $document_instance->document_type_option_info($this->document_type_id,$this->document_type_option_id);
        $document_instance->update_properties($document_id);


        if (!$document_instance->member_id){
            throw new Exception("Document member id not found for activity record");
        }
        $description = $type_option_info->type_name." ".$type_option_info->type_option_name." ".($action_key_pair[$action] ?? $action).". #".$document_instance->member_id;
        if ($action == "payment"){
            $description = "Payment added. #".$document_instance->member_id;
        }
        $activity_instance->user_id = $this->assistant->client->logged_user_id();
        $activity_instance->affected_id = $document_id;
        $activity_instance->description = $description;
        $activity_instance->table_name = $this->table_name;
        $activity_instance->device = $this->assistant->client->logged_user_device();
        $activity_instance->time = $this->assistant->time->current_time_stamp();
        $activity_instance->link = $type_option_info->type_label."/".$type_option_info->type_option_label."/".$document_id;
        $activity_instance->action = $action;
        $activity_instance->create();
    }
}
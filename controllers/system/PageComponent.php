<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 10:43 AM
 */

class PageComponent
{
    public $assistant;

    use DocumentOptionSwitchIdTrait;


    public $first_stage_ids = array();
    public $second_stage_ids = array();
    public $document_component_start_id = 300;

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
    }


    function get_components(){
        $data = array(
            array(
                "name" => "Dashboard",
                "id" => 1,
                "parent_id" => 0,
                "label" => "dashboard"
            ),
            array(
                "name" => "Reset device information",
                "id" => 2,
                "parent_id" => 0,
                "label" => "reset_device_information"
            ),
            array(
                "name" => "Chart of accounts settings",
                "id" => 3,
                "parent_id" => 0,
                "label" => "chart_of_accounts_settings"
            ),


        );

        $document_component_start_id = $this->document_component_start_id;
        $document_types = (new DocumentType($this->assistant->crud->connection,true))->document_types;

        foreach ($document_types as $document_type){
            if ($document_type['options']){

                $switch_available = 0;
                foreach ($document_type['options'] as $option){
                    if ($option['switches']){
                        $data[] = array(
                            "name" => $option['name'],
                            "id" => $document_component_start_id.'2'.$document_type['id'].$option['id'],
                            "parent_id" => $document_component_start_id.'1'.$document_type['id'],
                            "label" => $document_type['label']."_".$option['label']
                        );
                        foreach ($option['switches'] as $switch){
                            $data[] = array(
                                "name" => $switch['name'],
                                "id" => $document_component_start_id.'3'.$document_type['id'].$option['id'].$switch['id'],
                                "parent_id" => $document_component_start_id.'2'.$document_type['id'].$option['id'],
                                "label" => $document_type['label']."_".$option['label']."_".$switch['label']
                            );
                        }
                        $switch_available = 1;
                        $this->second_stage_ids[] = $document_component_start_id.'2'.$document_type['id'].$option['id'];
                    }

                }
                if ($switch_available){
                    $data[] = array(
                        "name" => $document_type['name'],
                        "id" => $document_component_start_id.'1'.$document_type['id'],
                        "parent_id" => 0,
                        "label" => $document_type['label']
                    );
                    $this->first_stage_ids[] = $document_component_start_id.'1'.$document_type['id'];
                }
            }

        }


        return $data;
    }

    function document_action_permissions($document_type_id,$document_type_option_id){
        $array_instance = new ArrayAction();
        $document_action_switches = $this->switches();
        $action_ids = array();
        $action_list = array();
        $permissions = array();
        foreach ($document_action_switches as $switch => $id){
            $action_ids[] = $this->document_component_start_id.'3'.$document_type_id.$document_type_option_id.$id;
            $action_list[] = array(
                "action" => $switch,
                "permission" => 0,
                "id" => $this->document_component_start_id.'3'.$document_type_id.$document_type_option_id.$id
            );
        }

        if ($this->assistant->client->logged_user_type() == "system_designer"){
            $document_type_option = (new Document($this->assistant->crud->connection))->document_type_option_info($document_type_id,$document_type_option_id);
            foreach ($document_type_option->switches as $switch){
                $permissions[$switch['label']] = 1;
            }

        }
        else{
            $access_values = (new Access($this->assistant->crud->connection))->get_access_values($this->assistant->client->logged_user_id(),"permission_part","admin",$action_ids);
            foreach ($access_values as $access){
                $filter = $array_instance->query_in_array($action_list,array(
                    "id" => $access['value']
                ));
                if ($filter and $access['active']){
                    $permissions[$filter['action']] = $access['active'];
                }
            }
        }
        $menus = (new Menu($this->assistant->crud->connection))->menus();
        if ( !(new Menu($this->assistant->crud->connection))->is_link_permitted('invoice/draft',$menus) ){
            $permissions['clone'] = 0;
        }
        if ( !(new Menu($this->assistant->crud->connection))->is_link_permitted('bill/return',$menus) ){
            $permissions['return'] = 0;
        }
        if ( !(new Menu($this->assistant->crud->connection))->is_link_permitted('invoice/challan',$menus) ){
            $permissions['delivery'] = 0;
        }
        if ( !(new Menu($this->assistant->crud->connection))->is_link_permitted('invoice/cancel',$menus) ){
            $permissions['cancel'] = 0;
        }



        return $permissions;
    }
}
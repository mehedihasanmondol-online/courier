<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/10/2021
 * Time: 10:34 AM
 */

class MemberIdMaker
{
    public $generated_id = "";
    public $assistant;
    public $member_id_prefix;
    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);

        $id_information = new IdInformation();
        $this->member_id_prefix = $id_information->member_id_prefix();
    }
    public function create($id_type_name,$user_row_id,$device){

        $last_update_instance = new LastUpdate($this->assistant->crud->connection);
        $last_update_instance->update_properties($id_type_name,"member_id",$user_row_id,$device);
        $next_amount = intval($last_update_instance->value) + 1;
        $last_update_instance->value = $next_amount;

        $prefix = $this->member_id_prefix[$id_type_name] ?? 0;
        if (!$prefix){
            throw new Exception("Member id prefix undefined");
        }

        $member_id = $prefix.$user_row_id.$device.$next_amount;
        $this->generated_id = $member_id;

        $last_update_instance->assign();

    }
}
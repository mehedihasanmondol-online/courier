<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/10/2021
 * Time: 10:34 AM
 */

class IdMaker
{
    public $generated_id = 0;
    public $assistant;
    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
    }
    public function create($id_type_name,$user_row_id,$device,$extra_option=null){
        $id_information = new IdInformation();
        $last_update_instance = new LastUpdate($this->assistant->crud->connection);
        $last_update_instance->update_properties($id_type_name,"user_id",$user_row_id,$device);
        $next_amount = intval($last_update_instance->value) + 1;
        $last_update_instance->value = $next_amount;

        //66 digit id create

        //First part 33 digit

        $id_type_digit_part = $id_information->id_type($id_type_name); /// 3 digit
        $serial_part = str_pad($next_amount,10,0,STR_PAD_LEFT); //10 digit
        $user_id_part = str_pad($user_row_id,10,0,STR_PAD_LEFT); // 10 digit
        $device_part = str_pad($device,10,0,STR_PAD_LEFT); // 10 digit

        // Second part 33 digit
        $second_part_digit = 0;


        if (strlen($extra_option) == 66){
            //get parent id of  extra option
            try{
                $second_part_digit = $id_information->id_info($extra_option,"self");
            }catch (Exception $exception){
                throw new Exception($exception->getMessage());
            }
        }
        elseif ($extra_option){
            $second_part_digit = $extra_option;
        }
        elseif(strlen($extra_option) > 33){
            throw new Exception("Extra Ooption is too long.");
        }
        $option_part = str_pad($second_part_digit,33,0,STR_PAD_LEFT);


        // make id by 2 part combination
        $id = $id_type_digit_part.$serial_part.$user_id_part.$device_part.$option_part;
        $this->generated_id = $id;

        $last_update_instance->assign();

    }
}
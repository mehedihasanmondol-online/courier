<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/18/2021
 * Time: 1:58 PM
 */

trait DocumentOptionSwitchIdTrait
{
    public $list = array();

    function switches(){
        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();
        $document_action_instance->delete = 1;
        $document_action_instance->clone = 2;
        $document_action_instance->edit = 3;
        $document_action_instance->cancel = 4;
        $document_action_instance->return = 5;
        $document_action_instance->change = 6;
        $document_action_instance->check = 7;
        $document_action_instance->delivery = 8;
        $document_action_instance->payment = 9;
        $switches = get_object_vars($document_action_instance);
        unset($switches['total_available_action']);

        return $switches;
    }

    function switch_list(){

        $get_actions = get_object_vars($this);
        $string_instance = new StringAction();
        $switches = $this->switches();
        foreach ($get_actions as $key => $value){
            if ($value){
                $this->list[] = array(
                    "id" => $switches[$key] ?? 0,
                    "name" => $string_instance->readable_text($key),
                    "label" => $key
                );
            }
        }

        return $this->list;
    }


}
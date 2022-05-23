<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/31/2021
 * Time: 9:16 PM
 */

class ItemEnrollment
{
    public $assistant;

    public $items = array();
    public $branch_item_ids = array();
    public $default_unit_ids = array();
    public $item_ids = array();
    public $assigns = array();

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'item_id' => 'array|required',
            "item_id.*" => "required",
            'assign' => 'array|required',
            "assign.*" => "required",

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
        $this->branch_item_ids = $_REQUEST['branch_item_id'] ?? $this->branch_item_ids;
        $this->default_unit_ids = $_REQUEST['default_unit_id'] ?? $this->default_unit_ids;
        $this->item_ids = $_REQUEST['item_id'] ?? $this->item_ids;
        $this->assigns = $_REQUEST['assign'] ?? $this->assigns;
        return true;
    }
    public function prepare_items_data(){
        foreach ($this->item_ids as $index => $item_id){
            $this->items[] = array(
                "item_id" => $item_id,
                "assign" => $this->assigns[$index],
                "default_unit_id" => $this->default_unit_ids[$index],
            );
        }
    }

    public function save_items(){
//        $check_items = (new Item($this->assistant->crud->connection))->get_enrollment_check_items($this->item_ids);
        $branch_item_size_instance = new BranchItemSize($this->assistant->crud->connection);
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);

        $branch_item_instance->branch_id = $this->assistant->client->logged_branch_id();

        foreach ($this->items as $item){
            if ($item['assign']){
                $branch_item_instance->assigned = 1;
            }
            else{
                $branch_item_instance->assigned = 0;
            }

            $branch_item_instance->item_id = $item['item_id'];
            $branch_item_instance->assign();
            $branch_item_size_instance->assign($item['item_id'],$branch_item_instance->branch_id);
        }
    }
    public function multiple_enrollment(){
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

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }
            $this->prepare_items_data();

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                $this->save_items();

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('done');
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }

}
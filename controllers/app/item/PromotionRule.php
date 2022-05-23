<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/17/2021
 * Time: 2:52 PM
 */

class PromotionRule
{
    public $model;
    public $assistant;

    use \App\PromotionRule\Model\PromotionRuleTrait;

    public $bonus_categories = array();
    public $bonus_types = array();
    public $sale_quantities = array();
    public $promotion_rules = array();
    public $amounts = array();
    public $promotion_status = 0;
    public $item_id = "";
    public $start_date = "";
    public $start_time = "";
    public $end_date = "";
    public $end_time = "";
    public $promotion_category = "";

    public $start_date_time = "";
    public $end_date_time = "";

    public $item_default_unit_id = 0;

    public function __construct($connection = null)
    {
        $this->model = new App\PromotionRule\Model\PromotionRule();
        $this->assistant = new CommonAssistant($connection);

    }

    public function get_promotion_rules($item_id){
        $columns = $this->assistant->crud->columns_by_model(new App\PromotionRule\Model\PromotionRuleView());
        $sql = "where item_id = :item_id and active != :delete  ";
        $data = array(
            ":item_id" => $item_id,
            ":delete" => 2,
        );

        $result = $this->assistant->crud->retriever("item_promotion_rules",$columns,$sql,$data,true);
        foreach ($result as $index => $item){
            $result[$index]['sale_quantity'] = $this->assistant->number->amount($item['sale_quantity'],2);
            $result[$index]['amount'] = $this->assistant->number->amount($item['amount'],2);
        }
        return $result;

    }

    public function get_multiple_item_promotion_rules($item_ids){
        $join_ids = $this->assistant->crud->sql_in_maker($item_ids);
        $columns = $this->assistant->crud->columns_by_model(new App\PromotionRule\Model\PromotionRuleView());
        $sql = "where item_id in($join_ids) and active = :active  ";
        $data = array(
            ":active" => 1,
        );


        $result = $this->assistant->crud->retriever("item_promotion_rules",$columns,$sql,$data,true);
        foreach ($result as $index => $item){
            $result[$index]['sale_quantity'] = $this->assistant->number->amount($item['sale_quantity'],2);
            $result[$index]['amount'] = $this->assistant->number->amount($item['amount'],2);
        }

        return $result;
    }


    public function delete_rules($item_id){
        return $this->assistant->crud->modifier("item_promotion_rules","where item_id = :item_id",array(
            "updates" => array(
                "active" => 2
            ),
            "condition_data" => array(
                ":item_id" => $item_id
            )
        ));
    }

    public function promotion_assign(){
        $debugger = new Debugger();
        $status_validator = $this->promotion_status_validator();
        if ($status_validator->status){
            $this->promotion_status_data_collection();
            if ($this->promotion_status){
                $validator = $this->promotion_validator();
                if (!$validator->status){
                    return $validator;
                }

                $item_instance = new Item($this->assistant->crud->connection);
                $this->item_default_unit_id = $item_instance->default_unit_id($this->item_id);
                $this->form_data_collection();
                try{
                    new MysqlTransaction(function ($transaction) use($item_instance,&$debugger){
                        $this->assistant->crud->connection = $transaction->connection;
                        // আগের rule গুলো সব ডিলিট  status দিয়ে দিলাম
                        $this->delete_rules($this->item_id);

                        //নতুন   ‍rules add করলাম
                        $this->add_rules();

                        $item_instance->promotion_update($this->item_id,1,$this->start_date_time,$this->end_date_time,$this->promotion_category);

                        if (!$debugger->issue_found()){
                            $debugger->status = 1;
                            $transaction->status = 1;
                            $debugger->add_message("Promotion updated");
                        }


                    },function ($transaction) use(&$debugger){
                        $debugger->add_error($transaction->error);
                    },$this->assistant->crud->connection);
                }catch (Exception $exception){
                    $debugger->add_error($exception->getMessage());
                }
            }
            else{
                try{
                    $item_instance = new Item($this->assistant->crud->connection);
                    $item_instance->promotion_update($this->item_id,0);
                    $debugger->status = 1;
                    $debugger->add_message("Promotion off");
                }catch (Exception $exception){
                    $debugger->add_error($exception->getMessage());
                }

            }
        }
        else{
            $debugger->merge_issues_from_other($status_validator);
        }
        return $debugger;
    }

    public function promotion_status_validator(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'item_id' => 'required',
            'promotion_status' => 'required',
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


    public function promotion_validator(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'item_id' => 'required',
            'promotion_category' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'promotion_status' => 'required',
            'bonus_category' => 'array',
            'bonus_category.*' => 'required',
            'bonus_type' => 'array',
            'bonus_type.*' => 'required',
            'sale_quantity' => 'array',
            'amount' => 'array',
            'sale_quantity.*' => 'required|numeric|positive_number|greater_than:0',
            'amount.*' => 'required|numeric|positive_number|greater_than:0',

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

        $this->bonus_categories = $_REQUEST['bonus_category'] ?? $this->bonus_categories;
        $this->bonus_types = $_REQUEST['bonus_type'] ?? $this->bonus_types;
        $this->sale_quantities = $_REQUEST['sale_quantity'] ?? $this->sale_quantities;
        $this->amounts = $_REQUEST['amount'] ?? $this->amounts;
        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->start_time = $_REQUEST['start_time'] ?? $this->start_time;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->end_time = $_REQUEST['end_time'] ?? $this->end_time;
        $this->promotion_category = $_REQUEST['promotion_category'] ?? $this->promotion_category;

        $this->start_date_time = $this->start_date." ".$this->start_time.":01";
        $this->end_date_time = $this->end_date." ".$this->end_time.":01";
        $this->time = $this->assistant->time->current_time_stamp();

        $this->promotion_rules = array();

        foreach ($this->bonus_categories as $index => $category){
            $this->promotion_rules[] = array(
                "bonus_category" => $category,
                "bonus_type" => $this->bonus_types[$index],
                "sale_quantity" => $this->sale_quantities[$index],
                "amount" => $this->amounts[$index],
                "unit_id" => $this->item_default_unit_id,
                "item_id" => $this->item_id,
                "active" => 1,
                "time" => $this->time,
            );
        }


        return true;
    }
    public function add_rules(){
        foreach ($this->promotion_rules as $rule){
            $this->assistant->crud->creator("item_promotion_rules",$rule);
        }
        return true;
    }
    public function promotion_status_data_collection(){
        $this->promotion_status = $_REQUEST['promotion_status'] ?? $this->promotion_status;
        $this->item_id = $_REQUEST['item_id'] ?? $this->item_id;


        return true;
    }

}
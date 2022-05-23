<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 11/1/2021
 * Time: 10:43 AM
 */

class PosOrder
{
    public $assistant;

    public $date = "";
    public $note = "";
    public $bank_id = "";
    public $transaction_number = "";
    public $reconciliation_payment = "";
    public $receiver_id = "";
    public $document_id = "";
    public $amount = 0;
    public $items = array();

    public function __construct($connection = null)
    {

        $this->assistant = new CommonAssistant($connection);
    }

    public function form_data_validator($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'receiver_id' => 'required',
            'bank_id' => 'required',

            //// sale items
            'branch_item_id' => 'array|required',
            "branch_item_id.*" => "required",
            "rate" => "array",
            "rate.*" => "required|numeric|positive_number",
            "quantity" => "array",
            "quantity.*" => "required|numeric|positive_number",

            "item_unit" => "array",
            "item_unit.*" => "required",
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
        $this->date = $_REQUEST['date'] ?? $this->date;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->bank_id = $_REQUEST['bank_id'] ?? $this->bank_id;
        $this->receiver_id = $_REQUEST['receiver_id'] ?? $this->receiver_id;
        $this->transaction_number = $_REQUEST['transaction_number'] ?? $this->transaction_number;
        $this->reconciliation_payment = 0;
        $this->reconciliation_payment = $_REQUEST['bank_reconciliation'] ?? $this->reconciliation_payment;



        return true;
    }

    public function add_sale(){
        $_REQUEST['note'] = 'From pos';
        $_REQUEST['issue_date'] = date("Y-m-d");
        $_REQUEST['sale_person'] = $this->assistant->client->logged_user_id();
        $sale_instance = new Sale($this->assistant->crud->connection);

        $result = $sale_instance->add();
        $this->document_id = $sale_instance->document_id;
        $this->amount = $sale_instance->net_payable_amount;
        $this->items = $sale_instance->items;
        return $result;
    }

    public function add_payment(){
        $_REQUEST['note'] = $this->note;
        $_REQUEST['document_id'] = $this->document_id;
        $_REQUEST['amount'] = $this->amount;
        return (new Payment($this->assistant->crud->connection))->add();

    }

    public function add_delivery(){
        $logged_branch_id = $this->assistant->client->logged_branch_id();
        $sale_items = (new SaleItem($this->assistant->crud->connection))->get_copy_sale_items($this->document_id);
        foreach ($sale_items as $item){
            $_REQUEST[$item['branch_item_id'].'_stock_out_center'][] = $logged_branch_id;
            $_REQUEST[$item['branch_item_id'].'_stock_out_quantity'][] = $item['quantity'] + $item['bonus_quantity'];
            $_REQUEST[$item['branch_item_id'].'_stock_out_select'] = true;
        }

        $delivery_instance = new SaleCustomization($this->assistant->crud->connection);
        return $delivery_instance->invoice_customization();
    }

    public function add(){
        $debugger = new Debugger();

        try{
            $validation = $this->form_data_validator();
            if (!$validation->status){
                $debugger->merge_issues_from_other($validation);
            }
            else{
                $this->form_data_collection();

                new MysqlTransaction(function ($transaction) use(&$debugger){

                    $sale = $this->add_sale();
                    if ($sale->status){
                        $debugger->data = $sale->data;

                        $payment = $this->add_payment();

                        if (!$payment->status){
                            $debugger->merge_issues_from_other($payment);
                        }
                        else{
                            $delivery = $this->add_delivery();
                            if (!$delivery->status){
                                $debugger->merge_issues_from_other($delivery);
                            }
                            else{
                                $delivery->add_property('stock_updates',$delivery->stock_updates);
                            }

                            $_REQUEST['value'] = $this->bank_id;
                            $_REQUEST['type'] = 'software_payment_method';

                            $setting_update = (new Setting($this->assistant->crud->connection))->update_from_request(true);
                            if (!$setting_update->status){
                                $debugger->merge_issues_from_other($setting_update);
                            }
                        }
                    }
                    else{
                        $debugger->merge_issues_from_other($sale);
                    }

                    if (!$debugger->issue_found()){
                        $debugger->status = 1;
                        $transaction->status = 1;
                        $debugger->add_message('Order done');
                    }


                },function ($transaction) use(&$debugger){
                    $debugger->add_error($transaction->error);
                },$this->assistant->crud->connection);

            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }
}
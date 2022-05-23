<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/16/2021
 * Time: 8:44 AM
 */

class StockInStatusUpdate extends StockIn
{
    public $status = 0;


    public function insert_rate_in_request_items(){
        $array_instance = new ArrayAction();
        $items = (new StockInItem($this->assistant->crud->connection))->get_requisition_items($this->document_id);
        $branch_item_ids = $_REQUEST['branch_item_id'] ?? $this->branch_item_ids;

        foreach ($branch_item_ids as $index => $branch_item_id){
            $filter = $array_instance->query_in_array($items,array(
                "branch_item_id" => $branch_item_id
            ));
            if (!$filter){
                throw new Exception("Item info not found");
            }
            else{
                $_REQUEST['rate'][$index] = $filter['rate'];
            }
        }
    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
            'status' => 'required',

            //// StockIn items

            'branch_item_id' => 'array|required',
            "branch_item_id.*" => "required",
            "quantity" => "array",
            "quantity.*" => "required|numeric|positive_number",

            "item_unit" => "array",
            "item_unit.*" => "required",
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
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->status = $_REQUEST['status'] ?? $this->status;

        $this->total_transport_cost = 0;
        $this->total_labor_cost = 0;
        return true;
    }

    public function update_requisition_status(){
        $document_instance = new Document($this->assistant->crud->connection);
        $status = 2;
        if ($this->status){
            $status = 1;
        }

        $document_instance->update_requisition_status($this->document_id,$status);
        $document_instance->update_requisition_status($this->receive_document_id,$status);
    }
    public function update_delivered_quantity(){
        $stock_in_item_instance = new StockInItem($this->assistant->crud->connection);

        foreach ($this->items as $item){
            $stock_in_item_instance->update_delivered_quantity($item['branch_item_id'],$this->document_id,$item['quantity'],$item['unit_id']);
        }
    }


    public function update(){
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
            $this->insert_rate_in_request_items();
            $this->form_item_data_collection();
            $this->calculation();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            $this->update_properties($this->document_id);


            $document_instance = new Document($this->assistant->crud->connection);
            $document_instance->update_properties($this->document_id);

            if ($document_instance->requisition_status){
                $debugger_instance->add_message('Status has been changed');
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                if ($this->status){
                    /// save financial accounts entries
                    $generate_accounts = $this->generate_financial_accounts();
                    if (!$generate_accounts->status){
                        $debugger_instance->merge_issues_from_other($generate_accounts);
                    }

                    /// save stock accounts entries
                    $generate_accounts = $this->generate_stock_accounts();
                    if (!$generate_accounts->status){
                        $debugger_instance->merge_issues_from_other($generate_accounts);
                    }

                    /// save receive financial accounts entries
                    $generate_accounts = $this->generate_receive_financial_accounts();
                    if (!$generate_accounts->status){
                        $debugger_instance->merge_issues_from_other($generate_accounts);
                    }

                    /// save receive stock accounts entries
                    $generate_accounts = $this->generate_receive_stock_accounts();
                    if (!$generate_accounts->status){
                        $debugger_instance->merge_issues_from_other($generate_accounts);
                    }

                    $this->update_delivered_quantity();
                }


                $this->update_requisition_status();

                $this->save_activity($this->document_id,"add");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_property('stock_updates',(new BranchItem($this->assistant->crud->connection))->get_stocks($this->branch_item_ids));

                    $debugger_instance->add_property('requisition_status',$this->status ? 1 : 2);
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){

            $debugger_instance->data = $this->get_basic($this->document_id);
        }

        return $debugger_instance;
    }
}
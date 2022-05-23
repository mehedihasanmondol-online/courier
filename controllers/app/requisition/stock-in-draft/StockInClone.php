<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/17/2021
 * Time: 8:06 AM
 */

class StockInClone
{
    public $assistant;

    public $sale_document_id = '';
    public $receiver_id = '';
    public $branch_id = '';
    public $document_id = '';



    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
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
        $this->sale_document_id = $_REQUEST['document_id'] ?? $this->sale_document_id;
        $document_instance = new Document($this->assistant->crud->connection);
        $document_instance->update_properties($this->sale_document_id);
        $this->receiver_id = $document_instance->receiver_id;
        $this->branch_id = $document_instance->branch_id;

        return true;
    }

    public function draft_to_stock_in(){
        $debugger_instance = new Debugger();
        try{
            $validation = $this->form_data_validation();
            if (!$validation->status){
                $debugger_instance->merge_issues_from_other($validation);
                return $debugger_instance;
            }

            $this->document_id = $_REQUEST['document_id'] ?? '';

            $document_instance = new Document($this->assistant->crud->connection);
            $document_instance->update_properties($this->document_id);
            if ($document_instance->active == 2){
                $debugger_instance->add_message("Draft deleted");
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance,$document_instance){

                $this->assistant->crud->connection = $transaction->connection;
                $sale_instance = new StockIn($this->assistant->crud->connection);
                $support_image_instance = new SupportImage($this->assistant->crud->connection);
                $sale_save = $sale_instance->add();
                if (!$sale_save->status){
                    $debugger_instance->merge_issues_from_other($sale_save);
                }
                else{
                    $sale_draft_instance = new StockInDraft($this->assistant->crud->connection);
                    $delete = $sale_draft_instance->delete($this->document_id);
                    if (!$delete->status){
                        $debugger_instance->merge_issues_from_other($delete);
                    }
                }

                $support_image_instance->change_support_id($this->document_id,$sale_save->document_id);

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message('Saved to stock in');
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
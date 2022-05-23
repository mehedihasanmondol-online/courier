<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/17/2021
 * Time: 8:37 AM
 */

class SaleDraftClone
{
    public $model;
    public $assistant;

    use \App\Sale\Model\SaleTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 21;
    public $document_type_id = 1;
    public $sale_document_id = "";
    public $branch_id = "";
    public $receiver_id = "";
    public $table_name = "invoice_draft_sales";


    public function __construct($connection = null)
    {
        $this->model = new App\SaleDraft\Model\SaleDraft();
        $this->assistant = new CommonAssistant($connection);

    }


    
    public function create(){
        //save undelivered draft
        $this->assistant->crud->creator("invoice_draft_sales",$this->assistant->crud->prepare_insert_data($this->model,$this));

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


    public function copy_sale_table(){
        $sale_instance = new Sale($this->assistant->crud->connection);
        $sale_instance->update_properties($this->sale_document_id);
        foreach (get_object_vars(new \App\SaleDraft\Model\SaleDraftCopyView()) as $key => $value){
            if ($value){
                $this->$key = $sale_instance->$key;
            }
        }
        $this->create();

    }


    public function copy_sale_items_table(){
        $sale_draft_item_instance = new SaleDraftItem($this->assistant->crud->connection);
        $sale_item_instance = new SaleItem($this->assistant->crud->connection);
        $sale_items = $sale_item_instance->get_copy_sale_items($this->sale_document_id);
        $sale_draft_item_instance->document_id = $this->document_id;
        foreach ($sale_items as $item){
            foreach (get_object_vars(new \App\SaleDraftItem\Model\SaleDraftCopyItemView()) as $key => $value){
                if ($value and ($item[$key] ?? '')){
                    $sale_draft_item_instance->$key = $item[$key];
                }
            }
            $sale_draft_item_instance->create();
        }

    }

    public function copy_coordinator_table(){
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $coordinators = $coordinator_instance->get_coordinators($this->sale_document_id);

        $coordinator_instance->document_id = $this->document_id;
        foreach ($coordinators as $item){
            foreach (get_object_vars(new \App\Coordinator\Model\CoordinatorView()) as $key => $value){
                if ($value and ($item[$key] ?? '')){
                    $coordinator_instance->$key = $item[$key];
                }
            }
            $coordinator_instance->create();
        }

    }

    public function copy_support_image_table(){
        $file_instance = new FileAction();
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $support_images = $support_image_instance->get_images($this->sale_document_id);

        $support_image_instance->support_id = $this->document_id;
        $support_image_instance->active = 1;
        $support_image_instance->time = $this->assistant->time->current_time_stamp();
        foreach ($support_images as $item){
            foreach (get_object_vars(new \Record\SupportImage\Model\SupportImageView()) as $key => $value){
                if ($value and ($item[$key] ?? '')){
                    if ($key == "image"){
                        $item[$key] = $file_instance->file_copier($item[$key],$this->document_id);
                    }
                    $support_image_instance->$key = $item[$key];
                }
            }
            $support_image_instance->create();
        }

    }

    public function add(){
        $debugger_instance = new Debugger();
        try{
            $validation = $this->form_data_validation();
            if (!$validation->status){
                $debugger_instance->merge_issues_from_other($validation);
                return $debugger_instance;
            }
            $this->form_data_collection();

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;
                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->branch_id,$this->receiver_id);
                $this->document_id = $document_info->document_id;

                /// save information
                $this->copy_sale_table();
                $this->copy_sale_items_table();
                $this->copy_coordinator_table();
                $this->copy_support_image_table();

                $this->save_activity($this->document_id,"add");
                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message('Saved in draft');
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);
        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }


        return $debugger_instance;

    }


    public function draft_to_sale(){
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
                $sale_instance = new Sale($this->assistant->crud->connection);
                $support_image_instance = new SupportImage($this->assistant->crud->connection);
                $sale_save = $sale_instance->add();
                if (!$sale_save->status){
                    $debugger_instance->merge_issues_from_other($sale_save);
                }
                else{
                    $sale_draft_instance = new SaleDraft($this->assistant->crud->connection);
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
                    $debugger_instance->add_message('Saved to sale');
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
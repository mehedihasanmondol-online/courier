<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/22/2021
 * Time: 2:03 PM
 */

class DocumentElementsInAccounts
{
    public $model;
    public $assistant;

    use \App\DocumentElementsInAccounts\Model\DocumentElementsInAccountsTrait;

    public $request_list = array();
    public $element_ids = array();
    public function __construct($connection=null)
    {
        $this->model = new App\DocumentElementsInAccounts\Model\DocumentElementsInAccounts();
        $this->assistant = new CommonAssistant($connection);
    }



    public function clear_document_element_maps($business_type_id){
        $sql = "where business_type_id = :business_type_id  ";
        return $this->assistant->crud->deleter("document_elements_in_accounts",$sql,array(
            ":business_type_id" => $business_type_id,
        ));

    }

    public function create(){
        return $this->assistant->crud->creator("document_elements_in_accounts",$this->assistant->crud->prepare_insert_data($this->model,$this));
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

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                $this->clear_document_element_maps($this->business_type_id);

                foreach ($this->request_list as $item){
                    $this->document_element_id = $item['element_id'];
                    $this->accounts_id = $item['account_id'];
                    $this->document_type_option_id = $item['type_option_id'];
                    $this->transaction_type = $item['transaction_type'];
                    $this->transaction_method = $item['transaction_method'];
                    $this->account_selection_type = $item['account_selection_type'];
                    $this->create();
                }

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message("Updated");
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


    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_element_ids' => 'array',
            'document_element_ids.*' => 'required',
            'business_type_id' => 'required',
        ];
        $validation = $validation_instance->validate($rules);
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){

        $this->element_ids = $_REQUEST['document_element_ids'] ?? $this->element_ids;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;

        $document_elements = (new DocumentType())->get_document_elements();
        $array_instance = new ArrayAction();
        foreach ($this->element_ids as $index => $element_id){
            $account_ids = $_REQUEST[$element_id.'_account_ids'] ?? array();
            $transaction_types = $_REQUEST[$element_id.'_transaction_types'] ?? array();
            $transaction_methods = $_REQUEST[$element_id.'_transaction_methods'] ?? array();
            $account_selection_types = $_REQUEST[$element_id.'_account_selection_types'] ?? array();
            foreach ($account_ids as $a_index => $account_id){
                $account_id = $account_ids[$a_index] ?? 0;
                $transaction_type = $transaction_types[$a_index] ?? 0;
                $transaction_method = $transaction_methods[$a_index] ?? 0;
                $account_selection_type = $account_selection_types[$a_index] ?? 0;
                if ($account_id and $transaction_type and $transaction_method and $account_selection_type){
                    $filter = $array_instance->query_in_array($document_elements,array(
                        "id" => $element_id
                    ));

                    $this->request_list[] = array(
                        "element_id" => $element_id,
                        "account_id" => $account_id,
                        "transaction_type" => $transaction_type,
                        "transaction_method" => $transaction_method,
                        "account_selection_type" => $account_selection_type,
                        "type_option_id" => $filter['parent_id'] ?? 0,
                    );
                }

            }

        }

        return true;
    }

    public function get_document_element_maps($business_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementsInAccounts\Model\DocumentElementsInAccountsView());
        $sql = "
        where document_elements_in_accounts.business_type_id = :business_type_id  
         ";
        $data = array(
            ":business_type_id" => $business_type_id,
        );

        return $this->assistant->crud->retriever("document_elements_in_accounts",$columns,$sql,$data,true);

    }

    public function get_element_maps($business_type_id,$document_type_option_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementsInAccounts\Model\DocumentElementsInAccountsView());
        $sql = "
        where document_elements_in_accounts.business_type_id = :business_type_id and document_elements_in_accounts.document_type_option_id = :document_type_option_id ";
        $data = array(
            ":business_type_id" => $business_type_id,
            ":document_type_option_id" => $document_type_option_id
        );
        return $this->assistant->crud->retriever("document_elements_in_accounts",$columns,$sql,$data,true);

    }

    public function get_element_account_id($element_id,$element_maps){
        $array_instance = new ArrayAction();
        $result = 0;
        $filter = $array_instance->query_in_array($element_maps,array(
            "document_element_id" => $element_id
        ));
        if ($filter){
            $result = $filter['accounts_id'];
        }
        return $result;
    }
    public function get_account_id($business_type_id,$document_type_option_id,$document_element_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementsInAccounts\Model\DocumentElementsInAccountsView());
        $sql = "where business_type_id = :business_type_id and document_type_option_id = :document_type_option_id and document_element_id = :document_element_id and 
         generated_by = :generated_by";
        $data = array(
            ":business_type_id" => $business_type_id,
            ":document_type_option_id" => $document_type_option_id,
            ":document_element_id" => $document_element_id,
            ":generated_by" => 'manual',
        );

        $result = $this->assistant->crud->retriever("document_elements_in_accounts",$columns,$sql,$data);
        return $result['accounts_id'] ?? 0;
    }


}
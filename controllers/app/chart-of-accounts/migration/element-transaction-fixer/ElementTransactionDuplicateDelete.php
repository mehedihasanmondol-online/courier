<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/18/2022
 * Time: 8:57 AM
 */

class ElementTransactionDuplicateDelete
{
    public $assistant;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    public function execute(){
        $debugger = new Debugger();
        $file_execution_status_instance = new FileExecutionStatus($this->assistant->crud->connection);

        try{
            $document_element_transaction_instance = new DocumentElementTransaction($this->assistant->crud->connection);

            $last_sl = 0;

            while (true) {
                $continue = 1;
                new MysqlTransaction(function ($transaction) use (&$debugger, &$last_sl, &$continue,$document_element_transaction_instance) {

                    $offset = $last_sl;

                    $document_element_transaction_instance->get_transaction_for_duplicate_remove($offset);

                    if (!$document_element_transaction_instance->assigned) {
                        $continue = 0;
                    } else {
                        $last_sl = $document_element_transaction_instance->id;
                    }

                    if ($document_element_transaction_instance->assigned){
                        /// check duplicate element transaction
                        while (true){
                            $duplicate = $document_element_transaction_instance->get_duplicate(
                                $document_element_transaction_instance->branch_id,
                                $document_element_transaction_instance->document_id,
                                $document_element_transaction_instance->document_type_option_id,
                                $document_element_transaction_instance->business_category_type,
                                $document_element_transaction_instance->document_element_id,
                                $document_element_transaction_instance->secondary_alternate_account_id,
                                $document_element_transaction_instance->source,
                                $document_element_transaction_instance->advance_source,
                                $document_element_transaction_instance->amount,
                                $document_element_transaction_instance->description,
                                $document_element_transaction_instance->subjective_amount,
                                $document_element_transaction_instance->time,
                                $document_element_transaction_instance->tag,
                                $document_element_transaction_instance->id
                            );

                            if ($duplicate){
                                $this->assistant->crud->deleter("document_element_transactions","where id = :id ",array(
                                    ":id" => $duplicate['id']
                                ));
                            }
                            else{
                                break;
                            }
                        }

                    }

                    if (!$debugger->issue_found()){
                        $transaction->status = 1;
                    }

                }, function ($transaction) use (&$debugger) { /// on error call back
                    $debugger->add_error($transaction->error);
                }, $this->assistant->crud->connection);

                if ($debugger->issue_found()) {
                    $continue = 0;
                }

                if (!$continue) {
                    break;
                }
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message('Element transaction duplicate delete by migration');

            //// if file execution done then create status for confirmation
            $file_execution_status_instance->type = "element_transaction_duplicate_delete_by_migration";
            $file_execution_status_instance->time =  $this->assistant->time->current_time_stamp();
            $file_execution_status_instance->response =  json_encode($debugger->conclusion());
            $file_execution_status_instance->create();
        }

        return $debugger;
    }

}
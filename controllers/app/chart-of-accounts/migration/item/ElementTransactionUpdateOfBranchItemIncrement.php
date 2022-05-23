<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/18/2022
 * Time: 8:57 AM
 */

class ElementTransactionUpdateOfBranchItemIncrement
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
            $unit_instance = new Unit($this->assistant->crud->connection);
            $branch_item_instance = new BranchItem($this->assistant->crud->connection);

            $document_element_transaction_instance = new DocumentElementTransaction($this->assistant->crud->connection);
            $increment_instance = new BranchItemIncrement($this->assistant->crud->connection);
            $document_base_stock_instance = new DocumentBaseStock($this->assistant->crud->connection);
            $limit = 100;
            $last_sl = 0;

            while (true) {
                $continue = 1;
                new MysqlTransaction(function ($transaction) use (&$debugger, &$last_sl, $limit, &$continue, $increment_instance,$document_element_transaction_instance,$unit_instance,$branch_item_instance,$document_base_stock_instance) {

                    $offset = $last_sl;

                    $items = $increment_instance->get_increments(array(

                    ),$limit,$offset);

                    if (!$items) {
                        $continue = 0;
                    } else {
                        $last_sl += $limit;
                    }


                    foreach ($items as $item){
                        $branch_item_instance->update_properties_by_branch_item_id($item['branch_item_id']);
                        $flat_rate = $unit_instance->item_unit_price($item['rate'],$item['unit_id'],"default",$unit_instance->get_units($branch_item_instance->item_id),$branch_item_instance->default_unit_id);

                        /// update document element transaction
                        $document_element_transaction_instance->update_properties($item['document_id'],'stock',$item['flat_quantity'],$item['branch_item_id'],$item['branch_item_id']);
                        if ($document_element_transaction_instance->assigned){
                            $document_element_transaction_instance->update_subjective_amount($document_element_transaction_instance->id,$flat_rate);

                            /// finance entry if not available
                            $document_element_transaction_instance->update_properties($item['document_id'],'finance',$this->assistant->number->amount($item['rate'] * $item['quantity'],2),$item['branch_item_id'],$item['branch_item_id']);
                            if (!$document_element_transaction_instance->assigned){
                                $document_element_transaction_instance->subjective_amount = 0;
                                $document_element_transaction_instance->document_element_id = 58;

                                $document_element_transaction_instance->create();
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
            $debugger->add_message('Element transaction update of branch item increment done');

            //// if file execution done then create status for confirmation
            $file_execution_status_instance->type = "element_transaction_update_of_item_increment";
            $file_execution_status_instance->time =  $this->assistant->time->current_time_stamp();
            $file_execution_status_instance->response =  json_encode($debugger->conclusion());
            $file_execution_status_instance->create();
        }

        return $debugger;
    }

}
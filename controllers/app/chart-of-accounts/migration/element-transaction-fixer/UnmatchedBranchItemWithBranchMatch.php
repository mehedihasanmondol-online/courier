<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/18/2022
 * Time: 8:57 AM
 */

class UnmatchedBranchItemWithBranchMatch
{
    public $assistant;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    public function execute(){
        $debugger = new Debugger();
        $file_execution_status_instance = new FileExecutionStatus($this->assistant->crud->connection);
        $id_information_instance = new IdInformation();
        try{
            $document_element_transaction_instance = new DocumentElementTransaction($this->assistant->crud->connection);

            $last_sl = 0;

            while (true) {
                $continue = 1;
                new MysqlTransaction(function ($transaction) use (&$debugger, &$last_sl, &$continue,$id_information_instance) {

                    $offset = $last_sl;

                    $element_transaction = $this->assistant->crud->retriever("document_element_transactions",
                        "document_id,branch_id,source,id",
                        "where id > :last_id and source like :source limit 1",array(
                            ":last_id" => $offset,
                            ":source" => $id_information_instance->id_type("branch_item")."%",
                        ));


                    if (!$element_transaction) {
                        $continue = 0;
                    } else {
                        $last_sl = $element_transaction['id'];
                    }

                    if ($element_transaction){
                        /// check branch and branch_item_id matched transaction
                        $branch_item_exist = $this->assistant->crud->retriever("branch_items",
                            "branch_id,branch_item_id,id",
                            "where branch_id = :branch_id and branch_item_id = :branch_item_id limit 1",array(
                                ":branch_id" => $element_transaction['branch_id'],
                                ":branch_item_id" => $element_transaction['source'],

                            ));
                        
                        if (!$branch_item_exist){
                            $get_branch_item = $this->assistant->crud->retriever("branch_items",
                                "branch_id,branch_item_id,id",
                                "where branch_id = :branch_id and item_id = :item_id limit 1",array(
                                    ":branch_id" => $element_transaction['branch_id'],
                                    ":item_id" => $id_information_instance->number_to_id($id_information_instance->id_info($element_transaction['source'],"option")),

                                ));

                            if ($get_branch_item){
                                $this->assistant->crud->modifier("document_element_transactions",
                                    "where id = :id",array(
                                        "updates" => array(
                                            "source" => $get_branch_item['branch_item_id']
                                        ),
                                        "condition_data" => array(
                                            ":id" => $element_transaction['id']
                                        )
                                    ));
                            }
                            else{
                                $debugger->add_error("Branch item not assign of item id ".$id_information_instance->number_to_id($id_information_instance->id_info($element_transaction['source'],"option"))." And Transaction id ".$element_transaction['id']);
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
            $debugger->add_message('Unmatched Branch item fix');

            //// if file execution done then create status for confirmation
            $file_execution_status_instance->type = "unmatched_branch_item_fix";
            $file_execution_status_instance->time =  $this->assistant->time->current_time_stamp();
            $file_execution_status_instance->response =  json_encode($debugger->conclusion());
            $file_execution_status_instance->create();
        }

        return $debugger;
    }

}
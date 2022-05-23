<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/20/2021
 * Time: 8:31 AM
 */

class AccountsDeleteAdjustment
{
    public $document_id;
    public $branch_id;
    public $document_type_option_id;
    public $assistant;

    public function __construct($connection = null, $document_id, $branch_id,$document_type_option_id)
    {
        $this->branch_id = $branch_id;
        $this->document_id = $document_id;
        $this->document_type_option_id = $document_type_option_id;
        $this->assistant = new CommonAssistant($connection);
    }

    public function reverse_adjustment(){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $document_element_transactions = (new DocumentElementTransaction($this->assistant->crud->connection))->get_transactions_by_document($this->document_id);

        $settings = new Setting($this->assistant->crud->connection);
        $settings->update_property();

        foreach (array("stock","finance") as $type){
            $transactions = $array_instance->query_in_array($document_element_transactions,array(
                "business_category_type" => $type
            ),true);
            $business_type_id = $type == 'stock' ? $settings->stock_business_type_id : $settings->business_type_id;
            $accounts_manager = new AccountsManager($this->assistant->crud->connection,$this->document_id,$business_type_id,$this->branch_id,$this->document_type_option_id);
            foreach ($transactions as $transaction){
                $accounts_manager->add_registry($transaction['document_element_id'],
                    $transaction['user_id'],$transaction['service_id'],
                    $this->assistant->number->negative_number($transaction['amount']),
                    "Delete ".$transaction['description'],
                    $transaction['additional_service_id'],$transaction['connector_id'],
                    $transaction['subjective_amount'],
                    $transaction['secondary_alternate_account_id'],
                    $transaction['tag']);
            }

            $generate = $accounts_manager->execute();
            if (!$generate->status){
                $debugger->merge_issues_from_other($generate);
            }

        }
        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;

    }

    public function execute(){
        $debugger = new Debugger();
        new MysqlTransaction(function ($transaction) use(&$debugger){
            $result = $this->reverse_adjustment();
            if (!$result->status){
                $debugger->merge_issues_from_other($result);
            }

            if (!$debugger->issue_found()){
                /// if any exception not fire
                $transaction->status = 1;
                $debugger->status = 1;
            }

        },function ($transaction) use(&$debugger){
            $debugger->add_error($transaction->error);
            $debugger->status = 0;
        },$this->assistant->crud->connection);

        return $debugger;
    }
}
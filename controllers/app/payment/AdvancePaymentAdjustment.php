<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:23 AM
 */

class AdvancePaymentAdjustment
{
    private $model;
    public $assistant;

    use \App\AdvancePaymentAdjustment\Model\AdvancePaymentAdjustmentTrait;
    use ActivityActionTrait;
    

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\AdvancePaymentAdjustment\Model\AdvancePaymentAdjustment();

    }
    

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AdvancePaymentAdjustment\Model\AdvancePaymentAdjustmentView());
        $sql = "
        where advance_payment_adjustments.document_id = :document_id ";
        $result = $this->assistant->crud->retriever("advance_payment_adjustments",$columns,$sql,array(
            ":document_id" => $document_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;
    }

    public function get_remain_adjustments($receipt_document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AdvancePaymentAdjustment\Model\AdvancePaymentAdjustmentView());
        $sql = "left join payments on payments.document_id = advance_payment_adjustments.document_id 
        where payments.document_id_of = :document_id and advance_payment_adjustments.remain_amount > :zero ";
        return $this->assistant->crud->retriever("advance_payment_adjustments",$columns,$sql,array(
            ":document_id" => $receipt_document_id,
            ":zero" => 0,
        ),true);

    }




    public function create(){
        //save AdvancePaymentAdjustment
        return $this->assistant->crud->creator("advance_payment_adjustments",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }


    public function update_status($document_id,$status){
        return $this->assistant->crud->modifier("advance_payment_adjustments","where document_id = :document_id",array(
            "updates" => array(
                "active" => $status
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
    }

    public function update_remain($document_id,$amount,$status){
        return $this->assistant->crud->modifier("advance_payment_adjustments","where document_id = :document_id",array(
            "updates" => array(
                "active" => $status,
                "remain_amount" => $amount,
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
    }

    public function payments_adjustment($document_id){
        $debugger = new Debugger();

        try{
            $remain_adjustments = $this->get_remain_adjustments($document_id);
            new MysqlTransaction(function ($transaction) use($document_id,&$debugger,$remain_adjustments){
                $this->assistant->crud->connection = $transaction->connection;
                foreach ($remain_adjustments as $item){
                    $adjustment = $this->sale_bill_payment_by_balance($item['document_id']);
                    if (!$adjustment->status){
                        $debugger->merge_issues_from_other($adjustment);
                    }
                }

                if (!$debugger->issue_found()){
                    $transaction->status = 1;
                    $debugger->status = 1;
                    $debugger->add_message("Adjustment done");
                }

            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }

    public function sale_bill_payment_by_balance($payment_document_id){
        $debugger_instance = new Debugger();
        $array_instance = new ArrayAction();

        try{
            $payment_instance = new Payment($this->assistant->crud->connection);
            $payment_instance->accounts_entry_switch = 0;
            $payment_instance->update_properties($payment_document_id);

            $auto_payment_instance = new AutoPayment($this->assistant->crud->connection);


            $document_instance = new Document($this->assistant->crud->connection);
            $document_instance->update_properties($payment_instance->document_id_of);

            $advance_payment_instance = new AdvancePaymentAdjustment($this->assistant->crud->connection);
            $advance_payment_instance->update_properties($payment_document_id);

            $adjustment_amount = $this->assistant->number->amount($advance_payment_instance->remain_amount);

            if ($adjustment_amount > 0){
                if ($document_instance->type_option == 29){ /// collection from customer
                    $invoice_type_option = $array_instance->query_in_array((new InvoiceType())->options,array("label" => 'sale'));
                    $sale_instance = new Sale($this->assistant->crud->connection);
                    $unpaid_sale_documents = $document_instance->get_unpaid_documents($document_instance->receiver_id,1);
                    foreach ($unpaid_sale_documents as $document){
                        $payment_instance->advance_payment_adjustment = 0;
                        $sale = $sale_instance->get_sale_document($document['document_id'],true);
                        $payable_amount = $sale['payment_amount'] ?? 0;
                        if ($payable_amount > 0){
                            $payment_amount = 0;

                            if ($adjustment_amount >= $payable_amount ){
                                $payment_amount = $payable_amount;
                                $adjustment_amount -= $payable_amount;

                            }
                            else{
                                $payment_amount = $adjustment_amount;
                                $adjustment_amount = 0;
                            }

                            $_REQUEST['type_option'] = 'sale';
                            $_REQUEST['document_type'] = 'invoice';
                            $_REQUEST['note'] = ($invoice_type_option['name'] || 'Invoice').' adjustment';
                            $_REQUEST['date'] = date("Y-m-d");
                            $_REQUEST['document_id'] = $document['document_id'];
                            $_REQUEST['amount'] = $payment_amount;
                            $_REQUEST['bank_id'] = $payment_instance->bank_id;

                            $payment = $payment_instance->add();

                            if (!$payment->status){
                                $debugger_instance->merge_issues_from_other($payment);
                            }
                            else{
                                $auto_payment_instance->document_id = $document['document_id'];
                                $auto_payment_instance->payment_document_id = $payment_instance->document_id;
                                $auto_payment_instance->receipt_document_id = $document_instance->document_id;
                                $auto_payment_instance->create();
                            }

                        }

                        if ($adjustment_amount == 0){
                            break;
                        }


                    }
                }
                elseif ($document_instance->type_option == 30){ /// expense to supplier
                    $bill_type_option = $array_instance->query_in_array((new BillType())->options,array("label" => 'purchase'));
                    $sale_instance = new Purchase($this->assistant->crud->connection);
                    $unpaid_sale_documents = $document_instance->get_unpaid_documents($document_instance->receiver_id,6);
                    foreach ($unpaid_sale_documents as $document){
                        $payment_instance->advance_payment_adjustment = 0;
                        $sale = $sale_instance->get_purchase_document($document['document_id'],true);
                        $payable_amount = $sale['payment_amount'] ?? 0;
                        if ($payable_amount > 0){
                            $payment_amount = 0;

                            if ($adjustment_amount >= $payable_amount ){
                                $payment_amount = $payable_amount;
                                $adjustment_amount -= $payable_amount;

                            }
                            else{
                                $payment_amount = $adjustment_amount;
                                $adjustment_amount = 0;
                            }

                            $_REQUEST['type_option'] = 'purchase';
                            $_REQUEST['document_type'] = 'bill';
                            $_REQUEST['note'] = ($bill_type_option['name'] || 'Bill' ).' adjustment';
                            $_REQUEST['date'] = date("Y-m-d");
                            $_REQUEST['document_id'] = $document['document_id'];
                            $_REQUEST['amount'] = $payment_amount;
                            $_REQUEST['bank_id'] = $payment_instance->bank_id;

                            $payment = $payment_instance->add();

                            if (!$payment->status){
                                $debugger_instance->merge_issues_from_other($payment);
                            }
                            else{
                                $auto_payment_instance->document_id = $document['document_id'];
                                $auto_payment_instance->payment_document_id = $payment_instance->document_id;
                                $auto_payment_instance->receipt_document_id = $document_instance->document_id;
                                $auto_payment_instance->create();
                            }

                        }

                        if ($adjustment_amount == 0){
                            break;
                        }

                    }
                }

                if (!$debugger_instance->issue_found()){
                    (new AdvancePaymentAdjustment($this->assistant->crud->connection))->update_remain($payment_document_id,$adjustment_amount,1);
                    $debugger_instance->status = 1;
                }
            }
            else{
                $debugger_instance->status = 1;
            }


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
            $debugger_instance->status = 0;
        }

        return $debugger_instance;

    }


}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 2/14/2022
 * Time: 8:34 AM
 */

class UndefinedCustomerOnDocumentFix
{

    public $assistant;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);

    }

    public function get_customer($name){
        $debugger = new Debugger();
        $customer_id = "";
        $member_id = "";
        $sql = "left join profiles on profiles.user_id = customers.user_id 
        where profiles.name = :name";
        $customers = $this->assistant->crud->retriever("customers","customers.user_id,profiles.member_id",$sql,array(
            ":name" => $name
        ),true);
        $last_max_document = 0;
        foreach ($customers as $index => $customer) {
            if ($index == 0){
                $customer_id = $customer['user_id'];
                $member_id = $customer['member_id'];
            }
            $document = $this->assistant->crud->retriever("documents","count(id) as total_document","where receiver_id = :receiver_id",array(
                ":receiver_id" => $customer['user_id']
            ));

            $total_document = $document['total_document'] ?? 0;
            if ($total_document > $last_max_document){
                $last_max_document = $total_document;
                $customer_id = $customer['user_id'];
                $member_id = $customer['member_id'];
            }
        }


        if (!$customer_id){
            echo $name ." new customer create \n";
            $_REQUEST['name'] = $name;
            $_REQUEST['active'] = 1;
            $_REQUEST['address_line_1'] = 'Generated address by app';
            $_REQUEST['mobile'] = "0".str_pad(rand(1,9999),10,0);
            $_REQUEST['second_contact'] = $_REQUEST['mobile'];
            $_REQUEST['contact_person'] = $name;

            $customer_add = (new Customer($this->assistant->crud->connection))->add();
            if (!$customer_add->status){
                $debugger->merge_issues_from_other($customer_add);
            }
            else{
                $customer_id = $customer_add->user_id;
                $member_id = $customer_add->member_id;
            }
        }
        else{
            echo $name ." customer exist \n";
        }

        $debugger->data = $customer_id;
        $debugger->add_property('member_id',$member_id);
        return $debugger;
    }
    public function execute(){
        $debugger = new Debugger();

        $file_execution_status_instance = new FileExecutionStatus($this->assistant->crud->connection);


        try{
            $last_sl = 0;
            while(true){
                $document = $this->assistant->crud->retriever("documents","receiver_id,id","
                where receiver_id regexp '[a-z]'  and id > :id limit 1
                ",array(
                    ":id" => $last_sl
                ));
                if ($document){
                    $last_sl = $document['id'];
                }
                else{
                    break;
                }

                $customer_name = $document['receiver_id'];

                echo $customer_name ." data merge starting \n";
                if ($document){
                    $customer = $this->get_customer($document['receiver_id']);
                    $customer_id = $customer->data;
                    $member_id = $customer->member_id;
                    if ($customer_id){

                        new MysqlTransaction(function ($transaction) use (&$debugger,$customer_id,$customer_name,$member_id) {
                            ////document customer id replace
                            $this->assistant->crud->modifier("documents","where receiver_id = :receiver_name",array(
                                "updates" => array(
                                    "receiver_id" => $customer_id
                                ),
                                "condition_data" => array(
                                    ":receiver_name" => $customer_name
                                )
                            ));

                            $element_transactions = $this->assistant->crud->retriever("document_element_transactions","description,id","where source = :source_name",array(
                                ":source_name" => $customer_name
                            ),true);

                            foreach ($element_transactions as $element_transaction){
                                ////document element transaction description update
                                $this->assistant->crud->modifier("document_element_transactions","where id = :id",array(
                                    "updates" => array(
                                        "description" => str_replace("()","$customer_name($member_id)",$element_transaction['description'])
                                    ),
                                    "condition_data" => array(
                                        ":id" => $element_transaction['id']
                                    )
                                ));
                            }


                            ////document element transaction customer id replace
                            $this->assistant->crud->modifier("document_element_transactions","where source = :source_name",array(
                                "updates" => array(
                                    "source" => $customer_id
                                ),
                                "condition_data" => array(
                                    ":source_name" => $customer_name
                                )
                            ));




                            $transaction->status = 1;



                        }, function ($transaction) use (&$debugger) { /// on error call back
                            $debugger->add_error($transaction->error);

                        }, $this->assistant->crud->connection);
                    }

                }

                if ($debugger->issue_found()){
                    break;
                }

            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }


        if (!$debugger->issue_found()){
            echo "Status assign start \n ";
            $debugger->status = 1;
            $debugger->add_message('Undefined customer fixer on document ');

            //// if file execution done then create status for confirmation
            $file_execution_status_instance->type = "undefined_customer_fix";
            $file_execution_status_instance->time =  $this->assistant->time->current_time_stamp();
            $file_execution_status_instance->response =  json_encode($debugger->conclusion());
            $file_execution_status_instance->create();
            echo "Status assign finish \n ";

        }

        return $debugger;
    }

}
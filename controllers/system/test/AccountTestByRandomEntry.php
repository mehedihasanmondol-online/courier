<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 4/29/2022
 * Time: 9:28 AM
 */

class AccountTestByRandomEntry
{
    public $assistant;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    public function get_branches(){
        return $this->assistant->crud->retriever("branches","branch_id","",array(),true);
    }

    public function get_customers(){
        return $this->assistant->crud->retriever("customers","user_id","",array(),true);
    }

    public function branch_items($branch_id){
        return $this->assistant->crud->retriever("branch_items","branch_item_id,default_unit_id","
        left join items on items.item_id = branch_items.item_id 
        where branch_id = :branch_id ",array(
            ":branch_id" => $branch_id
        ),true);
    }
    public function first_device(){
        return $this->assistant->crud->retriever("devices","id","
         ",array(
        ));
    }

    public function first_profile(){
        return $this->assistant->crud->retriever("profiles","user_id,id","
         ",array(
        ));
    }




    public function execute(){
        $debugger = new Debugger();

        $end_date = "2023-01-01";
        $start_date = date("Y-m-d");
        $first_profile = $this->first_profile();
        $first_device = $this->first_device();
        $this->assistant->client->set_logged_device($first_device['id']);
        $this->assistant->client->set_logged_user($first_profile['user_id']);
        $this->assistant->client->set_logged_user_row_id($first_profile['id']);
        $total_invoice = 0;
        while (true){
            foreach ($this->get_branches() as $branch){
                $this->assistant->client->set_logged_branch($branch['branch_id']);
                foreach ($this->get_customers() as $customer){

                    $_REQUEST['branch_item_id'] = array();
                    $_REQUEST['rate'] = array();
                    $_REQUEST['quantity'] = array();
                    $_REQUEST['item_unit'] = array();
                    $branch_items = $this->branch_items($branch['branch_id']);
//                    $total_items = count($branch_items);
//
//
//                    $max_item = 5;
//                    if ($total_items >= $max_item){
//
//                    }
//                    else{
//                        $max_item = $total_items;
//                    }
//
//                    $i = 0;
//                    while ( true){
//                        $branch_item = $branch_items[rand(0,$total_items - 1)];
//                        $_REQUEST['branch_item_id'][] = $branch_item['branch_item_id'];
//                        $_REQUEST['rate'][] = rand(1000,99999);
//                        $_REQUEST['quantity'][] = rand(1,1000);
//                        $_REQUEST['item_unit'][] = $branch_item['default_unit_id'];
//                        if ($i >=$max_item){
//                            break;
//                        }
//                        $i++;
//
//                    }


                    foreach ( $branch_items as $branch_item){
                        $_REQUEST['branch_item_id'][] = $branch_item['branch_item_id'];
                        $_REQUEST['rate'][] = rand(1000,99999);
                        $_REQUEST['quantity'][] = rand(1,1000);
                        $_REQUEST['item_unit'][] = $branch_item['default_unit_id'];


                    }



                    if ($_REQUEST['branch_item_id']){
                        $_REQUEST['document_type'] = 'invoice';
                        $_REQUEST['type_option'] = 'sale';
                        $_REQUEST['note'] = 'From test';
                        $_REQUEST['discount'] = 10;
                        $_REQUEST['due_day'] = 2;
                        $_REQUEST['transport_cost'] = 15;
                        $_REQUEST['labor_cost'] = 3;
                        $_REQUEST['receiver_id'] = $customer['user_id'];
                        $_REQUEST['issue_date'] = $start_date;
                        $_REQUEST['sale_person'] = $this->assistant->client->logged_user_id();
                        $sale_instance = new Sale($this->assistant->crud->connection);

                        $result = $sale_instance->add();
                        if (!$result->status){
                            $debugger->merge_issues_from_other($result);
                            break;
                        }
                        else{
                            $total_invoice++;
                        }
                        echo "total invoice added: $total_invoice \n";
                    }




                }


                $start_date = $this->assistant->time->next_time(1,0,0,"Y-m-d",$start_date." 01:01:01");

                echo "Date changed. now : $start_date \n";

            }


            if ($start_date == $end_date){
                break;
            }
            if ($debugger->issue_found()){
                break;
            }

        }

        return $debugger;
    }
}

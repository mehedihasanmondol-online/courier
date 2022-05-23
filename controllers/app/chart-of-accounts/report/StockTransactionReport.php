<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/6/2021
 * Time: 11:19 AM
 */

class StockTransactionReport
{
    public $model;
    public $assistant;
    public $start_date = "";
    public $end_date = "";
    public $account_ids = array();
    public $source_ids = array();
    public $branch_ids = array();
    public $transaction_method = '';
    public $settings;
    public $limit = 200;


    public function __construct($connection = null)
    {

        $this->model = new App\Branch\Model\Branch();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
    }
    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ];
        $rules = array_merge($rules,$update_rules);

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

        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->account_ids = $_REQUEST['accounts_id'] ?? $this->account_ids;
        $this->transaction_method = $_REQUEST['transaction_method'] ?? $this->transaction_method;
        $this->source_ids = $_REQUEST['source_id'] ?? $this->source_ids;
        $this->branch_ids = $_REQUEST['branch_id'] ?? $this->branch_ids;

        if (!$this->account_ids){
            $this->account_ids = (new AccountsMask($this->assistant->crud->connection))->get_stock_account();
        }


        if ($this->branch_ids == 'all'){
            $this->branch_ids = array();
        }
        elseif (!$this->branch_ids){
            $this->branch_ids = array($this->assistant->client->logged_branch_id());
        }

        if (!$this->source_ids){
            $this->source_ids = (new Accounts($this->assistant->crud->connection))->get_branch_item_source_ids_by_date($this->start_date,$this->end_date);


        }
        else{
            if (gettype($this->branch_ids) != 'array'){
                $this->branch_ids = $this->branch_ids ? array($this->branch_ids) : $this->branch_ids;
            }
            $this->source_ids = (new BranchItem($this->assistant->crud->connection))->get_branch_item_ids($this->source_ids,$this->branch_ids);


        }

        if ($this->account_ids == 'all'){
            $this->account_ids = array();
            $accounts_head_instance = new AccountHead($this->assistant->crud->connection);
            $account_types_data = $accounts_head_instance->accounts_types_data($this->settings->stock_business_type_id);
            foreach ($account_types_data as $account){
                $this->account_ids[] = $account['id'];
            }
        }

        if (gettype($this->account_ids) != 'array'){
            $this->account_ids = $this->account_ids ? array($this->account_ids) : $this->account_ids;
        }

        if (gettype($this->source_ids) != 'array'){
            $this->source_ids = $this->source_ids ? array($this->source_ids) : $this->source_ids;
        }

        if (gettype($this->branch_ids) != 'array'){
            $this->branch_ids = $this->branch_ids ? array($this->branch_ids) : $this->branch_ids;
        }

        if (!$this->transaction_method){
            $this->transaction_method = "accural";
        }


        return true;
    }

    public function get_report($export=false){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $id_information_instance = new IdInformation();
        try{


            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger->merge_issues_from_other($validation_result);
                return $debugger;
            }

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();
            $document_type_instance = new DocumentType();
            $document_types = $document_type_instance->document_types;
            $document_type_options = array();
            foreach ($document_types as $document_type){
                $document_type_options = array_merge($document_type_options,$document_type['options']);
            }



            $account_heads_by_parent = (new AccountHead($this->assistant->crud->connection))->get_selected_accounts_heads_with_parent_info($this->account_ids);

            $requirement_resource = array();
            $item_ids = array();
            $branch_item_ids = array();
            foreach ($this->source_ids as $source_id){
                $branch_item_ids[] = $source_id;
                $item_id = $id_information_instance->number_to_id($id_information_instance->id_info($source_id,"option"));

                $item_ids[] = $item_id;

                $requirement_resource[$item_id][] = $source_id;
            }

            foreach ($requirement_resource as $index => $data){
                $requirement_resource[$index] = array_unique($data);
            }

            $branch_item_ids = array_unique($branch_item_ids);
            $items = (new Item($this->assistant->crud->connection))->items_basic_data($item_ids);

            $ending_balance_date = $this->assistant->time->next_time(-1,0,0,'Y-m-d',$this->start_date." 00:00:00");


            $item_per_loop = 1;
            $new_request = $_REQUEST['new_request'] ?? 1 ;
            $finished_account_index = $_REQUEST['finished_account_index'] ??  0;

            $process_data = array();

            if (!$new_request){
                $process_data = json_decode($_REQUEST['process_data'],true);
            }


            $arranged_data = array();


            $assets_names = array("assets","asset");
            $expense_names = array("expenses","expense");

            if (!$process_data){
                foreach ($item_ids as $item_id){
                    $update_data = array();
                    foreach ($requirement_resource[$item_id] as $branch_item_id){
                        $update_data[$branch_item_id] = array(
                            "offset" => 0
                        );
                    }
                    $item_info = $array_instance->query_in_array($items,array(
                        "item_id" => $item_id
                    ));
                    $process_data[$item_id] = array(
                        "other" => $update_data,
                        "ending_balance" => 0,
                        "starting_balance" => 0,
                        "total_debit" => 0,
                        "total_credit" => 0,
                        "account_change" => 0,
                        "unit_name" => $item_info['unit_name'],
                        "name" => $item_info['name'],

                    );
                }
            }


            if (count($account_heads_by_parent) > 1){
                $debugger->add_error('Multiple account found');
                return $debugger;
            }
            $loop_finish = 0;
            while (!$arranged_data){

                foreach ($account_heads_by_parent as $account){

                    $current_loop_items = array();
                    $current_ending_item_ids = array();

                    for ($i=0;$i<$item_per_loop;$i++){
                        $current_item_id = $item_ids[($finished_account_index+$i)] ?? '';
                        if ($current_item_id){
                            $current_loop_items[$current_item_id] = $requirement_resource[$current_item_id];
                            if (!$this->assistant->number->amount($process_data[$current_item_id]['starting_balance'])){
                                $current_ending_item_ids[] = $current_item_id;
                            }

                        }
                        else{
                            $loop_finish = 1;
                        }

                    }

                    if (!$loop_finish){
                        foreach ($current_loop_items as $item_id => $branch_item_ids){
                            $ending_balance = $process_data[$item_id]['ending_balance'];

                            if (!$ending_balance){

                                foreach ($branch_item_ids as $branch_item_id){
                                    $last_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances(array($account['id']),$this->branch_ids,array(),array($branch_item_id),$this->transaction_method,$ending_balance_date);

                                    $ending_balance_data = $array_instance->query_in_array($last_ending_balances,array(
                                        "account_id" => $account['id']
                                    ));

                                    $ending_balance += $ending_balance_data['amount'] ?? 0;

                                }
                            }



                            $ending_balance = $this->assistant->number->amount($ending_balance,2);

                            $starting_balance = $ending_balance;

                            $account_change = 0;

                            $total_debit = 0;
                            $total_credit = 0;


                            $filter_data = array();

                            foreach ($branch_item_ids as $branch_item_id){
                                $offset =  $process_data[$item_id]['other'][$branch_item_id]['offset'];
                                $filter = (new Accounts($this->assistant->crud->connection))->get_report_accounts(array( $account['id']),$this->branch_ids,array(),array($branch_item_id),$this->transaction_method,$this->start_date,$this->end_date,array(),array(),false,
                                    $offset,
                                    $this->limit);
                                $filter_data = array_merge($filter_data,$filter);

                            }

                            if (!$filter_data){
                                $finished_account_index++;
                            }


                            array_multisort(array_column($filter_data, 'time'), SORT_ASC, $filter_data);
                            foreach ($filter_data as $index => $item){
                                $filter_data[$index]['amount'] = $this->assistant->number->amount($item['amount']);
                                $document_type = $array_instance->query_in_array($document_types,array('id' => $item['document_type']));
                                $filter_data[$index]['document_type'] = $document_type['label'] ?? '';

                                $document_type_option = $array_instance->query_in_array($document_type_options,array('id' => $item['document_type_option']));
                                $filter_data[$index]['document_type_option'] = $document_type_option['label'] ?? '';

                                $item['amount'] = $this->assistant->number->amount($item['amount']);

                                if (
                                    strlen($array_instance->index_number_in_list($assets_names,strtolower($account['grand_parent_name']))) or
                                    strlen($array_instance->index_number_in_list($expense_names,strtolower($account['grand_parent_name'])))
                                ){
                                    if ($item['transaction_type'] == "debit"){
                                        $ending_balance += $item['amount'];
                                        $total_debit += $item['amount'];
                                        $account_change += $item['amount'];
                                    }
                                    else{
                                        $ending_balance -= $item['amount'];
                                        $account_change -= $item['amount'];
                                        $total_credit += $item['amount'];
                                    }
                                }
                                else{
                                    if ($item['transaction_type'] == "credit"){
                                        $ending_balance += $item['amount'];
                                        $account_change += $item['amount'];
                                        $total_credit += $item['amount'];
                                    }
                                    else{
                                        $ending_balance -= $item['amount'];
                                        $account_change -= $item['amount'];
                                        $total_debit += $item['amount'];
                                    }
                                }


                                $filter_data[$index]['line_balance'] = $this->assistant->number->amount($ending_balance);

                                $filter_data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);


                            }

                            if ($filter_data){
                                $arranged_data[] = array(
                                    "account_name" => $process_data[$item_id]['name'],
                                    "account_id" => $account['id'],
                                    "path" => "Under: ".$account['grand_parent_name']." > ".$account['parent_name'],
                                    "total_debit" => $this->assistant->number->amount($total_debit),
                                    "total_credit" => $this->assistant->number->amount($total_credit),
                                    "ending_balance" => $this->assistant->number->amount($ending_balance),
                                    "starting_balance" => $starting_balance,
                                    "account_change" => $this->assistant->number->amount($account_change),
                                    "rows" => $filter_data,
                                    "stock_account" => 1,
                                    "unit_name" => $process_data[$item_id]['unit_name'],
                                );
                            }

                            $update_data = array();
                            foreach ($requirement_resource[$item_id] as $branch_item_id){
                                $update_data[$branch_item_id] = array(
                                    "offset" => $process_data[$item_id]['other'][$branch_item_id]['offset'] + $this->limit
                                );
                            }

                            $process_data[$item_id] = array(
                                "other" => $update_data,
                                "starting_balance" => $starting_balance,
                                "ending_balance" => $ending_balance,
                                "total_debit" => $total_debit,
                                "total_credit" => $total_credit,
                                "account_change" => $account_change,
                                "name" => $process_data[$item_id]['name'],
                                "unit_name" => $process_data[$item_id]['unit_name'],
                            );

                        }
                    }




                }
                if ($loop_finish){
                    break;
                }
            }

            $debugger->add_property('finished_account_index',$finished_account_index);
            $debugger->add_property('finish',$loop_finish);
            $debugger->add_property("process_data",$process_data);



            $string_instance = new StringAction();

            $company_name = $this->settings->company_name;
            $report_info = "<h4>$company_name</h4>";
            $report_info_array = array($company_name);
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00"));


            if ($this->branch_ids){
                $branch_instance = new Branch($this->assistant->crud->connection);
                $branch_instance->update_properties($this->branch_ids[0]);
                $report_info .= "<p>".$string_instance->readable_text($branch_instance->type).": ".$branch_instance->name;
                $report_info_array[] = $string_instance->readable_text($branch_instance->type).": ".$branch_instance->name;
            }
            else{
                $report_info .= "<p>Branch: All";
                $report_info_array[] = "Branch: All";
            }

            $report_info .= "<p>Report type: ".$string_instance->readable_text($this->transaction_method);
            $report_info_array[] = "Report type: ".$string_instance->readable_text($this->transaction_method);



            $item_instance = new Item($this->assistant->crud->connection);
            if ($this->source_ids){
                $id_information = new IdInformation();
                $item_instance->update_properties($id_information->number_to_id($id_information->id_info($this->source_ids[0],"option")));
                if (count($this->source_ids) > 1){
                    $item_instance->name = "All";
                }

                $report_info .= "<p>Item: ".$item_instance->name;
                $report_info_array[] = "Item: ".$item_instance->name;

            }
            $report_info .= "<p>Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");
            $report_info_array[] = "Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");



            $debugger->add_property('report_info',$report_info);

            $footer_text = "";
            $profile_instance = new Profile($this->assistant->crud->connection);
            $profile_instance->update_properties($this->assistant->client->logged_user_id());
            $footer_text .= "Generated by ".$profile_instance->name;
            $footer_text .= " - on ".date("M d,Y H:i:s A");
            $debugger->add_property('print_time',$footer_text);
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00"));


            $debugger->data = $arranged_data;
            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $report_title = "Stock Transaction";

                    $excel_rows[] = array("simple_row" => $report_title." report");
                    $excel_rows[] = array("general_row" => array(
                        "Date range",$debugger->date_range_string
                    ));
                    foreach ($arranged_data as $item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $item['account_name']);
                        $excel_rows[] = array("simple_row" => $item['path']);
                        $excel_rows[] = array(
                            "general_row" => array(
                                "Starting balance" , $item['starting_balance']
                            )
                        );
                        $rows = array();
                        foreach ($item['rows'] as $entry){
                            $debit = "";
                            $credit = "";
                            if ($entry['transaction_type'] == "debit"){
                                $debit = $entry['amount'];
                            }
                            else{
                                $credit = $entry['amount'];
                            }

                            $update_entry = array(
                                "date" => $entry['time'],
                                "description" => $entry['description'],
                                "document_id" => $entry['document_member_id'],
                                "in" => $debit,
                                "out" => $credit,
                                "line_balance" => $entry['line_balance'],
                            );

                            $rows[] = $update_entry;

                        }
                        $excel_rows[] = $rows;
                        $excel_rows[] = array("simple_row" => '');
                        $excel_rows[] = array(
                            "general_row" => array(
                                "Totals and Ending Balance" , $item['ending_balance']
                            )
                        );
                        $excel_rows[] = array(
                            "general_row" => array(
                                "Difference between starting and ending balances" , $item['account_change']
                            )
                        );
                        $excel_rows[] = array("simple_row" => '');

                    }
                    $excel_rows[] = array("simple_row" => "Report generate on ".$this->assistant->time->current_time_stamp());


                    try{
                        $result = $excel_file_instance->excel_file_maker_by_group($excel_rows,$report_title);
                        if ($result->status){
                            $debugger = $result;

                        }

                    }catch (Exception $exception){
                        $debugger->add_error($exception->getMessage());
                    }
                }
                else{
                    $debugger->add_message("Data not found");
                }
            }

            if (!$debugger->issue_found()){
                $debugger->status = 1;
            }


        }catch (Exception $exception){
            $debugger->add_message($exception->getMessage());
        }


        return $debugger;
    }
}
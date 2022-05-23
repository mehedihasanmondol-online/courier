<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/6/2021
 * Time: 11:19 AM
 */

class CashBookReport
{
    public $model;
    public $assistant;
    public $start_date = "";
    public $end_date = "";
    public $bank_type = "";
    public $account_ids = array();
    public $source_ids = array();
    public $branch_ids = array();
    public $transaction_method = '';
    public $settings;
    public $bank_cash_account = 0;
    public $bank_cash_account_ids = array();


    public function __construct($connection = null)
    {

        $this->model = new App\Branch\Model\Branch();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();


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

        $array_instance = new ArrayAction();
        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->bank_type = $_REQUEST['bank_type'] ?? $this->bank_type;
        $this->account_ids = $_REQUEST['accounts_id'] ?? $this->account_ids;
        $this->transaction_method = $_REQUEST['transaction_method'] ?? $this->transaction_method;
        $this->source_ids = $_REQUEST['source_id'] ?? $this->source_ids;
        $this->branch_ids = $_REQUEST['branch_id'] ?? $this->branch_ids;

        if (!$this->account_ids){
            $this->account_ids = 'all';
        }

        if ($this->branch_ids == 'all'){
            $this->branch_ids = array();
        }
        elseif (!$this->branch_ids){
            $this->branch_ids = array($this->assistant->client->logged_branch_id());
        }

        if ($this->account_ids == 'all'){
            $this->account_ids = array();
            $accounts_head_instance = new AccountHead($this->assistant->crud->connection);
            $account_types_data = $accounts_head_instance->accounts_types_data($this->settings->business_type_id);

            $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
            $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
            $this->bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

            //// input bank cash account ids
            foreach ($array_instance->query_in_array($account_types_data,array("secondary_account_id" => $this->bank_cash_account),true) as $account){
                $account_id_valid = false;
                if ($this->bank_type and $this->bank_type == $account['bank_type']){
                    $account_id_valid = true;
                }
                elseif (!$this->bank_type){
                    $account_id_valid = true;
                }
                if($account_id_valid){
                    $this->account_ids[] = $account['id'];
                }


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
            $this->transaction_method = "cash_equivalent";
        }


        return true;
    }

    public function get_report($export=false){
        $debugger = new Debugger();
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



            $ending_balance_date = $this->assistant->time->next_time(-1,0,0,'Y-m-d',$this->start_date." 00:00:00");

            $last_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances($this->account_ids,$this->branch_ids,$this->source_ids ? $this->source_ids : array(''),array(),$this->transaction_method,$ending_balance_date);


            $array_instance = new ArrayAction();

            $summery = array();
            $transactions = array(
                "inflow" => array(),
                "outflow" => array()
            );
            $total_in_flow = 0;
            $total_out_flow = 0;
            $total_starting_in_flow = 0;
            $total_starting_out_flow = 0;

            $total_starting_balance = 0;
            $total_ending_balance = 0;

            /*
              rules of in/out flow
                assets -> (+) -> debit -> outflow
                assets -> (-) -> credit -> inflow
                liabilities -> (+) -> credit -> inflow
                liabilities -> (-) -> debit -> inflow


            */

            foreach ($account_heads_by_parent as $account){

                $ending_balance_data = $array_instance->query_in_array($last_ending_balances,array(
                    "account_id" => $account['id']
                ));
                $ending_balance = 0;
                if ($ending_balance_data){
                    $ending_balance = $ending_balance_data['total_debit'] - $ending_balance_data['total_credit'];

                    $total_starting_in_flow += $ending_balance_data['total_debit'];
                    $total_starting_out_flow += $ending_balance_data['total_credit'];
                }


                $ending_balance = $this->assistant->number->amount($ending_balance,2);
                $starting_balance = $ending_balance;

                $total_starting_balance += $starting_balance;

                $account_change = 0;

                $total_debit = 0;
                $total_credit = 0;


                $filter_data = (new Accounts($this->assistant->crud->connection))->get_report_accounts(array($account['id']),$this->branch_ids,$this->source_ids,array(),$this->transaction_method,$this->start_date,$this->end_date);

                array_multisort(array_column($filter_data, 'time'), SORT_ASC, $filter_data);
                foreach ($filter_data as $index => $item){
                    $filter_data[$index]['amount'] = $this->assistant->number->amount($item['amount']);
                    $document_type = $array_instance->filter_in_array($document_types,array('id' => $item['document_type']),false);
                    $filter_data[$index]['document_type'] = $document_type['label'] ?? '';

                    $document_type_option = $array_instance->query_in_array($document_type_options,array('id' => $item['document_type_option']));
                    $filter_data[$index]['document_type_option'] = $document_type_option['label'] ?? '';

                    $item['amount'] = $this->assistant->number->amount($item['amount']);

                    if ($item['transaction_type'] == "debit"){
                        $ending_balance += $item['amount'];
                        $total_debit += $item['amount'];
                        $account_change += $item['amount'];

                        $transactions['inflow'][] = array(
                            "description" => $item['description'],
                            "amount" => $item['amount'],
                        );
                        $total_in_flow += $item['amount'];
                    }
                    else{
                        $ending_balance -= $item['amount'];
                        $account_change -= $item['amount'];
                        $total_credit += $item['amount'];
                        $transactions['outflow'][] = array(
                            "description" => $item['description'],
                            "amount" => $item['amount'],
                        );
                        $total_out_flow += $item['amount'];
                    }


                    $filter_data[$index]['line_balance'] = $ending_balance;

                    $filter_data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);


                }

                if ($filter_data){
                    $summery[] = array(
                        "account_name" => $account['name'],
                        "ending_balance" => $ending_balance,
                        "starting_balance" => $starting_balance,
                        "account_change" => $account_change,
                    );
                }
                $total_ending_balance += $ending_balance;
            }

            $string_instance = new StringAction();
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_property();
            $company_name = $setting_instance->company_name;
            $report_info = "<h4>$company_name</h4>";
            $report_info_array = array($company_name);
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00"));

            $debugger->add_property('start_date',$this->start_date);
            $debugger->add_property('end_date',$this->end_date);
            $debugger->add_property('report_type',$this->transaction_method);
            $debugger->add_property('branch_id',$_REQUEST['branch_id']);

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
            if ($this->bank_type){
                $report_info .= "<p>Bank type: ".$string_instance->readable_text($this->bank_type);
                $report_info_array[] = "Bank type: ".$string_instance->readable_text($this->bank_type);
            }

            if (count($this->account_ids) == 1){
                $bank = $array_instance->query_in_array($account_heads_by_parent,array("id" => $this->account_ids[0]));
                $report_info .= "<p>Bank name: ".$bank['name'] ?? '';
                $report_info_array[] = "Bank name: ".$bank['name'] ?? '';
            }


            $profile_instance = new Profile($this->assistant->crud->connection);
            if ($this->source_ids){
                $profile_instance->update_properties($this->source_ids[0]);

                $report_info .= "<p>Contact: ".$profile_instance->name;
                $report_info_array[] = "Contact: ".$profile_instance->name;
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

            /// transaction with distinct by description
            $flow_distinct_descriptions = array(
                "inflow" => array(),
                "outflow" => array()
            );

            foreach ($transactions as $flow_type => $data){
                foreach ($data as $item){
                    $default_info = array(
                        "description" => $item['description'],
                        "amount" => 0,
                    );
                    $before_info = $flow_distinct_descriptions[$flow_type][$item['description']] ?? $default_info;
                    $flow_distinct_descriptions[$flow_type][$item['description']] = array_merge($before_info,array(
                        "amount" => $this->assistant->number->amount($before_info['amount'] + $item['amount'])
                    ));

                }
            }
            $transactions = array(
                "inflow" => array(),
                "outflow" => array()
            );
            foreach ($flow_distinct_descriptions as $flow_type => $data){
                foreach ($data as $key => $item){
                    $transactions[$flow_type][] = $item;
                }
            }

            $debugger->data = array(
                "summery" => $summery,
                "transactions" => $transactions
            );

            $calculation = array(
                "total_inflow" => $this->assistant->number->amount($this->assistant->number->amount($total_in_flow,2)),
                "total_outflow" => $this->assistant->number->amount($this->assistant->number->amount($total_out_flow,2)),
                "total_starting_outflow" => $this->assistant->number->amount($total_starting_out_flow,2),
                "total_starting_inflow" => $this->assistant->number->amount($total_starting_in_flow,2),

                "total_starting" => $this->assistant->number->amount($total_starting_balance),
                "total_ending" => $this->assistant->number->amount($total_ending_balance),
                "total_balance" => $this->assistant->number->amount($total_starting_balance + $total_in_flow,2),
                "net_balance" => $this->assistant->number->amount($total_starting_balance + $total_in_flow - $total_out_flow),

            );
            $debugger->add_property('calculation',$calculation);

            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $report_title = "Cash book";

                    $excel_rows[] = array("simple_row" => $report_title." report");
                    $excel_rows[] = array("general_row" => array(
                        "Date range",$debugger->date_range_string
                    ));

                    $excel_rows[] = array("simple_row" => 'Received');
                    $excel_rows[] = array("simple_row" => '');
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Opening balance of dated ".$this->start_date ,$calculation['total_starting']
                        )
                    );
                    if ($transactions['inflow']){
                        $excel_rows[] = $transactions['inflow'];
                    }
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Total received of dated ".$this->end_date ,$calculation['total_inflow']
                        )
                    );


                    $excel_rows[] = array("simple_row" => 'Payment');
                    $excel_rows[] = array("simple_row" => '');

                    if ($transactions['outflow']){
                        $excel_rows[] = $transactions['outflow'];
                    }


                    $excel_rows[] = array(
                        "general_row" => array(
                            "Total received of dated ".$this->end_date ,$calculation['total_outflow']
                        )
                    );

                    $excel_rows[] = array("simple_row" => 'Summery');

                    $excel_rows[] = array(
                        "general_row" => array(
                            "Total received of dated ".$this->start_date." to ".$this->end_date ,$calculation['total_inflow']
                        )
                    );
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Opening balance of dated ".$this->start_date."  (+" ,$calculation['total_starting']
                        )
                    );
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Total amount of dated ".$this->end_date."  (:" ,$calculation['total_balance']
                        )
                    );
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Total payment of dated ".$this->end_date."  (-" ,$calculation['total_outflow']
                        )
                    );
                    $excel_rows[] = array(
                        "general_row" => array(
                            "Balance of dated ".$this->end_date."  =" ,$calculation['net_balance']
                        )
                    );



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
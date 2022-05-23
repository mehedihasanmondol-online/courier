<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/14/2021
 * Time: 3:49 PM
 */

class CashFlowReport
{
    public $model;
    public $assistant;
    public $start_date = "";
    public $end_date = "";
    public $account_ids = array();
    public $branch_ids = array();
    public $transaction_method = '';
    public $settings;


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

        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->transaction_method = $_REQUEST['transaction_method'] ?? $this->transaction_method;
        $this->branch_ids = $_REQUEST['branch_id'] ?? $this->branch_ids;

        if ($this->branch_ids == 'all'){
            $this->branch_ids = array();
        }
        elseif (!$this->branch_ids){
            $this->branch_ids = array($this->assistant->client->logged_branch_id());
        }

        if (gettype($this->account_ids) != 'array'){
            $this->account_ids = $this->account_ids ? array($this->account_ids) : $this->account_ids;
        }


        if (gettype($this->branch_ids) != 'array'){
            $this->branch_ids = $this->branch_ids ? array($this->branch_ids) : $this->branch_ids;
        }

        if (!$this->transaction_method){
            $this->transaction_method = "cash_equivalent";
        }


        return true;
    }

    public function amount_collector($items){
        $amount = 0;
        foreach ($items as $item){
            $amount += $item['amount'];
        }

        return $amount;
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

            $array_instance = new ArrayAction();

            $accounts_report_template_instance = new AccountsReportTemplate($this->assistant->crud->connection);
            $get_template_mask_list = $accounts_report_template_instance->get_accounts_mask_list("cash_flow");

            $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
            $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
            $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);


            $account_types_data = (new AccountHead($this->assistant->crud->connection))->accounts_types_data($this->settings->business_type_id);

            $secondary_accounts = (new SecondaryAccount($this->assistant->crud->connection))->get_simple_secondary_accounts($this->settings->business_type_id);

            foreach ($get_template_mask_list as $m_index => $mask_item){
                foreach (explode(",",$mask_item['accounts_ids']) as $s_index => $secondary_account_id){
                    foreach ($array_instance->query_in_array($account_types_data,array("secondary_account_id" => $secondary_account_id),true) as $account){
                        $this->account_ids[] = $account['id'];
                    }

                }
                $get_template_mask_list[$m_index]['total'] = 0;
                $get_template_mask_list[$m_index]['secondary_accounts'] = array();
            }

            //// input bank cash account ids
            foreach ($array_instance->query_in_array($account_types_data,array("secondary_account_id" => $bank_cash_account),true) as $account){
                $this->account_ids[] = $account['id'];
            }
            $this->account_ids = array_unique($this->account_ids);


            $ending_balance_instance = new AccountsEndingBalance($this->assistant->crud->connection);
            $end_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,$this->end_date);
            $start_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,
                $this->assistant->time->next_time(-1,0,0,"Y-m-d",$this->start_date." 00:00:00"));

            $total_cash_inflow = 0;
            $total_cash_outflow = 0;
            $overview = array(
                "data" => array(),
                "total_starting_balance" => 0,
                "total_ending_balance" => 0,
                "gross_cash_inflow" => 0,
                "gross_cash_outflow" => 0,
                "net_cash_change" => 0,
            );



            foreach ($get_template_mask_list as $m_index => $mask_item){
                $net_mask_total = 0;
                foreach (explode(",",$mask_item['accounts_ids']) as $s_index => $secondary_account_id){
                    if ($secondary_account_id){
                        $secondary_account_info = $array_instance->query_in_array($secondary_accounts,array("id" => $secondary_account_id));
                        $secondary_total = 0;
                        $secondary_data = array();

                        foreach ($array_instance->query_in_array($account_types_data,array("secondary_account_id" => $secondary_account_id),true) as $account){

                            $account_info = $account;

                            $filter_last_data = $array_instance->query_in_array($end_date_ending_balances,array(
                                "account_id" => $account['id']
                            ));
                            if ($filter_last_data){
                                $last_amount = $filter_last_data['amount'] ?? 0;

                                $filter_start_data = $array_instance->query_in_array($start_date_ending_balances,array(
                                    "account_id" =>  $account['id']
                                ));

                                $start_amount = $filter_start_data['amount'] ?? 0;




                                $account_debit = ($filter_last_data['total_debit'] ?? 0) - ($filter_start_data['total_debit'] ?? 0);
                                $account_credit = ($filter_last_data['total_credit'] ?? 0) - ($filter_start_data['total_credit'] ?? 0);

                                $account_total = $account_credit - $account_debit;

                                $flow_types = array();
                                if ($account_credit ){
                                    $flow_types[] = array(
                                        "flow_type" => "in",
                                        "amount" => $this->assistant->number->amount($account_credit)
                                    );
                                }

                                if ($account_debit ){
                                    $flow_types[] = array(
                                        "flow_type" => "out",
                                        "amount" => $this->assistant->number->amount($account_debit)
                                    );
                                }


                                foreach ($flow_types as $flow){
                                    if ($flow['flow_type'] == "in"){
                                        $total_cash_inflow += $flow['amount'];

                                        $secondary_data[] = array(
                                            "id" =>  $account['id'],
                                            "amount" => $this->assistant->number->amount($flow['amount']),
                                            "name" => $account_info['name']
                                        );

                                    }
                                    else{
                                        $total_cash_outflow += $flow['amount'];
                                        $secondary_data[] = array(
                                            "id" =>  $account['id'],
                                            "amount" => $this->assistant->number->negative_number($flow['amount']),
                                            "name" => $account_info['name']
                                        );
                                    }


                                }


                                $secondary_total += $account_total;
                                $net_mask_total += $account_total;
                            }



                        }

                        $get_template_mask_list[$m_index]['secondary_accounts'][$s_index] = array(
                            "name" => $secondary_account_info['name'],
                            "total" => $this->assistant->number->amount($secondary_total),
                            "data" => $secondary_data
                        );
                    }


                }
                $get_template_mask_list[$m_index]['total'] = $this->assistant->number->amount($net_mask_total);
            }


            foreach ($array_instance->query_in_array($account_types_data,array("secondary_account_id" => $bank_cash_account),true) as $account) {

                $filter_last_data = $array_instance->query_in_array($end_date_ending_balances, array(
                    "account_id" => $account['id']
                ));

                $last_amount = $this->assistant->number->amount($filter_last_data['amount'] ?? 0);

                $filter_start_data = $array_instance->query_in_array($start_date_ending_balances, array(
                    "account_id" => $account['id']
                ));

                $start_amount = $this->assistant->number->amount($filter_start_data['amount'] ?? 0);

                if ($account['secondary_account_id'] == $bank_cash_account){
                    $overview['data'][] = array(
                        "name" => $account['name'],
                        "id" => $account['id'],
                        "starting_balance" => $start_amount,
                        "ending_balance" => $last_amount,
                    );

                    $overview['total_ending_balance'] += $last_amount;
                    $overview['total_starting_balance'] += $start_amount;
                }
            }





            $overview['gross_cash_inflow'] = $total_cash_inflow;
            $overview['gross_cash_outflow'] = $total_cash_outflow;
            $overview['net_cash_change'] = $total_cash_inflow - $total_cash_outflow;


            foreach ($overview as $key => $amount){
                if ($key != 'data'){
                    $overview[$key] = $this->assistant->number->amount($amount);
                }

            }

            $debugger->data = $get_template_mask_list;
            $debugger->add_property('equation',$overview);

            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00"));
            $debugger->add_property('start_date',$this->start_date);
            $debugger->add_property('end_date',$this->end_date);
            $debugger->add_property('report_type',$this->transaction_method);
            $debugger->add_property('branch_id',$_REQUEST['branch_id']);


            $string_instance = new StringAction();
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_property();
            $company_name = $setting_instance->company_name;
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


            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $report_title = "Cash flow";

                    $excel_rows[] = array("simple_row" => $report_title." report");
                    $excel_rows[] = array("general_row" => array(
                        "Date range",$debugger->date_range_string
                    ));

                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "GROSS CASH INFLOW","","GROSS CASH OUTFLOW","","NET CASH CHANGE"
                    ));

                    $excel_rows[] = array("general_row" => array(
                        $overview['gross_cash_inflow'],"-",$overview['gross_cash_outflow'],"=",$overview['net_cash_change']
                    ));
                    $excel_rows[] = array("simple_row" => "");


                    $excel_rows[] = array("simple_row" => "Summery");
                    $excel_rows[] = array("simple_row" => "");

                    foreach ($debugger->data as $primary_item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $primary_item['name']);
                        foreach ($primary_item['secondary_accounts'] as $group_item){
                            $excel_rows[] = array("general_row" => array(
                                "Total ".$group_item['name'],$group_item['total']
                            ));
                        }
                        $excel_rows[] = array("general_row" => array(
                            "Net cash from ".$primary_item['name'],$primary_item['total']
                        ));

                    }
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "Overview");
                    $excel_rows[] = array("general_row" => array(
                        "Starting Balance ",$overview['total_starting_balance']
                    ));
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Gross cash inflow ",$overview['gross_cash_inflow']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Gross cash outflow ",$overview['gross_cash_outflow']
                    ));
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Net cash change ",$overview['net_cash_change']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Ending Balance",$overview['total_ending_balance']
                    ));





                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "Details");
                    $excel_rows[] = array("simple_row" => "");

                    foreach ($debugger->data as $primary_item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $primary_item['name']);
                        foreach ($primary_item['secondary_accounts'] as $group_item){
                            $excel_rows[] = array("simple_row" => $group_item['name']);
                            foreach ($group_item['data'] as $item){
                                $excel_rows[] = array("general_row" => array(
                                    $item['name'],$item['amount']
                                ));
                            }
                            $excel_rows[] = array("general_row" => array(
                                "Total ".$group_item['name'],$group_item['total']
                            ));
                        }
                        $excel_rows[] = array("general_row" => array(
                            "Total ".$primary_item['name'],$primary_item['total']
                        ));

                    }

                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "Overview");
                    $excel_rows[] = array("general_row" => array(
                        "Starting Balance "
                    ));
                    foreach ($overview['data'] as $item){
                        $excel_rows[] = array("general_row" => array(
                            $item['name'],$item['starting_balance']
                        ));
                    }
                    $excel_rows[] = array("general_row" => array(
                        "Total starting Balance ",$overview['total_starting_balance']
                    ));

                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Gross cash inflow ",$overview['gross_cash_inflow']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Gross cash outflow ",$overview['gross_cash_outflow']
                    ));
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Net cash change ",$overview['net_cash_change']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Ending Balance"
                    ));
                    foreach ($overview['data'] as $item){
                        $excel_rows[] = array("general_row" => array(
                            $item['name'],$item['ending_balance']
                        ));
                    }
                    $excel_rows[] = array("general_row" => array(
                        "Ending Balance",$overview['total_ending_balance']
                    ));

                    $excel_rows[] = array("simple_row" => "");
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
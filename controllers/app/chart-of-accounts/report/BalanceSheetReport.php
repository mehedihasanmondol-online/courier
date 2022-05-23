<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/13/2021
 * Time: 12:02 PM
 */

class BalanceSheetReport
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
//            'start_date' => 'required|date',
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

//        $this->start_date = $_REQUEST['start_date'] ?? $this->start_date;
        $this->end_date = $_REQUEST['end_date'] ?? $this->end_date;
        $this->start_date = $this->assistant->time->next_time(-1,0,0,"Y-m-d",$this->end_date." 00:00:00");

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
            $this->transaction_method = "accural";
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

            $account_ids_by_heads = array();

            $details_data = array(
                array(
                    "name" => "assets",
                    "groups" => array(
                        array(
                            "name" => "Cash and bank",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),
                        array(
                            "name" => "Current assets",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),
                        array(
                            "name" => "Long-term assets",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),

                    ),
                    "total" => 0
                ),
                array(
                    "name" => "liabilities",
                    "groups" => array(
                        array(
                            "name" => "Current liabilities",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),
                        array(
                            "name" => "Long-term liabilities",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),

                    ),
                    "total" => 0
                ),
                array(
                    "name" => "equity",
                    "groups" => array(
                        array(
                            "name" => "",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),
                        array(
                            "name" => "Retained Earnings",
                            "total" => 0,
                            "data" => array(),
                            "account_ids" => array()
                        ),

                    ),
                    "total" => 0
                ),





            );
            $equation_data = array(
                "bank_cash" => array(
                    "name" => "Cash and bank ",
                    "id" => 0,
                    "amount" => 0
                ),
                "account_receivable" => array(
                    "name" => "To be received",
                    "id" => 0,
                    "amount" => 0
                ),
                "account_payable" => array(
                    "name" => "To be paid out",
                    "id" => 0,
                    "amount" => 0
                ),
                "net" => 0


            );

            $account_alternative_names = new AccountsAlternativeName();

            $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
            $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
            $accounts_receivable_account = $accounts_mask_instance->get_mask_account_id("accounts_receivable",$get_mask_list);
            $accounts_payable_account = $accounts_mask_instance->get_mask_account_id("accounts_payable",$get_mask_list);

            $equation_data['account_receivable']['id'] = $accounts_receivable_account;
            $equation_data['account_payable']['id'] = $accounts_payable_account;
            $account_types_data = (new AccountHead($this->assistant->crud->connection))->accounts_types_data($this->settings->business_type_id);


            foreach ($account_types_data as $account){
                $this->account_ids[] = $account['id'];
                if (strlen($array_instance->index_number_in_list($account_alternative_names->assets_names,strtolower($account['grand_parent_name'])))){
                    $details_data[0]['name'] = $account['grand_parent_name'];
                    //// bank cash accounts

                    if (strlen($array_instance->index_number_in_list($account_alternative_names->bank_cash_names,strtolower($account['parent_name'])))){
                        $details_data[0]['groups'][0]['name'] = $account['parent_name'];
                        $details_data[0]['groups'][0]['account_ids'][] = $account['id'];
                    }
                    elseif (strpos(strtolower($account['parent_name']), 'long-term')){
                        $details_data[0]['groups'][2]['account_ids'][] = $account['id'];
                        $details_data[0]['groups'][2]['name'] = "Long-term ".$account['grand_parent_name'];
                    }
                    else{
                        $details_data[0]['groups'][1]['account_ids'][] = $account['id'];
                        $details_data[0]['groups'][1]['name'] = "Current ".$account['grand_parent_name'];
                    }

                }

                elseif (strlen($array_instance->index_number_in_list($account_alternative_names->expense_names,strtolower($account['grand_parent_name'])))){
                    $details_data[0]['groups'][1]['account_ids'][] = $account['id'];

                }


                elseif (strlen($array_instance->index_number_in_list($account_alternative_names->liability_names,strtolower($account['grand_parent_name'])))){
                    $details_data[1]['name'] = $account['grand_parent_name'];

                    if (strpos(strtolower($account['parent_name']), 'long-term')){
                        $details_data[1]['groups'][1]['account_ids'][] = $account['id'];
                        $details_data[1]['groups'][1]['name'] = "Long-term ".$account['grand_parent_name'];
                    }
                    else{
                        $details_data[1]['groups'][0]['account_ids'][] = $account['id'];
                        $details_data[1]['groups'][0]['name'] = "Current ".$account['grand_parent_name'];
                    }

                }

                elseif (strlen($array_instance->index_number_in_list($account_alternative_names->income_names,strtolower($account['grand_parent_name'])))){
                    $details_data[1]['groups'][0]['account_ids'][] = $account['id'];

                }

                elseif (strlen($array_instance->index_number_in_list($account_alternative_names->equity_names,strtolower($account['grand_parent_name'])))){
                    $details_data[2]['name'] = $account['grand_parent_name'];

                    if (strpos(strtolower($account['parent_name']), 'profit')){
                        $details_data[2]['groups'][1]['account_ids'][] = $account['id'];
                        $details_data[2]['groups'][1]['name'] = $account['parent_name'];
                    }
                    else{
                        $details_data[2]['groups'][0]['account_ids'][] = $account['id'];
                        $details_data[2]['groups'][0]['name'] = $account['parent_name'];
                    }

                }


            }


            $ending_balance_instance = new AccountsEndingBalance($this->assistant->crud->connection);
            $start_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,$this->start_date);

            $account_balance_calculator = new AccountBalanceCalculator($this->assistant);

            foreach ($details_data as $p_index => $primary_account){
                $primary_total = 0;
                foreach ($primary_account['groups'] as $g_index => $group){
                    $group_total = 0;
                    foreach ($group['account_ids'] as $account_id){
                        $account_info = $array_instance->query_in_array($account_types_data,array(
                            "id" => $account_id
                        ));

                        $filter_last_data = $array_instance->query_in_array($start_date_ending_balances,array(
                            "account_id" => $account_id
                        ));

                        $last_amount = $filter_last_data['amount'] ?? 0;

                        $account_total = $this->assistant->number->amount($last_amount);

                        /// last date data calculate
                        $filter_data = (new Accounts($this->assistant->crud->connection))->get_report_accounts(array($account_id),$this->branch_ids,array(),array(),$this->transaction_method,$this->end_date,$this->end_date);



                        $calculate = $account_balance_calculator->calculate($account_total,$filter_data,false,$account_info['grand_parent_name'] );
                        $account_total = $this->assistant->number->amount($calculate['ending']);


                        $primary_total += $account_total;
                        $group_total += $account_total;

                        if ($account_total){
                            $details_data[$p_index]['groups'][$g_index]['data'][] = array(
                                "id" => $account_id,
                                "amount" => $account_total,
                                "name" => $account_info['name']
                            );
                        }
                    }

                    $details_data[$p_index]['groups'][$g_index]['total'] = $this->assistant->number->amount($group_total);
                }
                $details_data[$p_index]['total'] = $primary_total;

            }

            $equation_data['bank_cash']['amount'] = $details_data[0]['groups'][0]['total'];
            foreach ($equation_data as $key => $equation_item){
                if ($equation_item['id']){
                    $filter_last_data = $array_instance->query_in_array($start_date_ending_balances,array(
                        "account_id" => $equation_item['id']
                    ));
                    $account_info = $array_instance->query_in_array($account_types_data,array(
                        "id" => $equation_item['id']
                    ));

                    $last_amount = $filter_last_data['amount'] ?? 0;

                    $account_total = $this->assistant->number->amount($last_amount);

                    /// last date data calculate
                    $filter_data = (new Accounts($this->assistant->crud->connection))->get_report_accounts(array($equation_item['id']),$this->branch_ids,array(),array(),$this->transaction_method,$this->end_date,$this->end_date);


                    $calculate = $account_balance_calculator->calculate($account_total,$filter_data,false,$account_info['grand_parent_name']);
                    $account_total = $this->assistant->number->amount($calculate['ending']);

                    $equation_data[$key]['amount'] = $account_total;

                }
            }

            $equation_data['net'] = $this->assistant->number->amount($equation_data['bank_cash']['amount'] + $equation_data['account_receivable']['amount'] - $equation_data['account_payable']['amount']);

//            $this->assistant->print_array($equation_data);

            $debugger->data = $details_data;
            $debugger->add_property('equation',$equation_data);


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
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00"));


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

            $report_info .= "<p>Date: ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");
            $report_info_array[] = "Date: ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");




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
                    $report_title = "Balance sheet";

                    $excel_rows[] = array("simple_row" => $report_title." report");
                    $excel_rows[] = array("general_row" => array(
                        "Date range",$debugger->date_range_string
                    ));

                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Bank and cash","","To be received","","To be paid out","",""
                    ));

                    $excel_rows[] = array("general_row" => array(
                        $equation_data['bank_cash']['amount'],"+",$equation_data['account_receivable']['amount'],"-",$equation_data['account_payable']['amount'],"=",$equation_data['net']
                    ));
                    $excel_rows[] = array("simple_row" => "");


                    $excel_rows[] = array("simple_row" => "Summery");
                    $excel_rows[] = array("simple_row" => "");

                    foreach ($debugger->data as $primary_item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $primary_item['name']);
                        foreach ($primary_item['groups'] as $group_item){
                            $excel_rows[] = array("general_row" => array(
                                "Total ".$group_item['name'],$group_item['total']
                            ));
                        }
                        $excel_rows[] = array("general_row" => array(
                            "Total ".$primary_item['name'],$primary_item['total']
                        ));

                    }


                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "Details");
                    $excel_rows[] = array("simple_row" => "");

                    foreach ($debugger->data as $primary_item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $primary_item['name']);
                        foreach ($primary_item['groups'] as $group_item){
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
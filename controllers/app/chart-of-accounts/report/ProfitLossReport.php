<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/10/2021
 * Time: 11:17 AM
 */

class ProfitLossReport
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

            $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
            $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
            $cost_of_goods_sold_account = $accounts_mask_instance->get_mask_account_id("cost_of_goods_sold",$get_mask_list);
            $operating_expense_account = $accounts_mask_instance->get_mask_account_id("operating_expense",$get_mask_list);
            $operating_expense_other_account = $accounts_mask_instance->get_mask_account_id("operating_expense_other",$get_mask_list);

            $account_types_data = (new AccountHead($this->assistant->crud->connection))->accounts_types_data($this->settings->business_type_id);

            foreach ($account_types_data as $account){
                if ($account['secondary_account_id'] == $operating_expense_account ){
                    $this->account_ids[] = $account['id'];
                    $account_ids_by_heads['operating_expense'][] = $account['id'];
                }
                if ($account['secondary_account_id'] == $operating_expense_other_account ){
                    $this->account_ids[] = $account['id'];
                    $account_ids_by_heads['operating_expense'][] = $account['id'];
                }


                if ($account['secondary_account_id'] == $cost_of_goods_sold_account ){
                    $this->account_ids[] = $account['id'];
                    $account_ids_by_heads['cost_of_goods_sold'][] = $account['id'];
                }

                if (strtolower($account['grand_parent_name']) == "income"){
                    $this->account_ids[] = $account['id'];
                    $account_ids_by_heads['income'][] = $account['id'];
                }


            }



            $ending_balance_instance = new AccountsEndingBalance($this->assistant->crud->connection);
            $end_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,$this->end_date);
            $start_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,
                $this->assistant->time->next_time(-1,0,0,"Y-m-d",$this->start_date." 00:00:00"));


            $summery_data = array(
                "income" => 0,
                "operating_expense" => 0,
                "cost_of_goods_sold" => 0,
            );
            $details_data = array(
                "income" => array(),
                "cost_of_goods_sold" => array(),
                "operating_expense" => array(),
            );

            foreach ($account_ids_by_heads as $head => $ids){
                $head_total = 0;
                foreach ($ids as $account_id){
                    $account_info = $array_instance->query_in_array($account_types_data,array(
                        "id" => $account_id
                    ));

                    $filter_last_data = $array_instance->query_in_array($end_date_ending_balances,array(
                        "account_id" => $account_id
                    ));
                    if ($filter_last_data){
                        $last_amount = $filter_last_data['amount'] ?? 0;

                        $filter_start_data = $array_instance->query_in_array($start_date_ending_balances,array(
                            "account_id" => $account_id
                        ));
                        $start_amount = $filter_start_data['amount'] ?? 0;
                        $account_total = $last_amount - $start_amount;
                        $head_total += $account_total;
                        if ($account_total){
                            $details_data[$head][] = array(
                                "id" => $account_id,
                                "amount" => $account_total,
                                "name" => $account_info['name']
                            );
                        }
                    }



                }
                $summery_data[$head] = $head_total;
            }

            $debugger->add_property('summery_data',$summery_data);
            $details_data['cogs'] = $details_data['cost_of_goods_sold'];
            $debugger->add_property('details',$details_data);

            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00"));
            $debugger->add_property('start_date',$this->start_date);
            $debugger->add_property('end_date',$this->end_date);
            $debugger->add_property('report_type',$this->transaction_method);
            $debugger->add_property('branch_id',$_REQUEST['branch_id']);

            ///equation of gross profit (total income - cogs)
            $total_income = $summery_data['income'];
            $total_cogs = $summery_data['cost_of_goods_sold'];
            $total_operating_expense = $summery_data['operating_expense'];
            $gross_profit = $total_income - $total_cogs;
            ///equation of loss profit (total income - cogs - operating expense)
            $net_profit = $total_income - $total_cogs - $total_operating_expense;
            /// percent of gross profit
            $gross_profit_percent = "0%";

            if ($this->assistant->number->is_divisional($gross_profit,$total_income)){
                $gross_profit_percent = ($gross_profit / $total_income) * 100;
                $gross_profit_percent = $this->assistant->number->amount($gross_profit_percent,2);
                $gross_profit_percent .= "%";
            }
            /// percent of net profit
            $net_profit_percent = "0%";

            if ($this->assistant->number->is_divisional($net_profit,$total_income)){
                $net_profit_percent = ($net_profit / $total_income) * 100;
                $net_profit_percent = $this->assistant->number->amount($net_profit_percent,2);
                $net_profit_percent .= "%";
            }

            $debugger->data = array(
                "total_income" => $this->assistant->number->amount($total_income),
                "total_cogs" => $this->assistant->number->amount($total_cogs),
                "total_operating_expense" => $this->assistant->number->amount($total_operating_expense),
                "net_profit" => $this->assistant->number->amount($net_profit),
                "gross_profit" => $this->assistant->number->amount($gross_profit),
                "net_profit_percent" => $net_profit_percent,
                "gross_profit_percent" => $gross_profit_percent,
            );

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

            $report_info .= "<p>Report type: ".$string_instance->readable_text($this->transaction_method);
            $report_info_array[] = "Report type: ".$string_instance->readable_text($this->transaction_method);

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
                    $report_title = "Balance sheet";

                    $excel_rows[] = array("simple_row" => $report_title." report");
                    $excel_rows[] = array("general_row" => array(
                        "Date range",$debugger->date_range_string
                    ));

                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Income","","Cost of Goods Sold","","Operating Expenses","","Net Profit"
                    ));

                    $excel_rows[] = array("general_row" => array(
                        $debugger->data['total_income'],"-",$debugger->data['total_cogs'],"-",$debugger->data['total_operating_expense'],"=",$debugger->data['net_profit']
                    ));
                    $excel_rows[] = array("simple_row" => "");


                    $excel_rows[] = array("simple_row" => "Summery");
                    $excel_rows[] = array("simple_row" => "");

                    $excel_rows[] = array("general_row" => array(
                        "Income",$debugger->data['total_income']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Cost of Goods Sold",$debugger->data['total_cogs']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Gross Profit",$debugger->data['gross_profit']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "As a percentage of Total Income",$debugger->data['gross_profit_percent']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Operating Expenses",$debugger->data['total_operating_expense']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Net Profit",$debugger->data['net_profit']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "As a percentage of Total Income",$debugger->data['net_profit_percent']
                    ));


                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("simple_row" => "Details");
                    $excel_rows[] = array("simple_row" => "");

                    $excel_rows[] = array("general_row" => array(
                        "Income",$debugger->data['total_income']
                    ));
                    foreach ($details_data['income'] as $item){
                        $excel_rows[] = array("general_row" => array(
                            $item['name'],$item['amount']
                        ));
                    }
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Cost of Goods Sold",$debugger->data['total_cogs']
                    ));
                    foreach ($details_data['cogs'] as $item){
                        $excel_rows[] = array("general_row" => array(
                            $item['name'],$item['amount']
                        ));
                    }
                    $excel_rows[] = array("simple_row" => "");

                    $excel_rows[] = array("general_row" => array(
                        "Gross Profit",$debugger->data['gross_profit']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "As a percentage of Total Income",$debugger->data['gross_profit_percent']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "Operating Expenses",$debugger->data['total_operating_expense']
                    ));
                    foreach ($details_data['operating_expense'] as $item){
                        $excel_rows[] = array("general_row" => array(
                            $item['name'],$item['amount']
                        ));
                    }
                    $excel_rows[] = array("simple_row" => "");
                    $excel_rows[] = array("general_row" => array(
                        "Net Profit",$debugger->data['net_profit']
                    ));
                    $excel_rows[] = array("general_row" => array(
                        "As a percentage of Total Income",$debugger->data['net_profit_percent']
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
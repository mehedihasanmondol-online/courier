<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/11/2021
 * Time: 10:18 AM
 */

class TrialBalanceReport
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

            $primary_accounts = (new PrimaryAccount($this->assistant->crud->connection))->get_primary_accounts($this->settings->business_type_id)->data;
            $secondary_accounts = (new SecondaryAccount($this->assistant->crud->connection))->get_simple_secondary_accounts($this->settings->business_type_id);
            $account_heads = (new AccountHead($this->assistant->crud->connection))->get_simple_account_heads($this->settings->business_type_id);

            foreach ($account_heads as $account){
                $this->account_ids[] = $account['id'];
            }

            $ending_balance_instance = new AccountsEndingBalance($this->assistant->crud->connection);
            $end_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method,$this->end_date);
            $start_date_ending_balances = $ending_balance_instance->get_ending_balances($this->account_ids,$this->branch_ids,array(''),array(),$this->transaction_method, $this->start_date);


            $total_debit = 0;
            $total_credit = 0;
            foreach ($primary_accounts as $p_index => $primary_account){
                $total_primary_debit = 0;
                $total_primary_credit = 0;
                $primary_accounts[$p_index]['items'] = array();

                foreach ($array_instance->query_in_array($secondary_accounts,array("primary_account_id" => $primary_account['id']),true) as $s_index => $secondary_account){

                    foreach ($array_instance->query_in_array($account_heads,array("secondary_account_id" => $secondary_account['id']),true) as $account){

                        $filter_last_data = $array_instance->query_in_array($end_date_ending_balances,array(
                            "account_id" => $account['id']
                        ));
                        if ($filter_last_data){
                            $last_total_debit = $filter_last_data['total_debit'] ?? 0;
                            $last_total_credit = $filter_last_data['total_credit'] ?? 0;

                            $filter_start_data = $array_instance->query_in_array($start_date_ending_balances,array(
                                "account_id" => $account['id']
                            ));
                            $start_total_debit = $filter_start_data['total_debit'] ?? 0;
                            $start_total_credit = $filter_start_data['total_credit'] ?? 0;

                            $account_total_debit = $this->assistant->number->amount($last_total_debit - $start_total_debit);
                            $account_total_credit = $this->assistant->number->amount($last_total_credit - $start_total_credit);

                            $total_primary_debit += $account_total_debit;
                            $total_primary_credit += $account_total_credit;

                            $total_debit += $account_total_debit;
                            $total_credit += $account_total_credit;

                            if ($account_total_debit or $account_total_credit){
                                $account['debit'] = $account_total_debit;
                                $account['credit'] = $account_total_credit;

                                $primary_accounts[$p_index]['items'][] = $account;

                            }
                        }


                    }
                }
                $primary_accounts[$p_index]['total_debit'] = $total_primary_debit;
                $primary_accounts[$p_index]['total_credit'] = $total_primary_credit;
            }
            $debugger->add_property('total_debit',$total_debit);
            $debugger->add_property('total_credit',$total_credit);


            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00"));
            $debugger->add_property('start_date',$this->start_date);
            $debugger->add_property('end_date',$this->end_date);
            $debugger->add_property('report_type',$this->transaction_method);
            $debugger->add_property('branch_id',$_REQUEST['branch_id']);

            $debugger->data = $primary_accounts;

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

                    $excel_rows[] = array("simple_row" => "");

                    $excel_rows[] = array("general_row" => array(
                        "ACCOUNTS","DEBIT","CREDIT"
                    ));

                    foreach ($debugger->data as $primary_item){
                        $excel_rows[] = array("simple_row" => '');

                        $excel_rows[] = array("simple_row" => $primary_item['name']);


                        foreach ($primary_item['items'] as $group_item){
                            $excel_rows[] = array("general_row" => array(
                                $group_item['name'],$group_item['debit'],$group_item['credit']
                            ));
                        }
                        $excel_rows[] = array("general_row" => array(
                            "Total ".$primary_item['name'],$primary_item['total_debit'],$primary_item['total_credit']
                        ));

                    }

                    $excel_rows[] = array("general_row" => array(
                        "Total for all accounts",$debugger->total_debit,$debugger->total_credit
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

            $debugger->status = 1;


        }catch (Exception $exception){
            $debugger->add_message($exception->getMessage());
        }


        return $debugger;
    }
}
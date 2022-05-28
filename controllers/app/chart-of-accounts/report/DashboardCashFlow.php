<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/20/2021
 * Time: 2:07 PM
 */

class DashboardCashFlow
{
    public $assistant;

    public $secondary_account_id;
    public $settings;
    public $start_date = "";
    public $end_date = "";
    public $account_ids = array();
    public $branch_ids = array();
    public $user_ids = array();
    public $transaction_method = '';
    public $limit = 0;

    public function __construct($connection = null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
        $this->secondary_account_id = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

    }

    public function get_report($offset=0){
        $debugger = new Debugger();

        $array_instance = new ArrayAction();
        $overview = array(
            "in_flow_data" => array(),
            "out_flow_data" => array(),
            "cash_inflow" => 0,
            "cash_outflow" => 0,
        );
        $card_data = array(
            "inflow" => array(),
            "outflow" => array()
        );

        try{
            $account_alternate_names = new AccountsAlternativeName();
            $assets_names = $account_alternate_names->assets_names;
            $expense_names = $account_alternate_names->expense_names;
            $account_types_data = (new AccountHead($this->assistant->crud->connection))->get_secondary_accounts_heads($this->secondary_account_id);
            foreach ($account_types_data as $account_type){
                $this->account_ids[] = $account_type['id'];
            }

            $this->start_date = date("Y-m-d");
            $this->end_date = $this->start_date;
            $this->transaction_method = "cash_equivalent";
            $this->branch_ids = array();

            $logged_user_type = $this->assistant->client->logged_user_type();
            if ($logged_user_type and $logged_user_type == "admin"){
                $this->branch_ids = (new Access($this->assistant->crud->connection))->my_permitted_branches();
            }
            if ($this->assistant->client->logged_user_type() == "seller"){
                $this->user_ids[] = $this->assistant->client->logged_user_id();
            }

            $finish = 0;

            $reports_data = (new Accounts($this->assistant->crud->connection))->get_report_accounts($this->account_ids,$this->branch_ids,$this->user_ids,array(),$this->transaction_method,$this->start_date,$this->end_date,array(),array(),false,$offset,$this->limit,true);

            if (!$reports_data){
                $finish = 1;
            }
            $offset += $this->limit;

            foreach ($reports_data as $account){

                $flow_type = "in";

                if (
                    strlen($array_instance->index_number_in_list($assets_names,strtolower($account['primary_account_name']))) or
                    strlen($array_instance->index_number_in_list($expense_names,strtolower($account['primary_account_name'])))
                ){
                    if ($account['transaction_type'] == 'debit'){
                        $flow_type = "in";

                    }
                    else{
                        $flow_type = "out";
                    }
                }
                else{
                    if ($account['transaction_type'] == 'credit'){
                        $flow_type = "in";
                    }
                    else{
                        $flow_type = "out";
                    }

                }

                if ($flow_type == "in"){
                    $overview['cash_inflow'] += $account['amount'];
                }
                else{
                    $overview['cash_outflow'] += $account['amount'];
                }

                if ($account['amount']){
                    if ($flow_type == "in"){
                        $overview['in_flow_data'][] = array(
                            "amount" => $this->assistant->number->amount($account['amount']),
                            "date" => $this->assistant->time->text_date_time("Y-m-d H:00:00",$account['time']),
                        );
                    }
                    else{
                        $overview['out_flow_data'][] = array(
                            "amount" => $this->assistant->number->amount($account['amount']),
                            "date" => $this->assistant->time->text_date_time("Y-m-d H:00:00",$account['time']),
                        );
                    }

                }
            }




            $report_instance = new ReportAction();
            $report_data = $report_instance->make_peity_visitor_data($overview['in_flow_data']);

            $card_data['inflow'] = (new DashboardCardMeta("Cash_inflow",$report_data->data,$report_data->total))->get_meta();

            $report_data = $report_instance->make_peity_visitor_data($overview['out_flow_data']);
            $card_data['outflow'] = (new DashboardCardMeta("Cash_outflow",$report_data->data,$report_data->total))->get_meta();

            $debugger->add_property('offset',$offset);
            $debugger->add_property('finish',$finish);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }
        $debugger->data = $card_data;
        $debugger->status = 1;

        return $debugger;
    }
}
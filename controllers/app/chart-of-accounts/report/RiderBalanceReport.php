<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/8/2021
 * Time: 8:47 AM
 */

class RiderBalanceReport
{
    public $model;
    public $assistant;

    public $active = 1;
    public $amount_type = 'without_zero';
    public $user_id = '';
    public $vendor_id = '';

    public function __construct($connection = null)
    {

        $this->assistant = new CommonAssistant($connection);
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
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

        $this->active = $_REQUEST['active'] ?? $this->active;
        $this->amount_type = $_REQUEST['amount_type'] ?? $this->amount_type;
        $this->user_id = $_REQUEST['user_id'] ?? $this->user_id;
        $this->vendor_id = $_REQUEST['vendor_id'] ?? $this->vendor_id;

        return true;
    }
    
    public function vendor_balance_data($user_id){
        $columns = "customer_vendors.mobile,customer_vendors.name,balance_update.accural_balance as balance,customer_vendors.address_line_1 as department";
        $sql = "
           
            left join accounts_last_updates as balance_update on balance_update.user_id = customer_vendors.user_id and 
            balance_update.account_id = :payable_account_id and balance_update.branch_id = '' and balance_update.service_id = '' and 
            balance_update.additional_service_id = '' and balance_update.connector_id = ''  
           
                where customer_vendors.id > :start ";

        $sql_data = array(
            ":start" => 0,
            ":payable_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_receivable_account(),

        );

        if ($this->active != 3){
            $sql .= " and customer_vendors.active = :active ";
            $sql_data[':active'] = $this->active;
        }

        if ($user_id){
            $sql .= " and customer_vendors.user_id = :user_id ";
            $sql_data[':user_id'] = $user_id;
        }

        if ($this->amount_type == 'without_zero'){
            $sql .= " and balance_update.accural_balance != :zero ";
            $sql_data[':zero'] = 0;
        }
        elseif ($this->amount_type == 'zero'){
            $sql .= " and (balance_update.accural_balance = :zero or balance_update.id is null) ";
            $sql_data[':zero'] = 0;
        }

        $sql .= " and customer_vendors.user_id like :user_id_like ";
        $sql_data[':user_id_like'] = (new common($this->assistant->crud->connection))->id_type("vendor")."%";


        $result = $this->assistant->crud->retriever("customer_vendors",$columns,$sql,$sql_data,true);

        foreach ($result as $index => $item){
            $item['balance'] = $this->assistant->number->amount($item['balance']);
            if ($item['balance'] < 0){
                $item['balance'] = abs($item['balance']);
            }
            elseif ($item['balance'] > 0){
                $item['balance'] = $this->assistant->number->amount($item['balance']);
            }

            $result[$index]['balance'] = $item['balance'];
        }

        return $result;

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
            $retriever = new retrieve($this->assistant->crud->connection);
            $this->form_data_collection();
            $string_instance = new StringAction();
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_property();
            $company_name = $setting_instance->company_name;
            $report_info = "<h4>$company_name</h4>";
            $report_info_array = array($company_name);

            $status_names = array(
                "Deactivate","Active",'',"All"
            );
            $report_info .= "<p>Status: ".$status_names[$this->active];
            $report_info_array[] = "Status: ".$status_names[$this->active];

            $report_info .= "<p>Amount type: ".$string_instance->readable_text($this->amount_type);
            $report_info_array[] = "Amount type: ".$string_instance->readable_text($this->amount_type);


            if ($this->user_id){
                $profile = $retriever->simple_controller_info($this->user_id);

                $report_info .= "<p>Rider: ".$profile['name'];
                $report_info_array[] = "Rider: ".$profile['name'];
            }

            if ($this->vendor_id){
                $profile = $retriever->simple_controller_info($this->vendor_id);

                $report_info .= "<p>Merchant: ".$profile['name'];
                $report_info_array[] = "Merchant: ".$profile['name'];
            }



            $debugger->add_property('report_info',$report_info);

            $footer_text = "";
            $profile = $retriever->simple_controller_info($this->assistant->client->logged_user_id());
            if ($profile){
                $footer_text .= "Generated by ".$profile['name'];
            }

            $footer_text .= " - on ".date("M d,Y H:i:s A");
            $debugger->add_property('print_time',$footer_text);

            $columns = "controllers.mobile,controllers.name,balance_update.accural_balance as balance,department_tag.tag as department";
            $sql = "
            left join tags as department_tag on department_tag.id = controllers.department 
            left join accounts_last_updates as balance_update on balance_update.user_id = controllers.user_id and 
            balance_update.account_id = :payable_account_id and balance_update.branch_id = '' and balance_update.service_id = '' and 
            balance_update.additional_service_id = '' and balance_update.connector_id = ''  
           
                where controllers.id > :start ";

            $sql_data = array(
                ":start" => 0,
                ":payable_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_payable_account(),

            );

            if ($this->active != 3){
                $sql .= " and controllers.active = :active ";
                $sql_data[':active'] = $this->active;
            }

            if ($this->user_id){
                $sql .= " and controllers.user_id = :user_id ";
                $sql_data[':user_id'] = $this->user_id;
            }

            if ($this->amount_type == 'without_zero'){
                $sql .= " and balance_update.accural_balance != :zero ";
                $sql_data[':zero'] = 0;
            }
            elseif ($this->amount_type == 'zero'){
                $sql .= " and (balance_update.accural_balance = :zero or balance_update.id is null) ";
                $sql_data[':zero'] = 0;
            }

            $sql .= " and controllers.user_id like :user_id_like ";
            $sql_data[':user_id_like'] = (new common($this->assistant->crud->connection))->id_type("worker")."%";


            if (!$this->user_id and !$this->vendor_id){
                $debugger->data = $this->assistant->crud->retriever("controllers",$columns,$sql,$sql_data,true);
                $debugger->data = array_merge($debugger->data,$this->vendor_balance_data($this->vendor_id));
            }
            else if (!$this->vendor_id and $this->user_id){
                $debugger->data = $this->assistant->crud->retriever("controllers",$columns,$sql,$sql_data,true);
            }
            else if ($this->vendor_id and !$this->user_id){
                $debugger->data = $this->vendor_balance_data($this->vendor_id);
            }


            $total_due = 0;
            $total_advance = 0;
            foreach ($debugger->data as $index => $item){
                $item['balance'] = $this->assistant->number->amount($item['balance']);
                if ($item['balance'] > 0){
                    $total_due += $item['balance'];
                    $item['balance'] = $this->assistant->number->negative_number($item['balance']);
                }
                elseif ($item['balance'] < 0){
                    $total_advance += abs($item['balance']);
                    $item['balance'] = abs($item['balance']);
                }

                $debugger->data[$index]['balance'] = $item['balance'];
            }

            $net_balance = $total_due - $total_advance;

            $debugger->add_property("equation",array(
                "total_due" => $total_due,
                "total_advance" => $total_advance,
                "net_balance" => $net_balance
            ));


            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $excel_rows[] = array("simple_row" => "Net to be paid out report");
                    foreach ($report_info_array as $line){
                        $excel_rows[] = array("simple_row" => $line);
                    }
                    $excel_rows[] = $debugger->data;

                    try{
                        $result = $excel_file_instance->excel_file_maker_by_group($excel_rows,"net_to_be_paid_out_report");                      if ($result->status){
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
            $debugger->add_error($exception->getMessage());
        }


        return $debugger;
    }
}
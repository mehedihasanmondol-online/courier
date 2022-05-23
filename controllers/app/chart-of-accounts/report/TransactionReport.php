<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/6/2021
 * Time: 11:19 AM
 */

class TransactionReport
{
    public $model;
    public $assistant;
    public $start_date = "";
    public $end_date = "";
    public $account_ids = array();
    public $user_ids = array();
    public $connector_ids = array();
    public $branch_ids = array();
    public $branch_item_ids = array();
    public $transaction_method = '';

    public $sale_reference = "";
    public $item_id = "";
    public $category_id = "";
    public $group_id = "";
    public $size_id = "";
    public $inventory_type_id = "";
    public $brand_id = "";
    public $report_tag = "";


    public $settings;
    public $limit = 200;


    public function __construct($connection = null)
    {

        $this->model = new App\Branch\Model\Branch();
        $this->assistant = new CommonAssistant($connection);
        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->settings->set_manufacture_item_additional_field();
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
        $this->user_ids = $_REQUEST['user_id'] ?? $this->user_ids;
        $this->branch_ids = $_REQUEST['branch_id'] ?? $this->branch_ids;

        $this->sale_reference = $_REQUEST['reference'] ?? $this->sale_reference;
        $this->item_id = $_REQUEST['item_id'] ?? $this->item_id;
        $this->category_id = $_REQUEST['category_id'] ?? $this->category_id;
        $this->group_id = $_REQUEST['group_id'] ?? $this->group_id;
        $this->size_id = $_REQUEST['size'] ?? $this->size_id;
        $this->inventory_type_id = $_REQUEST['inventory_type'] ?? $this->inventory_type_id;
        $this->brand_id = $_REQUEST['brand'] ?? $this->brand_id;
        $this->report_tag = $_REQUEST['report_tag'] ?? $this->report_tag;


        if (($this->inventory_type_id and !$this->size_id) or (!$this->inventory_type_id and $this->size_id)){
            if ($this->settings->item_additional_fields['size'] and $this->settings->is_manufacture_switch_on()){

                throw new Exception("Size and Inventory type required");


            }
        }




        if ($this->sale_reference){
            $this->connector_ids[] = $this->sale_reference;
        }

        if (!$this->account_ids){
            $this->account_ids = 'all';
        }

        if ($this->user_ids == 'all'){
            $this->user_ids = array();
        }
        if (!$this->user_ids){
            $this->user_ids = array();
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
            foreach ($account_types_data as $account){
                $this->account_ids[] = $account['id'];
            }
        }

        if (gettype($this->account_ids) != 'array'){
            $this->account_ids = $this->account_ids ? array($this->account_ids) : $this->account_ids;
        }

        if (gettype($this->user_ids) != 'array'){
            $this->user_ids = $this->user_ids ? array($this->user_ids) : $this->user_ids;
        }

        if (gettype($this->branch_ids) != 'array'){
            $this->branch_ids = $this->branch_ids ? array($this->branch_ids) : $this->branch_ids;
        }

        if (!$this->transaction_method){
            $this->transaction_method = "accural";
        }

        $item_filter_keys = array();

        if ($this->brand_id or $this->category_id or $this->group_id or $this->item_id){
            $sql = "left join items on items.item_id = branch_items.item_id 
            where branch_items.id > :initial
            ";
            $sql_data = array(
                ":initial" => 0
            );

            if ($this->item_id){
                $sql .= " and branch_items.item_id = :item_id ";
                $sql_data[':item_id'] = $this->item_id;
                $item_filter_keys[] = "Item";
            }

            if ($this->category_id){
                $sql .= " and items.category_id = :category_id ";
                $sql_data[':category_id'] = $this->category_id;
                $item_filter_keys[] = "Category";
            }
            if ($this->brand_id){
                $sql .= " and items.brand_id = :brand_id ";
                $sql_data[':brand_id'] = $this->brand_id;
                $item_filter_keys[] = "Brand";
            }
            if ($this->group_id){
                $sql .= " and items.group_id = :group_id ";
                $sql_data[':group_id'] = $this->group_id;
                $item_filter_keys[] = "Group";
            }
            if ($this->branch_ids){
                $join_branch_ids = $this->assistant->crud->sql_in_maker($this->branch_ids);
                $sql .= " and branch_items.branch_id in($join_branch_ids)";
            }

            $branch_items = $this->assistant->crud->retriever("branch_items","branch_items.branch_item_id" ,$sql,$sql_data,true);

            foreach ($branch_items as $branch_item){
                $this->branch_item_ids[] = $branch_item['branch_item_id'];
            }
        }
        if ($item_filter_keys and !$this->branch_item_ids){
            throw new Exception("Any item not found with ".join(", ",$item_filter_keys));
        }

        /// accounts ids overwrite by report tag

        if ($this->report_tag){
            $this->account_ids = array((new AccountsMask($this->assistant->crud->connection))->get_mask_id_by_label($this->report_tag));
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
            $report_action_instance = new ReportAction();
            $document_types = $document_type_instance->document_types;
            $document_type_options = array();
            foreach ($document_types as $document_type){
                $document_type_options = array_merge($document_type_options,$document_type['options']);
            }


            $account_per_loop = 1;
            $new_request = $_REQUEST['new_request'] ?? 1 ;
            $finished_account_index = $_REQUEST['finished_account_index'] ??  0;

            $process_data = array();

            if (!$new_request){
                $process_data = json_decode($_REQUEST['process_data'],true);
            }




            $account_heads_by_parent = (new AccountHead($this->assistant->crud->connection))->get_selected_accounts_heads_with_parent_info($this->account_ids);

            $ending_balance_date = $this->assistant->time->next_time(-1,0,0,'Y-m-d',$this->start_date." 00:00:00");


            $array_instance = new ArrayAction();

            $arranged_data = array();

            $account_alternate_name_instance = new AccountsAlternativeName();

            $assets_names = $account_alternate_name_instance->assets_names;
            $expense_names =$account_alternate_name_instance->expense_names;

            if (!$process_data){
                foreach ($account_heads_by_parent as $account){
                    $process_data[$account['id']] = array(
                        "offset" => 0,
                        "ending_balance" => 0,
                        "starting_balance" => 0,
                        "total_debit" => 0,
                        "total_credit" => 0,
                        "account_change" => 0,
                    );
                }
            }


            $loop_finish = 0;

            while (!$arranged_data){
                $current_loop_accounts = array();
                $current_ending_account_ids = array();


                for ($i=0;$i<$account_per_loop;$i++){
                    $current_account = $account_heads_by_parent[($finished_account_index+$i)] ?? array();
                    if ($current_account){
                        $current_loop_accounts[] = $current_account;
                        if (!$this->assistant->number->amount($process_data[$current_account['id']]['starting_balance'])){
                            $current_ending_account_ids[] = $current_account['id'];
                        }

                    }
                    else{
                        $loop_finish = 1;
                    }

                }

                if (!$loop_finish){
                    $last_ending_balances = array();
                    if ($current_ending_account_ids){
                        $last_ending_balances = (new AccountsEndingBalance($this->assistant->crud->connection))->get_ending_balances($current_ending_account_ids,$this->branch_ids,$this->user_ids,$this->branch_item_ids, $this->transaction_method,$ending_balance_date,array(),$this->connector_ids,$this->inventory_type_id,$this->size_id);

                    }

                    foreach ($current_loop_accounts as $account){

                        $ending_balance_data = $array_instance->query_in_array($last_ending_balances,array(
                            "account_id" => $account['id']
                        ),true);

                        $ending_balance = $report_action_instance->amount_collector($ending_balance_data);

                        if (!$ending_balance_data){
                            $ending_balance = $process_data[$account['id']]['ending_balance'];
                        }


                        $ending_balance = $this->assistant->number->amount($ending_balance);
                        $starting_balance = $ending_balance;

                        $account_change = 0;

                        $total_debit = 0;
                        $total_credit = 0;



                        $filter_data = (new Accounts($this->assistant->crud->connection))->get_report_accounts(array($account['id']),$this->branch_ids,$this->user_ids,$this->branch_item_ids,$this->transaction_method,$this->start_date,$this->end_date,array(),$this->connector_ids,false,
                            $process_data[$account['id']]['offset'],
                            $this->limit,false,$this->inventory_type_id,$this->size_id
                        );

                        if (!$filter_data){
                            $finished_account_index++;
                        }


                        array_multisort(array_column($filter_data, 'time'), SORT_ASC, $filter_data);
                        foreach ($filter_data as $index => $item){
                            $filter_data[$index]['amount'] = $this->assistant->number->amount($item['amount']);
                            $document_type = $array_instance->filter_in_array($document_types,array('id' => $item['document_type']),false);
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
                                "account_name" => $account['name'],
                                "account_id" => $account['id'],
                                "path" => "Under: ".$account['grand_parent_name']." > ".$account['parent_name'],
                                "total_debit" => $this->assistant->number->amount($total_debit),
                                "total_credit" => $this->assistant->number->amount($total_credit),
                                "ending_balance" => $this->assistant->number->amount($ending_balance),
                                "starting_balance" => $starting_balance,
                                "account_change" => $this->assistant->number->amount($account_change),
                                "rows" => $filter_data,
                            );
                        }
                        $process_data[$account['id']] = array(
                            "starting_balance" => $starting_balance,
                            "ending_balance" => $ending_balance,
                            "total_debit" => $total_debit,
                            "total_credit" => $total_credit,
                            "account_change" => $account_change,
                            "offset" => $process_data[$account['id']]['offset'] + $this->limit,
                        );



                    }
                }

                else{
                    break;
                }

            }


            $debugger->add_property('finished_account_index',$finished_account_index);
            $debugger->add_property('finish',$loop_finish);
            $debugger->add_property("process_data",$process_data);

            $retriever = new retrieve($this->assistant->crud->connection);
            $string_instance = new StringAction();
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_property();
            $company_name = $setting_instance->company_name;
            $report_info = "<h4>$company_name</h4>";
            $report_info_array = array($company_name);
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00"));


            if ($this->branch_ids){
                $branch_info = $retriever->branch_info($this->branch_ids[0]);
                if ($branch_info){
                    $report_info .= "<p>".": ".$branch_info['name'];
                    $report_info_array[] = ": ".$branch_info['name'];
                }

            }
            else{
                $report_info .= "<p>Branch: All";
                $report_info_array[] = "Branch: All";
            }

            $report_info .= "<p>Report type: ".$string_instance->readable_text($this->transaction_method);
            $report_info_array[] = "Report type: ".$string_instance->readable_text($this->transaction_method);

            $profile_instance = new Profile($this->assistant->crud->connection);
            if ($this->user_ids){
                $profile = $retriever->simple_controller_info($this->user_ids[0]);

                if ($profile){
                    $report_info .= "<p>Contact: ".$profile['name'];
                    $report_info_array[] = "Contact: ".$profile['name'];
                }

            }

            if (count($this->account_ids) == 1){
                $account_head_instance = new AccountHead($this->assistant->crud->connection);
                $account_head_instance->update_properties($this->account_ids[0]);
                $report_info .= "<p>Accounts: ".$account_head_instance->name;
                $report_info_array[] = "Accounts: ".$account_head_instance->name;
                
            }

            $item_instance = new Item($this->assistant->crud->connection);
            if ($this->item_id){
                $item_instance->update_properties($this->item_id);

                $report_info .= "<p>Item: ".$item_instance->name;
                $report_info_array[] = "Item: ".$item_instance->name;
            }
            if ($this->sale_reference){
                $profile = $retriever->simple_controller_info($this->sale_reference,"name");

                if ($profile){
                    $report_info .= "<p>Reference: ".$profile['name'];
                    $report_info_array[] = "Reference: ".$profile['name'];
                }

            }
            $tag_ids = array($this->group_id,$this->category_id,$this->inventory_type_id,$this->size_id,$this->brand_id);
            $tags = (new Tag($this->assistant->crud->connection))->get_list_by_tag_ids($tag_ids);
            foreach ($tags as $tag_info){
                $report_info .= "<p>".$string_instance->readable_text($tag_info['type']).": ".$tag_info['tag'];
                $report_info_array[] = "<p>".$string_instance->readable_text($tag_info['type']).": ".$tag_info['tag'];
            }


            $report_info .= "<p>Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");
            $report_info_array[] = "Date range: ".$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00");


            $debugger->add_property('report_info',$report_info);

            $footer_text = "";

            $profile = $retriever->simple_controller_info($this->assistant->client->logged_user_id());
            if ($profile){
                $footer_text .= "Generated by ".$profile['name'];
            }


            $footer_text .= " - on ".date("M d,Y H:i:s A");
            $debugger->add_property('print_time',$footer_text);
            $debugger->add_property('date_range_string',$this->assistant->time->text_date_time("M d,Y",$this->start_date." 00:00:00")." to ".$this->assistant->time->text_date_time("M d,Y",$this->end_date." 00:00:00"));


            $debugger->data = $arranged_data;
            if ($export){
                $excel_rows = array();
                if ($debugger->data){
                    $excel_file_instance = new ExcelFile($this->assistant->crud->connection);
                    $report_title = "Transaction";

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
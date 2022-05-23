<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 9:09 PM
 */

class AccountsManager
{
    public $assistant;
    public $registries = array();

    public $business_type_id = "";
    public $document_type_option_id = "";
    public $branch_id = "";
    public $document_id = "";

    public $account_ids = array();
    public $document_element_ids = array();
    public $user_ids = array();
    public $connector_ids= array();
    public $branch_item_ids = array();
    public $combined_stock_ids = array();
    public $branch_item_stock_type_ids = array();
    public $additional_service_ids = array();
    public $transaction_methods = array();

    public $accounts_entries = array();
    public $time ;
    public $document_base_stock_update_instance;
    public $settings;
    public $array_instance;
    public $elements_map = array();

    public $bank_cash_account_ids = array();
    public $business_category_type = "finance";
    public $element_transaction_record = true;
    public $cogs_generate = true;

    public $item_stock_type_instance;


    public function __construct($connection=null,$document_id,$business_type_id,$branch_id,$document_type_option_id,$element_transaction_record=true,$time=null,$cogs_generate=true)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->element_transaction_record = $element_transaction_record;
        $this->cogs_generate = $cogs_generate;

        $this->item_stock_type_instance = new ItemStockType();

        $this->settings = new Setting($this->assistant->crud->connection);
        $this->settings->update_property();
        $this->settings->update_item_additional_fields_property();
        $this->settings->update_required_document_property();
        $this->settings->set_manufacture_item_additional_field();

        $this->time = $this->assistant->time->current_time_stamp();

        if ($this->settings->form_issue_date_is_current_date and isset($_REQUEST['issue_date'])){
            $this->time = $_REQUEST['issue_date']." ".date("H:i:s");
        }


        if ($time){
            $this->time = $time;
        }

        $this->document_id = $document_id;
        $this->branch_id = $branch_id;
        $this->document_type_option_id  = $document_type_option_id;
        $this->business_type_id = $business_type_id;
        $this->array_instance = new ArrayAction();

        $business_category_instance = new BusinessType($this->assistant->crud->connection);
        $business_category_instance->update_properties($this->business_type_id);
        if ($business_category_instance->stock_category){
            $this->business_category_type = 'stock';
        }

        $this->elements_map = (new DocumentElementsInAccounts($this->assistant->crud->connection))->get_element_maps($this->business_type_id,$this->document_type_option_id);

        $this->document_base_stock_update_instance = new DocumentBaseStockUpdate($this->assistant->crud->connection,$this->branch_id);

        foreach ($this->item_stock_type_instance->types as $type){
            $this->branch_item_stock_type_ids[$type['additional_field_key']] = array();
        }
    }

    public function add_registry($document_element_id,$user_id,$service_id,$amount,$description,$additional_service_id='',$connector_id='',$subjective_amount=0,$secondary_alternate_account_id=0,$tag=''){
        //tag will be cash,cash_equivalent etc
        /// subjection amount ex:
        /// document base stock item rate
        /// vat required amount like sale 100, 10% vat 10 now the subjective amount here is 100
        /** collection,payment, income,expense map করার সময় এ যেহেতু secondary account select করতে হয়। তাই dyamic ভাবে যে account select করা হয়েছে সেটা secondary account এর সাথে replace করে দিতে হবে।*/

        if ($amount){
            $this->registries[] = (new AccountsRegistryMeta($document_element_id,$user_id,$service_id,$this->assistant->number->amount($amount,2),$description,$additional_service_id,$connector_id,$secondary_alternate_account_id,$this->assistant->number->amount($subjective_amount,2),$tag))->get_meta();

        }

    }


    public function prepare_accounts_data(){

        /// document base stock action perform also need this place for optimization
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->business_type_id);
        $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$get_mask_list);
        $id_information = new IdInformation();
        $document_base_stock_instance =  new DocumentBaseStock($this->assistant->crud->connection);


        foreach ($this->registries as $registry){

            $this->document_element_ids[] = $registry['document_element_id'];

            ////size,inventory type
            $line_additional_service_ids = explode(',',$registry['additional_service_id']);
            if ($registry['additional_service_id']){
                $this->additional_service_ids = array_merge($this->additional_service_ids,$line_additional_service_ids);
            }

            ///admin,sale person,doctor,coordinator
            $line_connector_ids = explode(',',$registry['connector_id']);
            if ($registry['connector_id']){
                $this->connector_ids = array_merge($this->connector_ids,$line_connector_ids);
            }


            if ($registry['user_id']){
                if ($id_information->id_type_name($registry['user_id']) == "customer" or $id_information->id_type_name($registry['user_id']) == "vendor"){
                    $this->user_ids[] = $registry['user_id'];
                }
            }

            if ($registry['service_id']){
                if ($id_information->id_type_name($registry['service_id']) == "branch_item"){
                    $this->branch_item_ids[] = $registry['service_id'];
                }

            }


            foreach ($line_additional_service_ids as $additional_service_id){

                foreach ($this->item_stock_type_instance->types as $type){
                    if ($id_information->id_type_name($additional_service_id) == "branch_item_".$type['additional_field_key']){
                        $this->branch_item_stock_type_ids[$type['additional_field_key']][] = $additional_service_id;
                    }
                }

                if ($id_information->id_type_name($additional_service_id) == "combined_additional_stock"){
                    $this->combined_stock_ids[] = $additional_service_id;
                }

            }



            $get_maps = $this->array_instance->query_in_array($this->elements_map,array(
                "document_element_id" => $registry['document_element_id']
            ),true);

            foreach ($get_maps as $map){
                $account_id = $map['account_selection_type'] == 'secondary_account' ? $registry['secondary_alternate_account_id'] : $map['accounts_id'];


                foreach (array_unique(array_merge($line_additional_service_ids,array(''))) as $additional_service_id){

                    foreach (array_unique(array_merge($line_connector_ids,array(''))) as $connector_id) {

                        $this->accounts_entries[] = (new AccountsMeta(
                            $account_id,
                            $registry['description'], $registry['amount'], $this->branch_id, $registry['user_id'],
                            $registry['service_id'],$connector_id,$additional_service_id, $this->time, $this->document_id, $map['transaction_method'],
                            $map['transaction_type'],
                            1, 0, $registry['subjective_amount'], $registry['document_element_id']
                        ))->get_meta();

                        //// if its cash type payment/collection then extra cash entry required

                        if ($registry['tag'] == 'cash' and $map['transaction_method'] == 'cash_equivalent') {
                            $this->accounts_entries[] = (new AccountsMeta(
                                $account_id,
                                $registry['description'], $registry['amount'], $this->branch_id, $registry['user_id'],
                                $registry['service_id'],$connector_id,$additional_service_id, $this->time, $this->document_id, 'cash',
                                $map['transaction_type'],
                                1, 0, $registry['subjective_amount'], $registry['document_element_id']
                            ))->get_meta();
                            $this->transaction_methods[] = 'cash';

                        }
                    }
                }


                $this->account_ids[] = $account_id;
                $this->transaction_methods[] = $map['transaction_method'];

                if ($registry['service_id']){
                    $stock_create = false;
                    $stock_update = false;

                    $additional_stock_id = '';
                    foreach ($line_additional_service_ids as $line_additional_service_id){
                        if ($this->settings->item_additional_fields['size'] and $this->settings->is_manufacture_switch_on()){
                            if ($id_information->id_type_name($line_additional_service_id) == 'combined_additional_stock'){
                                $additional_stock_id = $line_additional_service_id;
                            }
                            break;
                        }
                        elseif ($this->settings->item_additional_fields['size']){
                            if ($id_information->id_type_name($line_additional_service_id) == 'branch_item_size'){
                                $additional_stock_id = $line_additional_service_id;
                            }
                            break;
                        }
                        elseif ($this->settings->is_manufacture_switch_on()){
                            if ($id_information->id_type_name($line_additional_service_id) == 'branch_item_inventory_type'){
                                $additional_stock_id = $line_additional_service_id;
                            }
                            break;
                        }



                    }

                    if ($id_information->id_type_name($registry['service_id']) == 'branch_item' and $account_id == $stock_account){
                        if ($map['transaction_type'] == 'debit'){
                            if ($registry['amount'] > 0){
                                $stock_create = true;
                            }
                            else{
                                $stock_update = true;
                            }

                        }
                        elseif ($map['transaction_type'] == 'credit'){

                            if ($registry['amount'] > 0){
                                $stock_update = true;
                            }
                            else{
                                $stock_create = true;
                            }

                        }
                    }



                    if ($stock_create){
                        $document_base_stock_instance->branch_item_id = $registry['service_id'];
                        $document_base_stock_instance->additional_stock_id = $additional_stock_id;
                        $document_base_stock_instance->rate = $registry['subjective_amount'];
                        $document_base_stock_instance->stock = abs($registry['amount']);
                        $document_base_stock_instance->document_id = $this->document_id;
                        $document_base_stock_instance->branch_id = $this->branch_id;
                        $document_base_stock_instance->active = 1;
                        $document_base_stock_instance->create();
                    }
                    if ($stock_update){
                        $this->document_base_stock_update_instance->add_item_requirement($registry['service_id'],abs($registry['amount']),$registry['document_element_id'],$line_additional_service_ids,$registry['description'],$additional_stock_id,$line_connector_ids);

                    }


                }


            }

        }

        $this->user_ids[] = "";
        $this->additional_service_ids[] = "";
        $this->connector_ids[] = "";
        $this->branch_item_ids[] = "";

        $this->account_ids = array_unique($this->account_ids);
        $this->additional_service_ids = array_unique($this->additional_service_ids);
        $this->user_ids = array_unique($this->user_ids);
        $this->connector_ids = array_unique($this->connector_ids);
        $this->branch_item_ids = array_unique($this->branch_item_ids);

        $this->document_element_ids = array_unique($this->document_element_ids);

        $this->transaction_methods = array_unique($this->transaction_methods);
        foreach ($this->branch_item_stock_type_ids as $key => $list){
            $this->branch_item_stock_type_ids[$key] = array_unique($list);
        }
    }

    public function cogs_data_prepare(){
        $array_instance = new ArrayAction();
        $this->document_base_stock_update_instance->sync_stocks();
        if ($this->document_base_stock_update_instance->sync_data){
            foreach ($array_instance->query_in_array($this->document_base_stock_update_instance->sync_data,array("expected_amount" => "0"),true,">") as $index => $item){
                //below line for which item pending for stock match

                $pending_index = $array_instance->filter_in_array($this->document_base_stock_update_instance->adjustable_items,array(
                    "branch_item_id" => $item['branch_item_id'],
                    "additional_stock_id" => $item['additional_stock_id'],
                ),true,false,true);
                if ($pending_index){
                    foreach ($pending_index as $p_index => $pending){
                        $this->document_base_stock_update_instance->adjustable_items[$p_index]['expected_amount'] = $item['expected_amount'];
                    }
                }
                else{
                    $this->document_base_stock_update_instance->adjustable_items[] = array(
                        "expected_amount" => $item['expected_amount'],
                        "branch_item_id" => $item['branch_item_id'],
                        "additional_stock_id" => $item['additional_stock_id'],
                    );
                }


                $items = $array_instance->query_in_array($this->document_base_stock_update_instance->stocks,array(
                    "branch_item_id" => $item['branch_item_id'],
                    "additional_stock_id" => $item['additional_stock_id'],
                ),true);

                $this->document_base_stock_update_instance->sync_data[$index]['offset'] = $item['offset'] + $this->document_base_stock_update_instance->item_per_line;


                $have_pending = 0;
                $purchase_price = 0;
                foreach ($items as $dc_item){
                    if ($dc_item['stock'] >= $item['expected_amount']){
                        $this->document_base_stock_update_instance->sync_data[$index]['adjustment_items'][] = array(
                            "id" => $dc_item['id'],
                            "amount" => $item['expected_amount']
                        );


                        $this->document_base_stock_update_instance->total_adjusted++;
                        $purchase_price += $dc_item['rate'] * $item['expected_amount'];

                        $item['expected_amount'] = 0;

                        $have_pending = 0;

                        //below line for clear item pending for stock match
                        $pending_index = $array_instance->filter_in_array($this->document_base_stock_update_instance->adjustable_items,array(
                            "branch_item_id" => $item['branch_item_id'],
                            "additional_stock_id" => $item['additional_stock_id'],
                        ),true,false,true);
                        foreach ($pending_index as $p_index => $pending){
                            unset($this->document_base_stock_update_instance->adjustable_items[$p_index]);
                        }



                    }
                    else{
                        $this->document_base_stock_update_instance->sync_data[$index]['expected_amount'] = $item['expected_amount'] - $dc_item['stock'];

                        $this->document_base_stock_update_instance->sync_data[$index]['adjustment_items'][] = array(
                            "id" => $dc_item['id'],
                            "amount" => $dc_item['stock']
                        );

                        $purchase_price += $dc_item['rate'] * $dc_item['stock'];

                        $item['expected_amount'] = $item['expected_amount'] - $dc_item['stock'];


                        $have_pending = 1;

                        //below line for which item pending for stock match
                        $this->document_base_stock_update_instance->adjustable_items[$item['branch_item_id']] = $item['expected_amount'];

                        $pending_index = $array_instance->filter_in_array($this->document_base_stock_update_instance->adjustable_items,array(
                            "branch_item_id" => $item['branch_item_id'],
                            "additional_stock_id" => $item['additional_stock_id'],
                        ),true,false,true);
                        foreach ($pending_index as $p_index => $pending){
                            $this->document_base_stock_update_instance->adjustable_items[$p_index]['expected_amount'] = $item['expected_amount'];
                        }


                    }

                    if (!$have_pending){
                        break;
                    }
                }

                $this->document_base_stock_update_instance->sync_data[$index]['purchase_price'] = $purchase_price;


            }
        }

        

    }

    public function cogs_document_base_stock_adjustment(){


        $total_item = count($this->document_base_stock_update_instance->sync_data);
        if ($total_item){
            while (true){
                $this->cogs_data_prepare();

                $this->document_base_stock_update_instance->loop++;

                if ( $total_item == $this->document_base_stock_update_instance->total_adjusted){
                    break;
                }
                if ($this->document_base_stock_update_instance->max_loop == $this->document_base_stock_update_instance->loop){
                    break;
                }

            }

            $this->document_base_stock_update_instance->update();
        }
    }

    public function pending_stock_adjustment_checker(){
        $debugger = new Debugger();
        $branch_item_instance = new BranchItem($this->assistant->crud->connection);
        $array_instance = new ArrayAction();
        $total_item = count($this->document_base_stock_update_instance->sync_data);
        if ( $total_item != $this->document_base_stock_update_instance->total_adjusted){

            $branch_instance = new Branch($this->assistant->crud->connection);
            $branch_instance->update_properties($this->branch_id);

            $debugger->add_message('Document base stock not matched');
            $debugger->add_message("Branch name: ".$branch_instance->name);
            $debugger->add_message("Branch id: ".$branch_instance->branch_id);
            $debugger->add_message("Accounts entry time: ".$this->time);

            /// error make by item name
            $branch_items_ids = array();
            foreach ($this->document_base_stock_update_instance->adjustable_items as $item){
                $branch_items_ids[] = $item['branch_item_id'];
            }

            $stock_items = $branch_item_instance->get_stocks($branch_items_ids);
            //            $this->assistant->print_array($this->document_base_stock_update_instance->adjustable_items);

            foreach ($this->document_base_stock_update_instance->adjustable_items as $adjustable_item){
                $stock_item = $array_instance->filter_in_array($stock_items,array(
                    "branch_item_id" => $adjustable_item['branch_item_id']
                ),false);
                if ($stock_item){
                    if ($this->settings->item_additional_fields['size'] and $this->settings->is_manufacture_switch_on()){
                        $additional_stock = $array_instance->query_in_array($stock_item['combines_stocks'],array(
                            "combined_stock_id" => $adjustable_item['additional_stock_id']
                        ));
                        if ($additional_stock){
                            $debugger->add_message("Document base stock doesn't match of ".$stock_item['name']." and its need ".$adjustable_item['expected_amount']." ".$stock_item['unit_name']." too "." and its have ".$this->assistant->number->amount($additional_stock['stock'])." ".$stock_item['unit_name']);

                        }
                    }
                    elseif ($this->settings->item_additional_fields['size']){
                        $additional_stock = $array_instance->query_in_array($stock_item['sizes'],array(
                            "branch_item_size_id" => $adjustable_item['additional_stock_id']
                        ));
                        if ($additional_stock){
                            $debugger->add_message("Document base stock doesn't match of ".$stock_item['name']." and its need ".$adjustable_item['expected_amount']." ".$stock_item['unit_name']." too "." and its have ".$this->assistant->number->amount($additional_stock['stock'])." ".$stock_item['unit_name']);

                        }
                    }
                    elseif ($this->settings->is_manufacture_switch_on()){
                        $additional_stock = $array_instance->query_in_array($stock_item['inventory_types'],array(
                            "branch_item_size_id" => $adjustable_item['additional_stock_id']
                        ));
                        if ($additional_stock){
                            $debugger->add_message("Document base stock doesn't match of ".$stock_item['name']." and its need ".$adjustable_item['expected_amount']." ".$stock_item['unit_name']." too "." and its have ".$this->assistant->number->amount($additional_stock['stock'])." ".$stock_item['unit_name']);

                        }
                    }
                    else{
                        $debugger->add_message("Document base stock doesn't match of ".$stock_item['name']." and its need ".$adjustable_item['expected_amount']." ".$stock_item['unit_name']." too "." and its have ".$this->assistant->number->amount($stock_item['stock'])." ".$stock_item['unit_name']);

                    }



                }
            }


            $debugger->add_message(json_encode($this->document_base_stock_update_instance->adjustable_items));

        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }

    public function cogs_accounts_entry(){
        $debugger = new Debugger();
        $id_information_instance = new IdInformation();

        if ($this->document_base_stock_update_instance->sync_data){
            $array_instance = new ArrayAction();
            $document_instance = new Document($this->assistant->crud->connection);
            $document_instance->update_properties($this->document_id);

            $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$this->settings->business_type_id,$this->branch_id,$this->document_type_option_id,false,$this->time);

            $document_element_id = 0;

            if ($this->document_type_option_id == 7){
                $document_element_id = 71;
            }
            elseif ($this->document_type_option_id == 8){
                $document_element_id = 72;
            }
            elseif ($this->document_type_option_id == 10){
                $document_element_id = 70;

            }
            elseif ($this->document_type_option_id == 3){
                $document_element_id = 73;
            }
            elseif ($this->document_type_option_id == 4){
                $document_element_id = 74;
            }
            elseif ($this->document_type_option_id == 13){
                $document_element_id = 75;
            }



            foreach ($this->document_base_stock_update_instance->sync_data as $item){
                ///only branch item not branch item size
                if ($id_information_instance->id_type_name($item['branch_item_id']) == 'branch_item' and $document_element_id){
                    // purchase account entry
                    $accounts_manager_instance->add_registry($document_element_id,$document_instance->receiver_id,$item['branch_item_id'],$item['purchase_price'],"Cost of goods sold price => ".$item['description'],join(",",$item['additional_service_ids']),join(",",$item['connector_ids']));

                }

                //// subjective amount replace by purchase price update of document element record for cost goods sold when delete reverse
                foreach ($array_instance->filter_in_array($this->registries,array(
                    "document_element_id" => $item['document_element_id'],
                    "service_id" => $item['branch_item_id'],
                    "additional_service_id" => join(",",$item['additional_service_ids']),
                    "connector_id" => join(",",$item['connector_ids']),
                ),true,false,true) as $index => $map_item){

                    $subjective_amount = 0;
                    if($this->assistant->number->is_divisional($item['purchase_price'],$item['expected_amount'])){
                        $subjective_amount = $item['purchase_price'] / $item['expected_amount'];
                    }
                    $this->registries[$index]['subjective_amount'] = $subjective_amount;

                }

            }
            $response = $accounts_manager_instance->execute();
            if (!$response->status){
                $debugger->merge_issues_from_other($response);
            }
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }
        return $debugger;
    }

    public function insert_accounts(){
        $accounts_instance = new Accounts($this->assistant->crud->connection);
        foreach ($this->accounts_entries as $entry){
            if ($this->assistant->number->amount($entry['amount'])){
                $accounts_instance->document_id = $entry['document_id'];
                $accounts_instance->branch_id = $entry['branch_id'];
                $accounts_instance->time = $entry['time'];
                $accounts_instance->subjective_amount = $this->assistant->number->amount($entry['subjective_amount']);
                $accounts_instance->ending_balance_calculate = $this->assistant->number->amount($entry['ending_balance_calculate']);
                $accounts_instance->active = $entry['active'];
                $accounts_instance->transaction_type = $entry['transaction_type'];
                $accounts_instance->transaction_method = $entry['transaction_method'];

                $accounts_instance->user_id = $entry['user_id'];
                $accounts_instance->service_id = $entry['service_id'];
                $accounts_instance->additional_service_id = $entry['additional_service_id'];
                $accounts_instance->connector_id = $entry['connector_id'];

                $accounts_instance->amount = $this->assistant->number->amount($entry['amount']);
                $accounts_instance->account_id = $entry['account_id'];
                $accounts_instance->description = $entry['description'];
                $accounts_instance->document_element_id = $entry['document_element_id'];
                $accounts_instance->create();
            }

        }
    }

    public function insert_document_element_transaction(){
        $document_element_transaction_instance = new DocumentElementTransaction($this->assistant->crud->connection);
        foreach ($this->registries as $registry){
            if ($this->assistant->number->amount($registry['amount'])){
                $document_element_transaction_instance->document_id = $this->document_id;
                $document_element_transaction_instance->branch_id = $this->branch_id;
                $document_element_transaction_instance->time = $this->time;
                $document_element_transaction_instance->subjective_amount = $this->assistant->number->amount($registry['subjective_amount']);
                $document_element_transaction_instance->amount = $this->assistant->number->amount($registry['amount']);
                $document_element_transaction_instance->description = $registry['description'];
                $document_element_transaction_instance->document_element_id = $registry['document_element_id'];
                $document_element_transaction_instance->secondary_alternate_account_id = $registry['secondary_alternate_account_id'];

                $document_element_transaction_instance->user_id = $registry['user_id'];
                $document_element_transaction_instance->additional_service_id = $registry['additional_service_id'];
                $document_element_transaction_instance->service_id = $registry['service_id'];
                $document_element_transaction_instance->connector_id = $registry['connector_id'];

                $document_element_transaction_instance->business_category_type = $this->business_category_type;
                $document_element_transaction_instance->document_type_option_id = $this->document_type_option_id;
                $document_element_transaction_instance->tag = $registry['tag'];
                $document_element_transaction_instance->create();
            }

        }
    }


    public function assign_accounts_last_updates(){
        $accounts_last_update_instance = new AccountsLastUpdate($this->assistant->crud->connection);
         foreach ($this->account_ids as $account_id){
            if ($account_id){
                foreach ($this->user_ids as $user_id){
                    foreach ($this->branch_item_ids as $branch_item_id) {
                        foreach ($this->connector_ids as $connector_id) {
                            foreach ($this->additional_service_ids as $additional_service_id) {
                                foreach (array_unique(array($this->branch_id, "")) as $branch_id) {
                                    $accounts_last_update_instance->branch_id = $branch_id;
                                    $accounts_last_update_instance->account_id = $account_id;
                                    $accounts_last_update_instance->user_id = $user_id;
                                    $accounts_last_update_instance->service_id = $branch_item_id;
                                    $accounts_last_update_instance->connector_id = $connector_id;
                                    $accounts_last_update_instance->additional_service_id = $additional_service_id;

                                    $accounts_last_update_instance->update_properties($account_id, $branch_id, $user_id,$branch_item_id, $additional_service_id,$connector_id);

                                    if (!$accounts_last_update_instance->assigned) {
                                        $accounts_last_update_instance->add();
                                        $last_updates[] = array(
                                            "branch_id" => $branch_id,
                                            "account_id" => $account_id,
                                            "user_id" => $user_id,
                                            "service_id" => $branch_item_id,
                                            "connector_id" => $connector_id,
                                            "additional_service_id" => $additional_service_id
                                        );
                                    }


                                }
                            }
                        }
                    }
                }

            }


        }

    }

    public function change_accounts_last_updates(){
        $array_instance = new ArrayAction();
        $accounts_last_update_instance = new AccountsLastUpdate($this->assistant->crud->connection);
        $accounts_head_instance = new AccountHead($this->assistant->crud->connection);
        $accounts_heads = $accounts_head_instance->get_accounts_parent_names($this->account_ids,$this->business_type_id);
        $account_alternate_names = new AccountsAlternativeName();
        $assets_names = $account_alternate_names->assets_names;
        $expense_names = $account_alternate_names->expense_names;
        foreach ($this->account_ids as $account_id){
            $account = $array_instance->query_in_array($accounts_heads,array(
                "id" => $account_id
            ));

            if ($account){
                foreach ($this->user_ids as $user_id){
                    foreach ($this->branch_item_ids as $branch_item_id) {
                        foreach ($this->connector_ids as $connector_id) {
                            foreach ($this->additional_service_ids as $additional_service_id) {
                                foreach (array_unique(array($this->branch_id, "")) as $branch_id) {
                                    foreach ($this->transaction_methods as $transaction_method) {

                                        //policy 1
                                        $filter_array = array(
                                            "account_id" => $account_id,
                                            "transaction_method" => $transaction_method,
                                            "additional_service_id" => $additional_service_id,
                                            "connector_id" => $connector_id,
                                        );

                                        if ($branch_id) {
                                            $filter_array['branch_id'] = $branch_id;
                                        }
                                        if ($user_id) {
                                            $filter_array['user_id'] = $user_id;
                                        }
                                        if ($branch_item_id) {
                                            $filter_array['service_id'] = $branch_item_id;
                                        }

//
                                        $filter_entries = $array_instance->query_in_array($this->accounts_entries, $filter_array, true);


                                        $total_debit = 0;
                                        $total_credit = 0;
                                        $balance = 0;

                                        if (
                                            strlen($array_instance->index_number_in_list($assets_names, strtolower($account['grand_parent_name']))) or
                                            strlen($array_instance->index_number_in_list($expense_names, strtolower($account['grand_parent_name'])))
                                        ) {
                                            foreach ($filter_entries as $entry) {
                                                if ($entry['transaction_type'] == "debit") {
                                                    $total_debit += $entry['amount'];
                                                    $balance += $entry['amount'];
                                                } else {
                                                    $total_credit += $entry['amount'];
                                                    $balance -= $entry['amount'];
                                                }

                                            }
                                        } else {
                                            foreach ($filter_entries as $entry) {
                                                if ($entry['transaction_type'] == "credit") {
                                                    $total_credit += $entry['amount'];
                                                    $balance += $entry['amount'];
                                                } else {
                                                    $total_debit += $entry['amount'];
                                                    $balance -= $entry['amount'];
                                                }

                                            }
                                        }


                                        $accounts_last_update_instance->branch_id = $branch_id;
                                        $accounts_last_update_instance->user_id = $user_id;
                                        $accounts_last_update_instance->account_id = $account_id;
                                        $accounts_last_update_instance->service_id = $branch_item_id;
                                        $accounts_last_update_instance->additional_service_id = $additional_service_id;
                                        $accounts_last_update_instance->connector_id = $connector_id;

                                        $balance = $this->assistant->number->amount($balance, 2);
                                        $total_credit = $this->assistant->number->amount($total_credit, 2);
                                        $total_debit = $this->assistant->number->amount($total_debit, 2);

                                        if ($transaction_method == "accural") {
                                            $accounts_last_update_instance->increase_values($this->assistant->number->amount($balance), 0, 0, $this->assistant->number->amount($total_credit), 0, 0, $this->assistant->number->amount($total_debit), 0, 0);
                                        } elseif ($transaction_method == "cash_equivalent") {
                                            $accounts_last_update_instance->increase_values(0, $this->assistant->number->amount($balance), 0, 0, $this->assistant->number->amount($total_credit), 0, 0, $this->assistant->number->amount($total_debit), 0);
//
                                        } elseif ($transaction_method == "cash") {
                                            /// cash equivalent will be updated positively
                                            $accounts_last_update_instance->increase_values(0, 0, $this->assistant->number->amount($balance), 0, 0, $this->assistant->number->amount($total_credit), 0, 0, $this->assistant->number->amount($total_debit));
//
                                        }

                                    }
                                }
                            }
                        }
                    }


                }


            }
            else{
//                throw new Exception("Account head not found");
            }

        }

    }

    public function insert_accounts_ending_balances(){
        $accounts_last_update_instance = new AccountsLastUpdate($this->assistant->crud->connection);
        $ending_balance_instance = new AccountsEndingBalance($this->assistant->crud->connection);


        foreach ($this->account_ids as $account_id){
            foreach ($this->user_ids as $user_id){
                foreach ($this->additional_service_ids as $additional_service_id){
                    foreach ($this->branch_item_ids as $branch_item_id) {
                        foreach ($this->connector_ids as $connector_id) {
                            foreach (array_unique(array($this->branch_id, "")) as $branch_id) {
                                $accounts_last_update_instance->update_properties($account_id, $branch_id, $user_id,$branch_item_id, $additional_service_id,$connector_id);

                                if ($accounts_last_update_instance->assigned) {
                                    $ending_balance_instance->update_properties($branch_id, $user_id,$branch_item_id, $account_id, $this->assistant->time->text_date_time("Y-m-d", $this->time), $additional_service_id,$connector_id);
                                    $ending_balance_instance->branch_id = $branch_id;
                                    $ending_balance_instance->account_id = $account_id;
                                    $ending_balance_instance->user_id = $user_id;
                                    $ending_balance_instance->service_id = $branch_item_id;
                                    $ending_balance_instance->additional_service_id = $additional_service_id;
                                    $ending_balance_instance->connector_id = $connector_id;
                                    $ending_balance_instance->time = $this->time;


                                    $ending_balance_instance->cash_balance = $accounts_last_update_instance->cash_balance;
                                    $ending_balance_instance->total_cash_balance_credit = $accounts_last_update_instance->total_cash_balance_credit;
                                    $ending_balance_instance->total_cash_balance_debit = $accounts_last_update_instance->total_cash_balance_debit;

                                    $ending_balance_instance->accural_balance = $accounts_last_update_instance->accural_balance;
                                    $ending_balance_instance->total_accural_balance_credit = $accounts_last_update_instance->total_accural_balance_credit;
                                    $ending_balance_instance->total_accural_balance_debit = $accounts_last_update_instance->total_accural_balance_debit;

                                    $ending_balance_instance->cash_equivalent_balance = $accounts_last_update_instance->cash_equivalent_balance;
                                    $ending_balance_instance->total_cash_equivalent_balance_credit = $accounts_last_update_instance->total_cash_equivalent_balance_credit;
                                    $ending_balance_instance->total_cash_equivalent_balance_debit = $accounts_last_update_instance->total_cash_equivalent_balance_debit;

                                    $ending_balance_instance->assign();


                                }

                            }
                        }
                    }
                }


            }
        }

    }
    public function user_and_stock_balance_update(){
        $number_instance = $this->assistant->number;
        $accounts_last_update_instance = new AccountsLastUpdate($this->assistant->crud->connection);
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->business_type_id);
        $get_financial_mask_list = $accounts_mask_instance->get_accounts_mask_list($this->settings->business_type_id);
        $id_information_instance = new IdInformation();

        //financial balance update
        if ($this->user_ids and ($this->business_type_id != $this->settings->stock_business_type_id)){
            $accounts_receivable_account = $accounts_mask_instance->get_mask_account_id("accounts_receivable",$get_mask_list);
            $accounts_payable_account = $accounts_mask_instance->get_mask_account_id("accounts_payable",$get_mask_list);

            $customer_instance = new Customer($this->assistant->crud->connection);
            $vendor_instance = new Vendor($this->assistant->crud->connection);

            foreach ($this->user_ids as $user_id){

                if ($id_information_instance->id_type_name($user_id) == "customer"){
                    $accounts_last_update_instance->update_properties($accounts_receivable_account,"",$user_id,"");

                    if ($accounts_last_update_instance->assigned){
                        //// account receivable (-) figure is equal to positive number for customer
                        $customer_instance->update_balance($user_id,$number_instance->negative_number($accounts_last_update_instance->accural_balance));
                    }
                }
                elseif ($id_information_instance->id_type_name($user_id) == "vendor"){
                    $accounts_last_update_instance->update_properties($accounts_payable_account,"",$user_id,"");
                    if ($accounts_last_update_instance->assigned){
                        $vendor_instance->update_balance($user_id,$accounts_last_update_instance->accural_balance);
                    }
                }

            }
        }
        /// item stock value financial update
        if ($this->branch_item_ids and ($this->business_type_id != $this->settings->stock_business_type_id)){
           $inventory_account = $accounts_mask_instance->get_mask_account_id("inventory",$get_financial_mask_list);
            $branch_item_instance = new BranchItem($this->assistant->crud->connection);

            foreach ($this->branch_item_ids as $branch_item_user_id){


                if ($id_information_instance->id_type_name($branch_item_user_id) == "branch_item"){
                    //stock value update
                    $accounts_last_update_instance->update_properties($inventory_account,$this->branch_id,$branch_item_user_id,"");

                    if ($accounts_last_update_instance->assigned){
                        $branch_item_instance->update_stock_value($branch_item_user_id,$accounts_last_update_instance->accural_balance);
                    }

                }

            }
        }

        /// item additional stock value financial update
        foreach ($this->item_stock_type_instance->types as $type){
            $user_ids = $this->branch_item_stock_type_ids[$type['additional_field_key']];

            if ($user_ids and ($this->business_type_id != $this->settings->stock_business_type_id)){
                $inventory_account = $accounts_mask_instance->get_mask_account_id("inventory",$get_financial_mask_list);

                foreach ($user_ids as $branch_item_user_id){
                    if ($id_information_instance->id_type_name($branch_item_user_id) == "branch_item_".$type['additional_field_key']){
                        /// stock value update

                        $accounts_last_update_instance->update_properties($inventory_account,$this->branch_id,'',$branch_item_user_id);

                        if ($accounts_last_update_instance->assigned){

                            $this->assistant->crud->modifier($type['table_name'],"where ".$type['column_name']." = :user_id",array(
                                "updates" => array(
                                    "stock_value" => $accounts_last_update_instance->accural_balance
                                ),
                                "condition_data" => array(
                                    ":user_id" => $branch_item_user_id
                                )
                            ));
                        }

                    }


                }
            }

        }

        if ($this->combined_stock_ids and ($this->business_type_id != $this->settings->stock_business_type_id)){
            $inventory_account = $accounts_mask_instance->get_mask_account_id("inventory",$get_financial_mask_list);
            $combined_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);
            foreach ($this->combined_stock_ids as $branch_item_user_id){

                if ($id_information_instance->id_type_name($branch_item_user_id) == "combined_additional_stock"){
                    /// stock value update
                    $accounts_last_update_instance->update_properties($inventory_account,$this->branch_id,'',$branch_item_user_id);

                    if ($accounts_last_update_instance->assigned){
                        $combined_stock_instance->update_stock_value($branch_item_user_id,$accounts_last_update_instance->accural_balance);
                    }

                }
            }
        }



        /// item stock update
        if ($this->branch_item_ids and ($this->business_type_id == $this->settings->stock_business_type_id)){
            $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$get_mask_list);
            $branch_item_instance = new BranchItem($this->assistant->crud->connection);

            foreach ($this->branch_item_ids as $branch_item_user_id){

                if ($id_information_instance->id_type_name($branch_item_user_id) == "branch_item"){
                    $accounts_last_update_instance->update_properties($stock_account,$this->branch_id,$branch_item_user_id,"");
                    if ($accounts_last_update_instance->assigned){
                        $branch_item_instance->update_stock($branch_item_user_id,$accounts_last_update_instance->accural_balance);
                    }


                }


            }
        }

        /// item additional stock update
        foreach ($this->item_stock_type_instance->types as $type){
            $user_ids = $this->branch_item_stock_type_ids[$type['additional_field_key']];

            if ($user_ids and ($this->business_type_id == $this->settings->stock_business_type_id)){
                $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$get_mask_list);

                foreach ($user_ids as $branch_item_user_id){

                    if ($id_information_instance->id_type_name($branch_item_user_id) == "branch_item_".$type['additional_field_key']){

                        $accounts_last_update_instance->update_properties($stock_account,$this->branch_id,'',$branch_item_user_id);

                        if ($accounts_last_update_instance->assigned){

                            $this->assistant->crud->modifier($type['table_name'],"where ".$type['column_name']." = :user_id",array(
                                "updates" => array(
                                    "stock" => $accounts_last_update_instance->accural_balance
                                ),
                                "condition_data" => array(
                                    ":user_id" => $branch_item_user_id
                                )
                            ));
                        }


                    }


                }
            }

        }

        if ($this->combined_stock_ids and ($this->business_type_id == $this->settings->stock_business_type_id)){
            $stock_account = $accounts_mask_instance->get_mask_account_id("stock",$get_mask_list);
            $combined_stock_instance = new CombinedAdditionalStock($this->assistant->crud->connection);
            foreach ($this->combined_stock_ids as $branch_item_user_id){

                if ($id_information_instance->id_type_name($branch_item_user_id) == "combined_additional_stock"){
                    $accounts_last_update_instance->update_properties($stock_account,$this->branch_id,'',$branch_item_user_id);
                    if ($accounts_last_update_instance->assigned){
                        $combined_stock_instance->update_stock($branch_item_user_id,$accounts_last_update_instance->accural_balance);
                    }

                }


            }
        }





    }



    public function execute(){
        $debugger = new Debugger();
        $this->prepare_accounts_data();
        new MysqlTransaction(function ($transaction) use(&$debugger){

            $this->insert_accounts();
            if ($this->business_type_id == $this->settings->stock_business_type_id){
                $this->cogs_document_base_stock_adjustment();
            }


            $this->assign_accounts_last_updates();
            $this->change_accounts_last_updates();
            $this->insert_accounts_ending_balances();

//            $this->user_and_stock_balance_update();

            if ($this->business_type_id == $this->settings->stock_business_type_id){
                $cogs_result = $this->cogs_accounts_entry();
                if (!$cogs_result->status){
                    $debugger->merge_issues_from_other($cogs_result);
                }
                $check = $this->pending_stock_adjustment_checker();
                if (!$check->status){
                    $debugger->merge_issues_from_other($check);
                }
            }


            if ($this->element_transaction_record){
                $this->insert_document_element_transaction();
            }


            if (!$debugger->issue_found()){
                /// if any exception not fire
                $transaction->status = 1;
                $debugger->status = 1;
            }


        },function ($transaction) use(&$debugger){
            $debugger->add_error($transaction->error);
            $debugger->status = 0;
        },$this->assistant->crud->connection);

        return $debugger;
    }

}


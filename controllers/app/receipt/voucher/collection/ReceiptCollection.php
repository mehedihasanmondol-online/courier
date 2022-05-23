<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/14/2021
 * Time: 2:35 PM
 */

class ReceiptCollection
{
    public $model;
    public $assistant;

    use \App\Voucher\Model\VoucherTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 15;
    public $document_type_id = 5;

    public $table_name = "receipts";

    public $items = array();
    public $account_ids = array();
    
    public $receiver_id = "";
    public $edit_Voucher_info;

    public function __construct($connection = null)
    {
        $this->model = new App\Voucher\Model\Voucher();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Voucher\Model\VoucherView());
        $sql = "
        where receipts.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("receipts",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_receipt(){
        return $this->assistant->crud->object_vars_by_model(new App\Voucher\Model\VoucherView(),$this);
    }
    public function get_net_payable_amount(){
        return $this->assistant->number->amount($this->net_payable_amount - $this->total_paid_amount);
    }

    public function get_activities($document_id){
       $payment_records = (new Payment($this->assistant->crud->connection))->get_payments_basic($document_id);
        $affected_ids = array($document_id);
        foreach ($payment_records as $item){
            $affected_ids[] = $item['document_id'];
        }

        $affected_ids = array_unique($affected_ids);

        return (new Activity($this->assistant->crud->connection))->get_list(array('affected_ids'=>$affected_ids))->data;


    }

    public function get_receipt_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Voucher\Model\VoucherDocumentView());
        $sql = " left join documents on documents.document_id = receipts.document_id 
        left join checked_documents on checked_documents.document_id = receipts.document_id 
        where receipts.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $receipt_document = new \App\Voucher\Model\VoucherDocumentView();

        foreach ($this->assistant->crud->retriever("receipts",$columns,$sql,$data) as $key => $value){
            $receipt_document->$key = $value;
        }
        $this->update_properties($document_id);
        $receipt_document->net_payable_amount = $this->assistant->number->amount($receipt_document->net_payable_amount);
        $receipt_document->grand_total = $this->assistant->number->amount($receipt_document->grand_total,2);


        $receipt_document_custom_property_view = new \App\Voucher\Model\VoucherDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $receipt_instance = new ReceiptType();
        $receipt_item_instance = new ReceiptCollectionItem($this->assistant->crud->connection);
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($receipt_instance->options,array(
            "id" => $this->document_type_option_id ///
        ));

        if ($filter){
            $receipt_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($receipt_document->document_id){
            $receipt_document_custom_property_view->different_date = 0;
            $receipt_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$receipt_document->time);
            $receipt_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$receipt_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$receipt_document->time) != $this->assistant->time->text_date_time("Y-m-d",$receipt_document->issue_date)){
                $receipt_document_custom_property_view->different_date = 1;
                $receipt_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$receipt_document->time);

            }
            $receipt_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $receipt_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$receipt_document->issue_date);

            if ($receipt_document->check_status_text){
                $receipt_document->check_status_text = $string_instance->readable_text($receipt_document->check_status_text);
            }
            $receipt_document_custom_property_view->items = $receipt_item_instance->get_receipt_items($document_id);
            $receipt_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($receipt_document->net_payable_amount);
            $receipt_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($receipt_document_custom_property_view->support_images){
                $receipt_document_custom_property_view->support_image_available = 1;
            }

            $receipt_document_custom_property_view->payment_amount = $this->assistant->number->amount($this->get_net_payable_amount());
            $receipt_document_custom_property_view->payment_switch = 1;
            if ($receipt_document_custom_property_view->payment_amount <= 0){
                $receipt_document_custom_property_view->payment_switch = 0;
            }
            if ($this->document_type_option_id == 16 or $this->document_type_option_id == 30){
                $receipt_document_custom_property_view->payment_button_text = "Payment";
            }
            if ($this->document_type_option_id == 29){
                $receipt_document_custom_property_view->payments = (new Payment($this->assistant->crud->connection))->get_payment_records($receipt_document->document_id);
            }
            $receipt_document_custom_property_view->activities = $this->get_activities($document_id);


            $remain_adjustments = (new AdvancePaymentAdjustment($this->assistant->crud->connection))->get_remain_adjustments($document_id);

            $net_remain = 0;
            foreach ($remain_adjustments as $item){
                $net_remain += $item['remain_amount'];
            }
            $receipt_document_custom_property_view->remain_adjustment_amount = $net_remain;
            

        }


        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);


        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();
        foreach ($document_action_permissions as $action => $value){
            $document_action_instance->$action = $value;
        }

        $document_action_instance->payment = 0;

        /*এখানে action permission গুলো pagecomponent permission থেকে নিবো।
        আর dropdown available calculation এর জন্য document action switch ব্যবহার করব, যেহেতু pagecomponent permission দিয়ে
        document action switch update করছি। তাই dropdown এর জন্য যা প্রয়োজন তাছাড়াও অতিরিক্ত switch on হয়ে যাচ্ছে, তাই
         যে switch গুলো প্রয়োজন নেই সেগুলো manually off করে দিচ্ছি।
        */

        if (!($document_action_permissions['payment'] ?? 0)){
            $receipt_document_custom_property_view->payment_switch = 0;
        }


        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($receipt_document->receiver_id,$receipt_document->creator_id,$receipt_document->check_user_id,$receipt_document->reference_profile_id,$receipt_document->branch_id);
        return array_merge($this->assistant->crud->object_vars_by_model(new \App\Voucher\Model\VoucherDocumentView(),
            $receipt_document),
            get_object_vars($receipt_document_custom_property_view),
            $maintainer_info,
            $document_action_instance->get_action_data(),
            array(
                "reference" => $this->document_type_option_id == 15 or $this->document_type_option_id == 16
            ),
            $document_action_permissions);
    }

    public function get_list($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Voucher\Model\VoucherBasicView());

        $sql = "left join documents on documents.document_id = receipts.document_id ";
        $sql .= "left join profiles on profiles.user_id = documents.receiver_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  ";
        $sql .= " where documents.active != :delete  and documents.type_option = :type_option ";

        $data = array(
            ":delete" => 2,
            ":type_option" => $this->document_type_option_id,
        );
        if ($document_id){
            $sql .= ' and receipts.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }
        if (!$document_id){
            $sql .= '  and documents.branch_id = :branch_id ';
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            receipts.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by receipts.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("receipts",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
                $debugger->data[$index]['document_check_switch'] = 1;
                $debugger->data[$index]['payment_status_switch'] = 1;
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['document_check_switch'] = 1;
            $debugger->data['payment_status_switch'] = 1;
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }

    public function create(){
        //save bill Voucher
        $this->assistant->crud->creator("receipts",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'issue_date' => 'required|date',

            //// Voucher items
            'account_id' => 'array|required',
            "account_id.*" => "required",
            "amount" => "array",
            "amount.*" => "required|numeric|positive_number",
        ];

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

    public function duplication_remove_of_request_items(){
        $array_instance = new ArrayAction();

        /// item duplication কত বার হয়েছে তা বের করে নিয়ে duplication item সবগুলির  amount যোগ করে unique item এর  amount update করে দিতে হবে।

        $merge_data = array();
        foreach ($_REQUEST['account_id'] as $index => $account_id){
            $amount = $_REQUEST['amount'][$index];

            $key = $account_id;
            if (isset($merge_data[$key])){
                $merge_data[$key]['amount'] += $amount;
                $merge_data[$key]['time_of_item'] += 1;
            }
            else{
                $merge_data[$key] = array(
                    "amount" => $amount,
                    "time_of_item" => 1,
                    "account_id" => $account_id,
                );
            }
        }

        $_REQUEST['account_id'] = array();
        $_REQUEST['amount'] = array();

        $i = 0;
        foreach ($merge_data as $key => $item){
            $_REQUEST['account_id'][$i] = $item['account_id'];
            $_REQUEST['amount'][$i] = $item['amount'];

            $i++;
        }

        return true;
    }

    public function form_item_data_collection(){
        $array_instance = new ArrayAction();
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $this->account_ids = $_REQUEST['account_id'] ?? array();
        $accounts = $account_head_instance->get_selected_accounts_heads($this->account_ids);

        $item_amounts = $_REQUEST['amount'] ?? array();
        foreach ($this->account_ids as $index => $account_id){

            $filter = $array_instance->query_in_array($accounts,array(
                "id" => $account_id
            ));
            if (!$filter){
                throw new Exception("Account info not found");
            }
            $this->items[] = array(
                "account_id" => $account_id,
                "amount" => $item_amounts[$index],
                "name" => $filter['name'],

            );


        }


    }

    public function calculation(){
        $calculated_data = array(
            "net_payable_amount" => 0,
            "grand_total" => 0,
        );

        foreach ($this->items as $index => $item){
            $calculated_data['grand_total'] += $item['amount'];

        }

        $this->grand_total = $calculated_data['grand_total'];
        $this->net_payable_amount = $calculated_data['grand_total'];

        return $calculated_data;
    }


    public function form_data_collection(){
        $this->duplication_remove_of_request_items();
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->receiver_id = $_REQUEST['receiver_id'] ?? $this->receiver_id;
        $this->reference_profile_id = $_REQUEST['reference_profile_id'] ?? $this->reference_profile_id;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;

        return true;
    }

    public function generate_financial_accounts(){
        $array_instance = new ArrayAction();
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);

        $get_accounts_information = (new AccountHead($this->assistant->crud->connection))->get_selected_accounts_heads($this->account_ids);

        foreach ($this->items as $item){
            // item account entry
            $filter = $array_instance->query_in_array($get_accounts_information,array("id" => $item['account_id']));
            if ($filter){
                $accounts_manager_instance->add_registry($this->document_type_id.$this->document_type_option_id.$filter['secondary_account_id'],$this->receiver_id,'',$item['amount'],"Voucher item ".$item['name'],'',$this->reference_profile_id,0,$item['account_id']);

            }

        }

        return $accounts_manager_instance->execute();
    }




    public function save_receipt_items(){
        $receipt_item_instance = new ReceiptCollectionItem($this->assistant->crud->connection);
        $receipt_item_instance->document_id = $this->document_id;
        foreach ($this->items as $item){
            $receipt_item_instance->account_id = $item['account_id'];
            $receipt_item_instance->amount = $item['amount'];
            $receipt_item_instance->create();
        }
        return true;
    }


    public function add(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();
            $this->form_item_data_collection();

            $this->calculation();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->assistant->client->logged_branch_id(),$this->receiver_id);
                $this->document_id = $document_info->document_id;


                /// save bill Voucher information
                $this->create();

                //save Voucher items information
                $this->save_receipt_items();

                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }

                /// save financial accounts entries
                $generate_accounts = $this->generate_financial_accounts();
                if (!$generate_accounts->status){
                    $debugger_instance->merge_issues_from_other($generate_accounts);
                }

                $this->save_activity($this->document_id,"add");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        if ($debugger_instance->status){

            $debugger_instance->data = $this->get_basic($this->document_id);
        }

        return $debugger_instance;
    }




    public function edit_form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'document_id' => 'required',
        ];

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

    public function edit_form_data_collection(){
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->reference_profile_id = $_REQUEST['reference_profile_id'] ?? $this->reference_profile_id;
        return true;
    }


    public function edit_basic(){
        return $this->assistant->crud->modifier("receipts","where document_id = :document_id",array(
            "updates" => array(
                "note" => $this->note,
                "reference_profile_id" => $this->reference_profile_id,
                "memo_number" => $this->memo_number
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id
            )
        ));
    }

    public function edit(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->edit_form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->edit_form_data_collection();


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;


                /// update invoice sale information
                $this->edit_basic();

                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }

                $this->save_activity($this->document_id,"edit");

                $debugger_instance->add_property("document_id",$this->document_id);
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                    $debugger_instance->add_message("Updated");
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }


    public function reverse_sale_payment($receipt_document_id){
        $payment_instance = new Payment($this->assistant->crud->connection);
        $auto_payment_instance = new AutoPayment($this->assistant->crud->connection);
        $payments = $auto_payment_instance->get_payments($receipt_document_id);
        $sale_instance = new Sale($this->assistant->crud->connection);
        foreach ($payments as $item){
            $sale_instance->paid_amount_increment($this->assistant->number->negative_number($item['amount']),$item['document_id']);
            $sale_instance->assign_payment_status($item['document_id']);
            $sale_instance->update_reconciliation_status($item['document_id'],0);
            $payment_instance->delete($item['payment_document_id']);

        }

        return $auto_payment_instance->delete_by_receipt_id($receipt_document_id);

    }

    public function reverse_purchase_payment($receipt_document_id){
        $payment_instance = new Payment($this->assistant->crud->connection);
        $auto_payment_instance = new AutoPayment($this->assistant->crud->connection);
        $payments = $auto_payment_instance->get_payments($receipt_document_id);
        $sale_instance = new Purchase($this->assistant->crud->connection);
        foreach ($payments as $item){
            $sale_instance->paid_amount_increment($this->assistant->number->negative_number($item['amount']),$item['document_id']);
            $sale_instance->assign_payment_status($item['document_id']);
            $sale_instance->update_reconciliation_status($item['document_id'],0);
            $payment_instance->delete($item['payment_document_id']);

        }

        return $auto_payment_instance->delete_by_receipt_id($receipt_document_id);

    }




    public function delete($document_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($document_id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;

                $this->update_properties($document_id);

                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->update_properties($document_id);

                if ($document_instance->type_option == 29){
                    $this->reverse_sale_payment($document_id);
                }
                elseif ($document_instance->type_option == 30){
                    $this->reverse_purchase_payment($document_id);
                }


                $delete_accounts_adjustment = (new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$document_instance->branch_id,$document_instance->type_option))->execute();

                if (!$delete_accounts_adjustment->status){
                    $debugger->merge_issues_from_other($delete_accounts_adjustment);
                }
                else{
                    $document_instance->delete($document_id);
                    $this->save_activity($document_id,"delete");
                }
                $debugger->add_property('document_id',$document_id);
                $debugger->add_property('description',$document_instance->member_id);



                if (!$debugger->issue_found()){
                    $transaction->status = 1;
                    $debugger->status = 1;
                    $debugger->add_message("Delete successful");
                }

            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }

    public function paid_amount_increment($amount,$document_id){
        return $this->assistant->crud->modifier("receipts","total_paid_amount = total_paid_amount + :amount where document_id = :document_id",array(
            ":amount" => $amount,
            ":document_id" => $document_id
        ));

    }

    public function assign_payment_status($document_id){
        $this->update_properties($document_id);
        $status = 0;

        $net_payable_amount = $this->get_net_payable_amount();

        if ($net_payable_amount <= 0){
            $status = 1;
        }
        else if ($net_payable_amount > 0 and $this->total_paid_amount > 0){
            $status = 2;
        }

        (new Document($this->assistant->crud->connection))->update_payment_status($document_id,$status);

        return $status;

    }

    public function update_reconciliation_status($document_id,$status){
        return $this->assistant->crud->modifier("receipts","where document_id = :document_id",array(
            "updates" => array(
                "bank_reconciliation" => $status
            ),
            "condition_data" => array(
                ":document_id" => $document_id
            )
        ));
    }
}
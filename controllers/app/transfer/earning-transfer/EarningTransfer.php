<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/15/2021
 * Time: 9:43 AM
 */

class EarningTransfer
{
    public $model;
    public $assistant;

    use \App\EarningTransfer\Model\EarningTransferTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 28;
    public $document_type_id = 8;
    public $branch_id = '';
    public $receiver_id = '';

    public $table_name = "transfer_earnings";

    public function __construct($connection = null)
    {
        $this->model = new App\EarningTransfer\Model\EarningTransfer();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\EarningTransfer\Model\EarningTransferView());
        $sql = "
        where transfer_earnings.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("transfer_earnings",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function last_transfer_date(){

        $sql = "left join documents on documents.document_id = transfer_earnings.document_id 
        where documents.active != :delete order by transfer_earnings.issue_date desc limit 1";

        $result = $this->assistant->crud->retriever("transfer_earnings",'date(issue_date) as date',$sql,array(
            ":delete" => 2
        ));

        return $result['date'] ?? (new AccountsEndingBalance($this->assistant->crud->connection))->get_first_entry_date();

    }


    public function get_earning_transfer(){
        return $this->assistant->crud->object_vars_by_model(new App\EarningTransfer\Model\EarningTransferView(),$this);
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

    public function get_earning_transfer_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\EarningTransfer\Model\EarningTransferDocumentView());
        $sql = " left join documents on documents.document_id = transfer_earnings.document_id 
        left join branches on branches.branch_id = documents.branch_id 
        left join checked_documents on checked_documents.document_id = transfer_earnings.document_id 
        
        where transfer_earnings.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $earning_transfer_document = new \App\EarningTransfer\Model\EarningTransferDocumentView();

        foreach ($this->assistant->crud->retriever("transfer_earnings",$columns,$sql,$data) as $key => $value){
            $earning_transfer_document->$key = $value;
        }


        $earning_transfer_document->amount = $this->assistant->number->amount($earning_transfer_document->amount,2);

        $earning_transfer_document_custom_property_view = new \App\EarningTransfer\Model\EarningTransferDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $bill_instance = new TransferType();
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($bill_instance->options,array(
            "id" => $this->document_type_option_id
        ));

        if ($filter){
            $earning_transfer_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($earning_transfer_document->document_id){
            $earning_transfer_document_custom_property_view->different_date = 0;
            $earning_transfer_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$earning_transfer_document->time);
            $earning_transfer_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$earning_transfer_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$earning_transfer_document->time) != $this->assistant->time->text_date_time("Y-m-d",$earning_transfer_document->issue_date)){
                $earning_transfer_document_custom_property_view->different_date = 1;
                $earning_transfer_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$earning_transfer_document->time);

            }
            $earning_transfer_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $earning_transfer_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$earning_transfer_document->issue_date);

            if ($earning_transfer_document->check_status_text){
                $earning_transfer_document->check_status_text = $string_instance->readable_text($earning_transfer_document->check_status_text);
            }
            $earning_transfer_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($earning_transfer_document->amount);
            $earning_transfer_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($earning_transfer_document_custom_property_view->support_images){
                $earning_transfer_document_custom_property_view->support_image_available = 1;
            }
            $earning_transfer_document_custom_property_view->activities = $this->get_activities($document_id);

        }


        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);


        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();
        foreach ($document_action_permissions as $action => $value){
            $document_action_instance->$action = $value;
        }

        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($earning_transfer_document->receiver_id,$earning_transfer_document->creator_id,$earning_transfer_document->check_user_id,"",$earning_transfer_document->branch_id);
        return array_merge($this->assistant->crud->object_vars_by_model(new \App\EarningTransfer\Model\EarningTransferDocumentView(),
            $earning_transfer_document),
            get_object_vars($earning_transfer_document_custom_property_view),
            $maintainer_info,
            $document_action_instance->get_action_data(),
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


        $sql = "left join documents on documents.document_id = transfer_earnings.document_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  ";

        $columns = $this->assistant->crud->columns_by_model(new App\EarningTransfer\Model\EarningTransferBasicView());
        $sql .= "left join branches on branches.branch_id = documents.branch_id 
        where documents.active != :delete  ";

        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and transfer_earnings.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":member_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by transfer_earnings.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("transfer_earnings",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
                $debugger->data[$index]['document_check_switch'] = 1;
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
            $debugger->data['document_check_switch'] = 1;
        }

        $debugger->status = 1;
        return $debugger;

    }

    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }

    public function create(){
        //save bill earning_transfer
        $this->assistant->crud->creator("transfer_earnings",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'branch_id' => 'required',
            "amount" => "required|numeric|positive_number",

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
    public function form_data_collection(){
        $this->issue_date = $_REQUEST['issue_date'] ?? $this->issue_date;
        $this->branch_id = $_REQUEST['branch_id'] ?? $this->branch_id;
        $this->note = $_REQUEST['note'] ?? $this->note;

        $this->amount = $_REQUEST['amount'] ?? $this->amount;

        if ($this->branch_id == 'all'){
            $this->branch_id = '';
        }
        return true;
    }

    public function additional_information(){
        $request_instance = new ProfitLossReport($this->assistant->crud->connection);
        $end_date = (new AccountsEndingBalance($request_instance->assistant->crud->connection))->get_last_entry_date();
        $_REQUEST['end_date'] = $end_date;
        $_REQUEST['start_date'] = $end_date;

        $this->issue_date = $end_date;
        $result = $request_instance->get_report()->conclusion();

        if ($result['status']){
            $profit = $result['data']['gross_profit'];
            if ($profit > 0){
                if ($profit >= $this->amount){

                }
                else{
                    throw new Exception("Not more than ".$profit);
                }
            }
            elseif($this->amount == 0){
                throw new Exception("Zero not allow");
            }
            else{
                throw new Exception("Not allow negative number");
            }
        }
        else{
            throw new Exception("Report data not found");
        }

        $this->start_date = $this->last_transfer_date();

    }

    public function generate_financial_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);

        //amount
        $accounts_manager_instance->add_registry(79,$this->receiver_id,'',$this->amount,"Earning transfer ");

        return $accounts_manager_instance->execute();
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

            $this->additional_information();

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->assistant->client->logged_branch_id(),$this->receiver_id);
                $this->document_id = $document_info->document_id;

                /// save  information
                $this->create();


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


    public function delete($document_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($document_id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;

                $this->update_properties($document_id);

                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->update_properties($document_id);
                $delete_accounts_adjustment = (new AccountsDeleteAdjustment($this->assistant->crud->connection,$document_id,$document_instance->branch_id,$document_instance->type_option))->execute();

                if (!$delete_accounts_adjustment->status){
                    $debugger->merge_issues_from_other($delete_accounts_adjustment);
                }
                else{
                    $document_instance->delete($document_id);
                    $this->save_activity($document_id,"delete");
                }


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
}
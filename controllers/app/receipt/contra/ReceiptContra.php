<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/3/2021
 * Time: 11:24 AM
 */

class ReceiptContra
{
    public $model;
    public $assistant;

    use \App\ReceiptContra\Model\ReceiptContraTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 26;
    public $document_type_id = 5;
    public $receive_document_type_option_id = 27;
    public $branch_id = '';
    public $receiver_id = '';

    public $table_name = "receipts_contra";

    public function __construct($connection = null)
    {
        $this->model = new App\ReceiptContra\Model\ReceiptContra();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ReceiptContra\Model\ReceiptContraView());
        $sql = "
        where receipts_contra.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        $result = $this->assistant->crud->retriever("receipts_contra",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;

    }

    public function get_contra(){
        return $this->assistant->crud->object_vars_by_model(new App\ReceiptContra\Model\ReceiptContraView(),$this);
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

    public function get_contra_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\ReceiptContra\Model\ReceiptContraDocumentView());
        $sql = " left join documents on documents.document_id = receipts_contra.document_id 
        left join documents as receive_document on receive_document.document_id = receipts_contra.receive_document_id 
        left join branches on branches.branch_id = documents.branch_id 
        left join branches as receive_branch on receive_branch.branch_id = receive_document.branch_id 
        left join checked_documents on checked_documents.document_id = receipts_contra.document_id 
        left join accounts_heads as bank_info on bank_info.id = receipts_contra.bank_id 
        left join accounts_heads as receive_bank_info on receive_bank_info.id = receipts_contra.bank_id 
        
        where receipts_contra.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $contra_document = new \App\ReceiptContra\Model\ReceiptContraDocumentView();

        foreach ($this->assistant->crud->retriever("receipts_contra",$columns,$sql,$data) as $key => $value){
            $contra_document->$key = $value;
        }


        $contra_document->amount = $this->assistant->number->amount($contra_document->amount,2);

        $contra_document_custom_property_view = new \App\ReceiptContra\Model\ReceiptContraDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $string_instance = new StringAction();
        $number_instance = new NumberAction();
        $bill_instance = new ReceiptType();
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($bill_instance->options,array(
            "id" => $this->document_type_option_id
        ));

        if ($filter){
            $contra_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($contra_document->document_id){
            $contra_document_custom_property_view->different_date = 0;
            $contra_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$contra_document->time);
            $contra_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$contra_document->issue_date);
            if ($this->assistant->time->text_date_time("Y-m-d",$contra_document->time) != $this->assistant->time->text_date_time("Y-m-d",$contra_document->issue_date)){
                $contra_document_custom_property_view->different_date = 1;
                $contra_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$contra_document->time);

            }
            $contra_document_custom_property_view->print_date = $this->assistant->time->current_time_stamp();
            $contra_document_custom_property_view->issue_date = $this->assistant->time->text_date_time(TIME_FORMAT,$contra_document->issue_date);

            if ($contra_document->check_status_text){
                $contra_document->check_status_text = $string_instance->readable_text($contra_document->check_status_text);
            }
            $contra_document_custom_property_view->amount_as_words = $number_instance->convertNumberToWordEn($contra_document->amount);
            $contra_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);
            if ($contra_document_custom_property_view->support_images){
                $contra_document_custom_property_view->support_image_available = 1;
            }
            $contra_document_custom_property_view->activities = $this->get_activities($document_id);

        }


        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);


        $document_action_instance = new \App\Document\Model\DocumentActionSwitch();
        foreach ($document_action_permissions as $action => $value){
            $document_action_instance->$action = $value;
        }


        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($contra_document->receiver_id,$contra_document->creator_id,$contra_document->check_user_id,"",$contra_document->branch_id);
        return array_merge($this->assistant->crud->object_vars_by_model(new \App\ReceiptContra\Model\ReceiptContraDocumentView(),
            $contra_document),
            get_object_vars($contra_document_custom_property_view),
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

        $columns = $this->assistant->crud->columns_by_model(new App\ReceiptContra\Model\ReceiptContraBasicView());

        $sql = "left join documents on documents.document_id = receipts_contra.document_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  ";
        if ($this->document_type_option_id == 27){
            $columns = $this->assistant->crud->columns_by_model(new App\ReceiptContra\Model\ContraReceiveBasicView());
            $sql .= "left join branches on branches.branch_id = documents.branch_id ";

        }
        $sql .= "left join documents as receive_document on receive_document.document_id = receipts_contra.receive_document_id 
        left join branches as receive_branch on receive_branch.branch_id = receive_document.branch_id 
        where documents.active != :delete  ";

        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and receipts_contra.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }

        if (!$document_id){
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();

            if ($this->document_type_option_id == 26){
                $sql .= ' and documents.branch_id = :branch_id ';
            }
            else{
                $sql .= ' and receive_document.branch_id = :branch_id ';
            }
        }



        if ($search_keyword){
            $sql .= " and 
            ( 
            receive_branch.name like :receiver_keyword or 
            receipts_contra.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":receiver_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }


        if ($limit and !$document_id){
            $sql .= " order by receipts_contra.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("receipts_contra",$columns,$sql,$data,$multiple_result);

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
        //save bill contra
        $this->assistant->crud->creator("receipts_contra",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'issue_date' => 'required|date',
            'branch' => 'required',
            'to_bank_id' => 'required',
            'from_bank_id' => 'required',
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
        $this->branch_id = $_REQUEST['branch'] ?? $this->branch_id;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->memo_number = $_REQUEST['memo_number'] ?? $this->memo_number;

        $this->amount = $_REQUEST['amount'] ?? $this->amount;
        $this->bank_id = $_REQUEST['from_bank_id'] ?? $this->bank_id;
        $this->receive_bank_id = $_REQUEST['to_bank_id'] ?? $this->receive_bank_id;

        return true;
    }

    public function generate_financial_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id,$setting_instance->business_type_id,$this->assistant->client->logged_branch_id(),$this->document_type_option_id);
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $account_head_instance->update_properties($this->bank_id);
        //amount
        $accounts_manager_instance->add_registry(76,$this->receiver_id,'',$this->amount,"Transfer bank cash ",'',0,$this->bank_id,$account_head_instance->bank_type);

        return $accounts_manager_instance->execute();
    }

    public function generate_receive_financial_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->receive_document_id,$setting_instance->business_type_id,$this->branch_id,$this->receive_document_type_option_id);
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $account_head_instance->update_properties($this->receive_bank_id);

        $accounts_manager_instance->add_registry(77,$this->receiver_id,'',$this->amount,"Receive bank cash",'','',0,$this->receive_bank_id,$account_head_instance->bank_type);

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

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->assistant->client->logged_branch_id(),$this->receiver_id);
                $this->document_id = $document_info->document_id;

                $document_info = $document_instance->create_document($this->document_type_id,$this->receive_document_type_option_id,$this->branch_id,$this->receiver_id);
                $this->receive_document_id = $document_info->document_id;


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

                /// save receive financial accounts entries
                $generate_accounts = $this->generate_receive_financial_accounts();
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
        return true;
    }



    public function edit_basic(){
        return $this->assistant->crud->modifier("receipts_contra","where document_id = :document_id",array(
            "updates" => array(
                "note" => $this->note,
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
                }


                /// receive reverse accounts entry
                $receive_document_id = $this->receive_document_id;
                $document_instance->update_properties($this->receive_document_id);
                $delete_accounts_adjustment = (new AccountsDeleteAdjustment($this->assistant->crud->connection,$receive_document_id,$document_instance->branch_id,$document_instance->type_option))->execute();

                if (!$delete_accounts_adjustment->status){
                    $debugger->merge_issues_from_other($delete_accounts_adjustment);
                }
                else{
                    $document_instance->delete($this->receive_document_id);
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
}
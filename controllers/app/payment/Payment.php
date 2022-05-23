<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:23 AM
 */

class Payment
{
    private $model;
    public $assistant;

    use \App\Payment\Model\PaymentTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 22;
    public $accounts_entry_switch= 1;
    public $document_type_id = 7;
    public $table_name = "payments";

    public $edit_status = 0;
    public $description_text = "Payment";
    public $receiver_id = "";
    public $document_member_id = "";
    public $advance_payment_adjustment = 0;

    public $payment_document_info;
    public $money_receipt_reference = array();

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\Payment\Model\Payment();
        $this->payment_document_info = new Document($this->assistant->crud->connection);
        $this->date = date("Y-m-d");
        $this->set_money_receipt_reference();
    }
    
    public function set_money_receipt_reference(){
        $this->money_receipt_reference = array(
            "invoice_money_receipt" => 1,
            "change_money_receipt" => 4,
            "sale_return_money_receipt" => 2,
            "bill_money_receipt" => 6,
            "bill_return_money_receipt" => 7,
            "collection_money_receipt" => 15,
            "payment_money_receipt" => 16,
            "collection_from_customer_money_receipt" => 29,
            "payment_to_supplier_money_receipt" => 30,
        );

        return true;
    }

    public function update_properties($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentView());
        $sql = "
        where payments.document_id = :document_id ";
        $result = $this->assistant->crud->retriever("payments",$columns,$sql,array(
            ":document_id" => $document_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;
    }

    public function get_payment_document($document_id){

        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentDocumentView());
        $sql = " left join documents on documents.document_id = payments.document_id 
        left join documents as root_document on root_document.document_id = payments.document_id_of 
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
        left join accounts_heads on accounts_heads.id = payments.bank_id 
         where payments.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $payment_document = new \App\Payment\Model\PaymentDocumentView();


        foreach ($this->assistant->crud->retriever("payments",$columns,$sql,$data) as $key => $value){
            $payment_document->$key = $value;
        }
        $payment_document->amount = $this->assistant->number->amount($payment_document->amount,2);

        $payment_document->date = $payment_document->date == '0000-00-00' ? '' : $this->assistant->time->text_date_time(TIME_FORMAT,$payment_document->date." 00:00:00");


        $payment_document_custom_property_view = new \App\Payment\Model\PaymentCustomPropertyView();
        $payment_document_custom_property_view->document_time = $this->assistant->time->text_date_time(TIME_FORMAT,$payment_document->time);

        $payment_document_custom_property_view->document_type_option_name = "Money receipt";
        $payment_document_custom_property_view->root_document_type_option_name = (new DocumentType($this->assistant->crud->connection))->document_type_option_name($payment_document->root_document_type,$payment_document->root_document_type_option);

        $payment_document_custom_property_view->amount_as_words = $this->assistant->number->convertNumberToWordEn($this->assistant->number->amount($payment_document->amount));


        $maintainer_info = (new Document($this->assistant->crud->connection))->document_maintainer_info($payment_document->receiver_id,$payment_document->creator_id,'','',$payment_document->branch_id);


        return array_merge($this->assistant->crud->object_vars_by_model(new \App\Payment\Model\PaymentDocumentView(),$payment_document),
            get_object_vars($payment_document_custom_property_view),
            $maintainer_info);


    }
    
    

    public function get_list($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';
        $document_type_option = $requirement['document_type_option'] ?? '';
        $document_type_option_id = $this->money_receipt_reference[$document_type_option] ?? 0;


        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentBasicView());
        $sql = "left join documents on documents.document_id = payments.document_id 
        left join documents as root_document on root_document.document_id = payments.document_id_of 
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
       
        where documents.active = :active ";
        $data = array(
            ":active" => 1,
        );

        if ($document_id){
            $sql .= ' and payments.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }

        if ($document_type_option_id){
            $sql .= ' and root_document.type_option = :type_option ';
            $data[':type_option'] = $document_type_option_id;
        }


        if (!$document_id){
            $sql .= '  and documents.branch_id = :branch_id ';
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            creator_profile.name like :sale_person_keyword or 
            customer_profile.name like :customer_keyword or 
            root_document.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":sale_person_keyword" => "%$search_keyword%",
                ":customer_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }

        if ($limit and !$document_id){
            $sql .= " order by payments.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("payments",$columns,$sql,$data,$multiple_result);

        if ($multiple_result){
            foreach ($debugger->data as $index => $item){
                $debugger->data[$index]['doc_time'] = $this->assistant->time->text_date_time("d M",$item['time']);
            }
        }
        elseif($debugger->data){
            $debugger->data['doc_time'] = $this->assistant->time->text_date_time("d M",$debugger->data['time']);
        }

        $debugger->status = 1;
        return $debugger;

    }


    public function get_payments_basic($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentBasicView());
        $sql = "left join documents on documents.document_id = payments.document_id 
        
        where payments.document_id_of = :document_id ";
        return $this->assistant->crud->retriever("payments",$columns,$sql,array(
            ":document_id" => $document_id
        ),true);

    }

    public function get_payment_records($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentRecordView());
        $sql = "left join documents on documents.document_id = payments.document_id 
        left join documents as root_document on root_document.document_id = payments.document_id_of 
        
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
       
        where payments.document_id_of = :document_id and payments.active = :active ";
        $data = $this->assistant->crud->retriever("payments",$columns,$sql,array(
            ":document_id" => $document_id,
            ":active" => 1
        ),true);
        $document_types = (new DocumentType($this->assistant->crud->connection))->document_types;
        $flip_money_receipt_reference = array_flip($this->money_receipt_reference);
        $array_instance = new ArrayAction();
        foreach ($data as $index => $item){
            $data[$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);
            $data[$index]['amount'] = $this->assistant->number->amount($item['amount'],2);
            $document_type = $array_instance->query_in_array($document_types,array("id" => $item['root_type']));
            $data[$index]['root_type_label'] = $document_type['label'] ?? '';
            $data[$index]['root_type_option_label'] = $flip_money_receipt_reference[$item['root_type_option']] ?? '';

        }
        return $data;

    }



    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("payments");
        try{
            $data_table->column_update("sender_name","profiles.name");
            $data_table->column_update("bank_name","accounts_heads.name");
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Payment\Model\PaymentDataTableView());

        $sql = "left join profiles on profiles.user_id = payments.user_id 
         left join accounts_heads on  accounts_heads.id = payments.bank_id 
         where  payments.active = :pending and $data_table->like_sql 
         $data_table->order_sql
         ";
        $data = array(
            ":pending" => 0,
        );
        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);
        foreach ($debugger->data['data'] as $index => $item){
            $debugger->data['data'][$index]['amount'] = $this->assistant->number->amount($item['amount']);
            $debugger->data['data'][$index]['time'] = $this->assistant->time->text_date_time(TIME_FORMAT,$item['time']);
        }
        $debugger->status = 1;
        return $debugger;

    }

    public function create(){
        //save payment
        $this->assistant->crud->creator("payments",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }
    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'date' => 'date',
            'document_id' => 'required',
            'amount' => 'required|numeric',
            'bank_id' => 'required',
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
        $this->document_id_of = $_REQUEST['document_id'] ?? $this->document_id_of;
        $this->date = $_REQUEST['date'] ?? $this->date;
        $this->advance_payment_adjustment = $_REQUEST['advance_payment_adjustment'] ?? $this->advance_payment_adjustment;
        $this->note = $_REQUEST['note'] ?? $this->note;
        $this->amount = $_REQUEST['amount'] ?? $this->amount;
        $this->bank_id = $_REQUEST['bank_id'] ?? $this->bank_id;
        $this->transaction_number = $_REQUEST['transaction_number'] ?? $this->transaction_number;
        $this->reconciliation_payment = 0;
        $this->reconciliation_payment = $_REQUEST['bank_reconciliation'] ?? $this->reconciliation_payment;
        $this->user_id = $this->assistant->client->logged_user_id();
        $this->active = 1;
        if ($this->reconciliation_payment){
            $this->active = 0;
        }
        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }

    public function document_data_collection(){
        $this->payment_document_info->update_properties($this->document_id_of);

        if ($this->payment_document_info->active == 2){
            throw new Exception("Document deleted");
        }

    }

    public function payment_validation(){
        $net_payable_amount = 0;
        $information_instance = null;

        if ($this->payment_document_info->type_option == 1){///sale
            $information_instance = new Sale($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 2){/// return
            $information_instance = new SaleReturn($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 6){/// purchase payment
            $information_instance = new Purchase($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 7){/// purchase payment
            $information_instance = new PurchaseReturn($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 15){/// receipt collection
            $information_instance = new ReceiptCollection($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 29){/// receipt collection from customer
            $information_instance = new ReceiptCollectionFromCustomer($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }

        elseif ($this->payment_document_info->type_option == 16){/// receipt payment
            $information_instance = new ReceiptPayment($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }
        elseif ($this->payment_document_info->type_option == 30){/// receipt payment to supplier
            $information_instance = new ReceiptPaymentToSupplier($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }

        elseif ($this->payment_document_info->type_option == 4){/// delivery change
            $information_instance = new SaleChange($this->assistant->crud->connection);
            $information_instance->update_properties($this->document_id_of);
            $net_payable_amount = $information_instance->get_net_payable_amount();
            if ($information_instance->payment_type == "collection"){
                $this->description_text = "Collection";
            }
            if ($information_instance->payment_type == "payment"){
                $this->description_text = "Payment";
            }

            if ($information_instance->bank_reconciliation){
                throw new Exception("You have a pending request");
            }

        }


        if ($net_payable_amount < $this->amount ){
            throw new Exception("Payment amount not more than ".$net_payable_amount);
        }
        elseif ($this->amount < 1){
            throw new Exception("At least 1 required");
        }

    }

    public function increment_paid_amount_field(){
        if ($this->payment_document_info->type_option == 1){///sale
            $sale_instance = new Sale($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 2){///return
            $sale_instance = new SaleReturn($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 6){///purchase
            $sale_instance = new Purchase($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 7){///purchase return
            $sale_instance = new PurchaseReturn($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 15){/// receipt collection
            $sale_instance = new ReceiptCollection($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 29){/// receipt collection from customer
            $sale_instance = new ReceiptCollectionFromCustomer($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }

        elseif ($this->payment_document_info->type_option == 16){/// receipt payment
            $sale_instance = new ReceiptPayment($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }
        elseif ($this->payment_document_info->type_option == 30){/// receipt payment to supplier
            $sale_instance = new ReceiptPaymentToSupplier($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }

        elseif ($this->payment_document_info->type_option == 4){/// delivery change
            $sale_instance = new SaleChange($this->assistant->crud->connection);
            $sale_instance->paid_amount_increment($this->amount,$this->document_id_of);

        }


    }

    public function bank_balance_validation(){
        $bank_info = (new AccountHead($this->assistant->crud->connection))->bank_type_head($this->bank_id);
        if (!$bank_info){
            throw new Exception("Bank not found");
        }
        else{
            if (!$bank_info['bank_cash_assign']){
                throw new Exception($bank_info['name']." bank not assigned");
            }

            $current_balance = $bank_info['balance'] ?? 0;
            if ($current_balance < $this->amount){
                throw new Exception("Insufficient balance and not more than ".$current_balance);
            }
        }
        return true;
    }

    public function generate_accounts(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_manager_instance = new AccountsManager($this->assistant->crud->connection,$this->document_id_of,$setting_instance->business_type_id,$this->payment_document_info->branch_id,$this->payment_document_info->type_option);
        $account_head_instance = new AccountHead($this->assistant->crud->connection);
        $account_head_instance->update_properties($this->bank_id);

        $document_element_id = 0;
        $account_id = $this->bank_id;
        if ($this->payment_document_info->type_option == 1){//sale
            $this->description_text = "Collection"." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 5;
        }
        elseif ($this->payment_document_info->type_option == 2){//sale return
            $this->description_text = "Payment"." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 11;
            $this->bank_balance_validation();
        }
        elseif ($this->payment_document_info->type_option == 6){ //purchase
            $this->description_text = "Payment"." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 28;
            $this->bank_balance_validation();
        }
        elseif ($this->payment_document_info->type_option == 7){ //purchase return
            $this->description_text = "Collection"." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 33;
        }
        elseif ($this->payment_document_info->type_option == 15){ // receipt collection
            $this->description_text = "Collection"." - ".(new ReceiptCollectionItem($this->assistant->crud->connection))->accounts_payment_description($this->document_id_of);
            $document_element_id = 55;
        }
        elseif ($this->payment_document_info->type_option == 29){ // receipt collection from cutstomer
            $this->description_text = "Collection"." - ".(new ReceiptCollectionItem($this->assistant->crud->connection))->accounts_payment_description($this->document_id_of)." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 81;
        }

        elseif ($this->payment_document_info->type_option == 16){ // receipt payment
            $this->description_text = "Payment"." - ".(new ReceiptCollectionItem($this->assistant->crud->connection))->accounts_payment_description($this->document_id_of);
            $document_element_id = 57;
            $this->bank_balance_validation();
        }
        elseif ($this->payment_document_info->type_option == 30){ // receipt payment to supplier
            $this->description_text = "Payment"." - ".(new ReceiptCollectionItem($this->assistant->crud->connection))->accounts_payment_description($this->document_id_of)." - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            $document_element_id = 82;
            $this->bank_balance_validation();
        }

        elseif ($this->payment_document_info->type_option == 4){ // delivery change
            //// description text was set by payment validation method
            if ($this->description_text == "Collection"){
                $document_element_id = 18;
                $this->description_text .=" - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
            }
            elseif ($this->description_text == "Payment"){
                $document_element_id = 17;
                $this->description_text .=" - ".(new Profile($this->assistant->crud->connection))->accounts_description($this->payment_document_info->receiver_id);
                $this->bank_balance_validation();
            }


        }


        $accounts_manager_instance->add_registry($document_element_id,$this->payment_document_info->receiver_id,'',$this->amount,$this->description_text,'','',0,$account_id,$account_head_instance->bank_type);

        return $accounts_manager_instance->execute();
    }

    public function assign_payment_status(){
        $status = $this->payment_document_info->payment_status;
        if ($this->payment_document_info->type_option == 1){//sale
            $information_instance = new Sale($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 2){//sale return
            $information_instance = new SaleReturn($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 6){//purchase
            $information_instance = new Purchase($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 7){//purchase return
            $information_instance = new PurchaseReturn($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 15){// receipt collection
            $information_instance = new ReceiptCollection($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 29){// receipt collection from customer
            $information_instance = new ReceiptCollectionFromCustomer($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }

        elseif ($this->payment_document_info->type_option == 16){// receipt payment
            $information_instance = new ReceiptPayment($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }
        elseif ($this->payment_document_info->type_option == 30){// receipt payment from supplier
            $information_instance = new ReceiptPaymentToSupplier($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }

        elseif ($this->payment_document_info->type_option == 4){// delivery change
            $information_instance = new SaleChange($this->assistant->crud->connection);
            $status = $information_instance->assign_payment_status($this->document_id_of);
        }






        return $status;
    }

    public function activate_reconciliation_in_document(){
        if ($this->payment_document_info->type_option == 1){//sale
            $information_instance = new Sale($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 2){//return
            $information_instance = new SaleReturn($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 6){// purchase
            $information_instance = new Purchase($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 7){// purchase return
            $information_instance = new PurchaseReturn($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 15){// receipt collection
            $information_instance = new ReceiptCollection($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 29){// receipt collection from customer
            $information_instance = new ReceiptCollectionFromCustomer($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }

        elseif ($this->payment_document_info->type_option == 16){// receipt payment
            $information_instance = new ReceiptPayment($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }
        elseif ($this->payment_document_info->type_option == 30){// receipt payment to supplier
            $information_instance = new ReceiptPaymentToSupplier($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }

        elseif ($this->payment_document_info->type_option == 4){// sale change
            $information_instance = new SaleChange($this->assistant->crud->connection);
            $information_instance->update_reconciliation_status($this->document_id_of,1);
        }



    }


    public function send_push_pull_message(){

        /// if sale
        if ($this->payment_document_info->type_option == 1){
            $this->receiver_id = $this->payment_document_info->receiver_id;
            $this->document_member_id = $this->payment_document_info->member_id;

            $sale_instance = new Sale($this->assistant->crud->connection);
            $sale_instance->update_properties($this->document_id_of);

            $profile_instance = new Profile($this->assistant->crud->connection);
            $profile_instance->update_properties($this->receiver_id);

            $system_notification_params_instance = new SystemNotificationTemplateParams();



            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_customer_bulk_message_template_property();

            $setting_instance->update_property();
            $message_instance = new SendCustomerMessageAndNotification($this->assistant->crud->connection);
            $message_instance->sender = $this->document_id_of;
            $message_instance->receiver = $this->receiver_id;
            $message_instance->message = $setting_instance->customer_bulk_message_templates['invoice_payment_reminder'] ?? '';
            $message_instance->message_title = $this->document_member_id;
            $message_instance->notification_title = "Payment reminder";
            $message_instance->message_category = 'notify';
            $message_instance->icon = $setting_instance->favicon;

            $system_notification_params_instance->document_member_id = $this->document_member_id;
            $system_notification_params_instance->company_name = $setting_instance->company_name;
            $system_notification_params_instance->due_amount = $sale_instance->get_net_payable_amount();
            $system_notification_params_instance->total_amount = $this->assistant->number->amount($sale_instance->net_payable_amount,2);
            $system_notification_params_instance->user_name = $profile_instance->name;
            $system_notification_params_instance->issue_date = $sale_instance->issue_date;
            $system_notification_params_instance->payment_status = (new DocumentStatusDefinition())->get_payment_status($this->payment_document_info->payment_status);


            $message_instance->template_render_params = $system_notification_params_instance->get_params();

            $message_instance->execution();
        }

    }

    public function update_user_default_payment_method(){
        $debugger = new Debugger();
        $_REQUEST['value'] = $this->bank_id;
        $_REQUEST['type'] = 'software_payment_method';

        $setting_update = (new Setting($this->assistant->crud->connection))->update_from_request(true);
        if (!$setting_update->status){
            $debugger->merge_issues_from_other($setting_update);
        }
        else{
            $debugger->status = 1;
        }
        return $debugger;
    }



    public function advance_payment_adjustment_save(){
        $advance_payment_adjustment_instance = new AdvancePaymentAdjustment($this->assistant->crud->connection);
        $advance_payment_adjustment_instance->document_id = $this->document_id;
        $advance_payment_adjustment_instance->active = $this->reconciliation_payment ? 0 : 1;
        $advance_payment_adjustment_instance->remain_amount = $this->amount;
        return $advance_payment_adjustment_instance->create();
    }


    public function add(){
        $debugger_instance = new Debugger();

        try{
            $validation = $this->form_data_validation();
            if (!$validation->status){
                $debugger_instance->merge_issues_from_other($validation);
                return $debugger_instance;
            }

            $this->form_data_collection();
            $this->document_data_collection();
            $this->payment_validation();



            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                $document_instance = new Document($this->assistant->crud->connection);
                $document_info = $document_instance->create_document($this->document_type_id,$this->document_type_option_id,$this->payment_document_info->branch_id,$this->payment_document_info->receiver_id);
                $this->document_id = $document_info->document_id;

                /// save payment information
                $this->create();
                if (!$this->reconciliation_payment){
                    $this->increment_paid_amount_field();
                    if ($this->accounts_entry_switch){
                        $generate_accounts = $this->generate_accounts();
                        if (!$generate_accounts->status){
                            $debugger_instance->merge_issues_from_other($generate_accounts);
                        }
                    }

                    $debugger_instance->add_property('payment_status',$this->assign_payment_status());

                }
                else{
                    $this->activate_reconciliation_in_document();
                    $debugger_instance->add_property('payment_status',$this->payment_document_info->payment_status);
                }

                if ($this->payment_document_info->type_option == 29 || $this->payment_document_info->type_option == 30){
                    $this->advance_payment_adjustment_save();
                    if ($this->advance_payment_adjustment){
                        $auto_payment = (new AdvancePaymentAdjustment($this->assistant->crud->connection))->sale_bill_payment_by_balance($this->document_id);
                        if (!$auto_payment->status){
                            $debugger_instance->merge_issues_from_other($auto_payment);
                        }
                    }
                }


                if ($this->reconciliation_payment){
                    $this->save_activity($this->document_id,"request");
                }
                else{
                    $this->save_activity($this->document_id,"add");
                }


                $debugger_instance->add_property("document_id",$this->document_id_of);
                $debugger_instance->add_property("bank_id",$this->bank_id);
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
            try{
                $update_method = $this->update_user_default_payment_method();
                if (!$update_method->status){
                    $debugger_instance->merge_issues_from_other($update_method);
                }
                $this->send_push_pull_message();
            }catch (Exception $exception){}

        }


        return $debugger_instance;
    }

    public function edit_form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'activity' => 'required',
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
        $this->document_id = $_REQUEST['document_id'] ?? $this->document_id;
        $this->edit_status = $_REQUEST['activity'] ?? $this->edit_status;
        return true;
    }

    public function reconciliation_validation(){
        $this->update_properties($this->document_id);
        $this->payment_document_info = new Document($this->assistant->crud->connection);
        $this->payment_document_info->update_properties($this->document_id_of);
        if ($this->active != 0){
            throw new Exception("Status already changed");
        }
    }




    public function deactivate_reconciliation_in_document(){
        if ($this->payment_document_info->type_option == 1){//sale
            $sale_instance = new Sale($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 2){//return
            $sale_instance = new SaleReturn($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 6){//purchase
            $sale_instance = new Purchase($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 7){//purchase return
            $sale_instance = new PurchaseReturn($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 15){// receipt collection
            $sale_instance = new ReceiptCollection($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 29){// receipt collection from customer
            $sale_instance = new ReceiptCollectionFromCustomer($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }

        elseif ($this->payment_document_info->type_option == 16){// receipt payment
            $sale_instance = new ReceiptPayment($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }
        elseif ($this->payment_document_info->type_option == 30){// receipt payment to supplier
            $sale_instance = new ReceiptPaymentToSupplier($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }

        elseif ($this->payment_document_info->type_option == 4){// delivery change
            $sale_instance = new SaleChange($this->assistant->crud->connection);
            $sale_instance->update_reconciliation_status($this->document_id_of,0);
        }



    }

    public function basic_update(){
        return $this->assistant->crud->modifier("payments","where document_id = :document_id",array(
            "updates" => array(
                "active" => $this->edit_status
            ),
            "condition_data" => array(
                ":document_id" => $this->document_id
            )
        ));
    }

    public function edit(){
        $debugger_instance = new Debugger();

        try{
            $validation = $this->edit_form_data_validation();
            if (!$validation->status){
                $debugger_instance->merge_issues_from_other($validation);
                return $debugger_instance;
            }

            $this->edit_form_data_collection();
            $this->reconciliation_validation();


            new MysqlTransaction(function ($transaction) use(&$debugger_instance){

                $this->assistant->crud->connection = $transaction->connection;

                /// update payment information
                $this->basic_update();
                if ($this->edit_status == 1){
                    $this->increment_paid_amount_field();
                    if ($this->accounts_entry_switch){
                        $generate_accounts = $this->generate_accounts();
                        if (!$generate_accounts->status){
                            $debugger_instance->merge_issues_from_other($generate_accounts);
                        }
                    }


                    $this->assign_payment_status();

                }

                $this->deactivate_reconciliation_in_document();


                if ($this->edit_status == 3){
                    $this->save_activity($this->document_id,"cancel");
                }
                else{
                    $this->save_activity($this->document_id,"add");
                }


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


        return $debugger_instance;
    }

    public function delete($document_id){
        return $this->assistant->crud->deleter("payments","where document_id=:document_id",array(
            ":document_id" => $document_id
        ));
    }
}
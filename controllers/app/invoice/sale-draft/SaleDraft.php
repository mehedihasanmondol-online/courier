<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/21/2021
 * Time: 11:31 AM
 */

class SaleDraft extends Sale
{
    public $model;
    public $assistant;

    use \App\Sale\Model\SaleTrait;
    use SupportImageActionTrait;
    use ActivityActionTrait;

    public $document_type_option_id = 21;
    public $document_type_id = 1;
    public $sale_document_id = "";
    public $branch_id = "";
    public $receiver_id = "";
    public $table_name = "invoice_draft_sales";


    public function __construct($connection = null)
    {
        parent::__construct($connection);
        $this->model = new App\SaleDraft\Model\SaleDraft();
        $this->assistant = new CommonAssistant($connection);

    }

    public function get_list($requirement=array(),$limit=0,$skip=0,$pos=false){
        $debugger = new Debugger();
        $document_id = $requirement['document_id'] ?? '';
        $search_keyword = $requirement['search_keyword'] ?? '';

        $multiple_result = true;
        if ($document_id){
            $multiple_result = false;
        }

        $columns = $this->assistant->crud->columns_by_model(new App\SaleDraft\Model\SaleDraftBasicView());
        $sql = "left join documents on documents.document_id = invoice_draft_sales.document_id 
        left join profiles as creator_profile on creator_profile.user_id = documents.creator_id  
        left join profiles as customer_profile on customer_profile.user_id = documents.receiver_id 
        where documents.active != :delete  ";
        $data = array(
            ":delete" => 2,
        );
        if ($document_id){
            $sql .= ' and invoice_draft_sales.document_id = :document_id ';
            $data[':document_id'] = $document_id;
        }
        if (!$document_id){
            $sql .= '  and documents.branch_id = :branch_id ';
            $data[':branch_id'] = $this->assistant->client->logged_branch_id();
        }

        if ($search_keyword){
            $sql .= " and 
            ( 
            
            customer_profile.name like :customer_keyword or 
            invoice_draft_sales.memo_number like :memo_keyword or 
            documents.member_id like :member_keyword or 
            documents.time like :time_keyword 
            )
            ";
            $data = array_merge($data,array(
                ":customer_keyword" => "%$search_keyword%",
                ":member_keyword" => "%$search_keyword%",
                ":memo_keyword" => "%$search_keyword%",
                ":time_keyword" => "%$search_keyword%",
            ));
        }

        if ($limit and !$document_id){
            $sql .= " order by invoice_draft_sales.id desc limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("invoice_draft_sales",$columns,$sql,$data,$multiple_result);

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
    public function get_basic($document_id){
        return $this->get_list(array("document_id" => $document_id),1)->data;
    }
    public function get_draft_document($document_id){

        $columns = $this->assistant->crud->columns_by_model(new App\SaleDraft\Model\SaleDraftDocumentView());
        $sql = " left join documents on documents.document_id = invoice_draft_sales.document_id 
        where invoice_draft_sales.document_id = :document_id";
        $data = array(
            ":document_id" => $document_id,
        );

        //নিচের মডেলটাকে Document view ধরে query result থেকে যা আসবে তা এই মডেল্ এর সাথে merge করে দিতে হবে।
        $draft_document = new \App\SaleDraft\Model\SaleDraftDocumentView();


        foreach ($this->assistant->crud->retriever("invoice_draft_sales",$columns,$sql,$data) as $key => $value){
            $draft_document->$key = $value;
        }

        $draft_document_custom_property_view = new \App\SaleDraft\Model\SaleDocumentCustomPropertyView();
        $array_instance = new ArrayAction();
        $invoice_instance = new InvoiceType();
        $coordinator_instance = new Coordinator($this->assistant->crud->connection);
        $draft_item_instance = new SaleDraftItem($this->assistant->crud->connection);
        $support_image_instance = new SupportImage($this->assistant->crud->connection);
        $filter = $array_instance->query_in_array($invoice_instance->options,array(
            "id" => $this->document_type_option_id
        ));

        if ($filter){
            $draft_document_custom_property_view->document_type_option_name = $filter['name'];
        }
        if ($draft_document->document_id){
            $draft_document_custom_property_view->items = $draft_item_instance->get_draft_sale_items($document_id);
            $draft_document_custom_property_view->coordinator_ids = $coordinator_instance->get_coordinator_ids($document_id);

            $draft_document->total_labor_cost = $this->assistant->number->amount($draft_document->total_labor_cost,2);
            $draft_document->total_transport_cost = $this->assistant->number->amount($draft_document->total_transport_cost,2);
            $draft_document->discount = $this->assistant->number->amount($draft_document->discount,2);
            $draft_document->vat = $this->assistant->number->amount($draft_document->vat,2);
            $draft_document_custom_property_view->support_images = $support_image_instance->get_images($document_id);

            if ($draft_document_custom_property_view->support_images){
                $draft_document_custom_property_view->support_image_available = 1;
            }
            $draft_document_custom_property_view->date_format_issue_date = $this->assistant->time->text_date_time("Y-m-d",$draft_document->issue_date);


        }
        $document_action_permissions = (new PageComponent($this->assistant->crud->connection))->document_action_permissions($this->document_type_id,$this->document_type_option_id);


        return array_merge($this->assistant->crud->object_vars_by_model(new \App\SaleDraft\Model\SaleDraftDocumentView(),$draft_document),get_object_vars($draft_document_custom_property_view),$document_action_permissions);


    }

    public function save_draft_items(){
        $draft_item_instance = new SaleDraftItem($this->assistant->crud->connection);
        foreach ($this->items as $item){
            $draft_item_instance->branch_item_id = $item['branch_item_id'];
            $draft_item_instance->branch_item_size_id = $item['branch_item_size_id'];
            $draft_item_instance->branch_item_inventory_type_id = $item['branch_item_inventory_type_id'];
            $draft_item_instance->quantity = $item['quantity'];
            $draft_item_instance->flat_quantity = $item['flat_quantity'];
            $draft_item_instance->rate = $item['rate'];
            $draft_item_instance->line_total = $item['line_total'];
            $draft_item_instance->grand_line_total = $item['grand_total'];
            $draft_item_instance->bonus_id = $item['bonus_id'];
            $draft_item_instance->bonus_amount = $item['bonus_amount'];
            $draft_item_instance->bonus_quantity = $item['bonus_quantity'];
            $draft_item_instance->unit_id = $item['unit_id'];
            $draft_item_instance->document_id = $this->document_id;
            $draft_item_instance->vat_type = 'flat';
            $draft_item_instance->vat = $item['vat'];
            $draft_item_instance->flat_vat = $item['flat_vat'];

            $draft_item_instance->create();
        }
        return true;
    }


    public function create(){
        //save  draft
        $this->assistant->crud->creator("invoice_draft_sales",$this->assistant->crud->prepare_insert_data($this->model,$this));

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

                /// save invoice draft information
                $this->create();

                $this->sale_person_record();

                //save draft items information
                $this->save_draft_items();


                // save document profs
                $image_upload = $this->save_images();
                if (!$image_upload->status){
                    $debugger_instance->merge_issues_from_other($image_upload);
                }
                // save coordinators record
                $this->save_coordinators();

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

                $document_instance = new Document($this->assistant->crud->connection);
                $document_instance->delete($document_id);
                $this->save_activity($document_id,"delete");
                $transaction->status = 1;

                $debugger->add_property('document_id',$document_id);
                $debugger->add_property('description',$document_instance->member_id);



            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message("Delete successful");
        }
        return $debugger;
    }
}
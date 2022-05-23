<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 6:14 PM
 */

class DocumentElementTransaction
{
    public $model;
    public $assistant;

    use \App\DocumentElementTransaction\Model\DocumentElementTransactionTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->model = new App\DocumentElementTransaction\Model\DocumentElementTransaction();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($document_id,$business_category_type,$amount,$source,$advance_source){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionView());
        $sql = "
        where document_id = :document_id and business_category_type = :business_category_type and amount = :amount and source = :source and advance_source = :advance_source   ";
        $result = $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,array(
            ":document_id" => $document_id,
            ":business_category_type" => $business_category_type,
            ":amount" => $amount,
            ":source" => $source,
            ":advance_source" => $advance_source,
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
            $this->document_id = $document_id;
            $this->business_category_type = $business_category_type;
            $this->amount = $amount;
            $this->source = $source;
            $this->advance_source = $advance_source;
        }

        return true;
    }

    public function get_duplicate($branch_id,$document_id,$document_type_option_id,$business_category_type,
                                  $document_element_id,$secondary_alternate_account_id,$source,$advance_source,
                                  $amount,$description,$subjective_amount,$time,$tag,$id){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionMigrationView());
        $sql = "
        where 
        branch_id = :branch_id and
        document_id = :document_id and
        document_type_option_id = :document_type_option_id and
        business_category_type = :business_category_type and
        document_element_id = :document_element_id and
        secondary_alternate_account_id = :secondary_alternate_account_id and
        source = :source and
        advance_source = :advance_source and
        amount = :amount and
        description = :description and
        time = :time and
        tag = :tag and
        id != :id 
           ";
        return $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,array(
            ":branch_id" => $branch_id,
            ":document_id" => $document_id,
            ":document_type_option_id" => $document_type_option_id,
            ":business_category_type" => $business_category_type,
            ":document_element_id" => $document_element_id,
            ":secondary_alternate_account_id" => $secondary_alternate_account_id,
            ":source" => $source,
            ":advance_source" => $advance_source,
            ":amount" => $amount,
            ":description" => $description,
            ":time" => $time,
            ":tag" => $tag,
            ":id" => $id,
        ));

    }

    public function get_transaction_for_duplicate_remove($last_id=0){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionView());

        $sql = " where id > :last_id
         limit 1 
         ";

        $data = array(
            ":last_id" => $last_id
        );


        $result = $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data);

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
        }


    }



    public function get_first_entry_date(){
        $result = $this->assistant->crud->retriever("document_element_transactions","date(time) as date","limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function get_last_entry_date(){
        $result = $this->assistant->crud->retriever("document_element_transactions","date(time) as date","order by time desc limit 1");
        return $result['date'] ?? date("Y-m-d");
    }

    public function create(){
        //save
        $this->assistant->crud->creator("document_element_transactions",$this->assistant->crud->prepare_insert_data($this->model,$this));

        return true;
    }

    public function get_transactions_by_document($document_id){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionView());
        $sql = "  where document_element_transactions.document_id = :document_id ";
        $data = array(
            ":document_id" => $document_id,
        );

        return $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data,true);


    }

    public function get_transactions_by_document_ids($document_ids,$date=null){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionView());
        $join_document_ids = $this->assistant->crud->sql_in_maker($document_ids);
        $sql = "  where document_element_transactions.document_id in($join_document_ids) ";
        $data = array(
        );
        if ($date){
            $sql .= " and date(document_element_transactions.time) = :date ";
            $data[':date'] = $date;
        }

        return $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data,true);


    }

    public function unmatched_type_tag_bank_elements($offset,$limit){
        $bank_types = array();
        foreach ((new BankCash())->bank_cash_types() as $type){
            $bank_types[] = $type['label'];
        }
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionBankTypeView());
        $join_bank_types = $this->assistant->crud->sql_in_maker($bank_types);
        $sql = " left join accounts_heads on document_element_transactions.secondary_alternate_account_id = accounts_heads.id 
          where document_element_transactions.tag in($join_bank_types) and document_element_transactions.tag != accounts_heads.bank_type limit $offset,$limit ";
        $data = array(
        );


        return $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data,true);


    }


    public function get_transactions_for_recalculate($document_id,$business_category_type,$time=null){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionView());
        $sql = "  where document_element_transactions.document_id  = :document_id and  document_element_transactions.business_category_type  = :business_category_type ";
        $data = array(
            ":document_id" => $document_id,
            ":business_category_type" => $business_category_type,
        );
        if ($time){
            $sql .= " and document_element_transactions.time = :time ";
            $data[':time'] = $time;
        }

        return $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data,true);


    }




    public function get_documents($requirement=array(),$limit=0,$skip=0){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionDocumentView());

        $date = $requirement['date'] ?? null;
        $sql = " 
        
         ";

        $data = array(
        );
        if ($date){
            $sql .= " where date(document_element_transactions.time) = :date ";
            $data[':date'] = $date;
        }
        $sql .= " group by document_element_transactions.document_id,document_element_transactions.time order by document_element_transactions.time asc ";

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        return  $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,$data,true);



    }

    public function set_cogs_last_transaction($offset){
        $columns = $this->assistant->crud->columns_by_model(new App\DocumentElementTransaction\Model\DocumentElementTransactionMigrationView());
        $sql = "
        where description like :cogs limit $offset,1 ";
        $result = $this->assistant->crud->retriever("document_element_transactions",$columns,$sql,array(
            ":cogs" => "cost of goods sold%",
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
        }

        return true;
    }

    public function update_subjective_amount($id,$amount){

        return $this->assistant->crud->modifier("document_element_transactions","where id = :id",array(
            "updates" => array(
                "subjective_amount" => $amount,
            ),
            "condition_data" => array(
                ":id" => $id

            )
        ));
    }

}
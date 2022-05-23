<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 5:59 PM
 */

namespace App\DocumentElementTransaction\Model;

trait DocumentElementTransactionTrait{
    public $id = "";
    public $branch_id = "";
    public $document_id = "";
    public $document_type_option_id = "";
    public $business_category_type = "";
    public $document_element_id = "";
    public $secondary_alternate_account_id = "";
    public $user_id = "";
    public $service_id = "";
    public $additional_service_id = "";
    public $connector_id = "";
    public $amount = "";
    public $description = "";
    public $subjective_amount = "";
    public $tag = "";
    public $time = "";

}

class DocumentElementTransaction
{
    use DocumentElementTransactionTrait;
}

class DocumentElementTransactionSchema implements \ModelInterface {
    use DocumentElementTransactionTrait;
    public function get_schema(){
        /// to be continue when available time

//        $this->type = new \ModelFieldDesigner("type","30","varchar","index","");
//        $this->type_option = new \ModelFieldDesigner("type","30","varchar","index","");
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DocumentElementTransactionView extends DocumentElementTransaction {
    public function __construct()
    {
        $this->id = "document_element_transactions.id";
        $this->branch_id = "document_element_transactions.branch_id";
        $this->document_id = "document_element_transactions.document_id";
        $this->amount = "document_element_transactions.amount";
        $this->time = "document_element_transactions.time";
        $this->document_type_option_id = "document_element_transactions.document_type_option_id";
        $this->user_id = "document_element_transactions.user_id";
        $this->subjective_amount = "document_element_transactions.subjective_amount";
        $this->business_category_type = "document_element_transactions.business_category_type";
        $this->description = "document_element_transactions.description";
        $this->service_id = "document_element_transactions.service_id";
        $this->additional_service_id = "document_element_transactions.additional_service_id";
        $this->connector_id = "document_element_transactions.connector_id";
        $this->document_element_id = "document_element_transactions.document_element_id";
        $this->secondary_alternate_account_id = "document_element_transactions.secondary_alternate_account_id";
        $this->tag = "document_element_transactions.tag";

    }
}

class DocumentElementTransactionDocumentView extends DocumentElementTransaction {
    public function __construct()
    {
        $this->branch_id = "document_element_transactions.branch_id";
        $this->document_id = "document_element_transactions.document_id";
        $this->time = "document_element_transactions.time";
        $this->document_type_option_id = "document_element_transactions.document_type_option_id";

    }
}

class DocumentElementTransactionMigrationView extends DocumentElementTransaction {
    public function __construct()
    {

        $this->id = "document_element_transactions.id";

    }
}

class DocumentElementTransactionBankTypeView extends DocumentElementTransaction {
    public $bank_type = "accounts_heads.bank_type";
    public function __construct()
    {
        $this->id = "document_element_transactions.id";

    }
}


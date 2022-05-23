<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/13/2021
 * Time: 11:50 AM
 */

namespace App\SaleUndeliveredCancel\Model;

trait SaleUndeliveredCancelTrait{
    public $id = "";
    public $document_id = "";
    public $document_id_of = "";
    public $total_amount = "";
    public $note = "";

}

class SaleUndeliveredCancel
{
    use SaleUndeliveredCancelTrait;
}

class SaleUndeliveredCancelSchema implements \ModelInterface {
    use SaleUndeliveredCancelTrait;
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

class SaleUndeliveredCancelView extends SaleUndeliveredCancel {
    public function __construct()
    {
        $this->document_id = "invoice_undelivered_cancel_records.document_id";
        $this->total_amount = "invoice_undelivered_cancel_records.total_amount";
        $this->note = "invoice_undelivered_cancel_records.note";

    }
}

class SaleUndeliveredCancelBasicView extends SaleUndeliveredCancel {
    public $company_name = "customer_profile.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "invoice_undelivered_cancel_records.document_id";
    }
}

class SaleUndeliveredCancelDocumentView extends SaleUndeliveredCancelView {
    public $member_id = "documents.member_id";
    public $sale_member_id = "invoice_document.member_id as sale_member_id";
    public $memo_number = "invoice_sales.memo_number";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $sale_person_id = "user_sales_records.user_id as sale_person_id";
    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";
    public $branch_id= "documents.branch_id";

    public function __construct()
    {
        parent::__construct();
    }
}

class SaleUndeliveredCancelCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $coordinator_names = "";
    public $items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $activities = array();
}

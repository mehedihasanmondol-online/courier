<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/8/2021
 * Time: 10:54 AM
 */

namespace App\DeliveryChallan\Model;

trait DeliveryChallanTrait{
    public $id = "";
    public $document_id = "";
    public $document_id_of = "";
    public $change_in_total = "";
    public $change_out_total = "";
    public $change_balance = "";
    public $issue_date = "";
    public $total_amount = "";

}

class DeliveryChallan
{
    use DeliveryChallanTrait;
}

class DeliveryChallanSchema implements \ModelInterface {
    use DeliveryChallanTrait;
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
class DeliveryChallanView extends DeliveryChallan {
    public function __construct()
    {
        $this->document_id = "invoice_delivery_challans.document_id";
        $this->change_balance = "invoice_delivery_challans.change_balance";
        $this->change_in_total = "invoice_delivery_challans.change_in_total";
        $this->change_out_total = "invoice_delivery_challans.change_out_total";
        $this->change_balance = "invoice_delivery_challans.change_balance";
        $this->issue_date = "invoice_delivery_challans.issue_date";
    }
}

class DeliveryChallanDocumentView extends DeliveryChallanView {
    public $member_id = "documents.member_id";
    public $sale_member_id = "invoice_document.member_id as sale_member_id";
    public $memo_number = "invoice_sales.memo_number";
    public $branch_name = "branches.name as branch_name";
    public $time = "documents.time";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option as document_type_option";

    public $sale_person_id = "user_sales_records.user_id as sale_person_id";
    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $branch_id = "documents.branch_id";

    public function __construct()
    {
        parent::__construct();
    }
}

class DeliveryChallanBasicView extends DeliveryChallan {
    public $company_name = "customer_profile.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $delivery_status = "documents.delivery_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "invoice_delivery_challans.document_id";
    }
}

class DeliveryChallanCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $coordinator_names = "";
    public $items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $stock_customization = 0;
    public $return_adjustment = 0;
    public $customization = 0;
    public $date_format_issue_date = "";
}

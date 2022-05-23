<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/15/2021
 * Time: 9:28 AM
 */

namespace App\EarningTransfer\Model;

trait EarningTransferTrait{
    public $id = "";
    public $document_id = "";
    public $amount = "";
    public $issue_date = "";
    public $start_date = "";
    public $note = "";

}


class EarningTransfer
{
    use EarningTransferTrait;
}

class EarningTransferSchema implements \ModelInterface {
    use EarningTransferTrait;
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


class EarningTransferView extends EarningTransfer {
    public function __construct()
    {
        $this->document_id = "transfer_earnings.document_id";

        $this->issue_date = "transfer_earnings.issue_date";
        $this->start_date = "date(transfer_earnings.start_date) as start_date";
        $this->note = "transfer_earnings.note";

        $this->amount = "transfer_earnings.amount";

    }
}

class EarningTransferDocumentView extends EarningTransferView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $branch_id = "documents.branch_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $sender_branch_name = "branches.name as sender_branch_name";
    public $sender_branch_address = "branches.address as sender_branch_address";



    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
    }
}

class EarningTransferDocumentCustomPropertyView{
    public $document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $different_date = "";
    public $issue_date = "";
    public $coordinator_names = "";
    public $coordinator_ids = "";
    public $items = array();
    public $amount_as_words = "";
    public $support_images = "";
    public $support_image_available = 0;
    public $date_format_issue_date = "";
    public $activities = array();
}


class EarningTransferBasicView extends EarningTransfer {
    public $member_id = "documents.member_id";
    public $flag = "creator_profile.name as flag";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "transfer_earnings.document_id";
    }
}
class ContraReceiveBasicView extends EarningTransferBasicView {
    public $receiver_name = "branches.name as receiver_name";

}

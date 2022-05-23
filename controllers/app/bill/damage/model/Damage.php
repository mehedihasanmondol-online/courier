<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/13/2021
 * Time: 9:40 PM
 */

namespace App\Damage\Model;

trait DamageTrait{
    public $id = "";
    public $document_id = "";
    public $grand_total = "";
    public $net_payable_amount = "";
    public $issue_date = "";
    public $note = "";
    public $memo_number = "";
}

class Damage
{
    use DamageTrait;
}

class DamageSchema implements \ModelInterface {
    use DamageTrait;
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

class DamageView extends Damage {
    public function __construct()
    {
        $this->document_id = "bill_damage_outs.document_id";

        $this->grand_total = "bill_damage_outs.grand_total";
        $this->issue_date = "bill_damage_outs.issue_date";
        $this->memo_number = "bill_damage_outs.memo_number";
        $this->net_payable_amount = "bill_damage_outs.net_payable_amount";
        $this->note = "bill_damage_outs.note";


    }
}

class DamageDocumentView extends DamageView {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $check_status = "documents.check_status";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option document_type_option";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";
    public $check_user_id = "checked_documents.user_id as check_user_id";

    public $sender_branch_name = "branches.name as sender_branch_name";
    public $sender_branch_address = "branches.address as sender_branch_address";

    public $branch_id = "documents.branch_id";


    public $check_status_text = "case when checked_documents.id is null then 0 else checked_documents.status end as check_status_text";


    public function __construct()
    {
        parent::__construct();
    }
}

class DamageDocumentCustomPropertyView{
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

class DamageBasicView extends Damage {
    public $member_id = "documents.member_id";
    public $time = "documents.time";
    public $flag = "creator_profile.name as flag";
    public $check_status = "documents.check_status";
    public $payment_status = "documents.payment_status";
    public $type_option = "documents.type_option";
    public function __construct()
    {
        $this->document_id = "bill_damage_outs.document_id";
        $this->memo_number = "bill_damage_outs.memo_number";
    }
}
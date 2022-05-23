<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:13 AM
 */

namespace App\Payment\Model;

trait PaymentTrait{
    public $id = "";
    public $user_id = "";
    public $document_id = "";
    public $document_id_of = "";
    public $bank_id = "";
    public $amount = "";
    public $date = "";
    public $transaction_number = "";
    public $note = "";
    public $active = "";
    public $time = "";
    public $payment_mode = "";
    public $reconciliation_payment = "";
}

class Payment
{
    use PaymentTrait;
}

class PaymentSchema implements \ModelInterface
{
    use PaymentTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class PaymentView extends Payment {
    public function __construct()
    {
        $this->user_id = "payments.user_id";
        $this->amount = "payments.amount";
        $this->reconciliation_payment = "payments.reconciliation_payment";
        $this->bank_id = "payments.bank_id";
        $this->document_id_of = "payments.document_id_of";
        $this->active = "payments.active";
    }
}

class PaymentDataTableView extends Payment {
    public $sender_name = "profiles.name as sender_name";
    public $sender_image = "profiles.image as sender_image";
    public $bank_name = "accounts_heads.name as bank_name";
    public function __construct()
    {
        $this->user_id = "payments.user_id";
        $this->amount = "payments.amount";
        $this->document_id = "payments.document_id";
        $this->active = "payments.active";
        $this->date = "payments.date";
        $this->time = "payments.time";
        $this->note = "payments.note";
        $this->transaction_number = "payments.transaction_number";
    }
}

class PaymentBasicView extends Payment {

    public $member_id = "documents.member_id";
    public $type_option = "documents.type_option";

    public function __construct()
    {

        $this->document_id = "payments.document_id";
        $this->time = "documents.time";
    }
}

class PaymentRecordView extends Payment {
    public $company_name = "customer_profile.name as receiver_name";
    public $flag = "creator_profile.name as flag";
    public $member_id = "documents.member_id";
    public $type_option = "documents.type_option";
    public $root_type_option = "root_document.type_option as root_type_option";
    public $root_type = "root_document.type as root_type";

    public function __construct()
    {

        $this->document_id = "payments.document_id";
        $this->amount = "payments.amount";
        $this->time = "documents.time";
    }
}

class PaymentDocumentView extends Payment {
    public $member_id = "documents.member_id";
    public $root_member_id = "root_document.member_id as root_member_id";
    public $document_type = "documents.type as document_type";
    public $document_type_option = "documents.type_option as document_type_option";
    public $root_document_type_option = "root_document.type_option as root_document_type_option";
    public $root_document_type = "root_document.type as root_document_type";

    public $creator_id = "documents.creator_id";
    public $receiver_id = "documents.receiver_id";

    public $branch_id = "documents.branch_id";
    public $bank_name = "accounts_heads.name as bank_name";

    public function __construct()
    {
        $this->amount = "payments.amount";
        $this->time = "documents.time";
        $this->date = "payments.date";
        $this->note = "payments.note";
        $this->transaction_number = "payments.transaction_number";
    }
}

class PaymentCustomPropertyView{
    public $document_type_option_name = "";
    public $root_document_type_option_name = "";
    public $print_date = "";
    public $document_time = "";
    public $amount_as_words = "";

}


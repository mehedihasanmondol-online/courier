<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:13 AM
 */

namespace App\AutoPayment\Model;

trait AutoPaymentTrait{
    public $id = "";
    public $document_id = "";
    public $receipt_document_id = "";
    public $payment_document_id = "";
}

class AutoPayment
{
    use AutoPaymentTrait;
}

class AutoPaymentSchema implements \ModelInterface
{
    use AutoPaymentTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class AutoPaymentView extends AutoPayment {
    public $amount = "payments.amount";
    public function __construct()
    {
        $this->document_id = "auto_payments.document_id";
        $this->payment_document_id = "auto_payments.payment_document_id";
        $this->receipt_document_id = "auto_payments.receipt_document_id";
    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/27/2021
 * Time: 11:13 AM
 */

namespace App\AdvancePaymentAdjustment\Model;

trait AdvancePaymentAdjustmentTrait{
    public $id = "";
    public $document_id = "";
    public $active = "";
    public $remain_amount = "";
}

class AdvancePaymentAdjustment
{
    use AdvancePaymentAdjustmentTrait;
}

class AdvancePaymentAdjustmentSchema implements \ModelInterface
{
    use AdvancePaymentAdjustmentTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class AdvancePaymentAdjustmentView extends AdvancePaymentAdjustment {
    public function __construct()
    {
        $this->document_id = "advance_payment_adjustments.document_id";
        $this->active = "advance_payment_adjustments.active";
        $this->remain_amount = "advance_payment_adjustments.remain_amount";
    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 1:30 PM
 */

namespace System\SMS\Model;

trait SMSTrait{
    public $id = "";
    public $mobile = "";
    public $message = "";
    public $time = 0;
    public $delivered = "";
}
class SMS{
    use SMSTrait;
}
class SMSSchema implements \ModelInterface
{
    use SMSTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}
class SMSView extends SMS {
    public function __construct()
    {
        $this->mobile = "sms.type";
        $this->message = "sms.message";
        $this->time = "sms.time";
    }
}

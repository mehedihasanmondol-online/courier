<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 1/15/2022
 * Time: 8:44 PM
 */

class DocumentTypeSetter
{
    public $assistant;
    public $document_types = array();

    /* default settings তৈরি করতে গেলে document element in accounts and switches data লাগবেনা । এবং যেতেহু document element in accounts
   এর সাথে ‍settings class or database query এর সমপর্ক আছে তাই infinite loop চলবে program hang হয়ে যাবে।
    তাই  $document_element_and_switch param ব্যবাহার করা হল।
    */
    public function __construct($connection=null,$document_element_and_switch=true)
    {
        $this->assistant = new CommonAssistant($connection);

        $this->document_types[] = (new InvoiceType())->get_meta();
        $this->document_types[] = (new WithdrawalType())->get_meta();
//        $this->document_types[] = (new BillType())->get_meta();
//        $this->document_types[] = (new ReceiptType($this->assistant->crud->connection,$document_element_and_switch))->get_meta();
//            $this->document_types[] = (new RequisitionType())->get_meta();
//        $this->document_types[] = (new TransferType())->get_meta();
//        $this->document_types[] = (new ManufactureType())->get_meta();
        $this->document_types[] = (new OpeningBalanceType())->get_meta();
    }

}
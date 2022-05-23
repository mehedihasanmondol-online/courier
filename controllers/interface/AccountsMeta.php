<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/29/2021
 * Time: 9:45 PM
 */

class AccountsRegistryMeta
{
    public $secondary_alternate_account_id = "";
    public $user_id = "";
    public $service_id = "";
    public $additional_service_id = "";
    public $connector_id = "";
    public $description = "";
    public $amount = "";
    public $document_element_id = "";
    public $subjective_amount = "";
    public $tag = "";

    public function __construct($document_element_id,$user_id,$service_id,$amount,$description,$additional_service_id="",$connector_id="",$secondary_alternate_account_id=0,$subjective_amount=0,$tag=null)
    {
        $this->secondary_alternate_account_id = $secondary_alternate_account_id;
        $this->user_id = $user_id;
        $this->service_id = $service_id;
        $this->additional_service_id = $additional_service_id;
        $this->connector_id = $connector_id;
        $this->amount = $amount;
        $this->description = $description;
        $this->document_element_id = $document_element_id;
        $this->subjective_amount = $subjective_amount;
        $this->tag = $tag;
    }
    public function get_meta(){
        return get_object_vars($this);
    }
}

class AccountsMeta{
    use \App\Accounts\Model\AccountsTrait;
    public function __construct($account_id,$description,$amount,$branch_id,$user_id,$service_id,$connector_id,$additional_service_id,$time,$document_id,$transaction_method,$transaction_type,$active,$ending_balance_calculate,$subjective_amount,$document_element_id)
    {
        $this->account_id = $account_id;
        $this->description =  $description;
        $this->amount =  $amount;
        $this->branch_id =  $branch_id;
        $this->user_id =  $user_id;
        $this->service_id =  $service_id;
        $this->additional_service_id =  $additional_service_id;
        $this->connector_id =  $connector_id;
        $this->time =  $time;
        $this->document_id =  $document_id;
        $this->transaction_method =  $transaction_method;
        $this->transaction_type =  $transaction_type;
        $this->active =  $active;
        $this->ending_balance_calculate =  $ending_balance_calculate;
        $this->subjective_amount =  $subjective_amount;
        $this->document_element_id =  $document_element_id;

    }
    public function get_meta(){
        return get_object_vars($this);
    }
}

class AccountsMaskMeta{
    public $mask = "";
    public $name = "";
    public $accounts_selection_type = "";
    public function __construct($mask,$accounts_selection_type="accounts_head")
    {
        $string_instance = new StringAction();
        $this->mask = $mask;
        $this->accounts_selection_type = $accounts_selection_type;
        $this->name = $string_instance->readable_text($this->mask);
    }


    public function get_meta(){
        return get_object_vars($this);
    }
}
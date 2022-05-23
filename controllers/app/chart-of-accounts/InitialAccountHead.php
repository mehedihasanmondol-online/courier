<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 5:52 AM
 */

class InitialAccountHead
{
    public $assistant;

    public $primary_accounts = array();
    public $secondary_accounts = array();

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
    }

    function get($business_type_id,$document_type_option_id = null){
        $primary_account_instance = new PrimaryAccount($this->assistant->crud->connection);
        $secondary_account_instance = new SecondaryAccount($this->assistant->crud->connection);
        $this->primary_accounts = $primary_account_instance->get_primary_accounts($business_type_id)->data;
        $this->secondary_accounts = $secondary_account_instance->get_secondary_accounts($business_type_id)->data;

        return true;
    }

}
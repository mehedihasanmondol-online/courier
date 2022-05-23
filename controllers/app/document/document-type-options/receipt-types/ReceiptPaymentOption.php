<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:19 AM
 */

class ReceiptPaymentOption
{
    public $assistant;

    use DocumentElementMetaTrait;

    public $document_type_id = 5;
    public $document_type_option_id = 16;

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial") {

            $this->add_element("payment", 57, 'secondary_account');

            $mask_list = (new AccountsReportTemplate())->get_accounts_mask_list("voucher_accounts", "payment");


            $account_ids = array();
            foreach ($mask_list as $item) {
                if ($item['accounts_ids'] and $item['mask'] == 'payment') {
                    $account_ids = array_merge($account_ids, explode(",", $item['accounts_ids']));
                }

            }

            $accounts = (new SecondaryAccount($this->assistant->crud->connection))->get_simple_secondary_accounts_by_ids($account_ids);
            foreach ($accounts as $account) {
                $this->add_element($account['name'], $this->document_type_id . $this->document_type_option_id . $account['id'], "secondary_account");
            }
        }
    }

   
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/21/2021
 * Time: 12:16 AM
 */

class ReceiptCollectionFromCustomerOption
{
    public $assistant;
    use DocumentElementMetaTrait;

    public $document_type_id = 5;
    public $document_type_option_id = 29;

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);

        $session_manager = new SessionManager();
        if ($session_manager->document_elements_type() == "financial") {
            $this->add_element("collection", 81, 'secondary_account');
            $mask_list = (new AccountsReportTemplate())->get_accounts_mask_list("voucher_accounts", "collection_from_customer");


            $account_ids = array();
            foreach ($mask_list as $item) {
                if ($item['accounts_ids'] and $item['mask'] == 'collection_from_customer') {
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
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/22/2021
 * Time: 1:59 PM
 */

namespace App\DocumentElementsInAccounts\Model;

trait DocumentElementsInAccountsTrait{
    public $id = "";
    public $document_element_id = "";
    public $document_type_option_id = "";
    public $accounts_id = "";
    public $business_type_id = "";
    public $account_selection_type = "";
    public $transaction_method = "";
    public $transaction_type = "";

}
class DocumentElementsInAccounts
{
    use DocumentElementsInAccountsTrait;
}

class DocumentElementsInAccountsSchema implements \ModelInterface {
    use DocumentElementsInAccountsTrait;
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

class DocumentElementsInAccountsView extends DocumentElementsInAccounts {
    public function __construct()
    {
        $this->id = "document_elements_in_accounts.id";
        $this->document_element_id = "document_elements_in_accounts.document_element_id";
        $this->accounts_id = "document_elements_in_accounts.accounts_id";
        $this->account_selection_type = "document_elements_in_accounts.account_selection_type";
        $this->transaction_method = "document_elements_in_accounts.transaction_method";
        $this->transaction_type = "document_elements_in_accounts.transaction_type";
    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 8:39 AM
 */

namespace App\AccountHead\Model;

trait AccountHeadTrait{
    public $id = "";
    public $name = "";
    public $secondary_account_id = "";
    public $business_type_id = "";
    public $description = "";
    public $icon = "";
    public $active = "";
    public $time = "";
    public $bank_type = "";

}

class AccountHead
{
    use AccountHeadTrait;
}

class AccountHeadSchema implements \ModelInterface {
    use AccountHeadTrait;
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

class AccountHeadView extends AccountHead {
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->id = "accounts_heads.id";
        $this->description = "accounts_heads.description";
        $this->bank_type = "accounts_heads.bank_type";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
    }
}


class AccountHeadListView extends AccountHead {
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
    }
}

class AccountHeadReceiptSourceView extends AccountHead {
    public $parent_name = "secondary_accounts.name as parent_name";
    public $grand_parent_name = "primary_accounts.name as grand_parent_name";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
    }
}

class AccountHeadListWithParentView extends AccountHead {
    public $parent_name = "parent.name as parent_name";
    public $grand_parent_name = "grand_parent.name as grand_parent_name";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
    }
}

class AccountHeadBankCashView extends AccountHead {
    public $bank_cash_assign = " case when branch_bank_cashes.active = 1 then 1 else 0 end as bank_cash_assign ";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
        $this->bank_type = "accounts_heads.bank_type";
        $this->description = "accounts_heads.description";
    }
}

class AccountHeadBankCashBalanceView extends AccountHead {
    public $balance = "bank_update.cash_equivalent_balance as balance ";
    public $bank_cash_assign = " case when branch_bank_cashes.active = 1 then 1 else 0 end as bank_cash_assign ";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
        $this->bank_type = "accounts_heads.bank_type";
        $this->description = "accounts_heads.description";
    }
}

class AccountHeadBankCashDataTableView extends AccountHead {
    public $balance = "bank_update.cash_equivalent_balance as balance ";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->id = "accounts_heads.id";
        $this->time = "accounts_heads.time";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
        $this->bank_type = "accounts_heads.bank_type";
        $this->description = "accounts_heads.description";
    }
}

class AccountHeadListMapView extends AccountHead {
    public $document_element_assign = true;
    public $document_element_id = "case when document_element.id is null then group_element.document_element_id else document_element.document_element_id end as document_element_id ";
    public $branch_bank_assign = "case when branch_bank_cashes.active then 1 else 0 end as branch_bank_assign ";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->description = "accounts_heads.description";
        $this->business_type_id = "accounts_heads.business_type_id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
        $this->document_element_assign = "case when document_element.id is null and group_element.id is null then 0 else 1 end as document_element_assign ";

    }
}
class AccountHeadListNormalMapView extends AccountHead {
    public $document_element_assign = true;
    public $document_element_id = "case when document_element.id is null then group_element.document_element_id else document_element.document_element_id end as document_element_id ";
    public $branch_bank_assign = "case when branch_bank_cashes.active then 1 else 0 end as branch_bank_assign ";
    public $accounts = "case when accounts.id then accounts.time else '' end as last_transaction ";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->description = "accounts_heads.description";
        $this->business_type_id = "accounts_heads.business_type_id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
        $this->document_element_assign = "case when document_element.id is null and group_element.id is null then 0 else 1 end as document_element_assign ";

    }
}

class AccountTypesView extends AccountHead {
    public $parent_name = "parent.name as parent_name";
    public $grand_parent_name = "grand_parent.name as grand_parent_name";
    public $parent_exist = "case when parent.id is null then 0 else 1 end as parent_exist";
    public $grand_parent_exist = "case when grand_parent.id is null then 0 else 1 end as grand_parent_exist";
    public function __construct()
    {
        $this->name = "accounts_heads.name";
        $this->bank_type = "accounts_heads.bank_type";
        $this->id = "accounts_heads.id";
        $this->secondary_account_id = "accounts_heads.secondary_account_id";
    }
}



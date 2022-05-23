<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/19/2021
 * Time: 1:17 PM
 */

namespace App\SecondaryAccount\Model;


trait SecondaryAccountTrait{
    public $id = "";
    public $business_type_id = "";
    public $primary_account_id = "";
    public $description = "";
    public $icon = "";
    public $name = "";
    public $active = "";
    public $time = "";
}

class SecondaryAccount
{
    use SecondaryAccountTrait;
}
class SecondaryAccountSchema implements \ModelInterface {
    use SecondaryAccountTrait;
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

class SecondaryAccountView extends SecondaryAccount {
    public $parent_id = "secondary_accounts.primary_account_id as parent_id";
    public function __construct()
    {
        $this->name = "secondary_accounts.name";
        $this->id = "secondary_accounts.id";
        $this->business_type_id = "secondary_accounts.business_type_id";
        $this->primary_account_id = "secondary_accounts.primary_account_id";
        $this->description = "secondary_accounts.description";

    }
}

class SecondaryAccountListView extends SecondaryAccount {
    public $map_exist = "case when document_elements_in_accounts.id is null then 0 else 1 end as map_exist";
    public $parent_name = "primary_accounts.name as parent_name";
    public function __construct()
    {
        $this->name = "secondary_accounts.name";
        $this->business_type_id = "secondary_accounts.business_type_id";
        $this->primary_account_id = "secondary_accounts.primary_account_id";
        $this->id = "secondary_accounts.id";
        $this->description = "secondary_accounts.description";
    }
}

class SecondaryAccountListDefaultMapView extends SecondaryAccount {
    public $parent_id = "secondary_accounts.primary_account_id as parent_id";
    public $parent_name = "primary_accounts.name as parent_name";
    public $parent_exist = "case when primary_accounts.id is null then 0 else 1 end as parent_exist";
    public $map_exist = "case when accounts_default_map.id is null then 0 else 1 end as map_exist";
    public function __construct()
    {
        $this->name = "secondary_accounts.name";
        $this->business_type_id = "secondary_accounts.business_type_id";
        $this->primary_account_id = "secondary_accounts.primary_account_id";
        $this->id = "secondary_accounts.id";
        $this->description = "secondary_accounts.description";
    }
}

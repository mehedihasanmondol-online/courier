<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/14/2021
 * Time: 5:31 PM
 */

namespace App\Customer\Model;

trait CustomerTrait{
    public $id = "";
    public $user_id = "";
    public $bangla_name= "";
    public $address =  "";
    public $address_in_english =  "";
    public $contact_person =  "";
    public $location =  "";
    public $second_contact =  "";
    public $active =  "";
    public $sale_person =  "";
    public $time =  "";
    public $balance =  "";
}
class Customer{
    use CustomerTrait;
}
class CustomerSchema implements \ModelInterface
{
    use CustomerTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class CustomerView extends Customer {
    public $location_id = "customers.location as location_id";
    public $member_id = "profiles.member_id";
    public $name = "profiles.name";
    public $image = "profiles.image";
    public $mobile = "profiles.mobile";
    public $sale_person_id = "customers.sale_person as sale_person_id";
    public $password = "profiles.password";
    public function __construct()
    {
        $this->user_id = "customers.user_id";
        $this->bangla_name = "customers.bangla_name";
        $this->address = "customers.address";
        $this->contact_person = "customers.contact_person";
        $this->second_contact = "customers.second_contact";
        $this->active = "customers.active";
        $this->location = 'location_tag.tag as location';
        $this->sale_person = "sale_person_profile.name as sale_person";
        $this->address_in_english = "customers.address_in_english";
        $this->balance = "balance_update.accural_balance as balance";

    }
}

class CustomerListView extends Customer {

}

class CustomerConfigView extends Customer {
    public function __construct()
    {
        $this->sale_person = "customers.sale_person";
    }
}
class CustomerListSelectizeView extends Customer {
    public $member_id = "profiles.member_id";
    public $name = "profiles.name";
    public $mobile = "profiles.mobile";
    public $user_type = "profiles.type as user_type";
    public $sale_person_id = "customers.sale_person as sale_person_id";

    public function __construct()
    {
        $this->user_id = "customers.user_id";
        $this->contact_person = "customers.contact_person";
        $this->location = "location_tag.tag as location";
        $this->address = "customers.address";
        $this->sale_person = "sale_person_info.name as sale_person_name";

    }
}

class CustomerListDataTableView extends Customer {
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $name = "profiles.name";

    public function __construct()
    {
        $this->user_id = "customers.user_id";
        $this->contact_person = "customers.contact_person";
        $this->active = "customers.active";
        $this->time = "customers.time";
        $this->location = 'location_tag.tag as location';
        $this->sale_person = "sale_person_profile.name as sale_person";

    }
}

class CustomerBalanceReportView extends Customer {
    public $mobile = "profiles.mobile";
    public $name = "profiles.name";

    public function __construct()
    {

        $this->balance = "balance_update.accural_balance as balance";
        $this->contact_person = "customers.contact_person";

    }
}

class CustomerDocumentView extends Customer {

    public $receiver_company_name = "profiles.name as receiver_company_name";
    public $receiver_company_bangla_name = "customers.bangla_name as receiver_company_bangla_name";
    public $receiver_contact_person = "customers.contact_person as receiver_contact_person";
    public $receiver_mobile_number = "profiles.mobile as receiver_mobile_number";
    public $receiver_address = "customers.address as receiver_address";
    public $receiver_email = "customers.address as receiver_email";
    public $receiver_id = "profiles.member_id as receiver_id";
    public $receiver_address_in_english = "customers.address_in_english as receiver_address_in_english";

}

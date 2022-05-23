<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/14/2021
 * Time: 5:35 PM
 */

namespace App\Vendor\Model;

trait VendorTrait{
    public $id = "";
    public $user_id = "";
    public $bangla_name= "";
    public $address =  "";
    public $contact_person =  "";
    public $second_contact =  "";
    public $active =  "";
    public $vendor_type =  "";
    public $time =  "";
    public $balance =  "";
}
class Vendor{
    use VendorTrait;
}
class VendorSchema
{
    use VendorTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class VendorView extends Vendor {
    public $vendor_type_id = "vendors.vendor_type as vendor_type_id";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $email = "profiles.email";
    public $name = "profiles.name";
    public $image = "profiles.image";
    public $password = "profiles.password";

    public function __construct()
    {
        $this->user_id = "vendors.user_id";
        $this->bangla_name = "vendors.bangla_name";
        $this->address = "vendors.address";
        $this->contact_person = "vendors.contact_person";
        $this->second_contact = "vendors.second_contact";
        $this->active = "vendors.active";
        $this->balance = "balance_update.accural_balance as balance";
        $this->vendor_type = "vendor_type_tag.tag as vendor_type";


    }
}

class VendorListView extends Vendor {
    public $vendor_type_id = "vendors.vendor_type as vendor_type_id";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $name = "profiles.name";
    public $email = "profiles.email";

    public function __construct()
    {
        $this->user_id = "vendors.user_id";
        $this->contact_person = "vendors.contact_person";
        $this->active = "vendors.active";
        $this->vendor_type = "vendor_type_tag.tag as vendor_type";

    }
}
class VendorListDataTableView extends Vendor {
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $name = "profiles.name";

    public function __construct()
    {
        $this->user_id = "vendors.user_id";
        $this->contact_person = "vendors.contact_person";
        $this->active = "vendors.active";
        $this->time = "vendors.time";
        $this->vendor_type = "vendor_type_tag.tag as vendor_type";


    }
}

class VendorListSelectizeView extends Vendor {
    public $member_id = "profiles.member_id";
    public $name = "profiles.name";
    public $mobile = "profiles.mobile";
    public $user_type = "profiles.type as user_type";

    public function __construct()
    {
        $this->user_id = "vendors.user_id";
        $this->contact_person = "vendors.contact_person";
        $this->address = "vendors.address";

    }
}

class VendorDocumentView extends Vendor {

    public $sender_company_name = "profiles.name as sender_company_name";
    public $sender_company_bangla_name = "vendors.bangla_name as sender_company_bangla_name";
    public $sender_contact_person = "vendors.contact_person as sender_contact_person";
    public $sender_mobile_number = "profiles.mobile as sender_mobile_number";
    public $sender_address = "vendors.address as sender_address";

}

class VendorBalanceReportView extends Vendor {
    public $mobile = "profiles.mobile";
    public $name = "profiles.name";

    public function __construct()
    {

        $this->balance = "balance_update.accural_balance as balance";
        $this->contact_person = "vendors.contact_person";

    }
}

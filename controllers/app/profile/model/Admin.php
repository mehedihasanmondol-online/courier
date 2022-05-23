<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/9/2021
 * Time: 5:27 PM
 */

namespace App\Admin\Model;


trait AdminTrait{
    public $id = "";
    public $user_id = "";
    public $second_contact = "";
    public $joining_date = "";
    public $basic_salary = "";
    public $designation = "";
    public $blood_group = "";
    public $address = "";
    public $active = "";
    public $maximum_device_allow = "";
    public $nid = "";
    public $signature = "";
    public $login_schedule_switch = "";
    public $signature_switch = "";
    public $time = "";
    public $login_schedule = "";
}
class Admin{
    use AdminTrait;
}
class AdminSchema implements \ModelInterface
{

    use AdminTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}
class AdminView extends Admin {
    public $designation_id = "designation_tag.tag as designation";
    public $blood_group_id = "blood_group_tag.tag as blood_group";

    public $name = "profiles.name";
    public $image = "profiles.image";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $email = "profiles.email";
    public $type = "profiles.type";
    public $password = "profiles.password";

    public function __construct()
    {
        $this->user_id = "profiles.user_id";
        $this->second_contact = "admins.second_contact";
        $this->joining_date = "admins.joining_date";
        $this->basic_salary = "admins.basic_salary";
        $this->designation = "admins.designation as designation_id ";
        $this->blood_group = "admins.blood_group as blood_group_id";
        $this->address = "admins.address";
        $this->active = "admins.active";
        $this->maximum_device_allow = "admins.maximum_device_allow";
        $this->nid = "admins.nid";
        $this->signature = "admins.signature";
        $this->login_schedule_switch = "admins.login_schedule_switch";
        $this->signature_switch = "admins.signature_switch";
        $this->signature_switch = "admins.signature_switch";
        $this->time = "admins.time";
        $this->login_schedule = "admins.login_schedule";


    }
}

class AdminPropertyView extends AdminView {
    public $access_menus = true;
    public $access_branches = true;
    public $access_page_components = true;
    public $tag_names = true;
    public $tag_ids = true;
}


class AdminListView extends Admin {
    public $name = "profiles.name";
    public $image = "profiles.image";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $email = "profiles.email";
    public function __construct()
    {
        $this->user_id = "profiles.user_id";
    }
}
class AdminSelectView extends Admin {

    public $name = "profiles.name";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";

    public function __construct()
    {
        $this->user_id = "profiles.user_id";

    }
}

class AdminDocumentCheckView {
    public $check_user_name = "profiles.name as check_user_name";
    public $check_user_signature = "admins.signature as check_user_signature";
    public $check_user_signature_switch = "admins.signature_switch as check_user_signature_switch";

}

class AdminDocumentCreatorView {
    public $creator_user_name = "profiles.name as creator_user_name";
    public $creator_user_mobile = "profiles.mobile as creator_user_mobile";
    public $creator_user_signature = "admins.signature as creator_user_signature";
    public $creator_user_signature_switch = "admins.signature_switch as creator_user_signature_switch";

}


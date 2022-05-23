<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/12/2021
 * Time: 11:49 AM
 */

namespace App\SystemDesigner\Model;

trait SystemDesignerTrait{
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
class SystemDesigner{
    use SystemDesignerTrait;
}
class SystemDesignerSchema implements \ModelInterface
{

    use SystemDesignerTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class SystemDesignerView extends SystemDesigner {
    public $designation_id = "designation_tag.tag as designation";
    public $blood_group_id = "blood_group_tag.tag as blood_group";

    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $email = "profiles.email";
    public $type = "profiles.type";
    public $name = "profiles.name";
    public $image = "profiles.image";
    public $password = "profiles.password";

    public function __construct()
    {
        $this->user_id = "profiles.user_id";
        $this->second_contact = "system_designers.second_contact";
        $this->joining_date = "system_designers.joining_date";
        $this->basic_salary = "system_designers.basic_salary";
        $this->designation = "system_designers.designation as designation_id ";
        $this->blood_group = "system_designers.blood_group as blood_group_id";
        $this->address = "system_designers.address";
        $this->active = "system_designers.active";
        $this->maximum_device_allow = "system_designers.maximum_device_allow";
        $this->nid = "system_designers.nid";
        $this->signature = "system_designers.signature";
        $this->login_schedule_switch = "system_designers.login_schedule_switch";
        $this->signature_switch = "system_designers.signature_switch";
        $this->signature_switch = "system_designers.signature_switch";
        $this->time = "system_designers.time";
        $this->login_schedule = "system_designers.login_schedule";

    }
}

class SystemDesignerListView extends SystemDesigner {
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";
    public $email = "profiles.email";
    public $name = "profiles.name";
    public $image = "profiles.image";

    public function __construct()
    {
        $this->user_id = "profiles.user_id";
    }
}


class SystemDesignerDocumentCheckView {
    public $check_user_name = "profiles.name as check_user_name";
    public $check_user_signature = "system_designers.signature as check_user_signature";
    public $check_user_signature_switch = "system_designers.signature_switch as check_user_signature_switch";

}

class SystemDesignerDocumentCreatorView {
    public $creator_user_name = "profiles.name as creator_user_name";
    public $creator_user_mobile = "profiles.mobile as creator_user_mobile";
    public $creator_user_signature = "system_designers.signature as creator_user_signature";
    public $creator_user_signature_switch = "system_designers.signature_switch as creator_user_signature_switch";

}

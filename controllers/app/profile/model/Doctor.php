<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/12/2021
 * Time: 11:49 AM
 */

namespace App\Doctor\Model;

trait DoctorTrait{
    public $id = "";
    public $user_id = "";
    public $second_contact = "";
    public $joining_date = "";
    public $basic_salary = "";
    public $designation = "";
    public $blood_group = "";
    public $address = "";
    public $active = "";
    public $nid = "";
    public $signature = "";
    public $login_schedule_switch = "";
    public $signature_switch = "";
    public $time = "";
    public $login_schedule = "";
}
class Doctor{
    use DoctorTrait;
}
class DoctorSchema implements \ModelInterface
{

    use DoctorTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DoctorView extends Doctor {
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
        $this->second_contact = "doctors.second_contact";
        $this->joining_date = "doctors.joining_date";
        $this->basic_salary = "doctors.basic_salary";
        $this->designation = "doctors.designation as designation_id ";
        $this->blood_group = "doctors.blood_group as blood_group_id";
        $this->address = "doctors.address";
        $this->active = "doctors.active";
        $this->nid = "doctors.nid";
        $this->signature = "doctors.signature";
        $this->login_schedule_switch = "doctors.login_schedule_switch";
        $this->signature_switch = "doctors.signature_switch";
        $this->signature_switch = "doctors.signature_switch";
        $this->time = "doctors.time";
        $this->login_schedule = "doctors.login_schedule";

    }
}

class DoctorListView extends Doctor {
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

class DoctorPropertyView extends DoctorView {
    public $institute_names = true;
    public $institute_ids = true;
}


class DoctorDocumentCheckView {
    public $check_user_name = "profiles.name as check_user_name";
    public $check_user_signature = "doctors.signature as check_user_signature";
    public $check_user_signature_switch = "doctors.signature_switch as check_user_signature_switch";

}

class DoctorDocumentCreatorView {
    public $creator_user_name = "profiles.name as creator_user_name";
    public $creator_user_mobile = "profiles.mobile as creator_user_mobile";
    public $creator_user_signature = "doctors.signature as creator_user_signature";
    public $creator_user_signature_switch = "doctors.signature_switch as creator_user_signature_switch";

}

class DoctorSelectView extends Doctor {

    public $name = "profiles.name";
    public $member_id = "profiles.member_id";
    public $mobile = "profiles.mobile";

    public function __construct()
    {
        $this->user_id = "profiles.user_id";

    }
}
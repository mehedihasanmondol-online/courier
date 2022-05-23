<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/13/2021
 * Time: 11:00 AM
 */

namespace App\Branch\Model;

trait BranchTrait{
    public $id = "";
    public $branch_id = "";
    public $member_id = "";
    public $name = "";
    public $contact_number = "";
    public $country = "";
    public $post_code = "";
    public $email = "";
    public $web_address = "";
    public $address = "";
    public $since = "";
    public $number_of_employee = "";
    public $banner = "";
    public $logo = "";
    public $time = "";
    public $active = "";
    public $recurring_service_cron_date = "";
    public $service_notification_cron_date = "";
    public $due_notification_cron_date = "";
    public $incharge_person = "";
    public $type = "";
    public $banner_switch = "";
}

class Branch{
    use BranchTrait;
}
class BranchSchema implements \ModelInterface
{
    use BranchTrait;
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

class BranchView extends Branch {
    public $incharge_person_id = "branches.incharge_person as incharge_person_id";
    public function __construct()
    {
       $this->branch_id = "branches.branch_id";
       $this->member_id = "branches.member_id";
       $this->name = "branches.name";
       $this->address = "branches.address";
       $this->contact_number = "branches.contact_number";
       $this->banner = "branches.banner";
       $this->logo = "branches.logo";
       $this->active = "branches.active";
       $this->banner_switch = "branches.banner_switch";
       $this->type = "branches.type";

    }
}

class BranchListView extends Branch {
    public $incharge_person_id = "branches.incharge_person as incharge_person_id";
    public function __construct()
    {
       $this->branch_id = "branches.branch_id";
       $this->member_id = "branches.member_id";
       $this->name = "branches.name";
       $this->logo = "branches.logo";
       $this->active = "branches.active";
       $this->address = "branches.address";

    }
}

class BranchDocumentView extends Branch {
    public $banner_image = "branches.banner as banner_image";
    public function __construct()
    {
       $this->name = "branches.name as branch_name";
       $this->banner_switch = "branches.banner_switch as branch_banner_switch";

    }
}


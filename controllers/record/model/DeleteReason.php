<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/21/2021
 * Time: 12:24 PM
 */

namespace Record\DeleteReason\Model;

trait DeleteReasonTrait{
    public $id = "";
    public $user_id = "";
    public $affected_id = "";
    public $table_name = "";
    public $reason = "";
    public $time = "";
    public $active = "";
    public $delete_type = "";
    public $description = "";

}

class DeleteReason
{
    use DeleteReasonTrait;
}

class DeleteReasonSchema
{
    use DeleteReasonTrait;


    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DeleteReasonView extends DeleteReason {
    public $user_name = "profiles.name as user_name";
    public $user_image = "profiles.image as user_image";
    public function __construct()
    {
        $this->time = "delete_reasons.time";
        $this->reason = "delete_reasons.reason";
        $this->table_name = "delete_reasons.table_name";
        $this->delete_type = "delete_reasons.delete_type";
        $this->description = "delete_reasons.description";

    }
}

class DeleteReasonReportView extends DeleteReason {
    public $user_name = "profiles.name as user_name";
    public $designation = "designation_tag.tag as designation";
    public function __construct()
    {
        $this->time = "delete_reasons.time";
        $this->reason = "delete_reasons.reason";
        $this->table_name = "delete_reasons.table_name";
        $this->delete_type = "delete_reasons.delete_type";
        $this->description = "delete_reasons.description";

    }
}


<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/21/2021
 * Time: 12:24 PM
 */

namespace Record\Activity\Model;

trait ActivityTrait{
    public $id = "";
    public $user_id = "";
    public $affected_id = "";
    public $table_name = "";
    public $device = "";
    public $time = "";
    public $description = "";
    public $link = "";
    public $action = "";

}

class Activity
{
    use ActivityTrait;
}

class ActivitySchema
{
    use ActivityTrait;


    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class ActivityView extends Activity {
    public $user_name = "profiles.name as user_name";
    public $user_image = "profiles.image as user_image";
    public function __construct()
    {
        $this->link = "activities.link";
        $this->affected_id = "activities.affected_id";
        $this->time = "activities.time";
        $this->description = "activities.description";
        $this->action = "activities.action";

    }
}

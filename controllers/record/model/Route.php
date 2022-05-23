<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 11/2/2021
 * Time: 9:54 AM
 */

namespace Record\Route\Model;


trait RouteTrait{
    public $id = "";
    public $page = "";
    public $user_id = "";
    public $time = "";
    public $active = "";


}
class Route{
    use RouteTrait;
}
class RouteSchema
{
    use RouteTrait;


    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class RouteView extends Route {
    public function __construct()
    {
        $this->page = "routed_history.page";
        $this->time = "routed_history.time";

    }
}

class RouteReportView extends Route {
    public $user_name = "profiles.name as user_name";
    public $designation = "designation_tag.tag as designation";
    public function __construct()
    {
        $this->page = "routed_history.page";
        $this->time = "routed_history.time";

    }
}

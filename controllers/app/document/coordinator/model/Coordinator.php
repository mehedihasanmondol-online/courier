<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/2/2021
 * Time: 10:00 AM
 */

namespace App\Coordinator\Model;

trait CoordinatorTrait{
    public $id = "";
    public $document_id = "";
    public $coordinator = "";
}

class Coordinator
{
    use CoordinatorTrait;
}

class CoordinatorSchema implements \ModelInterface {
    use CoordinatorTrait;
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

class CoordinatorView extends Coordinator {
    public $name = "coordinator_profile.name as coordinator_name";
    public function __construct()
    {
        $this->coordinator = "document_coordinators.coordinator";
    }
}

<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/9/2021
 * Time: 5:11 PM
 */

namespace App\DoctorInstitute\Model;

trait DoctorInstituteTrait{
    public $id = "";
    public $user_id = "";
    public $tag_id = "";
}

class DoctorInstitute{
    use DoctorInstituteTrait;
}
class DoctorInstituteSchema implements \ModelInterface
{
    use DoctorInstituteTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DoctorInstituteView {
    use DoctorInstituteTrait;

    public $tag_name = "tags.tag as tag_name";
    public function __construct()
    {
        $this->tag_id = "doctor_institutes.tag_id";

    }
}

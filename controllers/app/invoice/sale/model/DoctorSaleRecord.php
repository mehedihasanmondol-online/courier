<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/5/2021
 * Time: 2:32 PM
 */

namespace App\DoctorSaleRecord\Model;

trait DoctorSaleRecordTrait{
    public $id = "";
    public $document_id = "";
    public $user_id = "";
    public $institute_id = "";
}
class DoctorSaleRecord
{
    use DoctorSaleRecordTrait;
}

class DoctorSaleRecordSchema implements \ModelInterface {
    use DoctorSaleRecordTrait;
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

class DoctorSaleRecordView extends DoctorSaleRecord {
    public $doctor_name = "doctor_profile.name as doctor_name";
    public $doctor_institute_name = "institute_tag.tag as doctor_institute_name";
    public $doctor_id = "doctor_sale_records.user_id as doctor_id";
}

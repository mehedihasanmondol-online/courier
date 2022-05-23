<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/5/2021
 * Time: 2:32 PM
 */

namespace App\SaleRecord\Model;

trait SaleRecordTrait{
    public $id = "";
    public $document_id = "";
    public $user_id = "";
}
class SaleRecord
{
    use SaleRecordTrait;
}

class SaleRecordSchema implements \ModelInterface {
    use SaleRecordTrait;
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

class SaleRecordView extends SaleRecord {
    public $name = "sale_person_profile.name as sale_person_name";
    public function __construct()
    {
        $this->user_id = "user_sales_records.user_id";
    }
}

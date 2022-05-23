<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/14/2021
 * Time: 12:32 PM
 */

namespace App\FileExecutionStatus\Model;

trait FileExecutionStatusTrait{
    public $id = "";
    public $time = "";
    public $type = "";
    public $response = "";

}

class FileExecutionStatus
{
    use FileExecutionStatusTrait;
}

class FileExecutionStatusSchema implements \ModelInterface {
    use FileExecutionStatusTrait;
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

class FileExecutionStatusView extends FileExecutionStatus {
    public function __construct()
    {
        $this->id = "file_execution_status.id";
        $this->time = "file_execution_status.time";
        $this->type = "file_execution_status.type";
        $this->response = "file_execution_status.response";
    }
}

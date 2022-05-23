<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 8/2/2021
 * Time: 10:17 AM
 */

namespace Record\SupportImage\Model;

trait SupportImageTrait{
    public $id = "";
    public $support_id = "";
    public $image = "";
    public $time = "";
    public $active = "";
}

class SupportImage
{
    use SupportImageTrait;
}
class SupportImageSchema implements \ModelInterface {
    use SupportImageTrait;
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

class SupportImageView extends SupportImage {
    public function __construct()
    {
        $this->image = "support_images.image";
        $this->id = "support_images.id";
    }
}

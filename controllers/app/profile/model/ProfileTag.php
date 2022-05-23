<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/9/2021
 * Time: 5:11 PM
 */

namespace App\ProfileTag\Model;

trait ProfileTagTrait{
    public $id = "";
    public $user_id = "";
    public $tag_id = "";
}

class ProfileTag{
    use ProfileTagTrait;
}
class ProfileTagSchema implements \ModelInterface
{
    use ProfileTagTrait;
    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class ProfileTagView {
    use ProfileTagTrait;

    public $tag_name = "tags.tag as tag_name";
    public function __construct()
    {
        $this->tag_id = "profile_tags.tag_id";
        $this->user_id = "profile_tags.user_id";

    }
}

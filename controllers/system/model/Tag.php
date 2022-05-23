<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 5:18 PM
 */

namespace System\Tag\Model;

trait TagTrait{
    public $id = "";
    public $tag = "";
    public $type = "";
    public $time = "";
    public $active = 0;
}

class Tag{
    use TagTrait;
}

class TagSchema implements \ModelInterface
{
    use TagTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}
class TagView extends Tag {
    public function __construct()
    {
        $this->id = "tags.id";
        $this->type = "tags.type";
        $this->tag = "tags.tag";
        $this->active = "tags.active";
    }
}
class TagListView extends Tag {
    public function __construct()
    {
        $this->tag = "tags.tag";
        $this->type = "tags.type";
        $this->id = "tags.id";
    }
}

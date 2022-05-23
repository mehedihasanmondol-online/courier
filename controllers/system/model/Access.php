<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/11/2021
 * Time: 1:30 PM
 */

namespace System\Access\Model;

trait AccessTrait{
    public $id = "";
    public $type = "";
    public $type_option = "";
    public $value = 0;
    public $user_id = "";
    public $time = "";
    public $active = 0;
}
class Access{
    use AccessTrait;
}
class AccessSchema implements \ModelInterface
{
    use AccessTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}
class AccessView extends Access {
    public function __construct()
    {
        $this->type = "accesses.type";
        $this->type_option = "accesses.type_option";
        $this->value = "accesses.value";
        $this->user_id = "accesses.user_id";
        $this->active = "accesses.active";
    }
}
class AccessListView extends Access {
    public function __construct()
    {
        $this->value = "accesses.value";
        $this->user_id = "accesses.user_id";
    }
}

class AccessStatusView extends Access {
    public function __construct()
    {
        $this->value = "accesses.value";
        $this->active = "accesses.active";
    }
}

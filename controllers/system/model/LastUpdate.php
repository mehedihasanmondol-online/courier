<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/10/2021
 * Time: 10:35 AM
 */

namespace System\LastUpdate\Model;

trait LastUpdateTrait{
    public $id = "";
    public $type = "";
    public $type_option = "";
    public $value = "";
    public $user_id = "";
    public $device = "";
    public $time = "";
}
class LastUpdate{
    use LastUpdateTrait;
}
class LastUpdateSchema implements \ModelInterface
{
    use LastUpdateTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class LastUpdateView extends LastUpdate{
    public function __construct()
    {
        $this->value = "last_updates.value";
        $this->type = "last_updates.type";
        $this->type_option = "last_updates.type_option";
        $this->user_id = "last_updates.user_id";
        $this->device = "last_updates.device";

    }
}
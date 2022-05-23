<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/12/2021
 * Time: 1:44 PM
 */

namespace Record\Device\Model;

trait DeviceTrait{
    public $id = "";
    public $user_id = "";
    public $ip = "";
    public $device_info = "";
    public $time = "";
    public $active = "";
    public $name = "";
    public $brand_name = "";
    public $model_number = "";
    public $type = "";
    public $version = "";
    public $platform = "";
    public $client_type = "";
    public $client_name = "";
}
class Device{
    use DeviceTrait;
}
class DeviceSchema
{
    use DeviceTrait;


    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class DeviceView extends Device {
    public function __construct()
    {
        $this->id = "devices.id";
        $this->ip = "devices.ip";

    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 6:41 PM
 */

use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Device\DeviceParserAbstract;
class Device
{
    public $model;
    public $assistant;

    use \Record\Device\Model\DeviceTrait;

    public $assigned = 0;

    public function __construct($connection = null)
    {

        $this->model = new Record\Device\Model\Device();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($user_id){
        $client_instance = new Client();
        $ip = $client_instance->getRealIpAddr();
        DeviceParserAbstract::setVersionTruncation(DeviceParserAbstract::VERSION_TRUNCATION_NONE);

        $userAgent = $_SERVER['HTTP_USER_AGENT']; // change this to the useragent you want to parse

        $dd = new DeviceDetector($userAgent);

        $dd->parse();
        $this->user_id = $user_id;
        if (!$dd->isBot()) {
            $clientInfo = $dd->getClient();
            $osInfo = $dd->getOs();

            $this->type = $dd->getDeviceName();
            $this->name = $osInfo['name'];
            $this->version = $osInfo['version'];
            $this->platform = $osInfo['platform'];
            $this->brand_name = $dd->getBrandName();
            $this->model_number = $dd->getModel();
            $this->client_type = $clientInfo['type'];
            $this->client_name = $clientInfo['name'];
            $this->ip = $ip;

        }
        $this->time = $this->assistant->time->current_time_stamp();

        $columns = $this->assistant->crud->columns_by_model(new Record\Device\Model\DeviceView());
        $sql = "where user_id=:user_id and ip=:ip and name = :name and brand_name = :brand_name and model_number = :model_number and 
                        type = :type and version = :version and platform = :platform and client_type = :client_type and client_name = :client_name and 
                        active != :delete";
        $data = array(
            ":user_id" => $this->user_id,
            ":ip" => $this->ip,
            ":name" => $this->name,
            ":brand_name" => $this->brand_name,
            ":model_number" => $this->model_number,
            ":type" => $this->type,
            ":version" => $this->version,
            ":platform" => $this->platform,
            ":client_type" => $this->client_type,
            ":client_name" => $this->client_name,
            ":delete" => 2,
        );

        $result = $this->assistant->crud->retriever("devices",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        if ($result){
            $this->assigned = 1;
        }

        else{
            $this->active = 1;
            $this->assigned = 0;
        }

        return true;

    }

    public function get_device(){
        return $this->assistant->crud->object_vars_by_model(new Record\Device\Model\DeviceView(),$this);
    }
    public function get_devices($user_id){
        $columns = $this->assistant->crud->columns_by_model(new Record\Device\Model\DeviceView());
        $sql = "where user_id=:user_id and active != :delete";
        $data = array(
            ":user_id" => $user_id,
            ":delete" => 2,
        );

        return $this->assistant->crud->retriever("devices",$columns,$sql,$data,true);
    }

    public function add(){
        return $this->assistant->crud->creator("devices",$this->assistant->crud->prepare_insert_data($this->model,$this));

    }
    public function reset_devices($user_id){
        $sql = " where user_id = :user_id and active != :delete";
        return $this->assistant->crud->modifier("devices",$sql,array(
            "updates" => array(
                "active" => 2,
            ),
            "condition_data" => array(
                ":user_id" => $user_id,
                ":delete" => 2
            )
        ));

    }

    public function assign(){
        $result = false;
        if (!$this->assigned){
            $result = $this->add();
        }
        return $result;
    }

}
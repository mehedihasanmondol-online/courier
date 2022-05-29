<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 5/29/2022
 * Time: 10:15 AM
 */

class SMS
{
    public $model;
    public $assistant;

    use \System\SMS\Model\SMSTrait;

    public $cron_types = array(

    );

    public function __construct($connection = null)
    {

        $this->model = new System\SMS\Model\SMS();
        $this->assistant = new CommonAssistant($connection);
    }

    public function create(){
        $result = $this->assistant->crud->creator("sms",$this->assistant->crud->prepare_insert_data($this->model,$this));
        $this->id = $this->assistant->crud->last_insert_id();
        return $result;
    }

    public function send($mobile,$template,$template_params){
        $template_maker = new Mustache_Engine(array(
            'escape' => function($value) {
                return $value;
            }
        ));

        $this->message = $template_maker->render($template,$template_params);
        $this->time = $this->assistant->time->current_time_stamp();
        $this->mobile = $mobile;
        return $this->create();
    }


}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 11/16/2021
 * Time: 7:59 AM
 */

class AppActivation
{
    public $to = 'http://accounting-inventory-website.com';
    public function __construct()
    {
        if ((new Server())->is_online_host()){
            $this->to = "https://digit.care";
        }
    }



    public function send_activation_request(){
        $debugger = new Debugger();
        try{

            $post_fields = http_build_query(array(
                "domain" => (new Client())->main_domain(),
            ));

            $ch = curl_init();
            curl_setopt($ch,CURLOPT_URL,"$this->to./api/system/appRegister.php");
            curl_setopt($ch,CURLOPT_POST,true);
            curl_setopt($ch,CURLOPT_POSTFIELDS,$post_fields);
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
            $raw_result = curl_exec($ch);
            $result = json_decode($raw_result,true);
            curl_close($ch);
            if ($result['status']){
                $debugger->add_message('Activation request send');
                $debugger->status = 1;
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }
    public function confirm_activation_key(){
        $debugger = new Debugger();
        try{

            $post_fields = http_build_query(array(
                "domain" => (new Client())->main_domain(),
                "activation_key" => $_REQUEST['activation_key'] ?? '',
            ));

            $ch = curl_init();
            curl_setopt($ch,CURLOPT_URL,"$this->to./api/system/appKeyConfirm.php");
            curl_setopt($ch,CURLOPT_POST,true);
            curl_setopt($ch,CURLOPT_POSTFIELDS,$post_fields);
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
            $raw_result = curl_exec($ch);
            $result = json_decode($raw_result,true);
            curl_close($ch);
            if ($result['status']){
                $debugger->add_message('Activation confirm');
                $debugger->status = 1;
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }
}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 9/1/2021
 * Time: 7:26 PM
 */

class CronManager
{
    function cron_list(){
        $list = array();
        // Get environment variables and protect resource for unauthorized use

        // Define schedule
        $username = 'admin';
        $vesta_info = (new ServerManagement())->vesta_info();
        //$output, $return_var);
        // Server credentials
        $vst_hostname = $vesta_info['domain'];
        $vst_username = $vesta_info['user'];
        $vst_password = $vesta_info['password'];
        $vst_returncode = 'no'; // THIS IS THE MOST IMPORTANT THING
        $vst_command = 'v-list-cron-jobs';

        // Prepare POST query
        $postvars = array(
            'user' => $vst_username,
            'password' => $vst_password,
            'returncode' => $vst_returncode,
            'cmd' => $vst_command,
            'arg1' => $username,
            'arg2' => 'json' // THIS LINE OPTIONAL
        );
        $postdata = http_build_query($postvars);
        //echo $postdata;
        // Send POST query via cURL
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
        curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
        $answer = curl_exec($curl);
        $result = json_decode($answer,true);
        // Check result
        if($answer == 0) {
            $list = $result;
        }
        return $list;
    }
    function cron_add($cron_file,$time=array()){
        $result = false;

        $array_instance = new ArrayAction();
        $vesta_info = (new ServerManagement())->vesta_info();
        // Define schedule
        $username = $vesta_info['user'];
        $default_time = array(
            "minute" => "*",
            "hour" => "*",
            "week" => "*",
            "month" => "*",
            "wday" => "*",
            "day" => "*",
        );

        $default_time = array_merge($default_time,$time);


        $cmd = $cron_file;

        $cron_list = $this->cron_list();

        $filter = $array_instance->query_in_array($cron_list,array(
            "CMD" => $cmd
        ),false);

        if ($filter){
            $result = true;
        }
        else{
            //$output, $return_var);
            // Server credentials
            $vst_hostname = $vesta_info['domain'];
            $vst_username = $vesta_info['user'];
            $vst_password = $vesta_info['password'];
            $vst_returncode = 'yes';
            $vst_command = 'v-add-cron-job';

            // Prepare POST query
            $postvars = array(
                'user' => $vst_username,
                'password' => $vst_password,
                'returncode' => $vst_returncode,
                'cmd' => $vst_command,
                'arg1' => $username,
                'arg2' => $default_time['minute'],
                'arg3' => $default_time['hour'],
                'arg4' => $default_time['day'],
                'arg5' => $default_time['month'],
                'arg6' => $default_time['wday'],
                'arg7' => $cmd
            );
            $postdata = http_build_query($postvars);

            // Send POST query via cURL
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
            curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
            $answer = curl_exec($curl);

            // Check result
            if($answer == 0) {
                $result = true;
            }
        }

        return $result;

    }
    function cron_delete($cron_file){
        $result = false;
        $array_instance = new ArrayAction();
        $cmd = $cron_file;

        $cron_list = $this->cron_list();

        $filter = $array_instance->query_in_array($cron_list,array(
            "CMD" => $cmd
        ),false);

        if (!$filter){
            $result = true;
        }
        else{
            $vesta_info = (new ServerManagement())->vesta_info();
            // Define schedule
            $username = $vesta_info['user'];

            //$output, $return_var);
            // Server credentials
            $vst_hostname = $vesta_info['domain'];
            $vst_username = $vesta_info['user'];
            $vst_password = $vesta_info['password'];
            $vst_returncode = 'yes';
            $vst_command = 'v-delete-cron-job';

            // Prepare POST query
            $postvars = array(
                'user' => $vst_username,
                'password' => $vst_password,
                'returncode' => $vst_returncode,
                'cmd' => $vst_command,
                'arg1' => $username,
                'arg2' => $filter['JOB']        // WHICH CRONJOB DO YOU WANT TO DELETE? CRONJOB ID COMES HERE.
            );
            $postdata = http_build_query($postvars);
            //echo $postdata;
            // Send POST query via cURL
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
            curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
            $answer = curl_exec($curl);
            // Check result
            if($answer == 0) {
                $result = true;
            }

        }

        return $result;

    }
}
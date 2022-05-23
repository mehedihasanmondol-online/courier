<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 2:21 PM
 */

class ServerManagement
{
    function vesta_info(){
        $domain = "psoft.win";
        $user_name = "admin";
        $password = "asha9130261";

        if (file_exists(PROJECT_ROOT.'.env')){
            $arr = M1\Env\Parser::parse(file_get_contents(PROJECT_ROOT.'.env'));
            if(isset($arr['VESTA_HOST_NAME'])){
                $domain = $arr['VESTA_HOST_NAME'] ?? '';
                $user_name = $arr['VESTA_USER_NAME'] ?? '';
                $password = $arr['VESTA_PASSWORD'] ?? '';

            }
        }

        return array(
            "domain" => $domain,
            "user" => $user_name,
            "password" => $password,
        );
    }

    function cpanel_info(){
        return array(
            "domain" => "salamnbrothers.com",
            "user" => "salam2brother",
            "password" => "J[m%zn?yyL!u",
        );
    }
}
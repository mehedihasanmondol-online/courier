<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 5:05 PM
 */

class Page
{
    public $public_pages = array(
        "add-controller/system_designer",
        "login",
        "categories",
        "logout",
        "landing-page",
        "profile",
        "registration",
        "doctor-registration",
        "customer-registration",
        "customer",
        "company",
        "store",
        "forgot-password",
        "switch-site",
        "products",
        "item",
        "home",
        "index",
        "",
        "item-details",
        "flash-sales",
        "service",
        "doctors",
        "doctor",
        "appointments",
    );

    function is_public_page($request_uri){
        $result = false;
        $request_page = $request_uri;
        $request_page = trim($request_page,"/");
        $explode_page = explode("/",$request_page);
        $root_page = $explode_page[0];
        $public_pages = $this->public_pages;
        $array_action = new ArrayAction();
        if (strlen($array_action->index_number_in_list($public_pages,$request_page)) or  strlen($array_action->index_number_in_list($public_pages,$root_page))){
            $result = true;
        }
        return $result;
    }
}
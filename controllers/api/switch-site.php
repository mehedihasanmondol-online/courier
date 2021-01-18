<?php
    header('Access-Control-Allow-Origin: *');
    require_once "../../define.php";
    require_once(project_root."controllers/packages/vendor/autoload.php");
    $return_object = array(
        "status" => 0,
        "errors" => array(),
        "messages" => array()
    );

//    if (isset($_REQUEST['user_id'])){
//        $user_id = $_REQUEST['user_id'];
//        $return_object['request_user_id'] = $user_id;
//        $common = new common();
//
//        $time = $common->custom_time();
//        /// destroy sub domain session if db session exist
//        $common->sub_domain_session_destroy();
//        $main_domain_common = new common();
//        $main_domain_retriever = new retrieve();
//        $sub_domain_info = $main_domain_retriever->sub_domain_info(sub_domain);
//        if ($sub_domain_info){
//            /// check this user id is valid into main domain db
//            $valid_sql = "where user_id = :user and active != :active";
//            $valid_sql_data = array(
//                ":user" => $user_id,
//                ":active" => 2,
//            );
//            $valid = $main_domain_common->retriever("controllers","*",$valid_sql,$valid_sql_data);
//            if ($valid){
//                if ($valid['active'] == 0){
//                    $return_object['messages'][] = "You are now inactive";
//                }
//                else{
//                    /// set sub domain db
//                    $common->sub_domain_session_add($sub_domain_info['sub_domain'],$sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password'],$sub_domain_info['referral_token'],$sub_domain_info['db_engine']);
//
//                    $sub_domain_common = new common();
//                    $sub_domain_retriever = new retrieve();
//                    $sub_domain_passed = new passed();
//                    // check this user is available before
//                    $mobile = $valid['mobile'];
//                    $min_mobile = substr($mobile,-10);
//                    $sql = " where mobile like :mobile and  active != :delete";
//                    $data = array(
//                        ":mobile" => "%".$min_mobile,
//                        ":delete" => 2,
//                    );
//                    $check_before = $sub_domain_common->retriever("controllers","user_id,id",$sql,$data);
//                    if ($check_before){
//                        $_SESSION['logged_user_id'] = $check_before['user_id'];
//                        $device_id = $sub_domain_common->assign_device();
//                        if ($device_id){
//                            $_SESSION['logged_user_row_id'] = $check_before['id'];
//                            $_SESSION['device'] = $device_id;
//                            $return_object['status'] = 1;
//                        }
//                        else{
//                            unset($_SESSION['logged_user_id']);
//                        }
//                        $return_object['user'] = $sub_domain_common->user_cookies_data();
//
//                    }
//                    else{
//                        $user_type = $common->id_type_name($user_id);
//                        $enrole_basic_info = $sub_domain_retriever->controller_enrol_basic_info($user_type);
//                        if (isset($enrole_basic_info['member_id'])){
//                            $member_id = $enrole_basic_info['member_id'];
//                            $_REQUEST['auto_sign_up'] = true;
//                            $_REQUEST['name'] = $valid['name'];
//                            $_REQUEST['member_id'] = $member_id;
//                            $_REQUEST['email'] = $valid['email'];
//                            $_REQUEST['mobile'] = $valid['mobile'];
//                            $_REQUEST['second_contact'] = "";
//                            $_REQUEST['password'] = $common->password_generator();
//                            $_REQUEST['designation'] = "";
//                            $_REQUEST['joining_date'] = "";
//                            $_REQUEST['blood_group'] = "";
//                            $_REQUEST['address'] = "";
//                            $_REQUEST['basic_salary'] = "0";
//                            $_REQUEST['login_schedule_switch'] = 0;
//                            $_REQUEST['login_schedule'] = "";
//                            $_REQUEST['active'] = 1;
//                            $_REQUEST['menu_ids'] = array("all");
//                            $_REQUEST['permission_parts'] = array("all");
//                            /// create admin
//                            $admin_create = $sub_domain_passed->add_controller($user_type);
//                            if (isset($admin_create['status'])){
//                                if (!$admin_create['status']){
//                                    $return_object['errors'] = $admin_create['errors'];
//                                    $return_object['messages'] = $admin_create['messages'];
//                                }
//                                else{
//                                    /// update password as root user
//                                    $sql = "password = :password where user_id = :user_id";
//                                    $sql_data = array(
//                                        ":password" => $valid['password'],
//                                        ":user_id" => $admin_create['user_id']
//                                    );
//                                    try{
//                                        $update = $sub_domain_common->modifier("controllers",$sql,$sql_data);
//                                        if (!$update){
//                                            $return_object['errors'][] = "Password modified failed";
//                                        }
//                                        else{
//                                            $sql = " where user_id = :user_id";
//                                            $data = array(
//                                                ":user_id" => $admin_create['user_id'],
//                                            );
//                                            $new_user_info = $sub_domain_common->retriever("controllers","user_id,id",$sql,$data);
//
//                                            /// logged by new user info
//                                            $_SESSION['logged_user_id'] = $admin_create['user_id'];
//                                            $device_id = $sub_domain_common->assign_device();
//
//                                            if ($device_id){
//                                                $_SESSION['logged_user_row_id'] = $new_user_info['id'];
//                                                $_SESSION['device'] = $device_id;
//                                                $return_object['status'] = 1;
//                                            }
//                                            else{
//                                                unset($_SESSION['logged_user_id']);
//                                            }
//                                        }
//                                    }catch (Exception $exception){
//                                        $return_object['errors'][] = $exception->getMessage();
//                                    }
//                                }
//
//                            }
//                            else{
//                                $return_object['errors'][] = "Automatically admin add failed";
//                            }
//
//                        }
//                        else{
//                            $return_object['errors'][] = "Admin member id not defined";
//                        }
//                    }
////                    $common->sub_domain_session_destroy();
//                }
//            }
//            else{
//                $return_object['messages'][] = "Invalid user";
//            }
//        }
//        else{
//            $return_object['errors'][] = "Sub domain info not found";
//        }
//
//
//    }

    echo json_encode($return_object);

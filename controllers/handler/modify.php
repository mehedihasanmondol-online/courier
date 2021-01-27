<?php
    require_once(project_root."controllers/packages/vendor/autoload.php");
    class modify{
        public $common;
        public $validator;
        public $retriever;
        public $other;
        function __construct($connection_object=null)
        {
            $db = new common($connection_object);
            $this->retriever = new retrieve($connection_object);
            $this->validator = new data_validator($connection_object);
            $this->common = $db;
            $this->other = new other();
        }
        function edit_profile_in_main_db($sub_domain){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;

            $original_user_id = $_REQUEST['user_id'];
            $original_user_info = $this->retriever->simple_controller_info($original_user_id);
            $original_connection = $common->connection;
            $common->connection = $common->main_domain_connection;
            $retriever = $this->retriever;
            $modifier = $this;
            $main_domain_user_info = $retriever->simple_controller_info_by_mobile($original_user_info['mobile']);
            if (!$main_domain_user_info){
                $return_object['errors'][] = "User info not found for main domain copy";
            }
            $_REQUEST['user_id'] = $main_domain_user_info['user_id'];
            $_REQUEST['member_id'] = $main_domain_user_info['member_id'];
            $_REQUEST['before_member_id'] = $main_domain_user_info['member_id'];
            if ($common->logged_user_id() == $original_user_id){
                $_SESSION['logged_user_id'] = $main_domain_user_info['user_id'];
            }
            $sub_domain_info = $retriever->sub_domain_info($sub_domain);
            if ($sub_domain_info){
                $return_object = $modifier->edit_profile($sub_domain);
            }
            else{
                $return_object['errors'][] = "Sub domain info not found";
            }
            if ($common->logged_user_id() == $main_domain_user_info['user_id']){
                $_SESSION['logged_user_id'] = $original_user_id;
            }
            $common->connection = $original_connection;
            return $return_object;
        }
        function edit_profile($sub_domain=null){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            require_once project_root."controllers/handler/security.php";
            $user_id = $_REQUEST['user_id'];

            $before_member_id = $_REQUEST['before_member_id'];
            $before_password = $_REQUEST['before_password'];
            $before_image = $_REQUEST['before_image'];
            $before_nid = $_REQUEST['before_nid'];
            $before_signature = $_REQUEST['before_signature'];
            $before_image_delete_path = "";
            $before_nid_delete_path = "";
            $before_signature_delete_path = "";

            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $controller_type = $common->id_type_name($user_id);
                /// define some variable
            $id_maker = $member_id_maker = $generate_password = "";
            $update_amount = 0;

            $validation = $this->validator->controller_info_validator($controller_type);
            /// if sub domain active. then check from main domain user validation
            $original_connection = $common->connection;
            $original_user_id = $user_id;
            $original_user_info = $this->retriever->simple_controller_info($original_user_id);
            if ($common->sub_domain() and !$sub_domain){
                $original_member_id = $_REQUEST['member_id'];
                $common->connection = $common->main_domain_connection;
                $main_domain_retriever = $this->retriever;
                $new_validator = $this->validator;
                $main_domain_user_info = $main_domain_retriever->simple_controller_info_by_mobile($original_user_info['mobile']);
                if (!$main_domain_user_info){
                    $return_object['errors'][] = "User info not found of Main domain copy ";
                }
                $_REQUEST['user_id'] = $main_domain_user_info['user_id'];
                $_REQUEST['member_id'] = $main_domain_user_info['member_id'];
                if ($common->logged_user_id() == $original_user_id){
                    $_SESSION['logged_user_id'] = $main_domain_user_info['user_id'];
                }
                $sub_domain_info = $main_domain_retriever->sub_domain_info($sub_domain);
                $step_2_validation = $new_validator->controller_info_validator($controller_type);
                if (!$step_2_validation['status']){
                    $validation = $step_2_validation;
                }

                $common->connection = $original_connection;
                if ($common->logged_user_id() == $main_domain_user_info['user_id']){
                    $_SESSION['logged_user_id'] = $original_user_id;
                }
                $_REQUEST['user_id'] = $original_user_id;
                $_REQUEST['member_id'] = $original_member_id;
            }

            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                $member_id = $data[':member_id'];

                if (!$data){
                    $return_object['errors'][] = "Controller data not set";
                }

                //if member id changed
                if ($member_id !=$before_member_id){
                    // check the member id is duplicate? and update the last value
                    try{
                        $member_id_maker = new member_id_maker($controller_type,$logged_user_row_id,$device,"",$common->connection);
                        $sql = " where member_id = :member_id ";
                        $sql_data = array(
                            ":member_id" => $member_id
                        );
                        try{
                            $checker = $common->retriever("controllers","user_id",$sql,$sql_data);
                            if ($checker){
                                $return_object['errors'][] = "Member id already exist";
                            }
                            else{
                                //update the member id
                                $input_last_amount = $common->get_int_without_row_id($member_id);
                                $last_amount = $member_id_maker->last_amount;
                                if ($input_last_amount>$last_amount){
                                    $update_amount = $input_last_amount;
                                }
                                else{
                                    $update_amount = $last_amount;
                                }
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Member id check error for ".$exception->getMessage();
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = 'member id error for '.$exception->getMessage();
                    }
                }

                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload nid image
                    $nid_file_name = "";
                    if(isset($_FILES['nid']['name']) and  !empty($_FILES['nid']['name'])){
                        $upload_nid = $common->image_uploader("nid",$controller_type."nid");
                        if ($upload_nid['status']){
                            $upload_data = $upload_nid['upload_data'];
                            $nid_file_name = $upload_data['file_path'];
                            $before_nid_delete_path = project_root.$before_nid;
                        }
                    }else{
                        $nid_file_name = $before_nid;
                    }

                    //upload profile image
                    $profile_file_name = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_profile_image = $common->image_uploader("image",$controller_type."profile",'profile');
                        if ($upload_profile_image['status']){
                            $upload_data = $upload_profile_image['upload_data'];
                            $profile_file_name = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $profile_file_name = $before_image;
                    }
                    
                    //upload signature image
                    $signature_file_name = "";
                    if (isset($_FILES['signature']['name']) and !empty($_FILES['signature']['name'])){
                        $upload_signature_image = $common->image_uploader("signature",$controller_type."signature",'no_image');
                        if ($upload_signature_image['status']){
                            $upload_data = $upload_signature_image['upload_data'];
                            $signature_file_name = $upload_data['file_path'];
                            $before_signature_delete_path = project_root.$before_signature;
                        }
                    }
                    else{
                        $signature_file_name = $before_signature;
                    }

                    //first assign last update for member id maker
                    //member id maker
                    if ($member_id_maker){
                        try{
                            $status = $member_id_maker->update($update_amount);
                            if (!$status->status){
                                $return_object['errors'][] = "Member id maker not update";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                        }
                    }



                    // send the user data
                    $more_sql = ",password=:password";
                    if (!$_REQUEST['password']){
                        $more_sql = "";
                        unset($data[":password"]);
                    }
                    $maximum_device_allow = 0;
                    if (isset($_REQUEST['maximum_device_allow'])){
                        $maximum_device_allow = $_REQUEST['maximum_device_allow'];
                        $more_sql .= ",maximum_device_allow=:maximum_device_allow";
                        $data[':maximum_device_allow'] = $maximum_device_allow;
                    }

                    $sql = "member_id=:member_id,name=:name,mobile=:mobile,email=:email$more_sql,
                    active=:active,joining_date=:joining_date,nid=:nid,basic_salary=:basic_salary,designation=:designation,
                    second_contact=:second_contact,blood_group=:blood_group,time=:time,image=:image,department=:department,address=:address,
                    login_schedule_switch=:login_schedule_switch,login_schedule=:login_schedule,signature=:signature,commission=:commission,
                    signature_switch=:signature_switch,expert=:expert,biography=:biography,time_per_patient=:time_per_patient 
                    where user_id=:user_id";
                    $data[':nid'] = $nid_file_name;
                    $data[':image'] = $profile_file_name;
                    $data[':signature'] = $signature_file_name;
                    $data[":user_id"] = $user_id;
                    // set before active for edit same admin
                    if ($_REQUEST['user_id'] == $_SESSION['logged_user_id']){
                        if (isset($_REQUEST['before_active'])){
                            $data[":active"] = $_REQUEST['before_active'];
                        }
                    }
                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("controllers",$sql,$data);
                                if ($send){
                                    // delete before files
                                    if ($before_image_delete_path){
                                        $delete = $common->file_deleter($before_image_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }
                                    if ($before_nid_delete_path){
                                        $delete = $common->file_deleter($before_nid_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before nid not deleted";
                                        }
                                    }

                                    if ($before_signature_delete_path){
                                        $delete = $common->file_deleter($before_signature_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before signature not deleted";
                                        }
                                    }

                                    /// if logged user id and editable user id is be same
                                    $logged_user_id = $_SESSION['logged_user_id'];
                                    if ($logged_user_id == $user_id){
                                        $this_profile_info = $this->retriever->controller_info($user_id);
                                        if ($this_profile_info){
                                            $return_object['profile_info'] = $this_profile_info;
                                        }
                                        else{
                                            $return_object['messages'][] = "Profile information failed";
                                        }

                                    }
                                    /// if profile type is mpo then worker territory entry enabled
                                    if (isset($_REQUEST['territory'])){
                                        $territories = $_REQUEST['territory'];
                                        try{
                                            $add_territories = $common->add_worker_territories($user_id,$territories);
                                            if (!$add_territories){
                                                $return_object['errors'][] = "Territory add failed";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }
                                    $return_object['member_id'] = $member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;
                                    /// record for activities this task
                                    $activity_type = "edit_".$controller_type;

                                    try{
                                        $activity_description = "";
                                        if ($original_user_info){
                                            $activity_description = $common->before_current_template_generator(array(
                                                "name" => array($original_user_info['name'],$data[':name']),
                                                "mobile" => array($original_user_info['mobile'],$data[':mobile']),
                                                "permission device number" => array($original_user_info['maximum_device_allow'],isset($data[':maximum_device_allow']) ? $data[':maximum_device_allow'] : "nothing"),
                                            ));
                                        }
                                        $record = $common->add_activities($activity_type,$user_id,$activity_description);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                    //speciality update
                                    if ($controller_type == "seller"){
                                        if (isset($_REQUEST['speciality'])){
                                            // set the user id in permission parts
                                            $i = 0;
                                            $specialities = $_REQUEST['speciality'];

                                            /// check all menu id exist/assigned in permission parts
                                            /// send new data for not existence accesses
                                            $join = $common->sql_in_maker($specialities);
                                            $check_sql = "where user_id=:user_id and speciality in($join)";
                                            $check_sql_data = array(
                                                ":user_id" => $user_id,
                                            );
                                            $check_finder = $this->common->retriever("specialities","speciality",$check_sql,$check_sql_data,true);
                                            $new_entries = array();
                                            $update_entries = array();
                                            foreach ($specialities as $id){
                                                $filter_keys = array(
                                                    "speciality" => $id
                                                );
                                                $check_in_finder = $common->filter_in_array($check_finder,$filter_keys,false);
                                                if (!$check_in_finder){
                                                    $new_object = array(
                                                        ":user_id" => $user_id,
                                                        ":speciality" => $id,
                                                        ":active" => 1,
                                                        ":time" => $common->custom_time()
                                                    );
                                                    $new_entries[] = $new_object;
                                                }
                                                else{
                                                    $update_entries[] =array(
                                                        ":user_id" => $user_id,
                                                        ":speciality" => $id,
                                                        ":active" => 1,
                                                    );
                                                }
                                            }
                                            $deactivate_before = $common->modifier("specialities","active = :delete where user_id = :user_id",array(
                                                ":user_id" => $user_id,
                                                ":delete" => 2
                                            ));

                                            if ($new_entries){
                                                $columns = "user_id,speciality,time,active";
                                                $values = ":user_id,:speciality,:time,:active";
                                                try{
                                                    $send = $common->creator("specialities",$columns,$values,$new_entries,true);
                                                    if (!$send){
                                                        $return_object['errors'][] = "New entry failed for specialities";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "speciality new entry failed for ".$exception->getMessage();
                                                }

                                            }
                                            if ($update_entries){
                                                $sql = "active = :active where user_id=:user_id and speciality=:speciality";
                                                try{
                                                    $send = $common->modifier("specialities",$sql,$update_entries,true);
                                                    if (!$send){
                                                        $return_object['errors'][] = "Update entry failed for specialities";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "speciality update entry failed for ".$exception->getMessage();
                                                }

                                            }


                                        }
                                    }
                                    /// access menu and permission part access data entry
                                    if ($_REQUEST['user_id'] !=$_SESSION['logged_user_id']){
                                        if ($controller_type == "admin" or $controller_type == "worker" or $controller_type == "seller"){
//                                        print_r($validation);
                                            //access menus
                                            if ($controller_type == "admin"){
                                                if (isset($validation['estimate_access_menus'])){
                                                    $menus_data = $validation['estimate_access_menus'];
                                                    // set the user id in estimate access menus
                                                    $i = 0;
                                                    $selected_ids = array();
                                                    foreach ($menus_data as $item){
                                                        $selected_ids[] = "'".$item[':value']."'";
                                                        $menus_data[$i][":user_id"] = $user_id;
                                                        $i++;
                                                    }
                                                    /// check all menu id exist/assigned in accesses
                                                    /// send new data for not existence accesses
                                                    $join = join(",",$selected_ids);
                                                    $check_sql = "where user_id=:user_id and type=:type and type_option=:type_option and value in ($join)";
                                                    $check_sql_data = array(
                                                        ":user_id" => $user_id,
                                                        ":type" => "access_menu",
                                                        ":type_option" => "admin"
                                                    );
                                                    $check_finder = $this->common->retriever("accesses","value",$check_sql,$check_sql_data,true);
                                                    $new_entries = array();
                                                    foreach ($menus_data as $menu_info){
                                                        $menu_id = $menu_info[":value"];
                                                        $filter_keys = array(
                                                            "value" => $menu_id
                                                        );
                                                        $check_in_finder = $common->filter_in_array($check_finder,$filter_keys,false);
                                                        if (!$check_in_finder){
                                                            $new_object = array(
                                                                ":user_id" => $user_id,
                                                                ":type" => "access_menu",
                                                                ":type_option" => "admin",
                                                                ":value" => $menu_id,
                                                                ":active" => 0,
                                                                ":time" => $common->custom_time()
                                                            );
                                                            $new_entries[] = $new_object;
                                                        }
                                                    }

                                                    if ($new_entries){
                                                        $columns = "user_id,type,type_option,value,time,active";
                                                        $values = ":user_id,:type,:type_option,:value,:time,:active";
                                                        try{
                                                            $send = $common->creator("accesses",$columns,$values,$new_entries,true);
                                                            if (!$send){
                                                                $return_object['errors'][] = "New entry failed for access menus";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = "Access menus new entry failed for ".$exception->getMessage();
                                                        }

                                                    }
//                                                  $return_object['menus'] = $menus_data;
                                                    $sql = "active=:active,time=:time where user_id=:user_id and type=:type and 
                                                    type_option=:type_option and value=:value";
                                                    try{
                                                        $send = $common->modifier("accesses",$sql,$menus_data,true);
                                                        if (!$send){
                                                            $return_object['errors'][] = "Access menus data update fail!";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Access menus error for ".$exception->getMessage();
                                                    }
                                                }
                                                else{
                                                    $return_object['errors'][] = "Access menus not set";
                                                }

                                                /// permission parts
                                                if (isset($validation['permission_parts'])){
                                                    $menus_data = $validation['permission_parts'];
                                                    // set the user id in permission parts
                                                    $i = 0;
                                                    $selected_ids = array();
                                                    foreach ($menus_data as $item){
                                                        $selected_ids[] = "'".$item[':value']."'";
                                                        $menus_data[$i][":user_id"] = $user_id;
                                                        $i++;
                                                    }
                                                    /// check all menu id exist/assigned in accesses
                                                    /// send new data for not existence accesses
                                                    $join = join(",",$selected_ids);
                                                    $check_sql = "where user_id=:user_id and type=:type and type_option=:type_option and value in ($join)";
                                                    $check_sql_data = array(
                                                        ":user_id" => $user_id,
                                                        ":type" => "permission_part",
                                                        ":type_option" => "admin"
                                                    );
                                                    $check_finder = $this->common->retriever("accesses","value",$check_sql,$check_sql_data,true);
                                                    $new_entries = array();
                                                    foreach ($menus_data as $menu_info){
                                                        $menu_id = $menu_info[":value"];
                                                        $filter_keys = array(
                                                            "value" => $menu_id
                                                        );
                                                        $check_in_finder = $common->filter_in_array($check_finder,$filter_keys,false);
                                                        if (!$check_in_finder){
                                                            $new_object = array(
                                                                ":user_id" => $user_id,
                                                                ":type" => "permission_part",
                                                                ":type_option" => "admin",
                                                                ":value" => $menu_id,
                                                                ":active" => 0,
                                                                ":time" => $common->custom_time()
                                                            );
                                                            $new_entries[] = $new_object;
                                                        }
                                                    }

                                                    if ($new_entries){
                                                        $columns = "user_id,type,type_option,value,time,active";
                                                        $values = ":user_id,:type,:type_option,:value,:time,:active";
                                                        try{
                                                            $send = $common->creator("accesses",$columns,$values,$new_entries,true);
                                                            if (!$send){
                                                                $return_object['errors'][] = "New entry failed for access menus";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = "Permission part new entry failed for ".$exception->getMessage();
                                                        }

                                                    }
//                                                  $return_object['menus'] = $menus_data;
                                                    $sql = "active=:active,time=:time where user_id=:user_id and type=:type and 
                                                    type_option=:type_option and value=:value";
                                                    try{
                                                        $send = $common->modifier("accesses",$sql,$menus_data,true);
                                                        if (!$send){
                                                            $return_object['errors'][] = "Permission parts data update fail!";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Permission parts error for ".$exception->getMessage();
                                                    }
                                                }
                                                else{
//                                                    $return_object['errors'][] = "Permission parts not set";
                                                }
                                            }

                                            $software_info = $this->retriever->software_info();
                                            $multiple_branch = $software_info['multiple_branch'];
                                            if ($multiple_branch){
                                                /// permission parts
                                                if (isset($validation['permission_branches'])){
                                                    $parts_data = $validation['permission_branches'];
                                                    // set the user id in permission parts
                                                    $i = 0;
                                                    $selected_ids = array();
                                                    foreach ($parts_data as $item){
                                                        $selected_ids[] = "'".$item[':value']."'";
                                                        $parts_data[$i][":user_id"] = $user_id;
                                                        $i++;
                                                    }

                                                    /// check all menu id exist/assigned in permission parts
                                                    /// send new data for not existence accesses
                                                    $join = join(",",$selected_ids);
                                                    $check_sql = "where user_id=:user_id and type=:type and type_option=:type_option and value in ($join)";
                                                    $check_sql_data = array(
                                                        ":user_id" => $user_id,
                                                        ":type" => "permission_branch",
                                                        ":type_option" => "admin"
                                                    );
                                                    $check_finder = $this->common->retriever("accesses","value",$check_sql,$check_sql_data,true);
                                                    $new_entries = array();
                                                    foreach ($parts_data as $menu_info){
                                                        $menu_id = $menu_info[":value"];
                                                        $filter_keys = array(
                                                            "value" => $menu_id
                                                        );
                                                        $check_in_finder = $common->filter_in_array($check_finder,$filter_keys,false);
                                                        if (!$check_in_finder){

                                                            $new_object = array(
                                                                ":user_id" => $user_id,
                                                                ":type" => "permission_branch",
                                                                ":type_option" => "admin",
                                                                ":value" => $menu_id,
                                                                ":active" => 0,
                                                                ":time" => $common->custom_time()
                                                            );
                                                            $new_entries[] = $new_object;
                                                        }
                                                    }
                                                    if ($new_entries){
                                                        $columns = "user_id,type,type_option,value,time,active";
                                                        $values = ":user_id,:type,:type_option,:value,:time,:active";
                                                        try{
                                                            $send = $common->creator("accesses",$columns,$values,$new_entries,true);
                                                            if (!$send){
                                                                $return_object['errors'][] = "New entry failed for permission branches";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = "permission branches new entry failed for ".$exception->getMessage();
                                                        }

                                                    }
                                                    $sql = "active=:active,time=:time where user_id=:user_id and type=:type and type_option=:type_option 
                                                    and value=:value";
                                                    try{
                                                        $send = $common->modifier("accesses",$sql,$parts_data,true);
                                                        if (!$send){
                                                            $return_object['errors'][] = "permission branches data send fail!";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "permission branches error for ".$exception->getMessage();
                                                    }
                                                }
                                                else{
                                                    if ($controller_type != "seller"){
                                                        $return_object['errors'][] = "permission branches not set";
                                                    }

                                                }
                                            }


                                        }

                                    }
                                    else{
                                        $return_object['profile_info'] = $this->retriever->controller_info($user_id);
                                    }


                                }
                                else{
                                    $return_object['errors'][] = "Controller data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            /// create this copy in main domain when sub domain active
            if ($common->sub_domain() and !$sub_domain){
                if ($return_object['status']){
                    $copy_data = $this->edit_profile_in_main_db($common->sub_domain());
                    $return_object['errors'] = array_merge($return_object['errors'],$copy_data['errors']);
                    $return_object['messages'] = array_merge($return_object['messages'],$copy_data['messages']);

                }
            }
            return $return_object;
        }

        function edit_customer_vendor(){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $user_id = $_REQUEST['user_id'];

            $before_member_id = $_REQUEST['before_member_id'];
            $before_image = $_REQUEST['before_image'];
            $before_nid = $_REQUEST['before_nid'];
            $before_trade_license = $_REQUEST['before_trade_license'];
            $before_image_delete_path = "";
            $before_nid_delete_path = "";
            $before_trade_license_delete_path = "";

//            print_r($before_nid);
            $common = $this->common;
            $user_type = $common->id_type_name($user_id);
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $controller_type = $common->id_type_name($user_id);
            /// define some variable
            $id_maker = $member_id_maker = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->vendor_info_validator($controller_type);
            $original_connection = $common->connection;
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                $member_id = $data[':member_id'];

                if (!$data){
                    $return_object['errors'][] = "User data not set";
                }

                //if member id changed
                if ($member_id !=$before_member_id){
                    // check the member id is duplicate? and update the last value
                    try{
                        $member_id_maker = new member_id_maker($controller_type,$logged_user_row_id,$device,"",$common->connection);
                        $sql = " where member_id = :member_id ";
                        $sql_data = array(
                            ":member_id" => $member_id
                        );
                        try{
                            $checker = $common->retriever("customer_vendors","user_id",$sql,$sql_data);
                            if ($checker){
                                $return_object['errors'][] = "Member id already exist";
                            }
                            else{
                                //update the member id
                                $input_last_amount = $common->get_int_without_row_id($member_id);
                                $last_amount = $member_id_maker->last_amount;
                                if ($input_last_amount>$last_amount){
                                    $update_amount = $input_last_amount;
                                }
                                else{
                                    $update_amount = $last_amount;
                                }
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Member id check error for ".$exception->getMessage();
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = 'member id error for '.$exception->getMessage();
                    }
                }

                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){

                    //upload profile image
                    $profile_file_name = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_profile_image = $common->image_uploader("image",$controller_type."profile",'profile');
                        if ($upload_profile_image['status']){
                            $upload_data = $upload_profile_image['upload_data'];
                            $profile_file_name = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $profile_file_name = $before_image;
                    }
                    
                    //upload nid image
                    $nid_file_name = "";
                    if (isset($_FILES['nid']['name']) and !empty($_FILES['nid']['name'])){
                        $upload_nid_image = $common->image_uploader("nid",$controller_type."nid");
                        if ($upload_nid_image['status']){
                            $upload_data = $upload_nid_image['upload_data'];
                            $nid_file_name = $upload_data['file_path'];
                            if ($before_nid){
                                $before_nid_delete_path = project_root.$before_nid;
                            }

                        }
                    }
                    else{
                        $nid_file_name = $before_nid;
                    }
                    
                    //upload trade_license image
                    $trade_license_file_name = "";
                    if (isset($_FILES['trade_license']['name']) and !empty($_FILES['trade_license']['name'])){
                        $upload_trade_license_image = $common->image_uploader("trade_license",$controller_type."trade_license");
                        if ($upload_trade_license_image['status']){
                            $upload_data = $upload_trade_license_image['upload_data'];
                            $trade_license_file_name = $upload_data['file_path'];
                            if ($before_trade_license){
                                $before_trade_license_delete_path = project_root.$before_trade_license;
                            }

                        }
                    }
                    else{
                        $trade_license_file_name = $before_trade_license;
                    }
                    

                    //first assign last update for member id maker
                    //member id maker
                    if ($member_id_maker){
                        try{
                            $status = $member_id_maker->update($update_amount);
                            if (!$status->status){
                                $return_object['errors'][] = "Member id maker not update";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                        }
                    }
                    $before_user_info = $common->retriever("customer_vendors","*","where user_id = :user_id",array(
                        ":user_id" => $user_id
                    ));
                    /// edit customer controller
                    if ($before_user_info['controller_id']){
                        $controller_id = $before_user_info['controller_id'];
                        if ($controller_id){
                            $controller_info = $this->retriever->simple_controller_info($controller_id);

                            $_REQUEST['user_id'] = $controller_info['user_id'];
                            $_REQUEST['before_member_id'] = $controller_info['member_id'];
                            $_REQUEST['before_password'] = $controller_info['password'];
                            $_REQUEST['before_mobile'] = $controller_info['mobile'];
                            $_REQUEST['before_image'] = $controller_info['image'];
                            $_REQUEST['before_nid'] = $controller_info['nid'];
                            $_REQUEST['before_signature'] = $controller_info['signature'];
                            $_REQUEST['before_active'] = $controller_info['active'];
                            $_REQUEST['before_login_schedule'] = "";
                            $_REQUEST['login_schedule'] = "";

                            $_REQUEST['designation'] = "Customer controller";
                            $_REQUEST['joining_date'] = "0000-00-00";
                            $_REQUEST['basic_salary'] = "0";
                            $_REQUEST['blood_group'] = "";
                            $_REQUEST['address'] = $_REQUEST['address_line_1'];
                            $_REQUEST['login_schedule_switch'] = 0;
                            $_REQUEST['login_schedule'] = "";
                            $modify_customer_controller = $this->edit_profile();
                            if (!$modify_customer_controller['status']){
                                $return_object = $common->merge_return_objects($return_object,$modify_customer_controller);
                            }
                        }
                    }


                    // send the user data
                    $business_category = "";
                    if (isset($_REQUEST['business_category'])){
                        $business_category = ",business_category=:business_category";
                        $data[':business_category'] = $_REQUEST['business_category'];
                    }
                    $commission_sql = "";
                    if (($common->logged_user_type() == "admin" and $user_type == "vendor") or ($common->logged_user_type() == "system_designer")){
                        $commission_sql = ",commission=:commission";
                    }
                    $sql = "member_id=:member_id,name=:name,company_name=:company_name,email=:email,mobile=:mobile,alternate_name = :alternate_name,
                    address_line_1=:address_line_1,address_line_2=:address_line_2,active=:active,time=:time,image=:image,
                    area=:area,nid=:nid,trade_license=:trade_license,ware_house_type=:ware_house_type,english_address=:english_address,
                     second_contact=:second_contact,contact_person=:contact_person,bangla_company_name=:bangla_company_name,sales_person=:sales_person,
                     birth_date = :birth_date,gender=:gender $commission_sql  
                     $business_category where user_id = :user_id";
                    $data[':image'] = $profile_file_name;
                    $data[':nid'] = $nid_file_name;
                    $data[':trade_license'] = $trade_license_file_name;
                    $data[":user_id"] = $user_id;
                    unset($data[':balance']);
                    if (!$commission_sql){
                        unset($data[':commission']);
                    }

                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("customer_vendors",$sql,$data);
                                if ($send){


                                    // delete before files
                                    if ($before_image_delete_path){
                                        $delete = $common->file_deleter($before_image_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }
                                    if ($before_nid_delete_path){
                                        $delete = $common->file_deleter($before_nid_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before nid not deleted";
                                        }
                                    }
                                    if ($before_trade_license_delete_path){
                                        $delete = $common->file_deleter($before_trade_license_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before trade license not deleted";
                                        }
                                    }

                                    $return_object['member_id'] = $member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;

                                    $software_info = $this->retriever->software_info();
                                    if ($software_info['offline']['active']) {
                                        /// get user info for offline save
                                        $customer_data_for_offline = $this->other->customer_data_for_offline($user_id);
                                        $return_object = array_merge($return_object, $customer_data_for_offline);
                                    }
                                    /// record for activities this task
                                    try{
                                        $activity_description = "";
                                        if ($before_user_info){
                                            $activity_description = $common->before_current_template_generator(array(
                                                "company name" => array($before_user_info['company_name'],$data[':company_name']),
                                                "contact person" => array($before_user_info['name'],$data[':name']),
                                                "bangla name" => array($before_user_info['bangla_company_name'],$data[':bangla_company_name']),
                                                "mobile" => array($before_user_info['mobile'],$data[':mobile']),
                                            ));

                                        }
                                        $record = $common->add_activities("edit_$user_type",$user_id,$activity_description);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "User data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            return $return_object;
        }
        function edit_item(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $item_id = $before_image = $before_image_delete_path = "";
            if (!isset($_REQUEST['item_id'])){
                $return_object['errors'][] = "Item id not defined";
            }
            else{
                $item_id = $_REQUEST['item_id'];
            }
            if (!isset($_REQUEST['before_image'])){
                $return_object['errors'][] = "Before image not defined";
            }
            else{
                $before_image = $_REQUEST['before_image'];
            }


            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $validation = $this->validator->item_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Item data not set";
                }
                if(!$common->error_in_object($return_object)){
                    $before_item_info = $common->retriever("items","name,alternate_name,bangla_item_name","where item_id = :item_id",array(
                        ":item_id" => $item_id
                    ));


                    //item image upload
                    $item_image = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_image = $common->image_uploader("image","item",'item');
                        if ($upload_image['status']){
                            $upload_data = $upload_image['upload_data'];
                            $item_image = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $item_image = $before_image;
                    }

                    if (!$common->error_in_object($return_object)){
                        /// update default unit name
                        $default_unit_id = $_REQUEST['default_unit_id'];
                        $unit_sql = "unit_name=:unit_name where id = :unit_id";
                        $unit_data = array(
                            ":unit_name" => $_REQUEST['item_unit'],
                            ":unit_id" => $default_unit_id
                        );
                        try{
                            $update_unit = $common->modifier("item_units",$unit_sql,$unit_data);
                            if (!$update_unit){
                                $return_object['errors'][] = "Default unit name update failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                        $data[':image'] = $item_image;
                        $data[':item_id'] = $item_id;
                        $sql ="name=:name,code=:code,category=:category,selling_price=:selling_price,purchase_price=:purchase_price,
                        offer_price=:offer_price,barcode=:barcode,image=:image,notification_switch=:notification_switch,
                        notification_amount=:notification_amount,vat_type=:vat_type,vat_amount=:vat_amount,
                        sale_labor_cost_type=:sale_labor_cost_type,sale_labor_cost_amount=:sale_labor_cost_amount,
                        purchase_labor_cost_type=:purchase_labor_cost_type,purchase_labor_cost_amount=:purchase_labor_cost_amount,
                        sale_commission_type=:sale_commission_type,sale_commission_amount=:sale_commission_amount,
                        purchase_commission_type=:purchase_commission_type,purchase_commission_amount=:purchase_commission_amount,
                        active=:active,for_sale=:for_sale,for_purchase=:for_purchase,stock_trace=:stock_trace,first_in_first_out=:first_in_first_out,
                        average_price_day=:average_price_day,tax_account_id = :account_id,brand=:brand,group_id=:group_id,alternate_name=:alternate_name,
                        model_number=:model_number,bangla_item_name=:bangla_item_name,weight_per_unit=:weight_per_unit,short_description=:short_description,
                        description=:description,video=:video,cash_back=:cash_back       
                         where item_id=:item_id";

                        try {
                            $send = $common->modifier("items", $sql, $data);
                            if ($send) {
                                // delete before files
                                if ($before_image_delete_path){
                                    $delete = $common->file_deleter($before_image_delete_path);
                                    if (!$delete){
                                        $return_object['errors'][] = "Before image not deleted";
                                    }
                                }

                                //upload multiple image
                                $support_document_files = $common->multiple_image_uploader("images","item");
                                if ($support_document_files['status']){
                                    $upload_data = $support_document_files['upload_data'];
                                    $support_images_entries = array();
                                    $time = $common->custom_time();
                                    foreach ($upload_data as $file_info){
                                        $support_images_entries[] = array(
                                            ":support_id" => $item_id,
                                            ":time" => $time,
                                            ":active" => 1,
                                            ":image" => $file_info['file_path']
                                        );
                                    }
                                    try {
                                        $columns = "support_id,image,active,time";
                                        $values = ":support_id,:image,:active,:time";
                                        $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                                        if (!$save_images){
                                            $return_object['errors'][] = "Support images data not send";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }

                                $branch_ids = array();
                                if (isset($_REQUEST['permission_branches'])){
                                    $branch_ids = $_REQUEST['permission_branches'];
                                    if ($branch_ids){
                                        if ($branch_ids[0] == 'all'){
                                            $branch_ids = array();
                                            $branches = $this->retriever->branches();
                                            if (isset($branches['find_data'])){
                                                $branches = $branches['find_data'];
                                                foreach ($branches as $branch){
                                                    $branch_ids[] = $branch['branch_id'];
                                                }
                                            }


                                        }
                                    }
                                }

                                $before_assigned_data = $common->retriever("branch_items","branch_id","where item_id = :item_id and active != :delete",array(
                                    ":item_id" => $item_id,
                                    ":delete" => 2
                                ),true);

                                foreach ($branch_ids as $line_branch_id){
                                    $filter = $common->filter_in_array($before_assigned_data,array(
                                        "branch_id" => $line_branch_id
                                    ),false);
                                    if (!$filter){
                                        $_REQUEST['item_id'] = $item_id;
                                        $_REQUEST['branch_id'] = $line_branch_id;
                                        $_REQUEST['quantity'] = 0;
                                        $_REQUEST['item_unit'] = $default_unit_id;
                                        $_REQUEST['date'] = date("Y-m-d");
                                        $_REQUEST['assign'] = 0;
                                        $_REQUEST['price'] = $data[':purchase_price'];
                                        $passed = new passed();
                                        $item_to_branch = $passed->add_item_to_branch();
                                        $return_object = $common->merge_return_objects($return_object,$item_to_branch);

                                    }
                                }
                                //// first deactivate all branch items
                                try{
                                    $updates = $common->modifier("branch_items","active  = :status where item_id = :item_id",array(
                                        ":status" => 0,
                                        ":item_id" => $item_id
                                    ));
                                    if ($updates){
                                        $update_entries = array();
                                        foreach ($branch_ids as $line_branch_id){
                                            $update_entries[] = array(
                                                ":branch_id" => $line_branch_id,
                                                ":item_id" => $item_id,
                                                ":active" => 1
                                            );
                                        }
                                        if ($update_entries){
                                            $update = $common->modifier("branch_items","active = :active where branch_id = :branch_id and item_id = :item_id",$update_entries,true);
                                            if (!$update){
                                                $return_object['errors'][] = "Reactive failed of branch items";
                                            }
                                        }
                                    }
                                    else{
                                        $return_object['errors'][] = "Deactive failed of branch items";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }

                                $return_object['messages'][] = "Data successfully updated.";
                                $return_object['status'] = 1;
                                $return_object['item_id'] = $item_id;

                                $software_info = $this->retriever->software_info();
                                if ($software_info['offline']['active']) {
                                    //// get item data for offline save
                                    $item_data_for_offline = $this->other->item_data_for_offline($item_id);
                                    $return_object = array_merge($return_object, $item_data_for_offline);
                                }

                                /// record for activities this task
                                try{
                                    $activity_description = "";
                                    if ($before_item_info){
                                        $activity_description = $common->before_current_template_generator(array(
                                            "name" => array($before_item_info['name'],$data[':name']),
                                            "alternate_name" => array($before_item_info['alternate_name'],$data[':alternate_name']),
                                            "bangla name" => array($before_item_info['bangla_item_name'],$data[':bangla_item_name']),
                                        ));

                                    }
                                    $record = $common->add_activities("edit_item",$item_id,$activity_description);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Item update fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Item data update fail for ".$exception->getMessage();
                        }


                    }
                }

            }
            return $return_object;
        }
        function edit_drug(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $drug_id = $before_image = $before_image_delete_path = "";
            if (!isset($_REQUEST['drug_id'])){
                $return_object['errors'][] = "drug id not defined";
            }
            else{
                $drug_id = $_REQUEST['drug_id'];
            }
            if (!isset($_REQUEST['before_image'])){
                $return_object['errors'][] = "Before image not defined";
            }
            else{
                $before_image = $_REQUEST['before_image'];
            }


            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $validation = $this->validator->drug_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "drug data not set";
                }
                if(!$common->error_in_object($return_object)){

                    //drug image upload
                    $drug_image = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_image = $common->image_uploader("image","drug",'drug');
                        if ($upload_image['status']){
                            $upload_data = $upload_image['upload_data'];
                            $drug_image = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $drug_image = $before_image;
                    }

                    if (!$common->error_in_object($return_object)){

                        $data[':image'] = $drug_image;
                        $data[':drug_id'] = $drug_id;
                        $sql ="name=:name,genetic_name=:genetic_name,company_name=:company_name,global=:global,image=:image,active=:active       
                         where drug_id=:drug_id";

                        try {
                            $send = $common->modifier("drugs", $sql, $data);
                            if ($send) {
                                // delete before files
                                if ($before_image_delete_path){
                                    $delete = $common->file_deleter($before_image_delete_path);
                                    if (!$delete){
                                        $return_object['errors'][] = "Before image not deleted";
                                    }
                                }
                                $sql = "left join tags on tags.id = drug_strengths.strength 
                                where drug_strengths.drug_id = :drug_id and drug_strengths.active != :delete";
                                $before_strengths = $this->common->retriever("drug_strengths","drug_strengths.*,tags.tag as strength_name",$sql,array(
                                    ":drug_id" => $drug_id,
                                    ":delete" => 2
                                ),true);
                                // deactivate before strengths
                                $deactivate = $common->modifier("drug_strengths","active = :delete where drug_id = :drug_id",array(
                                    ":drug_id" => $drug_id,
                                    ":delete" => 2
                                ));
                                $update_entries = array();
                                $strength_entries = array();
                                foreach ($_REQUEST['strengths'] as $strength){
                                    $filter = $common->filter_in_array($before_strengths,array(
                                        "strength" => $strength
                                    ),false);
                                    if ($filter){
                                        $update_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":strength" => $strength,
                                            ":active" => 1,
                                        );
                                    }
                                    else{
                                        $strength_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":strength" => $strength,
                                            ":time" => $common->custom_time(),
                                            ":active" => 1,
                                        );
                                    }

                                }
                                if ($strength_entries){
                                    $columns = "drug_id,strength,time,active";
                                    $values = ":drug_id,:strength,:time,:active";
                                    $save_strength = $common->creator("drug_strengths",$columns,$values,$strength_entries,true);
                                }
                                if ($update_entries){
                                    $sql = "active = :active where drug_id=:drug_id and strength=:strength";
                                    $activate_strength = $common->modifier("drug_strengths",$sql,$update_entries,true);
                                }

                                /// deactivate drug types
                                $sql = "left join tags on tags.id = drug_drug_types.drug_type 
                                where drug_drug_types.drug_id = :drug_id and drug_drug_types.active != :delete";
                                $before_drug_types = $this->common->retriever("drug_types","drug_types.*,tags.tag as drug_type_name",$sql,array(
                                    ":drug_id" => $drug_id,
                                    ":delete" => 2
                                ),true);
                                // deactivate before drug_types
                                $deactivate = $common->modifier("drug_types","active = :delete where drug_id = :drug_id",array(
                                    ":drug_id" => $drug_id,
                                    ":delete" => 2
                                ));
                                $update_entries = array();
                                $drug_type_entries = array();
                                foreach ($_REQUEST['drug_types'] as $drug_type){
                                    $filter = $common->filter_in_array($before_drug_types,array(
                                        "drug_type" => $drug_type
                                    ),false);
                                    if ($filter){
                                        $update_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":drug_type" => $drug_type,
                                            ":active" => 1,
                                        );
                                    }
                                    else{
                                        $drug_type_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":drug_type" => $drug_type,
                                            ":time" => $common->custom_time(),
                                            ":active" => 1,
                                        );
                                    }

                                }
                                if ($drug_type_entries){
                                    $columns = "drug_id,drug_type,time,active";
                                    $values = ":drug_id,:drug_type,:time,:active";
                                    $save_drug_type = $common->creator("drug_types",$columns,$values,$drug_type_entries,true);
                                }
                                if ($update_entries){
                                    $sql = "active = :active where drug_id=:drug_id and drug_type=:drug_type";
                                    $activate_drug_type = $common->modifier("drug_types",$sql,$update_entries,true);
                                }






                                $return_object['messages'][] = "Data successfully updated.";
                                $return_object['status'] = 1;
                                $return_object['drug_id'] = $drug_id;

                            }
                            else{
                                $return_object['errors'][] = "drug update fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "drug data update fail for ".$exception->getMessage();
                        }


                    }
                }

            }
            return $return_object;
        }
        function edit_prescription(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->prescription_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $time = $common->custom_time();
                $user_cookies = $common->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];
                $logged_user_row_id = $user_cookies['logged_user_row_id'];
                $device = $user_cookies['device'];
                $logged_branch_id = $common->logged_branch_id();

                /// define some variable
                $id_maker = "";

                $time = $common->custom_time();

                $document_type = "service";
                $document_sub_type = "prescription";
                $delivery_change_data = array();
                $advice_entries = array();
                $complain_entries = array();
                $investigation_entries = array();
                $drug_entries = array();

                try{
                    if (true) {
                        $prescription_row_id = $_REQUEST['document_row_id'];
                        $prescription_data = array(
                            ":document_row_id" => $prescription_row_id,
                            ":receiver_id" => $_REQUEST['receiver_id'],
                            ":time" => $time,
                            ":issue_date" => $_REQUEST['issue_date'],
                            ":active" => 1,
                            ":creator" => $logged_user_id,
                        );

                        $new_items = array();

                        $new_drug_types = array();
                        $new_drug_strengths = array();
                        /// prescription new items entries data
                        foreach ($_REQUEST['drug_id'] as $index => $drug_id){
                            $strength = $_REQUEST['strength'][$index];
                            $drug_type = $_REQUEST['drug_type'][$index];
                            $frequency = $_REQUEST['frequency'][$index];
                            $serving = $_REQUEST['serving'][$index];
                            $drug_name = $_REQUEST['drug_name'][$index];
                            $note = $_REQUEST['note'][$index];
                            $serving_type = $_REQUEST['serving_type'][$index];
                            $drug_entries[] = array(
                                ":document_row_id" => $prescription_row_id,
                                ":drug_id" => $drug_id,
                                ":active" => 1,
                                ":time" => $time,
                                ":strength" => $strength,
                                ":drug_type" => $drug_type,
                                ":frequency" => $frequency,
                                ":serving" => $serving,
                                ":serving_type" => $serving_type,
                                ":note" => $note,
                                ":drug_name" => $drug_name,
                            );

                            if ($drug_id == "new"){
                                $new_items[] = array(
                                    "strength" => $strength,
                                    "drug_type" => $drug_type,
                                    "name" => $drug_name
                                );
                                $new_drug_types[] = $drug_type;
                                $new_drug_strengths[] = $strength;
                            }
                        }

//                        echo "<pre>";
//                        print_r($new_items);
                        if ($new_items){
                            $tag_types = $common->sql_in_maker(array("drug_type","strength"));
                            $join_tags = $common->sql_in_maker(array_merge($new_drug_strengths,$new_drug_types));
                            $before_tags = $common->retriever("tags","*","where type in($tag_types) and tag in($join_tags) and active != :delete",array(
                                ":delete" => 2
                            ),true);
                            $new_tag_entries = array();

                            foreach ($new_drug_types as $drug_type){
                                $filter = $common->filter_in_array($before_tags,array(
                                    "type" => "drug_type",
                                    "tag" => $drug_type
                                ),false);
                                if (!$filter){
                                    $new_tag_entries[] = array(
                                        ":tag" => $drug_type,
                                        ":type" => "drug_type",
                                        ":user_id" => $logged_user_id,
                                        ":active" => 1,
                                        ":time" => $time,

                                    );
                                }
                            }

                            foreach ($new_drug_strengths as $strength){
                                $filter = $common->filter_in_array($before_tags,array(
                                    "type" => "strength",
                                    "tag" => $strength
                                ),false);
                                if (!$filter){
                                    $new_tag_entries[] = array(
                                        ":tag" => $strength,
                                        ":type" => "strength",
                                        ":user_id" => $logged_user_id,
                                        ":active" => 1,
                                        ":time" => $time,

                                    );
                                }
                            }

                            $new_tag_columns = "tag,type,user_id,active,time";
                            $new_tag_values = ":tag,:type,:user_id,:active,:time";

                            if ($new_tag_entries){
                                $send = $common->creator("tags",$new_tag_columns,$new_tag_values,$new_tag_entries,true);
                                if ($send){
                                    $before_tags = $common->retriever("tags","*","where type in($tag_types) and tag in($join_tags) and active != :delete",array(
                                        ":delete" => 2
                                    ),true);

                                }
                                else{
                                    $return_object['errors'][] = "New $type data send failed";
                                }
                            }

                            $drug_ids = array();
                            $new_drug_entries = array();
                            $new_drug_type_entries = array();
                            $new_drug_strength_entries = array();
                            $id_type = "drug";
                            $option = "user_id";
                            $last_amount_of_drug_id = $common->get_last_amount($id_type,$option,$logged_user_row_id,$device);

                            foreach ($new_items as $index => $item){
                                try{
                                    $id_maker = new id_maker($id_type,$logged_user_row_id,$device,"",$last_amount_of_drug_id,$common->connection);
                                    $drug_id = $id_maker->generate_id;
                                    if ($drug_id){
                                        $last_amount_of_drug_id += 1;
                                        $new_drug_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":time" => $time,
                                            ":active" => 1,
                                            ":user_id" => $logged_user_id,
                                            ":name" => $item['name'],
                                            ":drug_type" => "",
                                            ":genetic_name" => "",
                                            ":company_name" => "",
                                            ":global" => 0,
                                            ":image" => $common->default_image("drug"),
                                        );
                                        $strength_id = 0;
                                        $filter_strength = $common->filter_in_array($before_tags,array(
                                            "type" => "strength",
                                            "tag" => $item['strength'],
                                        ),false);
                                        if ($filter_strength){
                                            $strength_id = $filter_strength['id'];
                                        }
                                        $new_drug_strength_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":time" => $time,
                                            ":strength" => $strength_id,
                                            ":active" => 1,
                                        );

                                        $drug_type_id = 0;
                                        $filter_drug_type = $common->filter_in_array($before_tags,array(
                                            "type" => "drug_type",
                                            "tag" => $item['drug_type'],
                                        ),false);
                                        if ($filter_drug_type){
                                            $drug_type_id = $filter_drug_type['id'];
                                        }
                                        $new_drug_type_entries[] = array(
                                            ":drug_id" => $drug_id,
                                            ":time" => $time,
                                            ":drug_type" => $drug_type_id,
                                            ":active" => 1,
                                        );


                                        $new_items[$index]['drug_id'] = $drug_id;
                                        $drug_ids[] = $drug_id;
                                    }
                                    else{
                                        $return_object['errors'][] = "Item id empty" ;
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Id generate failed" .$exception->getMessage();

                                }


                            }
                            // new drug,new strenth,new drug type save
                            if ($new_drug_entries){
                                try{
                                    $update_last_udpate = $common->change_last_update($id_type,$last_amount_of_drug_id,$option,false,$logged_user_row_id,$device);
                                    if ($update_last_udpate){
                                        $columns = "drug_id,time,active,user_id,name,drug_type,genetic_name,company_name,global,image";
                                        $values = ":drug_id,:time,:active,:user_id,:name,:drug_type,:genetic_name,:company_name,:global,:image";
                                        $send = $common->creator("drugs",$columns,$values,$new_drug_entries,true);
                                        if ($send){

                                            if($new_drug_strength_entries){
                                                $columns = "drug_id,time,active,strength";
                                                $values = ":drug_id,:time,:active,:strength";
                                                $send = $common->creator("drug_strengths",$columns,$values,$new_drug_strength_entries,true);

                                            }
                                            if($new_drug_type_entries){
                                                $columns = "drug_id,time,active,drug_type";
                                                $values = ":drug_id,:time,:active,:drug_type";
                                                $send = $common->creator("drug_types",$columns,$values,$new_drug_type_entries,true);

                                            }
                                            foreach ($_REQUEST['drug_name'] as $index => $drug_name){

                                                $filter = $common->filter_in_array($new_items,array(
                                                    "name" => $drug_name
                                                ),false);
                                                if ($filter){
                                                    $_REQUEST["drug_id"][$index] = $filter['drug_id'];
                                                }
                                            }

                                            /// merge new drug ids of drug entries
                                            foreach ($drug_entries as $index => $entry){
                                                if ($entry[':drug_id'] == "new"){
                                                    $filter_new_drug = $common->filter_in_array($new_items,array(
                                                        "name" => $entry[':drug_name']
                                                    ),false);
                                                    if ($filter_new_drug){
                                                        $drug_entries[$index][':drug_id'] = $filter_new_drug['drug_id'];
                                                    }
                                                }
                                            }


                                        }
                                    }
                                    else{
                                        $return_object['errors'][] = "Last update failed of item create counting";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }

                            }
                        }
                        if (!isset($_REQUEST['complain'])){
                            $_REQUEST['complain'] = array();
                        }
                        if (!isset($_REQUEST['complain'])){
                            $_REQUEST['complain'] = array();
                        }
                        if (!isset($_REQUEST['investigation'])){
                            $_REQUEST['investigation'] = array();
                        }
                        if (!isset($_REQUEST['advice'])){
                            $_REQUEST['advice'] = array();
                        }

                        $available_tags = array(

                        );
                        $tag_types = array("advice","complain","referred","investigation","suffer_from");
                        foreach ($tag_types as $type){
                            $available_tags[$type] = array();
                        }
                        /// prescription new complain entries data
                        foreach ($_REQUEST['complain'] as $index => $complain){
                            if ($complain){
                                $suffer_from = $_REQUEST['suffer_from'][$index];
                                $complain_entries[] = array(
                                    ":document_row_id" => $prescription_row_id,
                                    ":complain" => $complain,
                                    ":suffer_from" => $suffer_from,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                                $available_complains[] = $complain;
                                $available_tags["complain"][] = $complain;
                                $available_tags["suffer_from"][] = $suffer_from;

                            }

                        }
                        /// prescription new investigation entries data
                        foreach ($_REQUEST['investigation'] as $index => $investigation){
                            if ($investigation){
                                $referred = $_REQUEST['referred'][$index];
                                $investigation_entries[] = array(
                                    ":document_row_id" => $prescription_row_id,
                                    ":investigation" => $investigation,
                                    ":referred" => $referred,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                                $available_investigations[] = $investigation;
                                $available_referrers[] = $referred;
                                $available_tags["investigation"][] = $investigation;
                                $available_tags["referred"][] = $referred;
                            }

                        }

                        /// prescription new advice entries data
                        foreach ($_REQUEST['advice'] as $index => $advice){
                            if ($advice){
                                $advice_entries[] = array(
                                    ":document_row_id" => $prescription_row_id,
                                    ":advice" => $advice,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                                $available_advices[] = $advice;
                                $available_tags["advice"][] = $advice;
                            }

                        }
                        try {
                            //// deactivated before all information of this prescription
                            $sql = "active = :delete where document_row_id = :document_row_id";
                            $deactivate_prescription_info = $common->modifier("prescriptions",$sql,array(
                                ":document_row_id" => $prescription_row_id,
                                ":delete" => 2
                            ));

                            $deactivate_prescription_drug_info = $common->modifier("prescription_drugs",$sql,array(
                                ":document_row_id" => $prescription_row_id,
                                ":delete" => 2
                            ));

                            $deactivate_prescription_advice_info = $common->modifier("prescription_advices",$sql,array(
                                ":document_row_id" => $prescription_row_id,
                                ":delete" => 2
                            ));
                            $deactivate_prescription_complain_info = $common->modifier("prescription_complains",$sql,array(
                                ":document_row_id" => $prescription_row_id,
                                ":delete" => 2
                            ));
                            $deactivate_prescription_investigation_info = $common->modifier("prescription_investigations",$sql,array(
                                ":document_row_id" => $prescription_row_id,
                                ":delete" => 2
                            ));


                            $columns = "document_row_id,receiver_id,creator,time,active,issue_date";
                            $values = ":document_row_id,:receiver_id,:creator,:time,:active,:issue_date";
                            $save = $common->creator("prescriptions",$columns,$values,$prescription_data);
                            if (!$save){
                                $return_object['errors'][] = "Prescription data not saved";
                            }
                            else{
                                if ($drug_entries){
                                    $columns = "document_row_id,drug_id,active,time,strength,drug_type,frequency,serving,serving_type,note,drug_name";
                                    $values = ":document_row_id,:drug_id,:active,:time,:strength,:drug_type,:frequency,:serving,:serving_type,:note,:drug_name";
                                    $save = $common->creator("prescription_drugs",$columns,$values,$drug_entries,true);
                                    if (!$save){
                                        $return_object['errors'][] = "Drug item data not saved";
                                    }
                                    else{
                                        /// advice
                                        $columns = "document_row_id,advice,time,active";
                                        $values = ":document_row_id,:advice,:time,:active";
                                        $save = $common->creator("prescription_advices",$columns,$values,$advice_entries,true);
                                        if (!$save){
                                            $return_object['errors'][] = "Advice item data not saved";
                                        }

                                        /// complain
                                        $columns = "document_row_id,complain,time,active,suffer_from";
                                        $values = ":document_row_id,:complain,:time,:active,:suffer_from";
                                        $save = $common->creator("prescription_complains",$columns,$values,$complain_entries,true);
                                        if (!$save){
                                            $return_object['errors'][] = "Complain item data not saved";
                                        }

                                        /// investigation
                                        $columns = "document_row_id,referred,time,active,investigation";
                                        $values = ":document_row_id,:referred,:time,:active,:investigation";
                                        $save = $common->creator("prescription_investigations",$columns,$values,$investigation_entries,true);
                                        if (!$save){
                                            $return_object['errors'][] = "Investigation item data not saved";
                                        }

                                        $return_object['new_found'] = array();
                                        foreach ($tag_types as $type){
                                            $return_object['new_found'][$type] = array();
                                        }
                                        /// check tag existence and status back for front end
                                        $new_tag_columns = "tag,type,user_id,active,time";
                                        $new_tag_values = ":tag,:type,:user_id,:active,:time";
                                        foreach ($tag_types as $type){
                                            $tags = $available_tags[$type];
                                            if ($tags){
                                                $new_entries = array();
                                                $join_advices = $common->sql_in_maker($tags);
                                                $check = $common->retriever("tags","tag","where tag in($join_advices) and active != :delete and type = :type and user_id = :user_id",array(
                                                    ":delete" => 2,
                                                    ":user_id" => $logged_user_id,
                                                    ":type" => $type
                                                ),true);
                                                foreach ($tags as $tag){
                                                    $filter = $common->filter_in_array($check,array(
                                                        "tag" => $tag
                                                    ),false);
                                                    if (!$filter){
                                                        $new_entries[] = array(
                                                            ":tag" => $tag,
                                                            ":type" => $type,
                                                            ":user_id" => $logged_user_id,
                                                            ":active" => 1,
                                                            ":time" => $time,

                                                        );
                                                    }
                                                }
                                                if ($new_entries){
                                                    $send = $common->creator("tags",$new_tag_columns,$new_tag_values,$new_entries,true);
                                                    if ($send){
                                                        $check = $common->retriever("tags","tags.*","where tag in($join_advices) and active != :delete and type = :type and user_id = :user_id",array(
                                                            ":delete" => 2,
                                                            ":user_id" => $logged_user_id,
                                                            ":type" => $type
                                                        ),true);
                                                        $return_object['new_found'][$type] = $check;

                                                    }
                                                    else{
                                                        $return_object['errors'][] = "New $type data send failed";
                                                    }
                                                }
                                            }

                                        }


                                        /// last update data set for all drug
                                        $last_update_types = array(
                                            "strength",
                                            "drug_type",
                                            "frequency",
                                            "serving",
                                            "serving_type",
                                            "note",
                                        );
                                        $join_drug_ids = $common->sql_in_maker($_REQUEST['drug_id']);
                                        $join_update_types = $common->sql_in_maker($last_update_types);
                                        $find_before = $common->retriever("last_updates","*","where type = :type and source in($join_drug_ids) and user_row_id = :user_id",array(
                                            ":user_id" => $logged_user_id,
                                            ":type" => "drug_info"
                                        ),true);
                                        $new_updates = array();
                                        $change_updates = array();
                                        foreach ($drug_entries as $drug_entry){
                                            $filter = $common->filter_in_array($find_before,array(
                                                "source" => $drug_entry[':drug_id']
                                            ),false);
                                            foreach ($last_update_types as $type){
                                                $change_object = array(
                                                    ":type_option" => $type,
                                                    ":source" => $drug_entry[':drug_id'],
                                                    ":user_row_id" => $logged_user_id,
                                                    ":value" => $drug_entry[":".$type],
                                                    ":type" => "drug_info",
                                                );
                                                if (!$filter){

                                                    $change_object[':time'] = $time;
                                                    $new_updates[] = $change_object;

                                                }
                                                else{
                                                    $change_updates[] = $change_object;
                                                }

                                            }

                                        }
                                        if ($new_updates){
                                            $columns = "type,type_option,value,user_row_id,time,source";
                                            $values = ":type,:type_option,:value,:user_row_id,:time,:source";
                                            $send_update = $common->creator("last_updates",$columns,$values,$new_updates,true);
                                        }
                                        if ($change_updates){
                                            $sql = "value=:value where type=:type and type_option=:type_option and user_row_id=:user_row_id and source=:source";
                                            $send_update = $common->modifier("last_updates",$sql,$change_updates,true);
                                        }






                                        if (!$common->error_in_object($return_object)){
                                            // get gdn data
                                            $sql = " where documents.id=:document_row_id";

                                            $columns = "documents.*,
                                            concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                            ";
                                            $sql_data = array(
                                                ":document_row_id" => $prescription_row_id,
                                            );
                                            $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                            $return_object['data'] = $find;
                                            $return_object['status'] = 1;
                                            $_REQUEST['drug_ids'] = $_REQUEST['drug_id'];
                                            $drug_data = $this->retriever->estimate_drugs("");
                                            $return_object['drugs'] = array();
                                            if (isset($drug_data['find_data'])){
                                                $return_object['drugs'] = $drug_data['find_data'];
                                            }
                                        }
                                    }


                                }
                                else{
                                    $return_object['errors'][] = "Change items not found";
                                }
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                    }
                }catch (Exception $exception){
                    $return_object['errors'] = $exception->getMessage();
                }

            }
            return $return_object;
        }
        function edit_item_from_pos(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $item_id = $before_image = $before_image_delete_path = "";
            if (!isset($_REQUEST['item_id'])){
                $return_object['errors'][] = "Item id not defined";
            }
            else{
                $item_id = $_REQUEST['item_id'];
            }


            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $validation = $this->validator->pos_item_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Item data not set";
                }
                if(!$common->error_in_object($return_object)){


                    if (!$common->error_in_object($return_object)){

                        $data[':item_id'] = $item_id;
                        $sql ="name=:name,offer_price=:offer_price,selling_price=:selling_price where item_id=:item_id";

                        try {
                            $send = $common->modifier("items", $sql, $data);
                            if ($send) {
                                $return_object['messages'][] = "Data successfully updated.";
                                $return_object['status'] = 1;
                                $return_object['item_id'] = $item_id;
                                $return_object['data'] = array(
                                    "offer_price" => $data[':offer_price'],
                                    "selling_price" => $data[':selling_price'],
                                    "name" => $data[':name'],
                                    "item_id" => $data[':item_id'],
                                );

                                /// record for activities this task
                                try{
                                    $record = $common->add_activities("edit_item",$item_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Item update fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Item data update fail for ".$exception->getMessage();
                        }


                    }
                }

            }
            return $return_object;
        }

        function edit_bank_cash(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            /// define some variable
            $user_id = "";
            if (isset($_REQUEST['bank_id'])){
                $user_id = $_REQUEST['bank_id'];
            }
            else{
                $return_object['errors'][] = "Bank id undefined";
            }
            $validation = $this->validator->bank_cash_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $data = $validation['data'];
                $data[":bank_id"] = $user_id;
                if (!$data){
                    $return_object['errors'][] = "Bank data not set";
                }
                if(!$common->error_in_object($return_object)){
                    // send the bank cash data
                    $balance = 0;
                    if (isset($_REQUEST['initial_balance'])) {
                        $balance = $_REQUEST['initial_balance'];
                    }
                    $sql = "balance = balance + :new_balance,name=:name,description=:description,type=:type,time=:time,
                    active=:active,account_number=:account_number   
                    where bank_id=:bank_id";
                    if (isset($validation['data'])){
                        $data[':new_balance'] = $balance;
                        try {
                            $send = $common->modifier("bank_cashes", $sql, $data);
                            if ($send) {
                                $return_object['messages'][] = "Data successfully updated.";
                                $return_object['status'] = 1;
                                $return_object['bank_id'] = $user_id;

                                /// edit accounts type also which name is bank cashes
                                try{
                                    $accounts_sql = "name = :name, comment = :comment where dependency = :dependency";
                                    $update_accounts_type = $common->modifier("map_sources",$accounts_sql,array(
                                        ":name" => $data[':name'],
                                        ":comment" => $data[':description'],
                                        ":dependency" => $user_id,
                                    ));
                                    if (!$update_accounts_type){
                                        $return_object['errors'][] = "Accounts data not update";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }

                                /// assign this activity
                                try{
                                    $assign_activity = $common->add_activities("edit_bank_cash",$user_id);
                                    if (!$assign_activity){
                                        $return_object['errors'][] = "Activity not saved";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }

                                // if initiate balance is available

                                if ($balance){
                                    $initial_description = $_REQUEST['initial_description'];
                                    $columns = "bank_id,amount,description,time,active";
                                    $values = ":bank_id,:amount,:description,:time,:active";
                                    $data = array(
                                        ":bank_id" => $user_id,
                                        ":amount" => $balance,
                                        ":description" => $initial_description,
                                        ":time" => $common->custom_time(),
                                        ":active" => 1
                                    );
                                    $save = $common->creator("bank_cash_initial_amounts",$columns,$values,$data);
                                    if (!$save){
                                        $return_object['errors'][] = "Initial balance record failed";
                                    }
                                    else{
                                        // create a document id for accounts
                                        try{
                                            $bank_id = $user_id;
                                            /// get account id by dependency
                                            $sql = "inner join map_sources on map_sources.dependency = bank_cashes.bank_id
                                            where bank_id = :bank_id 
                                            ";

                                            $columns = "bank_cashes.*,map_sources.id as account_id";
                                            $account_info = $common->retriever("bank_cashes",$columns,$sql,array(
                                                ":bank_id" => $bank_id
                                            ));
                                            if ($account_info){
                                                $document_info = $common->document_creator("bank_cash","initial_balance");
                                                if ($document_info){
                                                    $method = "cash_equivalent";
                                                    if ($account_info['type'] == "cash"){
                                                        $method = "cash_only";
                                                    }
                                                    $document_id = $document_info['document_id'];
                                                    $account_model = array(
                                                        "document_type" => "bank_cash",
                                                        "document_id" => $document_id,
                                                        "source" => array(
                                                            array(
                                                                "name" => "amount",
                                                                "amount" => $balance,
                                                                "source_id" => '',
                                                                "account_id" => $account_info['account_id'],
                                                                "method" => $method,
                                                                "note" => $initial_description,
                                                                "advance_source" => $user_id,
                                                            )
                                                        )
                                                    );
                                                    //// record accounts data
                                                    try{
                                                        $status = $common->account_manager($account_model);
                                                        if (!$status){
                                                            $return_object['errors'][] = "Accounts not adjust";
                                                        }
                                                        else{
                                                            /// assign this activity
                                                            try{
                                                                $assign_activity = $common->add_activities("bank_cash_initial_balance",$user_id);
                                                                if (!$assign_activity){
                                                                    $return_object['errors'][] = "Activity not saved";
                                                                }
                                                            }catch (Exception $exception){
                                                                $return_object['errors'][] = $exception->getMessage();
                                                            }
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }

                                                }
                                                else{
                                                    $return_object['errors'][] = "Document create fail";
                                                }
                                            }
                                            else{
                                                $return_object['errors'][] = "Account info not found";
                                            }

                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }
                                }

                            }
                            else{
                                $return_object['errors'][] = "Bank cash update fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Bank cash data update fail for ".$exception->getMessage();
                        }
                    }


                }

            }
            return $return_object;
        }
        function software_info_update($non_logged_user = false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $original_connection = $common->connection;
            $customer_id = "";
            $sub_domain_info = array();
            $crons_model = array(
                "software_recurring_service" => "recurring_service",
                "software_service_notification" => "service_notification",
                "software_due_notification" => "due_notification",
            );
            if (!$non_logged_user){
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }

            if (isset($_REQUEST['type']) and isset($_REQUEST['value'])){
                $type = $_REQUEST['type'];
                $value = $_REQUEST['value'];

                $before_image_delete_path = "";
                /// if any other case
                if ($type == "software_pos_print_logo"){
                    $before_image = $_REQUEST['before_image'];
                    $image_file_name = "";
                    if(isset($_FILES['image']['name']) and  !empty($_FILES['image']['name'])){
                        $upload_nid = $common->image_uploader("image","Pos print logo");
                        if ($upload_nid['status']){
                            $upload_data = $upload_nid['upload_data'];
                            $image_file_name = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $image_file_name = $before_image;
                    }
                    $value = array(
                        "logo_switch" => $value,
                        "image" => $image_file_name
                    );
                    $value = json_encode($value);

                }
                /// save in main domain
                $customer_settings_model = array(
                    "software_recurring_service" => "recurring_service_switch",
                    "software_service_notification" => "service_notification_switch",
                    "software_due_notification" => "due_notification_switch",
                    "software_referral_bonus" => "referral_bonus",
                    "software_sms" => "sms",
                );
                $sub_domain = $common->sub_domain();
                $customer_settings = false;
                if (isset($_REQUEST['customer_settings'])){
                    if ($_REQUEST['customer_id']){
                        $customer_settings = true;
                    }
                }
                if ((isset($customer_settings_model[$type]) and $sub_domain) or $customer_settings){

                    $main_domain_common = $main_domain_retriever = null;
                    if ($sub_domain or $customer_settings){
                        if ($sub_domain){
                            $common->connection = $common->main_domain_connection;
                        }

                        $main_domain_common = $this->common;
                        $main_domain_retriever = $this->retriever;
                        if ($customer_settings){
                            $sub_domain_info = $main_domain_retriever->sub_domain_info_by_customer($_REQUEST['customer_id']);
                        }
                        else{
                            $sub_domain_info = $main_domain_retriever->sub_domain_info($sub_domain);
                        }

                        if (!$sub_domain_info){
                            $return_object['errors'][] = "Sub domain info not found";
                            return $return_object;
                        }
                        else{
                            $customer_id = $sub_domain_info['customer_id'];
                            try{
                                $last_update = new assign_last_update($type,"","","",$value,"settings",$customer_id,$common->connection);
                                if ($last_update->status){
                                    $return_object['status'] = 1;
                                    /// record for activities this task
                                    $activity = "change_".$type;
                                    // delete before files
                                    if ($before_image_delete_path){
                                        $delete = $common->file_deleter($before_image_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }

                                    try{
                                        $record = $common->add_activities($activity,$customer_id);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }

                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                            $common->connection = $original_connection;


                        }

                    }


                }
                else{
                    if ($type == "software_favicon" or $type == "software_logo"  or $type == "software_login_banner" or $type == "software_share_image" ){
                        $before_file = "";
                        if (isset($_REQUEST['before_file'])){
                            $before_file = $_REQUEST['before_file'];
                            /// first upload new file
                            if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                                $upload = $common->image_uploader("image","".$type);
                                if ($upload['status']){
                                    $upload_data = $upload['upload_data'];
                                    $value = $upload_data['file_path'];
                                    /// for change of visual front current file
                                    $return_object['file'] = $value;
                                    // don't delete share image. because this public post get an error without image
                                    if ($type != "software_share_image" and $type != "software_logo"){
                                        if ($before_file != "static/app/assets/img/default/heshablogo.png" and $before_file != "favicon.png" ){
                                            $delete_path = project_root.$before_file;
                                            if ($delete_path){
                                                $delete = $common->file_deleter($delete_path);
                                                if (!$delete){
                                                    $return_object['errors'][] = "Before image not deleted";
                                                }
                                            }
                                        }
                                    }

                                }
                            }
                            else{

                                if ($type != "software_share_image"){
                                    $return_object['errors'][] = "File empty";
                                }
                                else{
                                    $value = $before_file;
                                }

                            }

                        }
                        else{
                            $return_object['errors'][] = "Before file not found";
                        }
                    }

                    if (!$common->error_in_object($return_object)){
                        try{
                            $last_update = new assign_last_update($type,"","","",$value,"settings","",$common->connection);
                            if ($last_update->status){
                                $return_object['status'] = 1;
                                /// record for activities this task
                                $activity = "change_".$type;

                                // delete before files
                                if ($before_image_delete_path){
                                    $delete = $common->file_deleter($before_image_delete_path);
                                    if (!$delete){
                                        $return_object['errors'][] = "Before image not deleted";
                                    }
                                }

                                try{
                                    $record = $common->add_activities($activity,"");
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }

                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                }

                // if cron model is available then cron setup is continue
                if (isset($crons_model[$type])){
                    $cron_type = $crons_model[$type];
                    if ($value){
                        /// switch  on
                        $cron_add = $common->cron_add($cron_type,$customer_id);
                        if ($cron_add){
                            // if customer id is available then customer connection is on
                            if ($customer_id and $sub_domain_info){
                                if (!$sub_domain){
                                    $sub_domain_connection = $common->connection_by_sub_domain($sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password']);
                                    if (!$sub_domain_connection){
                                        $return_object['errors'][] = "Sub domain connection failed";
                                    }
                                    else{
                                        $common->connection = $sub_domain_connection;
                                    }
                                }

                            }
                            $current_date = date("Y-m-d");
                            // update recurring date available services
                            if ($cron_type == "recurring_service"){
                                /// check next recurring service from today
                                $sql = "left join documents on documents.id = services.document_row_id  
                                where services.recurring_date < :today and 
                                documents.active != :active and documents.type_option = :type_option";
                                $sql_data = array(
                                    ":today" => $current_date,
                                    ":active" => 2,
                                    ":type_option" => "recurring_service"
                                );
                                $columns = "start_date,document_row_id,days_of_period";
                                $get_data = $common->retriever("services",$columns,$sql,$sql_data,true);
                                if ($get_data){
                                    $update_entries = array();
                                    foreach ($get_data as $document){
                                        $document_row_id = $document['document_row_id'];
                                        $start_date = $document['start_date'];
                                        $days_of_period = $document['days_of_period'];
                                        $next_date = $common->next_recurring_date($start_date,$current_date,$days_of_period);
                                        $update_entries[] = array(
                                            ":recurring_date" => $next_date,
                                            ":document_row_id" => $document_row_id
                                        );

                                    }
                                    $update_sql = "recurring_date = :recurring_date where document_row_id = :document_row_id";
                                    try{
                                        $update = $common->modifier("services",$update_sql,$update_entries,true);
                                        if (!$update){
                                            $return_object['errors'][] = "Next recurring date not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                    if ($common->error_in_object($return_object)){
                                        $return_object['status'] = 0;
                                    }
                                }
                            }
                            // update notify date available unpaid services
                            elseif ($cron_type == "service_notification"){
                                /// check next service notification from today
                                $sql = "left join documents on documents.id = services.document_row_id  
                                where services.notify_date < :today and  documents.payment_status != :payment_status and 
                                documents.active != :active and documents.type_option = :type_option";
                                $sql_data = array(
                                    ":today" => $current_date,
                                    ":active" => 2,
                                    ":type_option" => "one_time_service",
                                    ":payment_status" => "paid",
                                );
                                $columns = "issue_date,document_row_id";
                                $get_data = $common->retriever("services",$columns,$sql,$sql_data,true);

                                if ($get_data){
                                    $update_entries = array();
                                    foreach ($get_data as $document){
                                        $document_row_id = $document['document_row_id'];
                                        $start_date = $document['issue_date'];
                                        $days_of_period = 7;
                                        $next_date = $this->common->next_recurring_date($start_date,$current_date,$days_of_period);
                                        $update_entries[] = array(
                                            ":notify_date" => $next_date,
                                            ":document_row_id" => $document_row_id
                                        );

                                    }

                                    $update_sql = "notify_date = :notify_date where document_row_id = :document_row_id";
                                    try{
                                        $update = $common->modifier("services",$update_sql,$update_entries,true);
                                        if (!$update){
                                            $return_object['errors'][] = "Next notify date not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                    if ($common->error_in_object($return_object)){
                                        $return_object['status'] = 0;
                                    }
                                }
                            }
                            elseif ($cron_type == "due_notification"){
                                /// check next due notification service from today
                                $sql = "left join documents on documents.id = invoice_bills.document_row_id  
                                where invoice_bills.notify_date < :today and  documents.payment_status != :payment_status and 
                                documents.active != :active and documents.type_option = :type_option";
                                $sql_data = array(
                                    ":today" => $current_date,
                                    ":active" => 2,
                                    ":type_option" => "cash_sale",
                                    ":payment_status" => "paid",
                                );
                                $columns = "due_date,document_row_id";
                                $get_data = $common->retriever("invoice_bills",$columns,$sql,$sql_data,true);

                                if ($get_data){
                                    $update_entries = array();
                                    foreach ($get_data as $document){
                                        $document_row_id = $document['document_row_id'];
                                        $start_date = $document['due_date'];
                                        $start_date = $this->common->next_time(1,0,0,"Y-m-d",$start_date);
                                        $days_of_period = 7;
                                        $next_date = "0000-00-00";
                                        if ($start_date <= $current_date){
                                            $next_date = $start_date;
                                        }
                                        else{
                                            $next_date = $common->next_recurring_date($start_date,$current_date,$days_of_period);
                                        }
                                        $update_entries[] = array(
                                            ":notify_date" => $next_date,
                                            ":document_row_id" => $document_row_id
                                        );

                                    }

                                    $update_sql = "notify_date = :notify_date where document_row_id = :document_row_id";
                                    try{
                                        $update = $common->modifier("services",$update_sql,$update_entries,true);
                                        if (!$update){
                                            $return_object['errors'][] = "Next notify date not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                    if ($common->error_in_object($return_object)){
                                        $return_object['status'] = 0;
                                    }
                                }
                            }

                            $common->connection = $original_connection;
                        }

                    }
                    else{
                        // switch off
                        $cron_delete = $common->cron_delete($cron_type,$customer_id);
                        if (!$cron_delete){
                            $return_object['status'] = 0;
                            $return_object['errors'][] = "Cron not delete";
                        }
                    }


                }


            }
            else{
                $return_object['errors'][] = "Data not found";
            }



            return $return_object;
        }
        function user_setting_update(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
//            require_once project_root."controllers/handler/security.php";
//            if ($common->error_in_object($return_object)){
//                return $return_object;
//            }

            if (isset($_REQUEST['type']) and isset($_REQUEST['value'])){
                $type = $_REQUEST['type'];
                $value = $_REQUEST['value'];
                $type_option = "controller";
                if (isset($_REQUEST['type_option'])){
                    $type_option = $_REQUEST['type_option'];
                }
                if (!$common->error_in_object($return_object)){
                    try{
                        $last_update = new assign_last_update($type,$type_option,"","",$value,"settings",$common->logged_user_id(),$common->connection);
                        if ($last_update->status){
                            $return_object['status'] = 1;

                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            else{
                $return_object['errors'][] = "Data not found";
            }



            return $return_object;
        }
        function balance_sheet_template_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $template = array();

            if (isset($_REQUEST['parents'])){
                $parents = $_REQUEST['parents'];
                foreach ($parents as $parent){
                    if (isset($_REQUEST[$parent."_childes"])){
                        $childes = $_REQUEST[$parent."_childes"];
                        foreach ($childes as $child){
                            if (isset($_REQUEST[$parent."_".$child."_account_ids"])){
                                $account_ids = $_REQUEST[$parent."_".$child."_account_ids"];
                                $template[] = array(
                                    "parent" => $parent,
                                    $child => $account_ids,
                                    "key" => $child
                                );
                            }
                        }
                    }

                }
            }
            $before_template = $this->retriever->balance_sheet_template();
            $before_template = $before_template['balance_sheet_template'];
            $new_template = array();

            foreach ($before_template as $field){

                $parent = $field['parent'];
                $keys = array_keys($field);
                $field_key = $keys[1];
                $filter_into_template = $common->filter_in_array($template,array(
                    "parent" => $parent,
                    "key" => $field_key
                ),false);

                if ($filter_into_template){
                    unset($filter_into_template['key']);
                    $new_template[] = $filter_into_template;
                }
                else{
                    $field[$field_key] = array();
                    $new_template[] = $field;
                }

            }

            $type = "software_balance_sheet_template";
            $value = json_encode($new_template);
            $type_option = "";

            if (!$common->error_in_object($return_object)){
                try{
                    $last_update = new assign_last_update($type,$type_option,"","",$value,"settings","",$common->connection);
                    if ($last_update->status){
                        $return_object['status'] = 1;

                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;
        }
        function store_account_template_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $template = array();

            if (isset($_REQUEST['parents'])){
                $parents = $_REQUEST['parents'];
                foreach ($parents as $parent){
                    if (isset($_REQUEST[$parent."_childes"])){
                        $childes = $_REQUEST[$parent."_childes"];
                        foreach ($childes as $child){
                            if (isset($_REQUEST[$parent."_".$child."_account_ids"])){
                                $account_ids = $_REQUEST[$parent."_".$child."_account_ids"];
                                $template[] = array(
                                    "parent" => $parent,
                                    $child => $account_ids,
                                    "key" => $child
                                );
                            }
                        }
                    }

                }
            }
            $before_template = $this->retriever->store_account_template();
            $before_template = $before_template['store_account_template'];
            $new_template = array();

            foreach ($before_template as $field){

                $parent = $field['parent'];
                $keys = array_keys($field);
                $field_key = $keys[1];
                $filter_into_template = $common->filter_in_array($template,array(
                    "parent" => $parent,
                    "key" => $field_key
                ),false);

                if ($filter_into_template){
                    unset($filter_into_template['key']);
                    $new_template[] = $filter_into_template;
                }
                else{
                    $field[$field_key] = array();
                    $new_template[] = $field;
                }

            }

            $type = "software_store_account_template";
            $value = json_encode($new_template);
            $type_option = "";

            if (!$common->error_in_object($return_object)){
                try{
                    $last_update = new assign_last_update($type,$type_option,"","",$value,"settings","",$common->connection);
                    if ($last_update->status){
                        $return_object['status'] = 1;

                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;
        }

        function cash_flow_template_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }

            $template = array();

            if (isset($_REQUEST['parents'])){
                $parents = $_REQUEST['parents'];
                foreach ($parents as $parent){
                    if (isset($_REQUEST[$parent."_childes"])){
                        $childes = $_REQUEST[$parent."_childes"];
                        foreach ($childes as $child){
                            if (isset($_REQUEST[$parent."_".$child."_account_ids"])){
                                $account_ids = $_REQUEST[$parent."_".$child."_account_ids"];
                                $template[] = array(
                                    "parent" => $parent,
                                    $child => $account_ids,
                                    "key" => $child,
                                );
                            }
                        }
                    }

                }
            }
            $before_template = $this->retriever->cash_flow_template();
            $before_template = $before_template['cash_flow_template'];
            $new_template = array();

            foreach ($before_template as $field){

                $parent = $field['parent'];
                $keys = array_keys($field);
                $field_key = $keys[1];
                $filter_into_template = $common->filter_in_array($template,array(
                    "parent" => $parent,
                    "key" => $field_key
                ),false);

                if ($filter_into_template){
                    unset($filter_into_template['key']);
                    $new_template[] = $filter_into_template;
                }
                else{
                    $field[$field_key] = array();
                    $new_template[] = $field;
                }

            }

            $type = "software_cash_flow_template";
            $value = json_encode($new_template);
            $type_option = "";

            if (!$common->error_in_object($return_object)){
                try{
                    $last_update = new assign_last_update($type,$type_option,"","",$value,"settings","",$common->connection);
                    if ($last_update->status){
                        $return_object['status'] = 1;

                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;
        }
        function share_info_update()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $description = $_REQUEST['description'];
            $type = "software_share_description";
            $value = $description;
            $before_file = $_REQUEST['before_file'];
            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            // share image update
            $_REQUEST['type'] = "software_share_image";
            $_REQUEST['value'] = "";
            $image_update = $this->software_info_update();
            $return_object = array_merge($return_object,$image_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }

            return $return_object;
        }
        function update_about_seo()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $title = $_REQUEST['title'];
            $content = $_REQUEST['content'];
            $keywords = $_REQUEST['keywords'];
            $image_path = "";
            $before_image = $_REQUEST['before_image'];
            $image_upload = $this->common->image_uploader("image","about page seo");
            if ($image_upload['status']){
                $upload_data = $image_upload['upload_data'];
                $image_path = $upload_data['file_path'];
            }
            if (!$image_path){
                $image_path = $before_image;
            }


            $type = "software_about_page_seo";
            $data = array(
                "title" => $title,
                "content" => $content,
                "keywords" => $keywords,
                "image" => $image_path
            );
            $value = json_encode($data);

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            if (!$this->common->error_in_object($return_object)){
                $description_update = $this->software_info_update();
                $return_object = array_merge($return_object,$description_update);
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        function update_about_banner_bg()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $image_path = "";
            $before_image = $_REQUEST['before_image'];
            $image_upload = $this->common->image_uploader("image","about page banner bg");
            if ($image_upload['status']){
                $upload_data = $image_upload['upload_data'];
                $image_path = $upload_data['file_path'];
            }

            $type = "software_about_page_banner_bg";
            $data = $image_path;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            if ($description_update['status']){
                $delete_path = project_root.$before_image;
                if ($delete_path){
                    $delete = $this->common->file_deleter($delete_path);
                    if (!$delete){
                        $return_object['errors'][] = "Before image not deleted";
                    }
                }
            }
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        function update_about_custom_price_logo()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $image_path = "";
            $before_image = $_REQUEST['before_image'];
            $image_upload = $this->common->image_uploader("image","about page custom price logo");
            if ($image_upload['status']){
                $upload_data = $image_upload['upload_data'];
                $image_path = $upload_data['file_path'];
            }

            $type = "software_about_page_custom_price_logo";
            $data = $image_path;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            if ($description_update['status']){
                $delete_path = project_root.$before_image;
                if ($delete_path){
                    $delete = $this->common->file_deleter($delete_path);
                    if (!$delete){
                        $return_object['errors'][] = "Before image not deleted";
                    }
                }
            }
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }

        function update_about_faq_image()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $image_path = "";
            $before_image = $_REQUEST['before_image'];
            $image_upload = $this->common->image_uploader("image","about page faq image");
            if ($image_upload['status']){
                $upload_data = $image_upload['upload_data'];
                $image_path = $upload_data['file_path'];
            }

            $type = "software_about_page_faq_image";
            $data = $image_path;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            if ($description_update['status']){
                $delete_path = project_root.$before_image;
                if ($delete_path){
                    $delete = $this->common->file_deleter($delete_path);
                    if (!$delete){
                        $return_object['errors'][] = "Before image not deleted";
                    }
                }
            }
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }

        function update_about_socials()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $facebook = $_REQUEST['facebook'];
            $twitter = $_REQUEST['twitter'];
            $linkedin = $_REQUEST['linkedin'];
            $youtube = $_REQUEST['youtube'];
            $type = "software_about_page_socials";
            $data = array(
                "facebook" => $facebook,
                "twitter" => $twitter,
                "linkedin" => $linkedin,
                "youtube" => $youtube,
            );
            $value = json_encode($data);

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            if (!$this->common->error_in_object($return_object)){
                $description_update = $this->software_info_update();
                $return_object = array_merge($return_object,$description_update);
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        function update_about_footer_links()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $link_1_name = $_REQUEST['link_1_name'];
            $link_1_link = $_REQUEST['link_1_link'];

            $link_2_name = $_REQUEST['link_2_name'];
            $link_2_link = $_REQUEST['link_2_link'];

            $link_3_name = $_REQUEST['link_3_name'];
            $link_3_link = $_REQUEST['link_3_link'];

            $link_4_name = $_REQUEST['link_4_name'];
            $link_4_link = $_REQUEST['link_4_link'];


            $type = "software_about_page_footer_links";
            $data = array(
                "link_1" => array(
                    "name" => $link_1_name,
                    "link" => $link_1_link
                ),
                "link_2" => array(
                    "name" => $link_2_name,
                    "link" => $link_2_link
                ),
                "link_3" => array(
                    "name" => $link_3_name,
                    "link" => $link_3_link
                ),
                "link_4" => array(
                    "name" => $link_4_name,
                    "link" => $link_4_link
                ),

            );
            $value = json_encode($data);

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            if (!$this->common->error_in_object($return_object)){
                $description_update = $this->software_info_update();
                $return_object = array_merge($return_object,$description_update);
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }

        function update_about_rsc()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $first_line = $_REQUEST['first_line'];
            $second_line = $_REQUEST['second_line'];
            $third_line = $_REQUEST['third_line'];
            $third_line_icon = $_REQUEST['third_line_icon'];
            $third_line_icon_title = $_REQUEST['third_line_icon_title'];
            $fourth_line = $_REQUEST['fourth_line'];
            $video_title = $_REQUEST['video_title'];
            $video_link = $_REQUEST['video_link'];


            $type = "software_about_page_rsc";
            $data = array(
                "first_line" => $first_line,
                "second_line" => $second_line,
                "third_line" => $third_line,
                "third_line_icon" => $third_line_icon,
                "third_line_icon_title" => $third_line_icon_title,
                "fourth_line" => $fourth_line,
                "video_title" => $video_title,
                "video_link" => $video_link
            );
            $value = json_encode($data);

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }

        function update_about_attention()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $big_size = $_REQUEST['big_size'];
            $small_size = $_REQUEST['small_size'];


            $type = "software_about_page_attention";
            $data = array(
                "big_size" => $big_size,
                "small_size" => $small_size
            );
            $value = json_encode($data);

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        function update_about_form_heading()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $message = $_REQUEST['heading'];


            $type = "software_about_page_form_heading";
            $data = $message;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        function update_about_price_plan_heading()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $message = $_REQUEST['heading'];


            $type = "software_about_page_price_plan_heading";
            $data = $message;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }
        
        function update_about_script()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $script = $_REQUEST['script'];


            $type = "software_about_page_script";
            $data = $script;
            $value = $data;

            // description update
            $_REQUEST['type'] = $type;
            $_REQUEST['value'] = $value;
            $description_update = $this->software_info_update();
            $return_object = array_merge($return_object,$description_update);

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['data'] = $data;
            }

            return $return_object;
        }

        function new_password(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->new_password_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $original_connection = $this->common->connection;
                if (isset($_SESSION['confirmation'])){
                    $confirmation_info = $_SESSION['confirmation'];
                    $user_id = $confirmation_info['user_id'];
                    $repeat_password = $_REQUEST['repeat_password'];
                    $new_password = $_REQUEST['new_password'];
                    if ($new_password != $repeat_password){
                        $return_object['messages'][] = "Password not matched";
                    }
                    else{
                        $md5_password = md5($new_password);
                        $sql = "password=:password where user_id = :user_id";
                        $sql_data = array(
                            ":password" => $md5_password,
                            ":user_id" => $user_id
                        );

                        try{
                            $update = $this->common->modifier("controllers",$sql,$sql_data);
                            if ($update){
                                $return_object['status'] = 1;
                                unset($_SESSION['confirmation']);
                                if ($this->common->is_main_domain()){
                                    $user_info = $this->retriever->simple_controller_info($user_id);
                                    if ($user_info){
                                        // is this user from sub domain
                                        if ($user_info['sub_domain']){
                                            $sub_domain = $user_info['sub_domain'];
                                            $mobile = $user_info['mobile'];
                                            $common = $this->common;
                                            $retriever = $this->retriever;
                                            $sub_domain_info = $retriever->sub_domain_info($sub_domain);
                                            if ($sub_domain_info){
                                                $sub_domain_connection = $this->common->connection_by_sub_domain($sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password']);
                                                if (!$sub_domain_connection){
                                                    $return_object['errors'][] = "Sub domain connection failed";
                                                }
                                                else{
                                                    $common->connection = $sub_domain_connection;
                                                }
                                                $sub_domain_user = $retriever->simple_controller_info_by_mobile($mobile);
                                                if ($sub_domain_user){
                                                    $user_id = $sub_domain_user['user_id'];
                                                    $sql_data[':user_id'] = $user_id;
                                                    try {
                                                        $update = $this->common->modifier("controllers", $sql, $sql_data);
                                                        if (!$update){
                                                            $return_object['errors'][] = "Info not update in sub domain";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }
                                                $common->connection = $original_connection;
                                            }


                                        }
                                    }
                                }

                            }
                            else{
                                $return_object['errors'][] = "Password recovery fail";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Update fail for ".$exception->getMessage();
                        }
                    }

                }
                else{
                    $return_object['messages'][] = "Token deleted";
                }
            }
            return $return_object;
        }

        function change_payment_request_status(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $receiver_available = true;
            $common = $this->common;
            if (!isset($_REQUEST['request_id'])){
                $return_object['errors'][] = "Request id undefined";
            }
            elseif (!isset($_REQUEST['activity'])){
                $return_object['errors'][] = "Activity undefined";
            }
            else{
                $request_id = $_REQUEST['request_id'];
                $activity = $_REQUEST['activity'];

                // get request document type option
                $document_sql = "left join documents on documents.id = payment_requests.document_row_id 
                            where payment_requests.id = :request_row_id";
                $document_sql_data = array(
                    ":request_row_id" => $request_id
                );
                $document_sub_type = "";
                $document_type = "";
                $document_row_id = "";
                $document_columns = "documents.type_option,documents.type,documents.id";
                $document_info = $common->retriever("payment_requests",$document_columns,$document_sql,$document_sql_data);
                if ($document_info){
                    $document_sub_type = $document_info['type_option'];
                    $document_type = $document_info['type'];
                    $document_row_id = $document_info['id'];
                }
                else{
                    $return_object['errors'][] = "Document type option not found for request status change";
                    return $return_object;
                }
                /// get request info
                $sql = "left join invoice_bills on invoice_bills.document_row_id=payment_requests.document_row_id 
                             where payment_requests.id=:id";
                $sql_data = array(
                    ":id" => $request_id
                );
                $document_table_name = "invoice_bills";
                $columns = "payment_requests.*,invoice_bills.receiver_id";
                if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                    $sql = "left join invoice_bills on invoice_bill_returns.document_row_id_of = invoice_bills.document_row_id 
                            where invoice_bill_returns.document_row_id=:document_row_id";
                    $columns = "payment_requests.*,invoice_bills.receiver_id";
                    $document_table_name = "invoice_bill_returns";
                }
                elseif ($document_sub_type == "distributed_bill"){
                    $sql = "left join distribute_bills on distribute_bills.document_row_id=payment_requests.document_row_id 
                                where payment_requests.id=:id";
                    $columns = "payment_requests.*,distribute_bills.receiver_id";
                    $document_table_name = "distribute_bills";
                }
                elseif ($document_sub_type == "transferred_bill"){
                    $sql = "left join transfer_bills on transfer_bills.document_row_id=payment_requests.document_row_id 
                                where payment_requests.id=:id";
                    $columns = "payment_requests.*,transfer_bills.receiver_id";
                    $document_table_name = "transfer_bills";
                }
                elseif ($document_type == "receipt"){
                    $sql = "left join receipts on receipts.document_row_id=payment_requests.document_row_id 
                                where payment_requests.id=:id";
                    $columns = "payment_requests.*,receipts.receiver_id";
                    $document_table_name = "receipts";
                }
                elseif ($document_type == "service"){
                    $sql = "left join services on services.document_row_id=payment_requests.document_row_id 
                                where payment_requests.id=:id";
                    $columns = "payment_requests.*,services.receiver_id";
                    $document_table_name = "services";
                }
                elseif ($document_type == "sms"){
                    $document_table_name = "sms_recharges";
                    $sql = "left join sms_recharges on sms_recharges.document_row_id=payment_requests.document_row_id 
                                where payment_requests.id=:id";
                    $columns = "payment_requests.*,sms_recharges.receiver_id";
                }

                $request_info = $common->retriever("payment_requests",$columns,$sql,$sql_data);
                $document_row_id = "";
                if (isset($request_info['document_row_id'])){
                    $document_row_id = $request_info['document_row_id'];
                }

                if ($activity == 1){
                    if ($request_info){
                        $amount = $request_info['amount'];
                        $bank_id = $request_info['bank_id'];
                        // check balance available for bill
                        $document_type_option = $document_sub_type;
                        if ($document_type_option == "cash_bill" or $document_type_option == "sale_return" or
                            $document_type_option == "distributed_bill" or $document_type_option == "transferred_bill" or
                            $document_type_option == "payment"){
                            if (!$common->is_bank_balance_available($amount,$bank_id)){
                                $bank_info = $this->retriever->bank_cash_info($bank_id);
                                $bank_balance = $bank_info['balance'];
                                $return_object['errors'][] = "Amount not more than ".$bank_balance;
                                return $return_object;
                            }
                        }

                        try{
                            $model = array(
                                "amount" => $request_info['amount'],
                                "receiver_id" => $request_info['receiver_id'],
                                "request_row_id" => $request_id,
                                "document_of" => $request_info['document_row_id'],
                                "document_sub_type" => $document_sub_type,
                                "document_type" => $document_type,
                                "receiver_available" => $receiver_available
                            );
                            $payment = $common->payment_assign($model);
                            if (!$payment){
                                $return_object['errors'][] = "Payment assign failed";
                            }
                            else{
                                /// assign this activity
                                try{
                                    $assign_activity = $common->add_activities("accept_bank_reconciliation",$request_id);
                                    if (!$assign_activity){
                                        $return_object['errors'][] = "Activity not saved";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }

                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Request info empty";
                    }
                }
                else{
                    /// assign this activity
                    try{
                        $assign_activity = $common->add_activities("cancel_bank_reconciliation",$request_id);
                        if (!$assign_activity){
                            $return_object['errors'][] = "Activity not saved";
                        }
                        else{
                            /// deactive bank reconciliation
                            $reconciliation_sql = "bank_reconciliation = :status where document_row_id = :document_row_id";
                            $reconciliation_sql_data = array(
                                ":status" => 0,
                                ":document_row_id" => $document_row_id
                            );
                            try{
                                $reconciliation_update = $common->modifier($document_table_name,$reconciliation_sql,$reconciliation_sql_data);
                                if (!$reconciliation_update){
                                    $return_object['errors'][] = "Reconciliation update failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

                try{
                    $update_sql = "active=:active where id=:id";
                    $update_sql_data = array(
                        ":active" => $activity,
                        ":id" => $request_id
                    );

                    $update = $common->modifier("payment_requests",$update_sql,$update_sql_data);
                    if (!$update){
                        $return_object['errors'][] = "Payment request not update";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

                $software_info = $this->retriever->software_info();
                if ($software_info['offline']['active']) {
                    //// get invoice data for offline save
                    $invoice_bill_data_for_offline = $this->other->invoice_bill_data_for_offline($document_row_id);
                    $return_object = array_merge($return_object, $invoice_bill_data_for_offline);
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function change_appointment_request_status(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $receiver_available = true;
            $common = $this->common;
            if (!isset($_REQUEST['request_id'])){
                $return_object['errors'][] = "Request id undefined";
            }
            elseif (!isset($_REQUEST['activity'])){
                $return_object['errors'][] = "Activity undefined";
            }
            else{
                $request_id = $_REQUEST['request_id'];
                $activity = $_REQUEST['activity'];

                try{
                    $update_sql = "active=:active where id=:id";
                    $update_sql_data = array(
                        ":active" => $activity,
                        ":id" => $request_id
                    );

                    $update = $common->modifier("appointments",$update_sql,$update_sql_data);
                    if (!$update){
                        $return_object['errors'][] = "Appointment request not update";
                    }
                    else{
                        $activity_name = "cancel_appointment";
                        if ($activity == 1){
                            $activity = "done_appointment";
                        }
                        $assign_activity = $common->add_activities($activity_name,$request_id);
                        if (!$assign_activity){
                            $return_object['errors'][] = "Activity not saved";
                        }
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function edit_item_unit(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $validation = $this->validator->unit_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                if ($data){
                    $sql = "unit_name=:unit_name,unit_amount=:unit_amount where id=:unit_id";
                    try{
                        $update = $this->common->modifier("item_units",$sql,$data);
                        if ($update){
                            $unit_info = $this->retriever->unit_info($data[":unit_id"]);
                            $return_object['data'] = $unit_info;
                            $return_object['status'] = 1;

                            $software_info = $this->retriever->software_info();
                            if ($software_info['offline']['active']){
                                //// get item uni data for offline save
                                $item_unit_data_for_offline = $this->other->item_unit_data_for_offline($data[":unit_id"]);
                                $return_object = array_merge($return_object,$item_unit_data_for_offline);
                            }

                        }
                        else{
                            $return_object['errors'][] = "Unit data update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Unit data empty";
                }
            }
            return $return_object;
        }

        function default_courier($id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $sql = "default_courier = :off";
            try{
                $update = $this->common->modifier("couriers",$sql,array(
                    ":off" => 0
                ));
                if ($update){
                    $sql = "default_courier = :on where id = :id";
                    $update = $this->common->modifier("couriers",$sql,array(
                        ":on" => 1,
                        ":id" => $id
                    ));
                    if (!$update){
                        $return_object['errors'][] = "Default courier switch of failed";
                    }
                    else{
                        $return_object['status'] = 1;
                    }
                }
                else{
                    $return_object['errors'][] = "Default courier update failed";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function edit_item_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $validation = $this->validator->item_category_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                if ($data){
                    $sql = "name=:category_name,icon=:icon where id=:id";
                    try{
                        $update = $this->common->modifier("categories",$sql,$data);
                        if ($update){
                            $return_object['status']=1;
                            $return_object['data'] = array(
                                "title" => $data[':category_name'].' <i class="material-icons edit" data-id="'.$data[':id'].'" data-uk-tooltip="" title="Edit">create</i>'.' <i class="material-icons delete" data-id="'.$data[':id'].'" data-uk-tooltip="" title="Delete">delete_forever</i>',
                                "key" => $data[':id'],
                                "icon" => $data[':icon'],
                            );
                        }
                        else{
                            $return_object['errors'][] = "Unit data update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Unit data empty";
                }
            }
            return $return_object;
        }


        function update_preview_unit(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $validation = $this->validator->preview_unit_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                if ($data){
                    $sql = "preview_unit_id=:preview_unit_id where item_id=:item_id";
                    try{
                        $update = $this->common->modifier("items",$sql,$data);
                        if ($update){
                            $return_object['status'] = 1;
                            $software_info = $this->retriever->software_info();
                            if ($software_info['offline']['active']) {
                                //// get item data for offline save
                                $item_data_for_offline = $this->other->item_data_for_offline($data[':item_id']);
                                $return_object = array_merge($return_object, $item_data_for_offline);
                            }
                        }
                        else{
                            $return_object['errors'][] = "Preview unit update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Preview unit data empty";
                }
            }
            return $return_object;
        }
        function edit_branch(){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $branch_id = $_REQUEST['branch_id'];
            $before_member_id = $_REQUEST['member_id'];
            $before_logo = $_REQUEST['before_logo'];
            $before_banner = $_REQUEST['before_banner'];
            $before_logo_delete_path = "";
            $before_banner_delete_path = "";

//            print_r($before_banner);
            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $controller_type = $common->id_type_name($branch_id);
            /// define some variable
            $id_maker = $member_id_maker = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->branch_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Controller data not set";
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    $before_branch_info = $common->retriever("branches","*","where branch_id = :branch_id",array(
                        ":branch_id" => $branch_id
                    ));

                    //upload banner image
                    $banner_file_name = "";
                    if(isset($_FILES['banner']['name']) and  !empty($_FILES['banner']['name'])){
                        $upload_banner = $common->image_uploader("banner","branch banner");
                        if ($upload_banner['status']){
                            $upload_data = $upload_banner['upload_data'];
                            $banner_file_name = $upload_data['file_path'];
                            $before_banner_delete_path = project_root.$before_banner;
                        }
                    }else{
                        $banner_file_name = $before_banner;
                    }

                    //upload logo image
                    $logo_file_name = "";
                    if (isset($_FILES['logo']['name']) and !empty($_FILES['logo']['name'])){
                        $upload_logo_image = $common->image_uploader("logo","Branch logo");
                        if ($upload_logo_image['status']){
                            $upload_data = $upload_logo_image['upload_data'];
                            $logo_file_name = $upload_data['file_path'];
                            $before_logo_delete_path = project_root.$before_logo;
                        }
                    }
                    else{
                        $logo_file_name = $before_logo;
                    }


                    $sql = "name=:name,contact_number=:contact_number,country=:country,post_code=:post_code,
                    email=:email,web_address=:web_address,address=:address,since=:since,number_of_employee=:number_of_employee,
                    banner=:banner,logo=:logo,active=:active,incharge_person=:incharge_person 
                    ";
                    if (isset($_REQUEST['commission'])){
                        $commission = $_REQUEST['commission'];
                        if (!$commission){
                            $commission = 0;
                        }
                        $sql .= ",commission = :commission";
                        $data[':commission'] = $commission;
                    }
                    $sql .= " where branch_id=:branch_id";

                    $data[':banner'] = $banner_file_name;
                    $data[':logo'] = $logo_file_name;
                    $data[":branch_id"] = $branch_id;
                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("branches",$sql,$data);
                                if ($send){
                                    // delete before files
                                    if ($before_logo_delete_path){
                                        $delete = $common->file_deleter($before_logo_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }
                                    if ($before_banner_delete_path){
                                        $delete = $common->file_deleter($before_banner_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before banner not deleted";
                                        }
                                    }


                                    
                                    $return_object['member_id'] = $before_member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;

                                    /// service time entry
                                    $before_times = $common->retriever("branch_service_times","*","where user_id = :user_id and branch_id = :branch_id",array(
                                        ":user_id" => $logged_user_id,
                                        ":branch_id" => $branch_id
                                    ),true);
                                    $deactivate_before_times = $common->modifier("branch_service_times","active=:active where branch_id = :branch_id and user_id = :user_id",array(
                                        ":user_id" => $logged_user_id,
                                        ":branch_id" => $branch_id,
                                        ":active" => 2
                                    ));
                                    $new_time_entries = array();
                                    $update_time_entries = array();
                                    if (isset($_REQUEST['start_time'])){
                                        $time = $common->custom_time();
                                        foreach ($_REQUEST['start_time'] as $index => $start_time){
                                            $end_time = $_REQUEST['end_time'][$index];
                                            $start_date_time = "0000-00-00 ".$start_time.":00";
                                            $end_date_time = "0000-00-00 ".$end_time.":00";
                                            $filter = $common->filter_in_array($before_times,array(
                                                "start_time" => $start_date_time,
                                                "end_time" => $end_date_time
                                            ),false);
                                            if ($filter){
                                                $update_time_entries[] = array(
                                                    ":start_time" => $start_date_time,
                                                    ":end_time" => $end_date_time,
                                                    ":branch_id" => $branch_id,
                                                    ":user_id" => $logged_user_id,
                                                    ":active" => 1
                                                );
                                            }
                                            else{
                                                $new_time_entries[] = array(
                                                    ":start_time" => $start_date_time,
                                                    ":end_time" => $end_date_time,
                                                    ":branch_id" => $branch_id,
                                                    ":user_id" => $logged_user_id,
                                                    ":active" => 1,
                                                    ":time" => $time,
                                                );
                                            }

                                        }

                                        if ($new_time_entries){
                                            $columns = "user_id,branch_id,start_time,end_time,active,time";
                                            $values = ":user_id,:branch_id,:start_time,:end_time,:active,:time";
                                            $send = $common->creator("branch_service_times",$columns,$values,$new_time_entries,true);
                                            if (!$send){
                                                $return_object['errors'][] = "Service time new data send failed";
                                            }
                                        }
                                        if ($update_time_entries){
                                            $sql = "active = :active where user_id=:user_id and branch_id=:branch_id and start_time=:start_time and end_time=:end_time ";
                                            $send = $common->modifier("branch_service_times",$sql,$update_time_entries,true);
                                            if (!$send){
                                                $return_object['errors'][] = "Service time update data send failed";
                                            }
                                        }

                                    }

                                    $software_info = $this->retriever->software_info();
                                    if ($software_info['offline']['active']) {
                                        //// get item data for offline save
                                        $branch_data_for_offline = $this->other->branch_data_for_offline($branch_id);
                                        $return_object = array_merge($return_object, $branch_data_for_offline);
                                    }

                                    /// record for activities this task
                                    $activity_type = "edit_branch";

                                    try{
                                        $activity_description = "";
                                        if ($before_branch_info){
                                            $activity_description = $common->before_current_template_generator(array(
                                                "name" => array($before_branch_info['name'],$data[':name']),
                                            ));
                                        }

                                        $record = $common->add_activities($activity_type,$branch_id,$activity_description);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Controller data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            return $return_object;
        }
        function edit_show_room(){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $show_room_id = $_REQUEST['show_room_id'];
            $before_member_id = $_REQUEST['member_id'];
            $before_logo = $_REQUEST['before_logo'];
            $before_banner = $_REQUEST['before_banner'];
            $before_logo_delete_path = "";
            $before_banner_delete_path = "";

//            print_r($before_banner);
            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $controller_type = $common->id_type_name($show_room_id);
            /// define some variable
            $id_maker = $member_id_maker = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->show_room_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Controller data not set";
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    $before_show_room = $common->retriever("show_rooms","*","where show_room_id = :show_room_id",array(
                        ":show_room_id" => $show_room_id
                    ));
                    //upload banner image
                    $banner_file_name = "";
                    if(isset($_FILES['banner']['name']) and  !empty($_FILES['banner']['name'])){
                        $upload_banner = $common->image_uploader("banner","show_room banner");
                        if ($upload_banner['status']){
                            $upload_data = $upload_banner['upload_data'];
                            $banner_file_name = $upload_data['file_path'];
                            $before_banner_delete_path = project_root.$before_banner;
                        }
                    }else{
                        $banner_file_name = $before_banner;
                    }

                    //upload logo image
                    $logo_file_name = "";
                    if (isset($_FILES['logo']['name']) and !empty($_FILES['logo']['name'])){
                        $upload_logo_image = $common->image_uploader("logo","show_room logo");
                        if ($upload_logo_image['status']){
                            $upload_data = $upload_logo_image['upload_data'];
                            $logo_file_name = $upload_data['file_path'];
                            $before_logo_delete_path = project_root.$before_logo;
                        }
                    }
                    else{
                        $logo_file_name = $before_logo;
                    }


                    $sql = "name=:name,contact_number=:contact_number,country=:country,post_code=:post_code,
                    email=:email,web_address=:web_address,address=:address,since=:since,number_of_employee=:number_of_employee,
                    banner=:banner,logo=:logo,active=:active 
                    where show_room_id=:show_room_id";

                    $data[':banner'] = $banner_file_name;
                    $data[':logo'] = $logo_file_name;
                    $data[":show_room_id"] = $show_room_id;
                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("show_rooms",$sql,$data);
                                if ($send){
                                    $time = $common->custom_time();
                                    $sales_persons = $_REQUEST['sales_person'];
                                    $before_persons = $this->common->retriever("show_room_users","*","where show_room_id = :show_room_id",array(
                                        ":show_room_id" => $show_room_id
                                    ),true);
                                    $new_entries = array();

                                    foreach ($sales_persons as $person_id){
                                        $check = $common->filter_in_array($before_persons,array(
                                            "user_id" => $person_id
                                        ),false);
                                        if (!$check){
                                            $new_entries[] = array(
                                                ":show_room_id" => $show_room_id,
                                                ":user_id" => $person_id,
                                                ":time" => $time,
                                                ":active" => 1
                                            );
                                        }

                                    }

                                    if ($new_entries){
                                        $sales_persons_columns = "show_room_id,user_id,active,time";
                                        $sales_persons_values = ":show_room_id,:user_id,:active,:time";
                                        try {
                                            $save = $common->creator("show_room_users",$sales_persons_columns,$sales_persons_values,$new_entries,true);
                                            if (!$save){
                                                $return_object['errors'][] = "Show room users data not saved";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }
                                    /// delete removed sales persons
                                    try {
                                        $join_sales_persons = $common->sql_in_maker($sales_persons);
                                        $delete_sales_persons = $common->deleter("show_room_users","where user_id not in($join_sales_persons) and show_room_id = :show_room_id",array(
                                            ":show_room_id" => $show_room_id
                                        ));
                                        if (!$delete_sales_persons){
                                            $return_object['errors'][] = "Untagged sales person failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }

                                    // delete before files
                                    if ($before_logo_delete_path){
                                        $delete = $common->file_deleter($before_logo_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }
                                    if ($before_banner_delete_path){
                                        $delete = $common->file_deleter($before_banner_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before banner not deleted";
                                        }
                                    }



                                    $return_object['member_id'] = $before_member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;

                                    $software_info = $this->retriever->software_info();
                                    if ($software_info['offline']['active']) {
                                        //// get item data for offline save
                                        $show_room_data_for_offline = $this->other->show_room_data_for_offline($show_room_id);
                                        $return_object = array_merge($return_object, $show_room_data_for_offline);
                                    }

                                    /// record for activities this task
                                    $activity_type = "edit_show_room";

                                    try{
                                        $activity_description = "";
                                        if ($before_show_room){
                                            $activity_description = $common->before_current_template_generator(array(
                                                "name" => array($before_show_room['name'],$data[':name']),
                                            ));
                                        }

                                        $record = $common->add_activities($activity_type,$show_room_id,$activity_description);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Controller data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            return $return_object;
        }
        function withdrawal_honor(){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";

            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $validation = $this->validator->store_withdrawal_honor_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $withdrawal_id = $_REQUEST['withdrawal_id'];
                $withdrawal_info = $common->retriever("withdrawals","*","where id = :id and active != :delete",array(
                    ":id" => $withdrawal_id,
                    ":delete" => 2
                ));

                if ($withdrawal_info){
                    if ($withdrawal_info['active'] == 3){
                        $return_object['messages'][] = "Its already canceled";
                    }
                    elseif ($withdrawal_info['active'] == 1){
                        $return_object['messages'][] = "Its already honored";
                    }
                    elseif ($withdrawal_info['active'] == 0){
                        $withdrawal_sub_type = "payment";
                        $_REQUEST['issue_date'] = date("Y-m-d");
                        $_REQUEST['receiver_id'] = $withdrawal_info['user_id'];
                        $_REQUEST['branch_id'] = $common->logged_branch_id();

                        $amount = $withdrawal_info['amount'];
                        if (!$common->is_bank_balance_available($amount,$_REQUEST['bank_id'])){
                            $bank_info = $this->retriever->bank_cash_info($_REQUEST['bank_id']);
                            $bank_balance = $bank_info['balance'];
                            $return_object['errors'][] = "Insufficient balance and not more than ".$bank_balance;
                            return $return_object;
                        }

                        $_REQUEST['amount'] = array();
                        $_REQUEST['source'][] = "";
                        $_REQUEST['category_name'][] = "Withdrawal";
                        $account_id = 0;
                        if ($common->id_type_name($withdrawal_info['user_id']) == "vendor"){
                            $account_id = $this->retriever->vendor_withdrawal_account_id();
                        }
                        elseif ($common->id_type_name($withdrawal_info['user_id']) == "worker"){
                            $account_id = $this->retriever->worker_withdrawal_account_id();
                        }
                        $_REQUEST['account_id'][] = $account_id;

                        $_REQUEST['amount'][] = $amount;

                        $_REQUEST['note'] = "vendor withdrawal";
                        $_REQUEST['document_type'] = "receipt";
                        $_REQUEST['document_sub_type'] = $withdrawal_sub_type;
                        $_REQUEST['user_balance_adjustment'] = 1;
                        $passed = new passed();
                        $receipt_generate = $passed->add_receipt();
                        if (!$receipt_generate['status']){
                            $receipt_errors = $receipt_generate['errors'];
                            $receipt_messages = $receipt_generate['messages'];
                            $return_object['errors'] = array_merge($return_object['errors'],$receipt_errors);
                            $return_object['messages'] = array_merge($return_object['messages'],$receipt_messages);
                        }
                        else{
                            $_REQUEST['amount'] = $amount;
                            $_REQUEST['document_row_id'] = $receipt_generate['data']['id'];
                            $payment = $passed->payment();
                            if (!$payment['status']){
                                $return_object = $common->merge_return_objects($return_object,$payment);
                            }
                        }

                        if (!$common->error_in_object($return_object)){
                            /// update status
                            try{
                                $update = $common->modifier("withdrawals","active = :active where id = :id",array(
                                    ":active" => 1,
                                    ":id" => $withdrawal_id
                                ));
                                if (!$update){
                                    $return_object['errors'][] = "Status not update";
                                }
                                else{
                                    $return_object['status'] = 1;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }


                        }

                    }


                }
            }
            return $return_object;
        }
        function vendor_withdrawal_cancel(){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";

            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $validation = $this->validator->store_withdrawal_cancel_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $withdrawal_id = $_REQUEST['withdrawal_id'];
                $withdrawal_info = $common->retriever("withdrawals","*","where id = :id and active != :delete",array(
                    ":id" => $withdrawal_id,
                    ":delete" => 2
                ));

                if ($withdrawal_info){
                    if ($withdrawal_info['active'] == 3){
                        $return_object['messages'][] = "Its already canceled";
                    }
                    elseif ($withdrawal_info['active'] == 1){
                        $return_object['messages'][] = "Its already honored";
                    }
                    elseif ($withdrawal_info['active'] == 0){
                        if (!$common->error_in_object($return_object)){
                            /// update status
                            try{
                                $update = $common->modifier("withdrawals","active = :active where id = :id",array(
                                    ":active" => 3,
                                    ":id" => $withdrawal_id
                                ));
                                if (!$update){
                                    $return_object['errors'][] = "Status not update";
                                }
                                else{
                                    $return_object['status'] = 1;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }


                        }

                    }


                }
            }
            return $return_object;
        }

        function edit_transport(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $transport_id = $_REQUEST['transport_id'];
            $before_member_id = $_REQUEST['member_id'];
            $before_image = $_REQUEST['before_image'];
            $before_image_delete_path = "";
            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $controller_type = $common->id_type_name($transport_id);
            /// define some variable
            $id_maker = $member_id_maker = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->transport_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Transport data not set";
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload image image
                    $image_file_name = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_image_image = $common->image_uploader("image","transport image");
                        if ($upload_image_image['status']){
                            $upload_data = $upload_image_image['upload_data'];
                            $image_file_name = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $image_file_name = $before_image;
                    }


                    $sql = "name=:name,number=:number,model=:model,driver=:driver,description=:description,image=:image,active=:active 
                    where transport_id=:transport_id";

                    $data[':image'] = $image_file_name;
                    $data[":transport_id"] = $transport_id;
                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("transports",$sql,$data);
                                if ($send){
                                    // delete before files
                                    if ($before_image_delete_path){
                                        $delete = $common->file_deleter($before_image_delete_path);
                                        if (!$delete){
                                            $return_object['errors'][] = "Before image not deleted";
                                        }
                                    }

                                    $return_object['member_id'] = $before_member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;
                                    /// record for activities this task
                                    $activity_type = "edit_transport";

                                    try{
                                        $record = $common->add_activities($activity_type,$transport_id);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Transport data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            return $return_object;
        }

        function remove_item_in_specification($row_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            require_once project_root."controllers/handler/security.php";
            $common = $this->common;
            if ($row_id){
                $remove_sql = "item_id=:item_id where id=:id";
                $remove_sql_data = array(
                    ":item_id" => null,
                    ":id" => $row_id
                );
                try{
                    $remove = $common->modifier("item_specifications",$remove_sql,$remove_sql_data);
                    if ($remove){
                        $return_object['status'] = 1;
                    }
                    else{
                        $return_object['errors'][] = "Item remove failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            else{
                $return_object['errors'][] = "Specification id empty";
            }



            return $return_object;
        }
        function edit_special_item(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $special_item_id = $_REQUEST['special_item_id'];
            $before_member_id = $_REQUEST['member_id'];
            $common = $this->common;
            $validation = $this->validator->special_item_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "special_item data not set";
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    $sql = "name=:name,units=:units 
                    where item_id=:special_item_id";
                    $data[":special_item_id"] = $special_item_id;
                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
//                                print_r($data);
                                $send = $common->modifier("special_items",$sql,$data);
                                if ($send){
                                    //// get before item specifications
                                    $before_specifications_sql = "where special_item_id = :special_item_id and active != :active";
                                    $before_specifications_sql_data = array(
                                        ":special_item_id" => $special_item_id,
                                        ":active" => 2
                                    );
                                    $before_specifications_columns = "*";
                                    $before_specifications = $common->retriever("item_specifications",$before_specifications_columns,$before_specifications_sql,$before_specifications_sql_data,true);

                                    /// get specifications and save
                                    $specification_entries = array();
                                    $update_specification_entries = array();
                                    $delete_specification_entries = array();
                                    if (isset($_REQUEST['specification'])){
                                        $item_ids = $_REQUEST['item_id'];
                                        $i = 0;
                                        foreach($_REQUEST['specification'] as $specification){
                                            $item_id = $item_ids[$i];
                                            $filter_keys = array(
                                                "name" => $specification
                                            );
                                            $filter = $common->filter_in_array($before_specifications,$filter_keys,false);
                                            if (!$filter){
                                                $specification_entries[] = array(
                                                    ":name" => $specification,
                                                    ":item_id" => $item_id,
                                                    ":special_item_id" => $special_item_id,
                                                    ":time" => $common->custom_time(),
                                                    ":active" => 1,
                                                );
                                            }
                                            else{
                                                $row_id = $filter['id'];
                                                $update_specification_entries[] = array(
                                                    ":id" => $row_id,
                                                    ":item_id" => $item_id
                                                );
                                            }

                                            $i++;
                                        }
                                        $j = 0;
                                        foreach ($before_specifications as $specification){
                                            $row_id = $specification['id'];
                                            $name = $specification['name'];
                                            $index_number = $common->index_number_in_list($_REQUEST['specification'],$name);
                                            if (!strlen($index_number)){
                                                $delete_specification_entries[] = array(
                                                    ":id" => $row_id,
                                                    ":active" => 2
                                                );
                                            }

                                        }


                                        if ($specification_entries){
                                            $specification_columns = "name,special_item_id,item_id,time,active";
                                            $specification_values = ":name,:special_item_id,:item_id,:time,:active";
                                            try{
                                                $send_specification = $common->creator("item_specifications",$specification_columns,$specification_values,$specification_entries,true);
                                                if(!$send_specification){
                                                    $return_object['errors'][] = "Specifications data save failed";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }
                                        }
                                        if ($update_specification_entries){
                                            $update_specification_sql = "item_id=:item_id where id=:id";

                                            try{
                                                $update_specification = $common->modifier("item_specifications",$update_specification_sql,$update_specification_entries,true);
                                                if(!$update_specification){
                                                    $return_object['errors'][] = "Specifications data update failed";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }
                                        }
                                        if ($delete_specification_entries){
                                            $delete_specification_sql = "active=:active where id=:id";

                                            try{
                                                $delete_specification = $common->modifier("item_specifications",$delete_specification_sql,$delete_specification_entries,true);
                                                if(!$delete_specification){
                                                    $return_object['errors'][] = "Specifications data delete failed";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }
                                        }


                                    }



                                    $return_object['member_id'] = $before_member_id;
                                    $return_object['messages'][] = "Data successfully updated.";
                                    $return_object['status'] = 1;
                                    /// record for activities this task
                                    $activity_type = "edit_special_item";

                                    try{
                                        $record = $common->add_activities($activity_type,$special_item_id);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "special_item data update fail of ".$controller_type;
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "User Data empty";
                        }
                    }

                }

            }
            return $return_object;
        }
        function edit_courier_pricing_rule(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $rule_id = $_REQUEST['rule_id'];
            $common = $this->common;
            $validation = $this->validator->courier_pricing_rule_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                $rule_items = $validation['rule_items'];
                if (!$rule_items){
                    $return_object['errors'][] = "Rule item empty";
                }
                else{
                    try{
                        $data[":rule_id"] = $rule_id;
                        $sql = "name=:name where id=:rule_id";
                        $send = $common->modifier("courier_pricing_rules",$sql,$data);
                        if ($send){
                            //// get before rule items
                            $before_specifications_sql = "where rule_id = :rule_id and active != :active";
                            $before_specifications_sql_data = array(
                                ":rule_id" => $rule_id,
                                ":active" => 2
                            );
                            $before_specifications_columns = "*";
                            $before_specifications = $common->retriever("courier_pricing_rule_items",$before_specifications_columns,$before_specifications_sql,$before_specifications_sql_data,true);

                            /// get specifications and save
                            $specification_entries = array();
                            $update_specification_entries = array();
                            $delete_specification_entries = array();
                            if (isset($_REQUEST['unit'])){
                                $i = 0;
                                $time = $common->custom_time();
                                foreach($_REQUEST['unit'] as $unit){
                                    $rate = $_REQUEST['rate'][$i];
                                    $filter_keys = array(
                                        "unit" => $unit
                                    );
                                    $filter = $common->filter_in_array($before_specifications,$filter_keys,false);
                                    if (!$filter){
                                        $specification_entries[] = array(
                                            ":unit" => $unit,
                                            ":rate" => $rate,
                                            ":rule_id" => $rule_id,
                                            ":time" => $time,
                                            ":active" => 1,
                                        );
                                    }
                                    else{
                                        $row_id = $filter['id'];
                                        $update_specification_entries[] = array(
                                            ":id" => $row_id,
                                            ":unit" => $unit,
                                            ":rate" => $rate,
                                        );
                                    }

                                    $i++;
                                }
                                $j = 0;
                                foreach ($before_specifications as $specification){
                                    $row_id = $specification['id'];
                                    $unit = $specification['unit'];
                                    $index_number = $common->index_number_in_list($_REQUEST['unit'],$unit);
                                    if (!strlen($index_number)){
                                        $delete_specification_entries[] = array(
                                            ":id" => $row_id,
                                            ":active" => 2
                                        );
                                    }

                                }


                                if ($specification_entries){
                                    $specification_columns = "unit,rate,rule_id,time,active";
                                    $specification_values = ":unit,:rate,:rule_id,:time,:active";
                                    try{
                                        $send_specification = $common->creator("courier_pricing_rule_items",$specification_columns,$specification_values,$specification_entries,true);
                                        if(!$send_specification){
                                            $return_object['errors'][] = "Courier pricing rule items data save failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                if ($update_specification_entries){
                                    $update_specification_sql = "unit=:unit,rate=:rate where id=:id";

                                    try{
                                        $update_specification = $common->modifier("courier_pricing_rule_items",$update_specification_sql,$update_specification_entries,true);
                                        if(!$update_specification){
                                            $return_object['errors'][] = "Courier pricing rule items data update failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                if ($delete_specification_entries){
                                    $delete_specification_sql = "active=:active where id=:id";

                                    try{
                                        $delete_specification = $common->modifier("courier_pricing_rule_items",$delete_specification_sql,$delete_specification_entries,true);
                                        if(!$delete_specification){
                                            $return_object['errors'][] = "Courier pricing rule items data delete failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }


                            }



                            $return_object['rule_id'] = $rule_id;
                            $return_object['messages'][] = "Data successfully updated.";
                            $return_object['status'] = 1;
                            /// record for activities this task
                            $activity_type = "edit_courier_pricing_rule";

                            try{
                                $record = $common->add_activities($activity_type,$rule_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "courier pricing rule data update fail of ".$controller_type;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                    }
                }


            }
            return $return_object;
        }

        function edit_slider(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $slider_id = $_REQUEST['slider_id'];
            $common = $this->common;
            $validation = $this->validator->slider_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                try{
                    $data[":slider_id"] = $slider_id;
                    $sql = "name=:name,location=:location,active=:active where id=:slider_id";
                    $send = $common->modifier("sliders",$sql,$data);
                    if ($send){

                        $return_object['slider_id'] = $slider_id;
                        $return_object['messages'][] = "Data successfully updated.";
                        $return_object['status'] = 1;


                        //upload multiple image
                        $support_document_files = $this->common->multiple_image_uploader("image","slider");
                        if ($support_document_files['status']){
                            $upload_data = $support_document_files['upload_data'];
                            $support_images_entries = array();
                            $time = $this->common->custom_time();
                            $update_entries = array();

                            foreach ($upload_data as $file_info){
                                $index = $file_info['index'];
                                $caption = $_REQUEST['caption'][$index];
                                $link = $_REQUEST['link'][$index];
                                $image_id = $_REQUEST['image_id'][$index];
                                if ($image_id){
                                    $update_entries[] = array(
                                        ":id" => $image_id,
                                        ":caption" => $caption,
                                        ":link" => $link,
                                        ":image" => $file_info['file_path'],
                                    );
                                }
                                else{
                                    $support_images_entries[] = array(
                                        ":support_id" => $slider_id,
                                        ":caption" => $caption,
                                        ":link" => $link,
                                        ":time" => $time,
                                        ":active" => 1,
                                        ":image" => $file_info['file_path'],
                                    );
                                }

                            }
                            try {
                                $columns = "slider_id,caption,link,image,active,time";
                                $values = ":support_id,:caption,:link,:image,:active,:time";
                                $save_images = $this->common->creator("slider_images",$columns,$values,$support_images_entries,true);
                                if (!$save_images){
                                    $return_object['errors'][] = "Support images data not send";
                                }
                                $update_images = $this->common->modifier("slider_images","caption = :caption,link=:link,image=:image where id = :id",$update_entries,true);
                                if (!$update_images){
                                    $return_object['errors'][] = "Update data not send";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }

                        /// record for activities this task
                        $activity_type = "edit_slider";

                        try{
                            $record = $common->add_activities($activity_type,$slider_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Slider data update fail of ".$controller_type;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                }


            }
            return $return_object;
        }
        function content_sorting(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $common = $this->common;
            $validation = $this->validator->content_sorting_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                try{
                    $update_entries = array();
                    foreach ($_REQUEST['ids'] as $index => $id){
                        $update_entries[] = array(
                            ":id" => $id,
                            ":priority" => $_REQUEST['serials'][$index]
                        );
                    }
                    $sql = "priority = :priority where id=:id";
                    $send = $common->modifier($_REQUEST['table_name'],$sql,$update_entries,true);
                    if ($send){
                        $return_object['messages'][] = "Data successfully updated.";
                        $return_object['status'] = 1;
                    }
                    else{
                        $return_object['errors'][] = "Content sorting data update fail of ".$controller_type;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                }


            }
            return $return_object;
        }

        function edit_courier(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $courier_id = $_REQUEST['courier_id'];
            $common = $this->common;
            $validation = $this->validator->courier_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                $rule_items = $validation['items'];
                if (!$rule_items){
                    $return_object['errors'][] = "Area empty";
                }
                else{
                    try{
                        $data[":courier_id"] = $courier_id;
                        $sql = "name=:name,active=:active where id=:courier_id";
                        $send = $common->modifier("couriers",$sql,$data);
                        if ($send){
                            //// get before rule items
                            $before_specifications_sql = "where courier_id = :rule_id and active != :active";
                            $before_specifications_sql_data = array(
                                ":rule_id" => $courier_id,
                                ":active" => 2
                            );
                            $before_specifications_columns = "*";
                            $before_specifications = $common->retriever("courier_areas",$before_specifications_columns,$before_specifications_sql,$before_specifications_sql_data,true);

                            /// get specifications and save
                            $specification_entries = array();
                            $update_specification_entries = array();
                            $delete_specification_entries = array();
                            if (isset($_REQUEST['area'])){
                                $i = 0;
                                $time = $common->custom_time();
                                foreach($_REQUEST['area'] as $area){
                                    $rule = $_REQUEST['rule'][$i];
                                    $filter_keys = array(
                                        "area" => $area
                                    );
                                    $filter = $common->filter_in_array($before_specifications,$filter_keys,false);
                                    if (!$filter){
                                        $specification_entries[] = array(
                                            ":area" => $area,
                                            ":rule" => $rule,
                                            ":courier_id" => $courier_id,
                                            ":time" => $time,
                                            ":active" => 1,
                                        );
                                    }
                                    else{
                                        $row_id = $filter['id'];
                                        $update_specification_entries[] = array(
                                            ":id" => $row_id,
                                            ":area" => $area,
                                            ":rule" => $rule,
                                        );
                                    }

                                    $i++;
                                }
                                $j = 0;
                                foreach ($before_specifications as $specification){
                                    $row_id = $specification['id'];
                                    $area = $specification['area'];
                                    $index_number = $common->index_number_in_list($_REQUEST['area'],$area);
                                    if (!strlen($index_number)){
                                        $delete_specification_entries[] = array(
                                            ":id" => $row_id,
                                            ":active" => 2
                                        );
                                    }

                                }


                                if ($specification_entries){
                                    $specification_columns = "area,rule,courier_id,time,active";
                                    $specification_values = ":area,:rule,:courier_id,:time,:active";
                                    try{
                                        $send_specification = $common->creator("courier_areas",$specification_columns,$specification_values,$specification_entries,true);
                                        if(!$send_specification){
                                            $return_object['errors'][] = "Courier areas data save failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                if ($update_specification_entries){
                                    $update_specification_sql = "area=:area,rule=:rule where id=:id";

                                    try{
                                        $update_specification = $common->modifier("courier_areas",$update_specification_sql,$update_specification_entries,true);
                                        if(!$update_specification){
                                            $return_object['errors'][] = "Courier pricing rule items data update failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                if ($delete_specification_entries){
                                    $delete_specification_sql = "active=:active where id=:id";

                                    try{
                                        $delete_specification = $common->modifier("courier_areas",$delete_specification_sql,$delete_specification_entries,true);
                                        if(!$delete_specification){
                                            $return_object['errors'][] = "Courier areas data delete failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }


                            }



                            $return_object['courier_id'] = $courier_id;
                            $return_object['messages'][] = "Data successfully updated.";
                            $return_object['status'] = 1;
                            /// record for activities this task
                            $activity_type = "edit_courier";

                            try{
                                $record = $common->add_activities($activity_type,$courier_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "courier data update fail of ".$controller_type;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                    }
                }


            }
            return $return_object;
        }
        function edit_product_section(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $section_id = $_REQUEST['section_id'];
            $common = $this->common;
            $validation = $this->validator->product_section_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                try{
                    $data[":section_id"] = $section_id;
                    $sql = "name=:name,block_per_line = :block_per_line,layout_type=:layout_type,active=:active";
                    if (isset($_REQUEST['priority'])){
                        $priority = $_REQUEST['priority'];
                        if ($priority){
                            $sql .= ",priority=:priority";
                            $data[':priority'] = $priority;
                            $changeable_section_info = $common->retriever("product_sections","*","where priority = :priority and active != :delete",array(
                                ":priority" => $priority,
                                ":delete" => 2,
                            ));
                            $current_section_info = $this->retriever->product_section_info($section_id);
                            if ($changeable_section_info){
                                $update = $common->modifier("product_sections","priority = :priority where id = :id",array(
                                    ":priority" => $current_section_info['priority'],
                                    ":id" => $changeable_section_info['id']
                                ));
                                if(!$update){
                                    $return_object['errors'][] = "Priority update failed";
                                    return $return_object;
                                }
                            }
                        }
                    }
                    $sql .= " where id=:section_id";
                    $send = $common->modifier("product_sections",$sql,$data);
                    if ($send){

                        $return_object['section_id'] = $section_id;
                        $return_object['messages'][] = "Data successfully updated.";
                        $return_object['status'] = 1;
                        /// record for activities this task
                        $activity_type = "edit_product_section";

                        try{
                            $record = $common->add_activities($activity_type,$section_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "product section data update fail of ".$controller_type;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                }


            }
            return $return_object;
        }
        function edit_product_section_block(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            require_once project_root."controllers/handler/security.php";
            $block_id = $_REQUEST['block_id'];
            $before_image = $_REQUEST['before_image'];
            $before_image_delete_path = "";
            $common = $this->common;
            $validation = $this->validator->product_section_block_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                try{
                    $data[":block_id"] = $block_id;
                    $sql = "name=:name,block_type=:block_type,image=:image,description=:description,link=:link,active=:active,additional=:additional,start_time=:start_time,end_time=:end_time";
                    if (isset($_REQUEST['priority'])){
                        $priority = $_REQUEST['priority'];
                        if ($priority){
                            $sql .= ",priority=:priority";
                            $data[':priority'] = $priority;

                            $current_section_block_info = $this->retriever->product_section_block_info($block_id);
                            if ($current_section_block_info){
                                $changeable_section_block_info = $common->retriever("product_section_blocks","*","where priority = :priority and active != :delete and section_id = :section_id",array(
                                    ":priority" => $priority,
                                    ":delete" => 2,
                                    ":section_id" => $current_section_block_info['section_id'],
                                ));

                                if ($changeable_section_block_info){
                                    $update = $common->modifier("product_section_blocks","priority = :priority where id = :id",array(
                                        ":priority" => $current_section_block_info['priority'],
                                        ":id" => $changeable_section_block_info['id']
                                    ));
                                    if(!$update){
                                        $return_object['errors'][] = "Priority update failed";
                                        return $return_object;
                                    }
                                }
                            }

                        }
                    }

                    //upload image
                    $image_file_name = "";
                    if (isset($_FILES['image']['name']) and !empty($_FILES['image']['name'])){
                        $upload_image_image = $common->image_uploader("image","block image");
                        if ($upload_image_image['status']){
                            $upload_data = $upload_image_image['upload_data'];
                            $image_file_name = $upload_data['file_path'];
                            $before_image_delete_path = project_root.$before_image;
                        }
                    }
                    else{
                        $image_file_name = $before_image;
                    }
                    $data[':image'] = $image_file_name;


                    $sql .= " where id=:block_id";
                    $send = $common->modifier("product_section_blocks",$sql,$data);
                    if ($send){
                        // delete before files
                        if ($before_image_delete_path){
                            $delete = $common->file_deleter($before_image_delete_path);
                            if (!$delete){
                                $return_object['errors'][] = "Before image not deleted";
                            }
                        }

                        $return_object['block_id'] = $block_id;
                        $return_object['messages'][] = "Data successfully updated.";
                        $return_object['status'] = 1;
                        /// record for activities this task
                        $activity_type = "edit_product_section_block";

                        try{
                            $record = $common->add_activities($activity_type,$block_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "product section block data update fail of ".$controller_type;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                }


            }
            return $return_object;
        }

        function edit_dynamic_report(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->dynamic_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $report_id = $_REQUEST['report_id'];
                if (isset($_REQUEST['stage'])){
                    $stage_data = array();
                    $equation_names = $_REQUEST['equation_name'];
                    $report_name = $_REQUEST['name'];
                    /// every stage
                    foreach ($_REQUEST['stage'] as $stage_name => $stage_list){
                        // stage data
                        foreach ($stage_list as $parent => $stage_params){
                            $equation_name = $equation_names[$stage_name][$parent];
                            $equation_rule = array();
                            $columns = array();
                            $data_show = 0;
                            $line_total = 0;
                            if (isset($_REQUEST['equation_rule'][$stage_name][$parent])){
                                $equation_rule = $_REQUEST['equation_rule'][$stage_name][$parent];
                            }
                            if (isset($_REQUEST['columns'][$stage_name][$parent])){
                                $columns = $_REQUEST['columns'][$stage_name][$parent];
                            }

                            if (isset($_REQUEST['data_show'][$stage_name][$parent])){
                                $data_show = $_REQUEST['data_show'][$stage_name][$parent];
                            }
                            if (isset($_REQUEST['line_total'][$stage_name][$parent])){
                                $line_total = $_REQUEST['line_total'][$stage_name][$parent];
                            }
                            $stage_data[] = array(
                                "stage_parent" => $parent,
                                "stage_params" => $stage_params,
                                "stage_name" => $stage_name,
                                "equation_name" => $equation_name,
                                "equation_rule" => $equation_rule,
                                "columns" => $columns,
                                "data_show" => $data_show,
                                "line_total" => $line_total,
                            );
                        }
                    }
                    if ($stage_data){
                        $stage_sql = "name=:name,template=:template where id = :report_id";
                        $stage_sql_data = array(
                            ":name" => $report_name,
                            ":template" => json_encode($stage_data),
                            ":report_id" => $report_id,
                        );
                        try{
                            $send_stage_data = $this->common->modifier("dynamic_report_templates",$stage_sql,$stage_sql_data);
                            if ($send_stage_data){
                                $return_object['report_id'] = $report_id;
                                $return_object['status'] = 1;

                                /// record for activities this task
                                try{
                                    $record = $this->common->add_activities("edit_dynamic_report",$report_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Dynamic report data update failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Stage data empty";
                    }


                }
                else{
                    $return_object['messages'][] = " Information  empty";
                }
            }

            return $return_object;

        }
        function cron_error_solve($report_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $update_sql = "solutioner = :solutioner,status = :status where id = :id";
                $logged_user_id = $this->common->logged_user_id();
                $update_sql_data = array(
                    ":solutioner" => $logged_user_id,
                    ":status" => 1,
                    ":id" => $report_id
                );
                $update = $this->common->modifier("cron_reports",$update_sql,$update_sql_data);
                if ($update){
                    $return_object['status'] = 1;
                    $user_info = $this->retriever->simple_controller_info($logged_user_id,"name");
                    $return_object['solutioner'] = $user_info['name'];
                }
                else{
                    /// record for activities this task
                    try{
                        $record = $this->common->add_activities("cron_error_solve",$report_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;

        }
        function read_notification($notification_id,$from_main_db=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            /// for extra ordinary option
            $sub_domain_info = array();
            $sub_domain = false;
            if (isset($get_query_data['from_main_db'])){
                $from_main_db = true;
            }

            $common = $this->common;
            $original_connection = $common->connection;
            if ($from_main_db){
                $common->connection = $common->main_domain_connection;
                $retriever = $this->retriever;
                $sub_domain = $this->common->sub_domain();
                if ($sub_domain){
                    $sub_domain_info = $retriever->sub_domain_info($sub_domain);

                }

            }
            try{
                $update_sql = "read_status = :status where id = :id";
                $update_sql_data = array(
                    ":id" => $notification_id,
                    ":status" => 1,
                );
                $update = $common->modifier("notifications",$update_sql,$update_sql_data);
                if ($update){
                    $return_object['status'] = 1;
                }
                else{
                    /// record for activities this task
                    try{
                        $record = $this->common->add_activities("read_notification",$notification_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            $common->connection = $original_connection;

            return $return_object;

        }

        function edit_feature(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->feature_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $before_image_delete_path = "";
                $id = $_REQUEST['id'];
                $before_image = $_REQUEST['before_image'];
                $data = $validation['data'];
                $data[':id'] = $id;
                $data[':image'] = $before_image;
                $upload_feature_image = $this->common->image_uploader("image","feature");
                if ($upload_feature_image['status']){
                    $upload_data = $upload_feature_image['upload_data'];
                    $feature_image = $upload_data['file_path'];
                    $data[':image'] = $feature_image;
                    $before_image_delete_path = project_root.$before_image;
                }
                $sql = "heading=:heading,image=:image,description=:description where id = :id";
                try{
                    $send_data = $this->common->modifier("features",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;
                        $return_object['data'] = array(
                            "image" => $data[':image'],
                            "heading" => $data[':heading'],
                            "description" => $data[':description']
                        );

                        // delete before files
                        if ($before_image_delete_path){
                            $delete = $this->common->file_deleter($before_image_delete_path);
                            if (!$delete){
                                $return_object['errors'][] = "Before image not deleted";
                            }
                        }

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_feature",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Feature data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;

        }
        function edit_price_plan(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->price_plan_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $label = $_REQUEST['label'];
                $data = $validation['data'];
                $find_before = $this->common->retriever("price_plans","id","where label = :label",array(
                    ":label" => $label
                ));
                if ($find_before){
                    $sql = "name = :name,rate = :rate, default_amount = :default_amount,required = :required,charge_from = :charge_from,
                    range_option = :range,min = :min,max = :max,start_from = :from,time = :time,active = :active where label = :label";
                    try{
                        $send_data = $this->common->modifier("price_plans",$sql,$data);
                        if ($send_data){
                            $return_object['status'] = 1;
                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("edit_price_plan",$label);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Price plan data update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $columns = "name,rate,label,default_amount,required,charge_from,range_option,min,max,start_from,time,active";
                    $values = ":name,:rate,:label,:default_amount,:required,:charge_from,:range,:min,:max,:from,:time,:active";
                    try{
                        $send_data = $this->common->creator("price_plans",$columns,$values,$data);
                        if ($send_data){
                            $return_object['status'] = 1;
                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("edit_price_plan",$label);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Price plan data update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                $find_before = $this->common->retriever("price_plans","*","where label = :label",array(
                    ":label" => $label
                ));
                if ($find_before){
                    $return_object['data'] = array(
                        "label" => $find_before['label'],
                        "name" => $find_before['name'],
                        "default_amount" => $this->common->number($find_before['default_amount']),
                        "required" => $this->common->number($find_before['required']),
                        "rate" => $this->common->number($find_before['rate']),
                        "charge_from" => $this->common->number($find_before['charge_from']),
                    );
                    if ($find_before['range_option']){
                        $return_object['data']['range'] = array(
                            "min" => $find_before['min'],
                            "max" => $find_before['max'],
                            "from" => $find_before['start_from'],
                        );
                    }
                    else{
                        $return_object['data']['range'] = 0;
                    }
                }


            }

            return $return_object;

        }

        function edit_qna(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->qna_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $before_image_delete_path = "";
                $id = $_REQUEST['id'];
                $data = $validation['data'];
                $data[':id'] = $id;
                $sql = "question=:question,answer=:answer where id = :id";
                try{
                    $send_data = $this->common->modifier("qna",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;
                        $return_object['data'] = array(
                            "question" => $data[':question'],
                            "answer" => $data[':answer']
                        );


                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_qna",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Qna data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;

        }
        function edit_about_page_videos(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->about_page_video_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $before_image_delete_path = "";
                $id = $_REQUEST['id'];
                $data = $validation['data'];
                $data[':id'] = $id;
                $sql = "title = :title,category = :category,source_key = :source_key where id = :id";
                try{
                    $send_data = $this->common->modifier("about_page_videos",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;
                        $return_object['data'] = array(
                            "title" => $data[':title'],
                            "category" => $data[':category'],
                            "source_key" => $data[':source_key']
                        );


                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_about_page_video",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Video data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;

        }

        function edit_team(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->team_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $before_image_delete_path = "";
                $id = $_REQUEST['id'];
                $before_image = $_REQUEST['before_image'];
                $data = $validation['data'];
                $data[':id'] = $id;
                $data[':image'] = $before_image;
                $upload_feature_image = $this->common->image_uploader("image","team");
                if ($upload_feature_image['status']){
                    $upload_data = $upload_feature_image['upload_data'];
                    $feature_image = $upload_data['file_path'];
                    $data[':image'] = $feature_image;
                    $before_image_delete_path = project_root.$before_image;
                }
                $sql = "name=:name,email=:email,mobile=:mobile,image=:image,description=:description,designation=:designation,display_field=:display_field where id = :id";
                try{
                    $send_data = $this->common->modifier("teams",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;
                        $return_object['data'] = $this->retriever->team_info($id);

                        // delete before files
                        if ($before_image_delete_path){
                            $delete = $this->common->file_deleter($before_image_delete_path);
                            if (!$delete){
                                $return_object['errors'][] = "Before image not deleted";
                            }
                        }

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_team_member",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Team member data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;

        }
        function edit_business_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->business_category_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $string_settings = $_REQUEST['settings'];
                $name = $_REQUEST['name'];
                $accounts_map = $_REQUEST['accounts_map'];
                $settings_decode = json_decode($string_settings,true);
                $id = $_REQUEST['id'];
                if (is_array($settings_decode)){
                    $sql = "name=:name,accounts_map=:accounts_map,settings=:settings where id = :id";
                    $data = array(
                        ":name" => $name,
                        ":id" => $id,
                        ":settings" => $string_settings,
                        ":accounts_map" => $accounts_map,
                    );
                    try{

                        $send_data = $this->common->modifier("business_categories",$sql,$data);
                        if ($send_data){
                            $return_object['id'] = $id;
                            $return_object['status'] = 1;

                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("edit_business_category",$id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Business category data update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Settings data empty";
                }

            }

            return $return_object;

        }
        function edit_accounts_map(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->accounts_map_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $name = $_REQUEST['name'];
                $id = $_REQUEST['id'];
                $accounts_category = $_REQUEST['accounts_category'];
                $sql = "name=:name,accounts_category=:accounts_category where id = :id";
                $data = array(
                    ":name" => $name,
                    ":id" => $id,
                    ":accounts_category" => $accounts_category,
                );
                try{
                    $send_data = $this->common->modifier("accounts_maps",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_accounts_map",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Account map data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function edit_accounts_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->accounts_category_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $name = $_REQUEST['name'];
                $id = $_REQUEST['id'];
                $sql = "name=:name where id = :id";
                $data = array(
                    ":name" => $name,
                    ":id" => $id,
                );
                try{
                    $send_data = $this->common->modifier("accounts_categories",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $id;
                        $return_object['status'] = 1;

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_accounts_category",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Account category data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }

        function edit_map_source(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->map_source_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $sql = "name=:name,comment=:comment,source_icon=:icon,additional_name = :additional_name";
                $data = $validation['data'];
                $source_type = $_REQUEST['source_type'];
                $sql .= " where id = :id ";
                try{

                    $send_data = $this->common->modifier("map_sources",$sql,$data);
                    if ($send_data){
                        $return_object['status'] = 1;
                        $return_object['data'] = array(
                            "id" => $data[':id'],
                            "name" => $data[':name'],
                            "comment" => $data[':comment'],
                        );
                        if ($source_type == "account"){
                            //// find out dependency and also modify there
                            $map_sources_by_dependency = $this->common->retriever("map_sources","*","where dependency = :dependency and source_type = :source_type",array(
                                ":dependency" => $data[':id'],
                                ":source_type" => "document",
                            ),true);
                            if ($map_sources_by_dependency){
                                $modify_entries = array();
                                foreach ($map_sources_by_dependency as $source){
                                    $transaction_type = $source['transaction_type'];
                                    $name = $data[':name'];
                                    if ($transaction_type == "debit"){
                                        $name .= " (negative)";
                                    }
                                    elseif ($transaction_type == "credit"){
                                        $name .= " (positive)";
                                    }
                                    $modify_entries[] = array(
                                        ":name" => $name,
                                        ":id" => $source['id']
                                    );

                                }
                                if ($modify_entries){
                                    try{
                                        $sql = "name = :name where id = :id";
                                        $update_dependency = $this->common->modifier("map_sources",$sql,$modify_entries,true);
                                        if (!$update_dependency){
                                            $return_object['errors'][] = "Dependency sources not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }

                            //// edit bank cash also when parent name bank cash
                            $sql = "
                            inner join bank_cashes on bank_cashes.bank_id = map_sources.dependency 
                            where map_sources.id = :id 
                            ";
                            $sql_data = array(
                                ":id" => $data[':id']
                            );
                            $columns = "map_sources.*";
                            $find_dependency_in_bank_cashes = $this->common->retriever("map_sources",$columns,$sql,$sql_data);
                            if ($find_dependency_in_bank_cashes){
                                $_REQUEST['description'] = $_REQUEST['comment'];
                                $_REQUEST['bank_id'] = $find_dependency_in_bank_cashes['dependency'];
                                if (!isset($_REQUEST['bank_cash_type'])){
                                    $bank_info = $this->retriever->bank_cash_info($find_dependency_in_bank_cashes['dependency']);
                                    $_REQUEST['bank_cash_type'] = $bank_info['type'];
                                    $_REQUEST['account_number'] = $bank_info['account_number'];
                                }
                                $bank_cash_update = $this->edit_bank_cash();
                                if (!$bank_cash_update['status']){
                                    $return_object = $this->common->merge_return_objects($return_object,$bank_cash_update);
                                }
                            }

                        }


                        /// record for activities this task
                        $activity = "edit_".$source_type."_source";
                        try{
                            $record = $this->common->add_activities($activity,$data[':id']);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Team member data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function domain_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->domain_adjustment_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $sql = "domain=:domain where id = :id";
                $data = $validation['data'];
                try{
                    $send_data = $this->common->modifier("sub_domains",$sql,$data);
                    if ($send_data){
                        $return_object['id'] = $data[':id'];
                        $return_object['domain'] = $data[':domain'];
                        $return_object['status'] = 1;

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("domain_adjustment",$data[':id']);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function map_transaction_method_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->mapping_transaction_method_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                $map_id = 0;
                $method = $data[':transaction_method'];
                unset($data[':transaction_method']);
                $map_info = $this->common->retriever("mapping","id","where document_source = :document_source and account_source = :account_source and accounts_map = :accounts_map",$data);
                if ($map_info){
                    $map_id = $map_info['id'];
                }

                $sql = "transaction_method=:transaction_method where id = :id";
                try{
                    $send_data = $this->common->modifier("mapping",$sql,array(
                        ":transaction_method" => $method,
                        ":id" => $map_id
                    ));
                    if ($send_data){
                        $return_object['status'] = 1;

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("transaction_method_adjustment",$map_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function edit_dynamic_page(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->dynamic_page_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                $id = $_REQUEST['id'];
                $data[':id'] = $id;

                $sql = "name = :name, title = :title, label = :label, description = :description,content = :content,active = :active where id = :id";
                try{
                    $send_data = $this->common->modifier("dynamic_pages",$sql,$data);
                    if ($send_data){
                        $return_object['status'] = 1;
                        $return_object['messages'][] = "Changed has been saved";

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_dynamic_page",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function edit_video(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->video_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                $id = $_REQUEST['id'];
                $data[':id'] = $id;

                $sql = "title = :title,page = :page,category = :category,source_key = :source_key,active = :active where id = :id";
                try{
                    $send_data = $this->common->modifier("page_videos",$sql,$data);
                    if ($send_data){
                        $return_object['status'] = 1;
                        $return_object['messages'][] = "Changed has been saved";

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("edit_video",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Data update failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }

        function change_stock_recognition_status()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->stock_recognition_status_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $status = $_REQUEST['status'];
                $document_id = $_REQUEST['document_id'];
                $document_row_id = $_REQUEST['document_row_id'];
                $time = $common->custom_time();

                if ($status){
                    $recognition_info = $this->retriever->recognition_slip_info($document_id);
                    if ($recognition_info){
                        if ($recognition_info['recognition_status'] !== "pending"){
                            $return_object['messages'][] = "Status changed";
                            return $return_object;
                        }
                        $document_type_option = $recognition_info['type_option'];
                        $document_type = $recognition_info['document_type'];
                        $item_ids = $_REQUEST['item_id'];
                        $quantities = $_REQUEST['quantity'];
                        $unit_ids = $_REQUEST['unit_id'];

                        $document_branch_id = $recognition_info['branch_id'];
                        $join_item_ids = $common->sql_in_maker($item_ids);
                        $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                        where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                        $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id",$branch_items_data_sql,array(
                            ":branch_id" => $document_branch_id
                        ),true);


                        $account_model = array(
                            "document_type" => "recognition",
                            "document_id" => $document_id,
                            "source" => array()
                        );
                        $adjustment_entries = array();
                        $invoice_bill_item_update_entries = array();
                        $delivered_quantities = array();
                        $local_purchase_items = array();


                        foreach ($item_ids as $index => $item_id){
                            $sl = $index + 1;
                            $quantity = $quantities[$index];
                            $unit_id = $unit_ids[$index];
                            if (!$quantity){
//                                $return_object['messages'][] = "Quantity $sl minimum 1";
                            }
                            else{
                                if($recognition_info['ware_house_type'] == 'local purchase'){
                                    $rate = 0;
                                    if (isset($_REQUEST['rate'][$index])){
                                        $rate = $_REQUEST['rate'][$index];
                                    }
                                    if (!$rate){
                                        $return_object['messages'][] = "Rate $sl required";
                                    }
                                    else{
                                        $local_purchase_items[] = array(
                                            "item_id" => $item_id,
                                            "quantity" => $quantity,
                                            "unit_id" => $unit_id,
                                            "rate" => $rate,
                                        );
                                    }
                                }
                                $item_info = $common->filter_in_array($recognition_info['items'],array(
                                    "item_id" => $item_id
                                ),false);
                                if ($item_info){
                                    try {
                                        $adjustment_flat_quantity = $common->item_unit_quantity($quantity,$unit_id,$item_id,"default",$item_info['units']);
                                        $expected_flat_quantity = $item_info['flat_quantity'];
                                        $delivered_quantity = 0;
                                        if ($adjustment_flat_quantity >= $expected_flat_quantity){
                                            $delivered_quantity = $expected_flat_quantity;
                                        }
                                        else{
                                            $delivered_quantity = $adjustment_flat_quantity;
                                        }

                                        $delivered_quantities[] = array(
                                            "document_row_id" => $recognition_info['document_row_id_of'],
                                            "flat_quantity" => $delivered_quantity,
                                            "item_id" => $item_id,
                                            "unit_id" => $unit_id,
                                            "quantity" => $common->item_unit_quantity($delivered_quantity,$item_info['default_unit_id'],$item_id,$unit_id,$item_info['units']),
                                        );



                                        $adjustment_entries[] = array(
                                            ":document_row_id" => $document_row_id,
                                            ":item_id" => $item_id,
                                            ":quantity" => $quantity,
                                            ":unit_id" => $unit_id,
                                            ":flat_quantity" => $adjustment_flat_quantity,
                                            ":time" => $time,
                                            ":active" => 1,
                                        );




                                        /// Formula 1 if usable comment out and comment in formula 2. When 2nd logic come from management.
                                        ///  then we have not need it.
//                                        if ($adjustment_flat_quantity > $expected_flat_quantity){
//
//                                            $extra_quantity = $adjustment_flat_quantity - $expected_flat_quantity;
//
//                                            $filter_branch_item = $common->filter_in_array($branch_items_data,array(
//                                                "item_id" => $item_id,
//                                            ),false);
//                                            if ($filter_branch_item){
//                                                $account_model['source'][] = array(
//                                                    "name" => "recognition_extra_quantity",
//                                                    "amount" => $extra_quantity,
//                                                    "source_id" => $recognition_info['ware_house_id'],
//                                                    "account_id" => $filter_branch_item['account_id'],
//                                                    "advance_source" => $filter_branch_item['branch_item_id'],
//                                                );
//                                            }
//                                            else{
//                                                $return_object['errors'][] = "Branch item not found";
//                                            }
//                                            if ($document_type_option == "stock_out_recognition"){
//                                                $return_object['messages'][] = "Not more than ".$item_info['quantity']." of ".$item_info['name'];
//                                            }
//
//                                        }
//
//                                        if ($document_type_option == "stock_recognition"){
//                                            $filter_branch_item = $common->filter_in_array($branch_items_data,array(
//                                                "item_id" => $item_id,
//                                            ),false);
//                                            if ($filter_branch_item){
//                                                $account_model['source'][] = array(
//                                                    "name" => "stock_recognition_quantity",
//                                                    "amount" => $expected_flat_quantity,
//                                                    "source_id" => $recognition_info['ware_house_id'],
//                                                    "account_id" => $filter_branch_item['account_id'],
//                                                    "advance_source" => $filter_branch_item['branch_item_id'],
//                                                );
//                                            }
//
//                                        }
//                                        elseif ($document_type_option == "stock_out_recognition"){
//                                            $filter_branch_item = $common->filter_in_array($branch_items_data,array(
//                                                "item_id" => $item_id,
//                                            ),false);
//                                            if ($filter_branch_item){
//                                                $account_model['source'][] = array(
//                                                    "name" => "stock_out_recognition_quantity",
//                                                    "amount" => $expected_flat_quantity,
//                                                    "source_id" => $recognition_info['ware_house_id'],
//                                                    "account_id" => $filter_branch_item['account_id'],
//                                                    "advance_source" => $filter_branch_item['branch_item_id'],
//                                                );
//                                            }
//
//                                        }

                                        /// End of Formula 1


                                        // Formula 2 start from here
                                        $stock_account_source_name = "recognition_quantity";
                                        if ($adjustment_flat_quantity > $expected_flat_quantity){
                                            if ($document_type_option == "stock_out_recognition"){
                                                $return_object['messages'][] = "Not more than ".$item_info['quantity']." of ".$item_info['name'];
                                            }
                                        }
                                        if ($document_type_option == "stock_out_recognition"){
                                            $stock_account_source_name = "stock_out_recognition_quantity";
                                        }
                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                            "item_id" => $item_id,
                                        ),false);
                                        if ($filter_branch_item){
                                            $account_model['source'][] = array(
                                                "name" => $stock_account_source_name,
                                                "amount" => $adjustment_flat_quantity,
                                                "source_id" => $recognition_info['ware_house_id'],
                                                "account_id" => $filter_branch_item['account_id'],
                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                            );
                                        }
                                        /// End of formula 2




                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }


                                }
                                else{
                                    $return_object['errors'][] = "Item $sl info not found";
                                }
                            }
                        }
                        if (!$common->error_in_object($return_object) and $local_purchase_items){
                            /// add a bill
                            $_REQUEST['issue_date'] = date("Y-m-d");
                            $_REQUEST['due_day'] = 0;
                            $_REQUEST['receiver_id'] = $recognition_info['ware_house_id'];
                            $_REQUEST['note'] = 'Local purchase by requisition';
                            $_REQUEST['discount'] = 0;
                            $_REQUEST['type_option'] = "cash_bill";
                            $_REQUEST['document_type'] = "bill";
                            $_REQUEST['discount_type'] = "flat";
                            $_FILES = array();
                            /// clear before request info by bellow key
                            $_REQUEST['item_id'] = array();
                            $_REQUEST['quantity'] = array();
                            $_REQUEST['item_unit'] = array();
                            $_REQUEST['vat'] = array();
                            $_REQUEST['vat'] = array();
                            $_REQUEST['commission'] = array();
                            foreach ($local_purchase_items as $item){
                                $_REQUEST['item_id'][] = $item['item_id'];
                                $_REQUEST['quantity'][] = $item['quantity'];
                                $_REQUEST['rate'][] = $item['rate'];
                                $_REQUEST['item_unit'][] = $item['unit_id'];
                                $_REQUEST['vat'][] = 0;
                                $_REQUEST['commission'][] = 0;
                            }
                            $_REQUEST['from_recognition'] = true;
                            $passed = new passed();
                            $add_bill = $passed->add_invoice_bill(false,false,false,array(),false);
                            if (!$add_bill['status']){
                                $return_object = $common->merge_return_objects($return_object,$add_bill);
                                return $return_object;
                            }

                        }
                        if (!$common->error_in_object($return_object)){
                            if ($adjustment_entries){
                                try {
                                    $columns = "document_row_id,item_id,quantity,flat_quantity,unit_id,time,active";
                                    $values = ":document_row_id,:item_id,:quantity,:flat_quantity,:unit_id,:time,:active";
                                    $save = $common->creator("recognition_slip_item_adjustments",$columns,$values,$adjustment_entries,true);
                                    if (!$save){
                                        $return_object['errors'][] = "Adjustment data not saved";
                                    }
                                    else{
                                        $update_sql = "active = :active where document_row_id = :document_row_id";
                                        try {
                                            $update = $common->modifier("recognition_slips",$update_sql,array(
                                                ":document_row_id" => $document_row_id,
                                                ":active" => 1,
                                            ));
                                            if (!$update){
                                                $return_object['errors'][] = "Status update failed";
                                            }
                                            else{
                                                $update_sql = "active = :active where document_row_id = :document_row_id";
                                                $update = $common->modifier("recognition_slip_items",$update_sql,array(
                                                    ":document_row_id" => $document_row_id,
                                                    ":active" => 1,
                                                ));
                                                if (!$update){
                                                    $return_object['errors'][] = "Status update failed";
                                                }
                                                else{
                                                    /// record for activities this task
                                                    try{
                                                        $record = $common->add_activities("done_recognition",$document_row_id);
                                                        if (!$record){
                                                            $return_object['errors'][] = "Activity record failed";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                                    }
                                                }

                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                        $accounts_assign = $common->account_manager($account_model,$document_branch_id);

                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }

                            if (!$common->error_in_object($return_object) and $document_type_option == "sale_recognition"){

                                $delivery_challan_model = array(
                                    "branch_id" => $document_branch_id,
                                    "document_row_id_of" => $recognition_info['document_row_id_of'],
                                    "items" => array(),
                                );
                                foreach ($delivered_quantities as $item){
                                    $invoice_bill_item_update_entries[] = array(
                                        ":document_row_id" => $item['document_row_id'],
                                        ":quantity" => $item['flat_quantity'],
                                        ":item_id" => $item['item_id'],
                                    );
                                    $delivery_challan_model['items'][] = array(
                                        "item_id" => $item['item_id'],
                                        "unit_id" => $item['unit_id'],
                                        "quantity" => $item['quantity'],
                                        "flat_quantity" => $item['flat_quantity'],
                                    );
                                }

                            }
                        }

                        /// update stocks data
                        $join_item_ids = $common->sql_in_maker($item_ids);
                        $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                        left join item_units on item_units.id = items.default_unit_id 
                        where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                        $last_stock_sql_data = array(
                            ":branch_id" => $common->logged_branch_id()
                        );
                        $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                        $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                        $return_object['stock_updates'] = $stock_update_list;

                    }
                    else{
                        $return_object['errors'][] = "Recognition info not found";
                    }
                }

                elseif (!$status){
                    $update_sql = "active = :active where document_row_id = :document_row_id";
                    try {
                        $update = $common->modifier("recognition_slips",$update_sql,array(
                            ":document_row_id" => $document_row_id,
                            ":active" => 3,
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Status update failed";
                        }
                        else{
                            $update_sql = "active = :active where document_row_id = :document_row_id";
                            $update = $common->modifier("recognition_slip_items",$update_sql,array(
                                ":document_row_id" => $document_row_id,
                                ":active" => 3,
                            ));
                            if (!$update){
                                $return_object['errors'][] = "Status update failed";
                            }
                            else{
                                /// record for activities this task
                                try{
                                    $record = $common->add_activities("cancel_recognition",$document_row_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }

                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                try {
                    $assign_status = $common->assign_recognition_status($document_row_id);
                    if (!$assign_status){
                        $return_object['errors'][] = "Recognition status update undefined";
                    }
                    else{
                        $return_object['recognition_status'] = $assign_status;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }

            return $return_object;
        }
        function edit_invoice_bill(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_invoice_bill_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_sub_type = $_REQUEST['type_option'];
                $data = $validation['data'];
                $document_row_id = $data[":document_row_id"];
                $invoice_bill_info = $common->retriever("invoice_bills","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){

                    try {

                        $sql = "
                        memo_number = :memo_number,note=:note,coordinator=:coordinator
                        where document_row_id = :document_row_id";
                        $update = $common->modifier("invoice_bills",$sql,$data);
                        if ($update){

                            if ($data[':coordinator']){
                                $check_before_status = $common->retriever("invoice_status","id,creator_id","where document_row_id = :id and active != :delete and status = :status",array(
                                    ":id" => $document_row_id,
                                    ":delete" => 2,
                                    ":status" => "shipped"
                                ));
                                if(!$check_before_status){
                                    $status_columns = "document_row_id,status,note,time,active";
                                    $status_values = ":document_row_id,:status,:note,:time,:active";
                                    $status_entries = array(
                                        array(
                                            ":document_row_id" => $document_row_id,
                                            ":status" => "shipped",
                                            ":note" => "",
                                            ":time" => $common->custom_time(),
                                            ":active" => 1
                                        )
                                    );
                                    if ($common->id_type_name($invoice_bill_info['creator_id']) == "vendor_controller"){
                                        $status_entries[] = array(
                                            ":document_row_id" => $document_row_id,
                                            ":status" => "picked",
                                            ":note" => "",
                                            ":time" => $common->custom_time(),
                                            ":active" => 1
                                        );
                                    }
                                    $common->creator("invoice_status",$status_columns,$status_values,$status_entries,true);


                                }
                            }

                            //upload profile image
                            $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                            if ($support_document_files['status']){
                                $upload_data = $support_document_files['upload_data'];
                                $support_images_entries = array();
                                $time = $common->custom_time();
                                foreach ($upload_data as $file_info){
                                    $support_images_entries[] = array(
                                        ":support_id" => $document_row_id,
                                        ":time" => $time,
                                        ":active" => 1,
                                        ":image" => $file_info['file_path']
                                    );
                                }
                                try {
                                    $columns = "support_id,image,active,time";
                                    $values = ":support_id,:image,:active,:time";
                                    $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                                    if (!$save_images){
                                        $return_object['errors'][] = "Support images data not send";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }

                            $return_object['status'] = 1;

                            $note = $data[':note'];
                            /// save note  for last update by this logged user
                            try{
                                $helpers = array(
                                    "note" => $note,
                                );
                                $update = $common->update_document_helpers($helpers,$_REQUEST['document_type'],$_REQUEST['type_option']);
                                if (!$update){
                                    $return_object['errors'][] = "Note not update";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = "Invoice update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice info not found";
                }


            }

            return $return_object;

        }
        function edit_invoice_bill_return(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_invoice_bill_return_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                $document_row_id = $data[":document_row_id"];
                $invoice_bill_info = $common->retriever("invoice_bill_returns","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){
                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    try{
                        $update_sql = "note = :note where document_row_id = :document_row_id";
                        $update = $common->modifier("invoice_bill_returns",$update_sql,array(
                            ":note" => $note,
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Return data not update";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    /// save note  for last update by this logged user
                    try{
                        $helpers = array(
                            "note" => $note,
                        );
                        $update = $common->update_document_helpers($helpers,$_REQUEST['document_type'],$_REQUEST['type_option']);
                        if (!$update){
                            $return_object['errors'][] = "Note not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                    }
                    /// delete before coordinator
                    try{
                        $delete_before_coordinator = $common->deleter("document_coordinators","where document_row_id = :document_row_id",array(
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$delete_before_coordinator){
                            $return_object['errors'][] = "Before coordinator not delete";
                        }

                        if (isset($_REQUEST['coordinator'])){

                            $time = $common->custom_time();
                            $new_coordinators = array();
                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                $new_coordinators[] =array(
                                    ":document_row_id" => $document_row_id,
                                    ":coordinator" => $coordinator,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                            }
                            if ($new_coordinators){
                                $c_columns = "document_row_id,coordinator,active,time";
                                $c_values = ":document_row_id,:coordinator,:active,:time";
                                $save_coordinators = $common->creator("document_coordinators",$c_columns,$c_values,$new_coordinators,true);
                                if (!$save_coordinators){
                                    $return_object['errors'][] = "Coordinator data not saved";
                                }
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    //upload profile image
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice bill return info not found";
                }


            }

            return $return_object;

        }

        function edit_recognition(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_recognition_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $invoice_bill_info = $common->retriever("recognition_slips","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){
                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    try{
                        $memo_number = "";
                        if (isset($_REQUEST['memo_number'])){
                            $memo_number = $_REQUEST['memo_number'];
                        }
                        
                        $update = $common->modifier("recognition_slips","memo_number = :memo_number,note = :note where document_row_id = :document_row_id",array(
                            ":memo_number" => $memo_number,
                            ":document_row_id" => $document_row_id,
                            ":note" => $note,
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Recognition slip data not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    
                    /// save note  for last update by this logged user
                    try{
                        $helpers = array(
                            "note" => $note,
                        );
                        $update = $common->update_document_helpers($helpers,$_REQUEST['document_type'],$_REQUEST['type_option']);
                        if (!$update){
                            $return_object['errors'][] = "Note not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                    }
                    /// delete before coordinator
                    try{
                        $delete_before_coordinator = $common->deleter("document_coordinators","where document_row_id = :document_row_id",array(
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$delete_before_coordinator){
                            $return_object['errors'][] = "Before coordinator not delete";
                        }

                        if (isset($_REQUEST['coordinator'])){

                            $time = $common->custom_time();
                            $new_coordinators = array();
                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                $new_coordinators[] =array(
                                    ":document_row_id" => $document_row_id,
                                    ":coordinator" => $coordinator,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                            }
                            if ($new_coordinators){
                                $c_columns = "document_row_id,coordinator,active,time";
                                $c_values = ":document_row_id,:coordinator,:active,:time";
                                $save_coordinators = $common->creator("document_coordinators",$c_columns,$c_values,$new_coordinators,true);
                                if (!$save_coordinators){
                                    $return_object['errors'][] = "Coordinator data not saved";
                                }
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                    //upload profile image
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice bill info not found";
                }


            }

            return $return_object;

        }
        function edit_undelivered_cancel(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_undelivered_cancel_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $undelivered_cancel_info = $common->retriever("undelivered_cancel_records","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($undelivered_cancel_info){
                    try{
                        $note = "";
                        if (isset($_REQUEST['note'])){
                            $note = $_REQUEST['note'];
                        }
                        $update = $common->modifier("undelivered_cancel_records","note = :note where document_row_id = :document_row_id",array(
                            ":note" => $note,
                            ":document_row_id" => $document_row_id,
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Undelivered cancel data not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                    //upload images
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Undelivered cancel info not found";
                }


            }

            return $return_object;

        }

        function edit_transfer(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_recognition_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $invoice_bill_info = $common->retriever("transfer_bills","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){
                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    try{
                        $update_sql = "note = :note where document_row_id = :document_row_id";
                        $update = $common->modifier("transfer_bills",$update_sql,array(
                            ":note" => $note,
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Transfer data not update";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    /// save note  for last update by this logged user
                    try{
                        $helpers = array(
                            "note" => $note,
                        );
                        $update = $common->update_document_helpers($helpers,$_REQUEST['document_type'],$_REQUEST['type_option']);
                        if (!$update){
                            $return_object['errors'][] = "Note not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                    }

                    /// delete before coordinator
                    try{
                        $delete_before_coordinator = $common->deleter("document_coordinators","where document_row_id = :document_row_id",array(
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$delete_before_coordinator){
                            $return_object['errors'][] = "Before coordinator not delete";
                        }

                        if (isset($_REQUEST['coordinator'])){

                            $time = $common->custom_time();
                            $new_coordinators = array();
                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                $new_coordinators[] =array(
                                    ":document_row_id" => $document_row_id,
                                    ":coordinator" => $coordinator,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                            }
                            if ($new_coordinators){
                                $c_columns = "document_row_id,coordinator,active,time";
                                $c_values = ":document_row_id,:coordinator,:active,:time";
                                $save_coordinators = $common->creator("document_coordinators",$c_columns,$c_values,$new_coordinators,true);
                                if (!$save_coordinators){
                                    $return_object['errors'][] = "Coordinator data not saved";
                                }
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    //upload profile image
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice bill info not found";
                }


            }

            return $return_object;

        }
        function edit_damage_out(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_recognition_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $invoice_bill_info = $common->retriever("damage_outs","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){
                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    try{
                        $update_sql = "note = :note where document_row_id = :document_row_id";
                        $update = $common->modifier("damage_outs",$update_sql,array(
                            ":note" => $note,
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Damage out data not update";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    /// save note  for last update by this logged user
                    try{
                        $helpers = array(
                            "note" => $note,
                        );
                        $update = $common->update_document_helpers($helpers,$_REQUEST['document_type'],$_REQUEST['type_option']);
                        if (!$update){
                            $return_object['errors'][] = "Note not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                    }

                    /// delete before coordinator
                    try{
                        $delete_before_coordinator = $common->deleter("document_coordinators","where document_row_id = :document_row_id",array(
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$delete_before_coordinator){
                            $return_object['errors'][] = "Before coordinator not delete";
                        }

                        if (isset($_REQUEST['coordinator'])){

                            $time = $common->custom_time();
                            $new_coordinators = array();
                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                $new_coordinators[] =array(
                                    ":document_row_id" => $document_row_id,
                                    ":coordinator" => $coordinator,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                            }
                            if ($new_coordinators){
                                $c_columns = "document_row_id,coordinator,active,time";
                                $c_values = ":document_row_id,:coordinator,:active,:time";
                                $save_coordinators = $common->creator("document_coordinators",$c_columns,$c_values,$new_coordinators,true);
                                if (!$save_coordinators){
                                    $return_object['errors'][] = "Coordinator data not saved";
                                }
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    //upload profile image
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice bill info not found";
                }


            }

            return $return_object;

        }
        function edit_delivery_change(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->edit_recognition_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $invoice_bill_info = $common->retriever("delivery_changes","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_bill_info){

                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    try{
                        $update_sql = "note = :note where document_row_id = :document_row_id";
                        $update = $common->modifier("delivery_changes",$update_sql,array(
                            ":note" => $note,
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$update){
                            $return_object['errors'][] = "Delivery change data not update";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    /// save note  for last update by this logged user
                    try{
                        $helpers = array(
                            "note" => $note,
                        );
                        $update = $common->update_document_helpers($helpers,'invoice',"delivery_change");
                        if (!$update){
                            $return_object['errors'][] = "Note not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                    }

                    /// delete before coordinator
                    try{
                        $delete_before_coordinator = $common->deleter("document_coordinators","where document_row_id = :document_row_id",array(
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$delete_before_coordinator){
                            $return_object['errors'][] = "Before coordinator not delete";
                        }

                        if (isset($_REQUEST['coordinator'])){

                            $time = $common->custom_time();
                            $new_coordinators = array();
                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                $new_coordinators[] =array(
                                    ":document_row_id" => $document_row_id,
                                    ":coordinator" => $coordinator,
                                    ":active" => 1,
                                    ":time" => $time,
                                );
                            }
                            if ($new_coordinators){
                                $c_columns = "document_row_id,coordinator,active,time";
                                $c_values = ":document_row_id,:coordinator,:active,:time";
                                $save_coordinators = $common->creator("document_coordinators",$c_columns,$c_values,$new_coordinators,true);
                                if (!$save_coordinators){
                                    $return_object['errors'][] = "Coordinator data not saved";
                                }
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    //upload profile image
                    $support_document_files = $common->multiple_image_uploader("image",$_REQUEST['type_option']);
                    if ($support_document_files['status']){
                        $upload_data = $support_document_files['upload_data'];
                        $support_images_entries = array();
                        $time = $common->custom_time();
                        foreach ($upload_data as $file_info){
                            $support_images_entries[] = array(
                                ":support_id" => $document_row_id,
                                ":time" => $time,
                                ":active" => 1,
                                ":image" => $file_info['file_path']
                            );
                        }
                        try {
                            $columns = "support_id,image,active,time";
                            $values = ":support_id,:image,:active,:time";
                            $save_images = $common->creator("support_images",$columns,$values,$support_images_entries,true);
                            if (!$save_images){
                                $return_object['errors'][] = "Support images data not send";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    $return_object['status'] = 1;

                    /// record for activities this task
                    try{
                        $activity_name = "edit_".$_REQUEST['type_option'];
                        $record = $this->common->add_activities($activity_name,$document_row_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Invoice bill info not found";
                }


            }

            return $return_object;

        }
        function invoice_request_confirm(){
            $return_object = array(
                "status" => 0,
                "assign" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->invoice_request_confirm_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $sql = "left join documents on documents.id = invoice_bills.document_row_id
                where invoice_bills.document_row_id = :id and documents.active != :delete";
                $before_status = $common->retriever("invoice_bills","invoice_bills.active,documents.document_id,invoice_bills.receiver_id,invoice_bills.sender_id",$sql,array(
                    ":delete" => 2,
                    ":id" => $document_row_id
                ));
                if ($before_status){
                    if ($before_status['active'] == 1){
                        $return_object['messages'][] = "Already confirmed";
                    }
                    elseif($before_status['active'] == 0){
                        try{
                            $document_id = $before_status['document_id'];
                            $account_model = array(
                                "document_type" => "invoice",
                                "document_id" => $document_id,
                                "source" => array()
                            );
                            $items = $common->retriever("invoice_bill_items","*","where document_row_id = :document_row_id",array(
                                ":document_row_id" => $document_row_id
                            ),true);
                            foreach ($items as $item){
                                $rate = $item['rate'];
                                $charge = $item['charge'];
                                $cod = $item['cash_on_delivery'];
                                $account_model['source'][] = array(
                                    "name" => "courier_item_charge",
                                    "amount" => $charge,
                                    "source_id" => $before_status['receiver_id'],
                                );

                                $account_model['source'][] = array(
                                    "name" => "vendor_courier_item_charge",
                                    "amount" => $charge,
                                    "source_id" => $before_status['sender_id'],
                                );
                                if ($cod){
                                    $account_model['source'][] = array(
                                        "name" => "courier_item_rate",
                                        "amount" => $rate,
                                        "source_id" => $before_status['receiver_id'],
                                    );

                                    $account_model['source'][] = array(
                                        "name" => "vendor_courier_item_rate",
                                        "amount" => $rate,
                                        "source_id" => $before_status['sender_id'],
                                    );
                                }
                            }
                            $accounts_assign = $common->account_manager($account_model);

                            $status_columns = "document_row_id,status,note,time,active";
                            $status_values = ":document_row_id,:status,:note,:time,:active";
                            $status_change = $common->creator("invoice_status",$status_columns,$status_values,array(
                                ":document_row_id" => $document_row_id,
                                ":status" => "received",
                                ":note" => "",
                                ":time" => $common->custom_time(),
                                ":active" => 1
                            ));
                            if ($status_change){
                                $sql = "active = :active where document_row_id = :document_row_id";
                                $update = $common->modifier("invoice_bills",$sql,array(
                                    ":document_row_id" => $document_row_id,
                                    ":active" => 1
                                ));
                                if ($update){
                                    $return_object[] = "Save successfully";
                                    $return_object['status'] = 1;
                                }
                            }



                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                }
                else{
                    $return_object['errors'][] = "Document info not found";
                }


            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

    }
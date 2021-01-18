<?php
    require_once(project_root."controllers/packages/vendor/autoload.php");
    class passed{

        protected $validator;
        public $common;
        public $retriever;
        public $other;
        function __construct($connection_object = null)
        {
            $db = new common($connection_object);
            $this->common = $db;
            $this->retriever = new retrieve($connection_object);
            $this->validator = new data_validator($connection_object);
            $this->other = new other($connection_object);
        }

        function add_controller($controller_type,$as_this_sub_domain=null,$connection = null,$just_validation = false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $common = $this->common;

            if ($controller_type != "system_designer" and !isset($_REQUEST['registration']) and !isset($_REQUEST['auto_sign_up'])){
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];

            /// define some variable
            $id_maker = $member_id_maker = $user_id = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->controller_info_validator($controller_type,true,$common->connection);


            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{

                if (!$common->is_main_domain() and !$as_this_sub_domain ){
                    if(!isset($_REQUEST['token_user_registration'])) {
                        $enrole_basic_info_for_main_domain = $this->retriever->controller_enrol_basic_info("admin", $common->main_domain_connection);
                        if (isset($enrole_basic_info_for_main_domain['member_id'])) {
                            $_REQUEST['member_id'] = $enrole_basic_info_for_main_domain['member_id'];
                            $validation_for_main_domain = $this->add_controller($controller_type, $common->sub_domain(), $common->main_domain_connection, true);
                            if ($common->error_in_object($validation_for_main_domain)) {
                                $return_object['errors'][] = "User exist in main domain ".$enrole_basic_info_for_main_domain['member_id'] ;
                                $return_object = $common->merge_return_objects($return_object, $validation_for_main_domain);
                                return $return_object;
                            }
                        }
                    }

                }

                // its very important
                if (!$connection){
                    $common->connection = $original_connection;
                }
                $data = $validation['data'];
                $member_id = $data[':member_id'];
                $_REQUEST['member_id'] = $member_id;
                if (!$data){
                    $return_object['errors'][] = "Controller data not set";
                }
                // Make a user id
                try{
                    $id_maker = new id_maker($controller_type,$logged_user_row_id,$device,"","",$common->connection);
                    $user_id = $id_maker->generate_id;
                    if (!$user_id){
                        $return_object['errors'][] = "User id not generated";
                    }
                    else{
                        $data[":user_id"] = $user_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check the member id is duplicate? and update the last value
                try{

                    $member_id_maker = new member_id_maker($controller_type,$logged_user_row_id,$device,"",$common->connection);
                    if ($as_this_sub_domain){
                        $member_id = $member_id_maker->generate_id;
                    }
                    $sql = " where member_id = :member_id and active != :active ";
                    $sql_data = array(
                        ":member_id" => $member_id,
                        ":active" => 2,
                    );
                    try{
                        $checker = $common->retriever("controllers","user_id",$sql,$sql_data,false);
                        if ($checker){

                            $return_object['errors'][] = "Member id already exist ".$member_id;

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
                if ($just_validation){
                    return $return_object;
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload nid image
                    $nid_file_name = "";
                    $upload_nid = $common->image_uploader("nid",$controller_type."nid","no_image");
                    if ($upload_nid['status']){
                        $upload_data = $upload_nid['upload_data'];
                        $nid_file_name = $upload_data['file_path'];
                    }
                    //upload profile image
                    $profile_file_name = "";
                    $upload_profile_image = $common->image_uploader("image",$controller_type."profile",'profile');
                    if ($upload_profile_image['status']){
                        $upload_data = $upload_profile_image['upload_data'];
                        $profile_file_name = $upload_data['file_path'];
                    }
                    //upload signature image
                    $signature_file_name = "";
                    $upload_signature_image = $common->image_uploader("signature",$controller_type."signature",'no_image');
                    if ($upload_signature_image['status']){
                        $upload_data = $upload_signature_image['upload_data'];
                        $signature_file_name = $upload_data['file_path'];
                    }

                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                    //member id maker
                    try{
                        $status = $member_id_maker->update($update_amount);
                        if (!$status->status){
                            $return_object['errors'][] = "Member id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }


                    // send the user data
                    $columns = "user_id,member_id,name,mobile,email,password,active,joining_date,nid,basic_salary,designation,
                    second_contact,blood_group,time,image,department,address,signature,login_schedule_switch,login_schedule,signature_switch,
                    expert,biography,time_per_patient";

                    $values = ":user_id,:member_id,:name,:mobile,:email,:password,:active,:joining_date,:nid,:basic_salary,
                    :designation,:second_contact,:blood_group,:time,:image,:department,:address,:signature,
                    :login_schedule_switch,:login_schedule,:signature_switch,:expert,:biography,:time_per_patient";
                    $data[':nid'] = $nid_file_name;
                    $data[':image'] = $profile_file_name;
                    $data[':signature'] = $signature_file_name;
                    if ($as_this_sub_domain){
                        $columns .= ",sub_domain";
                        $values .= ",:sub_domain";
                        $data[':sub_domain'] = $as_this_sub_domain;
                    }

                    if(isset($_REQUEST['token_user'])){
                        $columns .= ",token_user,authorize_token";
                        $values .= ",:token_user,:authorize_token";
                        $data[':token_user'] = $_REQUEST['token_user'];
                        $data[':authorize_token'] = $_REQUEST['authorize_token'];
                    }
                    
                    if(isset($_REQUEST['maximum_device_allow'])){
                        $columns .= ",maximum_device_allow";
                        $values .= ",:maximum_device_allow";
                        $data[':maximum_device_allow'] = $_REQUEST['maximum_device_allow'];

                    }




                    //if this id is system designer. if true pass has been changed with a secret password
                    if ($controller_type == "system_designer"){
                        $generate_password = $common->password_generator();
                        $data[":password"] = md5($generate_password);
                    }
                    if (!$common->error_in_object($return_object)){
                        if ($data){
                            try{
                                $send = $common->creator("controllers",$columns,$values,$data);
                                if ($send){
                                    /// create referrer token
                                    $token = $common->token_generator();
                                    if ($token){
                                        $token_columns = "user_id,token";
                                        $token_values = ":user_id,:token";
                                        $token_data = array(
                                            ":user_id" => $user_id,
                                            ":token" => $token
                                        );
                                        try{
                                            $token_send = $common->creator("referrer_tokens",$token_columns,$token_values,$token_data);
                                            if (!$token_send){
                                                $return_object['errors'][] = "Token data send failed";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }
                                    else{
                                        $return_object['errors'][] = "Token not generate";
                                    }

                                    $return_object['messages'][] = "Data successfully added.";
                                    $return_object['status'] = 1;
                                    $return_object['member_id'] = $member_id;
                                    $return_object['user_id'] = $user_id;

                                    /// record for activities this task
                                    $activity_type = "add_".$controller_type;

                                    try{
                                        $record = $common->add_activities($activity_type,$user_id);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }


                                    // if controller type is system designer. then send a private mail for login information
                                    if ($controller_type == "system_designer"){
                                        try{
                                            $mobile_number = $data[":mobile"];
                                            $password = $generate_password;
                                            $from_info = array(
                                                "email" => "mahadirahman23@gmail.com",
                                                "name" => "mahadi hasan"
                                            );

                                            $this->retriever->common->connection = $common->connection;
                                            $software_info = $this->retriever->software_info();
                                            if (isset($software_info['company_name'])){
                                                $from_info['name'] = $software_info['company_name'];
                                            }
                                            if (isset($software_info['email'])){
                                                $from_info['email'] = $software_info['email'];
                                            }

                                            $to_info = array(
                                                "email" => "mhnoyonmondol@gmail.com",
                                                "name" => "Noyon mondol"
                                            );
                                            $server_name = $_SERVER['SERVER_NAME'];
                                            $subject = "System designer alert!";
                                            $message = "<h1>Login information for $server_name</h1>";
                                            $message .= "<table border='1px'>";
                                            $message .= "<tr>";
                                            $message .= "<td>Mobile number</td>";
                                            $message .= "<td>$mobile_number</td>";
                                            $message .= "</tr>";
                                            $message .= "<tr>";
                                            $message .= "<td>Password</td>";
                                            $message .= "<td>$password</td>";
                                            $message .= "</tr>";
                                            $message .= "</table>";
                                            $send_mail = $common->mail_sender($from_info,$to_info,$subject,$message);
                                            if (!$send_mail){
                                                $return_object['errors'][] = "Private mail send fail";
                                            }
//                                            // send alternative mail
                                            if ($common->is_online_host()){
                                                $to_info = array(
                                                    "email" => "bizcare24@gmail.com",
                                                    "name" => "Shayaduzzaman"
                                                );
                                                $send_mail = $common->mail_sender($from_info,$to_info,$subject,$message);
                                                if (!$send_mail){
                                                    $return_object['errors'][] = "Alternative private mail send fail";
                                                }
                                            }

                                        }catch (Exception $exception){
                                            $return_object['errors'][] = "Private mail send fail for ".$exception->getMessage();
                                        }
                                    }
                                    /// access menu and permission part access data entry
                                    if ($controller_type == "admin" or $controller_type == "worker" or $controller_type == "seller"){
                                        //access menus
                                        if ($controller_type == "admin"){
                                            if (isset($validation['estimate_access_menus'])){
                                                $menus_data = $validation['estimate_access_menus'];
                                                // set the user id in estimate access menus
                                                $i = 0;
                                                foreach ($menus_data as $item){
                                                    $menus_data[$i][":user_id"] = $user_id;
                                                    $i++;
                                                }
                                                $columns = "user_id,type,type_option,value,active,time";
                                                $values = ":user_id,:type,:type_option,:value,:active,:time";
                                                try{
                                                    $send = $common->creator("accesses",$columns,$values,$menus_data,true);
                                                    if (!$send){
                                                        $return_object['errors'][] = "Access menus data send fail!";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Access menus error for ".$exception->getMessage();
                                                }
                                            }
                                            else{
                                                $return_object['messages'][] = "Access menus not set ";
                                            }

                                            if (isset($validation['permission_parts'])){
                                                $menus_data = $validation['permission_parts'];
                                                // set the user id in estimate access menus
                                                $i = 0;
                                                foreach ($menus_data as $item){
                                                    $menus_data[$i][":user_id"] = $user_id;
                                                    $i++;
                                                }
                                                $columns = "user_id,type,type_option,value,active,time";
                                                $values = ":user_id,:type,:type_option,:value,:active,:time";
                                                try{
                                                    $send = $common->creator("accesses",$columns,$values,$menus_data,true);
                                                    if (!$send){
                                                        $return_object['errors'][] = "Permission parts data send fail!";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Perimission parts error for ".$exception->getMessage();
                                                }
                                            }
                                            else{
                                                $return_object['messages'][] = "Permission parts not set ";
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
                                                foreach ($parts_data as $item){
                                                    $parts_data[$i][":user_id"] = $user_id;
                                                    $i++;
                                                }
                                                $columns = "user_id,type,type_option,value,active,time";
                                                $values = ":user_id,:type,:type_option,:value,:active,:time";
                                                try{
                                                    $send = $common->creator("accesses",$columns,$values,$parts_data,true);
                                                    if (!$send){
                                                        $return_object['errors'][] = "Permission parts data send fail!";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Permission of branches error for ".$exception->getMessage();
                                                }
                                            }
                                            else{
                                                $return_object['messages'][] = "Permission of branches not set ";
                                            }
                                        }


                                    }
                                    if ($controller_type == "seller" and isset($_REQUEST['speciality'])){
                                        $speciality_entry = array();
                                        $time = $common->custom_time();
                                        foreach ($_REQUEST['speciality'] as $speciality){
                                            $speciality_entry[] = array(
                                                ":user_id" => $user_id,
                                                ":speciality" => $speciality,
                                                ":time" => $time,
                                                ":active" => 1
                                            );
                                        }
                                        if ($speciality_entry){
                                            $columns = "user_id,speciality,active,time";
                                            $values = ":user_id,:speciality,:active,:time";
                                            $speciality_send = $common->creator("specialities",$columns,$values,$speciality_entry,true);
                                            if (!$speciality_send){
                                                $return_object['errors'][] = "Speciality send failed";
                                            }
                                        }
                                    }


                                }
                                else{
                                    $return_object['errors'][] = "Controller data send fail of ".$controller_type;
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

            if ($return_object['status']){
                // duplicate copy in main domain for login from main domain login box
                if (!$common->is_main_domain() and !$as_this_sub_domain){
                    if(!isset($_REQUEST['token_user_registration'])) {
                        $enrole_basic_info_for_main_domain = $this->retriever->controller_enrol_basic_info("admin", $common->main_domain_connection);
                        if (isset($enrole_basic_info_for_main_domain['member_id'])) {
                            $_REQUEST['member_id'] = $enrole_basic_info_for_main_domain['member_id'];

                            $add_in_main_domain = $this->add_controller($controller_type, $common->sub_domain(), $common->main_domain_connection);
                            if (!$add_in_main_domain['status']) {
                                $return_object['status'] = 0;
                                $return_object = $common->merge_return_objects($return_object, $add_in_main_domain);
                            }
                        }
                    }

                }
            }

            $this->retriever->common->connection = $original_connection;
            $this->common->connection = $original_connection;

            return $return_object;
        }

        function add_customer_vendor($user_type="vendor"){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $original_connection = $common->connection;
            if (isset($_REQUEST['registration'])){
                $registration = $_REQUEST['registration'];
                if (!$registration){
                    require_once project_root."controllers/handler/security.php";
                    if ($common->error_in_object($return_object)){
                        return $return_object;
                    }
                }
            }
            else{
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }

            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $user_cookies['logged_branch_id'];

            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $generate_password = "";
            $update_amount = 0;
            $validation = $this->validator->vendor_info_validator($user_type);
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                $member_id = $data[':member_id'];
                $original_request_data = $_REQUEST;
                if (!$data){
                    $return_object['errors'][] = "User data not set";
                }

                $_REQUEST = $original_request_data;
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }

                /// if data come from offline sync request then user id and member id not need to generate
                if (!isset($_REQUEST['from_sync'])){
                    // Make a user id
                    try{
                        $id_maker = new id_maker($user_type,$logged_user_row_id,$device,"","",$common->connection);
                        $user_id = $id_maker->generate_id;
                        if (!$user_id){
                            $return_object['errors'][] = "User id not generated";
                        }
                        else{
                            $data[":user_id"] = $user_id;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                    // check the member id is duplicate? and update the last value
                    try{

                        $member_id_maker = new member_id_maker($user_type,$logged_user_row_id,$device,"",$common->connection);
                        if (!$member_id){
                            $member_id = $member_id_maker->generate_id;
                            if (!$member_id){
                                $return_object['errors'][] = "Member id not generated";
                            }
                            else{
                                $data[':member_id'] = $member_id;
                            }
                        }
                        $sql = " where member_id = :member_id and active != :active ";
                        $sql_data = array(
                            ":member_id" => $member_id,
                            ":active" => 2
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
                else{
                    $user_id = $_REQUEST['user_id'];
                }

                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$common->error_in_object($return_object)){
                    //upload profile image
                    $profile_file_name = "";
                    $upload_profile_image = $common->image_uploader("image","vendor profile",'profile');
                    if ($upload_profile_image['status']){
                        $upload_data = $upload_profile_image['upload_data'];
                        $profile_file_name = $upload_data['file_path'];
                    }
                    //upload nid image
                    $nid_file_name = "";
                    $upload_nid_image = $common->image_uploader("nid","vendor nid");
                    if ($upload_nid_image['status']){
                        $upload_data = $upload_nid_image['upload_data'];
                        $nid_file_name = $upload_data['file_path'];
                    }
                    //upload trade_license image
                    $trade_license_file_name = "";
                    $upload_trade_license_image = $common->image_uploader("trade_license","vendor trade_license");
                    if ($upload_trade_license_image['status']){
                        $upload_data = $upload_trade_license_image['upload_data'];
                        $trade_license_file_name = $upload_data['file_path'];
                    }

                    if (!isset($_REQUEST['from_sync'])) {
                        //first assign last update for user id maker,member id maker
                        //id maker
                        try {
                            $status = $id_maker->update();
                            if (!$status->status) {
                                $return_object['errors'][] = "Id maker not update";
                            }
                        } catch (Exception $exception) {
                            $return_object['errors'][] = "id maker last update assign fail for " . $exception->getMessage();
                        }
                        //member id maker
                        try {
                            $status = $member_id_maker->update($update_amount);
                            if (!$status->status) {
                                $return_object['errors'][] = "Member id maker not update";
                            }
                        } catch (Exception $exception) {
                            $return_object['errors'][] = "id maker last update assign fail for " . $exception->getMessage();
                        }
                    }


                    // send the user data
                    $columns = "user_id,member_id,name,company_name,email,mobile,address_line_1,address_line_2,active,time,image,area,nid,trade_license,balance,business_category,ware_house_type,second_contact,contact_person,sales_person,bangla_company_name,english_address,alternate_name,branch_id,birth_date,gender";
                    $values = ":user_id,:member_id,:name,:company_name,:email,:mobile,:address_line_1,:address_line_2,:active,:time,:image,:area,:nid,:trade_license,:balance,:business_category,:ware_house_type,:second_contact,:contact_person,:sales_person,:bangla_company_name,:english_address,:alternate_name,:branch_id,:birth_date,:gender";
                    $data[':image'] = $profile_file_name;
                    $data[':nid'] = $nid_file_name;
                    $data[':trade_license'] = $trade_license_file_name;
                    $data[':branch_id'] = $logged_branch_id;


                    if (!$return_object['errors'] and !$return_object['messages']){
                        if ($data){
                            try{
                                $send = $common->creator("customer_vendors",$columns,$values,$data);
                                if ($send){
                                    // if this request from main domain and user type customer
                                    $customer_member_id = $member_id;

                                    $common->connection = $original_connection;
                                    $software_info = $this->retriever->settings_by_controller();
                                    if ($software_info['offline']['active']) {
                                        /// get user info for offline save
                                        $customer_data_for_offline = $this->other->customer_data_for_offline($user_id);
                                        $return_object = array_merge($return_object, $customer_data_for_offline);
                                    }

                                    /// record for activities this task
                                    try{
                                        $record = $common->add_activities("add_$user_type",$user_id);
                                        if (!$record){
                                            $return_object['errors'][] = "Activity record failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                    }
                                    if (!$common->error_in_object($return_object)){
//                                        $return_object['messages'][] = "Data successfully added.";
                                        $return_object['status'] = 1;
                                        $return_object['member_id'] = $customer_member_id;
                                        $return_object['user_id'] = $user_id;
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "User data send fail of ";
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
        function customer_registration($controller_type = "customer_controller",$connection = null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $common = $this->common;

            $this->validator->common->connection = $common->connection;
            $validation = $this->validator->customer_controller_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $_REQUEST['registration'] = true;
                /// requirement of controller
                $next_seller_info = $this->retriever->next_member_id("customer_controller");
                if ($next_seller_info['status']){
                    $_REQUEST['member_id'] = $next_seller_info['member_id'];
                    $_REQUEST['designation'] = 'customer controller';
                    $_REQUEST['maximum_device_allow'] = '100000';
                    $_REQUEST['active'] = '1';

                    $_REQUEST['second_contact'] = "";
                    $_REQUEST['contact_number'] = $_REQUEST['mobile'];
                    $_REQUEST['joining_date'] = "";
                    $_REQUEST['basic_salary'] = "";
                    $_REQUEST['blood_group'] = "";
                    $_REQUEST['department'] = "";
                    $_REQUEST['login_schedule_switch'] = "0";
                    $_REQUEST['login_schedule'] = "";
                    $_REQUEST['signature_switch'] = 0;
                    $_REQUEST['incharge_person'] = "";
                    $login_info_validation = $this->validator->controller_info_validator("customer_controller");
                    if (!$login_info_validation['status']){
                        $return_object = $common->merge_return_objects($return_object,$login_info_validation);
                    }
                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$next_seller_info);
                }

                if (!$common->error_in_object($return_object)){
                    $add_seller = $this->add_controller("customer_controller");
                    if ($add_seller['status']){
                        /// requirement for customer
                        $next_customer_info = $this->retriever->next_member_id("customer");
                        if ($next_customer_info['status']){
                            $_REQUEST['member_id'] = $next_customer_info['member_id'];
                            $_REQUEST['company_name'] = $_REQUEST['name'];
                            $_REQUEST['bangla_company_name'] = $_REQUEST['name'];
                            $_REQUEST['address_line_1'] = $_REQUEST['address'];
                            $add_customer = $this->add_customer_vendor("customer");
                            if ($add_customer['status']){
                                $return_object['member_id'] = $add_customer['member_id'];
                                $return_object['status'] = 1;
                                /// update controller id of this this customer
                                $sql = "controller_id = :controller_id where user_id = :user_id";
                                try{
                                    $update = $common->modifier("customer_vendors",$sql,array(
                                        ":controller_id" => $add_seller['user_id'],
                                        ":user_id" => $add_customer['user_id'],
                                    ));
                                    if (!$update){
                                        $return_object['errors'][] = "Controller id not updated";
                                        $return_object['status'] = 0;
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                            else{
                                $return_object = $common->merge_return_objects($return_object,$add_customer);
                            }
                        }

                        $return_object['controller_member_id'] = $add_seller['member_id'];

                    }
                    else{
                        $return_object = $common->merge_return_objects($return_object,$add_seller);
                    }
                }

            }
            $this->common->connection = $original_connection;
            $this->validator->common->connection = $original_connection;
            return $return_object;
        }
        function set_appointment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $common = $this->common;

            $this->validator->common->connection = $common->connection;
            $validation = $this->validator->appointment_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $data = $validation['data'];
                /// requirement of controller
                $check_sql = "where start_time = :start_time and end_time = :end_time and branch_id =:branch_id and doctor_id = :doctor_id and (active = :pending or active=:done)";
                $check_available = $common->retriever("appointments","id",$check_sql,array(
                    ":start_time" => $data[':start_time'],
                    ":end_time" => $data[':end_time'],
                    ":branch_id" => $data[':branch_id'],
                    ":doctor_id" => $data[':doctor_id'],
                    ":pending" => 0,
                    ":done" => 1,
                ));
                $return_object['exist'] = 0;
                if ($check_available){
                    $return_object['exist'] = 1;
                    $return_object['messages'][] = "Booked at this time!";
                }

                if (!$common->error_in_object($return_object)){
                    $columns = "branch_id,receiver_id,doctor_id,start_time,end_time,active,time";
                    $values = ":branch_id,:receiver_id,:doctor_id,:start_time,:end_time,:active,:time";
                    try{
                        $save = $common->creator("appointments",$columns,$values,$data);
                        if ($save){
                            $check_global_patients = $common->retriever("global_patients","*","where doctor_id = :doctor_id and receiver_id = :receiver_id",array(
                                ":doctor_id" => $data[':doctor_id'],
                                ":receiver_id" => $data[':receiver_id'],
                            ));
                            if (!$check_global_patients){
                                $columns = "doctor_id,receiver_id,active,time";
                                $values = ":doctor_id,:receiver_id,:active,:time";
                                $save = $common->creator("global_patients",$columns,$values,array(
                                    ":doctor_id" => $data[':doctor_id'],
                                    ":receiver_id" => $data[':receiver_id'],
                                    ":time" => $common->custom_time(),
                                    ":active" => 1,
                                ));
                            }
                            $return_object['status'] = 1;
                            $return_object['messages'][] = "We are successfully set your appointment";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            return $return_object;
        }

        function add_tag($type){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['tags'])){
                if ($type){
                    try{
                        $tag = $_REQUEST['tags'];
                        $tags = explode(",",$tag);
                        $join_list_of_tags = array();
                        foreach ($tags as $tag_name){
                            $join_list_of_tags[] = "'".$tag_name."'";
                        }

                        $in_tags = join(",",$join_list_of_tags);
                        $find_sql = "where tag in($in_tags) and type=:type and active=:active";
                        $find_sql_data = array(
                            ":type" => $type,
                            ":active" => 1
                        );
                        $find_data = $this->common->retriever("tags","*",$find_sql,$find_sql_data,true);
                        foreach ($find_data as $tag_info){
                            $tag_name = $tag_info['tag'];
                            $index = $this->common->index_number_in_list($tags,$tag_name);

                            if (strlen($index)){
                                array_splice($tags,$index,1);
                            }
                        }

                        $entries = array();
                        foreach ($tags as $tag_name){
                            $data = array(
                                ":tag" => $tag_name,
                                ":type" => $type,
                                ":active" => 1
                            );
                            $entries[] = $data;
                        }
                        $columns = "tag,type,active";
                        $values = ":tag,:type,:active";

                        $send = $this->common->creator("tags",$columns,$values,$entries,true);
                        if ($send){
                            $new_tags = array();
                            foreach ($tags as $tag_name){
                                $new_tags[] = "'".$tag_name."'";
                            }
                            $new_join = join(",",$new_tags);
                            $find_sql = "where tag in($new_join) and type=:type and active=:active";
                            $find_sql_data = array(
                                ":type" => $type,
                                ":active" => 1
                            );
                            $new_find_data = $this->common->retriever("tags","*",$find_sql,$find_sql_data,true);
                            $return_object['status']=1;
                            $return_object['data'] = $new_find_data;
                        }
                    }catch (Exception $exception){
                        $return_object[][]= "Data not save for ".$exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Type undefined";
                }
            }
            else{
                $return_object['messages'][] = "Tag name empty";
            }
            return $return_object;

        }
        function add_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $name = $parent_id = "";
            if (isset($_REQUEST['name'])){
                if ($_REQUEST['name']){
                    /// check parent id and data existence
                    if (!isset($_REQUEST['parent_id'])){
                        $return_object['messages'][] = "Parent not set";
                    }
                    else{
                        // check existence
                        $name = $_REQUEST['name'];
                        $parent_id = $_REQUEST['parent_id'];
                        $sql = "where name=:name and parent_id=:parent_id and active!=:active";
                        $sql_data = array(
                            ":name" => $name,
                            ":parent_id" => $parent_id,
                            ":active" => 2,
                        );
                        $check = $this->common->retriever("categories","id",$sql,$sql_data);
                        if ($check){
                            $return_object['messages'][] = "Category name already exist";
                            return $return_object;
                        }
                    }
                    if ($this->common->error_in_object($return_object)){
                        return $return_object;
                    }

                    try{
                        $columns = "name,parent_id,active,time";
                        $values = ":name,:parent_id,:active,:time";
                        $data = array(
                            ":name" => $name,
                            ":parent_id" => $parent_id,
                            ":active" => 1,
                            ":time" => $this->common->custom_time()
                        );
                        $send = $this->common->creator("categories",$columns,$values,$data);
                        if ($send){
                            $row_id = $this->common->connection->lastInsertId();
                            $return_object['status']=1;
                            $return_object['data'] = array(
                                "title" => $name.' <i class="material-icons edit" data-id="'.$row_id.'" data-uk-tooltip="" title="Edit">create</i>'.' <i class="material-icons delete" data-id="'.$row_id.'" data-uk-tooltip="" title="Delete">delete_forever</i>',
                                "key" => $row_id
                            );
                        }
                    }catch (Exception $exception){
                        $return_object[][]= "Data not save for ".$exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Category name empty";
                }
            }
            else{
                $return_object['messages'][] = "Undefined category";
            }
            return $return_object;

        }

        function add_map_source($source_type,$check_exist=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $is_main_domain = $this->common->is_main_domain();
            $name = $parent_id = "";
            if (!$source_type){
                $return_object['errors'][] = "Source type not defined";
            }

            if (isset($_REQUEST['name'])){
                if ($_REQUEST['name']){
                    $additional_name = "";
                    $comment = $_REQUEST['comment'];
                    $icon = $_REQUEST['icon'];
                    $transaction_type = $_REQUEST['transaction_type'];
                    $negative = 0;
                    if (isset($_REQUEST['negative'])){
                        $negative = $_REQUEST['negative'];
                    }


                    if (!$icon){
                        $icon = '<i class="material-icons">play_arrow</i>';
                    }
                    $fixed = 0;
                    if (isset($_REQUEST['fixed'])){
                        $fixed = $_REQUEST['fixed'];
                    }
                    $accounts_category = null;
                    if (isset($_REQUEST['accounts_category'])){
                        $accounts_category = $_REQUEST['accounts_category'];
                    }
                    $dependency = null;
                    if (isset($_REQUEST['dependency'])){
                        $dependency = $_REQUEST['dependency'];
                    }



                    /// check parent id and data existence
                    if (!isset($_REQUEST['parent_id'])){
                        $return_object['messages'][] = "Parent not set";
                    }
                    else{
                        // check existence
                        $request_name = $_REQUEST['name'];
                        $name = $request_name;
                        while (true){
                            $parent_id = $_REQUEST['parent_id'];
                            $sql = "where name=:name and parent_id=:parent_id and active!=:active and source_type=:source_type  and 
                            category_id = :category_id";
                            $sql_data = array(
                                ":name" => $name,
                                ":parent_id" => $parent_id,
                                ":active" => 2,
                                ":source_type" => $source_type,
                                ":category_id" => $accounts_category,
                            );

                            $check = $this->common->retriever("map_sources","id",$sql,$sql_data);
                            if ($check){
                                $random_string = $this->common->generateRandomString(5);
                                $name = $request_name." ".$random_string;
                            }
                            else{
                                break;
                            }
                        }


                        if (isset($_REQUEST['additional_name'])){
                            $additional_name = $_REQUEST['additional_name'];
                            if ($additional_name){

                                $parent_info = $this->retriever->map_source_by_id($parent_id);
                                if ($parent_info){
                                    if (strtolower($parent_info['name']) == "sales taxes" and strtolower($parent_info['parent_name']) == 'liabilities'){
                                        if (!preg_match("/^[0-9]+%?$/",$additional_name)){
                                            $return_object['messages'][] = "Invalid format! Format should be ( xx.. or xx..%)";
                                        }
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "Parent info not found";
                                }

                            }
                        }
                    }

                    if ($this->common->error_in_object($return_object)){
                        return $return_object;
                    }

                    try{
                        $advance_type = null;
                        if (isset($_REQUEST['advance_type'])){
                            $advance_type = $_REQUEST['advance_type'];
                        }
                        $columns = "name,parent_id,active,time,comment,source_icon,source_type,transaction_type,negative,fixed,advance_type,category_id,dependency,additional_name";
                        $values = ":name,:parent_id,:active,:time,:comment,:icon,:source_type,:transaction_type,:negative,:fixed,:advance_type,:category_id,:dependency,:additional_name";
                        $data = array(
                            ":name" => $name,
                            ":parent_id" => $parent_id,
                            ":comment" => $comment,
                            ":icon" => $icon,
                            ":active" => 1,
                            ":source_type" => $source_type,
                            ":transaction_type" => $transaction_type,
                            ":time" => $this->common->custom_time(),
                            ":negative" => $negative,
                            ":fixed" => $fixed,
                            ":advance_type" => $advance_type,
                            ":category_id" => $accounts_category,
                            ":dependency" => $dependency,
                            ":additional_name" => $additional_name,
                        );


                        $input_name = $name;
                        $send = $this->common->creator("map_sources",$columns,$values,$data);
                        if ($send){
                            $row_id = $this->common->connection->lastInsertId();
                            /// if parent id not zero debit and credit automatically save
                            $childes = array();
                            $debit_data = array();
                            $credit_data = array();
                            if (!$transaction_type){
                                if ($parent_id and $source_type == "document"){
                                    // add automatically credit
                                    $credit_name = $name." (positive)";
                                    $data[":name"] = $credit_name;
                                    if ($additional_name){
                                        $data[":additional_name"] = $additional_name." (positive)";
                                    }

                                    $data[":parent_id"] = $row_id;
                                    $data[":transaction_type"] = "credit";
                                    $data[":icon"] = '<i class="material-icons">assignment_return</i>';
                                    $data[":fixed"] = $fixed;

                                    try{
                                        $send_credit = $this->common->creator("map_sources",$columns,$values,$data);
                                        if ($send_credit){
                                            $credit_id = $this->common->connection->lastInsertId();
                                            $credit_title = $credit_name;
                                            if ($is_main_domain){
                                                $credit_title .= ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
                                            }
                                            $credit_title .= ' <i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                                            $credit_data = array(
                                                "title" => $credit_title,
                                                "key" => $credit_id,
                                                "transaction_type" => "credit",
                                            );
                                            $childes[] = $credit_data;
                                        }
                                        else{
                                            $return_object['errors'][] = "credit data save fail";
                                        }
                                    }catch (Exception $exception){
                                        $return_object[][]= "credit data not save for ".$exception->getMessage();
                                    }

                                    // add automatically debit
                                    $debit_name = $name." (negative)";
                                    $data[":name"] = $debit_name;
                                    if ($additional_name){
                                        $data[":additional_name"] = $additional_name." (negative)";
                                    }
                                    $data[":parent_id"] = $row_id;
                                    $data[":transaction_type"] = "debit";
                                    $data[":icon"] = '<i class="material-icons">assignment_returned</i>';
                                    $data[":fixed"] = $fixed;

                                    try{
                                        $send_debit = $this->common->creator("map_sources",$columns,$values,$data);
                                        if ($send_debit){
                                            $debit_id = $this->common->connection->lastInsertId();
                                            $debit_title = $debit_name;
                                            if ($is_main_domain){
                                                $debit_title .= ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
                                            }
                                            $debit_title .= ' <i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';

                                            $debit_data = array(
                                                "title" => $debit_title,
                                                "key" => $debit_id,
                                                "transaction_type" => "debit",
                                            );
                                            $childes[] = $debit_data;
                                        }
                                        else{
                                            $return_object['errors'][] = "$name data save fail";
                                        }
                                    }catch (Exception $exception){
                                        $return_object[][]= "$name data not save for ".$exception->getMessage();
                                    }
                                }
                            }

                            $return_object['status']=1;
                            $credit_id = $this->common->connection->lastInsertId();

                            $input_title = $input_name;
                            if ($is_main_domain){
                                $input_title .= ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
                            }
                            $input_title .= ' <i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';

                            $return_object['data'] = array(
                                "title" => $input_title,
                                "key" => $row_id,
                            );
                            if ($childes){
                                $return_object['data']['children'] = $childes;
                            }

                            /// record for activities this task
                            $activity = "add_".$source_type."_source";
                            try{
                                $record = $this->common->add_activities($activity,$row_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }

                        }
                    }catch (Exception $exception){
                        $return_object[][]= "Data not save for ".$exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Source name empty";
                }
            }
            else{
                $return_object['messages'][] = "Undefined source";
            }
            return $return_object;

        }
        function add_item(){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $user_cookies['logged_branch_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $generate_password = "";
            $update_amount = 0;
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
                if (!$logged_branch_id){
                    $return_object['errors'][] = "Undefined branch";
                }

                // Make a item id
                try{
                    $id_maker = new id_maker("item",$logged_user_row_id,$device,"","",$common->connection);
                    $user_id = $id_maker->generate_id;
                    if (!$user_id){
                        $return_object['errors'][] = "Item id not generated";
                    }
                    else{
                        $data[":item_id"] = $user_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                if(!$common->error_in_object($return_object)){
                    //upload trade_license image
                    $item_image = "";
                    $upload_image = $common->image_uploader("image","item",'item');
                    if ($upload_image['status']){
                        $upload_data = $upload_image['upload_data'];
                        $item_image = $upload_data['file_path'];
                    }
                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }



                    if (!$common->error_in_object($return_object)){

                        // send the item data
                        $columns = "item_id,name,code,category,selling_price,purchase_price,offer_price,
                        barcode,image,notification_switch,notification_amount,vat_type,vat_amount,
                        sale_labor_cost_type,sale_labor_cost_amount,
                        purchase_labor_cost_type,purchase_labor_cost_amount,
                        sale_commission_type,sale_commission_amount,purchase_commission_type,
                        purchase_commission_amount,active,time,branch_id,for_sale,for_purchase,stock_trace,
                        first_in_first_out,average_price_day,tax_account_id,brand,group_id,alternate_name,model_number,
                        bangla_item_name,weight_per_unit,short_description,description,video,cash_back";
                        $values = ":item_id,:name,:code,:category,:selling_price,:purchase_price,:offer_price,
                        :barcode,:image,:notification_switch,:notification_amount,:vat_type,:vat_amount,
                        :sale_labor_cost_type,:sale_labor_cost_amount,
                        :purchase_labor_cost_type,:purchase_labor_cost_amount,
                        :sale_commission_type,:sale_commission_amount,:purchase_commission_type,
                        :purchase_commission_amount,:active,:time,:branch_id,:for_sale,:for_purchase,:stock_trace,
                        :first_in_first_out,:average_price_day,:account_id,:brand,:group_id,:alternate_name,:model_number,
                        :bangla_item_name,:weight_per_unit,:short_description,:description,:video,:cash_back";

                        $data[':branch_id'] = $logged_branch_id;


                        /// make item unit
                        $unit_id = null;
                        try{
                            $item_unit = $_REQUEST['item_unit'];
                            $unit_columns = "item_id,unit_name,unit_amount,active,time";
                            $unit_values = ":item_id,:unit_name,:unit_amount,:active,:time";
                            $unit_data = array(
                                ":item_id" => $user_id,
                                ":unit_name" => $item_unit,
                                ":unit_amount" => 1,
                                ":active" => 1,
                                ":time" => $common->custom_time(),
                            );
                            $send_data = $common->creator("item_units",$unit_columns,$unit_values,$unit_data);
                            if (!$send_data){
                                $return_object['errors'][] = "Item unit create failed";
                                return $return_object;
                            }
                            else{
                                $unit_id = $this->common->connection->lastInsertId();
                                $columns .= ",default_unit_id,preview_unit_id";
                                $values .= ",:default_unit_id,:preview_unit_id";
                                $data[":default_unit_id"] = $unit_id;
                                $data[":preview_unit_id"] = $unit_id;
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                        if ($item_image){
                            $data[':image'] = $item_image;
                        }

                        try {
                            $item_id = $user_id;
                            $send = $common->creator("items", $columns, $values, $data);
                            if ($send) {
                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['item_id'] = $item_id;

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

                                // if multiple branch switch off then auto add item in branch items
                                $software_info = $this->retriever->software_info();
                                if (!$software_info['multiple_branch']){
                                    $_REQUEST['item_id'] = $item_id;
                                    $_REQUEST['quantity'] = 0;
                                    $_REQUEST['item_unit'] = $unit_id;
                                    $_REQUEST['date'] = date("Y-m-d");
                                    $_REQUEST['assign'] = 0;
                                    $_REQUEST['price'] = $data[':purchase_price'];
                                    $item_to_branch = $this->add_item_to_branch();
                                    $return_object = $common->merge_return_objects($return_object,$item_to_branch);
                                }
                                else{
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

                                    if ($branch_ids){
                                        foreach ($branch_ids as $line_branch_id){
                                            $_REQUEST['item_id'] = $item_id;
                                            $_REQUEST['branch_id'] = $line_branch_id;
                                            $_REQUEST['quantity'] = 0;
                                            $_REQUEST['item_unit'] = $unit_id;
                                            $_REQUEST['date'] = date("Y-m-d");
                                            $_REQUEST['assign'] = 0;
                                            $_REQUEST['price'] = $data[':purchase_price'];
                                            $item_to_branch = $this->add_item_to_branch();
                                            $return_object = $common->merge_return_objects($return_object,$item_to_branch);

                                        }

                                    }
                                }

                                $software_info = $this->retriever->settings_by_controller();
                                if ($software_info['offline']['active']) {
                                    //// get item data for offline save
                                    $item_data_for_offline = $this->other->item_data_for_offline($item_id);
                                    $return_object = array_merge($return_object, $item_data_for_offline);
                                }


                                /// record for activities this task

                                try{
                                    $record = $common->add_activities("add_item",$user_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Item add fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Item data save fail for ".$exception->getMessage();
                        }

                    }
                }

            }

            return $return_object;
        }
        function add_drug(){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $user_cookies['logged_branch_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $drug_id = "";
            $update_amount = 0;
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
                    $return_object['errors'][] = "Drug data not set";
                }

                // Make a drug id
                try{
                    $id_maker = new id_maker("drug",$logged_user_row_id,$device,"","",$common->connection);
                    $drug_id = $id_maker->generate_id;
                    if (!$drug_id){
                        $return_object['errors'][] = "drug id not generated";
                    }
                    else{
                        $data[":drug_id"] = $drug_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                if(!$common->error_in_object($return_object)){
                    //upload trade_license image
                    $drug_image = "";
                    $upload_image = $common->image_uploader("image","drug",'drug');
                    if ($upload_image['status']){
                        $upload_data = $upload_image['upload_data'];
                        $drug_image = $upload_data['file_path'];
                    }
                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }



                    if (!$common->error_in_object($return_object)){

                        // send the drug data
                        $columns = "user_id,drug_id,name,genetic_name,company_name,global,image,time,active";
                        $values = ":user_id,:drug_id,:name,:genetic_name,:company_name,:global,:image,:time,:active";
                        $data[':user_id'] = $common->logged_user_id();


                        if ($drug_image){
                            $data[':image'] = $drug_image;
                        }

                        try {
                            $send = $common->creator("drugs", $columns, $values, $data);
                            if ($send) {
                                $strength_entries = array();
                                foreach ($_REQUEST['strengths'] as $strength){
                                    $strength_entries[] = array(
                                        ":drug_id" => $drug_id,
                                        ":strength" => $strength,
                                        ":time" => $common->custom_time(),
                                        ":active" => 1,
                                    );
                                }
                                if ($strength_entries){
                                    $columns = "drug_id,strength,time,active";
                                    $values = ":drug_id,:strength,:time,:active";
                                    $save_strength = $common->creator("drug_strengths",$columns,$values,$strength_entries,true);
                                }

                                $drug_type_entries = array();
                                foreach ($_REQUEST['drug_types'] as $drug_type){
                                    $drug_type_entries[] = array(
                                        ":drug_id" => $drug_id,
                                        ":drug_type" => $drug_type,
                                        ":time" => $common->custom_time(),
                                        ":active" => 1,
                                    );

                                }
                                if ($drug_type_entries){
                                    $columns = "drug_id,drug_type,time,active";
                                    $values = ":drug_id,:drug_type,:time,:active";
                                    $save_drug_type = $common->creator("drug_types",$columns,$values,$drug_type_entries,true);
                                }

                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['drug_id'] = $drug_id;

                            }
                            else{
                                $return_object['errors'][] = "drug add fail ";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "drug data save fail for ".$exception->getMessage();
                        }

                    }
                }

            }

            return $return_object;
        }


        function mapping(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['document_source_id']) and isset($_REQUEST['account_source_ids']) and isset($_REQUEST['accounts_map'])){
                try{
                    $default_transaction_method = "accural_paid_unpaid";
                    $document_source = $_REQUEST['document_source_id'];
                    $account_source = $_REQUEST['account_source_ids'];
                    $accounts_map = $_REQUEST['accounts_map'];
                    $columns = "document_source,account_source,active,accounts_map,transaction_method";
                    $values = ":document_source,:account_source,:active,:accounts_map,:transaction_method";
                    $data_list = array();
                    $account_source_ids = json_decode($account_source);
                    foreach ($account_source_ids as $source){
                        $data = array(
                            ":document_source" => $document_source,
                            ":account_source" => $source,
                            ":active" => 1,
                            ":accounts_map" => $accounts_map,
                            ":transaction_method" => $default_transaction_method,
                        );
                        $data_list[] = $data;
                    }

                    $send = $this->common->creator("mapping",$columns,$values,$data_list,true);
                    if ($send){
                        $return_object['status']=1;
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("accounts_mapping",$document_source);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                }catch (Exception $exception){
                    $return_object[][]= "Data not save for ".$exception->getMessage();
                }
            }
            else{
                $return_object['messages'][] = " Information  empty";
            }
            return $return_object;
        }
        function add_tree(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['parent_id'])){
                $parent_id = $_REQUEST['parent_id'];
                if (isset($_REQUEST['childes'])){
                    try{
                        $childes = $_REQUEST['childes'];
                        $data_list = array();
                        $delete_list = array();
                        $columns = "user_id,parent_id,time";
                        $values = ":user_id,:parent_id,:time";
                        $join_list = array();
                        foreach ($childes as $child){
                            $data = array(
                                ":time" => $this->common->custom_time(),
                                ":user_id" => $child,
                                ":parent_id" => $parent_id
                            );
                            $data_list[] = $data;
                            $join_list[] = "'".$child."'";
                        }
                        $join = join(",",$join_list);
                        //// check which data is already exist
                        $sql = "where parent_id=:parent_id ";
                        $sql_data = array(
                            ":parent_id" => $parent_id
                        );
                        $find_data = $this->common->retriever("tree","*",$sql,$sql_data,true);

                        /// remove existence data
                        foreach ($find_data as $exit){
                            $exist_user_id = $exit['user_id'];
                            $index = $this->common->index_number_in_array($data_list,":user_id",$exist_user_id);
                            if (strlen($index)){
                                array_splice($data_list, $index, 1);
                            }
                            else{
                                $delete_list[] = "'".$exist_user_id."'";
                            }
                        }
                        if ($data_list){
                            $send = $this->common->creator("tree",$columns,$values,$data_list,true);
                            if ($send){
                                $return_object['status']=1;
                            }
                        }
                        else{
                            $return_object['messages'][] = "Already saved";
                            $return_object['status'] = 1;

                        }
                        if ($delete_list){
                            $join = join(",",$delete_list);
                            $sql = "where parent_id=:parent_id and user_id in ($join)";
                            $sql_data = array(
                                ":parent_id" => $parent_id
                            );
                            try{
                                $delete = $this->common->deleter("tree",$sql,$sql_data);
                                if (!$delete){
                                    $return_object['status'] = 0;
                                    $return_object['errors'][] = "Before data delete fail";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Before data not deleted for ".$exception->getMessage();
                            }

                        }
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("position_manage",$parent_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }

                    }catch (Exception $exception){
                        $return_object[][]= "Data not save for ".$exception->getMessage();
                    }
                }
                else{
                    //// find out any child of this parent
                    $sql = "where parent_id=:parent_id ";
                    $sql_data = array(
                        ":parent_id" => $parent_id
                    );
                    try{
                        $delete = $this->common->deleter("tree",$sql,$sql_data);
                        if (!$delete){
                            $return_object['status'] = 0;
                            $return_object['errors'][] = "Before data delete fail";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Before data not deleted for ".$exception->getMessage();
                    }

                    /// record for activities this task
                    try{
                        $record = $this->common->add_activities("position_manage_clear",$parent_id);
                        if (!$record){
                            $return_object['errors'][] = "Activity record failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                    }
                    $return_object['status'] = 1;
                }

            }
            else{
                $return_object['messages'][] = " Information  empty";
            }
            return $return_object;

        }

        function add_invoice_bill($just_calculation=false,$auto_payment_switch=true,$pos=false,$document_raw_info=array(),$stock_adjustment=true){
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

            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();

            if (isset($_REQUEST['document_branch_id'])){
                $logged_branch_id = $_REQUEST['document_branch_id'];
            }

            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $document_sub_type = "";
            $validation = $this->validator->invoice_bill_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $invoice_bill_data = $validation['data'];
                if (!$invoice_bill_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $document_type = $invoice_bill_data['document_type'];
                    $type_option = $invoice_bill_data['type_option'];

                    $invoice_bill_items = array();
                    /// transport items
                    $transport_items = array();
                    if (isset($_REQUEST['transport'])){
                        $transport_ids = $_REQUEST['transport'];
                        $cost_types = $_REQUEST['cost_type'];
                        $amounts = $_REQUEST['amount'];
                        $t_i = 0;
                        foreach($transport_ids as $transport_id){
                            $cost_type = $cost_types[$t_i];
                            $amount = $amounts[$t_i];
                            $transport_items[] = array(
                                "transport_id" => $transport_id,
                                "amount" => $amount,
                                "cost_type" => $cost_type,
                            );
                            $t_i++;
                        }

                    }
                    $invoice_bill_data['transport_items'] = $transport_items;

                    /// validate and get items first
                    $items_validator = $this->other->invoice_bill_items_of_form($pos);
                    if (!$items_validator['status']){
                        $messages = $items_validator['messages'];
                        $errors = $items_validator['errors'];
                        $return_object['errors'] = $errors;
                        $return_object['messages'] = $messages;
                        return $return_object;
                    }
                    else{
                        ////// get items of invoice_bill
                        if (isset($items_validator['data'])){
                            $invoice_bill_items = $items_validator['data'];
                            $invoice_bill_data['items'] = $invoice_bill_items;

                            try{
                                $calculation = $common->invoice_bill_calculation($invoice_bill_data);
                                if ($just_calculation){
                                    return $calculation;
                                }
                                $invoice_bill_data["total_info"] = $calculation;

                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                                return $return_object;
                            }

                        }

                    }
                    if ($just_calculation){
                        return false;
                    }

                    /// check required information has been exist
                    if (isset($invoice_bill_data['items']) and isset($invoice_bill_data['total_info'])){
                        /// create document
                        try{

                            $document_sub_type = $type_option;
                            /// document date by issue date
                            $date_time = $common->custom_time();
                            if (isset($_REQUEST['issue_date'])){
                                $time = $common->text_date_time("H:i:s",$date_time);
                                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                            }
                            $support_files = array();

                            $document_creator = $common->document_creator($document_type,$type_option,$logged_branch_id,$document_raw_info);
                            if ($document_creator){
                                $document_row_id = $document_creator["row_id"];
                                $document_id = $document_creator["document_id"];
                                $total_info = $invoice_bill_data["total_info"];
                                $invoice_bill_sql_data = array(
                                    ":document_row_id" => $document_row_id,
                                    ":receiver_id" => $invoice_bill_data['receiver_id'],
                                    ":grand_total" => $total_info['grand_total'],
                                    ":actual_total_price" => $total_info['actual_total_price'],
                                    ":total_vat" => $total_info['total_vat'],
                                    ":total_labor_cost" => $total_info['total_labor_cost'],
                                    ":total_transport_cost" => $total_info['total_transport_cost'],
                                    ":total_commission" => $total_info['total_commission'],
                                    ":total_cash_back" => $total_info['total_cash_back'],
                                    ":net_payable_amount" => $total_info['net_payable_amount'],
                                    ":round_amount" => $total_info['round_amount'],
                                    ":issue_date" => $invoice_bill_data['issue_date'],
                                    ":due_day" => $invoice_bill_data['due_day'],
                                    ":due_date" => $invoice_bill_data['due_date'],
                                    ":note" => $invoice_bill_data['note'],
                                    ":memo_number" => $invoice_bill_data['memo_number'],
                                    ":sales_coordinator" => $invoice_bill_data['sales_coordinator'],
                                    ":discount" => $invoice_bill_data['discount'],
                                    ":discount_type" => $invoice_bill_data['discount_type'],
                                    ":flat_discount" => $total_info['discount'],
                                    ":active" => 1,
                                    ":time" => $date_time,
                                    ":total_paid_amount" => 0,
                                    ":creator_id" => $logged_user_id,
                                    ":payment_modes" => "",
                                    ":bank_reconciliation" => 0,
                                    ":image" => "",
                                    ":notify_date" => $invoice_bill_data['notify_date'],
                                    ":item_discounts" => json_encode($total_info['item_discounts']),
                                    ":total_purchase_price" => $total_info['total_purchase_price'],
                                    ":bonus_total" => $total_info['total_bonus_amount'],
                                    ":shipping_address" => isset($_REQUEST['shipping_address']) ? $_REQUEST['shipping_address'] : "",
                                    ":courier" => isset($_REQUEST['courier_id']) ? $_REQUEST['courier_id'] : "",
                                    ":courier_area" => isset($_REQUEST['area']) ? $_REQUEST['area'] : "",


                                );



                                //// send invoice_bill data
                                $invoice_bill_columns = "document_row_id,receiver_id,grand_total,actual_total_price,
                                total_labor_cost,total_transport_cost,total_commission,notify_date,
                                net_payable_amount,round_amount,issue_date,due_day,due_date,note,discount,discount_type,
                                flat_discount,active,time,total_paid_amount,creator_id,total_vat,payment_modes,bank_reconciliation,
                                item_discounts,total_purchase_price,image,memo_number,sales_coordinator,bonus_total,total_cash_back,
                                shipping_address,courier_id,courier_area";

                                $invoice_bill_values = ":document_row_id,:receiver_id,:grand_total,:actual_total_price,
                                :total_labor_cost,:total_transport_cost,:total_commission,:notify_date,
                                :net_payable_amount,:round_amount,:issue_date,:due_day,:due_date,:note,:discount,:discount_type,
                                :flat_discount,:active,:time,:total_paid_amount,:creator_id,:total_vat,:payment_modes,:bank_reconciliation,
                                :item_discounts,:total_purchase_price,:image,:memo_number,:sales_coordinator,:bonus_total,:total_cash_back,
                                :shipping_address,:courier,:courier_area";


                                try{
                                    $send_invoice_bill = $common->creator("invoice_bills",$invoice_bill_columns,$invoice_bill_values,$invoice_bill_sql_data);
                                    if (!$send_invoice_bill){
                                        $return_object['errors'][] = "invoice_bill data send failed";
                                    }
                                    else{
                                        $invoice_bill_items_sql_data = array();
                                        $item_ids = array();

                                        /// too document base stock data for average price/stock value
                                        $document_base_stocks_entries = array();
                                        $document_base_stocks_items = array();/// for invoice
                                        foreach ($invoice_bill_items as $item_info){
                                            $new_object = array(
                                                ":document_row_id" => $document_row_id,
                                                ":item_id" => $item_info['item_id'],
                                                ":unit_id" => $item_info['unit_id'],
                                                ":quantity" => $item_info['quantity'],
                                                ":flat_quantity" => $item_info['flat_quantity'],
                                                ":rate" => $item_info['rate'],
                                                ":line_total" => $item_info['line_total'],
                                                ":tax_account_id" => $item_info['tax_account_id'],
                                                ":labor_cost" => $item_info['labor_cost'],
                                                ":labor_cost_amount" => $item_info['labor_cost_amount'],
                                                ":labor_cost_type" => $item_info['labor_cost_type'],
                                                ":commission" => $item_info['commission'],
                                                ":commission_amount" => $item_info['commission_amount'],
                                                ":commission_type" => $item_info['commission_type'],
                                                ":vat" => $item_info['vat'],
                                                ":vat_amount" => $item_info['vat_amount'],
                                                ":vat_type" => $item_info['vat_type'],
                                                ":grand_line_total" => $item_info['grand_line_total'],
                                                ":rate_per_unit" => $item_info['rate_per_unit'],
                                                ":bonus_quantity" => $item_info['bonus_quantity'],
                                                ":bonus_amount" => $item_info['bonus_amount'],
                                                ":bonus_id" => $item_info['bonus_id'],
                                                ":cash_back_amount" => $item_info['cash_back'],
                                                ":cash_back_percent" => $item_info['cash_back_percent'],
                                                ":active" => 1,
                                                ":time" => $date_time,
                                                ":line_purchase_price" => 0,
                                                ":purchase_price_data" => json_encode(array()),
                                            );
                                            if ($document_type == "invoice"){
                                                $new_object[':line_purchase_price'] = $item_info['line_purchase_price'];
                                                $new_object[':purchase_price_data'] = json_encode($item_info['purchase_price_data']);
                                            }


                                            $document_base_stocks_entries[] = array(
                                                "quantity" => $item_info['flat_quantity'],
                                                "rate" => $common->flat_price($item_info['quantity'],$item_info['rate'],$item_info['flat_quantity']),
                                                "item_id" => $item_info['item_id'],
                                                "document_row_id" => $document_row_id,
                                            );
                                            $document_base_stocks_items[] = array(
                                                "item_id" => $item_info['item_id'],
                                                "quantity" => $item_info['flat_quantity']
                                            );

                                            $invoice_bill_items_sql_data[] = $new_object;
                                            $item_ids[] = $item_info['item_id'];



                                        }
                                        /// send invoice_bill items
                                        $invoice_bill_items_columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,bonus_quantity,bonus_amount,bonus_id,
                                        rate,line_total,labor_cost,labor_cost_type,labor_cost_amount,commission,commission_amount,commission_type,vat,vat_amount,vat_type,
                                        active,time,grand_line_total,rate_per_unit,line_purchase_price,purchase_price_data,tax_account_id,cash_back_amount,cash_back_percent";

                                        $invoice_bill_items_values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:bonus_quantity,:bonus_amount,:bonus_id,
                                        :rate,:line_total,:labor_cost,:labor_cost_type,:labor_cost_amount,:commission,:commission_amount,:commission_type,:vat,:vat_amount,:vat_type,
                                        :active,:time,:grand_line_total,:rate_per_unit,:line_purchase_price,:purchase_price_data,:tax_account_id,:cash_back_amount,:cash_back_percent";

                                        try{
                                            $send_items = $common->creator("invoice_bill_items",$invoice_bill_items_columns,$invoice_bill_items_values,$invoice_bill_items_sql_data,true);
                                            if (!$send_items){
                                                $return_object['errors'][] = "invoice_bill items data send failed";
                                            }
                                            else{
                                                // total sale quantity updates
                                                $sale_quantity_updates = array();
                                                foreach ($invoice_bill_items as $item){
                                                    $sale_quantity_updates[] = array(
                                                        ":item_id" => $item['item_id'],
                                                        ":branch_id" => $logged_branch_id,
                                                        ":quantity" => $item['flat_quantity'],
                                                    );
                                                }
                                                $update_sale_quantity = $common->modifier("branch_items","total_sale_quantity = total_sale_quantity + :quantity where item_id = :item_id and branch_id = :branch_id",$sale_quantity_updates,true);

                                                try{
                                                    $assign_delivery_status = $common->assign_delivery_status($document_row_id);
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }
                                                $customer_vendor_item_assign = $common->customer_vendor_item_assign($item_ids,$invoice_bill_data['receiver_id']);
                                                if (!$customer_vendor_item_assign['status']){
                                                    $return_object = $common->merge_return_objects($return_object,$customer_vendor_item_assign);
                                                    return $return_object;
                                                }
                                                $customer_info = $this->retriever->customer_vendor_info($invoice_bill_data['receiver_id']);
                                                if ($customer_info){
                                                    if ($customer_info['sales_person']){
                                                        $user_sales_record_columns = "user_id,document_row_id,time,active,show_room_id";
                                                        $user_sales_record_values = ":user_id,:document_row_id,:time,:active,:show_room_id";
                                                        try {
                                                            $record_sales = $common->creator("user_sales_records",$user_sales_record_columns,$user_sales_record_values,array(
                                                                ":user_id" => $customer_info['sales_person'],
                                                                ":show_room_id" => $customer_info['show_room_id'],
                                                                ":document_row_id" => $document_row_id,
                                                                ":time" => $common->custom_time(),
                                                                ":active" => 1
                                                            ));
                                                            if (!$record_sales){
                                                                $return_object['errors'][] = "Sales record data not saved";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }
                                                    }
                                                }

                                                if ($document_type == "bill"){
                                                    /// bill delivery quantity automatically adjustment
                                                    $bill_items = $this->retriever->invoice_bill_items($document_row_id);
                                                    $bill_item_updates = array();
                                                    foreach ($bill_items as $bill_item){
                                                        $bill_item_updates[] = array(
                                                            ":id" => $bill_item['id'],
                                                            ":update_quantity" => $bill_item['flat_quantity'],
                                                        );
                                                    }
                                                    try {
                                                        $update_bill = $common->modifier("invoice_bill_items","delivered_quantity = delivered_quantity + :update_quantity where id = :id",$bill_item_updates,true);
                                                        if (!$update_bill){
                                                            $return_object['errors'][] = "Bill delivery quantity update failed";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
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

                                                //upload support  image
                                                $support_document_files = $common->multiple_image_uploader("image",$type_option);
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


//                                                if ($document_type == "bill"){
//                                                    // if document type bill
//                                                    /// send document base stock data
//                                                    $document_base_stocks_create_list = array(
//                                                        array(
//                                                            "branch_id" => $logged_branch_id,
//                                                            "items" => $document_base_stocks_entries
//                                                        )
//                                                    );
//                                                    $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                                    $create_document_base_stocks = $document_base_stock_creator->action();
//                                                    if (!$create_document_base_stocks){
//                                                        $return_object['errors'] = $document_base_stock_creator->errors;
//                                                        $return_object['errors'][] = "Document base stock create failed";
//
//                                                    }
//
//                                                }
//                                                else{
//                                                    /// document type is invoice
//                                                    /// document base stock updates
//                                                    $document_base_stocks_update_list = array(
//                                                        array(
//                                                            "branch_id" => $logged_branch_id,
//                                                            "items" => $document_base_stocks_items
//                                                        )
//                                                    );
//                                                    $document_base_stock_update_manager = new multiple_branches_document_base_stock_update($document_base_stocks_update_list,$common->connection);
//                                                    $update_document_base_stocks = $document_base_stock_update_manager->action();
//                                                    if (!$update_document_base_stocks){
//                                                        $return_object['errors'] = $document_base_stock_update_manager->errors;
//                                                        $return_object['errors'][] = "Document base stock update failed";
//
//                                                    }
//                                                }


                                                /////send transports data
                                                $transport_sql_data = array();
                                                foreach($transport_items as $transport){
                                                    $transport_sql_data[] = array(
                                                        ":document_row_id" => $document_row_id,
                                                        ":transport" => $transport['transport_id'],
                                                        ":cost_type" => $transport['cost_type'],
                                                        ":amount" => $transport['amount'],
                                                        ":time" => $common->custom_time(),
                                                        ":active" => 1,

                                                    );
                                                }
                                                $transport_columns = "document_row_id,transport,cost_type,amount,time,active";
                                                $transport_values = ":document_row_id,:transport,:cost_type,:amount,:time,:active";
                                                if ($transport_items){
                                                    try{

                                                        $transport_save = $common->creator("invoice_bill_transports",$transport_columns,$transport_values,$transport_sql_data,true);
                                                        if (!$transport_save){
                                                            $return_object['errors'][] = "Transports data not saved";
                                                            return $return_object;
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                        return $return_object;
                                                    }
                                                }


                                                // get invoice_bill data
                                                $sql = " inner join invoice_bills on invoice_bills.document_row_id=documents.id 
                                                left join customer_vendors on  customer_vendors.user_id = invoice_bills.receiver_id 
                                                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                                                left join controllers on controllers.user_id = user_sales_records.user_id 
                                                where documents.id=:document_row_id";

                                                $columns = "documents.*,customer_vendors.company_name as receiver_name,controllers.name as flag,
                                                concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                ";
                                                $sql_data = array(
                                                    ":document_row_id" => $document_row_id,
                                                );
                                                $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                                $return_object['data'] = $find;
                                                $return_object['net_payable_amount'] = $total_info['net_payable_amount'];

                                                //// entry for accounts
                                                $prefix = "cs";
                                                if ($document_type == "bill"){
                                                    $prefix = "cb";
                                                }
                                                $account_model = array(
                                                    "document_type" => $document_type,
                                                    "document_id" => $document_id,
                                                    "source" => array(
                                                        array(
                                                            "name" => $prefix."_net_payable_amount",
                                                            "amount" => $invoice_bill_sql_data[':net_payable_amount'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => $prefix."_actual_total_amount",
                                                            "amount" => $invoice_bill_sql_data[':actual_total_price'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),

                                                        array(
                                                            "name" => $prefix."_labor_cost",
                                                            "amount" => $invoice_bill_sql_data[':total_labor_cost'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => $prefix."_transport_cost",
                                                            "amount" => $invoice_bill_sql_data[':total_transport_cost'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),

                                                        array(
                                                            "name" => $prefix."_commission",
                                                            "amount" => $invoice_bill_sql_data[':total_commission'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => $prefix."_discount",
                                                            "amount" => $invoice_bill_sql_data[':flat_discount'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => $prefix."_round_amount",
                                                            "amount" => $invoice_bill_sql_data[':round_amount'],
                                                            "source_id" => $invoice_bill_data['receiver_id']
                                                        ),



                                                    )
                                                );


                                                if ($document_type == "invoice"){
                                                    $account_model['source'][] = array(
                                                        "name" => $prefix."_total_purchase_price",
                                                        "amount" => $invoice_bill_sql_data[':total_purchase_price'],
                                                        "source_id" => $invoice_bill_data['receiver_id'],
                                                    );

                                                    $branch_info = $this->retriever->branch_info($logged_branch_id);
                                                    if ($branch_info){
                                                        $commission = $branch_info['commission'];
                                                        if ($commission){
                                                            $account_model['source'][] = array(
                                                                "name" => "market_commission",
                                                                "amount" => $total_info['net_payable_amount'] * $commission / 100,
                                                                "source_id" => "",
                                                                "note" => $commission . "% Market commission"
                                                            );
                                                        }
                                                    }

                                                }

                                                $join_item_ids = $common->sql_in_maker($item_ids);
                                                $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                                where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                                                $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                                                    ":branch_id" => $logged_branch_id
                                                ),true);


                                                /// accounts and user wise data update
                                                $user_wise_data_for_document = array();
                                                $item_ids_for_join = array();
                                                foreach ($invoice_bill_items as $item){
                                                    $item_id = $item['item_id'];
                                                    $item_ids_for_join[] = "'".$item_id."'";
                                                    $quantity = $item['flat_quantity'];
                                                    $line_total = $item['line_total'];
                                                    $user_wise_data_for_document[] = array(
                                                        "quantity" => $item['quantity'],
                                                        "rate" => $item['rate'],
                                                        "unit_id" => $item['unit_id'],
                                                        "commission" => $item['commission_amount'],
                                                        "item_id" => $item_id
                                                    );
                                                    /// quantity object for account entry
                                                    $new_object = array(
                                                        "name" => $prefix."_item",
                                                        "amount" => $line_total,
                                                        "source_id" => $invoice_bill_data['receiver_id'],
                                                        "advance_source" => $item_id
                                                    );

                                                    $account_model['source'][] = $new_object;

                                                    if ($item['vat']){
                                                        $account_model['source'][] = array(
                                                            "name" => $prefix."_vat",
                                                            "amount" => $item['vat'],
                                                            "source_id" => $invoice_bill_data['receiver_id'],
                                                            "account_id" => $item['tax_account_id'],
                                                            "subjective_amount" => $item['line_total'],
                                                            "advance_source" => $item_id,
                                                        );
                                                    }
                                                    
                                                    if ($document_type == 'bill' and $stock_adjustment){
                                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                                            "item_id" => $item_id,
                                                            "branch_id" => $logged_branch_id,
                                                            "advance_type" => "branch_item",
                                                        ),false);
                                                        if ($filter_branch_item){
                                                            $account_model['source'][] = array(
                                                                "name" => $prefix."_stock_item",
                                                                "amount" => $quantity,
                                                                "source_id" => $invoice_bill_data['receiver_id'],
                                                                "account_id" => $filter_branch_item['account_id'],
                                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                                            );
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Branch item not found";
                                                        }
                                                    }
                                                    else{
                                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                                            "item_id" => $item_id,
                                                            "branch_id" => $logged_branch_id,
                                                            "advance_type" => "reserve_branch_item",
                                                        ),false);
                                                        if ($filter_branch_item){
                                                            $account_model['source'][] = array(
                                                                "name" => $prefix."_reserve_stock_item",
                                                                "amount" => $quantity,
                                                                "source_id" => $invoice_bill_data['receiver_id'],
                                                                "account_id" => $filter_branch_item['account_id'],
                                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                                            );
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Branch item not found";
                                                        }

                                                        /// quantity object for account entry
                                                        $new_object = array(
                                                            "name" => "cs_cash_back",
                                                            "amount" => $item['cash_back'],
                                                            "source_id" => $invoice_bill_data['receiver_id'],
                                                            "advance_source" => $item_id,
                                                            "note" => "Cash back",
                                                        );

                                                        $account_model['source'][] = $new_object;

                                                    }


                                                }
                                                /// user wise document data for special items
                                                $s_i = 0;
                                                if (isset($_REQUEST['special_item_id'])){
                                                    foreach($_REQUEST['special_item_id'] as $s_item_id){
                                                        $item_ids_for_join[] = "'".$s_item_id."'";
                                                        $unit_id = $_REQUEST['special_item_unit'][$s_i];
                                                        $user_wise_data_for_document[] = array(
                                                            "unit_id" => $unit_id,
                                                            "item_id" => $s_item_id,
                                                            "quantity" => 0,
                                                            "rate" => 0,
                                                            "commission" => 0,
                                                        );
                                                        $s_i++;
                                                    }
                                                }


                                                //// record accounts data
                                                try{
                                                    $status = $common->account_manager($account_model,$logged_branch_id);
                                                    if (!$status){
                                                        $return_object['errors'][] = "Accounts not adjust";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }

                                                $total_transaction_amount = $invoice_bill_sql_data[':net_payable_amount'];
                                                $total_paid_amount = $invoice_bill_sql_data[':total_paid_amount'];
                                                $net_payable_amount =  $total_transaction_amount - $total_paid_amount;

                                                if ($auto_payment_switch){
                                                    $auto_payment_amount = 0;
                                                    try{
                                                        $auto_payment_amount = $common->available_amount_for_auto_payment($total_info['net_payable_amount'],$invoice_bill_data['receiver_id']);
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                    /// auto payment for advance payment
                                                    if ($auto_payment_amount){

                                                        $self_payment_bank_cash = $this->retriever->self_payment_bank_cash();
                                                        if ($self_payment_bank_cash){
                                                            $_REQUEST['payment_mode'] = "self";
                                                            $_REQUEST['bank_id'] = $self_payment_bank_cash['bank_id'];
                                                            $_REQUEST['bank_type'] = $self_payment_bank_cash['type'];
                                                            $_REQUEST['amount'] = $auto_payment_amount;
                                                            $_REQUEST['document_type'] = $_REQUEST['document_type'];
                                                            $_REQUEST['document_sub_type'] = $document_sub_type;
                                                            $_REQUEST['document_row_id'] = $document_row_id;
                                                            $payment = $this->payment();
                                                            if (!$payment['status']){
                                                                $return_object['errors'] = $payment['errors'];
                                                                $return_object['messages'] = $payment['messages'];
                                                                $return_object['errors'][] = "Auto payment not assign";
                                                            }
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Self payment bank cash not found";
                                                        }

                                                    }
                                                }


                                                /// save note and remarks for last update by this logged user
                                                try{
                                                    $helpers = array(
                                                        "note" => $invoice_bill_data['note'],
                                                    );
                                                    $update = $common->update_document_helpers($helpers,$document_type,$invoice_bill_data['type_option']);
                                                    if (!$update){
                                                        $return_object['errors'][] = "Note not update";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                                }
                                                $return_object['last_updates'] = array(
                                                    "note" => $invoice_bill_data['note'],
                                                );
                                                // before user wise data of every item
                                                $user_wise_type = "invoice_user_wise_item";
                                                if ($document_type == "bill"){
                                                    $user_wise_type = "bill_user_wise_item";
                                                }
                                                $receiver_id = $invoice_bill_data['receiver_id'];

                                                $user_wise_sql = "where source=:source and type=:type and type_option in($join_item_ids)";
                                                $user_wise_sql_data = array(
                                                    ":type" => $user_wise_type,
                                                    ":source" => $receiver_id
                                                );
                                                $before_user_wise_data = $common->retriever("last_updates","*",$user_wise_sql,$user_wise_sql_data,true);

                                                // record for last input data for user wise data provide of every item
                                                $new_user_wise_sql_data = array();
                                                $update_user_wise_sql_data = array();
                                                foreach ($user_wise_data_for_document as $item){
                                                    $item_id = $item['item_id'];
                                                    $object_of_update = array(
                                                        "rate" => $item['rate'],
                                                        "quantity" => $item['quantity'],
                                                        "unit_id" => $item['unit_id'],
                                                        "commission" => $item['commission'],
                                                    );
                                                    $json_update_object = json_encode($object_of_update);
                                                    $filter_keys = array(
                                                        "type_option" => $item_id
                                                    );
                                                    $filter = $common->filter_in_array($before_user_wise_data,$filter_keys);

                                                    if ($filter){
                                                        $update_user_wise_sql_data[] = array(
                                                            ":type" => $user_wise_type,
                                                            ":type_option" => $item_id,
                                                            ":value" => $json_update_object,
                                                            ":source" => $receiver_id
                                                        );
                                                    }
                                                    else{
                                                        $new_user_wise_sql_data[] = array(
                                                            ":type" => $user_wise_type,
                                                            ":type_option" => $item_id,
                                                            ":value" => $json_update_object,
                                                            ":time" => $common->custom_time(),
                                                            ":source" => $receiver_id
                                                        );
                                                    }
                                                }
                                                /// update and create user wise data
                                                if ($new_user_wise_sql_data){
                                                    try{
                                                        $user_wise_create_columns = "type,type_option,value,time,source";
                                                        $user_wise_create_values = ":type,:type_option,:value,:time,:source";
                                                        $send_user_wise_data = $common->creator("last_updates",$user_wise_create_columns,$user_wise_create_values,$new_user_wise_sql_data,true);
                                                        if (!$send_user_wise_data){
                                                            $return_object['errors'][] = "User wise data send failed";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }
                                                if ($update_user_wise_sql_data){
                                                    try{
                                                        $user_wise_update_sql = "value=:value where type=:type and type_option=:type_option 
                                                        and source = :source";
                                                        $send_user_wise_data = $common->modifier("last_updates",$user_wise_update_sql,$update_user_wise_sql_data,true);
                                                        if (!$send_user_wise_data){
                                                            $return_object['errors'][] = "User wise data update failed";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }
                                                $last_user_wise_data = $common->retriever("last_updates","*",$user_wise_sql,$user_wise_sql_data,true);
                                                if ($last_user_wise_data){
                                                    $u_i = 0;
                                                    foreach ($last_user_wise_data as $item){
                                                        $item_id = $item['type_option'];
                                                        $json_object = json_decode($item['value'],true);
                                                        $data_object = array(
                                                            "user_id" => $receiver_id,
                                                            "item_id" => $item_id,
                                                            "item_info" => $json_object
                                                        );
                                                        $last_user_wise_data[$u_i] = $data_object;
                                                        $u_i++;
                                                    }

                                                }
                                                $return_object['user_wise_data'] = $last_user_wise_data;
                                                $return_object['receiver_id'] = $receiver_id;

                                                $software_info = $this->retriever->settings_by_controller();
                                                if ($software_info['offline']['active']) {
                                                    //// get invoice data for offline save
                                                    $invoice_bill_data_for_offline = $this->other->invoice_bill_data_for_offline($document_row_id);
                                                    $return_object = array_merge($return_object, $invoice_bill_data_for_offline);
                                                }

                                                /// record for activities this task
                                                try{
                                                    $activity_action = "sale";
                                                    if ($document_type == "bill"){
                                                        $activity_action = "purchase";
                                                    }
                                                    $record = $common->add_activities($activity_action,$document_id);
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
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Created document info not found";
                            }

                        }catch (Exception $exception){
                            $return_object['errors'][] = "Document creator error for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "invoice_bill items and total info undefined";
                    }
                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;

            }
            return $return_object;
        }
        function invoice_customization(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->invoice_bill_customization_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $user_cookies = $common->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];
                $logged_user_row_id = $user_cookies['logged_user_row_id'];
                $device = $user_cookies['device'];
                $logged_branch_id = $common->logged_branch_id();


                /// define some variable
                $id_maker = "";

                $time = $common->custom_time();
                $document_row_id = $_REQUEST['document_row_id'];

                $document_sql = "left join invoice_bills on invoice_bills.document_row_id = documents.id 
                    where documents.id = :id";
                $document_info = $common->retriever("documents","documents.document_id,documents.type,invoice_bills.receiver_id,documents.branch_id",$document_sql,array(
                    ":id" => $document_row_id
                ));
                $document_type = $document_info['type'];
                $document_id = $document_info['document_id'];
                $document_branch_id = $document_info['branch_id'];
                $invoice_bill_info = $this->retriever->invoice_bill_info($document_id);
                if (!$invoice_bill_info['stock_customization'] and !$invoice_bill_info['return_adjustment']){
                    $return_object['messages'][] = "Customization has been off.";
                    return $return_object;
                }

                $get_adjustment_data = $this->other->invoice_bill_items_adjustment_data();

                if ($get_adjustment_data['status']){

                    //// entry for accounts
                    $prefix = "cs";
                    if ($document_type == "bill"){
                        $prefix = "cb";
                    }
                    $account_model = array(
                        "document_type" => $document_type,
                        "document_id" => $document_id,
                        "source" => array()
                    );
                    $delivery_challan_model = array(
                        "branch_id" => $document_branch_id,
                        "document_row_id_of" => $document_row_id,
                        "items" => array(),
                    );


                    $adjustment_data = $get_adjustment_data['adjustment_data'];
                    $invoice_bill_adjustment_entries = array();
                    $invoice_bill_item_update_entries = array();
                    $ware_house_ids = array();
                    $item_ids = array();
                    foreach ($adjustment_data as $adjustment){
                        $status = 0;
                        if ($adjustment['center_type'] == "delivery_center"){
                            $status = 1;
                            $invoice_bill_item_update_entries[] = array(
                                ":document_row_id" => $document_row_id,
                                ":item_id" => $adjustment['item_id'],
                                ":quantity" => $adjustment['flat_quantity'],
                            );
                            $delivery_challan_model['items'][] = array(
                                "item_id" => $adjustment['item_id'],
                                "unit_id" => $adjustment['unit_id'],
                                "quantity" => $adjustment['quantity'],
                                "flat_quantity" => $adjustment['flat_quantity'],
                            );
                        }
                        $invoice_bill_adjustment_entries[] = array(
                            ":item_id" => $adjustment['item_id'],
                            ":document_row_id" => $adjustment['document_row_id'],
                            ":unit_id" => $adjustment['unit_id'],
                            ":quantity" => $adjustment['quantity'],
                            ":flat_quantity" => $adjustment['flat_quantity'],
                            ":active" => $status,
                            ":time" => $time,
                            ":ware_house_id" => $adjustment['center_id'],
                        );
                        $ware_house_ids[] = $adjustment['center_id'];
                        $item_ids[] = $adjustment['item_id'];
                    }
                    $join_item_ids = $common->sql_in_maker($item_ids);
                    $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                    $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                        ":branch_id" => $logged_branch_id,
                    ),true);

                    $recognition_slip_entries = array();
                    $recognition_slip_item_entries = array();
                    $ware_house_ids = array_unique($ware_house_ids);
                    foreach ($ware_house_ids as $ware_house_id){
                        $items_of_this_ware_house = $common->filter_in_array($adjustment_data,array(
                            "center_id" => $ware_house_id
                        ));
                        $original_items_of_this_ware_house = $items_of_this_ware_house;

                        //// recognition allow only without delivery center
                        $items_of_this_ware_house = $common->filter_in_array($items_of_this_ware_house,array(
                            "center_type" => "delivery_center"
                        ),true,true);
                        if ($items_of_this_ware_house){
                            /// make a recognition slip id
                            try{
                                $document_creator = $common->document_creator("recognition","sale_recognition");
                                if ($document_creator) {
                                    $recognition_document_row_id = $document_creator["row_id"];
                                    $recognition_slip_entries[] = array(
                                        ":document_row_id" => $recognition_document_row_id,
                                        ":document_row_id_of" => $document_row_id,
                                        ":ware_house_id" => $ware_house_id,
                                        ":time" => $time,
                                        ":active" => 0,
                                        ":creator" => $logged_user_id,
                                    );

                                    foreach ($items_of_this_ware_house as $item){
                                        $recognition_slip_item_entries[] = array(
                                            ":document_row_id" => $recognition_document_row_id,
                                            ":item_id" => $item['item_id'],
                                            ":unit_id" => $item['unit_id'],
                                            ":quantity" => $item['quantity'],
                                            ":flat_quantity" => $item['flat_quantity'],
                                            ":time" => $time,
                                            ":active" => 0,
                                        );
                                    }
                                }

                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }

                        /// account model source
                        $items_of_this_ware_house = $common->filter_in_array($original_items_of_this_ware_house,array(
                            "center_type" => "delivery_center"
                        ),true);
                        foreach ($items_of_this_ware_house as $item){
                            $item_id = $item['item_id'];
                            $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                "item_id" => $item_id,
                                "advance_type" => "branch_item"
                            ),false);

                            if ($filter_branch_item){
                                $account_model['source'][] = array(
                                    "name" => $prefix."_stock_item",
                                    "amount" => $item['flat_quantity'],
                                    "source_id" => $document_info['receiver_id'],
                                    "account_id" => $filter_branch_item['account_id'],
                                    "advance_source" => $filter_branch_item['branch_item_id'],
                                );
                            }
                            else{
                                $return_object['errors'][] = "Branch item not found";
                            }

                            /// reserve open stock
                            $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                "item_id" => $item_id,
                                "advance_type" => "reserve_branch_item"
                            ),false);

                            if ($filter_branch_item){
                                $account_model['source'][] = array(
                                    "name" => $prefix."_reserve_open_stock_item",
                                    "amount" => $item['flat_quantity'],
                                    "source_id" => $document_info['receiver_id'],
                                    "account_id" => $filter_branch_item['account_id'],
                                    "advance_source" => $filter_branch_item['branch_item_id'],
                                );
                            }
                            else{
                                $return_object['errors'][] = "Branch item not found";
                            }

                        }

                    }
                    if ($invoice_bill_adjustment_entries){

                        // send invoice bill item adjustments
                        try {
                            $columns = "item_id,document_row_id,unit_id,quantity,flat_quantity,active,time,ware_house_id";
                            $values = ":item_id,:document_row_id,:unit_id,:quantity,:flat_quantity,:active,:time,:ware_house_id";
                            $adjustment_save = $common->creator("invoice_bill_item_adjustments",$columns,$values,$invoice_bill_adjustment_entries,true);
                            if (!$adjustment_save){
                                $return_object['errors'][] = "Adjustment data not saved";
                            }
                            else{
                                if ($recognition_slip_entries){
                                    $columns = "document_row_id,document_row_id_of,ware_house_id,time,active,creator";
                                    $values = ":document_row_id,:document_row_id_of,:ware_house_id,:time,:active,:creator";
                                    $save = $common->creator("recognition_slips",$columns,$values,$recognition_slip_entries,true);
                                    if (!$save){
                                        $return_object['errors'][] = "Recognition slip data not saved";
                                    }
                                    else{
                                        $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active";
                                        $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active";
                                        $save = $common->creator("recognition_slip_items",$columns,$values,$recognition_slip_item_entries,true);
                                        if (!$save){
                                            $return_object['errors'][] = "Recognition slip item data not saved";
                                        }
                                    }

                                    foreach ($recognition_slip_entries as $slip){
                                        $recognition_status = $common->assign_recognition_status($slip[':document_row_id']);
                                        if (!$recognition_status){
                                            $return_object['errors'][] = "Recognition status update failed";
                                        }
                                        else{
                                            /// record for activities this task
                                            try{
                                                $record = $common->add_activities("add_recognition",$slip[':document_row_id']);
                                                if (!$record){
                                                    $return_object['errors'][] = "Activity record failed";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                            }
                                        }
                                    }

                                }
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                        if (!$common->error_in_object($return_object)){
                            try {
                                if ($invoice_bill_item_update_entries){
                                    $update_sql = "delivered_quantity = delivered_quantity + :quantity where document_row_id = :document_row_id and item_id = :item_id";
                                    $update_delivered_quantity = $common->modifier("invoice_bill_items",$update_sql,$invoice_bill_item_update_entries,true);
                                    if (!$update_delivered_quantity){
                                        $return_object['errors'][] = "Delivered quantity update failed";
                                    }
                                    else{
                                        $assign_delivery_challan = $common->delivery_challan_maker($delivery_challan_model);
                                        if (!$assign_delivery_challan['status']){
                                            $return_object = $common->merge_return_objects($return_object,$assign_delivery_challan);
                                        }

                                    }



                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }

                    }


                    if ($get_adjustment_data['return_adjustment_data']){

                        $_REQUEST['invoice'] = $document_row_id;
                        $_REQUEST['issue_date'] = date("Y-m-d");
                        $_REQUEST['note'] = "";

                        ///reset below keys if exist
                        $_REQUEST['quantity'] = array();
                        $_REQUEST['item_id'] = array();
                        $_REQUEST['item_unit'] = array();
                        $_REQUEST['rate'] = array();
                        $_REQUEST['remarks'] = array();
                        $_FILES = array();

                        foreach ($get_adjustment_data['return_adjustment_data'] as $item){
                            $_REQUEST['quantity'][] = $item['quantity'];
                            $_REQUEST['item_id'][] = $item['item_id'];
                            $_REQUEST['item_unit'][] = $item['unit_id'];
                            $_REQUEST['rate'][] = $item['rate'];
                            $_REQUEST['remarks'][] = $item['remarks'];
                        }
                        $add_invoice_bill_return = $this->add_invoice_bill_return();
                        if (!$add_invoice_bill_return['status']){
                            $return_object = $common->merge_return_objects($return_object,$add_invoice_bill_return);
                            return $return_object;
                        }

                    }
                    try {
                        $delivery_status = $common->assign_delivery_status($document_row_id);
                        $return_object['delivery_status'] = $delivery_status;
                        if ($account_model['source']){
                            $accounts_assign = $common->account_manager($account_model,$document_info['branch_id']);
                            if ($accounts_assign){
                                $return_object['status'] = 1;
                            }
                        }
                        else{
                            $return_object['status'] = 1;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                    $join_item_ids = $common->sql_in_maker($item_ids);
                    $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                    left join item_units on item_units.id = items.default_unit_id 
                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                    $last_stock_sql_data = array(
                        ":branch_id" => $logged_branch_id
                    );
                    $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                    $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                    $return_object['stock_updates'] = $stock_update_list;

                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$get_adjustment_data);
                }

            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function save_review(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->review_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $item_ids = $_REQUEST['item_id'];
                $document_row_ids = $_REQUEST['document_row_id'];
                $review_rows = array();
                $time = $common->custom_time();

                $join_item_ids = $common->sql_in_maker($item_ids);
                $join_document_ids = $common->sql_in_maker($document_row_ids);
                $before_reviews = $common->retriever("item_reviews","item_id,document_row_id","where item_id in($join_item_ids) and document_row_id in($join_document_ids)",array(),true);

                foreach ($item_ids as $index => $item_id){
                    $sl = $index+1;
                    $line_document_row_id = $_REQUEST['document_row_id'][$index];
                    $rating = $_REQUEST['rating'][$index];
                    $review = $_REQUEST['review'][$index];
                    $process = false;

                    if (isset($_REQUEST[$line_document_row_id."_".$item_id."_review_select"])){
                        $process = true;
                    }
                    if ($process){
                        $filter_before = $common->filter_in_array($before_reviews,array(
                            "item_id" => $item_id,
                            "document_row_id" => $line_document_row_id
                        ),false);
                        if (!$filter_before){
                            $review_rows[] = array(
                                ":item_id" => $item_id,
                                ":document_row_id" => $line_document_row_id,
                                ":rating" => $rating,
                                ":review" => $review,
                                ":time" => $time,
                                ":active" => 1
                            );
                        }

                    }

                }
                if ($review_rows){
                    try{
                        $columns = "item_id,document_row_id,rating,review,active,time";
                        $values = ":item_id,:document_row_id,:rating,:review,:active,:time";
                        $save_review = $common->creator("item_reviews",$columns,$values,$review_rows,true);
                        if ($save_review){
                            $return_object[] = "Save successfully";
                            $return_object['status'] = 1;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['status'] = 1;

                }

            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function add_delivery_change(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->delivery_change_info_validator();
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
                $document_row_id = $_REQUEST['document_row_id'];

                $document_sql = "left join delivery_challans on delivery_challans.document_row_id = documents.id 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                 
                    where documents.id = :id";
                $document_info = $common->retriever("documents","documents.document_id,documents.type,invoice_bills.receiver_id,documents.branch_id",$document_sql,array(
                    ":id" => $document_row_id
                ));
                $document_type = $document_info['type'];
                $document_id = $document_info['document_id'];
                $document_branch_id = $document_info['branch_id'];
                $delivery_challan_info = $this->retriever->delivery_challan_info($document_id);
                if (!$delivery_challan_info){
                    $return_object['errors'][] = "Challan info not found";
                    return $return_object;
                }
                if (!$delivery_challan_info['customization']){
                    $return_object['messages'][] = "Change or return has been off.";
                    return $return_object;
                }

                $get_adjustment_data = $this->other->delivery_change_data($delivery_challan_info['items']);

                if ($get_adjustment_data['status']){
                    $root_document_row_id = $delivery_challan_info['document_row_id_of'];
                    $join_item_ids = $common->sql_in_maker($get_adjustment_data['merge_item_ids']);
                    $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                    $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                        ":branch_id" => $logged_branch_id
                    ),true);

                    if (isset($get_adjustment_data['new_items_data']) and isset($get_adjustment_data['change_data']) and isset($get_adjustment_data['calculation_data'])){
                        $calculation_data = $get_adjustment_data['calculation_data'];
                        $new_items_data = $get_adjustment_data['new_items_data'];
                        $change_data = $get_adjustment_data['change_data'];
                        $delivery_change_data = array();
                        $delivery_change_item_entries = array();
                        $delivery_change_new_item_entries = array();
                        $invoice_bill_items_updates = array();
                        $invoice_bill_updates = array();
                        $delivery_challan_updates = array();
                        $delivery_challan_items_updates = array();
                        try{
                            $document_creator = $common->document_creator("invoice","delivery_change");
                            if ($document_creator) {
                                $change_row_id = $document_creator["row_id"];
                                $change_document_id = $document_creator["document_id"];

                                $account_model = array(
                                    "document_type" => $document_type,
                                    "document_id" => $change_document_id,
                                    "source" => array()
                                );

                                $note = $_REQUEST['note'];
                                $delivery_change_data = array(
                                    ":document_row_id" => $change_row_id,
                                    ":document_row_id_of" => $document_row_id,
                                    ":delivered_total" => $calculation_data['delivered_total'],
                                    ":change_total" => $calculation_data['change_total'],
                                    ":grand_total" => $calculation_data['grand_total'],
                                    ":net_payable_amount" => $calculation_data['net_payable_amount'],
                                    ":round_amount" => $calculation_data['round_amount'],
                                    ":time" => $time,
                                    ":active" => 1,
                                    ":creator" => $logged_user_id,
                                    ":note" => $note,
                                );
                                $account_model['source'][] = array(
                                    "name" => "delivery_change_balance",
                                    "amount" => $calculation_data['net_payable_amount'],
                                    "source_id" => $document_info['receiver_id'],
                                );

                                $invoice_bill_updates = array(
                                    ":change_total" => $calculation_data['change_total'],
                                    ":change_delivered_total" => $calculation_data['delivered_total'],
                                    ":change_balance" => $calculation_data['net_payable_amount'],
                                    ":document_row_id" => $root_document_row_id,
                                );
                                $delivery_challan_updates = array(
                                    ":change_total" => $calculation_data['change_total'],
                                    ":change_delivered_total" => $calculation_data['delivered_total'],
                                    ":change_balance" => $calculation_data['net_payable_amount'],
                                    ":document_row_id" => $document_row_id,
                                );



                                /// change new items entries data
                                foreach ($new_items_data as $item_info){
                                    $item_id = $item_info['item_id'];
                                    $delivery_change_new_item_entries[] = array(
                                        ":document_row_id" => $change_row_id,
                                        ":item_id" => $item_info['item_id'],
                                        ":unit_id" => $item_info['unit_id'],
                                        ":quantity" => $item_info['quantity'],
                                        ":flat_quantity" => $item_info['flat_quantity'],
                                        ":rate" => $item_info['rate'],
                                        ":line_total" => $item_info['line_total'],
                                        ":time" => $time,
                                        ":active" => 1,
                                    );
                                    $account_model['source'][] = array(
                                        "name" => "delivery_change_new_item",
                                        "amount" => $item_info['line_total'],
                                        "source_id" => $document_info['receiver_id'],
                                        "advance_source" => $item_id
                                    );

                                    $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                        "item_id" => $item_id,
                                        "advance_type" => "branch_item"
                                    ),false);

                                    if ($filter_branch_item){
                                        $account_model['source'][] = array(
                                            "name" => "delivery_change_stock_new_item",
                                            "amount" => $item_info['flat_quantity'],
                                            "source_id" => $document_info['receiver_id'],
                                            "account_id" => $filter_branch_item['account_id'],
                                            "advance_source" => $filter_branch_item['branch_item_id'],
                                        );
                                    }
                                    else{
                                        $return_object['errors'][] = "Branch item not found";
                                    }

                                }

                                /// change/delivered items entries data
                                foreach ($change_data as $item_info){
                                    $item_id = $item_info['item_id'];
                                    $delivery_change_item_entries[] = array(
                                        ":document_row_id" => $change_row_id,
                                        ":item_id" => $item_info['item_id'],
                                        ":unit_id" => $item_info['unit_id'],
                                        ":quantity" => $item_info['quantity'],
                                        ":flat_quantity" => $item_info['flat_quantity'],
                                        ":rate" => $item_info['rate'],
                                        ":line_total" => $item_info['line_total'],
                                        ":remarks" => $item_info['remarks'],
                                        ":time" => $time,
                                        ":active" => 1,
                                    );
                                    $invoice_bill_items_updates[] = array(
                                        ":item_id" => $item_info['item_id'],
                                        ":document_row_id" => $root_document_row_id,
                                        ":quantity" => $item_info['flat_quantity'],
                                    );
                                    $delivery_challan_items_updates[] = array(
                                        ":item_id" => $item_info['item_id'],
                                        ":document_row_id" => $document_row_id,
                                        ":quantity" => $item_info['flat_quantity'],
                                    );


                                    $account_model['source'][] = array(
                                        "name" => "delivery_change_item",
                                        "amount" => $item_info['line_total'],
                                        "source_id" => $document_info['receiver_id'],
                                        "advance_source" => $item_id
                                    );

                                    $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                        "item_id" => $item_id,
                                        "advance_type" => "branch_item"
                                    ),false);

                                    if ($filter_branch_item){
                                        $account_model['source'][] = array(
                                            "name" => "delivery_change_stock_item",
                                            "amount" => $item_info['flat_quantity'],
                                            "source_id" => $document_info['receiver_id'],
                                            "account_id" => $filter_branch_item['account_id'],
                                            "advance_source" => $filter_branch_item['branch_item_id'],
                                        );
                                    }
                                    else{
                                        $return_object['errors'][] = "Branch item not found";
                                    }

                                }

                                if ($delivery_change_data and !$common->error_in_object($return_object)){
                                    try {
                                        $columns = "document_row_id,document_row_id_of,delivered_total,change_total,grand_total,net_payable_amount,round_amount,time,active,creator,note";
                                        $values = ":document_row_id,:document_row_id_of,:delivered_total,:change_total,:grand_total,:net_payable_amount,:round_amount,:time,:active,:creator,:note";
                                        $save = $common->creator("delivery_changes",$columns,$values,$delivery_change_data);
                                        if (!$save){
                                            $return_object['errors'][] = "Change data not saved";
                                        }
                                        else{
                                            if ($delivery_change_item_entries){
                                                $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active,rate,line_total,remarks";
                                                $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active,:rate,:line_total,:remarks";
                                                $save = $common->creator("delivery_change_items",$columns,$values,$delivery_change_item_entries,true);
                                                if (!$save){
                                                    $return_object['errors'][] = "Change item data not saved";
                                                }
                                                else{
                                                    $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active,rate,line_total";
                                                    $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active,:rate,:line_total";
                                                    $save = $common->creator("delivery_change_new_items",$columns,$values,$delivery_change_new_item_entries,true);
                                                    if (!$save){
                                                        $return_object['errors'][] = "Change new item data not saved";
                                                    }
                                                    else{

                                                        /// coordinator add
                                                        if (isset($_REQUEST['coordinator'])){

                                                            $time = $common->custom_time();
                                                            $new_coordinators = array();
                                                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                                                $new_coordinators[] =array(
                                                                    ":document_row_id" => $change_row_id,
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

                                                        //upload support  image
                                                        $support_document_files = $common->multiple_image_uploader("image","delivery change");
                                                        if ($support_document_files['status']){
                                                            $upload_data = $support_document_files['upload_data'];
                                                            $support_images_entries = array();
                                                            $time = $common->custom_time();
                                                            foreach ($upload_data as $file_info){
                                                                $support_images_entries[] = array(
                                                                    ":support_id" => $change_row_id,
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

                                                        /// invoice bills
                                                        $sql = "change_total = change_total + :change_total,change_delivered_total=change_delivered_total + :change_delivered_total,change_balance=change_balance + :change_balance where document_row_id = :document_row_id";
                                                        $update = $common->modifier("invoice_bills",$sql,$invoice_bill_updates);
                                                        if (!$update){
                                                            $return_object['errors'][] = "Invoice bill data not update";
                                                        }
                                                        else{
                                                            /// update invoice bill items
                                                            $sql = "changed_quantity = changed_quantity + :quantity where document_row_id = :document_row_id and item_id = :item_id";
                                                            $update = $common->modifier("invoice_bill_items",$sql,$invoice_bill_items_updates,true);
                                                            if (!$update){
                                                                $return_object['errors'][] = "Invoice bill items not update";
                                                            }
                                                            else{
                                                                /// delivery challan
                                                                $sql = "change_total = change_total + :change_total,change_delivered_total=change_delivered_total + :change_delivered_total,change_balance=change_balance + :change_balance where document_row_id = :document_row_id";
                                                                $update = $common->modifier("delivery_challans",$sql,$delivery_challan_updates);
                                                                if (!$update){
                                                                    $return_object['errors'][] = "Delivery challan data not update";
                                                                }
                                                                else{
                                                                    /// update delivery challan items
                                                                    $sql = "changed_quantity = changed_quantity + :quantity where document_row_id = :document_row_id and item_id = :item_id";
                                                                    $update = $common->modifier("delivery_challan_items",$sql,$delivery_challan_items_updates,true);
                                                                    if (!$update){
                                                                        $return_object['errors'][] = "Delivery challan items not update";
                                                                    }
                                                                    else{
                                                                        //// record accounts data
                                                                        try{
                                                                            $status = $common->account_manager($account_model,$document_info['branch_id']);
                                                                            if (!$status){
                                                                                $return_object['errors'][] = "Accounts not adjust";
                                                                            }
                                                                            else{
                                                                                $return_object['status'] = 1;
                                                                                /// record for activities this task
                                                                                try{
                                                                                    $record = $common->add_activities("add_delivery_change",$change_row_id);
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


                                                            }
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

                                /// save note  for last update by this logged user
                                try{
                                    $helpers = array(
                                        "note" => $delivery_change_data[':note'],
                                    );
                                    $update = $common->update_document_helpers($helpers,'invoice',"delivery_challan");
                                    if (!$update){
                                        $return_object['errors'][] = "Note not update";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                }


                            }
                        }catch (Exception $exception){
                            $return_object['errors'] = $exception->getMessage();
                        }



                        $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                        left join item_units on item_units.id = items.default_unit_id 
                        where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                        $last_stock_sql_data = array(
                            ":branch_id" => $logged_branch_id
                        );
                        $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                        $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                        $return_object['stock_updates'] = $stock_update_list;
                    }
                    else{
                        $return_object['errors'][] = "Required data not assign";
                    }



                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$get_adjustment_data);
                }

            }
            return $return_object;
        }
        function add_prescription(){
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
                    $document_creator = $common->document_creator($document_type,$document_sub_type);
                    if ($document_creator) {
                        $prescription_row_id = $document_creator["row_id"];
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
                            $columns = "document_row_id,receiver_id,creator,time,active,issue_date";
                            $values = ":document_row_id,:receiver_id,:creator,:time,:active,:issue_date";
                            $save = $common->creator("prescriptions",$columns,$values,$prescription_data);
                            if (!$save){
                                $return_object['errors'][] = "Prescription data not saved";
                            }
                            else{
                                //update total prescription number of this doctor
                                $common->modifier("controllers","total_prescription = total_prescription + 1 where user_id = :user_id",array(
                                    ":user_id" => $logged_user_id
                                ));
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
                                            $sql = "inner join prescriptions on prescriptions.document_row_id = documents.id 
                                            left join customer_vendors on customer_vendors.user_id = prescriptions.receiver_id
                                             where documents.id=:document_row_id";

                                            $columns = "documents.*,customer_vendors.company_name as receiver_name,customer_vendors.mobile as flag,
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

        function add_delivery_return(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->delivery_return_info_validator();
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
                $document_row_id = $_REQUEST['document_row_id'];

                $document_sql = "left join delivery_challans on delivery_challans.document_row_id = documents.id 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                 
                    where documents.id = :id";
                $document_info = $common->retriever("documents","documents.document_id,documents.type,invoice_bills.receiver_id,documents.branch_id",$document_sql,array(
                    ":id" => $document_row_id
                ));
                $document_type = $document_info['type'];
                $document_id = $document_info['document_id'];
                $document_branch_id = $document_info['branch_id'];
                $delivery_challan_info = $this->retriever->delivery_challan_info($document_id);
                if (!$delivery_challan_info){
                    $return_object['errors'][] = "Challan info not found";
                    return $return_object;
                }
                if (!$delivery_challan_info['customization']){
                    $return_object['messages'][] = "Change or return has been off.";
                    return $return_object;
                }

                $get_adjustment_data = $this->other->delivery_return_data($delivery_challan_info['items']);

                if ($get_adjustment_data['status']){
                    $root_document_row_id = $delivery_challan_info['document_row_id_of'];
                    $original_files = $_FILES;
                    if (isset($get_adjustment_data['return_data'])){
                        $_REQUEST['invoice'] = $root_document_row_id;
                        $_REQUEST['delivery_document_row_id'] = $document_row_id;
                        $_REQUEST['issue_date'] = date("Y-m-d");
                        $_FILES = array();

                        ///reset below keys if exist
                        $_REQUEST['quantity'] = array();
                        $_REQUEST['item_id'] = array();
                        $_REQUEST['item_unit'] = array();
                        $_REQUEST['rate'] = array();
                        $_REQUEST['remarks'] = array();

                        foreach ($get_adjustment_data['return_data'] as $item){
                            $_REQUEST['quantity'][] = $item['quantity'];
                            $_REQUEST['item_id'][] = $item['item_id'];
                            $_REQUEST['item_unit'][] = $item['unit_id'];
                            $_REQUEST['rate'][] = $item['rate'];
                            $_REQUEST['remarks'][] = $item['remarks'];
                        }
                        $add_invoice_bill_return = $this->add_invoice_bill_return();
                        if (!$add_invoice_bill_return['status']){
                            $return_object = $common->merge_return_objects($return_object,$add_invoice_bill_return);
                            return $return_object;
                        }
                        else{
                            $delivery_challan_item_updates = array();
                            foreach ($get_adjustment_data['return_data'] as $item){
                                $delivery_challan_item_updates[] = array(
                                    ":item_id" => $item['item_id'],
                                    ":quantity" => $item['flat_quantity'],
                                    ":document_row_id" => $document_row_id,
                                );
                            }
                            if ($delivery_challan_item_updates){
                                try{
                                    $update_sql = "return_quantity = return_quantity + :quantity where item_id = :item_id and document_row_id = :document_row_id";
                                    $update = $common->modifier("delivery_challan_items",$update_sql,$delivery_challan_item_updates,true);
                                    if (!$update){
                                        $return_object['errors'][] = "Delivery challans update failed";
                                    }
                                    else{
                                        $return_object['status'] = 1;
                                        /// coordinator add
                                        if (isset($_REQUEST['coordinator'])){

                                            $time = $common->custom_time();
                                            $new_coordinators = array();
                                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                                $new_coordinators[] =array(
                                                    ":document_row_id" => $add_invoice_bill_return['data']['id'],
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

                                        $_FILES = $original_files;
                                        //upload support  image
                                        $support_document_files = $common->multiple_image_uploader("image","delivery change");
                                        if ($support_document_files['status']){
                                            $upload_data = $support_document_files['upload_data'];
                                            $support_images_entries = array();
                                            $time = $common->custom_time();
                                            foreach ($upload_data as $file_info){
                                                $support_images_entries[] = array(
                                                    ":support_id" => $add_invoice_bill_return['data']['id'],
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
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }


                            }

                        }

                        /// save note  for last update by this logged user
                        try{
                            $helpers = array(
                                "note" => $_REQUEST['note'],
                            );
                            $update = $common->update_document_helpers($helpers,'invoice',"delivery_challan");
                            if (!$update){
                                $return_object['errors'][] = "Note not update";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                        }


                        $join_item_ids = $common->sql_in_maker($get_adjustment_data['merge_item_ids']);
                        $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                        left join item_units on item_units.id = items.default_unit_id 
                        where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                        $last_stock_sql_data = array(
                            ":branch_id" => $logged_branch_id
                        );
                        $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                        $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                        $return_object['stock_updates'] = $stock_update_list;
                    }
                    else{
                        $return_object['errors'][] = "Required data not assign";
                    }



                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$get_adjustment_data);
                }

            }
            return $return_object;
        }
        function add_undelivered_cancel(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->undelivered_cancel_info_validator();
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
                $document_row_id = $_REQUEST['document_row_id'];

                $document_sql = " left join invoice_bills on invoice_bills.document_row_id = documents.id  
    
                    where documents.id = :id";
                $document_info = $common->retriever("documents","documents.document_id,documents.type,invoice_bills.receiver_id,documents.branch_id",$document_sql,array(
                    ":id" => $document_row_id
                ));
                $document_type = $document_info['type'];
                $document_id = $document_info['document_id'];
                $document_branch_id = $document_info['branch_id'];
                $undelivered_info = $this->retriever->undelivered_info($document_id);
                if (!$undelivered_info){
                    $return_object['errors'][] = "Undelivered info not found";
                    return $return_object;
                }

                if (!$undelivered_info['undelivered_available']){
                    $return_object['messages'][] = "All items delivered/undelivered items canceled.";
                    return $return_object;
                }

                $get_adjustment_data = $this->other->undelivered_cancel_data($undelivered_info['items']);

                if ($get_adjustment_data['status']){
                    $root_document_row_id = $document_row_id;
                    $original_files = $_FILES;
                    $note = "";
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    else{
                        $_REQUEST['note'] = $note;
                    }


                    if (isset($get_adjustment_data['undelivered_data']) and isset($get_adjustment_data['calculation'])){
                        try {
                            $invoice_bill_items_updates = array();
                            $invoice_bill_updates = array();
                            $document_creator = $common->document_creator("invoice", "undelivered_cancel");
                            if ($document_creator) {
                                $undelivered_cancel_row_id = $document_creator["row_id"];

                                $account_model = array(
                                    "document_type" => $document_type,
                                    "document_id" => $document_id,
                                    "source" => array()
                                );

                                $calculation_data = $get_adjustment_data['calculation'];
                                $undelivered_data = $get_adjustment_data['undelivered_data'];
                                $item_ids = array();
                                foreach ($undelivered_data as $item){
                                    $item_ids[] = $item['item_id'];
                                }
                                $item_ids_join = $common->sql_in_maker($item_ids);
                                $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                where branch_items.item_id in($item_ids_join) and branch_items.branch_id = :branch_id";
                                $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                                    ":branch_id" => $document_branch_id
                                ),true);

                                $cancel_data = array(
                                    ":document_row_id" => $undelivered_cancel_row_id,
                                    ":document_row_id_of" => $root_document_row_id,
                                    ":grand_total" => $calculation_data['grand_total'],
                                    ":net_payable_amount" => $calculation_data['net_payable_amount'],
                                    ":round_amount" => $calculation_data['round_amount'],
                                    ":time" => $time,
                                    ":active" => 1,
                                    ":creator" => $logged_user_id,
                                    ":note" => $note,
                                    ":total_paid_amount" => 0,
                                );

                                $account_model['source'][] = array(
                                    "name" => "cancel_net_payable_amount",
                                    "amount" => $calculation_data['net_payable_amount'],
                                    "source_id" => $document_info['receiver_id'],
                                );
                                $account_model['source'][] = array(
                                    "name" => "cancel_round_amount",
                                    "amount" => $calculation_data['round_amount'],
                                    "source_id" => $document_info['receiver_id'],
                                );


                                $invoice_bill_updates = array(
                                    ":update_amount" => $calculation_data['net_payable_amount'],
                                    ":document_row_id" => $root_document_row_id,
                                );


                                $columns = "document_row_id,document_row_id_of,grand_total,net_payable_amount,round_amount,time,active,creator,note,total_paid_amount";
                                $values = ":document_row_id,:document_row_id_of,:grand_total,:net_payable_amount,:round_amount,:time,:active,:creator,:note,:total_paid_amount";
                                $save = $common->creator("undelivered_cancel_records",$columns,$values,$cancel_data);
                                if (!$save){
                                    $return_object['errors'][] = "Cancel record data save failed";
                                }
                                else{

                                    $undelivered_item_entries = array();
                                    foreach ($undelivered_data as $item){
                                        $undelivered_item_entries[] = array(
                                            ":document_row_id" => $undelivered_cancel_row_id,
                                            ":item_id" => $item['item_id'],
                                            ":unit_id" => $item['unit_id'],
                                            ":quantity" => $item['quantity'],
                                            ":flat_quantity" => $item['flat_quantity'],
                                            ":time" => $time,
                                            ":active" => 1,
                                            ":rate" => $item['rate'],
                                            ":line_total" => $item['line_total'],
                                            ":remarks" => $item['remarks'],
                                        );

                                        $account_model['source'][] = array(
                                            "name" => "undelivered_cancel_item",
                                            "amount" => $item['line_total'],
                                            "source_id" => $document_info['receiver_id'],
                                            "advance_source" => $item['item_id']
                                        );
                                        $invoice_bill_items_updates[] = array(
                                            ":item_id" => $item['item_id'],
                                            ":document_row_id" => $root_document_row_id,
                                            ":quantity" => $item['flat_quantity'],
                                        );
                                        /// reserve open stock
                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                            "item_id" => $item['item_id'],
                                            "advance_type" => "reserve_branch_item"
                                        ),false);

                                        if ($filter_branch_item){
                                            $account_model['source'][] = array(
                                                "name" => "cs_reserve_open_stock_item",
                                                "amount" => $item['flat_quantity'],
                                                "source_id" => $document_info['receiver_id'],
                                                "account_id" => $filter_branch_item['account_id'],
                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                            );
                                        }
                                        else{
                                            $return_object['errors'][] = "Branch item not found";
                                        }

                                    }
                                    $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active,rate,line_total,remarks";
                                    $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active,:rate,:line_total,:remarks";
                                    $save = $common->creator("undelivered_cancel_items",$columns,$values,$undelivered_item_entries,true);
                                    if (!$save){
                                        $return_object['errors'][] = "Cancel items records failed";
                                    }
                                    else{
                                        ////// update root document status
                                        $update_sql = "total_cancel_amount = total_cancel_amount + :update_amount where document_row_id = :document_row_id";
                                        $update = $common->modifier("invoice_bills",$update_sql,$invoice_bill_updates);
                                        if (!$update){
                                            $return_object['errors'][] = "Root document update failed";
                                        }
                                        else{
                                            $update_sql = "canceled_quantity = canceled_quantity + :quantity where document_row_id = :document_row_id and item_id = :item_id";
                                            $update = $common->modifier("invoice_bill_items",$update_sql,$invoice_bill_items_updates,true);
                                            if (!$update){
                                                $return_object['errors'][] = "Root document items update failed";
                                            }
                                            else{
                                                //// record accounts data
                                                try{
                                                    $status = $common->account_manager($account_model,$document_info['branch_id']);
                                                    if (!$status){
                                                        $return_object['errors'][] = "Accounts not adjust";
                                                    }
                                                    else{

                                                        $return_object['status'] = 1;
                                                        /// record for activities this task
                                                        try{
                                                            $record = $common->add_activities("cancel_undelivered",$document_row_id);
                                                            if (!$record){
                                                                $return_object['errors'][] = "Activity record failed";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                                        }
                                                        $assign_delivered_status = $common->assign_delivery_status($document_row_id);
                                                        if (!$assign_delivered_status){
                                                            $return_object['errors'][] = "Delivery status not assign";
                                                        }
                                                        else{
                                                            $return_object['delivery_status'] = $assign_delivered_status;
                                                        }

                                                        //upload support  image
                                                        $support_document_files = $common->multiple_image_uploader("image","undelivered cancel");
                                                        if ($support_document_files['status']){
                                                            $upload_data = $support_document_files['upload_data'];
                                                            $support_images_entries = array();
                                                            $time = $common->custom_time();
                                                            foreach ($upload_data as $file_info){
                                                                $support_images_entries[] = array(
                                                                    ":support_id" => $undelivered_cancel_row_id,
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
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }

                                                /// check any payment available and create a receipt
                                                $root_total_paid_amount = $undelivered_info['total_paid_amount'];
                                                $withdrawal_possibility = $root_total_paid_amount - ($undelivered_info['total_return_amount'] + $undelivered_info['total_cancel_amount']);
                                                if ($withdrawal_possibility > 0){
                                                    $withdrawal_amount = $calculation_data['net_payable_amount'];
                                                    if ($withdrawal_possibility < $calculation_data['net_payable_amount']){
                                                        $withdrawal_amount = $withdrawal_possibility;
                                                    }
                                                    $source_type = "customer_withdrawal";
                                                    $withdrawal_sub_type = "payment";

                                                    $_REQUEST['issue_date'] = date("Y-m-d");
                                                    $_REQUEST['source'][] = $source_type;
                                                    $_REQUEST['category_name'][] = "";
                                                    $_REQUEST['account_id'][] = "";
                                                    $_REQUEST['amount'][] = $withdrawal_amount;
                                                    $_REQUEST['receiver_id'] = $undelivered_info['receiver_id'];
                                                    $_REQUEST['note'] = "Auto withdrawal for cancel ";
                                                    $_REQUEST['document_type'] = "receipt";
                                                    $_REQUEST['document_sub_type'] = $withdrawal_sub_type;
                                                    $_REQUEST['user_balance_adjustment'] = 1;
                                                    $receipt_generate = $this->add_receipt();
                                                    if (!$receipt_generate['status']){
                                                        $receipt_errors = $receipt_generate['errors'];
                                                        $receipt_messages = $receipt_generate['messages'];
                                                        $return_object['errors'] = array_merge($return_object['errors'],$receipt_errors);
                                                        $return_object['messages'] = array_merge($return_object['messages'],$receipt_messages);
                                                    }
                                                    else{
                                                        $new_receipt_data = $receipt_generate['data'];
                                                        $update_support_sql = "support_document_row_id = :support_id where document_row_id = :document_row_id";
                                                        $update_support_sql_data = array(
                                                            ":support_id" => $new_receipt_data['id'],
                                                            ":document_row_id" => $undelivered_cancel_row_id
                                                        );
                                                        try{
                                                            $update = $common->modifier("undelivered_cancel_records",$update_support_sql,$update_support_sql_data);
                                                            if (!$update){
                                                                $return_object['errors'][] = "Support document id not update";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }
                                                    }
                                                }
                                                else{
                                                    /// if withdrawal amount is not available change payment status
                                                    $update_support_sql = "payment_status = :status where id = :document_row_id";
                                                    $update_support_sql_data = array(
                                                        ":status" => "paid",
                                                        ":document_row_id" => $undelivered_cancel_row_id
                                                    );
                                                    try{
                                                        $update = $common->modifier("documents",$update_support_sql,$update_support_sql_data);
                                                        if (!$update){
                                                            $return_object['errors'][] = "Payment status not update";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }

                                            }
                                        }
                                    }
                                }
                            }
                            else{
                                $return_object['errors'][] = "Document create failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                        /// save note  for last update by this logged user
                        try{
                            $helpers = array(
                                "note" => $_REQUEST['note'],
                            );
                            $update = $common->update_document_helpers($helpers,'invoice',"cash_sale");
                            if (!$update){
                                $return_object['errors'][] = "Note not update";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "Required data not assign";
                    }



                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$get_adjustment_data);
                }

            }
            return $return_object;
        }

        function add_stock_recognition(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $time = $common->custom_time();
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            $validation = $this->validator->stock_recognition_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $logged_user_id = $common->logged_user_id();
                $receiver_id = $_REQUEST['receiver_id'];

                $merge_data = array();
                foreach ($_REQUEST['item_id'] as $index => $item_id){
                    $quantity = $_REQUEST['quantity'][$index];
                    if (isset($merge_data[$item_id])){
                        $merge_data[$item_id]['quantity'] += $quantity;
                        $merge_data[$item_id]['time_of_item'] += 1;
                    }
                    else{
                        $merge_data[$item_id] = array(
                            "quantity" => $quantity,
                            "time_of_item" => 1
                        );
                    }
                }

                $_REQUEST['item_id'] = array_unique($_REQUEST['item_id']);

                foreach ($merge_data as $item_id => $item){
                    if ($item['time_of_item'] > 1){
                        $index_of_item = $common->index_number_in_list($_REQUEST['item_id'],$item_id);

                        if (strlen($index_of_item)){
                            $_REQUEST['quantity'][$index_of_item] = $item['quantity'];
                        }
                    }
                }
                
                $item_ids = $_REQUEST['item_id'];
                $quantities = $_REQUEST['quantity'];
                $units = $_REQUEST['item_unit'];
                $document_type_option = $_REQUEST['type_option'];
                $items_data = array();
                $recognition_slip = array();
                $recognition_slip_item_entries = array();
                foreach ($item_ids as $index => $item_id){
                    $quantity = $quantities[$index];
                    $unit_id = $units[$index];
                    if ($quantity){
                        $items_data[] = array(
                            "item_id" => $item_id,
                            "quantity" => $quantity,
                            "unit_id" => $unit_id
                        );
                    }
                }
                $join_item_ids = $common->sql_in_maker($item_ids);
                $items_information = $common->retriever("items","*","where item_id in($join_item_ids)",array(),true);
                $items_units = $common->retriever("item_units","*","where item_id in($join_item_ids)",array(),true);
                if ($items_data){
                    /// make a recognition slip id
                    try{
                        $document_creator = $common->document_creator("recognition",$document_type_option);
                        if ($document_creator) {
                            $recognition_document_row_id = $document_creator["row_id"];
                            $note = "";
                            if (isset($_REQUEST['note'])){
                                $note = $_REQUEST['note'];
                            }
                            $memo_number = "";
                            if (isset($_REQUEST['memo_number'])){
                                $memo_number = $_REQUEST['memo_number'];
                            }

                            $issue_date = $time;
                            if (isset($_REQUEST['issue_date'])){
                                $issue_date = $_REQUEST['issue_date'];
                            }
                            $recognition_slip = array(
                                ":document_row_id" => $recognition_document_row_id,
                                ":document_row_id_of" => "",
                                ":ware_house_id" => $receiver_id,
                                ":time" => $time,
                                ":active" => 0,
                                ":creator" => $logged_user_id,
                                ":note" => $note,
                                ":memo_number" => $memo_number,
                                ":issue_date" => $issue_date,
                            );


                            foreach ($items_data as $item){
                                $item_units = $common->filter_in_array($items_units,array(
                                    "item_id" => $item['item_id']
                                ));
                                $flat_quantity = $common->item_unit_quantity($item['quantity'],$item['unit_id'],$item['item_id'],"default",$item_units);
                                $recognition_slip_item_entries[] = array(
                                    ":document_row_id" => $recognition_document_row_id,
                                    ":item_id" => $item['item_id'],
                                    ":unit_id" => $item['unit_id'],
                                    ":quantity" => $item['quantity'],
                                    ":flat_quantity" => $flat_quantity,
                                    ":time" => $time,
                                    ":active" => 0,
                                );
                            }

                            if ($recognition_slip){
                                $columns = "document_row_id,document_row_id_of,ware_house_id,time,active,creator,note,memo_number,issue_date";
                                $values = ":document_row_id,:document_row_id_of,:ware_house_id,:time,:active,:creator,:note,:memo_number,:issue_date";
                                $save = $common->creator("recognition_slips",$columns,$values,$recognition_slip);
                                if (!$save){
                                    $return_object['errors'][] = "Recognition slip data not saved";
                                }
                                else{
                                    $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active";
                                    $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active";
                                    $save = $common->creator("recognition_slip_items",$columns,$values,$recognition_slip_item_entries,true);
                                    if (!$save){
                                        $return_object['errors'][] = "Recognition slip item data not saved";
                                    }
                                }

                                /// coordinator add
                                if (isset($_REQUEST['coordinator'])){

                                    $time = $common->custom_time();
                                    $new_coordinators = array();
                                    foreach ($_REQUEST['coordinator'] as $coordinator){
                                        $new_coordinators[] =array(
                                            ":document_row_id" => $recognition_document_row_id,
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

                                //upload support  image
                                $support_document_files = $common->multiple_image_uploader("image",$document_type_option);
                                if ($support_document_files['status']){
                                    $upload_data = $support_document_files['upload_data'];
                                    $support_images_entries = array();
                                    $time = $common->custom_time();
                                    foreach ($upload_data as $file_info){
                                        $support_images_entries[] = array(
                                            ":support_id" => $recognition_document_row_id,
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
                                /// save note  for last update by this logged user
                                try{
                                    $helpers = array(
                                        "note" => $recognition_slip[':note'],
                                    );
                                    $update = $common->update_document_helpers($helpers,'recognition',$document_type_option);
                                    if (!$update){
                                        $return_object['errors'][] = "Note not update";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                }


                                $recognition_status = $common->assign_recognition_status($recognition_document_row_id);
                                if (!$recognition_status){
                                    $return_object['errors'][] = "Recognition status update failed";
                                }
                                else{
                                    // get gdn data
                                    $sql = " where documents.id=:document_row_id";

                                    $columns = "documents.*,
                                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                    ";
                                    $sql_data = array(
                                        ":document_row_id" => $recognition_document_row_id,
                                    );
                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                    $return_object['data'] = $find;
                                    $return_object['status'] = 1;

                                }
                            }

                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['messages'][] = "At least 1 valid item required";
                }


            }
            return $return_object;

        }
        function add_damage_out(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $time = $common->custom_time();
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            $validation = $this->validator->damage_out_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $logged_user_id = $common->logged_user_id();

                $_REQUEST['item_id'] = array_unique($_REQUEST['item_id']);

                $item_ids = $_REQUEST['item_id'];
                $note = $_REQUEST['note'];
                $quantities = $_REQUEST['quantity'];
                $units = $_REQUEST['item_unit'];
                $rates = $_REQUEST['rate'];
                $items_data = array();
                $damage_out = array();
                $total_amount = 0;
                $damage_out_item_entries = array();
                $join_item_ids = $common->sql_in_maker($item_ids);
                $items_information = $common->retriever("items","*","where item_id in($join_item_ids)",array(),true);
                $items_units = $common->retriever("item_units","*","where item_id in($join_item_ids)",array(),true);

                $logged_branch_id = $common->logged_branch_id();
                $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                left join items on items.item_id = branch_items.item_id 
                where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,items.default_unit_id,map_sources.advance_type",$branch_items_data_sql,array(
                    ":branch_id" => $logged_branch_id
                ),true);
                foreach ($item_ids as $index => $item_id){
                    $quantity = $quantities[$index];
                    $unit_id = $units[$index];
                    $rate = $rates[$index];
                    if ($quantity){
                        $line_total = $quantity * $rate;
                        $total_amount += $line_total;
                        $item_units = $common->filter_in_array($items_units,array(
                            "item_id" => $item_id
                        ));
                        try {
                            $flat_quantity = $common->item_unit_quantity($quantity,$unit_id,$item_id,"default",$item_units);

                            $branch_item_info = $common->filter_in_array($branch_items_data,array(
                                "item_id" => $item_id
                            ),false);
                            if ($branch_item_info){
                                $items_data[] = array(
                                    "item_id" => $item_id,
                                    "quantity" => $quantity,
                                    "unit_id" => $unit_id,
                                    "rate" => $rate,
                                    "line_total" => $line_total,
                                    "flat_quantity" => $flat_quantity,
                                );
                                if ($branch_item_info['stock'] < $flat_quantity){
                                    $unit_quantity = $common->item_unit_quantity($branch_item_info['stock'],$branch_item_info['default_unit_id'],$item_id,$unit_id,$item_units,false,true);
                                    $return_object['messages'][] = "Not possible for maximum stock is $unit_quantity";
                                }
                            }
                            else{
                                $return_object['errors'][] = "Branch item info not found";
                            }


                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                    }
                }





                if ($items_data){
                    if (!$common->error_in_object($return_object)){
                        /// make a damage_out slip id
                        try{
                            $document_creator = $common->document_creator("bill","damage_out");
                            if ($document_creator) {
                                $damage_out_document_row_id = $document_creator["row_id"];
                                $account_model = array(
                                    "document_type" => "bill",
                                    "document_id" => $document_creator['document_id'],
                                    "source" => array()
                                );
                                /// action for round figure of net payable amount
                                $round_info = $this->common->round($total_amount);
                                $round_amount = $round_info['round_amount'];
                                $net_payable_amount = $round_info['amount'];

                                $damage_out = array(
                                    ":document_row_id" => $damage_out_document_row_id,
                                    ":time" => $time,
                                    ":active" => 1,
                                    ":creator" => $logged_user_id,
                                    ":note" => $note,
                                    ":grand_total" => $total_amount,
                                    ":round_amount" => $round_amount,
                                    ":net_payable_amount" => $net_payable_amount,
                                );

                                foreach ($items_data as $item){
                                    $damage_out_item_entries[] = array(
                                        ":document_row_id" => $damage_out_document_row_id,
                                        ":item_id" => $item['item_id'],
                                        ":unit_id" => $item['unit_id'],
                                        ":quantity" => $item['quantity'],
                                        ":flat_quantity" => $item['flat_quantity'],
                                        ":line_total" => $item['line_total'],
                                        ":rate" => $item['rate'],
                                        ":time" => $time,
                                        ":active" => 1,
                                    );
                                    $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                        "item_id" => $item['item_id'],
                                        "advance_type" => "branch_item"
                                    ),false);
                                    if ($filter_branch_item){
                                        $account_model['source'][] = array(
                                            "name" => "damage_stock",
                                            "amount" => $item['flat_quantity'],
                                            "source_id" => "",
                                            "account_id" => $filter_branch_item['account_id'],
                                            "advance_source" => $filter_branch_item['branch_item_id'],
                                        );
                                    }
                                    else{
                                        $return_object['errors'][] = "Branch item not found";
                                    }

                                }

                                if (!$common->error_in_object($return_object) and $damage_out){
                                    $columns = "document_row_id,time,active,creator,note,net_payable_amount,grand_total,round_amount";
                                    $values = ":document_row_id,:time,:active,:creator,:note,:net_payable_amount,:grand_total,:round_amount";
                                    $save = $common->creator("damage_outs",$columns,$values,$damage_out);
                                    if (!$save){
                                        $return_object['errors'][] = "damage_out slip data not saved";
                                    }
                                    else{
                                        $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active,rate,line_total";
                                        $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active,:rate,:line_total";
                                        $save = $common->creator("damage_out_items",$columns,$values,$damage_out_item_entries,true);
                                        if (!$save){
                                            $return_object['errors'][] = "damage_out slip item data not saved";
                                        }
                                    }

                                    /// coordinator add
                                    if (isset($_REQUEST['coordinator'])){

                                        $time = $common->custom_time();
                                        $new_coordinators = array();
                                        foreach ($_REQUEST['coordinator'] as $coordinator){
                                            $new_coordinators[] =array(
                                                ":document_row_id" => $damage_out_document_row_id,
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

                                    //upload support  image
                                    $support_document_files = $common->multiple_image_uploader("image","damage_out");
                                    if ($support_document_files['status']){
                                        $upload_data = $support_document_files['upload_data'];
                                        $support_images_entries = array();
                                        $time = $common->custom_time();
                                        foreach ($upload_data as $file_info){
                                            $support_images_entries[] = array(
                                                ":support_id" => $damage_out_document_row_id,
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

                                    $accounts_assign = $common->account_manager($account_model);


                                    // get gdn data
                                    $sql = " where documents.id=:document_row_id";

                                    $columns = "documents.*,
                                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                    ";
                                    $sql_data = array(
                                        ":document_row_id" => $damage_out_document_row_id,
                                    );
                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                    $return_object['data'] = $find;
                                    $return_object['status'] = 1;

                                    $join_item_ids = $common->sql_in_maker($item_ids);
                                    $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                                    left join item_units on item_units.id = items.default_unit_id 
                                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                                    $last_stock_sql_data = array(
                                        ":branch_id" => $logged_branch_id
                                    );
                                    $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                                    $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                                    $return_object['stock_updates'] = $stock_update_list;

                                }
                                /// save note  for last update by this logged user
                                try{
                                    $helpers = array(
                                        "note" => $damage_out[':note'],
                                    );
                                    $update = $common->update_document_helpers($helpers,'bill',"damage_out");
                                    if (!$update){
                                        $return_object['errors'][] = "Note not update";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                }


                            }

                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                }
                else{
                    $return_object['messages'][] = "At least 1 valid item required";
                }


            }
            return $return_object;

        }

        function add_manufacture(){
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
//            $return_object['data'] = $_REQUEST;


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $document_sub_type = "";
            $validation = $this->validator->manufacture_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $manufacture_data = $validation['data'];
                if (!$manufacture_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $document_type = $manufacture_data['document_type'];
                    $type_option = $manufacture_data['type_option'];

                    /// validate and get items first
                    $items_validator = $this->other->manufacture_items_of_form();
                    if (!$items_validator['status']){
                        $messages = $items_validator['messages'];
                        $errors = $items_validator['errors'];
                        $return_object['errors'] = $errors;
                        $return_object['messages'] = $messages;
                        return $return_object;
                    }
                    else{
                        /// check required information has been exist
                        if (isset($items_validator['raw_materials']) and isset($items_validator['finished_goods'])){
                            /// create document
                            try{
                                $raw_materials = $items_validator['raw_materials'];
                                $finished_goods = $items_validator['finished_goods'];
                                $document_sub_type = $type_option;
                                /// document date by issue date
                                $date_time = $common->custom_time();
                                if (isset($_REQUEST['issue_date'])){
                                    $time = $common->text_date_time("H:i:s",$date_time);
                                    $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                                }

                                $document_creator = $common->document_creator($document_type,$type_option,"");
                                if ($document_creator){
                                    $document_row_id = $document_creator["row_id"];
                                    $document_id = $document_creator["document_id"];
                                    $manufacture_sql_data = array(
                                        ":document_row_id" => $document_row_id,
                                        ":issue_date" => $manufacture_data['issue_date'],
                                        ":note" => $manufacture_data['note'],
                                        ":active" => 1,
                                        ":time" => $date_time,
                                        ":creator_id" => $logged_user_id,
                                    );

                                    //// send manufacture data
                                    $manufacture_columns = "document_row_id,issue_date,note,active,time,creator_id";
                                    $manufacture_values = ":document_row_id,:issue_date,:note,:active,:time,:creator_id";


                                    try{
                                        $send_manufacture = $common->creator("manufactures",$manufacture_columns,$manufacture_values,$manufacture_sql_data);
                                        if (!$send_manufacture){
                                            $return_object['errors'][] = "manufacture data send failed";
                                        }
                                        else{
                                            $manufacture_items_sql_data = array();
                                            $item_ids = array();
                                            /// too document base stock data for average price/stock value
                                            $document_base_stocks_entries = array();
                                            $document_base_stocks_items = array();/// for invoice
                                            foreach ($raw_materials as $item_info){
                                                $new_object = array(
                                                    ":document_row_id" => $document_row_id,
                                                    ":item_id" => $item_info['item_id'],
                                                    ":type" => $item_info['type'],
                                                    ":unit_id" => $item_info['unit_id'],
                                                    ":quantity" => $item_info['quantity'],
                                                    ":flat_quantity" => $item_info['flat_quantity'],
                                                    ":rate" => $item_info['rate'],
                                                    ":line_total" => $item_info['line_total'],
                                                    ":active" => 1,
                                                    ":time" => $date_time,
                                                    ":purchase_price_data" => json_encode($item_info['purchase_price_data']),
                                                );

                                                $document_base_stocks_items[] = array(
                                                    "item_id" => $item_info['item_id'],
                                                    "quantity" => $item_info['flat_quantity']
                                                );

                                                $manufacture_items_sql_data[] = $new_object;
                                                $item_ids[] = $item_info['item_id'];

                                            }
                                            foreach ($finished_goods as $item_info){
                                                $new_object = array(
                                                    ":document_row_id" => $document_row_id,
                                                    ":item_id" => $item_info['item_id'],
                                                    ":unit_id" => $item_info['unit_id'],
                                                    ":type" => $item_info['type'],
                                                    ":quantity" => $item_info['quantity'],
                                                    ":flat_quantity" => $item_info['flat_quantity'],
                                                    ":rate" => $item_info['rate'],
                                                    ":line_total" => $item_info['line_total'],
                                                    ":active" => 1,
                                                    ":time" => $date_time,
                                                    ":purchase_price_data" => json_encode(array()),
                                                );

                                                $document_base_stocks_entries[] = array(
                                                    "quantity" => $item_info['flat_quantity'],
                                                    "rate" => $common->flat_price($item_info['quantity'],$item_info['rate'],$item_info['flat_quantity']),
                                                    "item_id" => $item_info['item_id'],
                                                    "document_row_id" => $document_row_id,
                                                );

                                                $manufacture_items_sql_data[] = $new_object;
                                                $item_ids[] = $item_info['item_id'];

                                            }


                                            /// send manufacture items
                                            $manufacture_items_columns = "document_row_id,type,item_id,unit_id,quantity,flat_quantity,
                                            rate,line_total,active,time,purchase_price_data";

                                            $manufacture_items_values = ":document_row_id,:type,:item_id,:unit_id,:quantity,:flat_quantity,
                                            :rate,:line_total,:active,:time,:purchase_price_data";

                                            try{
                                                $send_items = $common->creator("manufacture_items",$manufacture_items_columns,$manufacture_items_values,$manufacture_items_sql_data,true);
                                                if (!$send_items){
                                                    $return_object['errors'][] = "manufacture items data send failed";
                                                }
                                                else{

                                                    /// send document base stock data for finished goods
                                                    $document_base_stocks_create_list = array(
                                                        array(
                                                            "branch_id" => $logged_branch_id,
                                                            "items" => $document_base_stocks_entries
                                                        )
                                                    );
                                                    $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
                                                    $create_document_base_stocks = $document_base_stock_creator->action();
                                                    if (!$create_document_base_stocks){
                                                        $return_object['errors'] = $document_base_stock_creator->errors;
                                                        $return_object['errors'][] = "Document base stock create failed";

                                                    }

                                                    /// document base stock updates for raw materials
                                                    $document_base_stocks_update_list = array(
                                                        array(
                                                            "branch_id" => $logged_branch_id,
                                                            "items" => $document_base_stocks_items
                                                        )
                                                    );
                                                    $document_base_stock_update_manager = new multiple_branches_document_base_stock_update($document_base_stocks_update_list,$common->connection);
                                                    $update_document_base_stocks = $document_base_stock_update_manager->action();
                                                    if (!$update_document_base_stocks){
                                                        $return_object['errors'] = $document_base_stock_update_manager->errors;
                                                        $return_object['errors'][] = "Document base stock update failed";

                                                    }


                                                    // get manufacture data
                                                    $sql = " inner join manufactures on manufactures.document_row_id=documents.id 
                                                   
                                                    where documents.id=:document_row_id";

                                                    $columns = "documents.*,'' as receiver_name,
                                                concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                ";
                                                    $sql_data = array(
                                                        ":document_row_id" => $document_row_id,
                                                    );
                                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                                    $return_object['data'] = $find;


                                                    $account_model = array(
                                                        "document_type" => $document_type,
                                                        "document_id" => $document_id,
                                                        "source" => array(

                                                        )
                                                    );


                                                    $join_item_ids = $common->sql_in_maker($item_ids);
                                                    $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
                                                    $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                                                        ":branch_id" => $logged_branch_id
                                                    ),true);


                                                    /// accounts and user wise data update
                                                    $item_ids_for_join = array();
                                                    foreach ($raw_materials as $item){
                                                        $item_id = $item['item_id'];
                                                        $item_ids_for_join[] = "'".$item_id."'";
                                                        $quantity = $item['flat_quantity'];
                                                        $line_total = $item['line_total'];

                                                        /// quantity object for account entry
                                                        $new_object = array(
                                                            "name" => "raw_materials",
                                                            "amount" => $line_total,
                                                            "source_id" => "",
                                                            "advance_source" => $item_id
                                                        );
                                                        $account_model['source'][] = $new_object;

                                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                                            "item_id" => $item_id,
                                                            "branch_id" => $logged_branch_id,
                                                            "advance_type" => "branch_item"
                                                        ),false);
                                                        if ($filter_branch_item){
                                                            $account_model['source'][] = array(
                                                                "name" => "raw_materials_stock",
                                                                "amount" => $quantity,
                                                                "source_id" => "",
                                                                "account_id" => $filter_branch_item['account_id'],
                                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                                            );
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Branch item not found";
                                                        }

                                                    }
                                                    foreach ($finished_goods as $item){
                                                        $item_id = $item['item_id'];
                                                        $item_ids_for_join[] = "'".$item_id."'";
                                                        $quantity = $item['flat_quantity'];
                                                        $line_total = $item['line_total'];

                                                        /// quantity object for account entry
                                                        $new_object = array(
                                                            "name" => "finished_goods",
                                                            "amount" => $line_total,
                                                            "source_id" => "",
                                                            "advance_source" => $item_id
                                                        );
                                                        $account_model['source'][] = $new_object;

                                                        $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                                            "item_id" => $item_id,
                                                            "branch_id" => $logged_branch_id,
                                                            "advance_type" => "branch_item"
                                                        ),false);
                                                        if ($filter_branch_item){
                                                            $account_model['source'][] = array(
                                                                "name" => "finished_goods_stock",
                                                                "amount" => $quantity,
                                                                "source_id" => "",
                                                                "account_id" => $filter_branch_item['account_id'],
                                                                "advance_source" => $filter_branch_item['branch_item_id'],
                                                            );
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Branch item not found";
                                                        }

                                                    }


                                                    //// record accounts data
                                                    try{
                                                        $status = $common->account_manager($account_model);
                                                        if (!$status){
                                                            $return_object['errors'][] = "Accounts not adjust";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }


                                                    /// return update stock data for manage front end item stock info
                                                    $join_item_ids = join(",",$item_ids_for_join);
                                                    $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                                                    left join item_units on item_units.id = items.default_unit_id 
                                                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                                                    $last_stock_sql_data = array(
                                                        ":branch_id" => $logged_branch_id
                                                    );
                                                    $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                                                    $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                                                    $return_object['stock_updates'] = $stock_update_list;


                                                    /// stock out notification
                                                    foreach ($stock_update_list as $item){
                                                        $notification_entries = array();
                                                        $notification_switch = $item['notification_switch'];
                                                        $notification_amount = $item['notification_amount'];
                                                        $stock = $item['stock'];
                                                        $item_name = $item['name'];
                                                        $unit_name = $item['unit_name'];
                                                        if ($notification_switch){
                                                            if ($stock <= $notification_amount){
                                                                $notification_entries[] = array(
                                                                    ":type" => "item_stock_out",
                                                                    ":user_id" => "",
                                                                    ":sender_id" => "alert",
                                                                    ":short_message" => "Stock out of ($item_name)",
                                                                    ":message" => "Your ($item_name) item stock is almost finished and remaining stock: $stock $unit_name",
                                                                    ":read_status" => 0,
                                                                    ":branch_id" => $common->logged_branch_id(),
                                                                    ":active" => 1,
                                                                    ":time" => $common->custom_time()
                                                                );
                                                            }
                                                        }
                                                        if ($notification_entries){
                                                            $notification_columns = "type,sender_id,user_id,short_message,message,read_status,branch_id,active,time";
                                                            $notification_values = ":type,:sender_id,:user_id,:short_message,:message,:read_status,:branch_id,:active,:time";
                                                            try{
                                                                $send_notification = $common->creator("notifications",$notification_columns,$notification_values,$notification_entries,true);
                                                                if (!$send_notification){
                                                                    $return_object['errors'][] = "Error notification not send";
                                                                }

                                                            }catch (Exception $exception){
                                                                $return_object['errors'][] = $exception->getMessage();
                                                            }
                                                        }
                                                    }


                                                    /// save note and remarks for last update by this logged user
                                                    try{
                                                        $helpers = array(
                                                            "note" => $manufacture_data['note'],
                                                        );
                                                        $update = $common->update_document_helpers($helpers,"manufacture",$manufacture_data['type_option']);
                                                        if (!$update){
                                                            $return_object['errors'][] = "Note not update";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                                    }
                                                    $return_object['last_updates'] = array(
                                                        "note" => $manufacture_data['note'],
                                                    );


                                                    $software_info = $this->retriever->settings_by_controller();
                                                    if ($software_info['offline']['active']) {
                                                        //// get invoice data for offline save
//                                                        $manufacture_data_for_offline = $this->other->bran($document_row_id);
//                                                        $return_object = array_merge($return_object, $manufacture_data_for_offline);
                                                    }

                                                    /// record for activities this task
                                                    try{
                                                        $activity_action = "manufacture";

                                                        $record = $common->add_activities($activity_action,$document_id);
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
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Created document info not found";
                                }

                            }catch (Exception $exception){
                                $return_object['errors'][] = "Document creator error for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Manufacture items information undefined";
                        }

                    }


                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;

            }
            return $return_object;
        }

        function order(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->order_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $order_items = array();
                $branch_ids = array();
                $item_ids = $_REQUEST['item_id'];

                $receiver_id = $_REQUEST['receiver_id'];
                $payment_method = $_REQUEST['payment_mode'];
                $date = date("Y-m-d");
                $_REQUEST['issue_date'] = $date;
                $_REQUEST['due_day'] = 0;
                $_REQUEST['note'] = "From pos";
                $_REQUEST['order_from_pos'] = true;
                if ($receiver_id){
                    $id_type_name = $common->id_type_name($receiver_id);
                    if ($id_type_name != "customer"){
                        $return_object['messages'][] = "You are not allow for order. Only customer will be grant";
                        return $return_object;
                    }
                }

                foreach ($_REQUEST['item_id'] as $index => $item_id){
                    $quantity = $_REQUEST['quantity'][$index];
                    $item_unit = $_REQUEST['item_unit'][$index];
                    $branch_id = $_REQUEST['branch_id'][$index];
                    $rate = $_REQUEST['rate'][$index];
                    $commission = $_REQUEST['commission'][$index];
                    $branch_ids[] = $branch_id;
                    $order_items[] = array(
                        "item_id" => $item_id,
                        "item_unit" => $item_unit,
                        "branch_id" => $branch_id,
                        "rate" => $rate,
                        "commission" => $commission,
                        "quantity" => $quantity,
                    );

                }

                $net_payable_amount = 0;

                foreach (array_unique($branch_ids) as $branch_id){
                    /// reset before information
                    $_REQUEST['item_id'] = array();
                    $_REQUEST['rate'] = array();
                    $_REQUEST['quantity'] = array();
                    $_REQUEST['item_unit'] = array();
                    $_REQUEST['commission'] = array();
                    $_REQUEST['commission_type'] = array();
                    $_REQUEST['vat_amount'] = array();
                    $_REQUEST['vat_type'] = array();
                    $_REQUEST['labor_cost_type'] = array();
                    $_REQUEST['labor_cost_amount'] = array();
                    $_REQUEST['tax_account_id'] = array();

                    $filter_branch_items = $common->filter_in_array($order_items,array(
                        "branch_id" => $branch_id
                    ));

                    if ($filter_branch_items){
                        $_REQUEST['document_branch_id'] = $branch_id;
                        foreach ($filter_branch_items as $item){
                            $_REQUEST['item_id'][] = $item['item_id'];
                            $_REQUEST['rate'][] = $item['rate'];
                            $_REQUEST['quantity'][] = $item['quantity'];
                            $_REQUEST['item_unit'][] = $item['item_unit'];
                            $_REQUEST['commission'][] = $item['commission'];
                        }

                        $invoice_calculation = $this->add_invoice_bill(true);
                        if ($invoice_calculation){
                            if (isset($invoice_calculation['status'])){
//                                        $return_object['errors'][] = "Error in $branch_id";
                                if ($common->error_in_object($invoice_calculation)){
                                    $return_object = $common->merge_return_objects($return_object,$invoice_calculation);
                                }
                            }
                            else{
                                $net_payable_amount += $invoice_calculation['net_payable_amount'];

                            }

                        }
                        else{
                            $return_object['errors'][] = "Invoice calculation data not found";
                        }

                    }

                }

                if (!$receiver_id){
                    try{
                        $noname_customer = $this->retriever->noname_customer();
                        if ($noname_customer){
                            $receiver_id = $noname_customer['user_id'];
                            $_REQUEST['receiver_id'] = $receiver_id;
                        }
                        else{
                            $return_object['errors'][] = "Noname user not found";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                    if ($payment_method == "self"){
                        $return_object['errors'][] = "Self payment not allow for noname user";
                    }
                }

                // if payment method is self . check user balance
                elseif($payment_method == "self"){
                    $customer_info = $this->retriever->customer_vendor_info($receiver_id);
                    if (!$customer_info){
                        $return_object['errors'][] = "Customer info not found";
                    }
                    else{
                        $customer_balance = $customer_info['balance'];
                        if ($customer_balance < $net_payable_amount){
                            $return_object['messages'][] = "Insufficient balance for self payment and not more than $customer_balance";
                        }


                    }
                }


                // if any error or message not found
                if (!$common->error_in_object($return_object)){
                    $auto_payment_switch = false;
                    if ($payment_method == "self"){
                        $auto_payment_switch = true;
                    }
                    elseif ($payment_method == "bank"){
                        $_REQUEST['bank_reconciliation'] = 1;
                    }
                    elseif ($payment_method == "mobile_bank"){
                        $_REQUEST['mobile_bank_reconciliation'] = 1;
                    }


                    $document_row_ids = array();

                    foreach (array_unique($branch_ids) as $branch_id){
                        /// reset before information
                        $_REQUEST['item_id'] = array();
                        $_REQUEST['rate'] = array();
                        $_REQUEST['quantity'] = array();
                        $_REQUEST['item_unit'] = array();
                        $_REQUEST['commission'] = array();
                        $_REQUEST['commission_type'] = array();
                        $_REQUEST['vat_amount'] = array();
                        $_REQUEST['vat_type'] = array();
                        $_REQUEST['labor_cost_type'] = array();
                        $_REQUEST['labor_cost_amount'] = array();
                        $_REQUEST['tax_account_id'] = array();

                        $filter_branch_items = $common->filter_in_array($order_items,array(
                            "branch_id" => $branch_id
                        ));
                        if ($filter_branch_items){
                            $_REQUEST['document_branch_id'] = $branch_id;
                            foreach ($filter_branch_items as $item){
                                $_REQUEST['item_id'][] = $item['item_id'];
                                $_REQUEST['rate'][] = $item['rate'];
                                $_REQUEST['quantity'][] = $item['quantity'];
                                $_REQUEST['item_unit'][] = $item['item_unit'];
                                $_REQUEST['commission'][] = $item['commission'];
                            }

                            $add_invoice = $this->add_invoice_bill(false,$auto_payment_switch,true);
                            $return_object['errors'] = array_merge($return_object['errors'],$add_invoice['errors']);
                            $return_object['messages'] = array_merge($return_object['messages'],$add_invoice['messages']);
                            if ($add_invoice['status']){
                                $document_row_ids[] = $add_invoice['data']['id'];
//                        $return_object['data'] = $add_invoice['data'];
                                unset($add_invoice['errors']);
                                unset($add_invoice['messages']);
                                unset($add_invoice['status']);
                                $return_object = array_merge($return_object,$add_invoice);
                                $return_object['status'] = 1;

                                if ($payment_method != "self"){
                                    if ($payment_method != "cash_on_delivery"){
                                        // generate payment
                                        $_REQUEST['amount'] = $add_invoice['net_payable_amount'];
                                        $_REQUEST['document_row_id'] = $add_invoice['data']['id'];
                                        $payment = $this->payment();
                                        $return_object['errors'] = array_merge($return_object['errors'],$payment['errors']);
                                        $return_object['messages'] = array_merge($return_object['messages'],$payment['messages']);
                                        if (!$payment['status']){
                                            $return_object['status'] = 0;
                                        }
                                    }

                                }
                            }



                        }
                    }
                    $order_total_info = array(
                        ":grand_total" => 0,
                        ":actual_total_price" => 0,
                        ":total_vat" => 0,
                        ":total_labor_cost" => 0,
                        ":total_transport_cost" => 0,
                        ":total_commission" => 0,
                        ":net_payable_amount" => 0,
                        ":round_amount" => 0,
                        ":discount" => 0,
                        ":total_paid_amount" => 0,
                        ":total_return_amount" => 0,
                        ":withdrawal_paid_amount" => 0,
                        ":net_withdrawal_amount" => 0,
                        ":change_total" => 0,
                        ":change_delivered_total" => 0,
                        ":change_balance" => 0,
                        ":total_cancel_amount" => 0,
                        ":bonus_total" => 0,
                        ":receiver_id" => $receiver_id,
                    );
                    $join_document_ids = $common->sql_in_maker($document_row_ids);
                    $invoices_data = $common->retriever("invoice_bills","*","where document_row_id in($join_document_ids)",array(),true);
                    foreach ($invoices_data as $invoice){
                        $order_total_info[':grand_total'] += $invoice['grand_total'];
                        $order_total_info[':actual_total_price'] += $invoice['actual_total_price'];
                        $order_total_info[':total_vat'] += $invoice['total_vat'];
                        $order_total_info[':total_labor_cost'] += $invoice['total_labor_cost'];
                        $order_total_info[':total_transport_cost'] += $invoice['total_transport_cost'];
                        $order_total_info[':total_commission'] += $invoice['total_commission'];
                        $order_total_info[':net_payable_amount'] += $invoice['net_payable_amount'];
                        $order_total_info[':round_amount'] += $invoice['round_amount'];
                        $order_total_info[':discount'] += $invoice['discount'];
                        $order_total_info[':total_paid_amount'] += $invoice['total_paid_amount'];
                        $order_total_info[':total_return_amount'] += $invoice['total_return_amount'];
                        $order_total_info[':withdrawal_paid_amount'] += $invoice['withdrawal_paid_amount'];
                        $order_total_info[':net_withdrawal_amount'] += $invoice['net_withdrawal_amount'];
                        $order_total_info[':change_total'] += $invoice['change_total'];
                        $order_total_info[':change_delivered_total'] += $invoice['change_delivered_total'];
                        $order_total_info[':change_balance'] += $invoice['change_balance'];
                        $order_total_info[':total_cancel_amount'] += $invoice['total_cancel_amount'];
                        $order_total_info[':bonus_total'] += $invoice['bonus_total'];

                    }
                    try{
                        $document_info = $common->document_creator("order","customer_order","public");
                        if ($document_info){
                            $order_total_info[':document_row_id'] = $document_info['row_id'];
                            $order_total_info[':active'] = 1;
                            $order_total_info[':creator'] = $common->logged_user_id();
                            $order_total_info[':time'] = $common->custom_time();
                            $columns = "document_row_id,receiver_id,grand_total,actual_total_price,total_vat,total_labor_cost,total_transport_cost,total_commission,net_payable_amount,
                            round_amount,discount,total_paid_amount,total_return_amount,withdrawal_paid_amount,net_withdrawal_amount,change_total,change_delivered_total,change_balance,
                            total_cancel_amount,bonus_total,active,time,creator";

                            $values = ":document_row_id,:receiver_id,:grand_total,:actual_total_price,:total_vat,:total_labor_cost,:total_transport_cost,:total_commission,:net_payable_amount,
                            :round_amount,:discount,:total_paid_amount,:total_return_amount,:withdrawal_paid_amount,:net_withdrawal_amount,:change_total,:change_delivered_total,:change_balance,
                            :total_cancel_amount,:bonus_total,:active,:time,:creator";

                            $save_order = $common->creator("orders",$columns,$values,$order_total_info);
                            if (!$save_order){
                                $return_object['status'] = 0;
                                $return_object['errors'][] = "Order data save failed";
                            }
                            else{
                                $return_object['document_id'] = $document_info['document_id'];
                                /// update order id of all current invoices
                                $update = $common->modifier("invoice_bills","order_id = :order_id where document_row_id in($join_document_ids)",array(
                                    ":order_id" => $document_info['row_id']
                                ));
                                if (!$update){
                                    $return_object['errors'][] = "Order id not set current all invoices";
                                }
                                else{
                                    $return_object['status'] = 1;
                                    $return_object['document_row_id'] = $order_total_info[':document_row_id'];
                                    $return_object['member_id'] = $document_info['member_id'];
                                }
                                
                                /// return update stock data for manage front end item stock info
                                $join_item_ids = $common->sql_in_maker(array_unique($item_ids));
                                $join_branch_ids = $common->sql_in_maker(array_unique($branch_ids));
                                $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                                left join item_units on item_units.id = items.default_unit_id 
                                where branch_items.item_id in($join_item_ids) and branch_items.branch_id in($join_branch_ids)";
                                $last_stock_sql_data = array(
                                );
                                $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                                $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                                $return_object['stock_updates'] = $stock_update_list;

                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }



                }



            }
            return $return_object;
        }
        function item_promotion_adjustment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
//            echo "<pre>";
//            print_r($_REQUEST);
            $validation = $this->validator->promotion_adjustment_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $item_id = $_REQUEST['item_id'];
                $status = $_REQUEST['promotion_status'];
                $item_info = $this->retriever->item_info($item_id);
                if ($item_info){
                    if ($status){
                        $start_date = $_REQUEST['start_date'];
                        $start_time = $_REQUEST['start_time'];
                        $end_date = $_REQUEST['end_date'];
                        $end_time = $_REQUEST['end_time'];
                        $promotion_category = $_REQUEST['promotion_category'];

                        $start_date_time = $start_date." ".$start_time.":01";
                        $end_date_time = $end_date." ".$end_time.":01";
                        $default_unit_id = $item_info['default_unit_id'];
                        // delete before rules of this item
                        try{
                            $delete = $common->modifier("item_promotion_rules","active = :active where item_id = :item_id",array(
                                ":item_id" => $item_id,
                                ":active" => 2,
                            ));
                            if ($delete){
                                $new_rules = array();
                                $time = $common->custom_time();
                                foreach ($_REQUEST['bonus_category'] as $index => $category){
                                    $new_rules[] = array(
                                        ":bonus_category" => $category,
                                        ":bonus_type" => $_REQUEST['bonus_type'][$index],
                                        ":sale_quantity" => $_REQUEST['sale_quantity'][$index],
                                        ":amount" => $_REQUEST['amount'][$index],
                                        ":unit_id" => $default_unit_id,
                                        ":item_id" => $item_id,
                                        ":active" => 1,
                                        ":time" => $time,
                                    );
                                }
                                if ($new_rules){
                                    $columns = "item_id,unit_id,bonus_category,bonus_type,sale_quantity,amount,active,time";
                                    $values = ":item_id,:unit_id,:bonus_category,:bonus_type,:sale_quantity,:amount,:active,:time";
                                    $save_rules = $common->creator("item_promotion_rules",$columns,$values,$new_rules,true);
                                    if (!$save_rules){
                                        $return_object['errors'][] = "Rules save failed";
                                    }
                                    else{
                                        $promotion_update = $common->modifier("items","promotion_status = :status,start_time = :start_time,end_time = :end_time,promotion_category = :promotion_category where item_id = :item_id",array(
                                            ":status" => 1,
                                            ":start_time" => $start_date_time,
                                            ":end_time" => $end_date_time,
                                            ":promotion_category" => $promotion_category,
                                            ":item_id" => $item_id
                                        ));
                                        if (!$promotion_update){
                                            $return_object['errors'][] = "Promotion switch off failed";
                                        }

                                        $return_object['status'] = 1;
                                        try{
                                            $record = $common->add_activities("item_promotion_adjustment",$item_id);
                                            if (!$record){
                                                $return_object['errors'][] = "Activity record failed";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                        }
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Rules undefined";
                                }
                            }
                            else{
                                $return_object['errors'][] = "Before rules delete failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                    else{
                        try{
                            $promotion_off = $common->modifier("items","promotion_status = :status where item_id = :item_id",array(
                                ":status" => 0,
                                ":item_id" => $item_id
                            ));
                            if (!$promotion_off){
                                $return_object['errors'][] = "Promotion switch off failed";
                            }
                            else{
                                $return_object['status'] = 1;
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }


                }
                else{
                    $return_object['errors'][] = "Item info not found";
                }



            }
            return $return_object;
        }



        function add_receipt(){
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

            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            if (isset($_REQUEST['branch_id'])){
                $logged_branch_id = $_REQUEST['branch_id'];
            }
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $validation = $this->validator->receipt_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $receipt_data = $validation['data'];
                if (!$receipt_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $document_type = $receipt_data['document_type'];
                    $document_sub_type = $receipt_data['document_sub_type'];
                    try{
                        $calculation = $common->receipt_calculation();
                        try{
                            $date_time = $common->custom_time();
                            if (isset($_REQUEST['issue_date'])){
                                $time = $common->text_date_time("H:i:s",$date_time);
                                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                            }

                            $type_option = $document_sub_type;
                            $document_creator = $common->document_creator($document_type,$type_option,$logged_branch_id);
                            if ($document_creator){
                                $document_row_id = $document_creator["row_id"];
                                $document_id = $document_creator["document_id"];
                                $receipt_sql_data = array(
                                    ":document_row_id" => $document_row_id,
                                    ":net_payable_amount" => $calculation['net_payable_amount'],
                                    ":issue_date" => $receipt_data['issue_date'],
                                    ":receiver_id" => $receipt_data['receiver_id'],
                                    ":user_balance_adjustment" => $receipt_data['user_balance_adjustment'],
                                    ":user_balance_adjustment_type" => $receipt_data['user_balance_adjustment_type'],
                                    ":dependency" => $receipt_data['dependency'],
                                    ":note" => $receipt_data['note'],
                                    ":active" => 1,
                                    ":time" => $date_time,
                                    ":total_paid_amount" => 0,
                                    ":creator_id" => $logged_user_id,
                                    ":payment_modes" => "",
                                    ":bank_reconciliation" => 0,
                                    ":image" => "",

                                );
                                //upload profile image
//                                $upload_profile_image = $common->image_uploader("image",$type_option." receipt");
//                                if ($upload_profile_image['status']){
//                                    $upload_data = $upload_profile_image['upload_data'];
//                                    $file_name = $upload_data['file_path'];
//                                    $receipt_sql_data[':image'] = $file_name;
//                                }

                                //// send invoice_bill data
                                $receipt_columns = "document_row_id,receiver_id,net_payable_amount,issue_date,note,active,time,
                                total_paid_amount,creator_id,payment_modes,bank_reconciliation,image,user_balance_adjustment,
                                user_balance_adjustment_type,dependency";
                                $receipt_values = ":document_row_id,:receiver_id,:net_payable_amount,:issue_date,:note,:active,:time,
                                :total_paid_amount,:creator_id,:payment_modes,:bank_reconciliation,:image,:user_balance_adjustment,
                                :user_balance_adjustment_type,:dependency";

                                try{
                                    $send_invoice_bill = $common->creator("receipts",$receipt_columns,$receipt_values,$receipt_sql_data);
                                    if (!$send_invoice_bill){
                                        $return_object['errors'][] = "receipt data send failed";
                                    }
                                    else{
                                        $receipt_items_sql_data = array();
                                        $account_model = array(
                                            "document_type" => $document_type,
                                            "document_id" => $document_id,
                                            "source" => array(

                                            )
                                        );
                                        $account_ids = array();
                                        foreach ($_REQUEST['account_id'] as $index => $account_id){
                                            $amount = $_REQUEST['amount'][$index];
                                            $category_name = $_REQUEST['category_name'][$index];
                                            $source = $_REQUEST['source'][$index];
                                            $receipt_items_sql_data[] = array(
                                                ":document_row_id" => $document_row_id,
                                                ":account_id" => $account_id,
                                                ":source" => $source,
                                                ":amount" =>$amount,
                                                ":active" => 1,
                                                ":time" => $date_time,
                                            );
                                            if ($account_id){
                                                $account_model['source'][] = array(
                                                    "name" => $category_name,
                                                    "amount" => $amount,
                                                    "source_id" => $receipt_data['receiver_id'],
                                                    "account_id" => $account_id,
                                                );
                                                $account_ids[] = $account_id;
                                            }
                                            else{
                                                $account_model['source'][] = array(
                                                    "name" => $source,
                                                    "amount" => $amount,
                                                    "source_id" => $receipt_data['receiver_id'],
                                                );
                                            }

                                        }
                                        $join_account_ids = $common->sql_in_maker($account_ids);
                                        $map_source_data = $common->retriever("map_sources","comment,id","where id in($join_account_ids)",array(),true);
                                        foreach ($account_model['source'] as $index => $source){
                                            if (isset($source['account_id'])){
                                                $account_info = $common->filter_in_array($map_source_data,array(
                                                    "id" => $source['account_id']
                                                ),false);
                                                if ($account_info){
                                                    $account_model['source'][$index]['note'] = $account_info['comment'];
                                                }
                                            }
                                        }
                                        /// send receipt items
                                        $receipt_items_columns = "document_row_id,account_id,amount,active,time,source";
                                        $receipt_items_values = ":document_row_id,:account_id,:amount,:active,:time,:source";

                                        try{
                                            $send_items = $common->creator("receipt_items",$receipt_items_columns,$receipt_items_values,$receipt_items_sql_data,true);
                                            if (!$send_items){
                                                $return_object['errors'][] = "receipt items data send failed";
                                            }
                                            else{
                                                // get invoice_bill data
                                                $sql = " inner join receipts on receipts.document_row_id=documents.id 
                                              
                                                where documents.id=:document_row_id";

                                                $columns = "documents.*,
                                                concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                ";
                                                $sql_data = array(
                                                    ":document_row_id" => $document_row_id,
                                                );
                                                $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                                $return_object['data'] = $find;

                                                //// record accounts data
                                                try{
                                                    $status = $common->account_manager($account_model,$logged_branch_id);
                                                    if (!$status){
                                                        $return_object['errors'][] = "Accounts not adjust";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }

                                                /// save note and remarks for last update by this logged user
                                                try{
                                                    $helpers = array(
                                                        "note" => $receipt_data['note'],
                                                    );
                                                    $update = $common->update_document_helpers($helpers,"invoice_bill",$type_option);
                                                    if (!$update){
                                                        $return_object['errors'][] = "Note not update";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                                }
                                                $return_object['last_updates'] = array(
                                                    "note" => $receipt_data['note'],
                                                );

                                                /// record for activities this task
                                                try{
                                                    $activity_action = "receipt";
                                                    $record = $common->add_activities($activity_action,$document_id);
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
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Created document info not found";
                            }

                        }catch (Exception $exception){
                            $return_object['errors'][] = "Document creator error for ".$exception->getMessage();
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function add_service(){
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
//            $return_object['data'] = $_REQUEST;


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $validation = $this->validator->service_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $service_data = $validation['data'];
                if (!$service_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $document_type = $service_data['document_type'];
                    $document_sub_type = $service_data['document_sub_type'];
                    try{
                        $calculation = $common->receipt_calculation();
                        try{
                            $date_time = $common->custom_time();
                            if (isset($_REQUEST['issue_date'])){
                                $time = $common->text_date_time("H:i:s",$date_time);
                                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                            }

                            $type_option = $document_sub_type;
                            $document_creator = $common->document_creator($document_type,$type_option);
                            if ($document_creator){
                                $document_row_id = $document_creator["row_id"];
                                $document_id = $document_creator["document_id"];
                                $service_sql_data = array(
                                    ":document_row_id" => $document_row_id,
                                    ":net_payable_amount" => $calculation['net_payable_amount'],
                                    ":issue_date" => $service_data['issue_date'],
                                    ":receiver_id" => $service_data['receiver_id'],
                                    ":start_date" => $service_data['start_date'],
                                    ":recurring_date" => $service_data['recurring_date'],
                                    ":notify_date" => $service_data['notify_date'],
                                    ":days_of_period" => $service_data['days_of_period'],
                                    ":note" => $service_data['note'],
                                    ":active" => 1,
                                    ":time" => $date_time,
                                    ":total_paid_amount" => 0,
                                    ":creator_id" => $logged_user_id,
                                    ":payment_modes" => "",
                                    ":bank_reconciliation" => 0,
                                    ":image" => "",

                                );
                                //upload profile image
                                $upload_profile_image = $common->image_uploader("image",$type_option." service");
                                if ($upload_profile_image['status']){
                                    $upload_data = $upload_profile_image['upload_data'];
                                    $file_name = $upload_data['file_path'];
                                    $service_sql_data[':image'] = $file_name;
                                }

                                //// send service data
                                $service_columns = "document_row_id,receiver_id,start_date,days_of_period,net_payable_amount,issue_date,note,active,time,
                                total_paid_amount,creator_id,payment_modes,bank_reconciliation,image,recurring_date,notify_date";
                                $service_values = ":document_row_id,:receiver_id,:start_date,:days_of_period,:net_payable_amount,:issue_date,:note,:active,:time,
                                :total_paid_amount,:creator_id,:payment_modes,:bank_reconciliation,:image,:recurring_date,:notify_date";

                                try{
                                    $send_invoice_bill = $common->creator("services",$service_columns,$service_values,$service_sql_data);
                                    if (!$send_invoice_bill){
                                        $return_object['errors'][] = "service data send failed";
                                    }
                                    else{
                                        $service_items_sql_data = array();
                                        $account_model = array(
                                            "document_type" => $document_type,
                                            "document_id" => $document_id,
                                            "source" => array(

                                            )
                                        );
                                        foreach ($_REQUEST['account_id'] as $index => $account_id){
                                            $amount = $_REQUEST['amount'][$index];
                                            $category_name = $_REQUEST['category_name'][$index];
                                            $source = $_REQUEST['source'][$index];
                                            $service_items_sql_data[] = array(
                                                ":document_row_id" => $document_row_id,
                                                ":account_id" => $account_id,
                                                ":source" => $source,
                                                ":amount" =>$amount,
                                                ":active" => 1,
                                                ":time" => $date_time,
                                            );
                                            if ($account_id){
                                                $account_model['source'][] = array(
                                                    "name" => $category_name,
                                                    "amount" => $amount,
                                                    "source_id" => $service_data['receiver_id'],
                                                    "account_id" => $account_id,
                                                );
                                            }
                                            else{
                                                $account_model['source'][] = array(
                                                    "name" => $source,
                                                    "amount" => $amount,
                                                    "source_id" => $service_data['receiver_id'],
                                                );
                                            }

                                        }

                                        /// send service items
                                        $service_items_columns = "document_row_id,account_id,amount,active,time,source";
                                        $service_items_values = ":document_row_id,:account_id,:amount,:active,:time,:source";

                                        try{
                                            $send_items = $common->creator("service_items",$service_items_columns,$service_items_values,$service_items_sql_data,true);
                                            if (!$send_items){
                                                $return_object['errors'][] = "service items data send failed";
                                            }
                                            else{
                                                if ($document_sub_type == "one_time_service"){
                                                    //// record accounts data
                                                    try{
                                                        $status = $common->account_manager($account_model);
                                                        if (!$status){
                                                            $return_object['errors'][] = "Accounts not adjust";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }

                                                    if ($service_data['receiver_id']){
                                                        $auto_payment_amount = 0;
                                                        try{
                                                            $auto_payment_amount = $common->available_amount_for_auto_payment($calculation['net_payable_amount'],$service_data['receiver_id']);
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }

                                                        /// auto payment for advance payment
                                                        if ($auto_payment_amount){
                                                            $self_payment_bank_cash = $this->retriever->self_payment_bank_cash();
                                                            if ($self_payment_bank_cash){
                                                                $_REQUEST['payment_mode'] = "self";
                                                                $_REQUEST['bank_id'] = $self_payment_bank_cash['bank_id'];
                                                                $_REQUEST['bank_type'] = $self_payment_bank_cash['type'];
                                                                $_REQUEST['amount'] = $auto_payment_amount;
                                                                $_REQUEST['document_type'] = $_REQUEST['document_type'];
                                                                $_REQUEST['document_sub_type'] = $document_sub_type;
                                                                $_REQUEST['document_row_id'] = $document_row_id;
                                                                $payment = $this->payment();
                                                                if (!$payment['status']){
                                                                    $return_object['errors'] = $payment['errors'];
                                                                    $return_object['messages'] = $payment['messages'];
                                                                    $return_object['errors'][] = "Auto payment not assign";
                                                                }
                                                            }
                                                            else{
                                                                $return_object['errors'][] = "Self payment bank cash not found";
                                                            }

                                                        }
                                                    }

                                                }


                                                // get invoice_bill data
                                                $sql = " inner join services on services.document_row_id=documents.id 
                                              
                                                where documents.id=:document_row_id";

                                                $columns = "documents.*,
                                                concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                ";
                                                $sql_data = array(
                                                    ":document_row_id" => $document_row_id,
                                                );
                                                $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                                $return_object['data'] = $find;

                                                /// save note and remarks for last update by this logged user
                                                try{
                                                    $helpers = array(
                                                        "note" => $service_data['note'],
                                                    );
                                                    $update = $common->update_document_helpers($helpers,"invoice_bill",$type_option);
                                                    if (!$update){
                                                        $return_object['errors'][] = "Note not update";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                                }
                                                $return_object['last_updates'] = array(
                                                    "note" => $service_data['note'],
                                                );

                                                /// record for activities this task
                                                try{
                                                    $activity_action = "service";
                                                    $record = $common->add_activities($activity_action,$document_id);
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
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Created document info not found";
                            }

                        }catch (Exception $exception){
                            $return_object['errors'][] = "Document creator error for ".$exception->getMessage();
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function add_sms_recharge($from_customer=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $passed = $this;
            $sub_domain = $common->sub_domain();
            $sub_domain_info = array();
            $original_connection = $common->connection;
            if ($from_customer){
                $_REQUEST['issue_date'] = date("Y-m-d");
                $common->connection = $common->main_domain_connection;
                if ($sub_domain){
                    $sub_domain_info = $retriever->sub_domain_info($sub_domain);
                    $_REQUEST['receiver_id'] = $sub_domain_info['customer_id'];
                }
                else{
                    $return_object['errors'][] = "Sub domain info not found when sms create with customer recharge";
                }

                // get first branch
                $first_branch_sql = "where active != :active";
                $first_branch_sql_data = array(
                    ":active" => 2
                );
                $first_branch = $common->retriever("branches","*",$first_branch_sql,$first_branch_sql_data);
                if ($first_branch){
                    $_REQUEST['branch_id'] = $first_branch['branch_id'];
                }
                else{
                    $return_object['errors'][] = "First branch not found for recharge";
                }
            }
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
//            $return_object['data'] = $_REQUEST;


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            if (isset($_REQUEST['branch_id'])){
                $logged_branch_id = $_REQUEST['branch_id'];
            }
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $validation = $this->validator->sms_recharge_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else {
                $sms_data = $validation['data'];
                if (!$sms_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $document_type = $sms_data['document_type'];
                    $document_sub_type = $sms_data['document_sub_type'];
                    try{
                        $type_option = $document_sub_type;
                        $document_creator = $common->document_creator($document_type,$type_option,$logged_branch_id);
                        if ($document_creator){
                            $document_row_id = $document_creator["row_id"];
                            $document_id = $document_creator["document_id"];
                            $sms_sql_data = array(
                                ":document_row_id" => $document_row_id,
                                ":net_payable_amount" => $sms_data['amount'],
                                ":issue_date" => $sms_data['issue_date'],
                                ":receiver_id" => $sms_data['receiver_id'],
                                ":note" => $sms_data['note'],
                                ":active" => 1,
                                ":time" => $this->common->custom_time(),
                                ":total_paid_amount" => 0,
                                ":creator_id" => $logged_user_id,
                                ":payment_modes" => "",
                                ":bank_reconciliation" => 0,
                            );

                            //// send sms recharge data
                            $sms_columns = "document_row_id,receiver_id,net_payable_amount,total_paid_amount,issue_date,note,
                            active,time,payment_modes,bank_reconciliation,creator_id";
                            $sms_values = ":document_row_id,:receiver_id,:net_payable_amount,:total_paid_amount,:issue_date,:note,
                            :active,:time,:payment_modes,:bank_reconciliation,:creator_id";


                            try{
                                $send_sms_recharge = $common->creator("sms_recharges",$sms_columns,$sms_values,$sms_sql_data);
                                if (!$send_sms_recharge){
                                    $return_object['errors'][] = "sms data send failed";
                                }
                                else{
                                    $sms_items_sql_data = array();
                                    $account_model = array(
                                        "document_type" => $document_type,
                                        "document_id" => $document_id,
                                        "source" => array(
                                            array(
                                                "name" => 'recharge_amount',
                                                "amount" => $sms_data['amount'],
                                                "source_id" => $sms_data['receiver_id']
                                            )
                                        )
                                    );

                                    // get sms_recharge data
                                    $sql = " inner join sms_recharges on sms_recharges.document_row_id=documents.id 
                                    where documents.id=:document_row_id";

                                    $columns = "documents.*,
                                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                ";
                                    $sql_data = array(
                                        ":document_row_id" => $document_row_id,
                                    );
                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                    $return_object['data'] = $find;
                                    $branch_id = "";
                                    if (isset($_REQUEST['branch_id'])){
                                        $branch_id = $_REQUEST['branch_id'];
                                    }
                                    //// record accounts data
                                    try{
                                        $status = $common->account_manager($account_model,$branch_id,$from_customer);
                                        if (!$status){
                                            $return_object['errors'][] = "Accounts not adjust";
                                        }
                                        else{
                                            if ($from_customer){
                                                $net_payment_amount = $sms_data['amount'];
                                                if ($net_payment_amount){
                                                    $_REQUEST['document_row_id'] = $document_row_id;
                                                    $_REQUEST['customer_payments'] = true;
                                                    $payment = $passed->payment();
                                                    if (!$payment['status']){
                                                        $return_object['errors'] = array_merge($return_object['errors'],$payment['errors']);
                                                        $return_object['messages'] = array_merge($return_object['messages'],$payment['messages']);
                                                        $return_object['errors'][] = "Payment not assign";
                                                    }
                                                }
                                            }
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }


                                    $total_transaction_amount = $sms_sql_data[':net_payable_amount'];
                                    $total_paid_amount = $sms_sql_data[':total_paid_amount'];
                                    $net_payable_amount =  $total_transaction_amount - $total_paid_amount;

                                    /// save note and remarks for last update by this logged user
                                    try{
                                        $helpers = array(
                                            "note" => $sms_data['note'],
                                        );
                                        $update = $common->update_document_helpers($helpers,"sms_recharge",$type_option);
                                        if (!$update){
                                            $return_object['errors'][] = "Note not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                    }
                                    $return_object['last_updates'] = array(
                                        "note" => $sms_data['note'],
                                    );
                                    $common->connection = $original_connection;

                                    /// record for activities this task
                                    try{
                                        $activity_action = "sms_recharge";
                                        $record = $common->add_activities($activity_action,$document_id);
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
                        else{
                            $return_object['errors'][] = "Created document info not found";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = "Document creator error for ".$exception->getMessage();
                    }
                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function add_wallet_recharge($from_customer=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $passed = $this;

            $original_connection = $common->connection;

            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
//            $return_object['data'] = $_REQUEST;


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            if (isset($_REQUEST['branch_id'])){
                $logged_branch_id = $_REQUEST['branch_id'];
            }
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $_REQUEST['issue_date'] = date("Y-m-d");
            $_REQUEST['receiver_id'] = $common->logged_customer_id();
            $validation = $this->validator->sms_recharge_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else {
                $sms_data = $validation['data'];
                if (!$sms_data){
                    $return_object['errors'][] = "Document data not set";
                }
                else{
                    $withdrawal_sub_type = "collection";

                    $amount = $_REQUEST['amount'];
                    $_REQUEST['amount'] = array();
                    $_REQUEST['source'][] = "";
                    $_REQUEST['category_name'][] = "Advance collection";
                    $_REQUEST['account_id'][] = $this->retriever->wallet_recharge_account_id();
                    $_REQUEST['amount'][] = $amount;

                    $_REQUEST['note'] = "Wallet recharge";
                    $_REQUEST['document_type'] = "receipt";
                    $_REQUEST['document_sub_type'] = $withdrawal_sub_type;
                    $_REQUEST['user_balance_adjustment'] = 1;
                    $receipt_generate = $this->add_receipt();
                    if (!$receipt_generate['status']){
                        $receipt_errors = $receipt_generate['errors'];
                        $receipt_messages = $receipt_generate['messages'];
                        $return_object['errors'] = array_merge($return_object['errors'],$receipt_errors);
                        $return_object['messages'] = array_merge($return_object['messages'],$receipt_messages);
                    }
                    else{
                        $_REQUEST['amount'] = $amount;
                        $_REQUEST['document_row_id'] = $receipt_generate['data']['id'];
                        $payment = $this->payment();
                        if (!$payment['status']){
                            $return_object = $common->merge_return_objects($return_object,$payment);
                        }
                    }

                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function add_store_wallet_withdrawal(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $passed = $this;

            $original_connection = $common->connection;

            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
//            $return_object['data'] = $_REQUEST;


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $logged_branch_id = $common->logged_branch_id();
            if (isset($_REQUEST['branch_id'])){
                $logged_branch_id = $_REQUEST['branch_id'];
            }
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $user_id = $member_id = "";
            $update_amount = 0;
            $document_type = "";
            $_REQUEST['issue_date'] = date("Y-m-d");
            $_REQUEST['receiver_id'] = $logged_branch_id;
            $validation = $this->validator->store_withdrawal_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else {
                $data = $validation['data'];
                $columns = "branch_id,description,amount,time,active";
                $values = ":branch_id,:description,:amount,:time,:active";
                try{
                    $save = $common->creator("store_withdrawals",$columns,$values,$data);
                    if(!$save){
                        $return_object['errors'][] = "Store withdrawal data not saved";
                    }
                    else{
                        $return_object['Added successfully'] = 1;
                        $return_object['status'] = 1;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            //// if any error not found success status 1
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function add_gdn(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->gdn_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $gdn_data = $validation['data'];
                if (!$gdn_data){
                    $return_object['errors'][] = "Gdn data not set";
                }
                else{
                    try{
                        $document_creator = $common->document_creator("invoice","gdn");
                        if ($document_creator){
                            $document_row_id = $document_creator["row_id"];
                            // push document row id in gdn data
                            $gdn_data[':document_row_id'] = $document_row_id;
                            /// save data
                            $columns = "document_row_id,active,time,note,remarks,issue_date";
                            $values = ":document_row_id,:active,:time,:note,:remarks,:issue_date";
                            try{
                                $send = $common->creator("gdns",$columns,$values,$gdn_data);
                                if ($send){
                                    // save gdn items
                                    $gdn_items = $validation['items'];

                                    if ($gdn_items){
                                        $i=0;
                                        foreach ($gdn_items as $item){
                                            $gdn_items[$i][':document_row_id'] = $document_row_id;
                                            $i++;
                                        };
                                        $columns = "document_row_id,invoice_document_row_id,active";
                                        $values = ":document_row_id,:invoice_document_row_id,:active";
                                        try{
                                            $pass = $common->creator("gdn_items",$columns,$values,$gdn_items,true);
                                            if ($pass){
                                                $return_object['status'] = 1;
                                            }
                                            else{
                                                $return_object['errors'][] = "Gdn items not saved";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }else{
                                        $return_object['errors'][] = "Gdn items empty";
                                    }

                                    // get gdn data
                                    $sql = " where documents.id=:document_row_id";

                                    $columns = "documents.*,
                                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                    ";
                                    $sql_data = array(
                                        ":document_row_id" => $document_row_id,
                                    );
                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                    $return_object['data'] = $find;

                                    /// save note and remarks for last update by this logged user
                                    try{
                                        $helpers = array(
                                            "note" => $gdn_data[':note'],
                                            "remarks" => $gdn_data[':remarks'],
                                        );
                                        $update = $common->update_document_helpers($helpers,"invoice","gdn");
                                        if (!$update){
                                            $return_object['errors'][] = "Note or remarks not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Last note or remarks not updated for ".$exception->getMessage();
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "Gdns data save failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            return $return_object;
        }
        function add_distribution_bill(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $user_cookies = $this->common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $logged_branch_id = $common->logged_branch_id();
            $time = $common->custom_time();
            if (isset($_REQUEST['issue_date'])){
                $just_time = $common->text_date_time("H:i:s",$time);
                $time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$just_time);
            }

            $validation = $this->validator->distribution_bill_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $distribution_data = $validation['data'];
                if (!$distribution_data){
                    $return_object['errors'][] = "distribution data not set";
                }
                else{
                    $bill_row_id = $distribution_data['bill_row_id'];
                    try{
                        /// branch wise data
                        $branches_data = $this->other->distribution_items_of_form();
                        /// branches for branch wise vendor ids
                        /// make list for multiple document info
                        $branches = array();
                        $document_data_list = array();
                        $branches[] = $logged_branch_id;
                        $document_data_list[] = array(
                            "type" => "bill",
                            "type_option" => "distribution_bill",
                            "branch_id" => $logged_branch_id
                        );
                        foreach ($branches_data as $sl => $branch){
                            $branch_id = $branch['branch_id'];
                            $branches[] = $branch_id;
                            $document_data_list[] = array(
                                "type" => "bill",
                                "type_option" => "distributed_bill",
                                "branch_id" => $branch_id
                            );
                        }

                        //// branch wise vendors
                        $branch_wise_vendor_manager = new multiple_branch_vendor($branches,$common->connection);

                        /// generate and updates helping info
                        $branch_wise_vendors = $branch_wise_vendor_manager->action();
                        if ($branch_wise_vendors){
                            $new_documents_manager = new multiple_document_creator($document_data_list,$common->connection);
                            /// generate and updates helping info
                            $documents = $new_documents_manager->action();
                            if ($documents){
                                $distribute_bills_entries = array();
                                $distribute_bills_items_entries = array();
                                $distribution_bill_items = array();
                                $branches_items = array();
                                $distribution_bills_account_models = array();
                                $distribution_bills_account_information_models = array();/// for update receiver last info
                                $distribution_bill_row_id = 0;
                                $distribution_bill_document_id = 0;
                                $new_document_base_stocks_list = array();
                                $new_document_filter_keys = array(
                                    "branch_id" => $logged_branch_id,
                                    "type_option" => "distribution_bill"
                                );
                                $new_document_filter = $common->filter_in_array($documents,$new_document_filter_keys,false);
                                if ($new_document_filter){
                                    $distribution_bill_row_id = $new_document_filter['id'];
                                    $distribution_bill_document_id = $new_document_filter['document_id'];
                                }
                                else{
                                    $return_object['errors'][] = "Distribution bill new document data not found";
                                }
                                /// distribution bill items

                                if (!$common->error_in_object($return_object)){
                                    // make distribution bill data
                                    $distribution_grand_total = 0;
                                    $distribution_round_lose = 0;
                                    $distribution_purchase_rate_grand_total = 0;
                                    $distribution_purchase_rate_round_lose = 0;

                                    foreach ($branches_data as $sl => $branch){
                                        $distribution_grand_total += $branch['net_payable_amount'];/// rate per unit wise
                                        $distribution_round_lose += $branch['round_amount']; /// rate per unit wise
                                        $distribution_purchase_rate_grand_total += $branch['purchase_rate_net_payable_amount']; /// purchase rate wise
                                        $distribution_purchase_rate_round_lose += $branch['purchase_rate_round_amount']; // purchase rate wise

                                        $branch_id = $branch['branch_id'];
                                        $issue_date = $distribution_data['issue_date'];
                                        $new_document_filter_keys = array(
                                            "branch_id" => $branch_id,
                                            "type_option" => "distributed_bill"
                                        );
                                        $new_document_filter = $common->filter_in_array($documents,$new_document_filter_keys,false);
                                        if ($new_document_filter){
                                            $distributed_bill_row_id = $new_document_filter['id'];
                                            $distributed_bill_document_id = $new_document_filter['document_id'];
                                            /// receiver id
                                            $receiver_id = "";
                                            if (isset($branch_wise_vendors[$branch_id])){
                                                $receiver_id = $branch_wise_vendors[$branch_id];
                                            }
                                            else{
                                                $return_object['errors'][] = "Receiver id undefined for distributed bill of $sl no. branch";
                                            }
                                            /// make distributed account source model
                                            $distribute_account_model = array(
                                                "document_type" => "bill",
                                                "document_id" => $distributed_bill_document_id,
                                                "branch_id" => $branch_id,
                                                "source" => array(
                                                    array(
                                                        "name" => "dt_net_payable_amount",
                                                        "amount" => $branch['net_payable_amount'],
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dt_round_amount",
                                                        "amount" => $branch['round_amount'],
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dt_purchase_rate_net_payable_amount",
                                                        "amount" => $branch['purchase_rate_net_payable_amount'],
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dt_purchase_rate_round_amount",
                                                        "amount" => $branch['purchase_rate_round_amount'],
                                                        "source_id" => $receiver_id,
                                                    ),

                                                )

                                            );

                                            $distribute_bills_entries[] = array(
                                                ":document_row_id" => $distributed_bill_row_id,
                                                ":document_row_id_of" => $distribution_bill_row_id,
                                                ":receiver_id" => $receiver_id,
                                                ":issue_date" => $issue_date,
                                                ":net_payable_amount" => $branch['net_payable_amount'],
                                                ":round_amount" => $branch['round_amount'],
                                                ":total_paid_amount" => 0,
                                                ":note" => $branch['note'],
                                                ":active" => 1,
                                                ":time" => $time,
                                                ":purchase_rate_net_payable_amount" => $branch['purchase_rate_net_payable_amount'],
                                                ":purchase_rate_round_amount" => $branch['purchase_rate_round_amount'],
                                                ":payment_modes" => "",
                                                ":bank_reconciliation" => 0,
                                                ":creator_id" => $common->logged_user_id(),
                                            );
                                            $items = $branch['items'];
                                            $items_for_document_base_entries = array();
                                            foreach($items as $index => $item){
                                                $item_id = $item['item_id'];
                                                $rate = $item['rate'];
                                                $quantity = $item['quantity'];
                                                $flat_quantity = $item['flat_quantity'];
                                                $unit_id = $item['unit_id'];
                                                $line_total = $item['line_total'];
                                                $purchase_rate = $item['purchase_rate'];
                                                $purchase_rate_line_total = $item['purchase_rate_line_total'];
                                                $distribute_bills_items_entries[] = array(
                                                    ":document_row_id" => $distributed_bill_row_id,
                                                    ":item_id" => $item_id,
                                                    ":rate" => $rate,
                                                    ":quantity" => $quantity,
                                                    ":flat_quantity" => $flat_quantity,
                                                    ":unit_id" => $unit_id,
                                                    ":line_total" => $line_total,
                                                    ":time" => $time,
                                                    ":active" => 1,
                                                    ":purchase_rate" => $purchase_rate,
                                                    ":purchase_rate_line_total" => $purchase_rate_line_total,
                                                );
                                                $distribute_account_model['source'][] = array(
                                                    "name" => "dt_item",
                                                    "amount" => $line_total,
                                                    "source_id" => $receiver_id,
                                                    "advance_source" => $item_id,
                                                );
                                                $distribute_account_model['source'][] = array(
                                                    "name" => "dt_stock_item",
                                                    "amount" => $flat_quantity,
                                                    "source_id" => $receiver_id,
                                                    "advance_source" => $item_id,
                                                );

                                                /// for update stock increment
                                                $branches_items[] = array(
                                                    "item_id" => $item_id,
                                                    "branch_id" => $branch_id,
                                                    "quantity" => $flat_quantity,
                                                );
                                                /// for new document base entries
                                                $items_for_document_base_entries[] = array(
                                                    "quantity" => $flat_quantity,
                                                    "rate" => $common->flat_price($quantity,$rate,$flat_quantity),
                                                    "item_id" => $item_id,
                                                    "document_row_id" => $distributed_bill_row_id,
                                                );

                                                /// make distribution bill items
                                                $index_number = $common->index_number_in_array($distribution_bill_items,":item_id",$item_id);

                                                if (strlen($index_number)){
                                                    $distribution_item_info = $distribution_bill_items[$index_number];
                                                    $before_quantity = $distribution_item_info[':quantity'];
                                                    $before_flat_quantity = $distribution_item_info[':flat_quantity'];
                                                    $before_line_total = $distribution_item_info[':line_total'];
                                                    $before_purchase_rate_line_total = $distribution_item_info[':purchase_rate_line_total'];
                                                    $distribution_bill_items[$index_number][':quantity'] = $before_quantity + $quantity;
                                                    $distribution_bill_items[$index_number][':flat_quantity'] = $before_flat_quantity + $flat_quantity;
                                                    $distribution_bill_items[$index_number][':line_total'] = $before_line_total + $line_total;
                                                    $distribution_bill_items[$index_number][':purchase_rate_line_total'] = $before_purchase_rate_line_total + $purchase_rate_line_total;
                                                }
                                                else{
                                                    $distribution_bill_items[] = array(
                                                        ":document_row_id" => $distribution_bill_row_id,
                                                        ":item_id" => $item_id,
                                                        ":rate" => $rate,
                                                        ":quantity" => $quantity,
                                                        ":flat_quantity" => $flat_quantity,
                                                        ":unit_id" => $unit_id,
                                                        ":line_total" => $line_total,
                                                        ":time" => $time,
                                                        ":active" => 1,
                                                        ":purchase_rate" => $purchase_rate,
                                                        ":purchase_rate_line_total" => $purchase_rate_line_total,
                                                    );
                                                }
                                            }

                                            // make every branch document base stocks
                                            $new_document_base_stocks_list[] = array(
                                                "branch_id" => $branch_id,
                                                "items" => $items_for_document_base_entries
                                            );


                                            /// append distribute account model in accounts models
                                            $distribution_bills_account_models[] = $distribute_account_model;
                                        }

                                    }
                                    //// entry for distribution bill
                                    $distribution_round_info = $this->common->round($distribution_grand_total);
                                    $distribution_round_amount = $distribution_round_info['round_amount'];
                                    $distribution_net_payable_amount = $distribution_round_info['amount'];

                                    $distribution_purchase_round_info = $this->common->round($distribution_purchase_rate_grand_total);
                                    $distribution_purchase_round_amount = $distribution_purchase_round_info['round_amount'];
                                    $distribution_purchase_net_payable_amount = $distribution_purchase_round_info['amount'];

                                    /* check net payable amount is not double number . because equation is
                                     not matched, if double number is available*/
                                    if ($distribution_round_amount == 0){
                                        $issue_date = $distribution_data['issue_date'];
                                        $bill_row_id = $distribution_data['bill_row_id'];
                                        if ($distribution_bill_row_id){
                                            /// receiver id
                                            $receiver_id = "";
                                            if (isset($branch_wise_vendors[$logged_branch_id])){
                                                $receiver_id = $branch_wise_vendors[$logged_branch_id];
                                            }
                                            else{
                                                $return_object['errors'][] = "Receiver id undefined for distribution bill";
                                            }

                                            $distribute_bills_entries[] = array(
                                                ":document_row_id" => $distribution_bill_row_id,
                                                ":document_row_id_of" => $bill_row_id,
                                                ":receiver_id" => $receiver_id,
                                                ":issue_date" => $issue_date,
                                                ":net_payable_amount" => $distribution_net_payable_amount,
                                                ":round_amount" => $distribution_round_lose,
                                                ":total_paid_amount" => 0,
                                                ":note" => "",
                                                ":active" => 1,
                                                ":time" => $time,
                                                ":purchase_rate_net_payable_amount" => $distribution_purchase_net_payable_amount,
                                                ":purchase_rate_round_amount" => $distribution_purchase_rate_round_lose,
                                                ":payment_modes" => "",
                                                ":bank_reconciliation" => 0,
                                                ":creator_id" => $common->logged_user_id(),
                                            );
                                            /// make distribution account source model
                                            $distribution_account_model = array(
                                                "document_type" => "bill",
                                                "document_id" => $distribution_bill_document_id,
                                                "branch_id" => $logged_branch_id,
                                                "source" => array(
                                                    array(
                                                        "name" => "dn_net_payable_amount",
                                                        "amount" => $distribution_net_payable_amount,
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dn_round_amount",
                                                        "amount" => $distribution_round_lose,
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dn_purchase_rate_net_payable_amount",
                                                        "amount" => $distribution_purchase_net_payable_amount,
                                                        "source_id" => $receiver_id,
                                                    ),
                                                    array(
                                                        "name" => "dn_purchase_rate_round_amount",
                                                        "amount" => $distribution_purchase_rate_round_lose,
                                                        "source_id" => $receiver_id,
                                                    ),


                                                )
                                            );

                                            foreach ($distribution_bill_items as $item){
                                                $distribution_account_model['source'][] = array(
                                                    "name" => "dn_item",
                                                    "amount" => $item[':line_total'],
                                                    "source_id" => $receiver_id,
                                                    "advance_source" => $item[':item_id'],
                                                );
                                                $distribution_account_model['source'][] = array(
                                                    "name" => "dn_stock_item",
                                                    "amount" => $item[':flat_quantity'],
                                                    "source_id" => $receiver_id,
                                                    "advance_source" => $item[':item_id'],
                                                );


                                                $branches_items[] = array(
                                                    "item_id" => $item[':item_id'],
                                                    "branch_id" => $logged_branch_id,
                                                    "quantity" => $common->negative_number($item[':flat_quantity'])
                                                );
                                            }
                                            $distribution_bills_account_models[] = $distribution_account_model;

                                        }
                                        else{
                                            $return_object['errors'][] = "Distribution bill row id not found";
                                        }

                                    }
                                    else{
                                        $return_object['errors'][] = "Round number is available!";
                                    }
                                }
                                $distribute_bills_items_entries = array_merge($distribute_bills_items_entries,$distribution_bill_items);
                                /// send data bills/items
                                if (!$common->error_in_object($return_object)){
                                    /// bill data send
                                    $bills_columns = "document_row_id,document_row_id_of,receiver_id,net_payable_amount,
                                    issue_date,round_amount,total_paid_amount,note,active,time,purchase_rate_net_payable_amount,
                                    purchase_rate_round_amount,payment_modes,bank_reconciliation,creator_id";

                                    $bills_values = ":document_row_id,:document_row_id_of,:receiver_id,:net_payable_amount,
                                    :issue_date,:round_amount,:total_paid_amount,:note,:active,:time,:purchase_rate_net_payable_amount,
                                    :purchase_rate_round_amount,:payment_modes,:bank_reconciliation,:creator_id";
                                    try{
                                        $send_bills = $common->creator("distribute_bills",$bills_columns,$bills_values,$distribute_bills_entries,true);
                                        if ($send_bills){
                                            // get distribution data
                                            $sql = " where documents.id=:document_row_id";
                                            $columns = "documents.*,
                                            concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                            ";
                                            $sql_data = array(
                                                ":document_row_id" => $distribution_bill_row_id,
                                            );
                                            $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                            $return_object['data'] = $find;


                                            /// send bill items
                                            $bills_items_columns = "document_row_id,item_id,rate,quantity,flat_quantity,unit_id,line_total,time,active,purchase_rate,purchase_rate_line_total";
                                            $bills_items_values = ":document_row_id,:item_id,:rate,:quantity,:flat_quantity,:unit_id,:line_total,:time,:active,:purchase_rate,:purchase_rate_line_total";
                                            try{
                                                $send_bills_items = $common->creator("distribute_bill_items",$bills_items_columns,$bills_items_values,$distribute_bills_items_entries,true);
                                                if ($send_bills_items){

                                                    /// update stock
                                                    try{
                                                        $branch_items_manager = new multiple_branches_items_manager($branches_items,$common->connection);
                                                        /// action for entry
                                                        $branch_items_entry = $branch_items_manager->action();
                                                        if (!$branch_items_entry){
                                                            $return_object['errors'] = $branch_items_manager->errors;
                                                            $return_object['errors'][] = "New branch items send failed";
                                                        }

                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }


                                                    $update_distribution_amounts_entries = array();
                                                    /// updates distributions amount of root bill items
                                                    /// document base stock updates for foot bill items
                                                    $update_document_base_entries = array();
                                                    foreach ($distribution_bill_items as $item){
                                                        $update_distribution_amounts_entries[] = array(
                                                            ":document_row_id" => $bill_row_id,
                                                            ":item_id" => $item[':item_id'],
                                                            ":update_quantity" => $item[':quantity'],
                                                        );
                                                        $update_document_base_entries[] = array(
                                                            "quantity" => $item[":quantity"],
                                                            "item_id" => $item[':item_id'],
                                                            "document_row_id" => $bill_row_id
                                                        );
                                                    }
                                                    //// update document base quantities for root bill
                                                    $document_base_update_stock_list = array(
                                                        array(
                                                            "branch_id" => $logged_branch_id,
                                                            "items" => $update_document_base_entries
                                                        )
                                                    );
                                                    $document_base_stocks_update_manager = new document_base_stocks_updates($document_base_update_stock_list,$common->connection);
                                                    $document_base_stock_update = $document_base_stocks_update_manager->action();
                                                    if (!$document_base_stock_update){
                                                        $return_object['errors'] = $document_base_stocks_update_manager->errors;
                                                        $return_object['errors'][] = "Document base stock updates failed";

                                                    }
                                                    /// create new document base stocks
                                                    $document_base_stock_creator = new multiple_branches_document_base_stock_creator($new_document_base_stocks_list,$common->connection);
                                                    $create_document_base_stocks = $document_base_stock_creator->action();
                                                    if (!$create_document_base_stocks){
                                                        $return_object['errors'] = $document_base_stock_creator->errors;
                                                        $return_object['errors'][] = "Document base stock create failed";

                                                    }

                                                    /// update distribution amount of root bill
                                                    $update_distribution_amounts_sql = "distribution_amount = distribution_amount + :update_quantity
                                                    where document_row_id=:document_row_id and item_id=:item_id";
                                                    try{
                                                        $update_distribution_amounts = $common->modifier("invoice_bill_items",$update_distribution_amounts_sql,$update_distribution_amounts_entries,true);
                                                        if ($update_distribution_amounts){
                                                            /// update distribution status of root bill
                                                            $root_bill_items_sql = "where document_row_id = :document_row_id";
                                                            $root_bill_items_sql_data = array(
                                                                ":document_row_id" => $bill_row_id
                                                            );
                                                            $root_bill_items_columns = "*";
                                                            $net_quantity = 0;
                                                            $root_bill_items = $common->retriever("invoice_bill_items",$root_bill_items_columns,$root_bill_items_sql,$root_bill_items_sql_data,true);
                                                            foreach ($root_bill_items as $item){
                                                                $quantity = $item['quantity'];
                                                                $distribution_amount = $item['distribution_amount'];
                                                                $return_quantity = $item['return_quantity'];
                                                                $net_distribution_amount = $quantity - ($distribution_amount + $return_quantity);
                                                                if ($net_distribution_amount > 0){
                                                                    $net_quantity += $net_distribution_amount;
                                                                }
                                                            }
                                                            if (!$net_quantity){
                                                                $update_distribution_status_sql = "distribution_status = :status where document_row_id = :document_row_id";
                                                                $update_distribution_status_sql_data = array(
                                                                    ":document_row_id" => $bill_row_id,
                                                                    ":status" => 1,
                                                                );
                                                                try{
                                                                    $update_status = $common->modifier("invoice_bills",$update_distribution_status_sql,$update_distribution_status_sql_data);
                                                                    if ($update_status){

                                                                    }
                                                                    else{
                                                                        $return_object['errors'][] = "Distribution status failed";
                                                                    }
                                                                }catch (Exception $exception){
                                                                    $return_object['errors'][] = "Distribution status failed for: ".$exception->getMessage();
                                                                }
                                                            }
                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Update distribution amounts failed for:";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Update distribution amounts failed for: ".$exception->getMessage();
                                                    }

                                                }
                                                else{
                                                    $return_object['errors'][] = "Error of send bills items data";
                                                }
                                                if (!$common->error_in_object($return_object)){
                                                    //// accounts source initialize for every document
                                                    try{
                                                        /// merge branch item id with stock account id
                                                        $branch_ids = array();
                                                        $item_ids = array();
                                                        foreach ($distribution_bills_account_models as $account_model){
                                                            $branch_id = $account_model['branch_id'];
                                                            $source = $account_model['source'];
                                                            $branch_ids[] = $branch_id;
                                                            foreach ($source as $item){
                                                                $map_name = $item['name'];
                                                                if ($map_name == 'dn_stock_item' or $map_name == 'dt_stock_item'){
                                                                    $item_ids[] = $item['advance_source'];
                                                                }
                                                            }
                                                        }
                                                        $join_item_ids = $common->sql_in_maker($item_ids);
                                                        $join_branch_ids = $common->sql_in_maker($branch_ids);
                                                        $branch_items_info_sql = "left join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                                        where branch_items.item_id in($join_item_ids) and branch_items.branch_id in($join_branch_ids)";
                                                        $branch_items_info = $common->retriever("branch_items","branch_items.item_id,branch_items.branch_id,branch_items.branch_item_id,map_sources.id as account_id",$branch_items_info_sql,array(),true);

                                                        foreach ($distribution_bills_account_models as $index => $account_model){
                                                            $branch_id = $account_model['branch_id'];
                                                            $source = $account_model['source'];
                                                            $model_sl = $index + 1;
                                                            foreach ($source as $source_index => $item){
                                                                $map_name = $item['name'];
                                                                if ($map_name == 'dn_stock_item' or $map_name == 'dt_stock_item'){
                                                                    $branch_item = $common->filter_in_array($branch_items_info,array(
                                                                        "item_id" => $item['advance_source'],
                                                                        "branch_id" => $branch_id
                                                                    ),false);
                                                                    if ($branch_item){
                                                                        $branch_item_id = $branch_item['branch_item_id'];
                                                                        $distribution_bills_account_models[$index]['source'][$source_index] = array_merge($item,array(
                                                                            "advance_source" => $branch_item_id,
                                                                            "account_id" => $branch_item['account_id']
                                                                        ));
                                                                    }
                                                                    else{
                                                                        $return_object['errors'][] = "Item info not found in model no. ".$model_sl ;
                                                                    }
                                                                }

                                                            }
                                                        }
                                                        if (!$common->error_in_object($return_object)){
                                                            $accounts_sources_entry_manager = new multiple_document_accounts_manager($distribution_bills_account_models,"bill",$common->connection);
                                                            /// action for entry
                                                            $accounts_sources_entry = $accounts_sources_entry_manager->action();
                                                            if (!$accounts_sources_entry){
                                                                $return_object['errors'] = $accounts_sources_entry_manager->errors;
                                                                $return_object['errors'][] = "Accounts source send failed";
                                                            }
                                                            else{
                                                                $return_object['status'] = 1;
                                                            }
                                                        }

                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }


                                                }

                                            }catch (Exception $exception){
                                                $return_object['errors'][] = "Error of send bills items data : ".$exception->getMessage();
                                            }
                                        }
                                        else{
                                            $return_object['errors'][] = "Error of send bills data";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Error of send bills data : ".$exception->getMessage();
                                    }
                                }


                            }
                            else{
                                $return_object['errors'] = $new_documents_manager->errors;
                                $return_object['errors'][] = "Document ids not generated";
                            }
                        }
                        else{
                            $return_object['errors'][] = "Branch wise vendors not generated";
                            $return_object['errors'] = $branch_wise_vendor_manager->errors;
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            return $return_object;
        }

        function add_transfer_bill(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $user_cookies = $this->common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $logged_branch_id = $common->logged_branch_id();
            $time = $common->custom_time();
            if (isset($_REQUEST['issue_date'])){
                $just_time = $common->text_date_time("H:i:s",$time);
                $time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$just_time);
            }

            $validation = $this->validator->transfer_bill_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $join_item_ids = "";
                $transfer_data = $validation['data'];
                $branch_id = $transfer_data['branch'];
                if (!$transfer_data){
                    $return_object['errors'][] = "transfer data not set";
                }
                else{
                    try{

                        /// item data
                        $transfer_items_data = $this->other->transfer_items_of_form();


                        /// transport items
                        $transport_items = array();
                        if (isset($_REQUEST['transport'])){
                            $transport_ids = $_REQUEST['transport'];
                            $cost_types = $_REQUEST['cost_type'];
                            $amounts = $_REQUEST['amount'];
                            $t_i = 0;
                            foreach($transport_ids as $transport_id){
                                $cost_type = $cost_types[$t_i];
                                $amount = $amounts[$t_i];
                                $transport_items[] = array(
                                    "transport_id" => $transport_id,
                                    "amount" => $amount,
                                    "cost_type" => $cost_type,
                                );
                                $t_i++;
                            }

                        }
                        if ($transfer_items_data){
                            /// calculation
                            try{
                                $calculation_data = $common->transfer_bill_calculation($transfer_items_data,$transport_items);
                                if ($calculation_data){
                                    /// branches for branch wise vendor ids
                                    /// make list for multiple document info
                                    $branches = array();
                                    $document_data_list = array();
                                    $branches[] = $logged_branch_id;
                                    $document_data_list[] = array(
                                        "type" => "bill",
                                        "type_option" => "transfer_bill",
                                        "branch_id" => $logged_branch_id
                                    );
                                    $branches[] = $branch_id;
                                    $document_data_list[] = array(
                                        "type" => "bill",
                                        "type_option" => "transferred_bill",
                                        "branch_id" => $branch_id
                                    );

                                    $new_documents_manager = new multiple_document_creator($document_data_list,$common->connection);
                                    /// generate and updates helping info
                                    $documents = $new_documents_manager->action();
                                    if ($documents){
                                        $transfer_bills_entries = array();
                                        $transfer_bills_items_entries = array();
                                        $transfer_bill_items = array();
                                        $branches_items = array();
                                        $transfer_bills_account_models = array();
                                        $transfer_bills_account_information_models = array();/// for update receiver last info
                                        $document_base_stocks_entries = array();
                                        $document_base_stocks_items = array();/// for stock out
                                        $transport_cost_entries = array();

                                        /// ready information for transfer
                                        $transfer_bill_row_id = 0;
                                        $transfer_bill_document_id = 0;
                                        $new_document_filter_keys = array(
                                            "branch_id" => $logged_branch_id,
                                            "type_option" => "transfer_bill"
                                        );
                                        $new_document_filter = $common->filter_in_array($documents,$new_document_filter_keys,false);
                                        if ($new_document_filter){
                                            $transfer_bill_row_id = $new_document_filter['id'];
                                            $transfer_bill_document_id = $new_document_filter['document_id'];
                                        }
                                        else{
                                            $return_object['errors'][] = "transfer bill new document data not found";
                                        }

                                        if (!$common->error_in_object($return_object)){
                                            $transfer_round_amount = $calculation_data['round_amount'];
                                            $transfer_net_payable_amount = $calculation_data['net_payable_amount'];
                                            $transfer_transport_cost = $calculation_data['transport_cost'];
                                            $issue_date = $transfer_data['issue_date'];
                                            $bill_row_id = "";
                                            if ($transfer_bill_row_id){
                                                //// transfer bill information ready
                                                /// receiver id
                                                $receiver_id = $branch_id;

                                                $note = "";
                                                if (isset($_REQUEST['note'])){
                                                    $note = $_REQUEST['note'];
                                                }

                                                $transfer_bills_entries[] = array(
                                                    ":document_row_id" => $transfer_bill_row_id,
                                                    ":document_row_id_of" => $bill_row_id,
                                                    ":receiver_id" => $receiver_id,
                                                    ":issue_date" => $issue_date,
                                                    ":net_payable_amount" => $transfer_net_payable_amount,
                                                    ":total_transport_cost" => $transfer_transport_cost,
                                                    ":round_amount" => $transfer_round_amount,
                                                    ":total_paid_amount" => 0,
                                                    ":note" => $note,
                                                    ":active" => 1,
                                                    ":time" => $time,
                                                    ":payment_modes" => "",
                                                    ":bank_reconciliation" => 0,
                                                    ":creator_id" => $common->logged_user_id(),
                                                );
                                                /// make transfer account source model
                                                $transfer_account_model = array(
                                                    "document_type" => "bill",
                                                    "document_id" => $transfer_bill_document_id,
                                                    "branch_id" => $logged_branch_id,
                                                    "source" => array(
                                                        array(
                                                            "name" => "tb_net_payable_amount",
                                                            "amount" => $transfer_net_payable_amount,
                                                            "source_id" => $receiver_id,
                                                        ),
                                                        array(
                                                            "name" => "tb_round_amount",
                                                            "amount" => $transfer_round_amount,
                                                            "source_id" => $receiver_id,
                                                        ),
                                                        array(
                                                            "name" => "tb_transport_cost",
                                                            "amount" => $transfer_transport_cost,
                                                            "source_id" => $receiver_id,
                                                        )
                                                    )
                                                );

                                                foreach ($transfer_items_data as $item){
                                                    $transfer_account_model['source'][] = array(
                                                        "name" => "tb_item",
                                                        "amount" => $item['line_total'],
                                                        "source_id" =>$receiver_id,
                                                        "advance_source" => $item['item_id'],
                                                    );
                                                    $transfer_account_model['source'][] = array(
                                                        "name" => "tb_stock_item",
                                                        "amount" => $item['flat_quantity'],
                                                        "source_id" =>$receiver_id,
                                                        "advance_source" => $item['item_id'],
                                                    );


                                                    $branches_items[] = array(
                                                        "item_id" => $item['item_id'],
                                                        "branch_id" => $logged_branch_id,
                                                        "quantity" => $common->negative_number($item['flat_quantity'])
                                                    );
                                                    $transfer_bills_items_entries[] = array(
                                                        ":document_row_id" => $transfer_bill_row_id,
                                                        ":item_id" => $item['item_id'],
                                                        ":rate" => $item['rate'],
                                                        ":quantity" => $item['quantity'],
                                                        ":flat_quantity" => $item['flat_quantity'],
                                                        ":line_total" => $item['line_total'],
                                                        ":unit_id" => $item['unit_id'],
                                                        ":time" => $time,
                                                        ":active" => 1,
                                                    );

                                                }
                                                //// transport cost
                                                foreach ($transport_items as $transport_item){
                                                    $transport_cost_entries[] = array(
                                                        ":document_row_id" => $transfer_bill_row_id,
                                                        ":transport" => $transport_item['transport_id'],
                                                        ":amount" => $transport_item['amount'],
                                                        ":cost_type" => $transport_item['cost_type'],
                                                        ":time" => $time,
                                                        ":active" => 1,
                                                    );
                                                }


                                                $transfer_bills_account_models[] = $transfer_account_model;
                                            }
                                            else{
                                                $return_object['errors'][] = "transfer bill row id not found";
                                            }
                                        }


                                        /// ready information for transferred
                                        $transferred_bill_row_id = 0;
                                        $transferred_bill_document_id = 0;
                                        $new_document_filter_keys = array(
                                            "branch_id" => $branch_id,
                                            "type_option" => "transferred_bill"
                                        );
                                        $new_document_filter = $common->filter_in_array($documents,$new_document_filter_keys,false);
                                        if ($new_document_filter){
                                            $transferred_bill_row_id = $new_document_filter['id'];
                                            $transferred_bill_document_id = $new_document_filter['document_id'];
                                        }
                                        else{
                                            $return_object['errors'][] = "transferred bill new document data not found";
                                        }

                                        if (!$common->error_in_object($return_object)){
                                            $transferred_round_amount = $calculation_data['round_amount'];
                                            $transferred_net_payable_amount = $calculation_data['net_payable_amount'];
                                            $transferred_transport_cost = $calculation_data['transport_cost'];
                                            $issue_date = $transfer_data['issue_date'];
                                            $bill_row_id = "";
                                            if ($transferred_bill_row_id){
                                                //// transferred bill information ready
                                                /// receiver id
                                                $receiver_id = "";


                                                $transfer_bills_entries[] = array(
                                                    ":document_row_id" => $transferred_bill_row_id,
                                                    ":document_row_id_of" => $transfer_bill_row_id,
                                                    ":receiver_id" => $receiver_id,
                                                    ":issue_date" => $issue_date,
                                                    ":net_payable_amount" => $transferred_net_payable_amount,
                                                    ":total_transport_cost" => $transferred_transport_cost,
                                                    ":round_amount" => $transferred_round_amount,
                                                    ":total_paid_amount" => 0,
                                                    ":note" => "",
                                                    ":active" => 1,
                                                    ":time" => $time,
                                                    ":payment_modes" => "",
                                                    ":bank_reconciliation" => 0,
                                                    ":creator_id" => $common->logged_user_id(),
                                                );

                                                /// make transferred account source model
                                                $transferred_account_model = array(
                                                    "document_type" => "bill",
                                                    "document_id" => $transferred_bill_document_id,
                                                    "branch_id" => $branch_id,
                                                    "source" => array(
                                                        array(
                                                            "name" => "tdb_net_payable_amount",
                                                            "amount" => $transferred_net_payable_amount,
                                                            "source_id" => $receiver_id,
                                                        ),
                                                        array(
                                                            "name" => "tdb_round_amount",
                                                            "amount" => $transferred_round_amount,
                                                            "source_id" => $receiver_id,
                                                        ),
                                                        array(
                                                            "name" => "tdb_transport_cost",
                                                            "amount" => $transferred_transport_cost,
                                                            "source_id" => $receiver_id,
                                                        )
                                                    )
                                                );


                                                foreach ($transfer_items_data as $item){
                                                    $transferred_account_model['source'][] = array(
                                                        "name" => "tdb_item",
                                                        "amount" => $item['line_total'],
                                                        "source_id" => $receiver_id,
                                                        "advance_source" => $item['item_id'],
                                                    );
                                                    $transferred_account_model['source'][] = array(
                                                        "name" => "tdb_stock_item",
                                                        "amount" => $item['flat_quantity'],
                                                        "source_id" => $receiver_id,
                                                        "advance_source" => $item['item_id'],
                                                    );

                                                    $branches_items[] = array(
                                                        "item_id" => $item['item_id'],
                                                        "branch_id" => $branch_id,
                                                        "quantity" => $item['flat_quantity']
                                                    );
                                                    $transfer_bills_items_entries[] = array(
                                                        ":document_row_id" => $transferred_bill_row_id,
                                                        ":item_id" => $item['item_id'],
                                                        ":rate" => $item['rate'],
                                                        ":quantity" => $item['quantity'],
                                                        ":flat_quantity" => $item['flat_quantity'],
                                                        ":line_total" => $item['line_total'],
                                                        ":unit_id" => $item['unit_id'],
                                                        ":time" => $time,
                                                        ":active" => 1,
                                                    );
                                                    $document_base_stocks_entries[] = array(
                                                        "quantity" => $item['flat_quantity'],
                                                        "rate" => $common->flat_price($item['quantity'],$item['rate'],$item['flat_quantity']),
                                                        "item_id" => $item['item_id'],
                                                        "document_row_id" => $transferred_bill_row_id,
                                                    );
                                                    $document_base_stocks_items[] = array(
                                                        "item_id" => $item['item_id'],
                                                        "quantity" => $item['flat_quantity']
                                                    );
                                                }

                                                //// transport cost
                                                foreach ($transport_items as $transport_item){
                                                    $transport_cost_entries[] = array(
                                                        ":document_row_id" => $transferred_bill_row_id,
                                                        ":transport" => $transport_item['transport_id'],
                                                        ":amount" => $transport_item['amount'],
                                                        ":cost_type" => $transport_item['cost_type'],
                                                        ":time" => $time,
                                                        ":active" => 1,
                                                    );
                                                }

                                                $transfer_bills_account_models[] = $transferred_account_model;

                                            }
                                            else{
                                                $return_object['errors'][] = "transferred bill row id not found";
                                            }
                                        }

                                        /// send data bills/items
                                        if (!$common->error_in_object($return_object)){
                                            /// bill data send
                                            $bills_columns = "document_row_id,document_row_id_of,receiver_id,total_transport_cost,net_payable_amount,
                                                issue_date,round_amount,total_paid_amount,note,active,time,payment_modes,bank_reconciliation,creator_id";

                                            $bills_values = ":document_row_id,:document_row_id_of,:receiver_id,:total_transport_cost,:net_payable_amount,
                                                :issue_date,:round_amount,:total_paid_amount,:note,:active,:time,:payment_modes,:bank_reconciliation,:creator_id";
                                            try{
                                                $send_bills = $common->creator("transfer_bills",$bills_columns,$bills_values,$transfer_bills_entries,true);
                                                if ($send_bills){


                                                    foreach ($transfer_bills_entries as $index => $bill){
                                                        /// save note  for last update by this logged user
                                                        try{
                                                            $helpers = array(
                                                                "note" => $bill[':note'],
                                                            );
                                                            $update = $common->update_document_helpers($helpers,'bill',"transfer_bill");
                                                            if (!$update){
                                                                $return_object['errors'][] = "Note not update";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                                        }

                                                        /// coordinator add
                                                        if (isset($_REQUEST['coordinator'])){

                                                            $time = $common->custom_time();
                                                            $new_coordinators = array();
                                                            foreach ($_REQUEST['coordinator'] as $coordinator){
                                                                $new_coordinators[] =array(
                                                                    ":document_row_id" => $bill[':document_row_id'],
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

                                                        if ($index){
                                                            break;
                                                        }
                                                    }

                                                    //upload support  image
                                                    $support_document_files = $common->multiple_image_uploader("image","transfer_bill");
                                                    if ($support_document_files['status']){
                                                        $upload_data = $support_document_files['upload_data'];
                                                        $support_images_entries = array();
                                                        $time = $common->custom_time();
                                                        foreach ($transfer_bills_entries as $index => $bill){
                                                            foreach ($upload_data as $file_info){
                                                                $support_images_entries[] = array(
                                                                    ":support_id" => $bill[':document_row_id'],
                                                                    ":time" => $time,
                                                                    ":active" => 1,
                                                                    ":image" => $file_info['file_path']
                                                                );
                                                            }

                                                            if ($index){
                                                                break;
                                                            }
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




                                                    // get transfer data
                                                    $sql = " where documents.id=:document_row_id";
                                                    $columns = "documents.*,
                                                        concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                                        ";
                                                    $sql_data = array(
                                                        ":document_row_id" => $transfer_bill_row_id,
                                                    );
                                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                                    $return_object['data'] = $find;


                                                    /// send bill items
                                                    $bills_items_columns = "document_row_id,item_id,rate,quantity,flat_quantity,unit_id,line_total,time,active";
                                                    $bills_items_values = ":document_row_id,:item_id,:rate,:quantity,:flat_quantity,:unit_id,:line_total,:time,:active";
                                                    try{
                                                        $send_bills_items = $common->creator("transfer_bill_items",$bills_items_columns,$bills_items_values,$transfer_bills_items_entries,true);
                                                        if ($send_bills_items){
                                                            /// send transport cost entries
                                                            if ($transport_cost_entries){
                                                                $transport_columns = "document_row_id,transport,cost_type,amount,time,active";
                                                                $transport_values = ":document_row_id,:transport,:cost_type,:amount,:time,:active";
                                                                $send_transport_items = $common->creator("transfer_bill_transports",$transport_columns,$transport_values,$transport_cost_entries,true);
                                                                if (!$send_transport_items){
                                                                    $return_object['errors'][] = "Transport cost send failed";
                                                                }
                                                            }

                                                            /// new document base stock entries for selected branch
                                                            /// send document base stock data
                                                            $document_base_stocks_create_list = array(
                                                                array(
                                                                    "branch_id" => $branch_id,
                                                                    "items" => $document_base_stocks_entries
                                                                )
                                                            );
//                                                                $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                                                $create_document_base_stocks = $document_base_stock_creator->action();
//                                                                if (!$create_document_base_stocks){
//                                                                    $return_object['errors'] = $document_base_stock_creator->errors;
//                                                                    $return_object['errors'][] = "Document base stock create failed";
//
//                                                                }

                                                            /// document base stock updates for current branch
                                                            $document_base_stocks_update_list = array(
                                                                array(
                                                                    "branch_id" => $logged_branch_id,
                                                                    "items" => $document_base_stocks_items
                                                                )
                                                            );
//                                                                $document_base_stock_update_manager = new multiple_branches_document_base_stock_update($document_base_stocks_update_list,$common->connection);
//                                                                $update_document_base_stocks = $document_base_stock_update_manager->action();
//                                                                if (!$update_document_base_stocks){
//                                                                    $return_object['errors'] = $document_base_stock_update_manager->errors;
//                                                                    $return_object['errors'][] = "Document base stock update failed";
//
//                                                                }

                                                            /// assign branch items
                                                            try{
                                                                $branch_items_manager = new multiple_branches_items_manager($branches_items,$common->connection);
                                                                /// action for entry
                                                                $branch_items_entry = $branch_items_manager->action();
                                                                if (!$branch_items_entry){
                                                                    $return_object['errors'] = $branch_items_manager->errors;
                                                                    $return_object['errors'][] = "New branch items send failed";
                                                                }

                                                            }catch (Exception $exception){
                                                                $return_object['errors'][] = $exception->getMessage();
                                                            }

                                                        }
                                                        else{
                                                            $return_object['errors'][] = "Error of send bills items data";
                                                        }

                                                        if (!$common->error_in_object($return_object)){
                                                            //// accounts source initialize for every document
                                                            try{
                                                                /// merge branch item id with stock account id
                                                                $branch_ids = array();
                                                                $item_ids = array();
                                                                foreach ($transfer_bills_account_models as $account_model){
                                                                    $branch_id = $account_model['branch_id'];
                                                                    $source = $account_model['source'];
                                                                    $branch_ids[] = $branch_id;
                                                                    foreach ($source as $item){
                                                                        $map_name = $item['name'];
                                                                        if ($map_name == 'tdb_stock_item' or $map_name == 'tb_stock_item'){
                                                                            $item_ids[] = $item['advance_source'];
                                                                        }
                                                                    }
                                                                }
                                                                $join_item_ids = $common->sql_in_maker($item_ids);
                                                                $join_branch_ids = $common->sql_in_maker($branch_ids);
                                                                $branch_items_info_sql = "left join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                                                    where branch_items.item_id in($join_item_ids) and branch_items.branch_id in($join_branch_ids)";
                                                                $branch_items_info = $common->retriever("branch_items","branch_items.item_id,branch_items.branch_id,branch_items.branch_item_id,map_sources.id as account_id",$branch_items_info_sql,array(),true);

                                                                foreach ($transfer_bills_account_models as $index => $account_model){
                                                                    $branch_id = $account_model['branch_id'];
                                                                    $source = $account_model['source'];
                                                                    $model_sl = $index + 1;
                                                                    foreach ($source as $source_index => $item){
                                                                        $map_name = $item['name'];
                                                                        if ($map_name == 'tdb_stock_item' or $map_name == 'tb_stock_item'){
                                                                            $branch_item = $common->filter_in_array($branch_items_info,array(
                                                                                "item_id" => $item['advance_source'],
                                                                                "branch_id" => $branch_id
                                                                            ),false);
                                                                            if ($branch_item){
                                                                                $branch_item_id = $branch_item['branch_item_id'];
                                                                                $transfer_bills_account_models[$index]['source'][$source_index] = array_merge($item,array(
                                                                                    "advance_source" => $branch_item_id,
                                                                                    "account_id" => $branch_item['account_id']
                                                                                ));
                                                                            }
                                                                            else{
                                                                                $return_object['errors'][] = "Item info not found in model no. ".$model_sl ;
                                                                            }
                                                                        }

                                                                    }
                                                                }

                                                            }catch (Exception $exception){
                                                                $return_object['errors'][] = $exception->getMessage();
                                                            }


                                                        }

                                                        if (!$common->error_in_object($return_object)){
                                                            //// accounts source initialize for every document
                                                            try{
                                                                $accounts_sources_entry_manager = new multiple_document_accounts_manager($transfer_bills_account_models,"bill",$common->connection);
                                                                /// action for entry
                                                                $accounts_sources_entry = $accounts_sources_entry_manager->action();
                                                                if (!$accounts_sources_entry){
                                                                    $return_object['errors'] = $accounts_sources_entry_manager->errors;
                                                                    $return_object['errors'][] = "Accounts source send failed";
                                                                }
                                                                else{
                                                                    $return_object['status'] = 1;
                                                                }
                                                            }catch (Exception $exception){
                                                                $return_object['errors'][] = $exception->getMessage();
                                                            }

                                                        }

                                                        //// last stock data return
                                                        /// return update stock data for manage front end item stock info

                                                        $last_stock_sql = "left join items on items.item_id = branch_items.item_id 
                                                            left join item_units on item_units.id = items.default_unit_id 
                                                            where branch_items.item_id in($join_item_ids) and branch_items.branch_id=:branch_id";
                                                        $last_stock_sql_data = array(
                                                            ":branch_id" => $logged_branch_id
                                                        );
                                                        $branch_items_columns = "branch_items.*,items.notification_switch,items.notification_amount,items.name,item_units.unit_name";
                                                        $stock_update_list = $common->retriever("branch_items",$branch_items_columns,$last_stock_sql,$last_stock_sql_data,true);
                                                        $return_object['stock_updates'] = $stock_update_list;


                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = "Error of send bills items data : ".$exception->getMessage();
                                                    }

                                                }
                                                else{
                                                    $return_object['errors'][] = "Error of send bills data";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = "Error of send bills data : ".$exception->getMessage();
                                            }
                                        }


                                    }
                                    else{
                                        $return_object['errors'] = $new_documents_manager->errors;
                                        $return_object['errors'][] = "Document ids not generated";
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Calculation data undefined";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }


                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            return $return_object;
        }


        function add_invoice_bill_return(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->sale_return_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {

                $sale_return_data = $validation['data'];
                $sale_return_items = $validation['items'];
                $sale_return_data['items'] = $sale_return_items;
                $document_type = "";
                $document_type_option = "";
                if (!$sale_return_data){
                    $return_object['errors'][] = "Return data not set";
                }
                else{
                    // total calculation
                    try{
                        $total_calculation = $this->retriever->bill_invoice_return_total_calculation($sale_return_data);
                        if (!$total_calculation){
                            $return_object['errors'][] = "Total calculation failed";
                        }
                        else{
                            $document_type = $total_calculation['document_type'];
                            $document_type_option = $total_calculation['document_type_option'];
                            /// check items stock for bill and put flat quantity in return items
                            $item_ids_for_join = array();
                            foreach ($sale_return_items as $item){
                                $item_ids_for_join[] = $item[":item_id"];
                            }
                            $item_ids_join = join(",",$item_ids_for_join);
                            //// all items units
                            $item_units_sql = "where item_id in ($item_ids_join)";
                            $item_units_sql_data = array();
                            $item_units_data = $common->retriever("item_units","*",$item_units_sql,$item_units_sql_data,true);

                            // all items stock
                            $branch_id = $common->logged_branch_id();
                            $item_stock_sql = " left join items on items.item_id = branch_items.item_id 
                            left join item_units on item_units.id = items.default_unit_id 
                            where branch_items.item_id in ($item_ids_join) and branch_items.branch_id=:branch_id";
                            $item_stock_sql_data = array(
                                ":branch_id" => $branch_id
                            );
                            $item_stocks_data = $common->retriever("branch_items","branch_items.*,items.name,item_units.unit_name,items.stock_trace",$item_stock_sql,$item_stock_sql_data,true);

                            $s_i = 0;
                            foreach($sale_return_items as $item){
                                $sl = $s_i + 1;
                                $quantity = $item[":quantity"];
                                $item_id = $item[":item_id"];
                                $unit_id = $item[":unit_id"];
                                $filter_keys = array(
                                    "item_id" => $item_id
                                );
                                $filter_units = $common->filter_in_array($item_units_data,$filter_keys);
                                if (!$filter_units){

                                    $return_object['errors'][] = "Item units not found of $sl no. return item";
                                }
                                else{
                                    $flat_quantity = $common->item_unit_quantity($quantity,$unit_id,$item_id,"default",$filter_units);
                                    $sale_return_items[$s_i][':flat_quantity'] = $flat_quantity;
                                    if ($document_type == "bill"){
                                        $item_stock_info = $common->filter_in_array($item_stocks_data,$filter_keys,false);
                                        if ($item_stock_info){
                                            $this_stock = $item_stock_info['stock'];
                                            $item_name = $item_stock_info['name'];
                                            $unit_name = $item_stock_info['unit_name'];

                                            if ($flat_quantity > $this_stock){
                                                $return_object['errors'][] = "Quantity not more than $this_stock $unit_name of $item_name";
                                            }
                                        }
                                        else{
                                            $return_object['errors'][] = "Item stock info not found of $sl no. return item";
                                        }
                                    }
                                }

                                $s_i++;
                            }
                            if ($common->error_in_object($return_object)){
                                return $return_object;
                            }
                            $total_paid_amount = 0;

                            $sale_return_data[':net_payable_amount'] = $total_calculation['net_payable_amount'];
                            $sale_return_data[':total_policy_reduce'] = $total_calculation['total_policy_reduce'];
                            $sale_return_data[':total_fine'] = $total_calculation['total_fine'];
                            $sale_return_data[':grand_total'] = $total_calculation['grand_total'];
                            $sale_return_data[':total_paid_amount'] = $total_paid_amount;
                            $sale_return_data[':round_amount'] = $total_calculation['round_amount'];
                            $sale_return_data[':paid_amount_of_root'] = $total_calculation['paid_amount_of_root'];
                            $sale_return_data[':payment_modes'] = "";
                            $sale_return_data[':bank_reconciliation'] = 0;
                            $sale_return_data[':creator'] = $common->logged_user_id();
                            $delivery_document_row_id = "";
                            if (isset($_REQUEST['delivery_document_row_id'])){
                                $delivery_document_row_id = $_REQUEST['delivery_document_row_id'];
                            }
                            $sale_return_data[':delivery_document_row_id'] = $delivery_document_row_id;

                            try{
                                $new_document_type_option = "sale_return";
                                if ($document_type == "bill"){
                                    $new_document_type_option = "bill_return";
                                }
                                $date_time = $common->custom_time();
                                if (isset($_REQUEST['issue_date'])){
                                    $time = $common->text_date_time("H:i:s",$date_time);
                                    $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                                }
                                $sale_return_data[':time'] = $date_time;
                                $document_creator = $common->document_creator($document_type,$new_document_type_option);
                                if ($document_creator){
                                    $document_row_id = $document_creator["row_id"];
                                    $document_id = $document_creator["document_id"];
                                    // push document row id in sale return data
                                    $sale_return_data[':document_row_id'] = $document_row_id;
                                    /// save data
                                    $columns = "user_id,document_row_id,document_row_id_of,net_payable_amount,policy_reduce,
                                    total_fine,active,time,note,issue_date,grand_total,total_policy_reduce,total_paid_amount,round_amount,paid_amount_of_root,
                                    payment_modes,bank_reconciliation,creator,delivery_document_row_id";

                                    $values = ":user_id,:document_row_id,:document_row_id_of,:net_payable_amount,:policy_reduce,
                                    :total_fine,:active,:time,:note,:issue_date,:grand_total,:total_policy_reduce,:total_paid_amount,:round_amount,:paid_amount_of_root,
                                    :payment_modes,:bank_reconciliation,:creator,:delivery_document_row_id";
                                    $sale_return_sql_data = $sale_return_data;
                                    unset($sale_return_sql_data['items']);
                                    try{
                                        $send = $common->creator("invoice_bill_returns",$columns,$values,$sale_return_sql_data);
                                        if ($send){
                                            // update total return amount of this root document
                                            $update_document_sql = "total_return_amount= total_return_amount + :total_return_amount where document_row_id = :document_row_id";
                                            $update_document_sql_data = array(
                                                ":document_row_id" => $sale_return_data[':document_row_id_of'],
                                                ":total_return_amount" => $sale_return_data[':net_payable_amount'],
                                            );
                                            try{
                                                $update_document = $common->modifier("invoice_bills",$update_document_sql,$update_document_sql_data);
                                                if (!$update_document){
                                                    $return_object[][] = "Root document not update";
                                                }
                                                else{
                                                    /// update payment status of root document
                                                    try{
                                                        $update_payment_status = $common->assign_payment_status($sale_return_data[':document_row_id_of']);
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }

                                            // save return  items
                                            $items = $sale_return_items;
                                            $update_return_quantities = array();
                                            $document_base_update_quantities = array();
                                            $new_document_base_entries = array();
                                            if ($items){
                                                $i=0;
                                                foreach ($items as $item){
                                                    $items[$i][':time'] = $date_time;
                                                    $items[$i][':document_row_id'] = $document_row_id;
                                                    $items[$i][':document_row_id_of'] = $sale_return_data[':document_row_id_of'];
                                                    $update_amount = $item[':flat_quantity'];
                                                    if ($document_type == "bill"){
                                                        $update_amount = $common->negative_number($update_amount);
                                                    }

                                                    //update return quantity of root document
                                                    $update_return_quantities[] = array(
                                                        ":update_quantity" => $item[":quantity"],
                                                        ":item_id" => $item[':item_id'],
                                                        ":document_row_id" => $sale_return_data[':document_row_id_of']
                                                    );
                                                    /// if bill remove document base quantities
                                                    $document_base_update_quantities[] = array(
                                                        "quantity" => $item[":flat_quantity"],
                                                        "item_id" => $item[':item_id'],
                                                        "document_row_id" => $sale_return_data[':document_row_id_of']
                                                    );
                                                    // if invoice add new document base quanities
                                                    $new_document_base_entries[] = array(
                                                        "quantity" => $item[':flat_quantity'],
                                                        "rate" => $common->flat_price($item[':quantity'],$item[':rate'],$item[':flat_quantity']),
                                                        "item_id" => $item[':item_id'],
                                                        "document_row_id" => $document_row_id,
                                                    );

                                                    $i++;
                                                };
                                                $columns = "document_row_id,document_row_id_of,item_id,quantity,flat_quantity,unit_id,rate,line_total,active,time,remarks";
                                                $values = ":document_row_id,:document_row_id_of,:item_id,:quantity,:flat_quantity,:unit_id,:rate,:line_total,:active,:time,:remarks";
                                                try{
                                                    $pass = $common->creator("invoice_bill_return_items",$columns,$values,$items,true);
                                                    if ($pass){
                                                        // update return quantity for root invoice/bill
                                                        $update_return_quantity_sql = "return_quantity = return_quantity + :update_quantity where 
                                                        document_row_id = :document_row_id and item_id = :item_id";
                                                        try{
                                                            $update_return_quantity = $common->modifier("invoice_bill_items",$update_return_quantity_sql,$update_return_quantities,true);
                                                            if (!$update_return_quantity){
                                                                $return_object['errors'][] = "Return quantity not update on root";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }
//                                                        if ($document_type == "bill"){
//                                                            $document_base_update_stock_list = array(
//                                                                array(
//                                                                    "branch_id" => $branch_id,
//                                                                    "items" => $document_base_update_quantities
//                                                                )
//                                                            );
//                                                            $document_base_stocks_update_manager = new document_base_stocks_updates($document_base_update_stock_list,$common->connection);
//                                                            $document_base_stock_update = $document_base_stocks_update_manager->action();
//                                                            if (!$document_base_stock_update){
//                                                                $return_object['errors'] = $document_base_stocks_update_manager->errors;
//                                                                $return_object['errors'][] = "Document base stock updates failed";
//
//                                                            }
//
//                                                        }
//                                                        else{
//                                                            // if document type invoice
//                                                            /// send document base stock data
//                                                            $document_base_stocks_create_list = array(
//                                                                array(
//                                                                    "branch_id" => $branch_id,
//                                                                    "items" => $new_document_base_entries
//                                                                )
//                                                            );
//                                                            $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                                            $create_document_base_stocks = $document_base_stock_creator->action();
//                                                            if (!$create_document_base_stocks){
//                                                                $return_object['errors'] = $document_base_stock_creator->errors;
//                                                                $return_object['errors'][] = "Document base stock create failed";
//
//                                                            }
//                                                        }


                                                        $return_object['status'] = 1;

                                                    }
                                                    else{
                                                        $return_object['errors'][] = "Return items not saved";
                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }
                                            }else{
                                                $return_object['errors'][] = "Return items empty";
                                            }

                                            //update stock / account entry / update user account information / account balance
                                            if (!$common->error_in_object($return_object)){
                                                //// activities for stock in

                                                //// entry for accounts
                                                $account_model = array(
                                                    "document_type" => $document_type,
                                                    "document_id" => $document_id,
                                                    "source" => array(
                                                        array(
                                                            "name" => "return_net_payable_amount",
                                                            "amount" => $sale_return_data[':net_payable_amount'],
                                                            "source_id" => $total_calculation['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => "return_fine",
                                                            "amount" => $sale_return_data[':total_fine'],
                                                            "source_id" => $total_calculation['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => "return_actual_total_amount",
                                                            "amount" => $sale_return_data[':grand_total'],
                                                            "source_id" => $total_calculation['receiver_id']
                                                        ),
                                                        array(
                                                            "name" => "return_round_amount",
                                                            "amount" => $sale_return_data[':round_amount'],
                                                            "source_id" => $total_calculation['receiver_id']
                                                        ),



                                                    )
                                                );


                                                $branch_items_data_sql = "inner join map_sources on map_sources.dependency = branch_items.branch_item_id 
                                                where branch_items.item_id in($item_ids_join) and branch_items.branch_id = :branch_id";
                                                $branch_items_data = $common->retriever("branch_items","branch_items.*,map_sources.id as account_id,map_sources.advance_type",$branch_items_data_sql,array(
                                                    ":branch_id" => $common->logged_branch_id()
                                                ),true);

                                                $logged_branch_id = $common->logged_branch_id();
                                                /// accounts items base entries
                                                foreach ($items as $item){
                                                    $item_id = $item[':item_id'];
                                                    $quantity = $item[':flat_quantity'];
                                                    $line_total = $item[':line_total'];
                                                    /// quantity object for account entry
                                                    $new_object = array(
                                                        "name" => "return_item",
                                                        "amount" => $line_total,
                                                        "source_id" => $total_calculation['receiver_id'],
                                                        "advance_source" => $item_id,
                                                    );
                                                    $account_model['source'][] = $new_object;

                                                    $filter_branch_item = $common->filter_in_array($branch_items_data,array(
                                                        "item_id" => $item_id,
                                                        "branch_id" =>$logged_branch_id,
                                                        "advance_type" => "branch_item"
                                                    ),false);
                                                    if ($filter_branch_item){
                                                        $account_model['source'][] = array(
                                                            "name" => "return_stock_item",
                                                            "amount" => $quantity,
                                                            "source_id" => $total_calculation['receiver_id'],
                                                            "account_id" => $filter_branch_item['account_id'],
                                                            "advance_source" => $filter_branch_item['branch_item_id'],
                                                        );
                                                    }
                                                    else{
                                                        $return_object['errors'][] = "Branch item not found";
                                                    }

                                                }

                                                //// record accounts data
                                                try{
                                                    $status = $common->account_manager($account_model);
                                                    if (!$status){
                                                        $return_object['errors'][] = "Accounts not adjust";
                                                    }
                                                    else{

                                                        $total_transaction_amount = $sale_return_data[':net_payable_amount'];
                                                        $total_paid_amount = $sale_return_data[':total_paid_amount'];
                                                        $net_payable_amount =  $total_transaction_amount - $total_paid_amount;

                                                    }
                                                }catch (Exception $exception){
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }

                                                /// create automatically a receipt by customer or vendor withdrawal
                                                // rules of withdrawal amount
                                                /*
                                                 withdrawal amount = net payable amount this return
                                                 withdrawal amount possibility = paid amount of root - (net payable amount this return + total return amount of root)

                                                 * */
                                                $root_total_paid_amount = $total_calculation['paid_amount_of_root'];
                                                $withdrawal_possibility = $root_total_paid_amount - ($total_calculation['total_return_amount_of_root'] + $total_calculation['total_cancel_amount_of_root']);
                                                if ($withdrawal_possibility > 0){
                                                    $withdrawal_amount = $total_calculation['net_payable_amount'];
                                                    if ($withdrawal_possibility < $total_calculation['net_payable_amount']){
                                                        $withdrawal_amount = $withdrawal_possibility;
                                                    }

                                                    $source_type = "customer_withdrawal";
                                                    $withdrawal_sub_type = "payment";
                                                    if ($document_type == "bill"){
                                                        $source_type = "vendor_withdrawal";
                                                        $withdrawal_sub_type = "collection";
                                                    }
                                                    $_REQUEST['issue_date'] = date("Y-m-d");
                                                    $_REQUEST['source'][] = $source_type;
                                                    $_REQUEST['category_name'][] = "";
                                                    $_REQUEST['account_id'][] = "";
                                                    $_REQUEST['amount'][] = $withdrawal_amount;
                                                    $_REQUEST['receiver_id'] = $total_calculation['receiver_id'];
                                                    $_REQUEST['note'] = "Auto withdrawal for return ";
                                                    $_REQUEST['document_type'] = "receipt";
                                                    $_REQUEST['document_sub_type'] = $withdrawal_sub_type;
                                                    $_REQUEST['user_balance_adjustment'] = 1;
                                                    $receipt_generate = $this->add_receipt();
                                                    if (!$receipt_generate['status']){
                                                        $receipt_errors = $receipt_generate['errors'];
                                                        $receipt_messages = $receipt_generate['messages'];
                                                        $return_object['errors'] = array_merge($return_object['errors'],$receipt_errors);
                                                        $return_object['messages'] = array_merge($return_object['messages'],$receipt_messages);
                                                    }
                                                    else{
                                                        $new_receipt_data = $receipt_generate['data'];
                                                        $update_support_sql = "support_document_row_id = :support_id where document_row_id = :document_row_id";
                                                        $update_support_sql_data = array(
                                                            ":support_id" => $new_receipt_data['id'],
                                                            ":document_row_id" => $document_row_id
                                                        );
                                                        try{
                                                            $update = $common->modifier("invoice_bill_returns",$update_support_sql,$update_support_sql_data);
                                                            if (!$update){
                                                                $return_object['errors'][] = "Support document id not update";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }
                                                    }
                                                }
                                                else{
                                                    /// if withdrawal amount is not available change payment status
                                                    $update_support_sql = "payment_status = :status where id = :document_row_id";
                                                    $update_support_sql_data = array(
                                                        ":status" => "paid",
                                                        ":document_row_id" => $document_row_id
                                                    );
                                                    try{
                                                        $update = $common->modifier("documents",$update_support_sql,$update_support_sql_data);
                                                        if (!$update){
                                                            $return_object['errors'][] = "Payment status not update";
                                                        }
                                                    }catch (Exception $exception){
                                                        $return_object['errors'][] = $exception->getMessage();
                                                    }
                                                }
                                            }
                                            // get sale data
                                            $sql = " where documents.id=:document_row_id";

                                            $columns = "documents.*,
                                            concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time
                                            ";
                                            $sql_data = array(
                                                ":document_row_id" => $document_row_id,
                                            );
                                            $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                            $return_object['data'] = $find;

                                            /// record for activities this task
                                            try{
                                                $record = $common->add_activities("sale_return",$document_row_id);
                                                if (!$record){
                                                    $return_object['errors'][] = "Activity record failed";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                            }

                                            /// save note for last update by this logged user
                                            try{
                                                $helpers = array(
                                                    "note" => $sale_return_data[':note'],
                                                );
                                                $update = $common->update_document_helpers($helpers,"invoice","sale_return");
                                                if (!$update){
                                                    $return_object['errors'][] = "Note not update";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = "Last note  not updated for ".$exception->getMessage();
                                            }

                                        }
                                        else{
                                            $return_object['errors'][] = "Return data save failed";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }

            }
            if ($common->error_in_object($return_object)){
                $return_object['status'] = 0;
            }
            return $return_object;
        }

        function document_authorize($document_row_id){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            try{
                $columns = "document_row_id,user_id";
                $values = ":document_row_id,:user_id";
                $data = array(
                    ":document_row_id" => $document_row_id,
                    ":user_id" => $logged_user_id
                );
                $passed = $common->creator("authorized_documents",$columns,$values,$data);
                if ($passed){
                    $return_object['status'] = 1;
                    /// change authorize status in documents table
                    $authorize_status_sql = "authorization_status = :status where id = :document_row_id";
                    $authorize_status_data = array(
                        ":status" => 1,
                        ":document_row_id" => $document_row_id
                    );
                    try{
                        $change_status = $common->modifier("documents",$authorize_status_sql,$authorize_status_data);
                        if (!$change_status){
                            $return_object['errors'][] = "Authorize status change failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    /// assign this activity
                    try{
                        $assign_activity = $common->add_activities("invoice_authorize",$document_row_id);
                        if (!$assign_activity){
                            $return_object['errors'][] = "Activity not saved";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Authorized failed";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;
        }
        function document_check($document_row_id){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            try{
                $return_check_status = "Unchecked";
                $status_digit = 0;
                $check_text = "";
                if (isset($_REQUEST['status_type'])){
                    $check_text = $_REQUEST['status_type'];
                }
                if ($check_text and $check_text == "other"){
                    if (isset($_REQUEST['other_status'])){
                        $check_text = $_REQUEST['other_status'];
                    }
                    else{
                        $return_object['messages'][] = "Reason required";
                    }
                }
                if ($check_text == "verified"){
                    $status_digit = 1;
                    $return_check_status = "Verified";
                }
                else{
                    $status_digit = 3;
                    $return_check_status = "Doubtful";
                }



                if (!$check_text){
                    $return_object['messages'][] = "Status required";
                }
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }

                $find_before_check = $common->retriever("checked_documents","id","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ));
                if ($find_before_check){
                    try{
                        $update_sql = "check_status = :status where id = :document_row_id";
                        $data = array(
                            ":document_row_id" => $document_row_id,
                            ":status" => $status_digit,
                        );
                        $update = $common->modifier("documents",$update_sql,$data);
                        if ($update){
                            $update_sql = "status = :status where document_row_id = :document_row_id";
                            $data = array(
                                ":document_row_id" => $document_row_id,
                                ":status" => $check_text,
                            );
                            $update = $common->modifier("checked_documents",$update_sql,$data);
                            if ($update){
                                $return_object['status'] = 1;

                                $return_object['check_text'] = $return_check_status;
                                $return_object['check_digit'] = $status_digit;
                                /// assign this activity
                                try{
                                    $assign_activity = $common->add_activities("document_check_update",$document_row_id);
                                    if (!$assign_activity){
                                        $return_object['errors'][] = "Activity not saved";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Check document update failed";
                            }
                        }
                        else{
                            $return_object['errors'][] = "Document update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                }
                else{
                    $columns = "document_row_id,user_id,status";
                    $values = ":document_row_id,:user_id,:status";
                    $data = array(
                        ":document_row_id" => $document_row_id,
                        ":user_id" => $logged_user_id,
                        ":status" => $check_text,
                    );
                    $passed = $common->creator("checked_documents",$columns,$values,$data);
                    if ($passed){
                        $return_object['status'] = 1;
                        $return_object['check_text'] = $return_check_status;
                        $return_object['check_digit'] = $status_digit;
                        /// change authorize status in documents table
                        $check_status_sql = "check_status = :status where id = :document_row_id";
                        $check_status_data = array(
                            ":status" => $status_digit,
                            ":document_row_id" => $document_row_id
                        );
                        try{
                            $change_status = $common->modifier("documents",$check_status_sql,$check_status_data);
                            if (!$change_status){
                                $return_object['errors'][] = "Check status change failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                        /// assign this activity
                        try{
                            $assign_activity = $common->add_activities("document_check",$document_row_id);
                            if (!$assign_activity){
                                $return_object['errors'][] = "Activity not saved";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "Checked failed";
                    }
                }


            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;
        }

        function add_bank_cash(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $user_cookies = $common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $user_id = "";
            $validation = $this->validator->bank_cash_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else {
                $bank_data = $validation['data'];
                if (!$bank_data){
                    $return_object['errors'][] = "Bank cash data not set";
                }
                else{
                    // Make a user id
                    try{
                        $id_maker = new id_maker("bank_cash",$logged_user_row_id,$device,"","",$common->connection);
                        $user_id = $id_maker->generate_id;
                        if (!$user_id){
                            $return_object['errors'][] = "Bank cash id not generated";
                        }
                        else{
                            $bank_data[":bank_id"] = $user_id;
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                    if (!$common->error_in_object($return_object)){
                        // id make update first
                        try{
                            $update = $id_maker->update();
                            if (!$update->status){
                                $return_object['errors'][] = "Id maker not updated";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                        if (!$common->error_in_object($return_object)){
                            $balance = 0;
                            $columns = "name,bank_id,type,description,time,active,balance,account_number";
                            $values = ":name,:bank_id,:type,:description,:time,:active,:balance,:account_number";
                            if (isset($_REQUEST['initial_balance'])) {
                                if ($_REQUEST['initial_balance']){
                                    $balance = $_REQUEST['initial_balance'];
                                }

                            }
                            $bank_data[':balance'] = $balance;
                            try{
                                $send = $common->creator("bank_cashes",$columns,$values,$bank_data);
                                if ($send){
                                    $return_object['status'] = 1;
                                    $return_object['bank_id'] = $user_id;
                                    // if multiple branch switch off then auto add branch bank s
                                    $software_info = $this->retriever->software_info();
                                    if (!$software_info['multiple_branch']){
                                        $_REQUEST['bank_id'] = $user_id;
                                        $_REQUEST['status'] = 1;
                                        $_REQUEST['assign'] = 0;
                                        $item_to_branch = $this->bank_cash_permission();
                                        $return_object = $common->merge_return_objects($return_object,$item_to_branch);
                                    }
                                    /// assign this activity
                                    try{
                                        $assign_activity = $common->add_activities("add_bank_cash",$user_id);
                                        if (!$assign_activity){
                                            $return_object['errors'][] = "Activity not saved";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                                else{
                                    $return_object['errors'][] = "Bank cash data save failed";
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

        function payment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $customer_payments = false;
            $from_main_db = false;
            $public_view = false;
            $sub_domain_info = array();
            $receiver_available = true;
            $sub_domain = false;

            if (isset($_REQUEST['customer_payments'])){
                $customer_payments = true;
            }
            if (isset($_REQUEST['from_main_db'])){
                $from_main_db = true;
            }
            if (isset($_REQUEST['public_view'])){
                $public_view = true;
            }
            $original_connection = $common->connection;

            if ($customer_payments or $from_main_db){
                $common->connection = $common->main_domain_connection;
                $sub_domain = $this->common->sub_domain();
                if ($sub_domain){
                    $sub_domain_info = $retriever->sub_domain_info($sub_domain);
                }

            }

            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];

            if (!$public_view){
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }

            $document_type = "";
            $document_type_option = "";
            if (isset($_REQUEST['document_type'])){
                $document_type = $_REQUEST['document_type'];
            }
            else{
                $return_object['errors'][] = "Document type undefined";
            }
            if (isset($_REQUEST['document_sub_type'])){
                $document_type_option = $_REQUEST['document_sub_type'];
            }
            else{
                $return_object['errors'][] = "Document type option undefined";
            }
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            $validation = $this->validator->payment_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                try{
                    $document_row_id = $_REQUEST['document_row_id'];
                    $amount = $_REQUEST['amount'];
                    $bank_id = $_REQUEST['bank_id'];
                    $bank_type = $_REQUEST['bank_type'];
                    $payment_mode = $_REQUEST['payment_mode'];




                    $bank_reconciliation = 0;
                    $bank_reconciliation_type = "";
                    if (isset($_REQUEST['bank_reconciliation'])){
                        $bank_reconciliation = $_REQUEST['bank_reconciliation'];
                        $bank_reconciliation_type = "Bank";
                    }
                    if (isset($_REQUEST['mobile_bank_reconciliation'])){
                        $bank_reconciliation = $_REQUEST['mobile_bank_reconciliation'];
                        $bank_reconciliation_type = "Mobile bank";
                    }

                    $check_date = "";
                    $transaction_number = "";
                    $note = "";
                    $to_bank_id = "";
                    if (isset($_REQUEST['check_date'])){
                        $check_date = $_REQUEST['check_date'];
                    }
                    if (isset($_REQUEST['transaction_number'])){
                        $transaction_number = $_REQUEST['transaction_number'];
                    }
                    if (isset($_REQUEST['note'])){
                        $note = $_REQUEST['note'];
                    }
                    if (isset($_REQUEST['to_bank_id'])){
                        $to_bank_id = $_REQUEST['to_bank_id'];
                    }


                    $sql = "where document_row_id=:document_row_id";
                    $sql_data = array(
                        ":document_row_id" => $document_row_id
                    );
                    $columns = "invoice_bills.*";
                    $table_name = "invoice_bills";
                    $activity_name = "invoice_payment";
                    if (isset($_REQUEST['document_sub_type'])){
                        $document_sub_type = $_REQUEST['document_sub_type'];
                        if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                            $table_name = "invoice_bill_returns";
                            $activity_name = $document_sub_type."_payment";
                            $sql = "left join invoice_bills on invoice_bill_returns.document_row_id_of = invoice_bills.document_row_id 
                            where invoice_bill_returns.document_row_id=:document_row_id";
                            $columns = "invoice_bill_returns.*,invoice_bills.receiver_id";
                        }
                        elseif ($document_sub_type == "distributed_bill"){
                            $table_name = "distribute_bills";
                            $activity_name = $document_sub_type."_payment";
                            $sql = "left join distribute_bills as root_bill on distribute_bills.document_row_id_of = root_bill.document_row_id 
                            where distribute_bills.document_row_id=:document_row_id";
                            $columns = "distribute_bills.*";
                        }
                        elseif ($document_sub_type == "transferred_bill"){
                            $table_name = "transfer_bills";
                            $activity_name = $document_sub_type."_payment";
                            $sql = "left join transfer_bills as root_bill on transfer_bills.document_row_id_of = root_bill.document_row_id 
                            where transfer_bills.document_row_id=:document_row_id";
                            $columns = "transfer_bills.*";
                        }
                        elseif ($document_type == "receipt"){
                            $table_name = "receipts";
                            $activity_name = $document_sub_type;
                            $sql = "
                            where receipts.document_row_id=:document_row_id";
                            $columns = "receipts.*";
                        }
                        elseif ($document_type == "service"){
                            $table_name = "services";
                            $activity_name = "service_payment";
                            $sql = "
                            where services.document_row_id=:document_row_id";
                            $columns = "services.*";
                        }
                        elseif ($document_type == "sms"){
                            $table_name = "sms_recharges";
                            $activity_name = "sms_recharge_payment";
                            $sql = "
                            where sms_recharges.document_row_id=:document_row_id";
                            $columns = "sms_recharges.*";
                        }

                    }
                    $document_info = $common->retriever($table_name,$columns,$sql,$sql_data);

                    if ($payment_mode != "self_payment"){
                        // check balance available for bill
                        if ($document_type_option == "cash_bill" or $document_type_option == "sale_return" or
                            $document_type_option == "distributed_bill" or $document_type_option == "transferred_bill" or
                            $document_type_option == "payment"){
                            $balance_check = true;
                            $receiver_id = $document_info['receiver_id'];
                            if ($receiver_id){
                                $id_type_name = $common->id_type_name($receiver_id);
                                if ($id_type_name == "branch"){
                                    $balance_check = false;
                                }
                            }
                            if($balance_check){
                                if (!$common->is_bank_balance_available($amount,$bank_id)){
                                    $bank_info = $retriever->bank_cash_info($bank_id);
                                    $bank_balance = $bank_info['balance'];
                                    $return_object['errors'][] = "Insufficient balance and not more than ".$bank_balance;
                                    return $return_object;
                                }
                            }


                        }
                    }

                    if ($document_info){
                        $total_paid_amount = $document_info['total_paid_amount'];
                        $net_payable_amount = $document_info['net_payable_amount'];
                        $document_sub_type = $document_type_option;
                        if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                            $policy_reduce = $document_info['total_policy_reduce'];
                            $root_payment_amount = $document_info['paid_amount_of_root'];
                            $net_payable_amount = $root_payment_amount + $policy_reduce;
                        }
                        if ($document_sub_type == "cash_sale" or $document_sub_type == "cash_bill"){
                            $total_paid_amount = $total_paid_amount + $document_info['total_return_amount'];
                        }

                        $payment_amount = $net_payable_amount - $total_paid_amount;

                        if ($amount > $payment_amount ){
                            $return_object['messages'][] = "Amount not more than ".$payment_amount;
                        }
                        elseif ($amount <= 0){
                            $return_object['messages'][] = "Amount not less than 0";
                        }
                        else{

                            $active = 1;
                            if ($bank_reconciliation){
                                $active = 0;
                            }
                            $columns = "user_id,document_row_id,bank_id,amount,check_date,transaction_number,note,active,time,payment_mode,to_bank_id,reconciliation_payment";
                            $values = ":user_id,:document_row_id,:bank_id,:amount,:check_date,:transaction_number,:note,:active,:time,:payment_mode,:to_bank_id,:reconciliation_payment";
                            $data = array(
                                ":user_id" => $logged_user_id,
                                ":document_row_id" => $document_row_id,
                                ":bank_id" => $bank_id,
                                ":amount" => $amount,
                                ":check_date" => $check_date,
                                ":transaction_number" => $transaction_number,
                                ":note" => $note,
                                ":active" => $active,
                                ":time" => $common->custom_time(),
                                ":payment_mode" => $payment_mode,
                                ":to_bank_id" => $to_bank_id,
                                ":reconciliation_payment" => $bank_reconciliation
                            );
                            if ($customer_payments){
                                $data[':user_id'] = $sub_domain_info['customer_id'];
                            }
                            try{
                                $send_data = $common->creator("payment_requests",$columns,$values,$data);
                                if ($send_data){
                                    $request_row_id = $common->connection->lastInsertId();
                                    /// assign this activity
                                    try{
                                        $assign_activity = $common->add_activities($activity_name,$request_row_id);
                                        if (!$assign_activity){
                                            $return_object['errors'][] = "Activity not saved";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }

                                    if (!$bank_reconciliation){
                                        try{
                                            $model = array(
                                                "amount" => $amount,
                                                "receiver_id" => $document_info['receiver_id'],
                                                "request_row_id" => $request_row_id,
                                                "document_of" => $document_row_id,
                                                "document_sub_type" => $_REQUEST['document_sub_type'],
                                                "document_type" => $document_type,
                                                "receiver_available" => $receiver_available
                                            );
                                            $payment = $common->payment_assign($model);

                                            if (!$payment){
                                                $return_object['errors'][] = "Payment assign failed";
                                            }
                                            else{
                                                $return_object['payment_status'] = $payment;
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }
                                    else{
                                        /// active bank reconciliation this document
                                        $reconciliation_sql = "bank_reconciliation = :status,bank_reconciliation_type = :type where document_row_id = :document_row_id";
                                        $reconciliation_sql_data = array(
                                            ":status" => 1,
                                            ":document_row_id" => $document_row_id,
                                            ":type" => $bank_reconciliation_type
                                        );
                                        try{
                                            $reconciliation_update = $common->modifier($table_name,$reconciliation_sql,$reconciliation_sql_data);
                                            if (!$reconciliation_update){
                                                $return_object['errors'][] = "Reconciliation update failed";
                                            }
                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "Payment data save failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }


                        }

                        $software_info = $this->retriever->settings_by_controller();
                        if ($software_info['offline']['active']) {
                            //// get invoice data for offline save
                            $invoice_bill_data_for_offline = $this->other->invoice_bill_data_for_offline($document_row_id);
                            $return_object = array_merge($return_object, $invoice_bill_data_for_offline);
                        }
                    }
                    else{
                        $return_object['errors'][] = "Document info empty";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            $common->connection = $original_connection;
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function add_item_unit(){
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
                    $columns = "item_id,unit_name,unit_amount,active,time";
                    $values = ":item_id,:unit_name,:unit_amount,:active,:time";
                    try{
                        $send = $this->common->creator("item_units",$columns,$values,$data);
                        if ($send){
                            $last_id = $this->common->connection->lastInsertId();
                            $unit_info = $this->retriever->unit_info($last_id);
                            $return_object['data'] = $unit_info;
                            $return_object['status'] = 1;

                            $software_info = $this->retriever->settings_by_controller();
                            if ($software_info['offline']['active']) {
                                //// get item data for offline save
                                $item_unit_data_for_offline = $this->other->item_unit_data_for_offline($last_id);
                                $return_object = array_merge($return_object, $item_unit_data_for_offline);
                            }
                        }
                        else{
                            $return_object['errors'][] = "Unit data save failed";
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
        function add_branch($connection = null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $common = $this->common;
            if (!isset($_REQUEST['registration'])){
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $branch_id = $member_id = $generate_password = "";
            $update_amount = 0;
            $this->validator->common->connection = $common->connection;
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
                    $return_object['errors'][] = "Branch data not set";
                }
                // Make a user id
                try{
                    $id_maker = new id_maker("branch",$logged_user_row_id,$device,"","",$common->connection);
                    $branch_id = $id_maker->generate_id;
                    if (!$branch_id){
                        $return_object['errors'][] = "Branch id not generated";
                    }
                    else{
                        $data[":branch_id"] = $branch_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check the member id is duplicate? and update the last value
                try {
                    $member_id_maker = new member_id_maker("branch", $logged_user_row_id, $device,"",$common->connection);
                    $member_id = $member_id_maker->generate_id;
                    $data[":member_id"] = $member_id;
                }catch (Exception $exception){

                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload logo image
                    $logo_file_name = "";
                    $upload_logo = $common->image_uploader("logo","branch logo","logo");
                    if ($upload_logo['status']){
                        $upload_data = $upload_logo['upload_data'];
                        $logo_file_name = $upload_data['file_path'];
                    }
                    //upload banner image
                    $banner_file_name = "";
                    $upload_banner_image = $common->image_uploader("banner","branch banner",'long_banner');
                    if ($upload_banner_image['status']){
                        $upload_data = $upload_banner_image['upload_data'];
                        $banner_file_name = $upload_data['file_path'];
                    }

                    if ($logo_file_name){
                        $data[':logo'] = $logo_file_name;
                    }
                    if ($banner_file_name){
                        $data[':banner'] = $banner_file_name;
                    }

                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                    //member id maker
                    try{
                        $status = $member_id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Member id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                }

                if (!$return_object['errors'] and !$return_object['messages']){
                    if ($data){
//                        echo "<pre>";
//                        print_r($data);
                        try{
                            // send the user data
                            $columns = "branch_id,member_id,name,contact_number,country,post_code,email,
                            web_address,address,since,number_of_employee,banner,logo,time,active,incharge_person,
                            commission";

                            $values = ":branch_id,:member_id,:name,:contact_number,:country,:post_code,:email,
                            :web_address,:address,:since,:number_of_employee,:banner,:logo,:time,:active,:incharge_person,
                            :commission";
                            $data[':commission'] = 10;

                            $send = $common->creator("branches",$columns,$values,$data);
                            if ($send){
                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['member_id'] = $member_id;
                                $return_object['branch_id'] = $branch_id;
                                /// permission branch entry
                                if ($common->logged_user_type() == "seller"){
                                    $columns = "user_id,type,type_option,value,active,time";
                                    $values = ":user_id,:type,:type_option,:value,:active,:time";
                                    try{
                                        $send = $common->creator("accesses",$columns,$values,array(
                                            ":user_id" => $logged_user_id,
                                            ":type" => "permission_branch",
                                            ":type_option" => "admin",
                                            ":active" => 1,
                                            ":time" => $common->custom_time(),
                                            ":value" => $branch_id,
                                        ));
                                        if (!$send){
                                            $return_object['errors'][] = "Permission branch data send fail!";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Permission of branch error for ".$exception->getMessage();
                                    }
                                }
                                $new_time_entries = array();
                                if (isset($_REQUEST['start_time'])){
                                    $time = $common->custom_time();
                                    foreach ($_REQUEST['start_time'] as $index => $start_time){
                                        $end_time = $_REQUEST['end_time'][$index];
                                        $start_date_time = "0000-00-00 ".$start_time.":00";
                                        $end_date_time = "0000-00-00 ".$end_time.":00";
                                        $new_time_entries[] = array(
                                            ":start_time" => $start_date_time,
                                            ":end_time" => $end_date_time,
                                            ":branch_id" => $branch_id,
                                            ":user_id" => $logged_user_id,
                                            ":active" => 1,
                                            ":time" => $time,
                                        );

                                    }

                                    if ($new_time_entries){
                                        $columns = "user_id,branch_id,start_time,end_time,active,time";
                                        $values = ":user_id,:branch_id,:start_time,:end_time,:active,:time";
                                        $send = $common->creator("branch_service_times",$columns,$values,$new_time_entries,true);
                                        if (!$send){
                                            $return_object['errors'][] = "Service time new data send failed";
                                        }
                                    }

                                }

                                $software_info = $this->retriever->settings_by_controller();
                                if ($software_info['offline']['active']) {
                                    //// get item data for offline save
                                    $branch_data_for_offline = $this->other->branch_data_for_offline($branch_id);
                                    $return_object = array_merge($return_object, $branch_data_for_offline);
                                }

                                /// record for activities this task
                                $activity_type = "add_branch";

                                try{
                                    $record = $common->add_activities($activity_type,$branch_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }

                            }
                            else{
                                $return_object['errors'][] = "Branch data send fail";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "Branch Data empty";
                    }
                }
            }
            $this->common->connection = $original_connection;
            $this->validator->common->connection = $original_connection;
            return $return_object;
        }
        function add_store($connection = null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $common = $this->common;

            $this->validator->common->connection = $common->connection;
            $validation = $this->validator->store_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $_REQUEST['registration'] = true;
                if (isset($_REQUEST['start_time'])){
                    $_REQUEST['start_time'] = array($_REQUEST['start_time']);
                    $_REQUEST['end_time'] = array($_REQUEST['end_time']);
                }
                /// requirement of controller
                $next_seller_info = $this->retriever->next_member_id("seller");
                if ($next_seller_info['status']){
                    $_REQUEST['member_id'] = $next_seller_info['member_id'];
                    $_REQUEST['designation'] = 'doctor';
                    $_REQUEST['maximum_device_allow'] = '100000';
                    $_REQUEST['active'] = '1';

                    $_REQUEST['second_contact'] = "";
//                    $_REQUEST['contact_number'] = $_REQUEST['mobile'];
                    $_REQUEST['joining_date'] = "";
                    $_REQUEST['basic_salary'] = "";
                    $_REQUEST['blood_group'] = "";
                    $_REQUEST['department'] = "";
                    $_REQUEST['login_schedule_switch'] = "0";
                    $_REQUEST['login_schedule'] = "";
                    $_REQUEST['signature_switch'] = 0;
                    $_REQUEST['incharge_person'] = "";
                    $login_info_validation = $this->validator->controller_info_validator("seller");
                    if (!$login_info_validation['status']){
                        $return_object = $common->merge_return_objects($return_object,$login_info_validation);
                    }
                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$next_seller_info);
                }

                if (!$common->error_in_object($return_object)){
                    $original_address = $_REQUEST['address'];
                    $original_name = $_REQUEST['name'];
                    $_REQUEST['address'] = $_REQUEST['chamber_address'];
                    $_REQUEST['name'] = $_REQUEST['chamber_name'];

                    $add_branch = $this->add_branch();
                    if ($add_branch['status']){
                        $branch_id = $add_branch['branch_id'];
                        $_REQUEST['permission_branches'] = array($branch_id);
                        $_REQUEST['name'] = $original_name;
                        $_REQUEST['address'] = $original_address;
                        $add_seller = $this->add_controller("seller");
                        if ($add_seller['status']){
                            $return_object['store_member_id'] = $add_branch['member_id'];
                            $return_object['seller_member_id'] = $add_seller['member_id'];
                            $return_object['status'] = 1;
                            /// update seller id / incharge person of this store
                            $sql = "incharge_person = :incharge_person where branch_id = :branch_id";
                            try{
                                $update = $common->modifier("branches",$sql,array(
                                    ":incharge_person" => $add_seller['user_id'],
                                    ":branch_id" => $branch_id,
                                ));
                                if (!$update){
                                    $return_object['errors'][] = "Incharge person not updated";
                                    $return_object['status'] = 0;
                                }

                                $update_service_time = $common->modifier("branch_service_times","user_id = :user_id where branch_id = :branch_id",array(
                                    ":user_id" => $add_seller['user_id'],
                                    ":branch_id" => $branch_id
                                ));
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                        else{
                            $return_object = $common->merge_return_objects($return_object,$add_seller);
                        }


                    }
                    else{
                        $return_object = $common->merge_return_objects($return_object,$add_branch);
                    }
                }

            }
            $this->common->connection = $original_connection;
            $this->validator->common->connection = $original_connection;
            return $return_object;
        }

        function add_show_room($connection = null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $common = $this->common;
            if (!isset($_REQUEST['registration'])){
                require_once project_root."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }
            }


            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $show_room_id = $member_id = $generate_password = "";
            $update_amount = 0;
            $this->validator->common->connection = $common->connection;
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
                    $return_object['errors'][] = "show room data not set";
                }
                // Make a user id
                try{
                    $id_maker = new id_maker("show_room",$logged_user_row_id,$device,"","",$common->connection);
                    $show_room_id = $id_maker->generate_id;
                    if (!$show_room_id){
                        $return_object['errors'][] = "show room id not generated";
                    }
                    else{
                        $data[":show_room_id"] = $show_room_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check the member id is duplicate? and update the last value
                try {
                    $member_id_maker = new member_id_maker("show_room", $logged_user_row_id, $device,"",$common->connection);
                    $member_id = $member_id_maker->generate_id;
                    $data[":member_id"] = $member_id;
                }catch (Exception $exception){

                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload logo image
                    $logo_file_name = "";
                    $upload_logo = $common->image_uploader("logo","show_room logo","logo");
                    if ($upload_logo['status']){
                        $upload_data = $upload_logo['upload_data'];
                        $logo_file_name = $upload_data['file_path'];
                    }
                    //upload banner image
                    $banner_file_name = "";
                    $upload_banner_image = $common->image_uploader("banner","show_room banner",'long_banner');
                    if ($upload_banner_image['status']){
                        $upload_data = $upload_banner_image['upload_data'];
                        $banner_file_name = $upload_data['file_path'];
                    }

                    if ($logo_file_name){
                        $data[':logo'] = $logo_file_name;
                    }
                    if ($banner_file_name){
                        $data[':banner'] = $banner_file_name;
                    }

                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                    //member id maker
                    try{
                        $status = $member_id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Member id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                }

                if (!$return_object['errors'] and !$return_object['messages']){
                    if ($data){
//                        echo "<pre>";
//                        print_r($data);
                        try{
                            // send the user data
                            $columns = "show_room_id,member_id,name,contact_number,country,post_code,email,
                            web_address,address,since,number_of_employee,banner,logo,time,active";

                            $values = ":show_room_id,:member_id,:name,:contact_number,:country,:post_code,:email,
                            :web_address,:address,:since,:number_of_employee,:banner,:logo,:time,:active";

                            $send = $common->creator("show_rooms",$columns,$values,$data);
                            if ($send){
                                $time = $common->custom_time();
                                $new_entries = array();
                                $sales_persons = $_REQUEST['sales_person'];
                                foreach ($sales_persons as $person_id){
                                    $new_entries[] = array(
                                        ":show_room_id" => $show_room_id,
                                        ":user_id" => $person_id,
                                        ":time" => $time,
                                        ":active" => 1
                                    );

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

                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['member_id'] = $member_id;
                                $return_object['show_room_id'] = $show_room_id;

                                /// record for activities this task
                                $activity_type = "add_show_room";

                                try{
                                    $record = $common->add_activities($activity_type,$show_room_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }

                            }
                            else{
                                $return_object['errors'][] = "show room data send fail";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "show room Data empty";
                    }
                }
            }
            $this->common->connection = $original_connection;
            $this->validator->common->connection = $original_connection;
            return $return_object;
        }

        function add_transport(){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $transport_id = $member_id = $generate_password = "";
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
                // Make a user id
                try{
                    $id_maker = new id_maker("transport",$logged_user_row_id,$device,"","",$common->connection);
                    $transport_id = $id_maker->generate_id;
                    if (!$transport_id){
                        $return_object['errors'][] = "Transport id not generated";
                    }
                    else{
                        $data[":transport_id"] = $transport_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check the member id is duplicate? and update the last value
                try {
                    $member_id_maker = new member_id_maker("transport", $logged_user_row_id, $device,"",$common->connection);
                    $member_id = $member_id_maker->generate_id;
                    $data[":member_id"] = $member_id;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //upload image
                    $image_file_name = "";
                    $upload_image = $common->image_uploader("image","transport image","no_image");
                    if ($upload_image['status']){
                        $upload_data = $upload_image['upload_data'];
                        $image_file_name = $upload_data['file_path'];
                    }

                    if ($image_file_name){
                        $data[':image'] = $image_file_name;
                    }

                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                    //member id maker
                    try{
                        $status = $member_id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Member id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                }

                if (!$return_object['errors'] and !$return_object['messages']){
                    if ($data){
//                        echo "<pre>";
//                        print_r($data);
                        try{
                            // send the user data
                            $columns = "transport_id,member_id,name,number,model,driver,description,image,time,active";
                            $values = ":transport_id,:member_id,:name,:number,:model,:driver,:description,:image,:time,:active";

                            $send = $common->creator("transports",$columns,$values,$data);
                            if ($send){
                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['member_id'] = $member_id;

                                /// record for activities this task
                                $activity_type = "add_transport";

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
                                $return_object['errors'][] = "Transport data send fail";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "Transport Data empty";
                    }
                }
            }
            return $return_object;
        }


        function add_special_item(){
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
            $user_cookies = $common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            /// define some variable
            $id_maker = $member_id_maker = $special_item_id = $member_id = $generate_password = "";
            $update_amount = 0;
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
                    $return_object['errors'][] = "Special item data not set";
                }

                // Make a user id
                try{
                    $id_maker = new id_maker("special_item",$logged_user_row_id,$device,"","",$common->connection);
                    $special_item_id = $id_maker->generate_id;
                    if (!$special_item_id){
                        $return_object['errors'][] = "special_item id not generated";
                    }
                    else{
                        $data[":special_item_id"] = $special_item_id;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // member id making
                try {
                    $member_id_maker = new member_id_maker("special_item", $logged_user_row_id, $device,"",$common->connection);
                    $member_id = $member_id_maker->generate_id;
                    $data[":member_id"] = $member_id;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                // check any error or fail message available or not. if error or message 0, then send the data
                if (!$return_object['errors'] and !$return_object['messages']){
                    //first assign last update for user id maker,member id maker
                    //id maker
                    try{
                        $status = $id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                    //member id maker
                    try{
                        $status = $member_id_maker->update();
                        if (!$status->status){
                            $return_object['errors'][] = "Member id maker not update";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "id maker last update assign fail for ".$exception->getMessage();
                    }
                }

                if (!$return_object['errors'] and !$return_object['messages']){
                    if ($data){
//                        echo "<pre>";
//                        print_r($data);
                        try{
                            // send the user data
                            $columns = "item_id,member_id,name,time,active,units";
                            $values = ":special_item_id,:member_id,:name,:time,:active,:units";

                            $send = $common->creator("special_items",$columns,$values,$data);
                            if ($send){
                                /// get specifications and save
                                $specification_entries = array();
                                if (isset($_REQUEST['specification'])){
                                    $item_ids = $_REQUEST['item_id'];
                                    $i = 0;
                                    foreach($_REQUEST['specification'] as $specification){
                                        $specification_entries[] = array(
                                            ":name" => $specification,
                                            ":item_id" => $item_ids[$i],
                                            ":special_item_id" => $special_item_id,
                                            ":time" => $common->custom_time(),
                                            ":active" => 1,
                                        );
                                        $i++;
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
                                }

                                $return_object['messages'][] = "Data successfully added.";
                                $return_object['status'] = 1;
                                $return_object['member_id'] = $member_id;

                                /// record for activities this task
                                $activity_type = "add_special_item";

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
                                $return_object['errors'][] = "special_item data send fail";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data send fail for ".$exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "special_item Data empty";
                    }
                }
            }
            return $return_object;
        }


        function add_item_to_branch(){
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
            $validation = $this->validator->branch_item_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Data not set";
                }
                else{

                    $amount = $data[':amount'];
                    $unit_id = $data[':unit_id'];
                    $item_id = $data[':item_id'];
                    $branch_id = $data[':branch_id'];
                    if (isset($_REQUEST['branch_id'])){
                        $branch_id = $_REQUEST['branch_id'];
                        $data[':branch_id'] = $branch_id;
                    }
                    $price = $data[':price'];
                    $amount_as_flat = 0;
                    $total_amount = $amount * $price;
                    try{
                        $amount_as_flat = $common->item_unit_quantity($amount,$unit_id,$item_id,"default");
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    $data[":flat_amount"] = $amount_as_flat;

                    $item_info = $this->retriever->item_info($item_id);
                    $branch_info = $this->retriever->branch_info($branch_id);
                    $estimate_account_name = "";
                    if ($item_info){
                        $item_name = $item_info['name'];
                        $estimate_account_name .= $item_name;
                        if ($branch_info){
                            $branch_name = $branch_info['name'];
                            $estimate_account_name .= " ".$branch_name;
                        }
                        else{
                            $return_object['errors'][] = "Branch info not found";
                        }
                    }
                    else{
                        $return_object['errors'][] = "Item info not found";
                    }


                    if (!$_REQUEST['assign']) {
                        $stock_account_category_id = $this->retriever->stock_category_id();
                        if(!$stock_account_category_id){
                            $return_object['errors'][] = "Stock accounts  category not defined";
                        }

                        $reserve_stock_account_category_id = $this->retriever->stock_category_id();
                        if(!$reserve_stock_account_category_id){
                            $return_object['errors'][] = "Reserve stock accounts  category not defined";
                        }

                        $account_map_info = $this->retriever->session_accounts_map_info();
                        if (!$account_map_info['accounts_category']){
                            $return_object['errors'][] = "Accounts category not undefined in session";
                        }
                        if ($common->error_in_object($return_object)){
                            return $return_object;
                        }

                        // Make a branch item id
                        try{
                            $user_cookies = $common->user_cookies_data();
                            $logged_user_row_id = $user_cookies['logged_user_row_id'];
                            $device = $user_cookies['device'];
                            /// define some variable
                            $id_maker = $branch_item_id = "";
                            $id_maker = new id_maker("branch_item",$logged_user_row_id,$device,"","",$common->connection);
                            $branch_item_id = $id_maker->generate_id;
                            if (!$branch_item_id){
                                $return_object['errors'][] = "branch item id not generated";
                            }
                            else{
                                $data[":branch_item_id"] = $branch_item_id;
                                //first assign last update for id maker
                                //id maker
                                try {
                                    $status = $id_maker->update();
                                    if (!$status->status) {
                                        $return_object['errors'][] = "Id maker not update";
                                    }
                                    else{
                                        //// create account id for this branch item
                                        ///prepare data for make accounts source
                                        /// original stock
                                        $_REQUEST['icon'] = "";
                                        $_REQUEST['name'] = $estimate_account_name;
                                        $_REQUEST['transaction_type'] = "";
                                        $_REQUEST['comment'] = "";
                                        $_REQUEST['parent_id'] = $stock_account_category_id;
                                        $_REQUEST['advance_type'] = "branch_item";
                                        $_REQUEST['accounts_category'] = $account_map_info['accounts_category'];
                                        $_REQUEST['dependency'] = $branch_item_id;
                                        $save_account_source = $this->add_map_source("account");
                                        if ($save_account_source['status']){
                                            /// reserve stock
                                            $_REQUEST['icon'] = "";
                                            $_REQUEST['name'] = $estimate_account_name;
                                            $_REQUEST['transaction_type'] = "";
                                            $_REQUEST['comment'] = "";
                                            $_REQUEST['parent_id'] = $reserve_stock_account_category_id;
                                            $_REQUEST['advance_type'] = "reserve_branch_item";
                                            $_REQUEST['accounts_category'] = $account_map_info['accounts_category'];
                                            $_REQUEST['dependency'] = $branch_item_id;
                                            $save_account_source = $this->add_map_source("account");
                                            if ($save_account_source['status']){
                                                $branch_code = $branch_info['member_id'];
                                                $last_amount = $common->get_last_amount("branch_item","code","","");
                                                $next_amount = $last_amount + 1;
                                                $stock_columns = "branch_id,item_id,branch_item_id,stock,time,active,code";
                                                $stock_values = ":branch_id,:item_id,:branch_item_id,:stock,:time,:active,:code";
                                                $stock_data = array(
                                                    ":item_id" => $item_id,
                                                    ":branch_id" => $branch_id,
                                                    ":branch_item_id" => $branch_item_id,
                                                    ":stock" => 0,
                                                    ":time" => $common->custom_time(),
                                                    ":active" => 1,
                                                    ":code" => $branch_code."i".$next_amount,
                                                );
                                                try {
                                                    $send_stock = $common->creator("branch_items", $stock_columns, $stock_values, $stock_data);
                                                    if (!$send_stock) {
                                                        $return_object['errors'][] = "Stock data save failed";
                                                    }
                                                    else{
                                                        $update_last_update = $common->change_last_update("branch_item",$next_amount,"code",false,"","");
                                                    }
                                                } catch (Exception $exception) {
                                                    $return_object['errors'][] = $exception->getMessage();
                                                }
                                            }
                                            else{
                                                $return_object = $common->merge_return_objects($return_object,$save_account_source);
                                            }

                                        }
                                        else{
                                            $return_object = $common->merge_return_objects($return_object,$save_account_source);
                                        }



                                    }
                                } catch (Exception $exception) {
                                    $return_object['errors'][] = "id maker last update assign fail for " . $exception->getMessage();
                                }

                            }


                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                    }

                    if (!$common->error_in_object($return_object)){

                        $account_info = $this->retriever->map_source_by_dependency($data[':branch_item_id']);
                        if ($account_info){
                            //// record for item increment / opening stock
                            $increments_columns = "branch_id,item_id,branch_item_id,amount,unit_id,flat_amount,date,time,active,price";
                            $increments_values = ":branch_id,:item_id,:branch_item_id,:amount,:unit_id,:flat_amount,:date,:time,:active,:price";
                            try{
                                $send_increment_data = $common->creator("branch_item_increments",$increments_columns,$increments_values,$data);
                                if (!$send_increment_data){
                                    $return_object['errors'][] = "Increment data save failed";
                                }
                                else{
                                    // create a document id
                                    try{
                                        $branch_item_id = $data[':branch_item_id'];
                                        $document_info = $common->document_creator("branch_item","stock_increment",$branch_id);
                                        if ($document_info){
                                            $document_id = $document_info['document_id'];
                                            $document_row_id = $document_info["row_id"];
                                            $document_base_stocks_create_list = array(
                                                array(
                                                    "branch_id" => $branch_id,
                                                    "items" => array(
                                                        array(
                                                            "quantity" => $amount_as_flat,
                                                            "rate" => $common->flat_price($amount,$price,$amount_as_flat),
                                                            "item_id" => $item_id,
                                                            "document_row_id" => $document_row_id,
                                                        )
                                                    )
                                                )
                                            );
//                                            $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                            $create_document_base_stocks = $document_base_stock_creator->action();
//                                            if (!$create_document_base_stocks){
//                                                $return_object['errors'] = $document_base_stock_creator->errors;
//                                                $return_object['errors'][] = "Document base stock create failed";
//
//                                            }

                                            $account_model = array(
                                                "document_type" => "branch_item",
                                                "document_id" => $document_id,
                                                "source" => array(
                                                    array(
                                                        "name" => "stock_increment",
                                                        "amount" => $amount_as_flat,
                                                        "source_id" => "",
                                                        "advance_source" => $branch_item_id,
                                                        "account_id" => $account_info['id'],
                                                    ),
                                                    array(
                                                        "name" => "amount",
                                                        "amount" => $total_amount,
                                                        "source_id" => "",
                                                        "advance_source" => $branch_item_id,
                                                        "account_id" => $account_info['id'],
                                                    ),

                                                )
                                            );
                                            //// record accounts data
                                            try{
                                                $status = $common->account_manager($account_model,$branch_id);
                                                if (!$status){
                                                    $return_object['errors'][] = "Accounts not adjust";
                                                }
                                                else{
                                                    $software_info = $this->retriever->settings_by_controller();
                                                    if ($software_info['offline']['active']) {
                                                        $branch_item_info = $common->retriever("branch_items","*,1 as online_sync","where item_id = :item_id and branch_id = :branch_id",array(
                                                            ":item_id" => $item_id,
                                                            ":branch_id" => $common->logged_branch_id(),
                                                        ));
                                                        $branch_item_offline_format = $common->number_provider_of_query_data(array($branch_item_info));
                                                        $return_object['offline_branch_item_info'] = $branch_item_offline_format[0];
                                                    }

                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }

                                        }
                                        else{
                                            $return_object['errors'][] = "Document create fail";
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
                            $return_object['errors'][] = "Account info not found";
                        }


                    }


                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function add_item_to_branch_multiple(){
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
            $validation = $this->validator->add_item_to_branch_multiple_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $branch_id = $common->logged_branch_id();
                if (!$branch_id){
                    $return_object['messages'][] = "Select a branch first";
                }
                $time = $common->custom_time();
                $prices = $_REQUEST['price'];
                $quantities = $_REQUEST['quantity'];
                $branch_item_ids = $_REQUEST['branch_item_id'];
                $unit_ids = $_REQUEST['unit'];
                $dates = $_REQUEST['date'];
                $item_ids = $_REQUEST['item_id'];
                $assigns = $_REQUEST['assign'];
                $default_unit_ids = $_REQUEST['default_unit_id'];
                $item_ids_for_join = array();
                foreach($item_ids as $item_id){
                    $item_ids_for_join[] = "'".$item_id."'";
                }
                $join_item_ids = join(",",$item_ids_for_join);
                /// get all items units
                $items_units_sql = "where item_id in ($join_item_ids) and active != :active";
                $items_units_sql_data = array(
                    ":active" => 2
                );
                $items_units_columns = "*";
                $items_units = $common->retriever("item_units",$items_units_columns,$items_units_sql,$items_units_sql_data,true);

                /// items info with account info
                $items_info_columns = "items.name,map_sources.id as account_id,items.item_id,branch_items.branch_item_id";
                $items_info_sql = "left join branch_items on branch_items.item_id = items.item_id and branch_items.branch_id = :branch_id 
                left join map_sources on map_sources.dependency = branch_items.branch_item_id 
                where items.item_id in($join_item_ids) ";
                $items_info = $common->retriever("items",$items_info_columns,$items_info_sql,array(
                    ":branch_id" => $branch_id
                ),true);

                $branch_info = $this->common->retriever("branches","name","where branch_id = :branch_id",array(
                    ":branch_id" => $branch_id
                ));
                if (!$branch_info){
                    $return_object['errors'][] = "Branch info not found";
                }
                /// make entries or update data
                $increment_entries = array();
                $new_stock_entries = array();
                $account_model_sources = array();
                $i = 0;

                //// branch item id making requirements
                $user_cookies = $common->user_cookies_data();
                $user_row_id = $user_cookies['logged_user_row_id'];
                $device = $user_cookies['device'];
                $id_type = "branch_item";
                $option = "user_id";
                $last_amount_of_branch_item_id = $common->get_last_amount($id_type,$option,$user_row_id,$device);

                $new_branch_item_ids = array();

                foreach($item_ids as $item_id){
                    $sl = $i+1;
                    $quantity = $quantities[$i];
                    $branch_item_id = $branch_item_ids[$i];
                    $price = $prices[$i];
                    $unit_id = $unit_ids[$i];
                    $date = $dates[$i];
                    $assign = $assigns[$i];
                    $flat_quantity = 0;
                    $default_unit_id = $default_unit_ids[$i];
                    $line_total = $quantity * $price;
                    /// make flat quantity every item
                    $unit_filter_keys = array(
                        "item_id" => $item_id
                    );
                    $units_filter = $common->filter_in_array($items_units,$unit_filter_keys);
                    if (!$units_filter){
                        $return_object['errors'][] = "$sl no. item units not found";
                    }
                    try{
                        $flat_quantity = $common->item_unit_quantity($quantity,$unit_id,"","default",$units_filter,$default_unit_id);

                    }catch (Exception $exception){
                        $return_object['errors'][] = "Error of $sl no. item : ".$exception->getMessage();
                    }
                    $item_info = $common->filter_in_array($items_info,array(
                        "item_id" => $item_id
                    ),false);
                    if (!$item_info){
                        $return_object['errors'][] = "Item info not found";
                    }


                    if (!$assign){
                        try {
                            $id_maker = new id_maker($id_type,$user_row_id,$device,"",$last_amount_of_branch_item_id,$common->connection);
                            $branch_item_id = $id_maker->generate_id;

                            $new_stock_entries[] = array(
                                ":branch_id" => $branch_id,
                                ":item_id" => $item_id,
                                ":branch_item_id" => $branch_item_id,
                                ":stock" => 0,
                                ":time" => $common->custom_time(),
                                ":active" => 1,
                            );
                            $last_amount_of_branch_item_id += 1;
                            $new_branch_item_ids[] = $branch_item_id;

                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                    }

                    /// stock increment data making
                    $increment_entries[] = array(
                        ":branch_id" => $branch_id,
                        ":item_id" => $item_id,
                        ":branch_item_id" => $branch_item_id,
                        ":amount" => $quantity,
                        ":flat_amount" => $flat_quantity,
                        ":unit_id" => $unit_id,
                        ":date" => $date,
                        ":time" => $common->custom_time(),
                        ":active" => 1,
                        ":price" => $price,
                    );
                    $account_id = 0;
                    if ($item_info){
                        $account_id = $item_info['account_id'];
                    }

                    /// account model item data
                    $account_model_sources[] = array(
                        "name" => "stock_increment",
                        "amount" => $flat_quantity,
                        "source_id" => "",
                        "advance_source" => $branch_item_id,
                        "account_id" => $account_id,
                    );
                    $account_model_sources[] = array(
                        "name" => "amount",
                        "amount" => $line_total,
                        "source_id" => "",
                        "advance_source" => $branch_item_id,
                        "account_id" => $account_id,
                    );

                    $i++;
                }
                /// create accounts for new assigned items
                if (!$common->error_in_object($return_object)){
                    $stock_category_id = $this->retriever->stock_category_id();
                    if (!$stock_category_id){
                        $return_object['errors'][] = "Stock accounts category undefined ";
                    }
                    else{
                        $accounts_map_info = $common->session_accounts_map_info();
                        $accounts_category = $accounts_map_info['accounts_category'];
                        if (!$accounts_category){
                            $return_object['errors'][] = "Accounts category not defined";
                        }
                        $map_source_entries = array();
                        foreach ($new_branch_item_ids as $branch_item_id){
                            $filter_by_increment = $common->filter_in_array($increment_entries,array(
                                ":branch_item_id" => $branch_item_id
                            ),false);
                            if ($filter_by_increment){
                                $item_info = $common->filter_in_array($items_info,array(
                                    "item_id" => $filter_by_increment[':item_id']
                                ),false);
                                if ($item_info){
                                    $map_source_entries[] = array(
                                        ":name" => $item_info['name']." ".$branch_info['name'],
                                        ":parent_id" => $stock_category_id,
                                        ":source_icon" => '<i class="material-icons">play_arrow</i>',
                                        ":active" => 1,
                                        ":time" => $time,
                                        ":source_type" => "account",
                                        ":advance_type" => "branch_item",
                                        ":category_id" => $accounts_category,
                                        ":dependency" => $branch_item_id,
                                    );
                                }
                                else{
                                    $return_object['errors'][] = "Item info not found in items";
                                }
                            }
                            else{
                                $return_object['errors'][] = "Item not found in increment entries";
                            }

                        }
                        if ($map_source_entries){
                            $map_source_columns = "name,parent_id,source_icon,active,time,source_type,advance_type,category_id,dependency";
                            $map_source_values = ":name,:parent_id,:source_icon,:active,:time,:source_type,:advance_type,:category_id,:dependency";
                            try {
                                $send_new_map_sources = $common->creator("map_sources",$map_source_columns,$map_source_values,$map_source_entries,true);
                                if (!$send_new_map_sources){
                                    $return_object['errors'][] = "Map source data not send";
                                }
                                else{

                                    $join_new_branch_item_ids = $common->sql_in_maker($new_branch_item_ids);
                                    $new_stock_accounts = $common->retriever("map_sources","id,dependency","where dependency in($join_new_branch_item_ids)",array(),true);

                                    foreach ($new_stock_accounts as $new_account){
                                        $new_branch_item_id = $new_account['dependency'];
                                        $filter_accounts_sources = $common->filter_in_array($account_model_sources,array(
                                            "advance_source" => $new_branch_item_id
                                        ),true,false,true);
                                        foreach ($filter_accounts_sources as $index => $source){
                                            $account_model_sources[$index]['account_id'] = $new_account['id'];
                                        }
                                    }

                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }
                }
                if (!$common->error_in_object($return_object)){
                    try{
                        $update_last_update = $common->change_last_update($id_type,$last_amount_of_branch_item_id,$option,false,$user_row_id,$device);
                        if (!$update_last_update){
                            $return_object['errors'][] = "Last update failed of branch item create counting";
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                //// update or send query of multiple data for all entries
                if (!$common->error_in_object($return_object)){
                    try {
                        $new_stock_increment_entries_columns = "branch_id,item_id,branch_item_id,amount,unit_id,flat_amount,date,time,active,price";
                        $new_stock_increment_entries_values = ":branch_id,:item_id,:branch_item_id,:amount,:unit_id,:flat_amount,:date,:time,:active,:price";
                        $send_new_stock_increments = $common->creator("branch_item_increments",$new_stock_increment_entries_columns,$new_stock_increment_entries_values,$increment_entries,true);
                        if ($send_new_stock_increments){
                            /// new stock entry
                            if ($new_stock_entries){
                                $new_stock_columns = "branch_id,branch_item_id,item_id,stock,time,active";
                                $new_stock_values = ":branch_id,:branch_item_id,:item_id,:stock,:time,:active";
                                try{
                                    $send_new_stocks = $common->creator("branch_items",$new_stock_columns,$new_stock_values,$new_stock_entries,true);
                                    if (!$send_new_stocks){
                                        $return_object['errors'][] = "New stock data send failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }

                            if (!$common->error_in_object($return_object)){
                                /// create a document and manage account model
                                if (!$common->error_in_object($return_object)){
                                    try{
                                        $document_info = $common->document_creator("branch_item","stock_increment");
                                        if ($document_info){
                                            $document_id = $document_info['document_id'];
                                            $document_row_id = $document_info['row_id'];
                                            $account_model = array(
                                                "document_type" => "branch_item",
                                                "document_id" => $document_id,
                                                "source" => $account_model_sources
                                            );
                                            //// record accounts data
                                            try{
                                                $status = $common->account_manager($account_model);
                                                if (!$status){
                                                    $return_object['errors'][] = "Accounts not adjust";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }

                                            //// document base stocks data entry
                                            $document_base_stocks_entries = array();
                                            foreach ($increment_entries as $item){
                                                if ($item[':amount']){
                                                    $document_base_stocks_entries[] = array(
                                                        "quantity" => $item[':amount'],
                                                        "rate" => $common->flat_price($item[':amount'],$item[':price'],$item[':flat_amount']),
                                                        "item_id" => $item[':item_id'],
                                                        "document_row_id" => $document_row_id,
                                                    );
                                                }

                                            }
                                            /// send document base stock data
                                            $document_base_stocks_create_list = array(
                                                array(
                                                    "branch_id" => $branch_id,
                                                    "items" => $document_base_stocks_entries
                                                )
                                            );
//                                            $document_base_stock_creator = new multiple_branches_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                            $create_document_base_stocks = $document_base_stock_creator->action();
//                                            if (!$create_document_base_stocks){
//                                                $return_object['errors'] = $document_base_stock_creator->errors;
//                                                $return_object['errors'][] = "Document base stock create failed";
//
//                                            }

                                        }
                                        else{
                                            $return_object['errors'][] = "Document create fail";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }

                                //// get branch items data for offline
                                $software_info = $this->retriever->settings_by_controller();
                                if ($software_info['offline']['active']) {
                                    $join_item_ids = $common->sql_in_maker($item_ids);
                                    $branch_items = $common->retriever("branch_items", "*,1 as online_sync", "where item_id in ($join_item_ids) and branch_id = :branch_id", array(
                                        ":branch_id" => $common->logged_branch_id(),
                                    ), true);
                                    $branch_items_offline_format = $common->number_provider_of_query_data($branch_items);
                                    $return_object['offline_branch_items_info'] = $branch_items_offline_format;
                                }
                            }
                        }
                        else{
                            $return_object['errors'][] = "New stock increment data send failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function add_item_to_ware_house(){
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
            $validation = $this->validator->customer_vendor_item_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                if (!$data){
                    $return_object['errors'][] = "Data not set";
                }
                else{

                    $amount = $data[':amount'];
                    $unit_id = $data[':unit_id'];
                    $item_id = $data[':item_id'];
                    $price = $data[':price'];
                    $ware_house_id = $data[':user_id'];
                    $amount_as_flat = 0;
                    $total_amount = $amount * $price;
                    try{
                        $amount_as_flat = $common->item_unit_quantity($amount,$unit_id,$item_id,"default");
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    $data[":flat_amount"] = $amount_as_flat;

                    $item_info = $this->retriever->item_info($item_id);
                    $ware_house_info = $this->retriever->customer_vendor_info($ware_house_id);
                    $estimate_account_name = "";
                    if ($item_info){
                        $item_name = $item_info['name'];
                        $estimate_account_name .= $item_name;
                        if ($ware_house_info){
                            $ware_house_name = $ware_house_info['name'];
                            $estimate_account_name .= " ".$ware_house_name;
                        }
                        else{
                            $return_object['errors'][] = "Ware house info not found";
                        }
                    }
                    else{
                        $return_object['errors'][] = "Item info not found";
                    }


                    if (!$_REQUEST['assign']) {
                        $stock_account_category_id = $this->retriever->stock_category_id();
                        if(!$stock_account_category_id){
                            $return_object['errors'][] = "Stock accounts  category not defined";
                        }
                        $account_map_info = $this->retriever->session_accounts_map_info();
                        if (!$account_map_info['accounts_category']){
                            $return_object['errors'][] = "Accounts category not undefined in session";
                        }
                        if ($common->error_in_object($return_object)){
                            return $return_object;
                        }

                        // Make a user item id
                        try{
                            $user_cookies = $common->user_cookies_data();
                            $logged_user_row_id = $user_cookies['logged_user_row_id'];
                            $device = $user_cookies['device'];
                            /// define some variable
                            $id_maker = $ware_house_item_id = "";
                            $id_maker = new id_maker("customer_vendor_item",$logged_user_row_id,$device,"","",$common->connection);
                            $ware_house_item_id = $id_maker->generate_id;
                            if (!$ware_house_item_id){
                                $return_object['errors'][] = "customer vendor item id not generated";
                            }
                            else{
                                $data[":user_item_id"] = $ware_house_item_id;
                                //first assign last update for id maker
                                //id maker
                                try {
                                    $status = $id_maker->update();
                                    if (!$status->status) {
                                        $return_object['errors'][] = "Id maker not update";
                                    }
                                    else{
                                        //// create account id for this ware_house item
                                        ///prepare data for make accounts source
                                        $_REQUEST['icon'] = "";
                                        $_REQUEST['name'] = $estimate_account_name;
                                        $_REQUEST['transaction_type'] = "";
                                        $_REQUEST['comment'] = "";
                                        $_REQUEST['parent_id'] = $stock_account_category_id;
                                        $_REQUEST['advance_type'] = "customer_vendor_item";
                                        $_REQUEST['accounts_category'] = $account_map_info['accounts_category'];
                                        $_REQUEST['dependency'] = $ware_house_item_id;
                                        $save_account_source = $this->add_map_source("account");
                                        if ($save_account_source['status']){
                                            $stock_columns = "user_id,item_id,user_item_id,stock,time,active";
                                            $stock_values = ":user_id,:item_id,:user_item_id,:stock,:time,:active";
                                            $stock_data = array(
                                                ":item_id" => $item_id,
                                                ":user_id" => $ware_house_id,
                                                ":user_item_id" => $ware_house_item_id,
                                                ":stock" => 0,
                                                ":time" => $common->custom_time(),
                                                ":active" => 1
                                            );
                                            try {
                                                $send_stock = $common->creator("customer_vendor_items", $stock_columns, $stock_values, $stock_data);
                                                if (!$send_stock) {
                                                    $return_object['errors'][] = "Stock data save failed";
                                                }
                                            } catch (Exception $exception) {
                                                $return_object['errors'][] = $exception->getMessage();
                                            }

                                        }
                                        else{
                                            $return_object = $common->merge_return_objects($return_object,$save_account_source);
                                        }

                                    }
                                } catch (Exception $exception) {
                                    $return_object['errors'][] = "id maker last update assign fail for " . $exception->getMessage();
                                }

                            }


                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }


                    }

                    if (!$common->error_in_object($return_object)){

                        $account_info = $this->retriever->map_source_by_dependency($data[':user_item_id']);
                        if ($account_info){
                            //// record for item increment / opening stock
                            $increments_columns = "user_id,item_id,user_item_id,amount,unit_id,flat_amount,date,time,active,price";
                            $increments_values = ":user_id,:item_id,:user_item_id,:amount,:unit_id,:flat_amount,:date,:time,:active,:price";

                            try{
                                $send_increment_data = $common->creator("customer_vendor_item_increments",$increments_columns,$increments_values,$data);
                                if (!$send_increment_data){
                                    $return_object['errors'][] = "Increment data save failed";
                                }
                                else{
                                    // create a document id
                                    try{
                                        $user_item_id = $data[':user_item_id'];
                                        $document_info = $common->document_creator("customer_vendor_item","customer_vendor_stock_increment");
                                        if ($document_info){
                                            $document_id = $document_info['document_id'];
                                            $document_row_id = $document_info["row_id"];
//                                            $document_base_stocks_create_list = array(
//                                                array(
//                                                    "ware_house_id" => $ware_house_id,
//                                                    "items" => array(
//                                                        array(
//                                                            "quantity" => $amount_as_flat,
//                                                            "rate" => $common->flat_price($amount,$price,$amount_as_flat),
//                                                            "item_id" => $item_id,
//                                                            "document_row_id" => $document_row_id,
//                                                        )
//                                                    )
//                                                )
//                                            );
//                                            $document_base_stock_creator = new multiple_ware_housees_document_base_stock_creator($document_base_stocks_create_list,$common->connection);
//                                            $create_document_base_stocks = $document_base_stock_creator->action();
//                                            if (!$create_document_base_stocks){
//                                                $return_object['errors'] = $document_base_stock_creator->errors;
//                                                $return_object['errors'][] = "Document base stock create failed";
//
//                                            }

                                            $account_model = array(
                                                "document_type" => "customer_vendor_item",
                                                "document_id" => $document_id,
                                                "source" => array(
                                                    array(
                                                        "name" => "stock_increment",
                                                        "amount" => $amount_as_flat,
                                                        "source_id" => "",
                                                        "advance_source" => $user_item_id,
                                                        "account_id" => $account_info['id'],
                                                    ),
                                                    array(
                                                        "name" => "amount",
                                                        "amount" => $total_amount,
                                                        "source_id" => "",
                                                        "advance_source" => $user_item_id,
                                                        "account_id" => $account_info['id'],
                                                    ),

                                                )
                                            );
                                            //// record accounts data
                                            try{
                                                $status = $common->account_manager($account_model);
                                                if (!$status){
                                                    $return_object['errors'][] = "Accounts not adjust";
                                                }
                                                else{
                                                    $software_info = $this->retriever->settings_by_controller();
                                                    if ($software_info['offline']['active']) {
                                                        $ware_house_item_info = $common->retriever("ware_house_items","*,1 as online_sync","where item_id = :item_id and ware_house_id = :ware_house_id",array(
                                                            ":item_id" => $item_id,
                                                            ":ware_house_id" => $common->logged_ware_house_id(),
                                                        ));
                                                        $ware_house_item_offline_format = $common->number_provider_of_query_data(array($ware_house_item_info));
                                                        $return_object['offline_ware_house_item_info'] = $ware_house_item_offline_format[0];
                                                    }

                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }

                                        }
                                        else{
                                            $return_object['errors'][] = "Document create fail";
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
                            $return_object['errors'][] = "Account info not found";
                        }


                    }


                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function import_items(){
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
            $validation = $this->validator->import_items_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $file_name = $_FILES['file']['tmp_name'];
                if ( $xlsx = SimpleXLSX::parse($file_name) ) {
                    $rows = $xlsx->rows();
                    if ($rows){
                        // first row as columns names
                        $first_row = $rows[0];
                        $columns = array_flip($first_row);

                        // delete first row
                        unset($rows[0]);

                        $item_entries = array();
                        // get item info by column name
                        $i = 0;
                        $time = $common->custom_time();
                        $items_arranged_data = array();
                        $item_names = array();
                        $item_codes = array();
                        $item_alternate_names = array();
                        $item_barcodes = array();
                        $item_categories = array();
                        $item_groups = array();
                        $item_brands = array();

                        /// vat accounts adjustment
                        $item_tax_additional_names = array();
                        foreach ($rows as $row){
                            $sl = $i+1;
                            $row_name = $row[$columns['name']];
                            $row_category = $row[$columns['category']];
                            $category = "Uncategoriezed";
                            if ($row_category){
                                $category = $row_category;
                            }
                            $row_vat = $row[$columns['vat']];
                            $vat_amount_info = $common->flat_percent_amount_info($row_vat);
                            $vat_type = $vat_amount_info['type'];
                            $vat = $vat_amount_info['amount'];
                            $vat_error = $vat_amount_info['error'];
                            if ($vat_error){
                                $return_object['messages'][] = $vat_error ." in $sl no. row of vat";
                            }


                            $row_selling_price = $row[$columns['selling_price']];
                            $row_purchase_price = $row[$columns['purchase_price']];
                            $row_offer_price = $row[$columns['offer_price']];

                            $row_unit = $row[$columns['unit']];
                            $unit = "Pcs";
                            if ($row_unit){
                                $unit = $row_unit;
                            }
                            $row_code = $row[$columns['code']];
                            $row_barcode = $row[$columns['barcode']];
                            $row_sale_labor_cost = $row[$columns['sale_labor_cost']];
                            $sale_labor_cost_amount_info = $common->flat_percent_amount_info($row_sale_labor_cost);
                            $sale_labor_cost_type = $sale_labor_cost_amount_info['type'];
                            $sale_labor_cost = $sale_labor_cost_amount_info['amount'];
                            $sale_labor_cost_error = $sale_labor_cost_amount_info['error'];
                            if ($sale_labor_cost_error){
                                $return_object['messages'][] = $sale_labor_cost_error ." in $sl no. row of sale labor cost";
                            }

                            $row_purchase_labor_cost = $row[$columns['purchase_labor_cost']];
                            $purchase_labor_cost_amount_info = $common->flat_percent_amount_info($row_purchase_labor_cost);
                            $purchase_labor_cost_type = $purchase_labor_cost_amount_info['type'];
                            $purchase_labor_cost = $purchase_labor_cost_amount_info['amount'];
                            $purchase_labor_cost_error = $purchase_labor_cost_amount_info['error'];
                            if ($purchase_labor_cost_error){
                                $return_object['messages'][] = $purchase_labor_cost_error ." in $sl no. row of purchase labor cost";
                            }

                            $row_sale_commission = $row[$columns['sale_commission']];
                            $sale_commission_amount_info = $common->flat_percent_amount_info($row_sale_commission);
                            $sale_commission_type = $sale_commission_amount_info['type'];
                            $sale_commission = $sale_commission_amount_info['amount'];
                            $sale_commission_error = $sale_commission_amount_info['error'];
                            if ($sale_commission_error){
                                $return_object['messages'][] = $sale_commission_error ." in $sl no. row of sale commission";
                            }

                            $row_purchase_commission = $row[$columns['purchase_commission']];
                            $purchase_commission_amount_info = $common->flat_percent_amount_info($row_purchase_commission);
                            $purchase_commission_type = $purchase_commission_amount_info['type'];
                            $purchase_commission = $purchase_commission_amount_info['amount'];
                            $purchase_commission_error = $purchase_commission_amount_info['error'];
                            if ($purchase_commission_error){
                                $return_object['messages'][] = $purchase_commission_error ." in $sl no. row of purchase commission";
                            }

                            $row_notification_switch = $row[$columns['notification_switch']];
                            $row_notification_amount = $row[$columns['notification_amount']];
                            $row_active = $row[$columns['active']];
//                            $row_opening_balance = $row[$columns['opening_balance']];
                            $row_opening_balance = 0;
                            $row_in_sale = $row[$columns['in_sale']];
                            $row_in_purchase = $row[$columns['in_sale']];
                            $row_first_in_first_out = $row[$columns['first_in_first_out']];
                            $row_average_price_day = $row[$columns['average_price_day']];
                            $row_model_number = $row[$columns['model_number']];
                            $row_alternate_name = $row[$columns['alternate_name']];
                            $row_brand = $row[$columns['brand']];
                            $row_group = $row[$columns['group']];
                            $row_bangla_item_name = $row[$columns['bangla_item_name']];

                            if ($common->bangla_switch()){
                                $row_purchase_price = $common->number_conversion($row_purchase_price,"b2e");
                                $row_selling_price = $common->number_conversion($row_selling_price,"b2e");
                                $row_offer_price = $common->number_conversion($row_offer_price,"b2e");
                                $row_notification_switch = $common->number_conversion($row_notification_switch,"b2e");
                                $row_notification_amount = $common->number_conversion($row_notification_amount,"b2e");
                                $row_active = $common->number_conversion($row_active,"b2e");
                                $row_opening_balance = $common->number_conversion($row_opening_balance,"b2e");

                            }
                            $selling_price = $common->amount($row_selling_price);
                            $purchase_price = $common->amount($row_purchase_price);
                            $offer_price = $common->amount($row_offer_price);
                            $notification_switch = 0;
                            if ($row_notification_switch){
                                $notification_switch = 1;
                            }

                            $notification_amount = 0;
                            if ($row_notification_amount){
                                $notification_amount = $row_notification_amount;
                            }

                            $active = 0;
                            if ($row_active){
                                $active = 1;
                            }
                            $opening_balance = 0;
                            if ($row_opening_balance){
                                $opening_balance = $row_opening_balance;
                            }
                            $vat_additional_name = $vat;
                            if ($vat_type == "percent"){
                                $vat_additional_name .= "%";
                            }
                            $item_tax_additional_names[] = $vat_additional_name;

                            $items_arranged_data[] = array(
                                "name" => $row_name,
                                "category" => $category,
                                "vat_amount" => $vat,
                                "vat_type" => $vat_type,
                                "selling_price" => $selling_price,
                                "purchase_price" => $purchase_price,
                                "offer_price" => $offer_price,
                                "unit" => $unit,
                                "code" => $row_code,
                                "barcode" => $row_barcode,
                                "sale_labor_cost_amount" => $sale_labor_cost,
                                "sale_labor_cost_type" => $sale_labor_cost_type,
                                "purchase_labor_cost_amount" => $purchase_labor_cost,
                                "purchase_labor_cost_type" => $purchase_labor_cost_type,
                                "sale_commission_amount" => $sale_commission,
                                "sale_commission_type" => $sale_commission_type,
                                "purchase_commission_amount" => $purchase_commission,
                                "purchase_commission_type" => $purchase_commission_type,
                                "notification_switch" => $notification_switch,
                                "notification_amount" => $notification_amount,
                                "active" => $active,
                                "in_sale" => $row_in_sale,
                                "in_purchase" => $row_in_purchase,
                                "first_in_first_out" => $row_first_in_first_out,
                                "average_price_day" => $row_average_price_day,
                                "alternate_name" => $row_alternate_name,
                                "model_number" => $row_model_number,
                                "brand" => $row_brand,
                                "group" => $row_group,
                                "bangla_item_name" => $row_bangla_item_name,
                            );
                            if ($row_name){
                                $item_names[] = $row_name;
                            }
                            if ($row_code){
                                $item_codes[] = $row_code;
                            }
                            if ($row_barcode){
                                $item_barcodes[] = $row_barcode;
                            }
                            if ($row_category){
                                $item_categories[] = $row_category;
                            }
                            if ($row_category){
                                $item_categories[] = $row_category;
                            }
                            if ($row_brand){
                                $item_brands[] = $row_brand;
                            }
                            if ($row_group){
                                $item_groups[] = $row_group;
                            }
                            if ($row_alternate_name){
                                $item_alternate_names[] = $row_alternate_name;
                            }





                            $i++;

                        }
//                        $return_object['arranged_data'] = $items_arranged_data;
                        // check duplicate codes and barcodes
                        $count_values_of_codes = array_count_values($item_codes);
                        $count_values_of_names = array_count_values($item_names);
                        $count_values_of_barcodes = array_count_values($item_barcodes);
                        $count_values_of_alternate_names = array_count_values($item_alternate_names);
                        $item_name_join_list = array();
                        $item_code_join_list = array();
                        $item_barcode_join_list = array();
                        $item_category_join_list = array();
//                        foreach($count_values_of_codes as $code => $count){
//                            if ($count > 1){
//                                $return_object['messages'][] = "Duplicate item code ($code) with $count time";
//                            }
//                            $item_code_join_list[] = "'".$code."'";
//                        }
//                        foreach($count_values_of_names as $name => $count){
//                            if ($count > 1){
//                                $return_object['messages'][] = "Duplicate item name ($name) with $count time";
//                            }
//                            $item_name_join_list[] = "'".$name."'";
//                        }
                        foreach($count_values_of_alternate_names as $name => $count){
                            if ($count > 1){
                                $return_object['messages'][] = "Duplicate alternate name ($name) with $count time";
                            }
                        }


//                        foreach($count_values_of_barcodes as $code => $count){
//                            if ($count > 1){
//                                $return_object['messages'][] = "Duplicate item barcode ($code) with $count time";
//                            }
//                            $item_barcode_join_list[] = "'".$code."'";
//                        }
//
                        foreach($item_categories as $category){
                            $item_category_join_list[] = "'".$category."'";
                        }
                        $sale_tax_account_id = $this->retriever->sales_taxes_category_id();
                        if (!$sale_tax_account_id){
                            $return_object['errors'][] = "Sales taxes accounts category undefined";
                        }
                        $accounts_map_info = $common->session_accounts_map_info();
                        $accounts_category = $accounts_map_info['accounts_category'];
                        if (!$accounts_category){
                            $return_object['errors'][] = "Accounts category undefined";
                        }
                        $join_tax_additional_names = $common->sql_in_maker($item_tax_additional_names);
                        $sales_taxes_accounts = $common->retriever("map_sources","id,additional_name","where additional_name in($join_tax_additional_names) and active != :active",array(
                            ":active" => 2
                        ),true);
                        $unassigned_tax_additional_names = array();

                        foreach ($item_tax_additional_names as $additional_name){
                            $filter = $common->filter_in_array($sales_taxes_accounts,array(
                                "additional_name" => $additional_name
                            ),false);
                            if (!$filter){
                                $unassigned_tax_additional_names[] = $additional_name;
                            }
                        }
                        /// create unassigned additional name wise map source
                        $tax_accounts_map_source_entries = array();
                        $unassigned_tax_additional_names = array_unique($unassigned_tax_additional_names);
                        foreach ($unassigned_tax_additional_names as $additional_name){
                            $tax_accounts_map_source_entries[] = array(
                                ":name" => $additional_name." vat",
                                ":parent_id" => $sale_tax_account_id,
                                ":active" => 1,
                                ":time" => $time,
                                ":source_icon" => '<i class="material-icons">play_arrow</i>',
                                ":source_type" => 'account',
                                ":advance_type" => 'out',
                                ":category_id" => $accounts_category,
                                ":additional_name" => $additional_name,
                            );
                        }
                        if ($tax_accounts_map_source_entries){
                            try {

                                $columns = "name,parent_id,active,time,source_icon,source_type,advance_type,category_id,additional_name";
                                $values = ":name,:parent_id,:active,:time,:source_icon,:source_type,:advance_type,:category_id,:additional_name";
                                $send_new_tax_accounts = $common->creator("map_sources",$columns,$values,$tax_accounts_map_source_entries,true);
                                if (!$send_new_tax_accounts){
                                    $return_object['errors'][] = "New tax accounts not send";
                                }
                                else{
                                    $sales_taxes_accounts = $common->retriever("map_sources","id,additional_name","where additional_name in($join_tax_additional_names) and active != :active",array(
                                        ":active" => 2
                                    ),true);
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }


                        /// check item code, barcode name existence
                        if (!$common->error_in_object($return_object)){
                            // existence of item codes
                            $item_codes_join = join(",",$item_code_join_list);
                            $item_code_exist_sql = "where code in ($item_codes_join) and active!=:active";
                            $item_code_exist_sql_data = array(
                                ":active" => 2
                            );
                            $item_code_exist_columns = "code";
                            $item_code_existences = $common->retriever("items",$item_code_exist_columns,$item_code_exist_sql,$item_code_exist_sql_data,true);
                            foreach($item_code_existences as $item){
                                $code = $item['code'];
                                $return_object['messages'][] = "This item code ($code) already exist";
                            }

                            // existence of item barcodes
                            $item_barcodes_join = join(",",$item_barcode_join_list);
                            $item_barcode_exist_sql = "where barcode in ($item_barcodes_join) and active!=:active";
                            $item_barcode_exist_sql_data = array(
                                ":active" => 2
                            );
                            $item_barcode_exist_columns = "barcode";
                            $item_barcode_existences = $common->retriever("items",$item_barcode_exist_columns,$item_barcode_exist_sql,$item_barcode_exist_sql_data,true);
                            foreach($item_barcode_existences as $item){
                                $barcode = $item['barcode'];
                                $return_object['messages'][] = "This item barcode ($barcode) already exist";
                            }
                            // existence of item names
                            $item_names_join = join(",",$item_name_join_list);
                            $item_name_exist_sql = "where name in ($item_names_join) and active!=:active";
                            $item_name_exist_sql_data = array(
                                ":active" => 2
                            );
                            $item_name_exist_columns = "name";
                            $item_name_existences = $common->retriever("items",$item_name_exist_columns,$item_name_exist_sql,$item_name_exist_sql_data,true);
//                            foreach($item_name_existences as $item){
//                                $name = $item['name'];
//                                $return_object['messages'][] = "This item name ($name) already exist";
//                            }

                            // existence of item categories
                            $categories_join = join(",",$item_category_join_list);
                            $categories_exist_sql = "where name in ($categories_join) and active!=:active";
                            $categories_exist_sql_data = array(
                                ":active" => 2
                            );
                            $categories_exist_columns = "name,id,parent_id";
                            $categories_existences = $common->retriever("categories",$categories_exist_columns,$categories_exist_sql,$categories_exist_sql_data,true);
                            // add empty category info
                            $categories_existences[] = array(
                                "name" => "Uncategoriezed",
                                "id" => 0,
                                "parent_id" => 0
                            );

                            /// item category new entries
                            $item_category_entries = array();
                            foreach ($item_categories as $category){
                                $category_filter_keys = array(
                                    "name" => $category
                                );
                                $filter_category = $common->filter_in_array($categories_existences,$category_filter_keys,false);
                                if (!$filter_category){
                                    // ensure the category is also not available new entry
                                    $new_entry_filter_keys = array(
                                        ":name" => $category
                                    );
                                    $new_entry_filter = $common->filter_in_array($item_category_entries,$new_entry_filter_keys,false,false,false,true);
                                    if (!$new_entry_filter){
                                        $item_category_entries[] = array(
                                            ":name" => $category,
                                            ":parent_id" => 0,
                                            ":time" => $time,
                                            ":active" => 1

                                        );
                                    }

                                }
                            }
                            // save item categories new entry
                            if ($item_category_entries){
                                $item_category_entries = array_unique($item_category_entries,SORT_REGULAR);
                                $save_new_categories_columns = "name,parent_id,time,active";
                                $save_new_categories_values = ":name,:parent_id,:time,:active";
                                try{
                                    $save_categories = $common->creator("categories",$save_new_categories_columns,$save_new_categories_values,$item_category_entries,true);
                                    if (!$save_categories){
                                        $return_object['errors'][] = "New category not saved";
                                    }
                                    else{
                                        // re render existences categories for update categories
                                        $categories_existences = $common->retriever("categories",$categories_exist_columns,$categories_exist_sql,$categories_exist_sql_data,true);
                                        // add empty category info
                                        $categories_existences[] = array(
                                            "name" => "Uncategoriezed",
                                            "id" => 0,
                                            "parent_id" => 0
                                        );
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }

                            $join_tag_types = $common->sql_in_maker(array("item_group","item_brand"));
                            $brands_and_groups = $common->retriever("tags","*","where type in($join_tag_types) and active != :active",array(
                                ":active" => 2
                            ),true);
                            $new_tag_entries = array();
                            foreach ($item_brands as $brand){
                                $filter = $common->filter_in_array($brands_and_groups,array(
                                    "tag" => $brand
                                ),false,false,false,true);
                                if (!$filter){
                                    $new_tag_entries[] = array(
                                        ":tag" => $brand,
                                        ":type" => "item_brand",
                                        ":time" => $time,
                                        ":active" => 1
                                    );
                                }
                            }
                            foreach ($item_groups as $group){
                                $filter = $common->filter_in_array($brands_and_groups,array(
                                    "tag" => $group
                                ),false,false,false,true);
                                if (!$filter){
                                    $new_tag_entries[] = array(
                                        ":tag" => $group,
                                        ":type" => "item_group",
                                        ":time" => $time,
                                        ":active" => 1
                                    );
                                }
                            }

                            if ($new_tag_entries){
                                $new_tag_entries = array_unique($new_tag_entries,SORT_REGULAR);
                                $save_new_tags_columns = "tag,type,time,active";
                                $save_new_tags_values = ":tag,:type,:time,:active";
                                try{
                                    $save_tags = $common->creator("tags",$save_new_tags_columns,$save_new_tags_values,$new_tag_entries,true);
                                    if (!$save_tags){
                                        $return_object['errors'][] = "New tags not saved";
                                    }
                                    else{
                                        // re render existences tags for update tags
                                        $brands_and_groups = $common->retriever("tags","*","where type in($join_tag_types) and active != :active",array(
                                            ":active" => 2
                                        ),true);
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }


                            if (!$common->error_in_object($return_object)){
                                /// make item_id and unit entries
                                $user_cookies = $common->user_cookies_data();
                                $user_row_id = $user_cookies['logged_user_row_id'];
                                $device = $user_cookies['device'];
                                $id_type = "item";
                                $option = "user_id";
                                $last_amount_of_item_id = $common->get_last_amount($id_type,$option,$user_row_id,$device);
                                $j = 0;
                                $item_unit_entries = array();
                                $item_ids_for_join = array();
                                foreach ($items_arranged_data as $item){
                                    $sl = $j+1;
                                    $name = $item['name'];
                                    $unit = $item['unit'];
                                    try{
                                        $id_maker = new id_maker($id_type,$user_row_id,$device,"",$last_amount_of_item_id,$common->connection);
                                        $item_id = $id_maker->generate_id;
                                        $items_arranged_data[$j]['item_id'] = $item_id;
                                        if ($item_id){
                                            $item_ids_for_join[] = "'".$item_id."'";
                                            $last_amount_of_item_id += 1;
                                            $item_unit_entries[] = array(
                                                ":item_id" => $item_id,
                                                ":unit_name" => $unit,
                                                ":unit_amount" => 1,
                                                ":time" => $time,
                                                ":active" => 1
                                            );

                                        }
                                        else{
                                            $return_object['errors'][] = "Item id empty" ." in $sl no. row of $name";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Id generate failed" ." in $sl no. row of $name for ".$exception->getMessage();

                                    }
                                    $j++;


                                }
                                if (!$common->error_in_object($return_object)){
                                    $save_units_columns = "item_id,unit_name,unit_amount,active,time";
                                    $save_units_values = ":item_id,:unit_name,:unit_amount,:active,:time";
                                    try{
                                        $save_units = $common->creator("item_units",$save_units_columns,$save_units_values,$item_unit_entries,true);
                                        if (!$save_units){
                                            $return_object['errors'][] = "New units save failed";
                                        }
                                        else{
                                            $join_item_ids = join(",",$item_ids_for_join);
                                            $units_sql = "where item_id in ($join_item_ids)";
                                            $units_sql_data = array();
                                            $units = $common->retriever("item_units","*",$units_sql,$units_sql_data,true);
                                            $k = 0;
                                            foreach ($items_arranged_data as $item){
                                                $sl = $k+1;
                                                $item_id = $item['item_id'];
                                                $name = $item['name'];
                                                $category_name = $item['category'];
                                                $category = 0;
                                                /// unit id for units
                                                $unit_filter_keys = array(
                                                    "item_id" => $item_id
                                                );
                                                $unit_filter = $common->filter_in_array($units,$unit_filter_keys,false);
                                                $default_unit_id = 0;
                                                $preview_unit_id = 0;

                                                if ($unit_filter){
                                                    $default_unit_id = $unit_filter['id'];
                                                    $preview_unit_id = $unit_filter['id'];
                                                }
                                                else{
                                                    $return_object['errors'][] = "Item unit not found" ." in $sl no. row of $name";
                                                }
                                                /// category for existence category
                                                $category_filter_keys = array(
                                                    "name" => $category_name
                                                );
                                                $category_filter = $common->filter_in_array($categories_existences,$category_filter_keys,false);
                                                if ($category_filter){
                                                    $category = $category_filter['id'];
                                                }
                                                else{
                                                    $return_object['errors'][] = "Item category not found" ." in $sl no. row of $name";
                                                }
                                                $tax_account_id = 0;
                                                $tax_additional_name = $item['vat_amount'];
                                                if ($item['vat_type'] == 'percent'){
                                                    $tax_additional_name .= "%";
                                                }
                                                $filter_tax_account = $common->filter_in_array($sales_taxes_accounts,array(
                                                    "additional_name" => $tax_additional_name
                                                ),false);
                                                if ($filter_tax_account){
                                                    $tax_account_id = $filter_tax_account['id'];
                                                }
                                                else{
                                                    $return_object['errors'][] = "Tax account not found of $tax_additional_name";
                                                }
                                                $average_price_day = $item['average_price_day'];
                                                $first_in_first_out = $item['first_in_first_out'];
                                                if (!$first_in_first_out and $average_price_day < 1){
                                                    $return_object['messages'][] = "Average day must be greater than 0 or switch on first in first out "." in $sl no. row of $name";
                                                }
                                                $model_number = $item['model_number'];
                                                $alternate_name = $item['alternate_name'];
                                                $brand = "";
                                                $brand_info = $common->filter_in_array($brands_and_groups,array(
                                                    "tag" => $item['brand']
                                                ),false);
                                                if ($brand_info){
                                                    $brand = $brand_info['id'];
                                                }

                                                $group = "";
                                                $group_info = $common->filter_in_array($brands_and_groups,array(
                                                    "tag" => $item['group']
                                                ),false);
                                                if ($group_info){
                                                    $group = $group_info['id'];
                                                }
                                                


                                                $item_entries[] = array(
                                                    ":item_id" => $item_id,
                                                    ":name" => $name,
                                                    ":code" => $item['code'],
                                                    ":category" => $category,
                                                    ":selling_price" => $item['selling_price'],
                                                    ":purchase_price" => $item['purchase_price'],
                                                    ":offer_price" => $item['offer_price'],
                                                    ":barcode" => $item['barcode'],
                                                    ":image" => $common->default_image("item"),
                                                    ":notification_switch" => $item['notification_switch'],
                                                    ":notification_amount" => $item['notification_amount'],
                                                    ":vat_type" => $item['vat_type'],
                                                    ":vat_amount" => $item['vat_amount'],
                                                    ":sale_labor_cost_type" => $item['sale_labor_cost_type'],
                                                    ":sale_labor_cost_amount" => $item['sale_labor_cost_amount'],
                                                    ":purchase_labor_cost_type" => $item['purchase_labor_cost_type'],
                                                    ":purchase_labor_cost_amount" => $item['purchase_labor_cost_amount'],
                                                    ":sale_commission_type" => $item['sale_commission_type'],
                                                    ":sale_commission_amount" => $item['sale_commission_amount'],
                                                    ":purchase_commission_type" => $item['purchase_commission_type'],
                                                    ":purchase_commission_amount" => $item['purchase_commission_amount'],
                                                    ":default_unit_id" => $default_unit_id,
                                                    ":preview_unit_id" => $preview_unit_id,
                                                    ":active" => $item['active'],
                                                    ":time" => $time,
                                                    ":tax_account_id" => $tax_account_id,
                                                    ":in_sale" => $item['in_sale'],
                                                    ":in_purchase" => $item['in_purchase'],
                                                    ":first_in_first_out" => $item['first_in_first_out'],
                                                    ":average_price_day" => $item['average_price_day'],
                                                    ":brand" => $brand,
                                                    ":group_id" => $group,
                                                    ":model_number" => $model_number,
                                                    ":alternate_name" => $alternate_name,
                                                    ":bangla_item_name" => $item['bangla_item_name'],

                                                );


                                                $k++;
                                            }

                                            $items_columns = "item_id,name,code,category,selling_price,purchase_price,offer_price,
                                            barcode,image,notification_switch,notification_amount,vat_type,vat_amount,
                                            sale_labor_cost_type,sale_labor_cost_amount,
                                            purchase_labor_cost_type,purchase_labor_cost_amount,
                                            sale_commission_type,sale_commission_amount,purchase_commission_type,
                                            purchase_commission_amount,active,time,default_unit_id,preview_unit_id,tax_account_id,
                                            for_sale,for_purchase,first_in_first_out,average_price_day,brand,group_id,alternate_name,model_number,
                                            bangla_item_name";

                                            $items_values = ":item_id,:name,:code,:category,:selling_price,:purchase_price,:offer_price,
                                            :barcode,:image,:notification_switch,:notification_amount,:vat_type,:vat_amount,
                                            :sale_labor_cost_type,:sale_labor_cost_amount,
                                            :purchase_labor_cost_type,:purchase_labor_cost_amount,
                                            :sale_commission_type,:sale_commission_amount,:purchase_commission_type,
                                            :purchase_commission_amount,:active,:time,:default_unit_id,:preview_unit_id,:tax_account_id,
                                            :in_sale,:in_purchase,:first_in_first_out,:average_price_day,:brand,:group_id,:alternate_name,:model_number,
                                            :bangla_item_name";

                                            if (!$common->error_in_object($return_object)){
                                                //update last update of item id counting
                                                try{
                                                    $update_last_udpate = $common->change_last_update($id_type,$last_amount_of_item_id,$option,false,$user_row_id,$device);
                                                    if ($update_last_udpate){
                                                        /// items data save
                                                        try{
                                                            $save_items = $common->creator("items",$items_columns,$items_values,$item_entries,true);
                                                            if ($save_items){
                                                                $return_object['status'] = 1;
                                                            }
                                                            else{
                                                                $return_object['errors'][] = "Items data save failed";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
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
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }


                        }
                        else{
                            return $return_object;
                        }

                    }
                    else{
                        $return_object['messages'][] = "Empty file";
                    }
                } else {
                    $return_object['errors'][] = SimpleXLSX::parseError();
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function import_customers(){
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
            $validation = $this->validator->import_items_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $file_name = $_FILES['file']['tmp_name'];
                if ( $xlsx = SimpleXLSX::parse($file_name) ) {
                    $rows = $xlsx->rows();
                    if ($rows){
                        // first row as columns names
                        $first_row = $rows[0];
                        $columns = array_flip($first_row);

                        // delete first row
                        unset($rows[0]);

                        $user_entries = array();
                        // get user info by column name
                        $i = 0;
                        $time = $common->custom_time();
                        $users_arranged_data = array();
                        $user_company_names = array();
                        $user_areas = array();
                        $sales_persons = array();

                        foreach ($rows as $row){
                            $row_name = $row[$columns['contact_person']];
                            $row_company_name = $row[$columns['company_name']];
                            $row_bangla_company_name = $row[$columns['bangla_company_name']];
                            $row_address = $row[$columns['address']];
                            $row_mobile = $row[$columns['mobile']];
                            $row_second_contact = $row[$columns['second_contact']];
                            $row_sales_person = $row[$columns['sales_person']];
                            $row_area = $row[$columns['location']];
                            $row_english_address = $row[$columns['english_address']];
                            if ($row_area){
                                $user_areas[] = $row_area;
                            }
                            if ($row_sales_person){
                                $sales_persons[] = $row_sales_person;
                            }
                            $user_company_names[] = $row_company_name;

                            $users_arranged_data[] = array(
                                "name" => $row_name,
                                "company_name" => $row_company_name,
                                "bangla_company_name" => $row_bangla_company_name,
                                "address" => $row_address,
                                "second_contact" => $row_second_contact,
                                "sales_person" => $row_sales_person,
                                "area" => $row_area,
                                "mobile" => $row_mobile,
                                "english_address" => $row_english_address,

                            );

                        }
//                        $return_object['arranged_data'] = $users_arranged_data;
                        // check duplicate
                        $count_values_of_company_name = array_count_values($user_company_names);
                        $duplicate_company_assigned_sl = array();
                        $duplicate_names = array();

                        foreach($count_values_of_company_name as $company_name => $count){
                            $duplicate_names[] = $company_name;
                            if ($count > 1){
//                                $return_object['messages'][] = "Duplicate company name ($company_name) with $count time";
                            }
                        }
                        $join_duplicate_names = $common->sql_in_maker($duplicate_names);
                        $duplicate_name_counts = $common->retriever("customer_vendors","company_name","where company_name in($join_duplicate_names)",array(),true);


                        /// check existence
                        if (!$common->error_in_object($return_object)){

                            $join_tag_types = $common->sql_in_maker(array("customer_vendor_area"));
                            $areas = $common->retriever("tags","*","where type in($join_tag_types) and active != :active",array(
                                ":active" => 2
                            ),true);
                            $new_tag_entries = array();
                            foreach ($user_areas as $area){
                                $filter = $common->filter_in_array($areas,array(
                                    "tag" => $area
                                ),false,false,false,true);
                                if (!$filter){
                                    $new_tag_entries[] = array(
                                        ":tag" => $area,
                                        ":type" => "customer_vendor_area",
                                        ":time" => $time,
                                        ":active" => 1
                                    );
                                }
                            }

                            if ($new_tag_entries){
                                $new_tag_entries = array_unique($new_tag_entries,SORT_REGULAR);
                                $save_new_tags_columns = "tag,type,time,active";
                                $save_new_tags_values = ":tag,:type,:time,:active";
                                try{
                                    $save_tags = $common->creator("tags",$save_new_tags_columns,$save_new_tags_values,$new_tag_entries,true);
                                    if (!$save_tags){
                                        $return_object['errors'][] = "New tags not saved";
                                    }
                                    else{
                                        // re render existences tags for update tags
                                        $areas = $common->retriever("tags","*","where type in($join_tag_types) and active != :active",array(
                                            ":active" => 2
                                        ),true);
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }

                            $join_sales_persons = $common->sql_in_maker($sales_persons);
                            $admin_type_digit = $common->id_type("admin");
                            $sales_persons_data = $common->retriever("controllers","controllers.name,controllers.user_id","where name in($join_sales_persons) and active != :active and user_id like :user_id",array(
                                ":active" => 2,
                                ":user_id" => $admin_type_digit."%",
                            ),true);


                            if (!$common->error_in_object($return_object)){
                                /// make user_id and unit entries
                                $user_cookies = $common->user_cookies_data();
                                $user_row_id = $user_cookies['logged_user_row_id'];
                                $device = $user_cookies['device'];
                                $id_type = "customer";
                                $option = "user_id";
                                $last_amount_of_user_id = $common->get_last_amount($id_type,$option,$user_row_id,$device);
                                $member_id_option = "member_id";
                                $last_amount_of_member_id = $common->get_last_amount($id_type,$member_id_option,$user_row_id,$device);


                                $user_unit_entries = array();
                                $user_ids = array();
                                $user_member_ids = array();
                                foreach ($users_arranged_data as $j => $user){
                                    $sl = $j + 1;
                                    $name = $user['name'];
                                    $company_name = $user['company_name'];
                                    $duplicate_number = $count_values_of_company_name[$company_name];
                                    $next_additional_sl = 0;
                                    if ($duplicate_number > 1){
                                        $filter_before_duplicate_names = $common->filter_in_array($duplicate_name_counts,array(
                                            "company_name" => $company_name
                                        ));
                                        $before_duplicate_names = count($filter_before_duplicate_names);
                                        if (!isset($duplicate_company_assigned_sl[$company_name])){
                                            $duplicate_company_assigned_sl[$company_name] = 1;
                                            $next_additional_sl = $before_duplicate_names + 1;
                                        }
                                        else{
                                            $next_additional_sl = $duplicate_company_assigned_sl[$company_name] + $before_duplicate_names + 1;
                                            $duplicate_company_assigned_sl[$company_name] += 1;

                                        }

                                    }
                                    else{
                                        $filter_before_duplicate_names = $common->filter_in_array($duplicate_name_counts,array(
                                            "company_name" => $company_name
                                        ));
                                        $before_duplicate_names = count($filter_before_duplicate_names);
                                        if ($before_duplicate_names){
                                            $next_additional_sl = $before_duplicate_names + 1;
                                        }
                                    }

                                    $alternate_name = "";
                                    if ($next_additional_sl){
                                        $alternate_name = $company_name ."".$next_additional_sl;
                                    }
                                    $users_arranged_data[$j]['alternate_name'] = $alternate_name;

                                    try{
                                        $id_maker = new id_maker($id_type,$user_row_id,$device,"",$last_amount_of_user_id,$common->connection);
                                        $user_id = $id_maker->generate_id;
                                        $users_arranged_data[$j]['user_id'] = $user_id;
                                        if ($user_id){
                                            $user_ids[] = $user_id;
                                            $last_amount_of_user_id += 1;

                                        }
                                        else{
                                            $return_object['errors'][] = "user id empty" ." in $sl no. row of $name";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Id generate failed" ." in $sl no. row of $name for ".$exception->getMessage();

                                    }

                                    try{
                                        $member_id_maker = new member_id_maker($id_type,$user_row_id,$device,$last_amount_of_member_id,$common->connection);
                                        $member_id = $member_id_maker->generate_id;
                                        $users_arranged_data[$j]['member_id'] = $member_id;
                                        if ($member_id){
                                            $user_member_ids[] = $member_id;
                                            $last_amount_of_member_id += 1;

                                        }
                                        else{
                                            $return_object['errors'][] = "member id empty" ." in $sl no. row of $name";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Member id generate failed" ." in $sl no. row of $name for ".$exception->getMessage();

                                    }



                                }
                                if (!$common->error_in_object($return_object)){
                                    try{
                                        $join_user_ids = $common->sql_in_maker($user_ids);
                                        $k = 0;
                                        foreach ($users_arranged_data as $user){
                                            $sl = $k+1;
                                            $user_id = $user['user_id'];
                                            $name = $user['name'];
                                            $area = "";
                                            $area_info = $common->filter_in_array($areas,array(
                                                "tag" => $user['area']
                                            ),false,false,false,true);
                                            if ($area_info){
                                                $area = $area_info['id'];
                                            }

                                            $sales_person = "";
                                            $sales_person_info = $common->filter_in_array($sales_persons_data,array(
                                                "name" => $user['sales_person']
                                            ),false,false,false,true);
                                            if ($sales_person_info){
                                                $sales_person = $sales_person_info['user_id'];
                                            }


                                            $user_entries[] = array(
                                                ":user_id" => $user_id,
                                                ":member_id" => $user['member_id'],
                                                ":name" => $name,
                                                ":company_name" => $user['company_name'],
                                                ":bangla_company_name" => $user['bangla_company_name'],
                                                ":address" => $user['address'],
                                                ":english_address" => $user['english_address'],
                                                ":second_contact" => $user['second_contact'],
                                                ":mobile" => $user['mobile'],
                                                ":alternate_name" => $user['alternate_name'],
                                                ":area" => $area,
                                                ":sales_person" => $sales_person,
                                                ":active" => 1,
                                                ":time" => $time,
                                                ":image" => "static/app/assets/img/default/profile.png",

                                            );


                                            $k++;
                                        }

                                        $users_columns = "user_id,member_id,name,company_name,bangla_company_name,address_line_1,second_contact,mobile,area,sales_person,active,time,image,english_address,alternate_name";
                                        $users_values = ":user_id,:member_id,:name,:company_name,:bangla_company_name,:address,:second_contact,:mobile,:area,:sales_person,:active,:time,:image,:english_address,:alternate_name";

                                        if (!$common->error_in_object($return_object)){
                                            //update last update of user id counting
                                            try{
                                                $update_last_udpate = $common->change_last_update($id_type,$last_amount_of_user_id,$option,false,$user_row_id,$device);
                                                if ($update_last_udpate){
                                                    $update_last_udpate = $common->change_last_update($id_type,$last_amount_of_member_id,$member_id_option,false,$user_row_id,$device);
                                                    if ($update_last_udpate){
                                                        /// users data save
                                                        try{
                                                            $save_users = $common->creator("customer_vendors",$users_columns,$users_values,$user_entries,true);
                                                            if ($save_users){
                                                                $return_object['status'] = 1;
                                                            }
                                                            else{
                                                                $return_object['errors'][] = "users data save failed";
                                                            }
                                                        }catch (Exception $exception){
                                                            $return_object['errors'][] = $exception->getMessage();
                                                        }
                                                    }

                                                }
                                                else{
                                                    $return_object['errors'][] = "Last update failed of user create counting";
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }


                        }
                        else{
                            return $return_object;
                        }

                    }
                    else{
                        $return_object['messages'][] = "Empty file";
                    }
                } else {
                    $return_object['errors'][] = SimpleXLSX::parseError();
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }

        function add_dynamic_report(){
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
                        $stage_columns = "name,template,time,active";
                        $stage_values = ":name,:template,:time,:active";
                        $stage_sql_data = array(
                            ":name" => $report_name,
                            ":template" => json_encode($stage_data),
                            ":time" => $this->common->custom_time(),
                            ":active" => 1
                        );
                        try{
                            $send_stage_data = $this->common->creator("dynamic_report_templates",$stage_columns,$stage_values,$stage_sql_data);
                            if ($send_stage_data){
                                $row_id = $this->common->connection->lastInsertId();
                                $return_object['report_id'] = $row_id;
                                $return_object['status'] = 1;

                                /// record for activities this task
                                try{
                                    $record = $this->common->add_activities("add_dynamic_report",$row_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }
                            }
                            else{
                                $return_object['errors'][] = "Dynamic report data save failed";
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
        function add_courier_pricing_rule(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->courier_pricing_rule_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $rule_data = $validation['data'];
                $rule_items = $validation['rule_items'];
                if (!$rule_items){
                    $return_object['errors'][] = "Rule item empty";
                }
                else{
                    $stage_columns = "name,time,active";
                    $stage_values = ":name,:time,:active";
                    try{
                        $send_stage_data = $this->common->creator("courier_pricing_rules",$stage_columns,$stage_values,$rule_data);
                        if ($send_stage_data){
                            $row_id = $this->common->connection->lastInsertId();
                            $return_object['rule_id'] = $row_id;
                            $return_object['status'] = 1;

                            foreach ($rule_items as $index => $item){
                                $rule_items[$index][":rule_id"] = $row_id;
                            }
                            $columns = "rule_id,unit,rate,time,active";
                            $values = ":rule_id,:unit,:rate,:time,:active";
                            $send_stage_data = $this->common->creator("courier_pricing_rule_items", $columns, $values, $rule_items,true);
                            if (!$send_stage_data) {
                                $return_object['errors'][] = "Courier pricing rule items saved failed";
                            }

                                    /// record for activities this task
                            try{
                                $record = $this->common->add_activities("add_courier_pricing_rule",$row_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Dynamic report data save failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }

            return $return_object;

        }
        function add_courier(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->courier_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $rule_data = $validation['data'];
                $rule_items = $validation['items'];
                if (!$rule_items){
                    $return_object['errors'][] = "Area empty";
                }
                else{
                    $stage_columns = "name,time,active";
                    $stage_values = ":name,:time,:active";
                    try{
                        $send_stage_data = $this->common->creator("couriers",$stage_columns,$stage_values,$rule_data);
                        if ($send_stage_data){
                            $row_id = $this->common->connection->lastInsertId();
                            $return_object['courier_id'] = $row_id;
                            $return_object['status'] = 1;

                            foreach ($rule_items as $index => $item){
                                $rule_items[$index][":courier_id"] = $row_id;
                            }
                            $columns = "courier_id,area,rule,time,active";
                            $values = ":courier_id,:area,:rule,:time,:active";
                            $send_stage_data = $this->common->creator("courier_areas", $columns, $values, $rule_items,true);
                            if (!$send_stage_data) {
                                $return_object['errors'][] = "Areas saved failed";
                            }

                                    /// record for activities this task
                            try{
                                $record = $this->common->add_activities("add_courier",$row_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Courier data save failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }

            }

            return $return_object;

        }
        function add_product_section(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->product_section_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $rule_data = $validation['data'];
                $columns = "name,layout_type,block_per_line,time,active";
                $values = ":name,:layout_type,:block_per_line,:time,:active";
                try{
                    $send_stage_data = $this->common->creator("product_sections",$columns,$values,$rule_data);
                    if ($send_stage_data){
                        $row_id = $this->common->connection->lastInsertId();
                        $return_object['section_id'] = $row_id;
                        $return_object['status'] = 1;
                        /// update priority
                        $update = $this->common->modifier("product_sections","priority = :priority where id = :id",array(
                            ":priority" => $row_id,
                            ":id" => $row_id
                        ));

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_product_section",$row_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Product section data save failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function add_product_section_block(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->product_section_block_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $rule_data = $validation['data'];
                $columns = "name,block_type,image,description,section_id,link,time,active,additional,start_time,end_time";
                $values = ":name,:block_type,:image,:description,:section_id,:link,:time,:active,:additional,:start_time,:end_time";
                
                //upload  image
                $block_file_name = "";
                $upload_block_image = $this->common->image_uploader("image","section block",'item');
                if ($upload_block_image['status']){
                    $upload_data = $upload_block_image['upload_data'];
                    $block_file_name = $upload_data['file_path'];
                    $rule_data[':image'] = $block_file_name;
                }
                
                try{
                    $send_stage_data = $this->common->creator("product_section_blocks",$columns,$values,$rule_data);
                    if ($send_stage_data){
                        $row_id = $this->common->connection->lastInsertId();
                        $return_object['block_id'] = $row_id;
                        $return_object['status'] = 1;
                        /// update priority
                        $update = $this->common->modifier("product_section_blocks","priority = :priority where id = :id ",array(
                            ":priority" => $row_id,
                            ":id" => $row_id
                        ));

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_product_section_block",$row_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Product section block data save failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }
        function add_slider(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->slider_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $rule_data = $validation['data'];
                $columns = "name,location,time,active";
                $values = ":name,:location,:time,:active";
                try{
                    $send_stage_data = $this->common->creator("sliders",$columns,$values,$rule_data);
                    if ($send_stage_data){
                        $row_id = $this->common->connection->lastInsertId();
                        $return_object['slider_id'] = $row_id;
                        $return_object['status'] = 1;

                        //upload multiple image
                        $support_document_files = $this->common->multiple_image_uploader("image","slider");
                        if ($support_document_files['status']){
                            $upload_data = $support_document_files['upload_data'];
                            $support_images_entries = array();
                            $time = $this->common->custom_time();
                            foreach ($upload_data as $file_info){
                                $index = $file_info['index'];
                                $caption = $_REQUEST['caption'][$index];
                                $link = $_REQUEST['link'][$index];
                                $support_images_entries[] = array(
                                    ":support_id" => $row_id,
                                    ":caption" => $caption,
                                    ":link" => $link,
                                    ":time" => $time,
                                    ":active" => 1,
                                    ":image" => $file_info['file_path'],
                                );
                            }
                            try {
                                $columns = "slider_id,caption,link,image,active,time";
                                $values = ":support_id,:caption,:link,:image,:active,:time";
                                $save_images = $this->common->creator("slider_images",$columns,$values,$support_images_entries,true);
                                if (!$save_images){
                                    $return_object['errors'][] = "Support images data not send";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_slider",$row_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Slider data save failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }

            return $return_object;

        }

        function report_generate(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->report_generate_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                if (isset($validation['data'])){
                    $report_name = "";
                    $report_sql_data = $validation['data'];
                    /// get report name
                    $report_type = $report_sql_data[':report_type'];
                    $source = $report_sql_data[':source'];
                    $branch = $report_sql_data[':branch'];
                    $report_type_info = $this->retriever->initial_data->report_templates($report_type);
                    if (isset($report_type_info['name'])){
                        $report_name = $report_type_info['name'];
                    }
                    /// get source name
                    $table_name_with_join = "";
                    $source_sql = "";
                    $source_sql_data = array();
                    $source_columns = "";
                    if ($report_type == "sale" or $report_type == "bill" ){
                        $table_name_with_join = "customer_vendors";
                        $source_columns = "name";
                        $source_sql = "where user_id = :user_id";
                        $source_sql_data = array(
                            ":user_id" => $source
                        );
                    }


                    $source_info = $this->common->retriever($table_name_with_join,$source_columns,$source_sql,$source_sql_data);
                    if ($source_info){
                        $source_name = $source_info['name'];
                        $report_name .= " of $source_name";
                    }

                    if ($branch){
                        $branch_sql = "where branch_id = :branch_id";
                        $branch_sql_data = array(
                            ":branch_id" => $branch
                        );
                        $branch_columns = "name";
                        $branch_info = $this->common->retriever("branches",$branch_columns,$branch_sql,$branch_sql_data);
                        if ($branch_info){
                            $report_name .= " from ".$branch_info['name'];
                        }
                    }
                    else{
                        $report_name .= " from all branches";
                    }

                    $report_sql_data[":name"] = $report_name;
                    $report_columns = "name,report_template,report_type,start_date,end_date,source,branch,remarks,creator_id,time,active";
                    $report_values = ":name,:report_template,:report_type,:start_date,:end_date,:source,:branch,:remarks,:creator_id,:time,:active";

                    try{
                        $send_report_data = $this->common->creator("reports",$report_columns,$report_values,$report_sql_data);
                        if ($send_report_data){
                            $row_id = $this->common->connection->lastInsertId();
                            $return_object['report_id'] = $row_id;
                            $return_object['status'] = 1;

                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("generate_report",$row_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Report data save failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Report data empty";
                }
            }

            return $return_object;

        }
        function bank_cash_permission(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->bank_cash_permission_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                if (isset($validation['data'])){
                    $permission_data = $validation['data'];
                    $activity_name = "bank_cash_permission_on";
                    if (!$_REQUEST['status']){
                        $activity_name = "bank_cash_permission_off";
                    }
                    $bank_id = $_REQUEST['bank_id'];
                    if (!$_REQUEST['assign']){
                        $columns = "branch_id,bank_id,time,active";
                        $values = ":branch_id,:bank_id,:time,:active";

                        try{
                            $send_data = $this->common->creator("branch_bank_cashes",$columns,$values,$permission_data);
                            if ($send_data){
                                $return_object['status'] = 1;
                            }
                            else{
                                $return_object['errors'][] = "Report data save failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                    else{

                        $sql = "active = :active where branch_id=:branch_id and bank_id = :bank_id";

                        try{
                            $update = $this->common->modifier("branch_bank_cashes",$sql,$permission_data);
                            if ($update){
                                $return_object['status'] = 1;
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                    }

                    $software_info = $this->retriever->settings_by_controller();
                    if ($software_info['offline']['active']) {
                        //// get bank cash data for offline save
                        $common = $this->common;
                        $bank_info = $common->retriever("bank_cashes", "*,1 as online_sync", "where bank_id = :bank_id", array(
                            ":bank_id" => $bank_id
                        ));
                        $bank_info['active'] = $permission_data[':active'];
                        $bank_offline_format = $common->number_provider_of_query_data(array($bank_info));
                        $return_object['offline_bank_info'] = $bank_offline_format[0];
                    }
                    if ($return_object['status']){
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities($activity_name,$bank_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }

                }
                else{
                    $return_object['errors'][] = "Report data empty";
                }
            }

            return $return_object;

        }
        function referral_email(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->referral_email_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $software_info = $this->retriever->software_info();
                $from_info = array(
                    "email" => $software_info['email'],
                    "name" => $software_info['company_name']
                );
                $protocol = $common->site_protocol();
                $main_domain = $common->main_domain();
                $email = $_REQUEST['email'];
                $emails = explode(",",$email);
                $subject = $_REQUEST['subject'];
                $description = $_REQUEST['description'];
                $message = "";
                $file_name = "";
                $referral_link = $_REQUEST['referral_link'];
                $upload_nid = $common->image_uploader("image","referral_share_image");
                if ($upload_nid['status']){
                    $upload_data = $upload_nid['upload_data'];
                    $file_name = $upload_data['file_path'];
                }
                if (!$file_name){
                    if (isset($_REQUEST['before_file'])){
                        $file_name = $_REQUEST['before_file'];
                        if ($file_name == "static/app/assets/img/default/no-image.png"){
                            $file_name = "";
                        }
                    }

                }
                if ($file_name){
                    $file_name = $protocol."://".$main_domain."/".$file_name;
                }
                if ($file_name){
                    $message = "<div style='text-align: center'>";
                    $message .= "<a style='display: block' href='$referral_link'><img src='$file_name'></a> ";
                    $message .= "</div>";
                    $message .= $description;
                }


                foreach ($emails as $email){
                    $to_info = array(
                        "email" => $email,
                        "name" => ""
                    );
                    try{
                        $send_mail = $common->mail_sender($from_info,$to_info,$subject,$message);
                        if (!$send_mail){
                            $return_object['messages'][] = "Sorry failed to $email";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                /// record for activities this task
                try{
                    $record = $this->common->add_activities("referral_link_share","");
                    if (!$record){
                        $return_object['errors'][] = "Activity record failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }

            return $return_object;

        }
        function document_mail_send(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->document_mail_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_id = $_REQUEST['document_id'];
                $document_type_option = $_REQUEST['document_type_option'];
                $document_type = $_REQUEST['document_type'];
                $template_type = $_REQUEST['template_type'];
                $template = $_REQUEST['template'];
                $software_info = $this->retriever->software_info();
                $from_info = array(
                    "email" => $software_info['email'],
                    "name" => $software_info['company_name']
                );
                $to_info = array(
                    "email" => $_REQUEST['email'],
                    "name" => ""
                );
                $document_info = $this->retriever->get_document($document_id,$document_type_option,$document_type);
                if (!$document_info){
                    $return_object['errors'][] = "Document info not found";
                }

                $template_maker = new Mustache_Engine(array(
                    'escape' => function($value) {
                        return $value;
                    }
                ));

                $company_logo = $software_info['logo'];
                $company_name = $software_info['company_name'];
                $currency = $software_info['currency'];
                $protocol = $common->site_protocol();
                $main_domain = $common->main_domain();
                $img_src = $protocol."://".$main_domain."/".$company_logo;
                $company_logo = "<img width='150px' src='$img_src' alt='$company_name logo'>";
                $sub_domain = $common->sub_domain();

                $preview_link = $protocol."://";
                if ($sub_domain){
                    $preview_link .= $sub_domain.".";
                }
                $preview_link .= $main_domain."/".$document_type."/".$document_type_option."/".$document_id."/1";
                $document_preview_link = "<a href='$preview_link'> Preview link</a>";
                $due_amount = $common->due_amount($document_info);
                $document_info['document_preview_link'] = $document_preview_link;
                $document_info['company_name'] = $company_name;
                $document_info['company_logo'] = $company_logo;
                $document_info['due_amount'] = $due_amount." ".$currency;
                $document_info['total_amount'] = $document_info['total_amount']." ".$currency;

                $subject = $common->readable_text($template_type);
                $message = $template_maker->render($template,$document_info);
                try{
                    $send_mail = $common->mail_sender($from_info,$to_info,$subject,$message);
                    if (!$send_mail){
                        $return_object['errors'][] = "Document mail send fail";
                    }
                    else{
                        $return_object['status'] = 1;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


                /// record for activities this task
                try{
                    $record = $this->common->add_activities("document_mail_send",$document_id);
                    if (!$record){
                        $return_object['errors'][] = "Activity record failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                }

            }

            return $return_object;

        }
        function activate_branch($branch_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if ($branch_id){
                $sql = "where branch_id=:branch_id and active=:active";
                $sql_data = array(
                    ":branch_id" => $branch_id,
                    ":active" => 1
                );
                $branch_info = $this->common->retriever("branches","branch_id",$sql,$sql_data);
                if ($branch_info){
//                    $_SESSION['logged_branch_id'] = $branch_id;
//                    $return_object['activate_data'] = $this->retriever->branch_info($branch_id);
                    $return_object['status'] = 1;

                    // change last update of branch
                    try{

                        $update = $this->common->change_last_update("activate_branch",$branch_id,$this->common->logged_user_id());
                        if (!$update){
                            $return_object['errors'][] = "Last activate branch update failed";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Invalid branch id for activate";
                }

            }
            else{
                $return_object['errors'][] = "Activate branch id undefined";
            }

            return $return_object;
        }
        function add_feature(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->feature_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                //upload feature image
                $upload_feature_image = $common->image_uploader("image","feature");
                if ($upload_feature_image['status']){
                    $upload_data = $upload_feature_image['upload_data'];
                    $feature_image = $upload_data['file_path'];
                    $data[':image'] = $feature_image;
                }
                try{
                    $columns = "heading,description,image,active,time";
                    $values = ":heading,:description,:image,:active,:time";
                    $send = $common->creator("features",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $feature_id = $this->common->connection->lastInsertId();
                        $return_object['data'] = array(
                            "id" => $feature_id,
                            "image" => $data[':image'],
                            "heading" => $data[':heading'],
                            "description" => $data[':description'],
                            "time" => $data[':time'],
                        );
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_new_feature",$feature_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "New feature data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }
        function add_price_plan(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->price_plan_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];

                try{
                    $columns = "name,rate,renewal,features,button_name,button_link,active,time";
                    $values = ":name,:rate,:renewal,:features,:button_name,:button_link,:active,:time";
                    $send = $common->creator("price_plans",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $price_plan_id = $this->common->connection->lastInsertId();
                        $return_object['data'] = array(
                            "id" => $price_plan_id,
                            "name" => $data[':name'],
                            "rate" => $data[':rate'],
                            "renewal" => $data[':renewal'],
                            "features" => json_decode($data[':features'],true),
                            "time" => $data[':time'],
                            "active" => $data[':active'],
                            "button_name" => $data[':button_name'],
                            "button_link" => $data[':button_link'],
                        );
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_new_price_plan",$price_plan_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "New price plan data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }

        function add_qna(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->qna_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                try{
                    $columns = "question,answer,active,time";
                    $values = ":question,:answer,:active,:time";
                    $send = $common->creator("qna",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $feature_id = $this->common->connection->lastInsertId();
                        $return_object['data'] = array(
                            "id" => $feature_id,
                            "question" => $data[':question'],
                            "answer" => $data[':answer'],
                            "time" => $data[':time'],
                        );
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_new_qna",$feature_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "New qna data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }
        function add_about_page_videos(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->about_page_video_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                try{
                    $columns = "title,category,source_key,active,time";
                    $values = ":title,:category,:source_key,:active,:time";
                    $send = $common->creator("about_page_videos",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $feature_id = $this->common->connection->lastInsertId();
                        $return_object['data'] = array(
                            "id" => $feature_id,
                            "title" => $data[':title'],
                            "category" => $data[':category'],
                            "source_key" => $data[':source_key'],
                            "time" => $data[':time'],
                            "active" => $data[':active'],
                        );
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_new_video",$feature_id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "New video data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }

        function add_team(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->team_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $data = $validation['data'];
                //upload feature image
                $upload_feature_image = $common->image_uploader("image","team");
                if ($upload_feature_image['status']){
                    $upload_data = $upload_feature_image['upload_data'];
                    $feature_image = $upload_data['file_path'];
                    $data[':image'] = $feature_image;
                }
                try{
                    $columns = "name,mobile,email,description,designation,image,active,time,display_field";
                    $values = ":name,:mobile,:email,:description,:designation,:image,:active,:time,:display_field";
                    $send = $common->creator("teams",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $id = $this->common->connection->lastInsertId();
                        $return_object['data'] = $this->retriever->team_info($id);
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_new_team_member",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "New team meber data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }
        function add_business_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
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
                if (is_array($settings_decode)){
                    try{
                        $columns = "name,accounts_map,settings,active,time";
                        $values = ":name,:accounts_map,:settings,:active,:time";
                        $data = array(
                            ":name" => $name,
                            ":accounts_map" => $accounts_map,
                            ":settings" => $string_settings,
                            ":active" => 1,
                            ":time" => $common->custom_time()
                        );
                        $send = $common->creator("business_categories",$columns,$values,$data);
                        if ($send){
                            $return_object['status'] = 1;
                            $return_object['messages'][] = "New business category added";
                            $id = $this->common->connection->lastInsertId();
                            $return_object['id'] = $id;
                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("add_business_category",$id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "Business category data not send";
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

        function add_accounts_map(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->accounts_map_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $name = $_REQUEST['name'];
                $accounts_category = $_REQUEST['accounts_category'];
                try{
                    $columns = "name,active,time,accounts_category";
                    $values = ":name,:active,:time,:accounts_category";
                    $data = array(
                        ":name" => $name,
                        ":active" => 1,
                        ":time" => $common->custom_time(),
                        ":accounts_category" => $accounts_category ,
                    );
                    $send = $common->creator("accounts_maps",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $return_object['messages'][] = "New account map added";
                        $id = $this->common->connection->lastInsertId();
                        $return_object['id'] = $id;
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_accounts_map",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Account map data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }
        function add_accounts_category(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->accounts_category_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $name = $_REQUEST['name'];
                try{
                    $columns = "name,active,time";
                    $values = ":name,:active,:time";
                    $data = array(
                        ":name" => $name,
                        ":active" => 1,
                        ":time" => $common->custom_time()
                    );
                    $send = $common->creator("accounts_categories",$columns,$values,$data);
                    if ($send){
                        $return_object['status'] = 1;
                        $return_object['messages'][] = "New account category added";
                        $id = $this->common->connection->lastInsertId();
                        $return_object['id'] = $id;
                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_accounts_category",$id);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        $return_object['errors'][] = "Accounts category data not send";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }


            }

            return $return_object;

        }

        function accounts_type_add_from_chart_of_account($accounts_map){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->accounts_type_from_cart_of_account_info_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->retriever->accounts_map_info($accounts_map);
                if (!$accounts_map_info){
                    $return_object['errors'][] = "Accounts map info not found";
                    return $return_object;
                }
                $name = $_REQUEST['name'];
                $parent_id = $_REQUEST['parent_id'];
                $root_parent_id = $parent_id;
                $comment = $_REQUEST['comment'];
                //// get parent_info
                $parent_columns = "parent.*,map_sources.name as category_name";
                $parent_sql = "inner join map_sources as parent on parent.id = map_sources.parent_id and parent.active = '1' 
                where map_sources.id = :parent_id and map_sources.active  = :active";
                $parent_info = $common->retriever("map_sources",$parent_columns,$parent_sql,array(
                    ":parent_id" => $parent_id,
                    ":active" => 1,
                ));

                if ($parent_info ){
                    if (strtolower($parent_info['category_name']) == "bank and cash" and strtolower($parent_info['name']) == "assets"){
                        //// first of all create a bank cash by current information
                        $_REQUEST['description'] = $comment;
                        $create_bank_cash = $this->add_bank_cash();
                        if ($create_bank_cash['status']){
                            $new_bank_id = $create_bank_cash['bank_id'];
                            ///prepare data for make accounts source
                            $_REQUEST['icon'] = "";
                            $_REQUEST['transaction_type'] = "";
                            $_REQUEST['parent_id'] = $root_parent_id;
                            $_REQUEST['advance_type'] = "bank_cash";
                            $_REQUEST['accounts_category'] = $accounts_map_info['accounts_category'];
                            $_REQUEST['dependency'] = $new_bank_id;
                            $save_account_source = $this->add_map_source("account");
                            if ($save_account_source['status']){
                                $new_account_id = $save_account_source['data']['key'];
                                $return_object['status'] = 1;
                                $return_object['messages'][] = "New account saved";
                                $return_object['new_account_data'] = $this->retriever->account_source_info($new_account_id);
                            }
                            else{
                                $return_object = $common->merge_return_objects($return_object,$save_account_source);
                            }
                        }
                        else{
                            $return_object = $common->merge_return_objects($return_object,$create_bank_cash);
                        }

                    }
                    else{
                        $advance_type = "in";
                        if (strtolower($parent_info['name']) == "expenses"){
                            $advance_type = "out";
                        }
                        elseif (strtolower($parent_info['name']) == "liabilities" and strtolower($parent_info['category_name']) == "sales taxes"){
                            $advance_type = "out";
                        }

                        ////

                        ///prepare data for make accounts source
                        $_REQUEST['icon'] = "";
                        $_REQUEST['transaction_type'] = "";
                        $_REQUEST['parent_id'] = $root_parent_id;
                        $_REQUEST['advance_type'] = $advance_type;
                        $_REQUEST['accounts_category'] = $accounts_map_info['accounts_category'];
                        $save_account_source = $this->add_map_source("account");
                        if ($save_account_source['status']){
                            $new_account_id = $save_account_source['data']['key'];
                            $return_object['status'] = 1;
                            $return_object['messages'][] = "New account saved";
                            $return_object['new_account_data'] = $this->retriever->account_source_info($new_account_id);

                        }
                        else{
                            $return_object = $common->merge_return_objects($return_object,$save_account_source);
                        }

                        /// record for activities this task
                        try{
                            $record = $this->common->add_activities("add_accounts_type",$name);
                            if (!$record){
                                $return_object['errors'][] = "Activity record failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                        }
                    }
                }
                else{
                    $return_object['errors'][] = "parent info not found";
                }
            }
            return $return_object;
        }
        function send_registration_otp(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->registration_otp_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $mobile = $_REQUEST['mobile'];
                $mobile_number = substr($mobile,-10);
                $sql = " where mobile like :mobile and active != :delete";
                $data = array(
                    ":mobile" => "%".$mobile_number,
                    ":delete" => 2,
                );
                $find = $this->common->retriever("controllers","id",$sql,$data);
                if($find){
                    $return_object['messages'][] = "Mobile number already used";
                    return $return_object;
                }


                $token = $common->token_generator(8,"otp_tokens","token");
                try {
                    $time = $common->custom_time();
                    $columns = "category,token,time,active,expire,mobile";
                    $values = ":category,:token,:time,:active,:expire,:mobile";
                    $save = $common->creator("otp_tokens",$columns,$values,array(
                        ":category" => "registration",
                        ":token" => $token,
                        ":time" => $time,
                        ":active" => 1,
                        ":mobile" => $mobile,
                        ":expire" => $common->next_time(0,48,0,"Y-m-d H:i:s",$time),
                    ));
                    if ($save){
                        //// delete expire tokens
                        $common->modifier("otp_tokens","active = :active where expire < :current_time",array(
                            ":current_time" => $time,
                            ":active" => 2
                        ));
                        $site_protocol = $common->site_protocol();
                        $main_domain = $common->main_domain();
                        $message = "Welcome to digit.care\n";
                        $message .= "Your registration link below \n";
                        $message .= $site_protocol."://".$main_domain."/about/registration/".$token;
                        $sms_send = $common->sms_sender($message,$mobile);
                        if ($sms_send){
                            $time = $common->next_time(0,0,3,"Y-m-d H:i:s",$time);
                            $return_object['status'] = 1;
                            $_SESSION['next_otp_retry_time'] = $time;
                            $return_object['next_otp_retry_time'] = $time;
                        }
                        else{
                            $return_object['errors'][] = "OTP send failed!";
                        }
                    }
                    else{
                        $return_object['errors'][] = "OTP token data not saved";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }
            return $return_object;
        }
        function add_custom_software_appointment(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->custom_software_appointment_info_validator();

            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
                $return_object['recaptcha_switch'] = $validation['recaptcha_switch'];
                $return_object['recaptcha_info'] = $validation['recaptcha_info'];
            }
            else{
                if (isset($validation['data'])){
                    $appointment_data = $validation['data'];
                    try {
                        $columns = "name,mobile,company_name,address,meeting_time_start,meeting_time_end,active,time";
                        $values = ":name,:mobile,:company_name,:address,:meeting_time_start,:meeting_time_end,:active,:time";
                        $save = $common->creator("custom_software_appointments",$columns,$values,$appointment_data);
                        if ($save){
                            $return_object['status'] = 1;
                            unset($_SESSION['recaptcha']);
                        }
                        else{
                            $return_object['errors'][] = "Appointment data not saved";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Data not found";
                }


            }
            return $return_object;
        }
        function add_dynamic_page(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->dynamic_page_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                if (isset($validation['data'])){
                    $dynamic_page_data = $validation['data'];
                    $columns = "name,title,label,content,description,time,active";
                    $values = ":name,:title,:label,:content,:description,:time,:active";
                    try {
                        $save = $common->creator("dynamic_pages",$columns,$values,$dynamic_page_data);
                        if ($save){
                            $return_object['status'] = 1;
                            $last_id = $this->common->connection->lastInsertId();
                            $return_object['id'] = $last_id;
                            $return_object['messages'][] = "New page saved";

                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("add_dynamic_page",$last_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "dynamic page data not saved";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                }
                else{
                    $return_object['errors'][] = "Data not found";
                }


            }
            return $return_object;
        }
        function add_video(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->video_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                if (isset($validation['data'])){
                    $video_data = $validation['data'];
                    $columns = "title,page,category,source_key,time,active";
                    $values = ":title,:page,:category,:source_key,:time,:active";
                    try {
                        $save = $common->creator("page_videos",$columns,$values,$video_data);
                        if ($save){
                            $return_object['status'] = 1;
                            $last_id = $this->common->connection->lastInsertId();
                            $return_object['id'] = $last_id;
                            $return_object['messages'][] = "New video saved";

                            /// record for activities this task
                            try{
                                $record = $this->common->add_activities("add_video",$last_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }
                        else{
                            $return_object['errors'][] = "video data not saved";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }


                }
                else{
                    $return_object['errors'][] = "Data not found";
                }


            }
            return $return_object;
        }
        function add_delete_reason(){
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

            $validation = $this->validator->delete_reason_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                if (isset($validation['data'])){
                    $data = $validation['data'];
                    $delete_type = $data[':delete_type'];
                    if (!$this->common->initial_data->types_of_delete($delete_type)){
                        $return_object['errors'][] = "Delete type info not found";
                    }
                    $columns = "user_id,reason,table_name,affected_id,time,active,delete_type";
                    $values = ":user_id,:reason,:table_name,:affected_id,:time,:active,:delete_type";
                    try {
                        $save = $common->creator("delete_reasons",$columns,$values,$data);
                        if ($save){
                            $return_object['status'] = 1;

                        }
                        else{
                            $return_object['errors'][] = "Reason data not saved";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Data not found";
                }
            }
            return $return_object;
        }

        function add_routed_history(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $logged_user_id = $common->logged_user_id();
            $page_name = "";
            if (isset($_REQUEST['page'])){
                $page_name = $_REQUEST['page'];
            }

            if ($logged_user_id && $page_name){
                $columns = "user_id,page,time,active";
                $values = ":user_id,:page,:time,:active";
                try {
                    $save = $common->creator("routed_history",$columns,$values,array(
                        ":user_id" => $logged_user_id,
                        ":page" => $page_name,
                        ":time" => $common->custom_time(),
                        ":active" => 1
                    ));
                    if ($save){
                        $return_object['status'] = 1;
                    }
                    else{
                        $return_object['errors'][] = "Routed history not saved";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }



        function data_sync_from_offline(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );

            $common = $this->common;
            $success_tables = array();

            $cookies = $common->user_cookies_data();
            $logged_user_id = $cookies['logged_user_id'];
            $logged_branch_id = $cookies['logged_branch_id'];
            $logged_device_id = $cookies['device'];
            $logged_user_row_id = $cookies['logged_user_row_id'];
            $time = $common->custom_time();
            require_once project_root."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            if (!$logged_branch_id){
                $return_object['errors'][] = "Branch not select";
                return $return_object;
            }
            $validation = $this->validator->data_sync_from_offline_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $time = $common->custom_time();
                $json_decode_data = json_decode($_REQUEST['data'],true);
                $synced_number = $_REQUEST['synced_number'];
                $new_data = $edited = $deleted = array();
                $table_names = array_keys($json_decode_data);
//                echo $synced_number;
                /// find out new data and store in new data
                foreach ($table_names as $table_name){
                    $table_data = $json_decode_data[$table_name];
                    $table_new_data =  $common->filter_in_array($table_data,array(
                        "new_added" => 1
                    ));
                    $new_data[$table_name] = $table_new_data;
                }
                /// find out edited data and store in edited data
                foreach ($table_names as $table_name){
                    $table_data = $json_decode_data[$table_name];
                    $table_new_data =  $common->filter_in_array($table_data,array(
                        "edited" => 1
                    ));
                    $edited[$table_name] = $table_new_data;
                }
                /// find out deleted data and store in deleted data
                foreach ($table_names as $table_name){
                    $table_data = $json_decode_data[$table_name];
                    $table_new_data =  $common->filter_in_array($table_data,array(
                        "deleted" => 1
                    ));
                    $deleted[$table_name] = $table_new_data;
                }


                $non_dependable_tables = array(
                    "last_updates" => array("edit" => true,"add" => true),
                    "categories" => array("edit" => true,"add" => true),
                    "item_units" => array("edit" => true,"add" => true),
                    "map_sources" => array("edit" => true,"add" => true),
                    "items" => array("edit" => true,"add" => false),
                    "tags" => array("edit" => true,"add" => true),
                );

                //// action  for non dependable tables data
                foreach ($non_dependable_tables as $table => $permission){
                    if ($new_data[$table] or $edited[$table]){

                        if ($permission['add']){
                            $new_entries = array();
                            $column_names = array();
                            foreach ($new_data[$table] as $index => $item){
                                if (isset($item['time'])){
                                    $item['time'] = $time;
                                }
                                $object = array();
                                $offline_id = $item['id'];
                                unset($item['new_added']);
                                unset($item['edited']);
                                unset($item['deleted']);
                                unset($item['id']);
                                foreach ($item as $key => $value){
                                    $object[':'.$key] = $value;
                                    if (!$index){
                                        $column_names[] = $key;
                                    }
                                }
                                $object['offline_id'] = $offline_id;
                                $new_entries[] = $object;
                            }
                            if ($new_entries){
                                $value_column_names = $column_names;
                                foreach ($value_column_names as $index => $value){
                                    $value_column_names[$index] = ":".$value;
                                }
                                $new_entries_columns = join(",",$column_names);
                                $new_entries_values = join(",",$value_column_names);

                                try{
                                    $save = $common->creator($table,$new_entries_columns,$new_entries_values,$new_entries,true,null,true);
                                    if (!$save){
                                        $return_object['errors'][] = "New data not save";
                                    }
                                    else{
                                        /// assign new ids in synced from offline table
                                        $assign_columns = "table_name,device,user_row_id,synced_number,data,active,time";
                                        $assign_values = ":table_name,:device,:user_row_id,:synced_number,:data,:active,:time";
                                        $assign = $common->creator("synced_from_offline",$assign_columns,$assign_values,array(
                                            ":table_name" => $table,
                                            ":device" => $logged_device_id,
                                            ":user_row_id" => $logged_user_row_id,
                                            ":synced_number" => $synced_number,
                                            ":data" => json_encode($save),
                                            ":active" => 1,
                                            ":time" => $common->custom_time(),
                                        ),false);
                                        if (!$assign){
                                            $return_object['errors'][] = "Synced from offline data not saved";
                                        }
                                        else{
                                            foreach ($new_data[$table] as $info){
                                                $success_tables[$table][] = array(
                                                    "id" => $info['id'],
                                                    "new_added" => 1,
                                                );
                                            }
                                        }


                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                        }

                        if ($permission['edit']) {
                            $update_entries = array();
                            $edit_column_names = array();
                            foreach ($edited[$table] as $index => $item) {
                                $item['time'] = $time;
                                $object = array();
                                unset($item['new_added']);
                                unset($item['edited']);
                                unset($item['deleted']);
                                foreach ($item as $key => $value) {
                                    $object[':' . $key] = $value;
                                    if (!$index and $key != "id") {
                                        $edit_column_names[] = $key;
                                    }
                                }
                                $update_entries[] = $object;
                            }
                            if ($update_entries) {
                                $columns_parts = array();
                                foreach ($edit_column_names as $column_name) {
                                    $columns_parts[] = $column_name . "=:" . $column_name;
                                }
                                $update_sql = join(",", $columns_parts);
                                $update_sql .= " where id = :id";
                                try {
                                    $update = $common->modifier($table, $update_sql, $update_entries, true);
                                    if (!$update) {
                                        $return_object['errors'][] = "$table not update";
                                    }
                                    foreach ($edited[$table] as $info) {
                                        $success_tables[$table][] = array(
                                            "id" => $info['id'],
                                            "edited" => 1,
                                        );
                                    }

                                } catch (Exception $exception) {
                                    $return_object['errors'][] = $exception->getMessage();
                                }
                            }
                        }
                    }
                }

                //// action  for items data
                if ($new_data['items'] or $edited['items']){
                    $dependency_tables = array("item_units","categories","map_sources");
                    $join_dependency_tables = $common->sql_in_maker($dependency_tables);
                    $offline_data_sql = "where synced_number = :synced_number and table_name in($join_dependency_tables) and user_row_id = :user_row_id and device = :device";
                    $offline_data = $common->retriever("synced_from_offline","*",$offline_data_sql,array(
                        ":user_row_id" => $logged_user_row_id,
                        ":device" => $logged_device_id,
                        ":synced_number" => $synced_number,
                    ),true);
                    $offline_categories_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "categories"
                    ));
                    $offline_categories = $offline_item_units = $offline_map_sources = array();
                    foreach ($offline_categories_data as $item){
                        $offline_categories = array_merge($offline_categories,json_decode($item['data'],true));
                    }
                    $offline_item_units_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "item_units"
                    ));
                    foreach ($offline_item_units_data as $item){
                        $offline_item_units = array_merge($offline_item_units,json_decode($item['data'],true));
                    }
                    $offline_map_source_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "map_sources"
                    ));
                    foreach ($offline_map_source_data as $item){
                        $offline_map_sources = array_merge($offline_map_sources,json_decode($item['data'],true));
                    }


                    if ($new_data['items']){
                        $new_item_entries = array();
                        foreach ($new_data['items'] as $item){
                            $category_id = $item['category'];
                            // is this category base on offline category which was new
                            $filter_category = $common->filter_in_array($offline_categories,array(
                                "offline_id" => $category_id
                            ),false);
                            if ($filter_category){
                                $category_id = $filter_category['online_id'];
                            }
                            $default_unit_id = $item['default_unit_id'];
                            $preview_unit_id = $item['preview_unit_id'];
                            // is this unit base on offline units which was new
                            $filter_unit = $common->filter_in_array($offline_item_units,array(
                                "offline_id" => $default_unit_id
                            ),false);
                            if ($filter_unit){
                                $default_unit_id = $filter_unit['online_id'];
                            }
                            // is this preview unit base on offline units which was new
                            $filter_unit = $common->filter_in_array($offline_item_units,array(
                                "offline_id" => $preview_unit_id
                            ),false);
                            if ($filter_unit){
                                $preview_unit_id = $filter_unit['online_id'];
                            }
                            $tax_account_id = $item['tax_account_id'];
                            // is this tax account id base on offline map sources which was new
                            $filter_tax_account = $common->filter_in_array($offline_map_sources,array(
                                "offline_id" => $tax_account_id
                            ),false);
                            if ($filter_tax_account){
                                $tax_account_id = $filter_tax_account['online_id'];
                            }

                            $new_item_entries[] = array(
                                ":item_id" => $item['item_id'],
                                ":name" => $item['name'],
                                ":code" => $item['code'],
                                ":category" => $category_id,
                                ":selling_price" => $item['selling_price'],
                                ":purchase_price" => $item['purchase_price'],
                                ":offer_price" => $item['offer_price'],
                                ":image" => $item['image'],
                                ":notification_switch" => $item['notification_switch'],
                                ":notification_amount" => $item['notification_amount'],
                                ":vat_type" => $item['vat_type'],
                                ":vat_amount" => $item['vat_amount'],
                                ":sale_labor_cost_type" => $item['sale_labor_cost_type'],
                                ":sale_labor_cost_amount" => $item['sale_labor_cost_amount'],
                                ":purchase_labor_cost_type" => $item['purchase_labor_cost_type'],
                                ":purchase_labor_cost_amount" => $item['purchase_labor_cost_amount'],
                                ":sale_commission_type" => $item['sale_commission_type'],
                                ":sale_commission_amount" => $item['sale_commission_amount'],
                                ":purchase_commission_type" => $item['purchase_commission_type'],
                                ":purchase_commission_amount" => $item['purchase_commission_amount'],
                                ":preview_unit_id" => $default_unit_id,
                                ":default_unit_id" => $preview_unit_id,
                                ":active" => $item['active'],
                                ":time" => $time,
                                ":for_sale" => $item['for_sale'],
                                ":for_purchase" => $item['for_purchase'],
                                ":stock_trace" => $item['stock_trace'],
                                ":first_in_first_out" => $item['first_in_first_out'],
                                ":average_price_day" => $item['average_price_day'],
                                ":tax_account_id" => $tax_account_id,
                            );

                        }
                        if ($new_item_entries){
                            $new_items_columns = "item_id,name,code,category,selling_price,purchase_price,
                            offer_price,image,notification_switch,notification_amount,vat_type,vat_amount,sale_labor_cost_type,
                            sale_labor_cost_amount,purchase_labor_cost_type,purchase_labor_cost_amount,sale_commission_type,
                            sale_commission_amount,purchase_commission_type,purchase_commission_amount,default_unit_id,
                            preview_unit_id,active,time,for_sale,for_purchase,stock_trace,first_in_first_out,average_price_day,tax_account_id";

                            $new_items_values = ":item_id,:name,:code,:category,:selling_price,:purchase_price,
                            :offer_price,:image,:notification_switch,:notification_amount,:vat_type,:vat_amount,:sale_labor_cost_type,
                            :sale_labor_cost_amount,:purchase_labor_cost_type,:purchase_labor_cost_amount,:sale_commission_type,
                            :sale_commission_amount,:purchase_commission_type,:purchase_commission_amount,:default_unit_id,
                            :preview_unit_id,:active,:time,:for_sale,:for_purchase,:stock_trace,:first_in_first_out,:average_price_day,:tax_account_id";

                            try {
                                $save_new_items = $common->creator("items",$new_items_columns,$new_items_values,$new_item_entries,true);
                                if (!$save_new_items){
                                    $return_object['errors'][] = "New items data not saved";
                                }
                                else{
                                    foreach ($new_data['items'] as $info){
                                        $success_tables['items'][] = array(
                                            "id" => $info['id'],
                                            "new_added" => 1,
                                        );
                                    }
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                    }
                    if ($edited['items']){
                        $item_update_entries = array();
                        foreach ($edited['items'] as $item){
                            $category_id = $item['category'];
                            // is this category base on offline category which was new
                            $filter_category = $common->filter_in_array($offline_categories,array(
                                "offline_id" => $category_id
                            ),false);
                            if ($filter_category){
                                $category_id = $filter_category['online_id'];
                            }
                            $default_unit_id = $item['default_unit_id'];
                            $preview_unit_id = $item['preview_unit_id'];
                            // is this unit base on offline units which was new
                            $filter_unit = $common->filter_in_array($offline_item_units,array(
                                "offline_id" => $default_unit_id
                            ),false);
                            if ($filter_unit){
                                $default_unit_id = $filter_unit['online_id'];
                            }
                            // is this preview unit base on offline units which was new
                            $filter_unit = $common->filter_in_array($offline_item_units,array(
                                "offline_id" => $preview_unit_id
                            ),false);
                            if ($filter_unit){
                                $preview_unit_id = $filter_unit['online_id'];
                            }
                            $tax_account_id = $item['tax_account_id'];
                            // is this tax account id base on offline map sources which was new
                            $filter_tax_account = $common->filter_in_array($offline_map_sources,array(
                                "offline_id" => $tax_account_id
                            ),false);
                            if ($filter_tax_account){
                                $tax_account_id = $filter_tax_account['online_id'];
                            }

                            $item_update_entries[] = array(
                                ":name" => $item['name'],
                                ":code" => $item['code'],
                                ":category" => $category_id,
                                ":selling_price" => $item['selling_price'],
                                ":purchase_price" => $item['purchase_price'],
                                ":offer_price" => $item['offer_price'],
                                ":image" => $item['image'],
                                ":notification_switch" => $item['notification_switch'],
                                ":notification_amount" => $item['notification_amount'],
                                ":vat_type" => $item['vat_type'],
                                ":vat_amount" => $item['vat_amount'],
                                ":sale_labor_cost_type" => $item['sale_labor_cost_type'],
                                ":sale_labor_cost_amount" => $item['sale_labor_cost_amount'],
                                ":purchase_labor_cost_type" => $item['purchase_labor_cost_type'],
                                ":purchase_labor_cost_amount" => $item['purchase_labor_cost_amount'],
                                ":sale_commission_type" => $item['sale_commission_type'],
                                ":sale_commission_amount" => $item['sale_commission_amount'],
                                ":purchase_commission_type" => $item['purchase_commission_type'],
                                ":purchase_commission_amount" => $item['purchase_commission_amount'],
                                ":preview_unit_id" => $default_unit_id,
                                ":default_unit_id" => $preview_unit_id,
                                ":active" => $item['active'],
                                ":time" => $time,
                                ":for_sale" => $item['for_sale'],
                                ":for_purchase" => $item['for_purchase'],
                                ":stock_trace" => $item['stock_trace'],
                                ":first_in_first_out" => $item['first_in_first_out'],
                                ":average_price_day" => $item['average_price_day'],
                                ":tax_account_id" => $tax_account_id,
                                ":id" => $item['id'],
                            );

                        }
                        if ($item_update_entries){
                            $update_sql = "name=:name,code=:code,category=:category,selling_price=:selling_price,purchase_price=:purchase_price,
                            offer_price=:offer_price,image=:image,notification_switch=:notification_switch,notification_amount=:notification_amount,vat_type=:vat_type,vat_amount=:vat_amount,sale_labor_cost_type=:sale_labor_cost_type,
                            sale_labor_cost_amount=:sale_labor_cost_amount,purchase_labor_cost_type=:purchase_labor_cost_type,purchase_labor_cost_amount=:purchase_labor_cost_amount,sale_commission_type=:sale_commission_type,
                            sale_commission_amount=:sale_commission_amount,purchase_commission_type=:purchase_commission_type,purchase_commission_amount=:purchase_commission_amount,default_unit_id=:default_unit_id,
                            preview_unit_id=:preview_unit_id,active=:active,time=:time,for_sale=:for_sale,for_purchase=:for_purchase,stock_trace=:stock_trace,first_in_first_out=:first_in_first_out,average_price_day=:average_price_day,tax_account_id=:tax_account_id 
                            where id = :id";

                            try {
                                $save_new_items = $common->modifier("items",$update_sql,$item_update_entries,true);
                                if (!$save_new_items){
                                    $return_object['errors'][] = "Item update data not saved";
                                }
                                else{
                                    foreach ($new_data['items'] as $info){
                                        $success_tables['items'][] = array(
                                            "id" => $info['id'],
                                            "edited" => 1,
                                        );
                                    }
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                    }

                }
                //sync branch items
                if ($new_data['branch_items']){
                    $item_ids = array();
                    foreach ($new_data['branch_items'] as $item){
                        $item_ids[] = $item['item_id'];
                    }
                    $join_item_ids = $common->sql_in_maker($item_ids);
                    $items_data = $common->retriever("items","default_unit_id,item_id,purchase_price","where item_id in($join_item_ids)",array(),true);
                    foreach ($new_data['branch_items'] as $item){
                        $filter_item_info = $common->filter_in_array($items_data,array(
                            "item_id" => $item['item_id']
                        ),false);
                        if ($filter_item_info){
                            $_REQUEST['item_id'] = $item['item_id'];
                            $_REQUEST['quantity'] = 0;
                            $_REQUEST['item_unit'] = $filter_item_info['default_unit_id'];
                            $_REQUEST['date'] = date("Y-m-d");
                            $_REQUEST['assign'] = 0;
                            $_REQUEST['price'] = $filter_item_info['purchase_price'];

                            $item_to_branch = $this->add_item_to_branch();
                            if ($item_to_branch['status']){
                                $success_tables['branch_items'][] = array(
                                    "id" => $item['id'],
                                    "new_added" => 1,
                                );
                            }
                            else{
                                $return_object = $common->merge_return_objects($return_object,$item_to_branch);
                            }
                        }
                        else{
                            $return_object['errors'][] = "Item info not found";
                        }

                    }
                }

                //sync customer vendors
                if ($new_data['customer_vendors'] or $edited['customer_vendors']){
                    $dependency_tables = array("tags");
                    $join_dependency_tables = $common->sql_in_maker($dependency_tables);
                    $offline_data_sql = "where synced_number = :synced_number and table_name in($join_dependency_tables) and user_row_id = :user_row_id and device = :device";
                    $offline_data = $common->retriever("synced_from_offline","*",$offline_data_sql,array(
                        ":user_row_id" => $logged_user_row_id,
                        ":device" => $logged_device_id,
                        ":synced_number" => $synced_number,
                    ),true);

                    $offline_tags_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "tags"
                    ));

                    $offline_tags = array();
                    foreach ($offline_tags_data as $item){
                        $offline_tags = array_merge($offline_tags,json_decode($item['data'],true));
                    }

                    if ($new_data['customer_vendors']){
                        $new_customer_vendor_entries = array();
                        foreach ($new_data['customer_vendors'] as $item){
                            $area_id = $item['area'];
                            // is this area base on offline tags which was new
                            $filter_tag = $common->filter_in_array($offline_tags,array(
                                "offline_id" => $area_id
                            ),false);
                            if ($filter_tag){
                                $area_id = $filter_tag['online_id'];
                            }

                            $new_customer_vendor_entries[] = array(
                                ":name" => $item['name'],
                                ":company_name" => $item['company_name'],
                                ":member_id" => $item['member_id'],
                                ":user_id" => $item['user_id'],
                                ":mobile" => $item['mobile'],
                                ":email" => $item['email'],
                                ":area" => $area_id,
                                ":address_line_1" => $item['address_line_1'],
                                ":address_line_2" => $item['address_line_2'],
                                ":active" => $item['active'],
                                ":time" => $time,
                                ":business_category" => $item['business_category'],
                                ":image" => $item['image'],
                                ":nid" => $item['nid'],
                                ":trade_license" => $item['trade_license'],
                                ":balance" => $item['balance'],
                            );

                        }
                        if ($new_customer_vendor_entries){
                            $new_customer_vendor_columns = "user_id,member_id,name,company_name,email,mobile,address_line_1,address_line_2,active,time,image,area,nid,trade_license,balance,business_category";
                            $new_customer_vendor_values = ":user_id,:member_id,:name,:company_name,:email,:mobile,:address_line_1,:address_line_2,:active,:time,:image,:area,:nid,:trade_license,:balance,:business_category";

                            try {
                                $save_new_items = $common->creator("customer_vendors",$new_customer_vendor_columns,$new_customer_vendor_values,$new_customer_vendor_entries,true);
                                if (!$save_new_items){
                                    $return_object['errors'][] = "New customer vendor data not saved";
                                }
                                else{
                                    foreach ($new_data['customer_vendors'] as $info){
                                        $success_tables['customer_vendors'][] = array(
                                            "id" => $info['id'],
                                            "new_added" => 1,
                                        );
                                    }
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                    }
                    if ($edited['customer_vendors']){
                        $customer_vendor_update_entries = array();
                        foreach ($edited['customer_vendors'] as $item){
                            $area_id = $item['area'];
                            // is this area base on offline tags which was new
                            $filter_tag = $common->filter_in_array($offline_tags,array(
                                "offline_id" => $area_id
                            ),false);
                            if ($filter_tag){
                                $area_id = $filter_tag['online_id'];
                            }

                            $customer_vendor_update_entries[] = array(
                                ":name" => $item['name'],
                                ":company_name" => $item['company_name'],
                                ":member_id" => $item['member_id'],
                                ":mobile" => $item['mobile'],
                                ":email" => $item['email'],
                                ":area" => $area_id,
                                ":address_line_1" => $item['address_line_1'],
                                ":address_line_2" => $item['address_line_2'],
                                ":active" => $item['active'],
                                ":time" => $time,
                                ":business_category" => $item['business_category'],
                                ":image" => $item['image'],
                                ":nid" => $item['nid'],
                                ":trade_license" => $item['trade_license'],
                                ":id" => $item['id'],
                            );

                        }
                        if ($customer_vendor_update_entries){
                            $update_sql = "member_id=:member_id,name=:name,company_name=:company_name,email=:email,
                            mobile=:mobile,address_line_1=:address_line_1,address_line_2=:address_line_2,active=:active,time=:time,
                            image=:image,area=:area,nid=:nid,trade_license=:trade_license,business_category=:business_category 
                            where id = :id";

                            try {
                                $save_new_items = $common->modifier("customer_vendors",$update_sql,$customer_vendor_update_entries,true);
                                if (!$save_new_items){
                                    $return_object['errors'][] = "Update customer vendor data not saved";
                                }
                                else{
                                    foreach ($edited['customer_vendors'] as $info){
                                        $success_tables['customer_vendors'][] = array(
                                            "id" => $info['id'],
                                            "edited" => 1,
                                        );
                                    }
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                    }

                }

                //// sync invoice bill
                if ($new_data['invoice_bills']){
                    $dependency_tables = array("map_sources");
                    $join_dependency_tables = $common->sql_in_maker($dependency_tables);
                    $offline_data_sql = "where synced_number = :synced_number and table_name in($join_dependency_tables) and user_row_id = :user_row_id and device = :device";
                    $offline_data = $common->retriever("synced_from_offline","*",$offline_data_sql,array(
                        ":user_row_id" => $logged_user_row_id,
                        ":device" => $logged_device_id,
                        ":synced_number" => $synced_number,
                    ),true);

                    $offline_map_source_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "map_sources"
                    ));

                    $offline_map_sources = array();
                    foreach ($offline_map_source_data as $item){
                        $offline_map_sources = array_merge($offline_map_sources,json_decode($item['data'],true));
                    }

                    if ($new_data['invoice_bills']){
                        $new_invoice_bill_items = $new_data['invoice_bill_items'];
                        $new_documents = $new_data['documents'];
                        foreach ($new_data['invoice_bills'] as $item){
                            $offline_id = $item['id'];
                            $offline_document_id = $item['id'];
                            $offline_document = $common->filter_in_array($new_documents,array(
                                "id" => $item['document_row_id']
                            ),false);
                            if (!$offline_document){
                                $return_object['errors'][] = "Offline document info not found";
                                break;
                            }
                            else{
                                $offline_document_id = $offline_document['id'];
                            }
                            $document_row_id = $item['document_row_id'];
                            $receiver_id = $item['receiver_id'];
                            $issue_date = $item['issue_date'];
                            $due_day = $item['due_day'];
                            $discount = $item['discount'];
                            $discount_type = $item['discount_type'];

                            $_REQUEST['receiver_id'] = $receiver_id;
                            $_REQUEST['issue_date'] = $issue_date;
                            $_REQUEST['due_day'] = $due_day;
                            $_REQUEST['note'] = "From offline";
                            $_REQUEST['document_type'] = "invoice";
                            $_REQUEST['type_option'] = "cash_sale";
                            $_REQUEST['discount'] = $discount;
                            $_REQUEST['discount_type'] = $discount_type;

                            $filter_invoice_bill_items = $common->filter_in_array($new_invoice_bill_items,array(
                                "document_row_id" => $document_row_id
                            ));

                            if ($filter_invoice_bill_items){
                                $invoice_bill_item_offline_ids = array();
                                foreach ($filter_invoice_bill_items as $index => $invoice_item){
                                    $invoice_bill_item_offline_ids[] = $invoice_item['id'];
                                    $tax_account_id = $invoice_item['tax_account_id'];
                                    // is this tax account id base on offline tags which was new
                                    $filter_tax_account = $common->filter_in_array($offline_map_sources,array(
                                        "offline_id" => $tax_account_id
                                    ),false);

                                    if ($filter_tax_account){
                                        $tax_account_id = $filter_tax_account['online_id'];
                                    }

                                    $_REQUEST['item_id'][$index] = $invoice_item['item_id'];
                                    $_REQUEST['rate'][$index] = $invoice_item['rate'];
                                    $_REQUEST['quantity'][$index] = $invoice_item['quantity'];
                                    $_REQUEST['item_unit'][$index] = $invoice_item['unit_id'];
                                    $_REQUEST['commission'][$index] = $invoice_item['commission_amount'];
                                    $_REQUEST['commission_type'][$index] = $invoice_item['commission_type'];
                                    $_REQUEST['vat_amount'][$index] = $invoice_item['vat_amount'];
                                    $_REQUEST['vat_type'][$index] = $invoice_item['vat_type'];
                                    $_REQUEST['labor_cost_type'][$index] = $invoice_item['labor_cost_type'];
                                    $_REQUEST['labor_cost_amount'][$index] = $invoice_item['labor_cost_amount'];
                                    $_REQUEST['tax_account_id'][$index] = $tax_account_id;
                                }
                                $save_invoice_bill = $this->add_invoice_bill();
                                if ($save_invoice_bill['status']){
                                    try {
                                        $new_save_document = $save_invoice_bill['data'];
                                        $save_assign_info = array(
                                            $new_save_document['id'] => array(
                                                "online_id" => $new_save_document['id'],
                                                "offline_id" => $offline_document_id,
                                            )
                                        );

                                        /// assign new id of document in synced from offline table
                                        $assign_columns = "table_name,device,user_row_id,synced_number,data,active,time";
                                        $assign_values = ":table_name,:device,:user_row_id,:synced_number,:data,:active,:time";
                                        $assign = $common->creator("synced_from_offline",$assign_columns,$assign_values,array(
                                            ":table_name" => "documents",
                                            ":device" => $logged_device_id,
                                            ":user_row_id" => $logged_user_row_id,
                                            ":synced_number" => $synced_number,
                                            ":data" => json_encode($save_assign_info),
                                            ":active" => 1,
                                            ":time" => $common->custom_time(),
                                        ),false);
                                        if (!$assign){
                                            $return_object['errors'][] = "Offline document id not assigned";
                                        }
                                        else{
                                            $success_tables['invoice_bills'][] = array(
                                                "id" => $offline_id,
                                                "new_added" => 1,
                                            );
                                            $success_tables['documents'][] = array(
                                                "id" => $offline_document_id,
                                                "new_added" => 1,
                                            );
                                            foreach ($invoice_bill_item_offline_ids as $id){
                                                $success_tables['invoice_bill_items'][] = array(
                                                    "id" => $id,
                                                    "new_added" => 1,
                                                );
                                            }
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }

                                }
                                else{
                                    $return_object = $common->merge_return_objects($return_object,$save_invoice_bill);
                                }
                            }
                            else{
                                $return_object['errors'][] = "Invoice bill items not found";
                            }

                        }

                    }


                }

                /// sync payments
                if ($new_data['payment_requests']){
                    $dependency_tables = array("documents");
                    $join_dependency_tables = $common->sql_in_maker($dependency_tables);
                    $offline_data_sql = "where synced_number = :synced_number and table_name in($join_dependency_tables) and user_row_id = :user_row_id and device = :device";
                    $offline_data = $common->retriever("synced_from_offline","*",$offline_data_sql,array(
                        ":user_row_id" => $logged_user_row_id,
                        ":device" => $logged_device_id,
                        ":synced_number" => $synced_number,
                    ),true);

                    $offline_documents_data = $common->filter_in_array($offline_data,array(
                        "table_name" => "documents"
                    ));

                    $offline_documents = array();
                    foreach ($offline_documents_data as $item){
                        $offline_documents = array_merge($offline_documents,json_decode($item['data'],true));
                    }

                    foreach ($new_data['payment_requests'] as $item){
                        $offline_id = $item['id'];
                        $document_row_id = $item['document_row_id'];

                        // is this document row id base on offline documents which was new
                        $filter_document = $common->filter_in_array($offline_documents,array(
                            "offline_id" => $document_row_id
                        ),false);

                        if ($filter_document){
                            $document_row_id = $filter_document['online_id'];
                        }

                        $_REQUEST['document_row_id'] = $document_row_id;
                        $_REQUEST['amount'] = $item['amount'];
                        $_REQUEST['bank_id'] = $item['bank_id'];
                        $_REQUEST['bank_type'] = $item['payment_mode'];
                        $_REQUEST['payment_mode'] = $item['payment_mode'];
                        $_REQUEST['document_type'] = "invoice";
                        $_REQUEST['document_sub_type'] = "cash_sale";
                        $_REQUEST['check_date'] = $item['check_date'];
                        $_REQUEST['transaction_number'] = $item['transaction_number'];
                        $_REQUEST['note'] = $item['note'];

                        $payment = $this->payment();
                        if ($payment['status']){
                            $success_tables['payment_requests'][] = array(
                                "id" => $offline_id,
                                "new_added" => 1,
                            );
                            $filter_offline_payment = $common->filter_in_array($new_data['payments'],array(
                                "request_row_id" => $offline_id
                            ),false);
                            if ($filter_offline_payment){
                                $success_tables['payments'][] = array(
                                    "id" => $filter_offline_payment['id'],
                                    "new_added" => 1,
                                );
                                $success_tables['documents'][] = array(
                                    "id" => $filter_offline_payment['document_row_id'],
                                    "new_added" => 1,
                                );

                            }
                        }
                        else{
                            $return_object = $common->merge_return_objects($return_object,$payment);
                        }
                    }
                }


            }
            $return_object['report'] = $success_tables;

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }


    }
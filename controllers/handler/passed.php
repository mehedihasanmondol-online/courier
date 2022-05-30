<?php

    class passed extends accounts_passed {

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
                require_once PROJECT_ROOT."controllers/handler/security.php";
                if ($common->error_in_object($return_object)){
                    return $return_object;
                }

            }

            if (isset($_REQUEST['registration']) and $controller_type == "seller"){
                $_REQUEST['permission_branches'] = array("0" => 'all');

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
                    expert,biography,time_per_patient,
                    commission,
                    delivery_commission,
                    pickup_commission,
                    return_commission,
                    location,website,bank_information,verify,parcel_create_permission";

                    $values = ":user_id,:member_id,:name,:mobile,:email,:password,:active,:joining_date,:nid,:basic_salary,
                    :designation,:second_contact,:blood_group,:time,:image,:department,:address,:signature,
                    :login_schedule_switch,:login_schedule,:signature_switch,:expert,:biography,:time_per_patient,
                    :commission,
                    :delivery_commission,
                    :pickup_commission,
                    :return_commission,
                    :location,:website,:bank_information,:verify,:parcel_create_permission";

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

                                    foreach (($_REQUEST['department'] ?? array()) as $department){
                                        $common->creator("controller_departments","user_id,department",":user_id,:department",array(
                                            ":user_id" => $user_id,
                                            ":department" => $department
                                        ));
                                    }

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


                                    if ($controller_type == "worker"){
                                        $software_info = $this->retriever->software_info(false,false,$this->retriever->settings_need_false_keys(
                                            array(
                                                "sms" => true,
                                                "basic" => true
                                            )
                                        ));

                                        $sms_param_instance = new SMSParams();
                                        $sms_param_instance->company_name = $software_info['company_name'];
                                        $sms_param_instance->user_name = $data[':name'];
                                        $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/login";


                                        (new SMS($this->common->connection))->send($data[':mobile'],$software_info['rider_add'],$sms_param_instance->get_data());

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
                    require_once PROJECT_ROOT."controllers/handler/security.php";
                    if ($common->error_in_object($return_object)){
                        return $return_object;
                    }
                }
            }
            else{
                require_once PROJECT_ROOT."controllers/handler/security.php";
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
                    $columns = "user_id,member_id,name,company_name,email,mobile,address_line_1,address_line_2,active,time,image,area,nid,trade_license,balance,business_category,ware_house_type,second_contact,contact_person,sales_person,bangla_company_name,english_address,alternate_name,branch_id,birth_date,gender,commission";
                    $values = ":user_id,:member_id,:name,:company_name,:email,:mobile,:address_line_1,:address_line_2,:active,:time,:image,:area,:nid,:trade_license,:balance,:business_category,:ware_house_type,:second_contact,:contact_person,:sales_person,:bangla_company_name,:english_address,:alternate_name,:branch_id,:birth_date,:gender,:commission";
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
        function customer_vendor_registration($controller_type = "customer",$connection = null){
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
            $password = $common->generateRandomString(18);
            if (isset($_REQUEST['password'])){
                $password = $_REQUEST['password'];
            }

            $_REQUEST['password'] = $password;
            $validation = $this->validator->customer_controller_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                $_REQUEST['registration'] = true;
                $_REQUEST['auto_sign_up'] = true;
                if (isset($_REQUEST['address_line_1'])){
                    $_REQUEST['address'] = $_REQUEST['address_line_1'];
                }
                /// requirement of controller
                $next_seller_info = $this->retriever->next_member_id($controller_type."_controller");
                if ($next_seller_info['status']){
                    $_REQUEST['member_id'] = $next_seller_info['member_id'];
                    $_REQUEST['designation'] = $controller_type.' controller';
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
                    $login_info_validation = $this->validator->controller_info_validator($controller_type."_controller");
                    if (!$login_info_validation['status']){
                        $return_object = $common->merge_return_objects($return_object,$login_info_validation);
                    }
                }
                else{
                    $return_object = $common->merge_return_objects($return_object,$next_seller_info);
                }

                if (!$common->error_in_object($return_object)){
                    $add_seller = $this->add_controller($controller_type."_controller");
                    if ($add_seller['status']){

                        /// requirement for customer
                        $next_customer_info = $this->retriever->next_member_id($controller_type);
                        if ($next_customer_info['status']){
                            $_REQUEST['member_id'] = $next_customer_info['member_id'];
                            $_REQUEST['company_name'] = $_REQUEST['name'];
                            $_REQUEST['bangla_company_name'] = $_REQUEST['name'];
                            $_REQUEST['address_line_1'] = $_REQUEST['address'];
                            $add_customer = $this->add_customer_vendor($controller_type);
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
                                    else{
                                        $sms = "Your mobile:".$_REQUEST['mobile'];
                                        $sms .= "\n Your password:".$password;
                                        $sms .= "\n From: ".$common->main_domain();
                                        $send_sms = $common->sms_sender($sms,$_REQUEST['mobile']);
                                        if ($send_sms['isError']){
                                            $return_object['messages'][] = "Login info SMS send failed";
                                        }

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


        function add_invoice_status($document_row_id,$status,$note=""){
            $columns = "document_row_id,status,active,time,note";
            $values = ":document_row_id,:status,:active,:time,:note";
            return $this->common->creator("invoice_status",$columns,$values,array(
                ":document_row_id" => $document_row_id,
                ":status" => $status,
                ":note" => $note,
                ":time" => $this->common->custom_time(),
                ":active" => 1
            ));
        }
        function add_invoice_bill(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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

            if ($common->logged_user_type() == "seller"){
                $_REQUEST['sender_id'] = $logged_user_id;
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
                    $join_quantities = $common->sql_in_maker($_REQUEST['quantity']);
                    $pricing_rule_items = $common->retriever("courier_pricing_rule_items","*","where id in($join_quantities) ",array(),true);
                    $document_type = $invoice_bill_data['document_type'];
                    $type_option = "courier";

                    try{

                        $document_sub_type = $type_option;
                        /// document date by issue date
                        $date_time = $common->custom_time();
                        if (isset($_REQUEST['issue_date'])){
                            $time = $common->text_date_time("H:i:s",$date_time);
                            $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                        }
                        $support_files = array();

                        $document_creator = $common->document_creator($document_type,$type_option,$logged_branch_id);
                        if ($document_creator){
                            $document_row_id = $document_creator["row_id"];
                            $document_id = $document_creator["document_id"];

                            $total_info = array(
                                "grand_total" => 0,
                                "net_payable_amount" => 0,
                                "round_amount" => 0,
                                "total_charge" => 0,
                                "total_rate" => 0,
                            );
                            $invoice_items = array();
                            foreach ($_REQUEST['name'] as $index => $name){
                                $quantity = 0;
                                $unit = $_REQUEST['quantity'][$index];
                                $charge = $_REQUEST['charge'][$index];
                                $rate = $_REQUEST['rate'][$index];
                                $item_price = $_REQUEST['item_price'][$index];
                                $cod = $_REQUEST['cash_on_delivery'][$index];

                                $filter = $common->filter_in_array($pricing_rule_items,array(
                                    "id" => $unit
                                ),false);
                                if ($filter){
                                    $quantity = $filter['unit'];
                                }
                                $invoice_items[] = array(
                                    ":document_row_id" => $document_row_id,
                                    ":name" => $name,
                                    ":unit_id" => $unit,
                                    ":quantity" => $quantity,
                                    ":rate" => $rate,
                                    ":item_price" => $item_price,
                                    ":charge" => $charge,
                                    ":cash_on_delivery" => $cod,
                                    ":active" => 1,
                                    ":time" => $common->custom_time(),
                                );


                                $total_info['total_charge'] += $charge;
                                if ($cod){
                                    $total_info['total_rate'] += $rate;
                                }

                            }

                            $total_info['grand_total'] = $total_info['total_charge'] + $total_info['total_rate'];
                            $round_info = $this->common->round($total_info['grand_total']);
                            $total_info['net_payable_amount'] = $round_info['amount'];
                            $total_info['round_amount'] = $round_info['round_amount'];

                            if ($invoice_bill_data['pickup_agent']){
                                $invoice_bill_data['instant_receive'] = 0;
                            }
                            $invoice_bill_sql_data = array(
                                ":document_row_id" => $document_row_id,
                                ":receiver_id" => $invoice_bill_data['receiver_id'],
                                ":sender_id" => $invoice_bill_data['sender_id'],
                                ":grand_total" => $total_info['grand_total'],
                                ":total_charge" => $total_info['total_charge'],
                                ":total_rate" => $total_info['total_rate'],
                                ":net_payable_amount" => $total_info['net_payable_amount'],
                                ":round_amount" => $total_info['round_amount'],
                                ":issue_date" => $invoice_bill_data['issue_date'],
                                ":payment_type" => $invoice_bill_data['payment_type'],
                                ":note" => $invoice_bill_data['note'],
                                ":memo_number" => $invoice_bill_data['memo_number'],
                                ":coordinator" => $invoice_bill_data['coordinator'],
                                ":pickup_agent" => $invoice_bill_data['pickup_agent'],
                                ":delivery_agent" => $invoice_bill_data['delivery_agent'],
                                ":instant_receive" => $invoice_bill_data['instant_receive'],
                                ":active" => 1,
                                ":time" => $date_time,
                                ":creator_id" => $logged_user_id,
                                ":shipping_address" => isset($_REQUEST['shipping_address']) ? $_REQUEST['shipping_address'] : "",
                                ":courier_area" => isset($_REQUEST['area']) ? $_REQUEST['area'] : "",
                                ":commission_percent" => 0,
                                ":total_commission" => 0,

                            );

                            $sender_info = array();
                            if ($invoice_bill_sql_data[':sender_id']){
                                $sender_info = $this->retriever->simple_controller_info($invoice_bill_sql_data[':sender_id']);
                            }

                            if($sender_info){
                                if ($common->logged_user_type() == "seller" and !$sender_info['parcel_create_permission'] ){
                                    $invoice_bill_sql_data[':active'] = 0;

                                }

                                $total_commission = 0;

                                $area_info = $this->retriever->courier_pricing_rule_info($invoice_bill_sql_data[':courier_area']);
                                if ($area_info['cod_charge']){
                                    foreach ($invoice_items as $item){
                                        if ($item[':cash_on_delivery']){
                                            $total_commission += $item[':rate'] * $sender_info['commission'] / 100;

                                        }
                                    }
                                }


                                $invoice_bill_sql_data[':total_commission'] = $total_commission;
                                $invoice_bill_sql_data[':commission_percent'] = $sender_info['commission'];
                            }

                            /// pickup agent not assign so create auto received status
                            if($invoice_bill_data['instant_receive']){
                                $save_review = $this->add_invoice_status($document_row_id,"received","From office");
                            }
                            elseif($invoice_bill_data['pickup_agent']){
                                $save_review = $this->add_invoice_status($document_row_id,"pickup_requested");
                            }

                            if ($invoice_bill_sql_data[':total_commission'] and !$sender_info){
                                $return_object['messages'][] = "Merchant required for cash on delivery";
                                return $return_object;
                            }


                            //// send invoice_bill data
                            $invoice_bill_columns = "document_row_id,sender_id,receiver_id,grand_total,net_payable_amount,round_amount,issue_date,note,active,time,creator_id,memo_number,courier_area,shipping_address,coordinator,total_charge,total_rate,payment_type,commission_percent,total_commission,delivery_agent,pickup_agent,instant_receive";
                            $invoice_bill_values = ":document_row_id,:sender_id,:receiver_id,:grand_total,:net_payable_amount,:round_amount,:issue_date,:note,:active,:time,:creator_id,:memo_number,:courier_area,:shipping_address,:coordinator,:total_charge,:total_rate,:payment_type,:commission_percent,:total_commission,:delivery_agent,:pickup_agent,:instant_receive";
                            $send = $common->creator("invoice_bills",$invoice_bill_columns,$invoice_bill_values,$invoice_bill_sql_data);
                            if ($send){
                                $item_columns = "document_row_id,name,unit_id,quantity,rate,active,time,charge,cash_on_delivery,item_price";
                                $item_values = ":document_row_id,:name,:unit_id,:quantity,:rate,:active,:time,:charge,:cash_on_delivery,:item_price";
                                $item_send = $common->creator("invoice_bill_items",$item_columns,$item_values,$invoice_items,true);
                                if ($item_send){

                                    $settings_instance = new Setting($common->connection);
                                    $settings_instance->update_property();
                                    if ($invoice_bill_data['sender_id']){
                                        $account_manager = new AccountsManager($common->connection,$document_id,$settings_instance->business_type_id,$logged_branch_id,1);

                                        $account_manager->add_registry(1,$invoice_bill_data['sender_id'] ,$invoice_bill_sql_data[':courier_area'],$invoice_bill_sql_data[':total_charge'],"Delivery charge - ".$document_creator['member_id'],'',$invoice_bill_data['receiver_id']);

                                        $account_manager->add_registry(2,$invoice_bill_data['sender_id'],$invoice_bill_sql_data[':courier_area'],$invoice_bill_sql_data[':total_commission'],"Cash on delivery commission",'',$invoice_bill_data['receiver_id'],$sender_info['commission']);

                                        $account_manager->execute();
                                    }


                                    /// stock accounts
                                    $account_manager = new AccountsManager($common->connection,$document_id,$settings_instance->stock_business_type_id,$logged_branch_id,1);

                                    $account_manager->add_registry(120,$invoice_bill_data['sender_id'] ,$invoice_bill_sql_data[':courier_area'],1,"Parcel create - ".$document_creator['member_id'],'',$invoice_bill_data['receiver_id']);
                                    $account_manager->add_registry(122,$invoice_bill_data['sender_id'] ,$invoice_bill_sql_data[':courier_area'],1,"Parcel create - ".$document_creator['member_id'],'',$invoice_bill_data['receiver_id']);

                                    $account_manager->execute();

                                    //upload support  image
                                    $support_document_files = $common->multiple_image_uploader("image","courier");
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
                                    /// save note  for last update by this logged user
                                    try{
                                        $helpers = array(
                                            "note" => $invoice_bill_sql_data[':note'],
                                        );
                                        $update = $common->update_document_helpers($helpers,'invoice',"courier");
                                        if (!$update){
                                            $return_object['errors'][] = "Note not update";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = "Last note not updated for ".$exception->getMessage();
                                    }

                                    $sql = "left join invoice_bills on invoice_bills.document_row_id = documents.id 
                                    left join customer_vendors as customer on customer.user_id = invoice_bills.receiver_id 
                                     where documents.id=:document_row_id";

                                    $columns = "documents.*,
                                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time,
                                    customer.name as receiver_name,customer.mobile as flag,invoice_bills.active as invoice_active
                                    ";
                                    $sql_data = array(
                                        ":document_row_id" => $document_row_id,
                                    );
                                    $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                    $return_object['data'] = $find;
                                    $return_object['status'] = 1;

                                }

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

        function add_payment_withdrawal(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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
            $validation = $this->validator->payment_withdrawal_info_validator();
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
                    $type_option = "payment_withdrawal";

                    try{
                        $receiver_info = $this->retriever->simple_controller_info($invoice_bill_data['receiver_id']);
                        if ($receiver_info){
                            if ($receiver_info['balance'] < $validation['data']['amount']){
                                $return_object['messages'][] =  "Insufficient receiver balance and not more than ".$receiver_info['balance'];
                            }
                        }
                        else{
                            $return_object['messages'][] =  "Receiver info not found";

                        }

                        if ($this->common->error_in_object($return_object)){
                            return $return_object;
                        }
                        /// document date by issue date
                        $date_time = $common->custom_time();
                        if (isset($_REQUEST['issue_date'])){
                            $time = $common->text_date_time("H:i:s",$date_time);
                            $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
                        }
                        $support_files = array();

                        $document_creator = $common->document_creator($document_type,$type_option,$logged_branch_id);
                        if ($document_creator){
                            $document_row_id = $document_creator["row_id"];
                            $document_id = $document_creator["document_id"];

                            $active = 2;
                            $time = $this->common->custom_time();

                            if ($validation['data']['issue_date']){
                                $time = $validation['data']['issue_date']." 00:00:00";
                            }

                            $columns = "document_row_id,user_id,description,amount,time,active";
                            $values = ":document_row_id,:user_id,:description,:amount,:time,:active";
                            $save = $common->creator("withdrawals",$columns,$values,array(
                                ":document_row_id" => $document_row_id,
                                ":user_id" => $validation['data']['receiver_id'],
                                ":description" => $validation['data']['note'],
                                ":amount" => $validation['data']['amount'],
                                ":time" => $time,
                                ":active" => $active,
                            ));


                            $bank_info = (new AccountHead($this->common->connection))->bank_type_head($validation['data']['bank_id']);

                            if ($bank_info){

                                $_REQUEST['document_type'] = $document_type;
                                $_REQUEST['document_sub_type'] = $type_option;
                                $_REQUEST['bank_type'] = $bank_info['bank_type'];
                                $_REQUEST['payment_mode'] = $bank_info['bank_type'];
                                $_REQUEST['amount'] = $validation['data']['amount'];
                                $_REQUEST['document_row_id'] = $document_row_id;

                                if ($bank_info['balance'] < $validation['data']['amount']){
                                    $return_object['messages'][] =  "Insufficient bank balance and not more than ".$bank_info['balance'];
                                }
                                else{
                                    $payment = $this->payment();
                                    if (!$payment['status']){
                                        $return_object = $common->merge_return_objects($return_object,$payment);
                                    }
                                    else{
                                        $active = 1;
                                        if ($payment['reconciliation']){
                                            $active = 0;
                                        }

                                        $this->common->modifier("withdrawals","active=:active where document_row_id = :document_row_id",array(
                                            ":active" => $active,
                                            ":document_row_id" => $document_row_id
                                        ));




                                        //upload support  image
                                        $support_document_files = $common->multiple_image_uploader("image","courier");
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

                                        $sql = "left join withdrawals on withdrawals.document_row_id = documents.id 
                                        left join controllers as customer on customer.user_id = withdrawals.user_id 
                                        left join tags on tags.id = customer.department 
                                         where documents.id=:document_row_id";

                                        $columns = "documents.*,
                                        concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time,
                                        customer.name as receiver_name,
                                        case when tags.id is null then customer.mobile else tags.tag end as flag
                                        ,withdrawals.active as withdrawal_active
                                        ";
                                        $sql_data = array(
                                            ":document_row_id" => $document_row_id,
                                        );
                                        $find = $common->retriever("documents",$columns,$sql,$sql_data);
                                        $return_object['data'] = $find;
                                        $return_object['status'] = 1;

                                    }
                                }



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

        function pickup_confirm($document_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            try{
                $status = 'picked';
                $before_status = $this->common->retriever("invoice_status","invoice_status.id",
                    "left join documents on documents.id = invoice_status.document_row_id 
                    where documents.document_id = :id and invoice_status.status = :status",array(
                    ":status" => $status,
                    ":id" => $document_id
                ));

                if ($before_status){
                    $return_object['status'] = 1;
                    $return_object['messages'][] = "Already assigned";
                    return $return_object;
                }


                $update_sql = "pickup_status=:status where document_id=:id";
                $update_sql_data = array(
                    ":status" => "picked",
                    ":id" => $document_id
                );

                $update = $this->common->modifier("documents",$update_sql,$update_sql_data);
                if (!$update){
                    $return_object['errors'][] = "Pickup not update";
                }
                else{
                    $document_info = $this->common->retriever("documents","documents.id",
                        "
                            where documents.document_id = :id",array(
                            ":id" => $document_id
                        ));

                    $this->add_invoice_status($document_info['id'],"picked");
                    $activity_name = "pickup";

                    $assign_activity = $this->common->add_activities($activity_name,$document_id);
                    if (!$assign_activity){
                        $return_object['errors'][] = "Activity not saved";
                    }
                    else{
                        $return_object['status'] = 1;
                    }
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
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

        function invoice_confirm(){
            $return_object = array(
                "status" => 0,
                "assign" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            $validation = $this->validator->status_change_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $document_row_id = $_REQUEST['document_row_id'];
                $code = $_REQUEST['code'] ?? '';
                $sql = "left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join documents on documents.id = invoice_bills.document_row_id 
                where invoice_bills.document_row_id = :document_row_id";
                $invoice_info = $this->common->retriever("invoice_bills",
                    "customer_vendors.mobile,invoice_bills.confirm,
                invoice_bills.confirmation_code,invoice_bills.confirmation_expire,invoice_bills.total_return,
                invoice_bills.delivery_agent,invoice_bills.total_charge,
                invoice_bills.receiver_id,
                invoice_bills.sender_id,
                invoice_bills.courier_area,
                documents.branch_id,
                documents.document_id,documents.member_id,
                        documents.payment_status,
                        documents.type as document_type,
                        documents.type_option as document_sub_type
                
                ",
                    $sql,array(
                    ":document_row_id" => $document_row_id
                ));
                if ($invoice_info){
                    $retriever = new retrieve($this->common->connection);
                    $software_info = $retriever->software_info(false,false,$retriever->settings_need_false_keys(
                        array(
                            "sms" => true,
                            "basic" => true
                        )
                    ));

                    $confirm = false;

                    if (!$software_info['end_user_delivery_confirmation']){
                        $confirm = true;
                    }
                    else{
                        if ($invoice_info['confirmation_expire'] < $common->custom_time()){
                            $return_object['messages'][] = "Expired code";
                        }
                        elseif($invoice_info['confirm']){
                            $return_object['messages'][] = "Already confirmed";
                        }
                        elseif($invoice_info['confirmation_code'] != $code){
                            $return_object['messages'][] = "Code not matched";
                        }
                        else{
                            $confirm = true;
                        }
                    }

                    if ($confirm){
                        try{
                            $sale_info = $invoice_info;

                            if ($sale_info['delivery_agent']){
                                $agent_info = $this->retriever->simple_controller_info($sale_info['delivery_agent']);
                                if ($agent_info){
                                    $commission = $sale_info['total_charge'] * $agent_info['delivery_commission'] / 100;
                                    $settings = new Setting($this->common->connection);
                                    $settings->update_property();
                                    $account_manager = new AccountsManager($this->common->connection,$sale_info['document_id'],$settings->business_type_id,$sale_info['branch_id'],1);

                                    $account_manager->add_registry(7,$sale_info['delivery_agent'],'',$commission,"Delivery commission - ".$sale_info['member_id'],'',$sale_info['receiver_id'],$sale_info['total_charge']);

                                    if ($sale_info['total_return'] and $agent_info['return_commission']){
                                        $return_commission = (new NumberAction())->amount($sale_info['total_return'] * $agent_info['return_commission'] / 100);
                                        $account_manager->add_registry(6,$sale_info['delivery_agent'],'',$return_commission,"Delivery return fine commission - ".$sale_info['member_id'],'',$sale_info['receiver_id'],$sale_info['total_return']);

                                    }
                                    $result = $account_manager->execute();
                                    if (!$result->status){
                                        $return_object = $this->common->merge_return_objects($return_object,$result->conclusion());
                                    }
                                }

                            }
                            
                            $sql = "confirm = :status where document_row_id = :document_row_id ";
                            $update = $this->common->modifier("invoice_bills",$sql,array(
                                ":status" => 1,
                                ":document_row_id" => $document_row_id
                            ));

                            if ($update){
                                $save_review = $this->add_invoice_status($document_row_id,"delivered");


                                /// stock accounts
                                $settings_instance = new Setting($common->connection);
                                $settings_instance->update_property();
                                $account_manager = new AccountsManager($common->connection,$invoice_info['document_id'],$settings_instance->stock_business_type_id,$invoice_info['branch_id'],1);

                                $account_manager->add_registry(121,$invoice_info['sender_id'] ,$invoice_info['courier_area'],1,"Parcel delivered - ".$invoice_info['member_id'],'',$invoice_info['receiver_id']);

                                $account_manager->execute();




                                $controller_info = $retriever->customer_vendor_info($invoice_info['receiver_id']);
                                if ($controller_info){

                                    $branch_info = $retriever->branch_info($this->common->logged_branch_id());


                                    $sms_param_instance = new SMSParams();
                                    $sms_param_instance->company_name = $software_info['company_name'];
                                    $sms_param_instance->branch_name = $branch_info['name'];
                                    $sms_param_instance->user_name = $controller_info['name'];
                                    $sms_param_instance->document_number = $sale_info['member_id'];
                                    $sms_param_instance->document_type = $sale_info['document_type'];
                                    $sms_param_instance->document_sub_type = $sale_info['document_sub_type'];
                                    $sms_param_instance->payment_status = $sale_info['payment_status'];
                                    $sms_param_instance->total_amount = $sale_info['total_charge'];
                                    $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/".$sms_param_instance->document_type."/".$sms_param_instance->document_sub_type."/".$sale_info['document_id'];


                                    (new SMS($this->common->connection))->send($controller_info['mobile'],$software_info['parcel_delivered'],$sms_param_instance->get_data());
                                }


                            }
                            else{
                                $return_object['errors'][] = "Invoice status update failed";
                            }

                            $update_sql = "delivery_status=:status where id=:id";
                            $update_sql_data = array(
                                ":status" => "delivered",
                                ":id" => $document_row_id
                            );

                            $update = $this->common->modifier("documents",$update_sql,$update_sql_data);
                            if (!$update){
                                $return_object['errors'][] = "Delivery not update";
                            }


                            $activity_name = "delivery";

                            $assign_activity = $this->common->add_activities($activity_name,$sale_info['document_id']);
                            if (!$assign_activity){
                                $return_object['errors'][] = "Activity not saved";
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

            return $return_object;
        }

        function invoice_status_change(){
            $return_object = array(
                "status" => 0,
                "assign" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validation = $this->validator->status_change_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $status = $_REQUEST['status'];
                $document_row_id = $_REQUEST['document_row_id'];
                $before_status = $common->retriever("invoice_status","id","where document_row_id = :id and status = :status",array(
                    ":status" => $status,
                    ":id" => $document_row_id
                ));
                if (!$_REQUEST['status']){
                    $return_object['status'] = 1;
                    return $return_object;
                }
                if ($before_status){
                    $return_object['status'] = 1;
                    $return_object['messages'][] = "Already assigned";
                    return $return_object;
                }

                try{

                    $sale_info = array();

                    if ($status == "received"){
                        $sale_info = $this->common->retriever("documents","invoice_bills.pickup_agent,invoice_bills.receiver_id,invoice_bills.delivery_agent,invoice_bills.total_charge,
                        documents.branch_id,
                        documents.document_id,
                        documents.payment_status,
                        documents.type as document_type,
                        documents.type_option as document_sub_type,
                        documents.member_id",
                            "
                            left join invoice_bills on invoice_bills.document_row_id = documents.id 
                            where documents.id = :document_id
                        ",array(
                                ":document_id" => $document_row_id
                            ));

                        $controller_info = $this->retriever->customer_vendor_info($sale_info['receiver_id']);
                        if ($controller_info){

                            $branch_info = $this->retriever->branch_info($this->common->logged_branch_id());
                            $software_info = $this->retriever->software_info(false,false,$this->retriever->settings_need_false_keys(
                                array(
                                    "sms" => true,
                                    "basic" => true
                                )
                            ));

                            $sms_param_instance = new SMSParams();
                            $sms_param_instance->company_name = $software_info['company_name'];
                            $sms_param_instance->branch_name = $branch_info['name'];
                            $sms_param_instance->user_name = $controller_info['name'];
                            $sms_param_instance->document_number = $sale_info['member_id'];
                            $sms_param_instance->document_type = $sale_info['document_type'];
                            $sms_param_instance->document_sub_type = $sale_info['document_sub_type'];
                            $sms_param_instance->payment_status = $sale_info['payment_status'];
                            $sms_param_instance->total_amount = $sale_info['total_charge'];

                            $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/".$sms_param_instance->document_type."/".$sms_param_instance->document_sub_type."/".$sale_info['document_id'];


                            (new SMS($this->common->connection))->send($controller_info['mobile'],$software_info['parcel_received'],$sms_param_instance->get_data());
                        }



                        if ($sale_info['pickup_agent']){
                            $agent_info = $this->retriever->simple_controller_info($sale_info['pickup_agent']);
                            if ($agent_info){
                                $commission = $sale_info['total_charge'] * $agent_info['pickup_commission'] / 100;
                                $settings = new Setting($this->common->connection);
                                $settings->update_property();
                                $account_manager = new AccountsManager($this->common->connection,$sale_info['document_id'],$settings->business_type_id,$sale_info['branch_id'],1);
                                $account_manager->add_registry(4,$sale_info['pickup_agent'],'',$commission,"Pickup commission - ".$sale_info['member_id'],'',$sale_info['receiver_id'],$sale_info['total_charge']);
                                $result = $account_manager->execute();
                                if (!$result->status){
                                    $return_object = $this->common->merge_return_objects($return_object,$result->conclusion());
                                }
                            }

                        }

                    }
                    elseif ($status == "shipped"){
                        $sale_info = $this->common->retriever("documents","invoice_bills.delivery_agent,invoice_bills.sender_id,invoice_bills.receiver_id,invoice_bills.delivery_agent,invoice_bills.total_charge,documents.branch_id,documents.document_id,
                        documents.payment_status,
                        documents.type as document_type,
                        documents.type_option as document_sub_type,
                        documents.member_id",
                            "
                            left join invoice_bills on invoice_bills.document_row_id = documents.id 
                            where documents.id = :document_id
                        ",array(
                                ":document_id" => $document_row_id
                            ));
                        
                        if (!$sale_info['delivery_agent']){
                            $return_object['messages'][] = "Delivery agent not set of ".$sale_info['member_id'];
                            return $return_object;
                        }

                        $controller_info = $this->retriever->customer_vendor_info($sale_info['receiver_id']);
                        if ($controller_info){

                            $branch_info = $this->retriever->branch_info($this->common->logged_branch_id());
                            $software_info = $this->retriever->software_info(false,false,$this->retriever->settings_need_false_keys(
                                array(
                                    "sms" => true,
                                    "basic" => true
                                )
                            ));

                            $sms_param_instance = new SMSParams();
                            $sms_param_instance->company_name = $software_info['company_name'];
                            $sms_param_instance->branch_name = $branch_info['name'];
                            $sms_param_instance->user_name = $controller_info['name'];
                            $sms_param_instance->document_number = $sale_info['member_id'];
                            $sms_param_instance->document_type = $sale_info['document_type'];
                            $sms_param_instance->document_sub_type = $sale_info['document_sub_type'];
                            $sms_param_instance->payment_status = $sale_info['payment_status'];
                            $sms_param_instance->total_amount = $sale_info['total_charge'];

                            $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/".$sms_param_instance->document_type."/".$sms_param_instance->document_sub_type."/".$sale_info['document_id'];


                            (new SMS($this->common->connection))->send($controller_info['mobile'],$software_info['parcel_shipped'],$sms_param_instance->get_data());
                        }



                        $settings = new Setting($this->common->connection);
                        $settings->update_property();
                        $account_manager = new AccountsManager($this->common->connection,$sale_info['document_id'],$settings->business_type_id,$sale_info['branch_id'],1);


                        if (!$sale_info['sender_id']){
                            $account_manager->add_registry(1,$sale_info['delivery_agent'],'',$sale_info['total_charge'],"Delivery charge - ".$sale_info['member_id'],'',$sale_info['receiver_id']);

                        }

                        $result = $account_manager->execute();
                        if (!$result->status){
                            $return_object = $this->common->merge_return_objects($return_object,$result->conclusion());
                        }

                    }


                    if (!$common->error_in_object($return_object)){
                        $note = "";
                        $save_review = $this->add_invoice_status($document_row_id,$status,$note);

                        $assign_activity = $this->common->add_activities($status,$document_row_id);
                        if (!$assign_activity){
                            $return_object['errors'][] = "Activity not saved";
                        }


                        if ($save_review){
                            $return_object['messages'][] = "Save successfully";
                            $return_object['status'] = 1;
                            $return_object['assign'] = 1;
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

        function add_receipt(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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

            require_once PROJECT_ROOT."controllers/handler/security.php";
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
        function add_vendor_wallet_withdrawal(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $passed = $this;

            $original_connection = $common->connection;

            require_once PROJECT_ROOT."controllers/handler/security.php";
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
            $_REQUEST['issue_date'] = date("Y-m-d");

            $_REQUEST['receiver_id'] = $this->retriever->get_customer_id_by_controller_id($logged_user_id);
            $validation = $this->validator->vendor_withdrawal_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else {

                try{
                    $account_info = $this->retriever->get_customer_by_controller($logged_user_id);

                    if ($account_info['balance'] < $validation['data'][':amount']){
                        $return_object['messages'][] = "Insufficient Balance";
                    }
                    else{
                        $document_creator = $common->document_creator("withdrawal","merchant");
                        if ($document_creator) {
                            $document_row_id = $document_creator["row_id"];
                            $data = $validation['data'];
                            $data[':document_row_id'] = $document_row_id;
                            $columns = "document_row_id,user_id,description,amount,time,active";
                            $values = ":document_row_id,:user_id,:description,:amount,:time,:active";

                            $save = $common->creator("withdrawals",$columns,$values,$data);
                            if(!$save){
                                $return_object['errors'][] = "vendor withdrawal data not saved";
                            }
                            else{
                                $return_object['Added successfully'] = 1;
                                $return_object['status'] = 1;
                            }


                        }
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
        function add_worker_wallet_withdrawal(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $retriever = $this->retriever;
            $passed = $this;

            $original_connection = $common->connection;

            require_once PROJECT_ROOT."controllers/handler/security.php";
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
            $_REQUEST['receiver_id'] = $logged_user_id;
            $validation = $this->validator->worker_withdrawal_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else {

                try{
                    $worker_info = $this->retriever->simple_controller_info($logged_user_id);
                    if ($worker_info['balance'] < $validation['data'][':amount']){
                        $return_object['messages'][] = "Insufficient Balance";
                    }
                    else{
                        $document_creator = $common->document_creator("withdrawal","rider");
                        if ($document_creator) {
                            $document_row_id = $document_creator["row_id"];

                            $data = $validation['data'];
                            $data[':document_row_id'] = $document_row_id;
                            $columns = "document_row_id,user_id,description,amount,time,active";
                            $values = ":document_row_id,:user_id,:description,:amount,:time,:active";
                            $save = $common->creator("withdrawals",$columns,$values,$data);
                            if(!$save){
                                $return_object['errors'][] = "worker withdrawal data not saved";
                            }
                            else{
                                $return_object['Added successfully'] = 1;
                                $return_object['status'] = 1;
                            }

                        }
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
                $document_row_id = $_REQUEST['document_row_id'];
                $amount = $_REQUEST['amount'];

                $input_amount = $_REQUEST['amount'];
                $return_amount_type = $_REQUEST['return_amount_type'];


                $sql = "left join documents on documents.id = invoice_bills.document_row_id 
                    left join invoice_bill_returns on invoice_bill_returns.document_row_id = invoice_bills.document_row_id 
                    where invoice_bills.document_row_id = :id";
                $sql_columns = "invoice_bills.total_return,documents.delivery_status,documents.document_id,
                    case when invoice_bill_returns.id is null then 'no' else 'yes' end as return_available, 
                    invoice_bills.receiver_id,invoice_bills.sender_id,invoice_bills.courier_area,
                    invoice_bills.total_rate,
                    invoice_bills.total_charge,
                    invoice_bills.delivery_agent,
                    documents.branch_id,
                    documents.member_id,
                    documents.payment_status,
                    documents.type as document_type,
                    documents.type_option as document_sub_type
                    ";
                $invoice_info = $common->retriever("invoice_bills", $sql_columns,$sql,array(
                    ":id" => $document_row_id
                ));

                if ($invoice_info){
                    if($return_amount_type == "percent"){
                        $amount = (new NumberAction())->amount(($invoice_info['total_charge'] * $input_amount) / 100);
                    };

                    if ($invoice_info['return_available'] == 'yes' or $invoice_info['total_return']){
                        $return_object['messages'][] = "Return already available";
                    }
                    elseif ($invoice_info['delivery_status'] == "delivered"){
                        $return_object['messages'][] = "Return not possible. Because invoice already delivered";
                    }
                    else{
                        try{
                            $columns = "document_row_id,amount,active,time,creator,input_amount,input_amount_type";
                            $values = ":document_row_id,:amount,:active,:time,:creator,:input_amount,:input_amount_type";
                            $save = $common->creator("invoice_bill_returns",$columns,$values,array(
                                ":document_row_id" => $document_row_id,
                                ":time" => $common->custom_time(),
                                ":amount" => $amount,
                                ":active" => 1,
                                ":creator" => $common->logged_user_id(),
                                ":input_amount" => $input_amount,
                                ":input_amount_type" => $return_amount_type,
                            ));
                            if($save){

                                $modify = $common->modifier("invoice_bills",
                                    "total_return = total_return + :amount,
                                net_payable_amount = net_payable_amount + :return_amount, 
                                grand_total = grand_total + :too_grand_amount, 
                                total_charge = total_charge + :too_total_charge 
                                where document_row_id = :id",array(
                                    ":id" => $document_row_id,
                                    ":amount" => $amount,
                                    ":return_amount" => $amount,
                                    ":too_grand_amount" => $amount,
                                    ":too_total_charge" => $amount,
                                ));

                                $assign_payment_status = $common->assign_payment_status($document_row_id);

                                $this->add_invoice_status($document_row_id,"return");

                                /// stock accounts
                                $settings_instance = new Setting($common->connection);
                                $settings_instance->update_property();
                                $account_manager = new AccountsManager($common->connection,$invoice_info['document_id'],$settings_instance->stock_business_type_id,$invoice_info['branch_id'],1);

                                $account_manager->add_registry(123,$invoice_info['sender_id'] ,$invoice_info['courier_area'],1,"Parcel return - ".$invoice_info['member_id'],'',$invoice_info['receiver_id']);

                                $account_manager->execute();



                                $retriever = new retrieve($this->common->connection);

                                $controller_info = $retriever->customer_vendor_info($invoice_info['receiver_id']);
                                if ($controller_info){

                                    $branch_info = $retriever->branch_info($this->common->logged_branch_id());
                                    $software_info = $retriever->software_info(false,false,$retriever->settings_need_false_keys(
                                        array(
                                            "sms" => true,
                                            "basic" => true
                                        )
                                    ));

                                    $sms_param_instance = new SMSParams();
                                    $sms_param_instance->company_name = $software_info['company_name'];
                                    $sms_param_instance->branch_name = $branch_info['name'];
                                    $sms_param_instance->user_name = $controller_info['name'];
                                    $sms_param_instance->document_number = $invoice_info['member_id'];
                                    $sms_param_instance->document_type = $invoice_info['document_type'];
                                    $sms_param_instance->document_sub_type = $invoice_info['document_sub_type'];
                                    $sms_param_instance->payment_status = $invoice_info['payment_status'];
                                    $sms_param_instance->total_amount = $invoice_info['total_charge'];
                                    $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/".$sms_param_instance->document_type."/".$sms_param_instance->document_sub_type."/".$invoice_info['document_id'];


                                    (new SMS($this->common->connection))->send($controller_info['mobile'],$software_info['parcel_return'],$sms_param_instance->get_data());

                                }



                                $sale_info = $invoice_info;

                                $account_manager = new AccountsManager($this->common->connection,$sale_info['document_id'],$settings->business_type_id,$sale_info['branch_id'],1);
                                $account_manager->add_registry(5,$invoice_info['sender_id'] ? $invoice_info['sender_id'] : $invoice_info['delivery_agent'],'',$amount,"Return fine - ".$sale_info['member_id'],'','',0);
                                $result = $account_manager->execute();
                                if (!$result->status){
                                    $return_object = $this->common->merge_return_objects($return_object,$result->conclusion());
                                }


                                $return_object['status'] = 1;


                            }
                            else{
                                $return_object['errors'][] = "Return failed";
                            }


                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                }
                else{
                    $return_object['errors'][] = "Document not found $document_row_id";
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
            require_once PROJECT_ROOT."controllers/handler/security.php";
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
            require_once PROJECT_ROOT."controllers/handler/security.php";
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
                require_once PROJECT_ROOT."controllers/handler/security.php";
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
                    $columns = "invoice_bills.*,invoice_bills.delivery_agent as receiver_id";
                    $table_name = "invoice_bills";
                    $activity_name = "parcel_payment";
                    if (isset($_REQUEST['document_sub_type'])){
                        $document_sub_type = $_REQUEST['document_sub_type'];

                        if ($document_type == "withdrawal"){
                            $table_name = "withdrawals";
                            $activity_name = 'withdrawal_payment';
                            $sql = "
                            where withdrawals.document_row_id=:document_row_id";
                            $columns = "withdrawals.*,withdrawals.user_id as receiver_id";
                        }


                    }

                    $document_info = $common->retriever($table_name,$columns,$sql,$sql_data);

                    if ($document_info){
                        $total_paid_amount = $document_info['total_paid_amount'] ?? 0;
                        $net_payable_amount = $document_info['net_payable_amount'] ?? 0;
                        if ($document_type == "withdrawal"){
                            $net_payable_amount = $document_info['amount'];
                        }

                        $payment_amount = $net_payable_amount - $total_paid_amount;

                        if ($payment_amount < $amount ){
                            $return_object['messages'][] = "Amount must be equivalent of $payment_amount";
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
//                                    try{
//                                        $assign_activity = $common->add_activities($activity_name,$request_row_id);
//                                        if (!$assign_activity){
//                                            $return_object['errors'][] = "Activity not saved";
//                                        }
//                                    }catch (Exception $exception){
//                                        $return_object['errors'][] = $exception->getMessage();
//                                    }

                                    if (!$bank_reconciliation){
                                        try{
                                            $return_object['reconciliation'] = 0;
                                            $document_raw_info = $common->retriever("documents","document_id","where id = :id ",array(
                                                ":id" => $document_row_id
                                            ));

                                            $document_info['sender_id'] = $document_info['sender_id'] ?? '';
                                            $model = array(
                                                "amount" => $amount,
                                                "receiver_id" => $document_info['sender_id'] ? $document_info['sender_id'] : $document_info['receiver_id'],
                                                "request_row_id" => $request_row_id,
                                                "document_of" => $document_row_id,
                                                "document_id" => $document_raw_info['document_id'],
                                                "document_sub_type" => $document_type_option,
                                                "document_type" => $document_type,
                                                "bank_type" => $bank_type,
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
                                        $return_object['reconciliation'] = 1;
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
                require_once PROJECT_ROOT."controllers/handler/security.php";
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

        function add_transport(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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

        function import_customers(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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
                    $stage_columns = "name,time,active,cod_charge";
                    $stage_values = ":name,:time,:active,:cod";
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
        function add_delete_reason(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            require_once PROJECT_ROOT."controllers/handler/security.php";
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




    }
    class accounts_passed{

        function import_chart_of_accounts(){
            return (new ImportAccountsRequirement())->import()->conclusion();

        }
        function import_bank_cash(){
            return (new ImportBankCash())->add()->conclusion();

        }
        function accounts_head_map(){
            $document_type_id = $_REQUEST['document_type_option_id'] ?? 0;
            $account_id = $_REQUEST['account_id'] ?? 0;
            $document_element_id = $_REQUEST['document_element_id'] ?? 0;
            $request_instance = new AccountHeadMap();
            $request_instance->update_properties($document_type_id,$account_id,$document_element_id);
            return $request_instance->assign()->conclusion();
        }


        function add_map_source($source_type,$check_exist=false){

            $result = array();
            $parent_id = $_REQUEST['parent_id'] ?? 0;
            if ($parent_id == 'start'){
                $request_instance = new PrimaryAccount();
                $result = $request_instance->add()->conclusion();
            }
            else{
                $request_instance = new SecondaryAccount();
                $result = $request_instance->add()->conclusion();
            }

            return $result;


        }
        public function bank_balance_increment(){
            return (new BankCashBalanceIncrement())->balance_increment()->conclusion();
        }
        function add_business_category(){
            $request_instance = new BusinessType();
            return $request_instance->add()->conclusion();

        }

        function accounts_type_add_from_chart_of_account($accounts_map){
            $request_instance = new AccountHead();
            return $request_instance->add()->conclusion();
        }

    }
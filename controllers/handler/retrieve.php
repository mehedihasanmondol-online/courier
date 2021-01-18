<?php
    require_once(project_root."controllers/packages/vendor/autoload.php");
    class retrieve{
        public $connection_status;
        public $common;
        public $initial_data;
        function __construct($connection_object = null)
        {
            $common = new common($connection_object);
            $initial = new initial_data($connection_object);
            $this->common = $common;
            $this->initial_data = $initial;
            $this->connection_status = $common->connection_status;
        }

        function basic_info(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_user_id = "";

            $all_info = array();
            // table schema for pwa
//            $table_schema = $this->common->db_tables_schema();
//            $all_info['tables_schema'] = $table_schema;
            // id types
            $software_info = $this->software_info(false,false,
                $this->settings_need_false_keys(array(
                    "basic" => true,
                    "pos" => true,
                    "accounts" => true,
                ))
            );

            $sub_domain = $this->common->sub_domain();
            $is_main_domain = $this->common->is_main_domain();
            $all_info['is_main_domain'] = $is_main_domain;
            $all_info['main_domain'] = $this->common->main_domain();
            $all_info['site_protocol'] = $this->common->site_protocol();
            $all_info['sub_domain'] = $sub_domain;
            $all_info['company_balance'] = -1;
            $accounts_map_info = $this->accounts_map_info($software_info['accounts_map']);

            if ($accounts_map_info){
                $all_info['accounts_map'] = $accounts_map_info['id'];
                $all_info['accounts_category'] = $accounts_map_info['accounts_category'];

                $_SESSION['accounts_map'] = $accounts_map_info['id'];
                $_SESSION['accounts_category'] = $accounts_map_info['accounts_category'];
            }

            $all_info['company_balance'] = -1;
            $all_info['sales_taxes_category_id'] = $this->sales_taxes_category_id();
            if (!$is_main_domain){
                $sub_domain_info = $this->sub_domain_info($sub_domain);
                if ($sub_domain_info){
                    $all_info['company_balance'] = $sub_domain_info['balance'];
                }
            }
            $id_types = $this->common->id_type();
            $all_info['id_types'] = $id_types;
            $all_info['id_type_option'] = $this->common->id_type_option();
            $all_info['member_id_prefix'] = $this->common->member_id_prefix();
            /// for sub domain
            $referral_token = "";
            if (isset($_SESSION['referral_token'])){
                $referral_token = $_SESSION['referral_token'];
            }
            $all_info['referral_token'] = $referral_token;
            //permission parts
            $all_info['permission_parts'] = $this->initial_data->admin_permission_parts();
            //software information


            $all_info['software_info'] = $software_info;
            $all_info['user_settings'] = $this->settings_by_controller();
            //document types
            $all_info['document_types'] = $this->initial_data->document_types();
            if ($is_main_domain){
                $all_info['cron_types'] = $this->initial_data->cron_types();
            }
            // estimated workers types
//            $all_info['estimated_worker_types'] = $this->initial_data->estimate_worker_types();
            $all_info['bank_cash_types'] = $this->initial_data->bank_cash_types();
            $all_info['payment_modes'] = $this->initial_data->payment_modes();
            $controller_info = array();
            // if logged exist get the logged user information
            if (isset($_SESSION['logged_user_id'])){
                $logged_user_id = $_SESSION['logged_user_id'];
                $controller_info = $this->controller_info($logged_user_id);
                if ($controller_info){
                    $all_info['logged_user'] = $controller_info;
                    $all_info['logged_user_id'] = $logged_user_id;
                    if(isset($controller_info['customer_id'])){
                        $_SESSION['logged_customer_id'] = $controller_info['customer_id'];
                    }
                }
                if (isset($_SESSION['activate_user_id'])){
                    $activate_user_id = $_SESSION['activate_user_id'];
                    $user_info = $this->controller_info($activate_user_id);
                    if ($user_info){
                        $all_info['activate_worker'] = $user_info;
                    }
                }

            }


            /// estimate branches for controller switch option
            $sql = " where branches.active = :active";
            $sql_data = array(
                ":active" => 1
            );
            if ($logged_user_id){
                $user_id_type = $this->common->id_type_name($logged_user_id);
                if ($user_id_type != "system_designer"){
                    if ($software_info['multiple_branch']){

                        $sql = "inner join accesses on accesses.value = branches.branch_id 
                        where branches.active = :active and accesses.user_id = :logged_user_id and 
                        accesses.type=:access_type and accesses.active=:access_active";
//                      echo $sql;
                        $sql_data = array(
                            ":active" => 1,
                            ":access_active" => 1,
                            ":logged_user_id" => $logged_user_id,
                            ":access_type" => "permission_branch"
                        );
                    }

                }
            }

            $branches = $this->common->retriever("branches","branch_id,name",$sql,$sql_data,true);

            //if multiple branch switch off then first branch automatic select
            if ($branches and !$this->common->logged_branch_id() and $logged_user_id and !$software_info['multiple_branch']){
                $first_branch = $branches[0];
                $passed = new passed($this->common->connection);
                $first_branch_id = $first_branch['branch_id'];
                $activate_branch = $passed->activate_branch($first_branch_id);
                $return_object = $this->common->merge_return_objects($return_object,$activate_branch);
                $_SESSION['logged_branch_id'] = $first_branch_id;

            }

            $all_info['branches'] = $branches;

            $last_branch = $this->common->get_last_update_value("activate_branch",$logged_user_id);
            $all_info['last_activate_branch'] = $last_branch;
            if ($last_branch){
                $_SESSION['logged_branch_id'] = $last_branch;
            }
            elseif($branches){
                $_SESSION['logged_branch_id'] = $branches[0]['branch_id'];
                $all_info['last_activate_branch'] = $branches[0]['branch_id'];

            }


            if (!$controller_info){
                unset($_SESSION['logged_branch_id']);

            }
            if (isset($_SESSION['logged_branch_id'])){
                $branch_id = $_SESSION['logged_branch_id'];
                $all_info['logged_branch_id'] = $branch_id;
                $all_info['logged_branch'] = $this->branch_info($branch_id);
            }

            $return_object['basic_info'] = $all_info;
            $return_object['status'] = 1;
            return $return_object;

        }
        function controller_info($user_id,$member_id = false){
            $sql = "left join tags as des on des.id=controllers.designation 
            left join tags as blood on blood.id=controllers.blood_group 
            left join tags as department on department.id=controllers.department 
            left join referrer_tokens on referrer_tokens.user_id = controllers.user_id 
              where controllers.id > :id 
              ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and controllers.member_id = :member_id";
                $data[':member_id'] = $user_id;
            }
            else{
                $sql .= " and controllers.user_id = :user_id";
                $data[':user_id'] = $user_id;
            }
            $columns = "controllers.*,
            des.tag as designation,
            des.id as designation_id,
            blood.tag as blood_group,
            blood.id as blood_group_id,
            department.tag as department,referrer_tokens.token,
            department.id as department_id";
            $user_info = $this->common->retriever("controllers",$columns,$sql,$data);
            if ($user_info){
                unset($user_info['password']);
                $user_id = $user_info['user_id'];
                $mobile_number = $user_info['mobile'];
                if (strlen($mobile_number) == 10){
                    $user_info['mobile'] = "0".$mobile_number;
                }
                /// check the user type admin possibility. if its true , then get access menus and permission part rights

                ///get access menus
                $sql = "where user_id=:user_id and type=:type and type_option=:type_option and active=:active";
                $sql_data = array(
                    ":user_id" => $user_id,
                    ":type" => "access_menu",
                    ":type_option" => "admin",
                    ":active" => 1
                );
                $access_menus = $this->common->retriever("accesses","value",$sql,$sql_data,true);
                $user_info["access_menus"] = $access_menus;

                $user_id_type_name = $this->common->id_type_name($user_id);
                if ($user_id_type_name){
                    if ($user_id_type_name != "admin" and $user_id_type_name != "system_designer"){
                        $estimate_menus = $this->initial_data->estimated_access_menus($user_id_type_name);
                        $access = array();
                        foreach ($estimate_menus as $menu){
                            $menu_id = $menu['id'];
                            $access[] = array(
                                "value" => $menu_id
                            );
                        }
                        $user_info["access_menus"] = $access;
                    }
                }

                 ///get permission part
                $sql = "where user_id=:user_id and type=:type and type_option=:type_option and active=:active";
                $sql_data = array(
                    ":user_id" => $user_id,
                    ":type" => "permission_part",
                    ":type_option" => "admin",
                    ":active" => 1
                );
                $permission_parts = $this->common->retriever("accesses","value",$sql,$sql_data,true);
                $user_info["permission_parts"] = $permission_parts;

                 ///get permission branches
                $sql = "where user_id=:user_id and type=:type and type_option=:type_option and active=:active";
                $sql_data = array(
                    ":user_id" => $user_id,
                    ":type" => "permission_branch",
                    ":type_option" => "admin",
                    ":active" => 1
                );
                $permission_branches = $this->common->retriever("accesses","value",$sql,$sql_data,true);
                $user_info["permission_branches"] = $permission_branches;

                /// get territory if the user type is worker
                if ($user_id_type_name == "worker"){
                    $sql = "left join tags on tags.id = worker_territories.territory_id  
                    where worker_territories.worker_id=:worker_id";
                    $sql_data = array(
                        ":worker_id" => $user_id
                    );
                    $columns = '*,worker_territories.id';
                    $territories = $this->common->retriever("worker_territories",$columns,$sql,$sql_data,true);
                    $territory_ids = array();
                    $territory_names = array();
                    foreach ($territories as $territory){
                        $territory_ids[] = $territory['territory_id'];
                        $territory_names[] = $territory['tag'];
                    }
                    $user_info['territory_ids'] = $territory_ids;
                    $user_info['territory_names'] = join(", ",$territory_names);
                    $user_info['territories'] = $territories;
                }
                elseif($user_id_type_name == "customer_controller"){
                    $customer_info = $this->common->retriever("customer_vendors","member_id,user_id","where controller_id = :user_id",array(
                        ":user_id" => $user_id
                    ));

                    if ($customer_info){
                        $user_info['customer_member_id'] = $customer_info['member_id'];
                        $user_info['customer_id'] = $customer_info['user_id'];
                    }
                }
                elseif($user_id_type_name == "seller"){
                    if ($permission_branches){
                        $first_branch_id = $permission_branches[0]['value'];

                        $user_info['store_id'] = $first_branch_id;
                        $branch_info = $this->branch_info($first_branch_id);
                        if ($branch_info){
                            $user_info['store_member_id'] = $branch_info['member_id'];
                        }
                    }
                    $sql = " left join tags on tags.id = specialities.speciality 
                    where specialities.user_id = :user_id and specialities.active != :delete";
                    $specialities = $this->common->retriever("specialities","specialities.*,tags.tag as speciality_name",$sql,array(
                        ":user_id" => $user_id,
                        ":delete" => 2
                    ),true);
                    $user_info['specialities'] = $specialities;
                    $speciality_data = array();
                    foreach($specialities as $item){
                        $speciality_data[] = $item['speciality_name'];
                    }
                    $user_info['speciality'] = join(", ",$speciality_data);
                    $branch_ids = array();
                    foreach ($user_info['permission_branches'] as $branch){
                        $branch_ids[] = $branch['value'];
                    }
                    $join_branch_ids = $this->common->sql_in_maker($branch_ids);
                    $branches = $this->common->retriever("branches","branch_id,name,address,contact_number,banner,logo","where branch_id in($join_branch_ids) and active = :active",array(
                        ":active" => 1
                    ),true);
                    $service_times = $this->common->retriever("branch_service_times","*","where branch_id in($join_branch_ids) and user_id = :user_id and active != :delete order by start_time asc",array(
                        ":delete" => 2,
                        ":user_id" => $user_id
                    ),true);
                    foreach ($service_times as $index => $time_info){
                        $service_times[$index]['start_time_12_format'] = $this->common->next_time(0,0,0,"h:i A",$time_info['start_time']);
                        $service_times[$index]['end_time_12_format'] = $this->common->next_time(0,0,0,"h:i A",$time_info['end_time']);

                        //// check appointment availability
                        $_REQUEST['user_id'] = $time_info['user_id'];
                        $_REQUEST['branch_id'] = $time_info['branch_id'];
                        $_REQUEST['time_range'] = $time_info['start_time']."to".$time_info['end_time'];
                        $get_times = $this->get_appointment_frequencies();
                        $available = 0;
                        if (isset($get_times['find_data'])){
                            if ($get_times['find_data']){
                                $available = 1;
                            }

                        }
                        if (isset($get_times['booking_time'])){
                            $service_times[$index]['booking_time'] = $get_times['booking_time'];
                        }

                        $service_times[$index]['available'] = $available;
                    }
                    $_REQUEST = [];

                    foreach ($branches as $index => $branch){
                        $branches[$index]['service_times'] = $this->common->filter_in_array($service_times,array(
                            "branch_id" => $branch['branch_id']
                        ));
                    }

                    $user_info['branches'] = $branches;

                }


                return $user_info;
            }
            return array();
        }
        function simple_controller_info($user_id,$columns="*"){
            $sql = "where user_id = :user_id";
            $sql_data = array(
                ":user_id" => $user_id
            );
            $user = $this->common->retriever("controllers",$columns,$sql,$sql_data);
            return $user;
        }
        function get_appointment_frequencies(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            $validator = new data_validator();
            $validation = $validator->appointment_frequencies_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;
            }
            else{
                ///
                $logged_user_id = $this->common->logged_user_id();
                $user_id = $_REQUEST['user_id'];
                $branch_id = $_REQUEST['branch_id'];
                $time_range = $_REQUEST['time_range'];

                $user_info = $this->simple_controller_info($user_id);
                if ($user_info){
                    $tag_info = $this->common->retriever("tags","tag","where id = :id",array(
                        ":id" => $user_info['time_per_patient']
                    ));

                    $minute_per_patient = 15;

                    if ($tag_info){
                        $time_tag = $tag_info['tag'];
                        $minute_per_patient = 15;
                        $get_number = $this->common->number_from_text($time_tag);
                        if (!$get_number){
                            $get_number = 0;
                        }
                        if (strpos($time_tag,"hour") > 0){
                            $minute_per_patient = $get_number * 60;
                        }
                        elseif (strpos($time_tag,"minute") > 0){
                            $minute_per_patient = $get_number;
                        }

                        if (!$minute_per_patient){
                            $minute_per_patient = 15;
                        }
                    }

                    $before_appointments_sql = "where branch_id = :branch_id and doctor_id = :doctor_id and (active = :pending or active = :done) and DATE(start_time) = :start_date";
                    $before_appointments_columns = "*";
                    $before_appointments = $this->common->retriever("appointments",$before_appointments_columns,$before_appointments_sql,array(
                        ":branch_id" => $branch_id,
                        ":doctor_id" => $user_id,
                        ":start_date" => date("Y-m-d"),
                        ":pending" => 0,
                        ":done" => 1
                    ),true);
                    if ($logged_user_id){
                        $filter = $this->common->filter_in_array($before_appointments,array(
                            "receiver_id" => $this->get_customer_id_by_controller_id($logged_user_id)
                        ),false);
                        if ($filter){
                            $return_object['find_data'] = array();
                            $return_object['status'] = 1;
                            $return_object['booking_time'] = $this->common->next_time(0,0,0,"h:i A",$filter['start_time']);
                            return $return_object;

                        }
                    }

                    $times = array();

                    $part_of_time_range = explode("to",$time_range);
                    $start_time = $part_of_time_range[0];
                    $end_time = $part_of_time_range[1];
                    $current_date = date("Y-m-d");
                    while (true){
                        $current_start_time = $start_time;
                        $current_end_time = $this->common->next_time(0,0,$minute_per_patient,"H:i",$start_time);
                        $start_time = "0000-00-00 ".$current_end_time.":00";
                        $just_start_current_time = explode(" ",$current_start_time)[1];
                        $just_start_time = explode(" ",$start_time)[1];
                        if ($start_time > $end_time){
                            break;
                        }
                        else{

                            $filter = $this->common->filter_in_array($before_appointments,array(
                                "start_time" => $current_date." ".$just_start_current_time,
                                "end_time" => $current_date." ".$just_start_time,
                            ),false);
                            if (!$filter){
                                $times[] = array(
                                    "start_time" => $current_date." ".$just_start_current_time,
                                    "end_time" => $current_date." ".$just_start_time,
                                    "start_time_12_format" => $this->common->next_time(0,0,0,"h:i A",$current_start_time),
                                    "end_time_12_format" => $this->common->next_time(0,0,$minute_per_patient,"h:i A",$start_time),

                                );
                            }
                        }
                    }
                    $return_object['find_data'] = $times;
                    $return_object['status'] = 1;

                }
            }
            return $return_object;
        }

        function recaptcha_info(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            $site_key = "6Lf9OlQUAAAAAMwvhh8jc7PGeBrm5fElUg3imcFU";
            $secret_key = "6Lf9OlQUAAAAACTruTgS9OjT7pWgT4vrLwYlV0Yr";
            if ($this->common->is_online_host()){
                $site_key = "6Le4wKgZAAAAAJNbeZ4KKv9cllrrXdPDziDMMYco";
                $secret_key = "6Le4wKgZAAAAAEYnFi0Dt-VRvFcBZQ85y3-9nfGs";
            }
            $return_object['site_key'] = $site_key;
            $return_object['secret_key'] = $secret_key;
            $recaptcha = 0;
            if (isset($_SESSION['recaptcha'])){
                $recaptcha = $_SESSION['recaptcha'];
            }
            if ($recaptcha >= 3){
                $return_object['recaptcha_switch'] = 1;
            }
            else{
                $return_object['recaptcha_switch'] = 0;
            }

            return $return_object;
        }


        function simple_controller_info_by_mobile($mobile_number,$columns="*"){
            $sql = "where mobile = :mobile and active != :active";
            $sql_data = array(
                ":mobile" => $mobile_number,
                ":active" => 2
            );
            $user = $this->common->retriever("controllers",$columns,$sql,$sql_data);
            return $user;
        }

        function customer_vendor_info($user_id,$member_id = false){
            $sql = "left join tags on tags.id = customer_vendors.area 
            left join tags as ware_house_info on ware_house_info.id = customer_vendors.ware_house_type 
            left join controllers on controllers.user_id = customer_vendors.sales_person 
            left join show_room_users on show_room_users.user_id = controllers.user_id 
            left join referrer_tokens on referrer_tokens.user_id = customer_vendors.user_id 
            left join business_categories on business_categories.id = customer_vendors.business_category 
             where customer_vendors.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and customer_vendors.member_id = :member_id";
                $data[':member_id'] = $user_id;
            }
            else{
                $sql .= " and customer_vendors.user_id = :user_id";
                $data[':user_id'] = $user_id;
            }
            $columns = "customer_vendors.*,tags.tag as area_name,referrer_tokens.token,business_categories.name as business_category_name,
            controllers.name as sales_person_name,ware_house_info.tag as ware_house_type_name,show_room_users.show_room_id";
            $user_info = $this->common->retriever("customer_vendors",$columns,$sql,$data);
            if ($user_info){
                $user_info['age'] = $user_info['birth_date'];
                $user_info['gender'] = $this->common->readable_text($user_info['gender']);
                return $user_info;
            }
            return array();
        }


        function noname_customer(){
            $common = $this->common;
            $noname_customer_sql = "where name = :name and active != :active";
            $noname_customer_sql_data = array(
                ":name" => "Noname",
                ":active" => 2
            );
            $customer = $common->retriever("customer_vendors","*",$noname_customer_sql,$noname_customer_sql_data);

            if(!$customer){
                $user_cookies = $common->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];
                $logged_user_row_id = $user_cookies['logged_user_row_id'];
                $logged_branch_id = $common->logged_branch_id();
                $device = $user_cookies['device'];
                $member_id = "";
                try{
                    $member_id_maker = new member_id_maker("customer",$logged_user_row_id,$device,"",$common->connection);
                    $member_id = $member_id_maker->generate_id;
                    if(!$member_id){
                        throw new Exception("Member id not generate for noname customer");
                    }
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }

                $_REQUEST['name'] = "Noname";
                $_REQUEST['member_id'] = $member_id;
                $_REQUEST['company_name'] = "Noname";
                $_REQUEST['email'] = "noname@heesha.com";
                $_REQUEST['mobile'] = "10000000000";
                $_REQUEST['from_document'] = true;
                $_REQUEST['address_line_1'] = "undefined address";
                $_REQUEST['address_line_2'] = "";
                $_REQUEST['active'] = 1;
                $_REQUEST['area'] = "";
                $passed = new passed($common->connection);
                $add_customer = $passed->add_customer_vendor("customer");
                if ($add_customer['status'] and isset($add_customer['user_id'])){
                    $noname_customer_sql = "where user_id = :user_id";
                    $noname_customer_sql_data = array(
                        ":user_id" => $add_customer['user_id'],
                    );
                    $customer = $common->retriever("customer_vendors","*",$noname_customer_sql,$noname_customer_sql_data);

                }
                else{
                    $messages = array_merge($add_customer['errors'],$add_customer['messages']);
                    $join_message = join(",\n",$messages);
                    if ($join_message){
                        throw new Exception($join_message);
                    }
                }

            }
            return $customer;
        }
        function bank_cash_info($bank_id){

            $sql = " 
             where bank_cashes.bank_id = :bank_id";
            $data = array(
                ":bank_id" => $bank_id,
            );
            $columns = "bank_cashes.*";
            $bank_info = $this->common->retriever("bank_cashes",$columns,$sql,$data);
            if ($bank_info){
                $type = $bank_info['type'];
                $bank_cash_type = $this->initial_data->bank_cash_types($type);
                if ($bank_info){
                    $bank_info['type_name'] = $bank_cash_type['name'];
                }
                return $bank_info;
            }
            return array();
        }
        function initiate(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            // compress css and js
            $other = new other($this->common->connection);
            $result = $other->compress();
            if (!$result['status']){
                $return_object['errors'][] = "Compress failed!";
            }
            if ($return_object['errors'] or $return_object['messages']){
                $return_object['errors'][] = "Fail";
            }
            else{
                $return_object['status'] = 1;
                $return_object['messages'][] = "Done";
            }

//            $config_file = "/controllers/installer/config.txt";
//            $new_data = "";
//            $open_file = fopen($config_file,'r+');
//            while (!feof($open_file)){
//
//            }
            return $return_object;
            // initiate database table schema
        }

        function main_menus(){
            $menus = array();
            if (isset($_SESSION['logged_user_id'])){
                $logged_user_id = $_SESSION['logged_user_id'];
                if ($logged_user_id){
                    $id_type = $this->common->id_type_name($logged_user_id);
                    $menus = $this->initial_data->estimated_menus($id_type);
                }
            }
            else{
                $menus = $this->initial_data->menus();
            }
            $return_object = array(
                "find_data" => $menus
            );
            return $return_object;
        }
        function next_member_id($type,$connection = null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            $user_cookies = $this->common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];

            try{
                $member_id_maker = new member_id_maker($type,$logged_user_row_id,$device,"",$this->common->connection);
                if ($member_id_maker->generate_id){
                    $return_object['member_id'] = $member_id_maker->generate_id;
                    $return_object['last_amount'] = $member_id_maker->last_amount;
                    $return_object['status'] = 1;
                }
                else{
                    $return_object['errors'][] = "Next member id not generated!";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Fail next id maker for, ".$exception->getMessage();
            }
            $this->common->connection = $original_connection;
            return $return_object;
        }
        function controller_enrol_basic_info($controller_type,$connection = null){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            $original_connection = $this->common->connection;
            if ($connection){
                $this->common->connection = $connection;
            }
            try{
                $next_member_id_info = $this->next_member_id($controller_type,$this->common->connection);
                if ($next_member_id_info['status']){
                    $return_object['member_id'] = $next_member_id_info['member_id'];
                    $return_object['last_amount'] = $next_member_id_info['last_amount'];
                }
                else{
                    $return_object['errors'][]  = "Member id not generated";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Member id failed for ".$exception->getMessage();
            }

            $this->initial_data->connection = $this->common->connection;
            $estimate_access_menus = $this->initial_data->estimated_access_menus($controller_type);
            $return_object['access_menus'] = $estimate_access_menus;
            $branches = array();
            $branches_data = $this->branches("branch_id,name");
            if (isset($branches_data['find_data'])){
                $branches = $branches_data['find_data'];
            }

            $return_object['permission_branches'] = $branches;
            $return_object['permission_parts'] = $this->initial_data->admin_permission_parts();

            $this->common->connection = $original_connection;
            return $return_object;
        }
        function check_otp_send_exist(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array(),
            );
            $otp = 0;
            if (isset($_SESSION['next_otp_retry_time'])){
                if ($this->common->custom_time() < $_SESSION['next_otp_retry_time']){
                    $otp = 1;
                    $return_object['next_otp_retry_time'] = $_SESSION['next_otp_retry_time'];
                }
            }
            $return_object['otp'] = $otp;

            return $return_object;
        }

        function customer_vendor_enrol_basic_info($user_type="vendor"){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array(),
                "main_domain" => $this->common->main_domain()
            );
            try{
                $next_member_id_info = $this->next_member_id($user_type);
                if ($next_member_id_info['status']){
                    $return_object['member_id'] = $next_member_id_info['member_id'];
                }
                else{
                    $return_object['errors'][]  = "Member id not generated";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Member id failed for ".$exception->getMessage();
            }
            return $return_object;
        }

        function login(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rule = [
                "mobile" => "required|integer|min:10",
                "password" => "required|min:8"
            ];
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->validate($rule);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{
                $mobile = $_REQUEST['mobile'];
                $original_password = $_REQUEST['password'];
                $password = md5($_REQUEST['password']);
                $min_mobile = substr($mobile,-10);
                $sql = " where mobile like :mobile and password = :password and active != :delete";
                $data = array(
                    ":mobile" => "%".$min_mobile,
                    ":password" => $password,
                    ":delete" => 2,
                );
                $expected_columns = "*";
                $find = $this->common->retriever("controllers",$expected_columns,$sql,$data);
//                $return_object['errors'][] = "just check";

                if ($find){
                    if (!$common->sub_domain()){
                        /// check this user of sub domains
                        if (isset($find['sub_domain'])){
                            if ($find['sub_domain']){
                                $protocol = $common->site_protocol();
                                $main_domain = $common->main_domain();
                                $root_path = $protocol.'://'.$find['sub_domain'].'.'.$main_domain.'/login-progress/?mobile='.$mobile.'&password='.$original_password."&domain=".$find['sub_domain'];
                                $return_object['redirect_url'] = $root_path;
                                $return_object['status'] = 1;
                                return $return_object;
                            }
                        }
                    }


                    $active = $find['active'];
                    $user_id = $find['user_id'];
                    $user_row_id = $find['id'];
                    // if token user . then validation this user and his token from main domain authorize token time expire
                    $token_user = $find['token_user'];
                    if ($token_user){
                        $authorize_token = $find['authorize_token'];
                        if (!$common->is_main_domain()){
                            $sub_domain = sub_domain;
                            // destroy sub domain session for check from main database
                            $sub_domain_info = $this->sub_domain_info($sub_domain);
                            // get main domain user by this user mobile number
                            $mobile = $find['mobile'];
                            $min_mobile = substr($mobile,-10);
                            $sql = " where mobile like :mobile and  active = :active";
                            $data = array(
                                ":mobile" => "%".$min_mobile,
                                ":active" => 1,
                            );
                            $main_domain_user = $this->common->retriever("controllers","user_id,id",$sql,$data,false,$common->main_domain_connection);
                            if ($main_domain_user){
                                $main_domain_user_id = $main_domain_user['user_id'];
                                $authorize_token_sql = "where user_id = :user_id and token = :token and expire >= :expire";
                                $authorize_token_sql_data = array(
                                    ":user_id" => $main_domain_user_id,
                                    ":token" => $authorize_token,
                                    ":expire" => $common->custom_time()
                                );
                                $validity = $common->retriever("authorize_tokens","*",$authorize_token_sql,$authorize_token_sql_data,false,$common->main_domain_connection);
                                if (!$validity){
                                    $return_object['messages'][] = "Expire token";
                                }

                            }
                            else{
                                $return_object['messages'][] = "Your permission has been closed!";
                            }
                        }
                    }
                    if (!$common->error_in_object($return_object)){
                        if ($active){
                            /// check login schedule
                            if ($find['login_schedule_switch']){
                                $schedules = json_decode($find['login_schedule'],true);
                                $current_day = date("w");
                                $filter_keys = array(
                                    "day" => $current_day
                                );
                                $filter_schedule = $this->common->filter_in_array($schedules, $filter_keys,false);
                                $login_permission_at_this_time = 0;
                                if ($filter_schedule){
                                    $periods = $filter_schedule['periods'];
                                    foreach ($periods as $period){
                                        if ($period){
                                            $start_hour_minute = $period[0];
                                            $end_hour_minute = $period[1];
                                            /// make start time
                                            $start_hour_text = $common->number_from_text($start_hour_minute);
                                            $start_label = $common->string_from_text($start_hour_minute);
                                            $start_hour_text_split = explode(":",$start_hour_text);
                                            $start_hour = $start_hour_text_split[0];
                                            $start_minute = 0;
                                            if (count($start_hour_text_split)== 2){
                                                $start_minute = $start_hour_text_split[1];
                                            }
                                            if ($start_label){
                                                $start_hour = $start_hour + 12;
                                            }
                                            elseif($start_hour == 12){
                                                $start_hour = 0;
                                            }
                                            $start_time = mktime(floatval($start_hour),floatval($start_minute),0);

                                            /// make end time
                                            $end_hour_text = $common->number_from_text($end_hour_minute);
                                            $end_label = $common->string_from_text($end_hour_minute);
                                            $end_hour_text_split = explode(":",$end_hour_text);
                                            $end_hour = $end_hour_text_split[0];
                                            $end_minute = 0;
                                            if (count($end_hour_text_split) == 2){
                                                $end_minute = $end_hour_text_split[1];
                                            }
                                            if ($end_label){
                                                $end_hour = $end_hour + 12;
                                            }
                                            elseif($end_hour == 12){
                                                if ($end_minute == 0)
                                                    $end_hour = 24;
                                                else{
                                                    $end_hour = 0;
                                                }
                                            }

                                            $end_time = mktime(floatval($end_hour),floatval($end_minute),0);
                                            $current_time = time();
                                            if ($start_time <= $current_time and $current_time <= $end_time){
                                                $login_permission_at_this_time = 1;
                                                break;
                                            }
                                        }

                                    }

                                }

                                if (!$login_permission_at_this_time){
                                    $return_object['messages'][] = "Sorry you are not permitted at this time!";
                                    return $return_object;
                                }
                            }


                            $_SESSION['logged_user_id'] = $user_id;
                            //assign device ip address
                            try{
                                $device_id = $this->common->assign_device();
                                if ($device_id){
                                    $return_object['status'] = 1;

                                    $_SESSION['logged_user_row_id'] = $user_row_id;
                                    $_SESSION['device'] = $device_id;
                                    $get_basic_info = $this->basic_info();
                                    $basic_info = $get_basic_info['basic_info'];
                                    /// last routed page
                                    $excluded_pages = $common->sql_in_maker(array("logout","login","login-info-helper","branch-error","switch-site"));
                                    $routed_page_sql = "where page not in ($excluded_pages) and page not like :edit_page and user_id  = :user_id order by id desc";
                                    $routed_page_info = $common->retriever("routed_history","page",$routed_page_sql,array(
                                        ":edit_page" => "edit%",
                                        ":user_id" => $user_id,
                                    ));

                                    $last_routed_page = null;
                                    if ($routed_page_info){
                                        $last_routed_page = $routed_page_info['page'];
                                    }
                                    $return_object['last_routed_page'] = $last_routed_page;


                                    $return_object['basic_info'] = $basic_info;
                                    $id_type_name = $common->id_type_name($user_id);
                                    if ($id_type_name == "customer_controller"){
                                        if (isset($basic_info['logged_user']['customer_id'])){
                                            $_SESSION['logged_customer_id'] = $basic_info['logged_user']['customer_id'];
                                        }
                                    }
                                }
                                else{
                                    unset($_SESSION['logged_user_id']);
                                    $return_object['errors'][] = "Device id not set";
                                }
                            }catch (Exception $exception){
                                unset($_SESSION['logged_user_id']);
                                $return_object['errors'][] = $exception->getMessage();
                            }




                        }else{
                            $return_object['messages'][] = "You are suspended now!";
                        }
                    }

                }
                else{
                    $return_object['messages'][] = "Mobile or password not correct!";
                }

            }
            return $return_object;
        }
        function request_documents_counter($table_name,$param_column = "",$param_sql="",$param_sql_data=array()){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['query_data'])){
                $get_query_data = json_decode($_REQUEST['query_data'],true);
                if (isset($get_query_data['columns']) and isset($get_query_data['sql']) and isset($get_query_data['sql_data'])){
                    $columns = "id";
                    $sql = $get_query_data["sql"];
                    $sql_data = $get_query_data["sql_data"];
                    /// query add without deleted items
                    if ($sql){
                        $sql .= " and $table_name.active!=:delete_active ";
                    }
                    else{
                        $sql .= " where $table_name.active!=:delete_active ";
                    }
                    $sql_data[":delete_active"] = 2;
                    if ($param_sql){
                        $sql = $param_sql;
                        $sql_data = $param_sql_data;
                        $columns = $param_column;
                    }
                    try{
                        $get_data = $this->common->data_counter($table_name,$columns,$sql,$sql_data);
                        $return_object['total'] = $get_data;
                        $return_object['status'] = 1;
//                        $return_object['sql'] = $sql;
//                        $return_object['sql_data'] = $sql_data;
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Count fail for ".$exception->getMessage();
                    }

                }
                else{
                    $return_object['errors'][] = "Decode data empty";
                }
            }
            else{
                $return_object['errors'][] = "Query info empty!";
            }
            return $return_object;
        }
        function request_data_list($table_name="",$limit=0,$skip=0,$count=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            /// for extra ordinary option
            $from_main_db = false;
            $sub_domain_info = array();
            $sub_domain = false;
            $retriever = $this;
            $common = $this->common;
            $software_info = null;
            $original_connection = $common->connection;
            if (isset($_REQUEST['query_data'])){
                $get_query_data = json_decode($_REQUEST['query_data'],true);
                if (isset($get_query_data['from_main_db'])){
                    $from_main_db = true;
                }
                if (isset($get_query_data['columns']) and isset($get_query_data['sql']) and isset($get_query_data['sql_data'])){
                    if ($from_main_db){
                        $common->connection = $common->main_domain_connection;
                    }

                    $columns = $get_query_data["columns"];
                    if ($table_name == "controllers"){
                        if ($columns){
                            $columns .= ",concat('') as password ";
                        }
                    }
                    $sql_data = $get_query_data["sql_data"];
                    $sql = $get_query_data["sql"];
                    if (isset($get_query_data['data_table'])) {
                        $table_name = $get_query_data['table_name'];
                    }
                    /// query add without deleted items
                    $self_table_name = "";
                    if ($table_name){
                        $self_table_name = $table_name.".";
                    }
                    if ($sql){
                        $sql .= " and $self_table_name"."active!=:delete_active ";
                    }
                    else{
                        $sql .= " where $self_table_name"."active!=:delete_active ";
                    }
                    $sql_data[":delete_active"] = 2;
                    // if data table on
                    if (isset($get_query_data['data_table'])){
                        $skip = $_REQUEST['start'];
                        $limit = $_REQUEST['length'];
                        $search_key = $_REQUEST['search']['value'];
                        $columns_fields = $_REQUEST['columns'];
                        /// query by search keyword
                        if ($search_key){

                            $search_sql = " and ( ";
                            $search_sql_list = array();
                            foreach ($columns_fields as $column){
                                $column_name = $column['data'];
                                if ($column_name){
                                    $search_table = $table_name;
                                    $search_column = $column_name;
                                    // change the table name and column name for join table column

                                    if ($table_name == "payment_requests" and $column_name == "sender_name"){
                                        $search_table = "controllers";
                                        $search_column = "name";
                                    }
                                    elseif ($table_name == "store_withdrawals" and $column_name == "sender_name"){
                                        $search_table = "branches";
                                        $search_column = "name";
                                    }

                                    elseif ($table_name == "payment_requests" and $column_name == "bank_name"){
                                        $search_table = "bank_cashes";
                                        $search_column = "name";
                                    }
                                    elseif ($table_name == "reports" and $column_name == "source_name"){
                                        $search_table = "source";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "company_name"){
                                        $search_table = "customer_vendors";
                                        $search_column = "company_name";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "mobile"){
                                        $search_table = "customer_vendors";
                                        $search_column = "mobile";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "active"){
                                        $search_table = "customer_vendors";
                                        $search_column = "active";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "date_of_registration"){
                                        $search_table = "customer_vendors";
                                        $search_column = "time";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "date_of_registration"){
                                        $search_table = "customer_vendors";
                                        $search_column = "time";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "business_category_name"){
                                        $search_table = "business_categories";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "sms_reports" and $column_name == "user_name"){
                                        $search_table = "customer_vendors";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "page_videos" and $column_name == "page_name"){
                                        $search_table = "tags";
                                        $search_column = "tag";
                                    }
                                    elseif ( $table_name == "documents" and $column_name == "receiver_name"){
                                        $search_table = "customer_vendors";
                                        $search_column = "name";
                                    }




                                    elseif ( $table_name == "items" and $column_name == "brand_name"){
                                        $search_table = "brand_info";
                                        $search_column = "tag";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "sales_person_name"){
                                        $search_table = "controllers";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "customer_vendors" and $column_name == "area"){
                                        $search_table = "customer_area";
                                        $search_column = "tag";
                                    }
                                    elseif ( $table_name == "drugs" and $column_name == "genetic_name"){
                                        $search_table = "tags";
                                        $search_column = "tag";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "doctor_name"){
                                        $search_table = "controllers";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_name"){
                                        $search_table = "branches";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_name"){
                                        $search_table = "customer_vendors";
                                        $search_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_contact_number"){
                                        $search_table = "branches";
                                        $search_column = "contact_number";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_contact_number"){
                                        $search_table = "customer_vendors";
                                        $search_column = "mobile";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_address"){
                                        $search_table = "customer_vendors";
                                        $search_column = "address_line_1";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_address"){
                                        $search_table = "branches";
                                        $search_column = "address";
                                    }



                                    $search_switch = true;
                                    if (isset($get_query_data['companies'])){
                                        if ($column_name == "referrer_mobile"){
                                            $search_switch = false;
                                            $sql_data_field = ":company_referrer_"."_search_field";
                                            $sql_data_field_value = "%".$search_key."%";
                                            $sql_text = "company"."."."mobile"." like ".$sql_data_field." ";
                                            $sql_data[$sql_data_field] = $sql_data_field_value;
                                            $search_sql_list[] = $sql_text;

                                            $sql_data_field = ":controller_referrer_"."_search_field";
                                            $sql_data_field_value = "%".$search_key."%";
                                            $sql_text = "controllers"."."."mobile"." like ".$sql_data_field." ";
                                            $sql_data[$sql_data_field] = $sql_data_field_value;
                                            $search_sql_list[] = $sql_text;


                                        }

                                    }
                                    if ($table_name == "payment_requests"){
                                        if ($column_name == "sender_name"){
                                            $search_switch = false;
                                            $sql_data_field = ":company_sender_name_"."_search_field";
                                            $sql_data_field_value = "%".$search_key."%";
                                            $sql_text = "customer_vendors"."."."name"." like ".$sql_data_field." ";
                                            $sql_data[$sql_data_field] = $sql_data_field_value;
                                            $search_sql_list[] = $sql_text;

                                            $search_switch = false;
                                            $sql_data_field = ":company_name_"."_search_field";
                                            $sql_data_field_value = "%".$search_key."%";
                                            $sql_text = "customer_vendors"."."."company_name"." like ".$sql_data_field." ";
                                            $sql_data[$sql_data_field] = $sql_data_field_value;
                                            $search_sql_list[] = $sql_text;

                                            $sql_data_field = ":controller_sender_name_"."_search_field";
                                            $sql_data_field_value = "%".$search_key."%";
                                            $sql_text = "controllers"."."."name"." like ".$sql_data_field." ";
                                            $sql_data[$sql_data_field] = $sql_data_field_value;
                                            $search_sql_list[] = $sql_text;


                                        }

                                    }

                                    if ($search_switch){
                                        $sql_data_field = ":".$search_table.$search_column."_search_field";
                                        $sql_data_field_value = "%".$search_key."%";
                                        $sql_text = $search_table.".".$search_column." like ".$sql_data_field." ";
                                        $sql_data[$sql_data_field] = $sql_data_field_value;
                                        $search_sql_list[] = $sql_text;
                                    }



                                }
                            }
                            $search_list_join = join(" or ",$search_sql_list);
                            $search_sql .= $search_list_join;
                            $search_sql .= " ) ";
                            $sql .= $search_sql;
                            /// sql plus for bank reconciliation

                        }
                        if (isset($get_query_data['bank_reconciliation'])){
                            $sql .= " and payment_requests.check_date != :not_date";
                            $sql_data[':not_date'] = "0000-00-00";
                        }
                        elseif (isset($get_query_data['branch_item_id']) and $table_name == "item_reviews"){
                            $simple_item_info = $common->retriever("branch_items","item_id","where branch_item_id = :branch_item_id",array(
                                ":branch_item_id" => $get_query_data['branch_item_id']
                            ));
                            $item_id = "";
                            if ($simple_item_info){
                                $item_id = $simple_item_info['item_id'];
                            }
                            $sql .= " and item_reviews.item_id = :item_id";
                            $sql_data[':item_id'] = $simple_item_info['item_id'];


                        }
                        elseif (isset($get_query_data['mobile_bank_reconciliation'])){
                            $sql .= " and bank_cashes.type = :bank_type and payment_requests.reconciliation_payment = :reconciliation_payment";
                            $sql_data[':bank_type'] = "mobile_bank";
                            $sql_data[':reconciliation_payment'] = 1;
                        }
                        elseif ($table_name == "bank_cashes"){
                            $accounts_map_info = $this->common->session_accounts_map_info();
                            $accounts_map = $accounts_map_info['accounts_map'];
                            if (!$accounts_map){
                                $return_object['errors'][] = "Accounts map not set";
                            }
                            $sql .= " and accounts_maps.id = :accounts_map ";
                            $sql_data[':accounts_map'] = $accounts_map;
                        }
                        elseif ($table_name == "documents"){
                            $join_document_options = $common->sql_in_maker($common->viewable_document_options());

                            $sql .= " and documents.type_option in('prescription') ";
                            $sql .= " and date(documents.time) = :current_date ";
                            $sql_data[':current_date'] = date("Y-m-d");
                            $sql .= " and documents.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }

                        elseif ($table_name == "items"){
                            $sql .= " and items.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }
                        elseif ($table_name == "drugs"){
                            if($common->logged_user_type() == "seller"){
                                $sql .= " and drugs.user_id = :user_id ";
                                $sql_data[':user_id'] = $common->logged_user_id();
                            }

                        }

                        elseif ($table_name == "customer_vendors" and $common->logged_user_type() == "seller"){
                            if($common->logged_user_type() == "seller"){
                                $sql .= " and (customer_vendors.branch_id = :branch_id or global_patients.doctor_id = :doctor_id) ";
                                $sql_data[':branch_id'] = $common->logged_branch_id();
                                $sql_data[':doctor_id'] = $common->logged_user_id();
                            }
                            else{
                                $sql .= " and customer_vendors.branch_id = :branch_id ";
                                $sql_data[':branch_id'] = $common->logged_branch_id();
                            }
                        }
                        elseif ($table_name == "appointments" and $common->logged_user_type() == "customer_controller"){
                            $sql .= " and appointments.receiver_id = :receiver_id ";
                            $sql_data[':receiver_id'] = $this->get_customer_id_by_controller_id($common->logged_user_id());
                        }
                        elseif ($table_name == "appointments" and $common->logged_user_type() == "seller"){
                            $sql .= " and appointments.doctor_id = :doctor_id and appointments.branch_id = :branch_id ";
                            $sql_data[':doctor_id'] = $common->logged_user_id();
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }




                        /// if order by fired and its must be query of before limit
                        if (isset($_REQUEST['order'])){
                            $order_by_list = array();
                            $i= 0;
                            foreach ($_REQUEST['order'] as $column){
                                if (count($columns_fields) == count($_REQUEST['order'])){
                                    $column_name = $columns_fields[$i]['data'];
                                }
                                else{
                                    $j = $column['column'];
                                    $column_name = $columns_fields[$j]['data'];
                                }

                                if ($column_name){
                                    $direction = $column['dir'];
                                    $dir_table = $table_name;
                                    $dir_column = $column_name;
                                    // change the table name for join table column direction

                                    if ($table_name == "payment_requests" and $column_name == "sender_name"){
                                        $dir_table = "controllers";
                                        $dir_column = "name";
                                    }
                                    elseif ($table_name == "store_withdrawals" and $column_name == "sender_name"){
                                        $dir_table = "branches";
                                        $dir_column = "name";
                                    }

                                    elseif ($table_name == "payment_requests" and $column_name == "bank_name"){
                                        $dir_table = "bank_cashes";
                                        $dir_column = "name";
                                    }
                                    elseif ($table_name == "reports" and $column_name == "source_name"){
                                        $dir_table = "source";
                                        $dir_column = "name";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "company_name"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "company_name";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "mobile"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "mobile";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "active"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "active";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "date_of_registration"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "time";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "business_category_name"){
                                        $dir_table = "business_categories";
                                        $dir_column = "name";
                                    }

                                    elseif ($table_name == "sms_reports" and $column_name == "user_name"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "name";
                                    }
                                    elseif ($table_name == "page_videos" and $column_name == "page_name"){
                                        $dir_table = "tags";
                                        $dir_column = "tag";
                                    }
                                    elseif ($table_name == "documents" and $column_name == "receiver_name"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "name";
                                    }

                                    elseif ($table_name == "items" and $column_name == "brand_name"){
                                        $dir_table = "brand_info";
                                        $dir_column = "tag";

                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "sales_person_name"){
                                        $dir_table = "controllers";
                                        $dir_column = "name";
                                    }
                                    elseif ($table_name == "customer_vendors" and $column_name == "area"){
                                        $dir_table = "customer_area";
                                        $dir_column = "tag";
                                    }
                                    elseif ($table_name == "drugs" and $column_name == "genetic_name"){
                                        $dir_table = "tags";
                                        $dir_column = "tag";
                                    }
                                    
                                    elseif ( $table_name == "appointments" and $column_name == "doctor_name"){
                                        $dir_table = "controllers";
                                        $dir_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_name"){
                                        $dir_table = "branches";
                                        $dir_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_name"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "name";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_contact_number"){
                                        $dir_table = "branches";
                                        $dir_column = "contact_number";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_contact_number"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "mobile";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "patient_address"){
                                        $dir_table = "customer_vendors";
                                        $dir_column = "address_line_1";
                                    }
                                    elseif ( $table_name == "appointments" and $column_name == "chamber_address"){
                                        $dir_table = "branches";
                                        $dir_column = "address_line_1";
                                    }

                                    $order_switch = true;
                                    if (isset($get_query_data['companies'])){

                                        if ($column_name == "referrer_mobile"){
                                            $order_switch = false;
                                        }

                                    }
                                    if ($order_switch){
                                        $text = $dir_table.".".$dir_column." ".$direction;
                                        $order_by_list[] = $text;
                                    }



                                }
                                $i++;
                            }
                            $join_sort = join(",",$order_by_list);
                            if ($join_sort){
                                $sql .= " order by ".$join_sort." ";
                            }

                        }

                    }

                    if ($table_name == "notifications"){
                        $notification_receiver_id = "";
                        if ($sub_domain_info and $sub_domain){
                            $notification_receiver_id = $sub_domain_info['customer_id'];
                        }
                        else{
                            $sql .= " and $table_name.branch_id = :notification_branch_id ";
                            $sql_data[':notification_branch_id'] = $common->logged_branch_id();
                        }
                        $sql .= " and $table_name.user_id = :notification_user_id ";
                        $sql_data[':notification_user_id'] = $notification_receiver_id;
                    }
                    elseif (isset($get_query_data['error_count'])){
                        $sql .= " and cron_reports.status = :error ";
                        $sql_data[':error'] = 0;
                    }
                    elseif ($table_name == "controllers"){
                        if (isset($get_query_data['controller_type'])){
                            $controller_type = $get_query_data['controller_type'];
                            if ($controller_type){
                                $sql .= " and controllers.user_id like :match_id ";
                                $sql_data[':match_id'] = $common->id_type($controller_type)."%";
                            }
                            else if($common->logged_user_type() != "system_designer"){
                                $sql .= " and controllers.user_id not like :match_id ";
                                $sql_data[':match_id'] = $common->id_type("system_designer")."%";
                            }
                        }
                        if (isset($get_query_data['speciality'])){
                            if ($get_query_data['speciality']){
                                $sql .= " and specialities.speciality = :speciality ";
                                $sql_data[':speciality'] = $get_query_data['speciality'];
                            }

                        }
                        if (isset($get_query_data['keyword'])){
                            if ($get_query_data['keyword']){
                                $sql .= " and (controllers.name like :name or controllers.mobile like :mobile  or tags.tag like :designation) ";
                                $sql_data[':name'] = "%".$get_query_data['keyword']."%";
                                $sql_data[':mobile'] = "%".$get_query_data['keyword']."%";
                                $sql_data[':designation'] = "%".$get_query_data['keyword']."%";
                            }

                        }


                    }


                    elseif (isset($get_query_data['pos'])){
                        $sql .= " and items.active = :only_active and branch_items.stock > :minimum_stock ";
                        $sql_data[':only_active'] = 1;
                        $sql_data[':minimum_stock'] = 0;
                        if (isset($get_query_data['customer_end_sale'])){
//                            $sql .= " branch_items.branch_id = :branch_id ";
//                            $sql_data[':only_active'] = 1;
                        }
                        else{
                            $sql .= " and branch_items.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }
                        if (isset($get_query_data['category_id'])){

                            if ($get_query_data['category_id']){
                                $join_categor_ids = $common->sql_in_maker($get_query_data['category_id']);
                                $sql .= " and items.category in($join_categor_ids) ";
                            }
                        }

                        if (isset($get_query_data['flash_sale'])){
                            $start_time =  $get_query_data['start_time'];
                            $end_time =  $get_query_data['end_time'];
                            $sql .= " and items.promotion_status = :promo and items.end_time >= :current_time ";
                            $sql_data[':current_time'] = $common->custom_time();
                            $sql_data[':promo'] = 1;
                        }


                        if (isset($get_query_data['branch_id'])){
                            $sql .= " and branch_items.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $get_query_data['branch_id'];

                        }
                        if (isset($get_query_data['exclude_branch_item_id'])){
                            $sql .= " and branch_items.branch_item_id != :branch_item_id ";
                            $sql_data[':branch_item_id'] = $get_query_data['exclude_branch_item_id'];

                        }

                    }
                    elseif ($table_name == "branch_items"){
                        $sql .= " and items.active = :only_active and branch_items.branch_id = :branch_id ";
                        $sql_data[':only_active'] = 1;
                        $sql_data[':branch_id'] = $common->logged_branch_id();


                    }


                    elseif ($table_name == "branches"){
                        $logged_user_type = $this->common->logged_user_type();
                        if ($logged_user_type and $logged_user_type != "system_designer"){

                            ///get permission branches
                            $permission_sql = "where user_id=:user_id and type=:type and type_option=:type_option and active=:active";
                            $permission_sql_data = array(
                                ":user_id" => $this->common->logged_user_id(),
                                ":type" => "permission_branch",
                                ":type_option" => "admin",
                                ":active" => 1
                            );
                            $permission_branches = $this->common->retriever("accesses","value",$permission_sql,$permission_sql_data,true);
                            $branch_ids = array();
                            foreach ($permission_branches as $branch){
                                $branch_ids[] = $branch['value'];
                            }

                            $join_branch_ids = $this->common->sql_in_maker($branch_ids);
                            $sql .= " and branches.branch_id in($join_branch_ids) ";
                        }

                    }

                    if (!isset($get_query_data['data_table'])){
                        if ($table_name == "customer_vendors"){
                            $sql .= " and customer_vendors.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }
                        elseif ($table_name == "items"){
                            $sql .= " and items.branch_id = :branch_id ";
                            $sql_data[':branch_id'] = $common->logged_branch_id();
                        }




                        if ($table_name == "controllers" and isset($get_query_data['popular_doctors'])){
                            $sql .= " order by controllers.total_prescription desc";
                        }
                        else{
                            $sql .= " order by $table_name.id desc";
                        }

                    }
                    else{
                        if (isset($get_query_data["add_to_branch"])){
                            $sql .= " order by $table_name.id desc";
                        }
                    }


                    $count_sql =  $sql;
                    if ($limit){
                        $sql .= " limit $skip,$limit ";
                    }

                    try{
                        $table_name_with_join = $table_name." ";

                        if ($table_name == "payment_requests"){
                            $table_name_with_join .= " left join controllers on controllers.user_id= payment_requests.user_id 
                            left join customer_vendors on customer_vendors.user_id = payment_requests.user_id 
                            left join bank_cashes on bank_cashes.bank_id = payment_requests.bank_id";
                            $columns = "payment_requests.*,
                            case 
                                when customer_vendors.id is not null then customer_vendors.name 
                                else controllers.name 
                            end as sender_name,
                            case 
                                when customer_vendors.id is not null then customer_vendors.image 
                                else controllers.image 
                            end as sender_image,
                            bank_cashes.name as bank_name";
                        }
                        elseif ($table_name == "cron_reports"){
                            $software_info = $retriever->software_info();
                            $default_image = $software_info['logo'];
                            $table_name_with_join .= " left join customer_vendors on customer_vendors.user_id = cron_reports.user_id  
                            left join controllers on controllers.user_id = cron_reports.solutioner ";
                            $columns = "cron_reports.*,
                            case 
                                when customer_vendors.id is not null then customer_vendors.company_name 
                                else 'Self' 
                            end as receiver_name,
                            case 
                                when customer_vendors.id is not null then customer_vendors.image 
                                else '$default_image' 
                            end as receiver_image,
                            case 
                                when controllers.id is not null then controllers.name 
                                else cron_reports.solutioner 
                            end as solutioner,
                            case 
                                when controllers.id is not null then 1 
                                else 0 
                            end as fail_case,
                            
                            concat(extract(day from cron_reports.time),' ',MONTHNAME(cron_reports.time)) as time_string";
                        }

                        elseif ($table_name == "reports"){
                            $table_name_with_join .= " left join  customer_vendors as source on source.user_id = reports.source";
                            $columns = "reports.*,source.name as source_name";
                        }
                        elseif ($table_name == "store_withdrawals"){
                            $table_name_with_join .= " left join branches on branches.branch_id = store_withdrawals.branch_id ";
                            $columns = "store_withdrawals.*,branches.name as sender_name,branches.logo as sender_image";
                        }
                        elseif ($table_name == "appointments"){
                            $table_name_with_join .= " left join branches on branches.branch_id = appointments.branch_id 
                            left join customer_vendors on customer_vendors.user_id = appointments.receiver_id 
                            left join controllers on controllers.user_id = appointments.doctor_id ";
                            $columns = "appointments.*,branches.name as chamber_name,customer_vendors.name as patient_name,controllers.name as doctor_name,
                            branches.address as chamber_address,customer_vendors.address_line_1 as patient_address,branches.contact_number as chamber_contact_number,
                            customer_vendors.mobile as patient_contact_number";
                        }


                        elseif ($table_name == "recognition_slips"){
                            $table_name_with_join .= " 
                            left join  customer_vendors  on customer_vendors.user_id = recognition_slips.ware_house_id 
                            left join controllers on controllers.user_id = recognition_slips.creator ";
                            $columns = "recognition_slips.*,customer_vendors.name as warehouse_name,controllers.name as sender_name,
                            controllers.image as sender_image";
                        }


                        elseif ($table_name == "sms_reports"){
                            $table_name_with_join .= " left join  customer_vendors on customer_vendors.user_id = sms_reports.user_id";
                            $columns = "sms_reports.*,customer_vendors.name as user_name";
                        }
                        elseif ($table_name == "drugs"){
                            $table_name_with_join .= " left join  tags on tags.id = drugs.genetic_name ";
                            $columns = "drugs.*,tags.tag as genetic_name";
                        }

                        elseif ($table_name == "notifications"){
                            $alert_image = "static/app/assets/img/default/reminder.gif";
                            $system_image = "static/app/assets/img/default/system.png";
                            $table_name_with_join .= " left join  branches on branches.branch_id = notifications.branch_id";
                            $columns = "notifications.*,
                            case 
                                when notifications.sender_id = 'system' then '$system_image' 
                                when notifications.sender_id = 'alert' then '$alert_image' 
                                else branches.logo end 
                            as sender_image,
                            case 
                                when notifications.sender_id = 'system' then 'System' 
                                when notifications.sender_id = 'alert' then 'Alert' 
                                else branches.name end 
                            as sender_name,
                            
                            concat(extract(day from notifications.time),' ',MONTHNAME(notifications.time)) as time_string";
                        }
                        elseif ($table_name == "branch_items"){
                            $table_name_with_join .= " left join  items on items.item_id = branch_items.item_id ";
                            $columns = "items.*,branch_items.stock,branch_items.branch_item_id,branch_items.code,branch_items.total_sale_quantity";
                            if (isset($get_query_data['pos'])){
                                $columns .= ",0 as reserve";
                            }
                        }
                        elseif ($table_name == "bank_cashes"){
                            $table_name_with_join .= " left join  map_sources on map_sources.dependency = bank_cashes.bank_id 
                            left join accounts_maps on accounts_maps.accounts_category = map_sources.category_id 
                            ";
                            $columns = "bank_cashes.*";
                        }
                        elseif ($table_name == "documents"){
                            $table_name_with_join .= " left join  prescriptions on prescriptions.document_row_id = documents.id 
                            left join customer_vendors on customer_vendors.user_id = prescriptions.receiver_id 
                            ";
                            $columns = "documents.*,customer_vendors.name as receiver_name";
                        }
                        elseif ($table_name == "otp_tokens"){
                            $table_name_with_join .= " left join  controllers on controllers.mobile like otp_tokens.mobile ";
                            $columns = "otp_tokens.*,controllers.user_id";
                        }
                        elseif ($table_name == "page_videos"){
                            $table_name_with_join .= " left join tags on tags.id = page_videos.page ";
                            $columns = "page_videos.*,tags.tag as page_name";
                        }
                        elseif ($table_name == "branches"){
                            $table_name_with_join .= " left join controllers on controllers.user_id = branches.incharge_person ";
                            $columns = "branches.*,controllers.name as incharge_person_name";
                        }
                        elseif ($table_name == "controllers"){
                            $table_name_with_join .= " left join tags on tags.id = controllers.designation ";
                            if (isset($get_query_data['speciality'])){
                                $table_name_with_join .= " left join specialities on specialities.user_id = controllers.user_id ";
                            }
                            $columns = "controllers.*";
                        }
                        elseif ($table_name == "items" and !isset($get_query_data["add_to_branch"])){
                            $table_name_with_join .= " left join tags as brand_info on brand_info.id = items.brand ";
                            $columns = "items.*,brand_info.tag as brand_name";
                        }
                        elseif ($table_name == "customer_vendors"){
                            $logged_branch_id = $common->logged_branch_id();
                            $table_name_with_join .= " left join controllers on controllers.user_id = customer_vendors.sales_person 
                            left join tags as customer_area on customer_area.id = customer_vendors.area 
                            left join global_patients on global_patients.receiver_id = customer_vendors.user_id ";
                            $columns = "customer_vendors.*,controllers.name as sales_person_name,customer_area.tag as area,
                            case when customer_vendors.branch_id = '$logged_branch_id' then 0 else 1 end as global_patient
                            ";
                        }
                        elseif ($table_name == "item_reviews"){
                            $table_name_with_join .= " left join invoice_bills on invoice_bills.document_row_id = item_reviews.document_row_id 
                            left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id ";
                            $columns = "item_reviews.*,customer_vendors.name as customer_name";
                        }








                        /// dont join above and below if condition 
                        if (isset($get_query_data["add_to_branch"])){
                            $branch_id = "";
                            $table_name_with_join .= "
                            left join item_units on items.default_unit_id = item_units.id 
                            left join tags as brand_info on brand_info.id = items.brand 
                            left join branch_items on items.item_id= branch_items.item_id and 
                            branch_items.branch_id = :branch_id 
                            
                            ";
                            $columns = "branch_items.*,items.name,items.item_id,items.time,item_units.unit_name,items.default_unit_id, 
                            case when branch_items.id is not null then branch_items.average_rate else items.purchase_price end
                            as average_rate,items.purchase_price,brand_info.tag as brand_name,items.model_number
                            ";
                            if (isset($_SESSION['logged_branch_id'])){
                                $branch_id = $_SESSION["logged_branch_id"];
                            }
                            $sql_data[":branch_id"] =  $branch_id;
                        }
                        elseif (isset($get_query_data["add_to_ware_house"])){
                            $ware_house_id = "";
                            $table_name_with_join .= "
                            left join item_units on items.default_unit_id = item_units.id 
                            left join customer_vendor_items on items.item_id= customer_vendor_items.item_id and 
                            customer_vendor_items.user_id = :ware_house_id 
                            
                            ";
                            $columns = "customer_vendor_items.*,items.name,items.item_id,items.time,item_units.unit_name,items.default_unit_id, 
                            case when customer_vendor_items.id is not null then customer_vendor_items.average_rate else items.purchase_price end
                            as average_rate,items.purchase_price
                            ";
                            if (isset($get_query_data["ware_house_id"])){
                                $ware_house_id = $get_query_data["ware_house_id"];
                            }
                            else{
                                $first_ware_house = $this->first_ware_house_info();
                                if($first_ware_house){
                                    $ware_house_id = $first_ware_house['user_id'];
                                }
                            }
                            $sql_data[":ware_house_id"] =  $ware_house_id;
                        }

                        elseif (isset($get_query_data["branch_permission"])){
                            $branch_id = "";
                            $table_name_with_join .= "
                            left join branch_bank_cashes on bank_cashes.bank_id = branch_bank_cashes.bank_id and 
                            branch_bank_cashes.branch_id = :branch_id 
                            
                            ";
                            $columns = "bank_cashes.*,branch_bank_cashes.branch_id,case when branch_bank_cashes.id is null then '0' else branch_bank_cashes.active end  as status 
                            ";
                            if (isset($_SESSION['logged_branch_id'])){
                                $branch_id = $_SESSION["logged_branch_id"];
                            }
                            $sql_data[":branch_id"] =  $branch_id;
                        }
                        elseif (isset($get_query_data["companies"])){
                            $branch_id = "";
                            $table_name_with_join .= " left join controllers on controllers.user_id = customer_vendors.referrer 
                            left join customer_vendors as company on company.user_id = customer_vendors.referrer 
                            left join sub_domains on sub_domains.customer_id = customer_vendors.user_id 
                            left join business_categories on business_categories.id = customer_vendors.business_category 
                            ";

                            $columns = "customer_vendors.*,date(customer_vendors.time) as date_of_registration,
                            case when controllers.id is null then company.mobile else controllers.mobile end as referrer_mobile,
                            case when controllers.id is null then company.user_id else controllers.user_id end as referrer_user_id,
                            case when controllers.id is null then company.member_id else controllers.member_id end as referrer_member_id,
                            sub_domains.sub_domain,business_categories.name as business_category_name 
                            ";

                        }
                        if ($count){
                            $total_data = $retriever->request_documents_counter($table_name_with_join,"$table_name.id",$count_sql,$sql_data);
                            $total_data['sql'] = $sql;
                            $total_data['sql_data'] = $sql_data;
                            $total_data['join'] = $table_name_with_join;
                            return $total_data;
                        }
                        else{
                            $get_data = $common->retriever($table_name_with_join,$columns,$sql,$sql_data,true);
                            if ($table_name == "cron_reports"){
                                foreach ($get_data as $index => $item){
                                    $report_json_string = $item['report'];
                                    $get_data[$index]['report'] = json_decode($report_json_string,true);
                                }
                            }
                            if ($table_name == "documents"){
                                foreach ($get_data as $index => $item){
                                    $get_data[$index]['type_option_name'] = $this->initial_data->document_type_option_name($item['type'],$item['type_option']);
                                }
                            }
                            if ($table_name == "item_reviews" and $get_query_data["branch_item_id"]){
                                foreach ($get_data as $index => $value){
                                    $get_data[$index]['time'] = $common->text_date_time("",$value['time']);
                                }
                            }

                            if (isset($get_query_data["add_to_branch"]) or isset($get_query_data["add_to_ware_house"]) or isset($get_query_data['pos'])){
                                $items_ids = array();
                                $branch_ids = array();
                                foreach ($get_data as $item){
                                    $item_id = $item['item_id'];
                                    $items_ids[] = $item_id;
                                    $branch_ids[] = $item['branch_id'];
                                }
                                $join_item_ids = array();
                                foreach($items_ids as $item_id){
                                    $join_item_ids[] = "'".$item_id."'";
                                }
                                $text_join_ids = join(",",$join_item_ids);
                                $unit_sql = "where item_id in($text_join_ids) and active != :active";
                                $unit_sql_data = array(
                                    ":active" => 2
                                );
                                $unit_data = $common->retriever("item_units","*",$unit_sql,$unit_sql_data,true);
                                $b_i = 0;
                                foreach($items_ids as $item_id){
                                    $filter_keys = array(
                                        "item_id" => $item_id
                                    );
                                    $filter = $common->filter_in_array($unit_data,$filter_keys);
                                    $get_data[$b_i]["units"] = $filter;
                                    $b_i++;
                                }

                                //// calculation of promotion discount
                                // bonus rules
                                $bonus_rules_sql = "left join items on items.item_id = item_promotion_rules.item_id 
                                where item_promotion_rules.item_id in($text_join_ids) and item_promotion_rules.active != :delete and items.start_time <= :time_1 and items.end_time >= :time_2 ";
                                $bonus_rules = $common->retriever("item_promotion_rules","item_promotion_rules.*",$bonus_rules_sql,array(
                                    ":delete" => 2,
                                    ":time_1" => $common->custom_time(),
                                    ":time_2" => $common->custom_time(),
                                ),true);
                                $other = new other();
                                foreach ($get_data as $index => $item){
                                    $item_id = $item['item_id'];
                                    $rule_of_bonus = array();
                                    $merge_item_info = array(
                                        "quantity" => 1,
                                        "unit_id" => $item['default_unit_id'],
                                        "item_id" => $item_id,
                                        "rate" => $item['selling_price'],
                                        "commission" => 0,
                                        "offer_price" => $item['offer_price'],
                                        "selling_price" => $item['selling_price'],
                                        "name" => $item['name'],
                                        "labor_cost_amount" => 0,
                                        "labor_cost_type" => "flat",
                                        "vat_amount" => 0,
                                        "commission_amount" => 0,
                                        "vat_type" => "flat",
                                        "commission_type" => "flat",
                                        "flat_quantity" => 1,
                                        "cash_back" => $item['cash_back'],
                                    );
                                    try{
                                        $quantity_as_default_unit = $common->item_unit_quantity($merge_item_info['quantity'],$item['default_unit_id'],$item_id,"default",$item['units'],$item['default_unit_id']);
                                        $merge_item_info['flat_quantity'] = $quantity_as_default_unit;

                                    }catch (Exception $exception){

                                    }

                                    $item_bonus_rules = $common->filter_in_array($bonus_rules,array(
                                        "item_id" => $item_id
                                    ));
                                    $item_bonus_rules = $common->aasort_by_order($item_bonus_rules,"sale_quantity","desc");

                                    if ($item['promotion_status']){
                                        if ($item_bonus_rules){
                                            if ($item['promotion_category'] == "manual"){

                                                foreach ($item_bonus_rules as $rule){
                                                    if ($rule['sale_quantity'] <= $merge_item_info['flat_quantity']){
                                                        $rule_of_bonus = $rule;
                                                        break;
                                                    }
                                                }
                                            }
                                            else{
                                                $rule_of_bonus = $item_bonus_rules[0];
                                            }


                                        }

                                    }
                                    $merge_item_info['bonus_rule'] = $rule_of_bonus;
                                    $line_calculation = $other->item_line_total_calculation($merge_item_info);
                                    $get_data[$index]['bonus_quantity'] = $line_calculation['bonus_quantity'];
                                    $get_data[$index]['bonus_amount'] = $line_calculation['bonus_amount'];
                                    $get_data[$index]['bonus_rules'] = $item_bonus_rules;
                                }
                            }

                            if (isset($get_query_data["controller_type"]) and $table_name == "controllers"){
                                if ($get_query_data['controller_type'] == "seller"){
                                    $doctor_ids = array();
                                    foreach ($get_data as $user){
                                        $doctor_ids[] = $user['user_id'];
                                    }
                                    $join_doctor_ids = $common->sql_in_maker($doctor_ids);
                                    $sp_sql = "left join tags on tags.id = specialities.speciality 
                                    where specialities.user_id in($join_doctor_ids) and specialities.active != :delete ";
                                    $sp_columns = "tags.tag,specialities.user_id";
                                    $specialities = $common->retriever("specialities",$sp_columns,$sp_sql,array(
                                        ":delete" => 2
                                    ),true);


                                    foreach ($get_data as $index => $user){
                                        $sps = array();
                                        $filter = $common->filter_in_array($specialities,array(
                                            "user_id" => $user['user_id']
                                        ));

                                        foreach ($filter as $item){
                                            $sps[] = $item['tag'];
                                        }

                                        $get_data[$index]['speciality'] = join(", ",$sps);
                                    }

                                }
                            }


                        $return_object['sql'] = $sql;
                        $return_object['sql_data'] = $sql_data;
                        $return_object['join'] = $table_name_with_join;
                            if (!isset($_REQUEST['export'])){
                                $return_object['find_data'] = $get_data;
                            }

                            $return_object['status'] = 1;
                            // if data table on

                            if (isset($get_query_data['data_table'])){
                                $total_data = $retriever->request_documents_counter($table_name_with_join,"$table_name.id",$count_sql,$sql_data);
                                $total = $total_data['total'];
                                $table_format_data = array(
                                    "draw"=>intval($_REQUEST['draw']),
                                    "recordsTotal"=>$total,
                                    "recordsFiltered"=>$total,
                                    "data"=>$get_data,
                                    "sql" => $sql,
                                    "sql_data" => $sql_data,
                                    "columns" => $columns,
                                    "join" => $table_name_with_join,
                                );
                                return $table_format_data;
                            }
                            else{
                                if (isset($_REQUEST['export'])){
                                    try{
                                        $prefix = $table_name;
                                        $title = $_REQUEST['title'];
                                        if (isset($_REQUEST['prefix'])){
                                            $prefix .= " ".$_REQUEST['prefix'];
                                        }

                                        $excel_rows = array();
                                        if ($get_data){
                                            $excel_rows[] = array(array($title=>""));
                                            $excel_rows[] = $get_data;
                                            try{
                                                $result = $common->excel_file_maker_by_group($excel_rows,$title);
                                                $return_object['status'] = 1;
                                                $return_object = array_merge($return_object,$result);
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                                $return_object['status'] = 0;
                                            }
                                        }
                                        else{
                                            $return_object['status']= 0;
                                            $return_object['messages'][] = "Data not found";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }
                        }


                    }catch (Exception $exception){
                        $return_object['errors'][] = "Retrieve fail for ".$exception->getMessage();
                    }
                    $common->connection = $original_connection;

                }
                else{
                    $return_object['errors'][] = "Decode data empty";
                }
            }
            else{
                $return_object['errors'][] = "Query info empty!";
            }
            return $return_object;
        }


        function tags($type){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where type=:type and active=:active";
                $sql_data = array(
                    ":type" => $type,
                    ":active" => 1
                );
                $data = $this->common->retriever("tags","*",$sql,$sql_data,true);
                $return_object['find_data'] = $data;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = "Get data error for ".$exception->getMessage();
            }
            return $return_object;
        }
        function categories(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where active=:active";
                $sql_data = array(
                    ":active" => 1
                );
                $data = $this->common->retriever("categories","id,name,parent_id,icon",$sql,$sql_data,true);
                $return_object['status'] = 1;
                $return_object['find_data'] = $data;
            }catch (Exception $exception){
                $return_object['errors'][] = "category data error for ".$exception->getMessage();
            }
            return $return_object;
        }

        function map_sources($source_type,$exclude_map=false,$accounts_category=null,$include_advance_type=true){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (!$source_type){
                $return_object['errors'][] = "Source type undefined";
                return $return_object;
            }
            try{
                $exclude_join = "";
                $exclude_null = "";
                if ($exclude_map){
                    $exclude_join = "left join mapping on mapping.document_source=map_sources.id";
                    $exclude_null = " and mapping.id is null";
                }
                $sql = "$exclude_join where map_sources.active=:active and map_sources.source_type=:source_type $exclude_null";
                $sql_data = array(
                    ":active" => 1,
                    ":source_type" => $source_type,
                );
                if ($accounts_category){
                    $sql .= " and map_sources.category_id = :category_id ";
                    $sql_data[':category_id'] = $accounts_category;
                }
//                if ($source_type == "document"){
                if (!$include_advance_type){
                    $sql .= " and (map_sources.advance_type=:empty or map_sources.advance_type is null) ";
                    $sql_data[':empty'] = "";
                }

                $columns = "map_sources.id,map_sources.name,map_sources.comment,map_sources.transaction_type,map_sources.source_type,
                map_sources.parent_id,map_sources.source_icon,map_sources.advance_type,map_sources.additional_name";
                $data = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
                $return_object['status'] = 1;
                $return_object['find_data'] = $data;
            }catch (Exception $exception){
                $return_object['errors'][] = "Map source data error for ".$exception->getMessage();
            }
            return $return_object;
        }

        function item_info($item_id,$barcode=false,$enroll_info=false,$branch_id=null,$promotion_info=false,$rating_info=false){
            $sql = "left join categories on items.category=categories.id 
            left join tags as brand_info on brand_info.id = items.brand 
            left join tags as group_info on group_info.id = items.group_id 
            left join item_units on items.default_unit_id = item_units.id 
            left join branch_items on branch_items.item_id = items.item_id 
             ";
            $sql_data = array(
                ":id" => 0,
            );
            if ($branch_id){
                /// for left join branch items above line
                $sql .= "  and branch_items.branch_id = :branch_id ";
                $sql_data[':branch_id'] = $branch_id;
            }
            $sql .= " where items.id > :id ";

            if ($barcode){
                $sql .= " and items.barcode = :barcode";
                $sql_data[':barcode'] = $item_id;
            }
            else{
                $sql .= " and items.item_id = :item_id";
                $sql_data[':item_id'] = $item_id;
            }
            $columns = "items.*,case when categories.name is null then 'Uncategorized' else categories.name end as category_name,
            item_units.unit_name as default_unit_name,group_info.tag as group_name,brand_info.tag as brand_name,
            branch_items.total_sale_quantity,branch_items.stock";
            if ($branch_id){
                $sql .= " and branch_items.id is not null ";
                $columns .= ",branch_items.branch_item_id";
            }
            $result = $this->common->retriever("items",$columns,$sql,$sql_data);
            if ($result){
                $barcode = $result['barcode'];
                if ($barcode){
                    $barcode_blob = $this->common->barcode_generator($barcode);
                    $result['barcode_blob'] = $barcode_blob;
                }

                if ($enroll_info){
                    $branches_data = array();
                    $branches_data_info = $this->branches("branch_id,name");
                    if (isset($branches_data_info['find_data'])){
                        $branches_data = $branches_data_info['find_data'];
                    }
                    $result['permission_branches'] = $branches_data;
                    //enrollment info
                    $enroll_data = $this->common->retriever("branch_items","id,item_id,branch_id,branch_item_id,active","where item_id = :item_id and active != :delete",array(
                        ":item_id" => $result['item_id'],
                        ":delete" => 2,
                    ),true);
                    $result['assign_data'] = $enroll_data;

                    $explode_start_time = explode(" ",$result['start_time']);
                    $explode_end_time = explode(" ",$result['end_time']);
                    $start_date = $explode_start_time[0];
                    $start_hour = $explode_start_time[1];
                    $explode_start_hour = explode(":",$start_hour);
                    $start_hour = $explode_start_hour[0].":".$explode_start_hour[1];
                    $result['start_date'] = $start_date;
                    $result['start_hour'] = $start_hour;
                    
                    $explode_end_time = explode(" ",$result['end_time']);
                    $explode_end_time = explode(" ",$result['end_time']);
                    $end_date = $explode_end_time[0];
                    $end_hour = $explode_end_time[1];
                    $explode_end_hour = explode(":",$end_hour);
                    $end_hour = $explode_end_hour[0].":".$explode_end_hour[1];
                    $result['end_date'] = $end_date;
                    $result['end_hour'] = $end_hour;

                    /// promotion rules
                    $promotion_rules = $this->common->retriever("item_promotion_rules","*","where item_id = :item_id and active != :delete",array(
                        ":item_id" => $item_id,
                        ":delete" => 2
                    ),true);
                    $result['promotion_rules'] = $promotion_rules;
                    $current_time = $this->common->custom_time();
                    $promotion_status = 0;
                    if ($result['start_time'] <= $current_time and $result['end_time'] >= $current_time ){
                        $promotion_status = 1;
                    }
                    $result['promotion_status'] = $promotion_status;
                    
                    
                }

                $item_units = $this->common->retriever("item_units","*","where item_id = :item_id and active != :delete",array(
                    ":item_id" => $item_id,
                    ":delete" => 2
                ),true);
                $result['item_units'] = $item_units;
                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $item_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $result['images'] = $image_data;

                if ($promotion_info){
                    $rule_of_bonus = array();
                    $item = $result;
                    $merge_item_info = array(
                        "quantity" => 1,
                        "unit_id" => $item['default_unit_id'],
                        "item_id" => $item_id,
                        "rate" => $item['selling_price'],
                        "commission" => 0,
                        "offer_price" => $item['offer_price'],
                        "selling_price" => $item['selling_price'],
                        "name" => $item['name'],
                        "labor_cost_amount" => 0,
                        "labor_cost_type" => "flat",
                        "vat_amount" => 0,
                        "commission_amount" => 0,
                        "vat_type" => "flat",
                        "commission_type" => "flat",
                        "flat_quantity" => 1,
                        "cash_back" => $result['cash_back'],
                    );
                    try{
                        $quantity_as_default_unit = $this->common->item_unit_quantity($merge_item_info['quantity'],$item['default_unit_id'],$item_id,"default",$item['item_units'],$item['default_unit_id']);
                        $merge_item_info['flat_quantity'] = $quantity_as_default_unit;

                    }catch (Exception $exception){

                    }

                    if ($item['promotion_status']){
                        $item_bonus_rules = $this->common->retriever("item_promotion_rules","*","where item_id = :item_id and active != :delete",array(
                            ":item_id" => $item_id,
                            ":delete" => 2
                        ),true);
                        if ($item_bonus_rules){
                            if ($item['promotion_category'] == "manual"){
                                $item_bonus_rules = $this->common->aasort_by_order($item_bonus_rules,"sale_quantity","desc");

                                foreach ($item_bonus_rules as $rule){
                                    if ($rule['sale_quantity'] <= $merge_item_info['flat_quantity']){
                                        $rule_of_bonus = $rule;
                                        break;
                                    }
                                }
                            }
                            else{
                                $rule_of_bonus = $item_bonus_rules[0];
                            }


                        }

                    }
                    $other = new other();
                    $merge_item_info['bonus_rule'] = $rule_of_bonus;
                    $line_calculation = $other->item_line_total_calculation($merge_item_info);
                    $result['bonus_quantity'] = $line_calculation['bonus_quantity'];
                    $result['bonus_amount'] = $line_calculation['bonus_amount'];
                }
                if ($rating_info){
                    // rating data
                    $result['rating_info'] = $this->item_rating_data($item_id);

                }
                return $result;
            }
            return array();
        }
        function drug_info($drug_id){
            $sql = "
            left join tags as type_info on type_info.id = drugs.drug_type 
            left join tags as genetic_name_info on genetic_name_info.id = drugs.genetic_name 
            left join tags as company_name_info on company_name_info.id = drugs.company_name 
            where drugs.drug_id = :drug_id 
             ";
            $sql_data = array(
                ":drug_id" => $drug_id,
            );
            $columns = "drugs.*,type_info.tag as type_name,genetic_name_info.tag genetic_name_string,company_name_info.tag as company_name_string";

            $result = $this->common->retriever("drugs",$columns,$sql,$sql_data);
            if ($result){
                $sql = "left join tags on tags.id = drug_strengths.strength 
                where drug_strengths.drug_id = :drug_id and drug_strengths.active != :delete";
                $strengths = $this->common->retriever("drug_strengths","drug_strengths.*,tags.tag as strength_name",$sql,array(
                    ":drug_id" => $drug_id,
                    ":delete" => 2
                ),true);
                $result['strengths'] = $strengths;
                
                $sql = "left join tags on tags.id = drug_types.drug_type 
                where drug_types.drug_id = :drug_id and drug_types.active != :delete";
                $drug_types = $this->common->retriever("drug_types","drug_types.*,tags.tag as drug_type_name",$sql,array(
                    ":drug_id" => $drug_id,
                    ":delete" => 2
                ),true);
                $result['drug_types'] = $drug_types;
                
                return $result;
            }
            return array();
        }

        function item_rating_data($item_id){
            $result = array(
                array(
                    "total_star" => 0,
                    "percent" => 0,
                    "star_number" => 5
                ),
                array(
                    "total_star" => 0,
                    "percent" => 0,
                    "star_number" => 4
                ),
                array(
                    "total_star" => 0,
                    "percent" => 0,
                    "star_number" => 3
                ),
                array(
                    "total_star" => 0,
                    "percent" => 0,
                    "star_number" => 2
                ),
                array(
                    "total_star" => 0,
                    "percent" => 0,
                    "star_number" => 1
                ),
            );
            $rating_data = $this->common->retriever("item_reviews","rating","where item_id = :item_id",array(
                ":item_id" => $item_id
            ),true);
            foreach ($result as $key => $info){
                $filter = $this->common->filter_in_array($rating_data,array(
                    "rating" => $info['star_number']
                ));
                $result[$key]["total_star"] = count($filter);
            }
            $average = 0;
            $total_rating = 0;
            $total_rating_person = 0;
            foreach ($result as $key => $info){
                $total_rating += $info['star_number'] * $info['total_star'];
                $total_rating_person += $info['total_star'];
            }

            /// maker percent
            foreach ($result as $key => $info){
                if ($total_rating_person){
                    $result[$key]["percent"] = $info['total_star'] * 100 / $total_rating_person;
                }
            }

            if ($this->common->is_divisional($total_rating,$total_rating_person)){
                $average = $total_rating / $total_rating_person;
            }

            return array(
                "ratings" => $result,
                "average" => $average
            );
        }
        function item_info_by_branch_item_id($branch_item_id,$barcode=false,$enroll_info=false,$promotion_info=false,$rating_data=false){
            $result = array();
            if ($branch_item_id){
                try{
                    $branch_item = $this->common->retriever("branch_items","item_id,branch_id","where branch_item_id = :branch_item_id",array(
                        ":branch_item_id" => $branch_item_id
                    ));
                    if ($branch_item){
                        $item_id = $branch_item['item_id'];
                        $branch_id = $branch_item['branch_id'];
                        $result = $this->item_info($item_id,$barcode,$enroll_info,$branch_id,$promotion_info,$rating_data);
                    }

                }catch (Exception $exception){
                }
            }
            return $result;
        }
        function item_info_by_branch_item_code($branch_item_code,$barcode=false,$enroll_info=false,$promotion_info=false,$rating_data=false){
            $result = array();
            if ($branch_item_code){
                try{
                    $branch_item = $this->common->retriever("branch_items","item_id,branch_id","where code = :code",array(
                        ":code" => $branch_item_code
                    ));
                    if ($branch_item){
                        $item_id = $branch_item['item_id'];
                        $branch_id = $branch_item['branch_id'];
                        $result = $this->item_info($item_id,$barcode,$enroll_info,$branch_id,$promotion_info,$rating_data);
                    }

                }catch (Exception $exception){
                }
            }
            return $result;
        }

        function stock_info($item_id,$branch_id){

            $result = $this->common->retriever("branch_items","stock,average_rate,branch_id,item_id,branch_item_id","where item_id = :item_id and branch_id = :branch_id",array(
                ":item_id" => $item_id,
                ":branch_id" => $branch_id
            ));
            $sql = "left join items on items.item_id = branch_item_increments.item_id 
            left join item_units on item_units.id = items.default_unit_id 
            where branch_item_increments.item_id = :item_id and branch_item_increments.branch_id = :branch_id and 
            branch_item_increments.flat_amount > :minimum";
            $columns = "branch_item_increments.*,item_units.unit_name,items.default_unit_id";
            $increments_data = $this->common->retriever("branch_item_increments",$columns,$sql,array(
                ":item_id" => $item_id,
                ":minimum" => 0,
                ":branch_id" => $branch_id
            ),true);

            $increment_strings = array();
            if ($increments_data){
                $first_data = $increments_data[0];
                $increment_strings[] = "Opening stock <span class='uk-text-warning'>".$first_data['flat_amount']." ".$first_data['unit_name']."</span> at ".$this->common->text_date_time("",$first_data['time']);
                unset($increments_data[0]);
                $i = 1;
                foreach ($increments_data as $index => $item){
                    $sl = $i;
                    $increment_strings[] = "($sl.) Adjustment stock <span class='uk-text-warning'>".$item['flat_amount']." ".$item['unit_name']."</span> at ".$this->common->text_date_time("",$item['time']);
                    $i++;
                }
            }
            $increment_string = join("<br> ",$increment_strings);

            if ($result){
                $result['increment_string'] = $increment_string;
                return $result;
            }
            return array();

        }

        function accounts_map_info($id){
            $sql = "
             where id = :id";
            $sql_data = array(
                ":id" => $id,
            );

            $columns = "*";
            $result = $this->common->retriever("accounts_maps",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }

        function category_info($id){
            $sql = "
             where id = :id";
            $sql_data = array(
                ":id" => $id,
            );

            $columns = "*";
            $result = $this->common->retriever("categories",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }


        function session_accounts_map_info(){
            return $this->common->session_accounts_map_info();
        }

        function accounts_category_info($id){
            $sql = "
             where id = :id";
            $sql_data = array(
                ":id" => $id,
            );

            $columns = "*";
            $result = $this->common->retriever("accounts_categories",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }
        function dynamic_page_info($id,$label = false,$with_delete = false){
            $sql = " where id > :start";
            $sql_data = array(
                ":start" => 0,
            );
            if ($label){
                $sql .= " and label = :label";
                $sql_data[':label'] = $id;
            }
            else{
                $sql .= " and id = :id";
                $sql_data[':id'] = $id;
            }


            if (!$with_delete){
                $sql .= " and active != :active";
                $sql_data[':active'] = 2;
            }

            $columns = "*";
            $result = $this->common->retriever("dynamic_pages",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }
        function video_info($id){
            $sql = " where id > :start";
            $sql_data = array(
                ":start" => 0,
            );
            $sql .= " and id = :id";
            $sql_data[':id'] = $id;

            $columns = "*";
            $result = $this->common->retriever("page_videos",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }

        function self_payment_bank_cash(){
            $account_map_info = $this->session_accounts_map_info();
            $accounts_category = $account_map_info['accounts_category'];

            $sql = "inner join map_sources on map_sources.dependency = bank_cashes.bank_id and map_sources.active = :account_active 
             where bank_cashes.type = :bank_cash_type and bank_cashes.active  = :active and map_sources.category_id = :category";
            $sql_data = array(
                ":bank_cash_type" => "self",
                ":active" => 1,
                ":account_active" => 1,
                ":category" => $accounts_category,
            );
            $columns = "bank_cashes.*,map_sources.id as account_id";
            $result = $this->common->retriever("bank_cashes",$columns,$sql,$sql_data);
            if ($result){
                return $result;
            }
            return array();
        }




        function software_info($model=false,$customer_id=false,$need=array(),$just_sql_data=false,$without_error=false,$connection_object=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql_retrieve_data = array();
            $common = $this->common;
            $software_info = array(
                "title" => "Erp from page71.org",
                "currency" => "$",
                "time_zone" => "Asia/Dhaka",
                "time_format" => "d m Y",
                "logo" => "static/app/assets/img/default/no-image.png",
                "login_banner" => "static/app/assets/img/default/no-image.png",
                "favicon" => "favicon.ico",
                "email" => "info@page71.org",
                "company_name" => "page71.org",
                "construction_mode" => array(
                    "active" => 0,
                    "date" => date("Y-m-d"),
                    "time" => date("H:i"),
                ),
                "referral_bonus" => array(
                    "1_referral_bonus" => 10,
                    "2_referral_bonus" => 20,
                    "3_referral_bonus" => 30,
                ),
                "sms" => array(
                    "rate" => 0,
                    "handler" => 0,
                    "invoice" => 0,
                    "invoice_minimum_amount" => 500,
                    "service" => 0,
                    "service_minimum_amount" => 500,
                ),

                "https" => 0,
                "host_manager" => "vesta",
                "sub_domain_company_id" => "",
                "sub_domain_company_address" => "",
                "share_description" => "Share description",
                "share_image" => "static/app/assets/img/default/no-image.png",
                "is_main_domain" => $common->is_main_domain(),
                "company_db_prefix" => "admin",
                "recurring_service" => 0,
                "service_notification" => 0,
                "due_notification" => 0,
                "service_notification_template" => "Service notification template",
                "due_notification_template" => "Due notification template",
                "document_created_template" => "Document created template",
                "due_alert_template" => "Due alert template",
                "payment_confirmation_template" => "Payment confirmation template",
                "invoice_sms_template" => "Invoice sms template",
                "service_sms_template" => "Service sms template",
                "multiple_branch" => 0,
                "invoice_bill_options" => array(
                    "vat" => 0,
                    "commission" => 0,
                    "labor_cost" => 0,
                    "special_item" => 0,
                    "transport" => 0,
                ),
                "required_documents" => array(
                    "cash_sale" => 1,
                    "sale_return" => 0,
                    "cash_bill" => 1,
                    "bill_return" => 0,
                    "distribution_bill" => 0,
                    "transfer_bill" => 0,
                    "receipt" => 0,
                    "service" => 0,
                ),
                "document_authorization" => array(
                    "cash_sale" => 0,
                    "sale_return" => 0,
                    "cash_bill" => 0,
                    "bill_return" => 0,
                    "distribution_bill" => 0,
                    "transfer_bill" => 0,
                    "collection" => 0,
                    "payment" => 0,
                    "service" => 0,
                ),
                "pos" => 0,
                "pos_print_logo" => array(
                    "logo_switch" => 0,
                    "image" => ""
                ),
//                "pos_print_width" => array(
//                    "active" => "regular",
//                    "regular" => 300,
//                    "custom" => 400,
//                ),
                "pos_print_notes" => array(

                ),

                "about_page_seo" => array(
                    "title" => "title",
                    "content" => "",
                    "image" => "",
                    "keywords" => "",
                ),
                "about_page_rsc" => array(
                    "first_line" => "first_line",
                    "second_line" => "",
                    "third_line" => "",
                    "fourth_line" => "",
                    "video_link" => "",
                    "third_line_icon" => "",
                    "third_line_icon_title" => "",
                    "video_title" => "video_title",
                ),
                "about_page_attention" => array(
                    "big_size" => "Attention",
                    "small_size" => ""
                ),
                "about_page_banner_bg" => "static/app/assets/img/default/no-image.png",
                "about_page_custom_price_logo" => "static/app/assets/img/default/no-image.png",
                "about_page_faq_image" => "static/app/assets/img/default/question.jpg",
                "about_page_socials" => array(
                    "facebook" => "",
                    "twitter" => "",
                    "linkedin" => "",
                    "youtube" => ""
                ),
                "about_page_footer_links" => array(
                    "link_1" => array(
                        "name" => "",
                        "link" => ""
                    ),
                    "link_2" => array(
                        "name" => "",
                        "link" => ""
                    ),
                    "link_3" => array(
                        "name" => "",
                        "link" => ""
                    ),
                    "link_4" => array(
                        "name" => "",
                        "link" => ""
                    ),

                ),
                "offline" => array(
                    "active" => 0,
                    "customer_limit" => 100,
                    "invoice_limit" => 100,
                ),

                "about_page_script" => "",
                "about_page_default_price_plan" => 0,
                "about_page_form_heading" => "রেজিস্ট্রেশন",
                "about_page_price_plan_heading" => "Price plan heading",
                "accounts_map" => 0,
                "balance_sheet_template" => array(
                    array(
                        "parent" => "assets",
                        "bank_and_cash" => array(),
                    ),
                    array(
                        "parent" => "assets",
                        "other_current" => array(),
                    ),
                    array(
                        "parent" => "assets",
                        "long_term" => array(),
                    ),
                    array(
                        "parent" => "liabilities",
                        "current" => array(),
                    ),
                    array(
                        "parent" => "liabilities",
                        "long_term" => array(),
                    ),
                    array(
                        "parent" => "equity",
                        "other" => array(),
                    ),
                    array(
                        "parent" => "equity",
                        "retained_earnings" => array(),
                    ),
                ),
                "store_account_template" => array(
                    array(
                        "parent" => "store_account",
                        "store_account_flow" => array(),
                    ),

                ),

                "cash_flow_template" => array(
                    array(
                        "parent" => "operating_activities",
                        "sales" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "operating_activities",
                        "purchases" => array(),
                        "flow_type" => "out",
                    ),
                    array(
                        "parent" => "operating_activities",
                        "inventory" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "operating_activities",
                        "payroll" => array(),
                        "flow_type" => "out",
                    ),
                    array(
                        "parent" => "operating_activities",
                        "sales_taxes" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "operating_activities",
                        "other" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "investing_activities",
                        "property,_plant,_equipment" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "investing_activities",
                        "other" => array(),
                        "flow_type" => "out",
                    ),
                    array(
                        "parent" => "financing_activities",
                        "loans_and_lines_of_credit" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "financing_activities",
                        "owners_and_shareholders" => array(),
                        "flow_type" => "in",
                    ),
                    array(
                        "parent" => "financing_activities",
                        "other" => array(),
                        "flow_type" => "in",
                    ),
                ),

            );
            ///********************************************************///
            ///     If any change this model. Its affected on
            ///     (common->settings_merge,{{js setting content filter}},this bellow settings group)
            ///
            ///********************************************************///
            $default_settings = $software_info;



            /// all settings not need every where so advance option for get settings data
            $setting_groups = array(
                "basic" => array(
                    "title","currency","time_zone","time_format","logo","login_banner","favicon","email","company_name",
                    "construction_mode","https","is_main_domain","company_db_prefix","sub_domain_company_id",
                    "multiple_branch","invoice_bill_options","required_documents","document_authorization",
                    "pos","sub_domain_company_address","offline","accounts_map","host_manager"
                ),
                "referral_bonus" => array(
                    "referral_bonus"
                ),
                "share_template" => array(
                    "share_description","share_image"
                ),
                "cron_switch" => array(
                    "recurring_service","service_notification","due_notification"
                ),
                "notification_template" => array(
                    "service_notification_template","due_notification_template"
                ),
                "balance_sheet_template" => array(
                    "balance_sheet_template",
                ),
                "cash_flow_template" => array(
                    "cash_flow_template",
                ),
                "store_account_template" => array(
                    "store_account_template",
                ),

                "mail_template" => array(
                    "document_created_template","due_alert_template","payment_confirmation_template"
                ),
                "sms" => array(
                    "sms","invoice_sms_template","service_sms_template"
                ),
                "about_page_content" => array(
                    "about_page_seo","about_page_rsc","about_page_attention","about_page_banner_bg","about_page_socials",
                    "about_page_footer_links","about_page_script","about_page_form_heading","about_page_price_plan_heading",
                    "about_page_default_price_plan","about_page_faq_image","about_page_custom_price_logo",
                ),
                "pos" => array(
                    "pos","pos_print_notes","pos_print_logo"
                ),
                "accounts" => array(
                ),

            );
            $default_need = array(
                "basic" => true,
                "referral_bonus" => true,
                "share_template" => true,
                "cron_switch" => true,
                "notification_template" => true,
                "mail_template" => true,
                "sms" => true,
                "about_page_content" => true,
                "pos" => true,
                "accounts" => true,
                "balance_sheet_template" => true,
                "cash_flow_template" => true,
                "store_account_template" => true,

            );
            $default_need = array_merge($default_need,$need);
            $need_software_types = array();
            foreach ($default_need as $key => $value){
                if ($value){
                    $group_keys = $setting_groups[$key];
                    foreach ($group_keys as $label){
                        $need_software_types[] = "software_".$label;
                    }
                }
            }
            $join_need_software_types = $common->sql_in_maker($need_software_types);

            if ($model){
                $need_software_info = array();
                foreach ($default_need as $key => $value){
                    if ($value){
                        $group_keys = $setting_groups[$key];
                        foreach ($group_keys as $label){
                            $need_software_info[$label] = $software_info[$label];
                        }
                    }
                }

                $software_info = $need_software_info;
                return $software_info;
            }

            // if sub domain active or settings for customer then merge main domain settings as default settings
            $sub_domain = $common->sub_domain();
            if ($sub_domain or $customer_id){
                /// clear sub domain session

                /// merge with default by main domain new settings
                $sql = "where type_option = :type_option and source = :source and type in($join_need_software_types)";
                $sql_data = array(
                    ":type_option" => "",
                    ":source" => "",
                );
                $find = $common->retriever("settings","*",$sql,$sql_data,true,$common->main_domain_connection);

                // for offline data
                $sql_retrieve_data = $find;

                if ($find){
                    $software_info = $common->settings_merge($find,$default_settings);
                }

                $main_domain_retriever = new retrieve($connection_object);
                if ($customer_id){
                    $sub_domain_info = $main_domain_retriever->sub_domain_info_by_customer($customer_id);
                }
                else{
                    $sub_domain_info = $main_domain_retriever->sub_domain_info($sub_domain);
                }

                if ($sub_domain_info){
                    $customer_id = $sub_domain_info['customer_id'];
                    $software_info['sub_domain_company_id'] = $customer_id;
                    $software_info['sub_domain_company_address'] = $sub_domain_info['address_line_1']." ".$sub_domain_info['address_line_2'];
                    /// customer settings
                    $sql = "where source = :source and type in($join_need_software_types)";
                    $sql_data = array(
                        ":source" => $customer_id,
                    );
                    $find = $common->retriever("settings","*",$sql,$sql_data,true,$common->main_domain_connection);
                    $sql_retrieve_data = array_merge($sql_retrieve_data,$find);
                    if ($find){
                        $software_info = $common->settings_merge($find,$software_info);
                    }

                }
                else{
                    $return_object['errors'][] = "Sub domain info not found";
                }
            }

            $sql = "where type_option = :type_option and (source = :source or source is null)  and type in($join_need_software_types)";
            $sql_data = array(
                ":type_option" => "",
                ":source" => "",
            );
            $find = $common->retriever("settings","*",$sql,$sql_data,true,$connection_object);

            $sql_retrieve_data = array_merge($sql_retrieve_data,$find);
            if ($find){
                $software_info = $common->settings_merge($find,$software_info);
            }


            $need_software_info = array();
            foreach ($default_need as $key => $value){
                if ($value){
                    $group_keys = $setting_groups[$key];
                    foreach ($group_keys as $label){
                        $need_software_info[$label] = $software_info[$label];
                    }
                }
            }

            $software_info = $need_software_info;
            if($just_sql_data){
                return $sql_retrieve_data;
            }
            if ($without_error){
                return $software_info;
            }
            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            else{
                return $software_info;
            }


        }
        function settings_by_controller($model = false){
            $common = $this->common;
            $settings = array(
                "pos_layout" => "grid",
                "pos_print" => array(
                    "printer_type" => "",
                    "printer_value" => "",
                    "paper_size" => 48,
                ),
                "offline" => array(
                    "active" => 0,
                    "customer_limit" => 100,
                    "invoice_limit" => 100,
                ),
            );
            if ($model){
                return $settings;
            }
            $logged_user_id = $common->logged_user_id();
            $sql = "where type_option = :type_option and source = :source";
            $sql_data = array(
                ":type_option" => "controller",/// admin,system designer,employee
                ":source" => $logged_user_id

            );
            $find_settings = $common->retriever("settings","*",$sql,$sql_data,true);
            $json_types = ["pos_print","offline"];
            $number_types = [];
            foreach ($settings as $key => $value){
                $setting = $common->filter_in_array($find_settings,array(
                    "type" => $key
                ),false);
                if ($setting){
                    $this_value = $setting['value'];
                    if(strlen($common->index_number_in_list($json_types,$setting['type']))){
                        $this_value = json_decode($this_value,true);
                    }

                    if(strlen($common->index_number_in_list($number_types,$setting['type']))){
                        $this_value = floatval($this_value);
                    }

                    $settings[$setting['type']] = $this_value;
                }

            }
            $settings['printer_types'] = $this->initial_data->pos_printer_types();

            return $settings;
        }
        function settings_need_false_keys($true_values = array()){
            $default_need = array(
                "basic" => false,
                "referral_bonus" => false,
                "share_template" => false,
                "cron_switch" => false,
                "notification_template" => false,
                "mail_template" => false,
                "sms" => false,
                "about_page_content" => false,
                "pos" => false,
                "accounts" => false,
                "balance_sheet_template" => false,
                "cash_flow_template" => false,
                "store_account_template" => false,

            );
            $default_need = array_merge($default_need,$true_values);
            return $default_need;
        }
        function price_calculation_data($true_values = array()){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $return_object['find_data'] = $this->initial_data->price_calculation_requirement();
            $return_object['currency'] = "$";
            return $return_object;
        }

        function balance_sheet_template(){
            $software_info = $this->software_info_without_error(array_merge($this->settings_need_false_keys(),array(
                'balance_sheet_template' => true,
            )));
            return $software_info;
        }

        function store_account_template(){
            $software_info = $this->software_info_without_error(array_merge($this->settings_need_false_keys(),array(
                'store_account_template' => true,
            )));
            return $software_info;
        }

        function cash_flow_template(){
            $software_info = $this->software_info_without_error(array_merge($this->settings_need_false_keys(),array(
                'cash_flow_template' => true,
            )));
            return $software_info;
        }

        function find_users(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->find_mobile_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $mobile = $_REQUEST['mobile'];
                try{
                    $sql = "where mobile like :mobile and active=:active";
                    $columns = "id,user_id,email,mobile,name,member_id,image";
                    $sql_data = array(
                        ":mobile" => "%".$mobile."%",
                        ":active" => 1
                    );
                    $find = $common->retriever("controllers",$columns,$sql,$sql_data,true);
                    $return_object['find_data'] = $find;
                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = "Find fail for ".$exception->getMessage();
                }
            }
            return $return_object;
        }
        function before_map($document_source_id,$accounts_map){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (!$document_source_id){
                $return_object['errors'][] = "Document source id undefined";
            }
            else{
                try{
                    $child_sql = " as child inner join mapping as map on map.document_source = child.id 
                    where child.parent_id=:parent_id and map.accounts_map = :child_accounts_map and 
                    child.active=:child_active and child.transaction_type in(:debit_transaction,:credit_transaction) and 
                    child.source_type=:source_type";
                    $childes = "(select child.id from map_sources $child_sql )";
                    $sql = "left join map_sources on map_sources.id=mapping.account_source 
                    where mapping.document_source in $childes and mapping.accounts_map = :accounts_map order by mapping.account_source asc ";
                    $columns = "mapping.account_source,mapping.document_source,mapping.transaction_method";
                    $sql_data = array(
                        ":parent_id" => $document_source_id,
                        ":debit_transaction" => "debit",
                        ":credit_transaction" => "credit",
                        ":source_type" => "document",
                        ":child_active" => 1,
                        ":accounts_map" => $accounts_map,
                        ":child_accounts_map" => $accounts_map,
                    );
                    $find_data = $this->common->retriever("mapping",$columns,$sql,$sql_data,true);
                    $return_object['find_data'] = $find_data;

                    unset($sql_data[':accounts_map']);
//
                    //get childes info
                    $columns = "child.id,child.name,child.comment,child.transaction_type,child.source_type,child.parent_id,child.source_icon,child.advance_type";
//                    $columns = "*";
                    $find_child = $this->common->retriever("map_sources",$columns,$child_sql,$sql_data,true);
                    $return_object['find_child'] = $find_child;

                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;
        }
        function items(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;

            try{
                $sub_sql = "(select sum(stock.value) as total_quantity from batches left join last_updates as stock on stock.type=batches.batch_id 
                where batches.item_id = items.item_id group by batches.item_id)";
                $sql = "  where items.active=:active and $sub_sql > 0";
                $columns = "items.*,$sub_sql as total_stock";
                $sql_data = array(
                    ":active" => 1,
                );
                $find = $common->retriever("items",$columns,$sql,$sql_data,true);
                if ($find){
                    $item_ids = array();
                    foreach ($find as $item){
                        $item_id = $item['item_id'];
                        $item_ids[] = $item_id;
                    }
                    if ($item_ids){

                        /// get item bonus quantities
                        $join_items = join(",",$item_ids);
                        $sql = "where item_id in ($join_items) and active=:active";
                        $sql_data = array(
                            ":active" => 1
                        );
                        $data = $common->retriever("item_bonus_quantities","*",$sql,$sql_data,true);
                        //get item batches
                        $batch_sql = "left join last_updates as stock_info on stock_info.type=batches.batch_id  
                        where batches.item_id in ($join_items) and batches.active=:active and stock_info.value > 0";
                        $batch_sql_data = array(
                            ":active" => 1
                        );
                        $batch_data = $common->retriever("batches","batches.*,stock_info.value as stock",$batch_sql,$batch_sql_data,true);
                        if ($data){
                            foreach ($item_ids as $item){
                                $item_index = $common->custom_filter($find,"item_id",$item);
                                $filter_keys = array(
                                    "item_id" => $item
                                );
                                $bonus_quantities = $this->initial_data->filter_in_array($data,$filter_keys);
                                $batches = $this->initial_data->filter_in_array($batch_data,$filter_keys);
                                if (strlen($item_index)){
                                    $find[$item_index]['bonus_quantities'] = $bonus_quantities;
                                    $find[$item_index]['batches'] = $batches;
                                }
                            }
                        }
                    }
                }
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = "Find fail for ".$exception->getMessage();
            }

            return $return_object;
        }
        function estimate_items($keyword,$limit = 0){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                }
                $sql = " left join tags as brand_info on brand_info.id = items.brand 
                    left join branch_items on branch_items.item_id = items.item_id 
                    left join tags as group_info on group_info.id = items.group_id 
                    left join categories as category_info on category_info.id = items.category  
                     where items.active != :active and 
                    (
                    items.name like :name_keyword or 
                    items.bangla_item_name like :bangla_name_keyword or 
                    items.alternate_name like :alternate_name_keyword or 
                    items.code like :code_keyword or 
                    items.model_number like :model_keyword or 
                    brand_info.tag like :brand_keyword or 
                    category_info.name like :category_keyword or 
                    group_info.tag like :group_keyword 
                    ) ";
                $sql_data = array(
                    ":active" => 2,
                    ":name_keyword" => "%".$keyword."%",
                    ":bangla_name_keyword" => "%".$keyword."%",
                    ":alternate_name_keyword" => "%".$keyword."%",
                    ":code_keyword" => "%".$keyword."%",
                    ":brand_keyword" => "%".$keyword."%",
                    ":model_keyword" => "%".$keyword."%",
                    ":group_keyword" => "%".$keyword."%",
                    ":category_keyword" => "%".$keyword."%",
                );

                if (!$branch_id){
                    $sql .= " and branch_items.branch_id = :branch_id ";
                    $sql_data[':branch_id'] = $this->common->logged_branch_id();
                }
                else{
                    $sql .= " and branch_items.branch_id = :branch_id ";
                    $sql_data[':branch_id'] = $branch_id;
                }


                if($limit){
                    $sql .= " limit $limit ";
                }
                else{
                    $sql .= " limit 100 ";
                }


                $columns = "items.name,items.default_unit_id,branch_items.branch_id,
                group_info.tag as group_name,brand_info.tag as brand_name,items.model_number,items.code as item_code,
                items.alternate_name,items.item_id,items.category,items.selling_price,items.purchase_price,items.offer_price,
                items.vat_type,items.vat_amount,items.sale_labor_cost_type,items.sale_labor_cost_amount,items.purchase_labor_cost_type,
                items.purchase_labor_cost_amount,items.sale_commission_type,items.sale_commission_amount,items.purchase_commission_type,
                items.purchase_commission_amount,items.tax_account_id,items.bangla_item_name,category_info.name as category_name";
                $items = $this->common->retriever("items",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $items;

                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function documents($limit,$skip,$count=false,$initial_data_only=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $start_time = $common->custom_time();
            $document_type = "";
            $type_option = "";
            $customer_payments = false;
            $from_main_db = false;
            $sub_domain_info = array();
            $sub_domain = "";
            $customer_id = "";
            $logged_branch_id = $common->logged_branch_id();
            $original_connection = $common->connection;
            if (isset($_REQUEST['customer_payments']) or isset($_REQUEST['from_main_db'])){
                if (isset($_REQUEST['customer_payments'])){
                    $customer_payments = true;
                }

                $from_main_db = true;
                $sub_domain = $common->sub_domain();
                if ($sub_domain){
                    $common->connection = $common->main_domain_connection;
                }
            }

            if (isset($_REQUEST['receiver_id'])){
                $customer_id = $_REQUEST['receiver_id'];
            }
            $keyword_labels = array(
                "receiver_name" => false,
                "company_name" => false,
                "bangla_company_name" => false,
                "sales_person_name" => false,
                "delivery_member_id" => false,
                "return_member_id" => false,
                "change_member_id" => false,
                "recognition_member_id" => false,
                "cancel_member_id" => false,
                "memo_number" => false,
                "date_search" => false,
                "document_member_id" => false,
            );



            if(isset($_REQUEST['document_type'])){
                $document_type = $_REQUEST['document_type'];
            }
            else{
                $return_object['errors'][] = "Document type undefined";
            }
            if(isset($_REQUEST['type_option'])){
                $type_option = $_REQUEST['type_option'];
            }
            else{
                $return_object['errors'][] = "Document type option undefined";
            }

            //// search customization by keyword labels
            if (isset($_REQUEST['keyword_labels'])){
                $request_keyword_labels = explode(",",$_REQUEST['keyword_labels']);
                if ($type_option == "cash_sale" or $type_option == "cash_bill"){
                    foreach ($request_keyword_labels as $value){
                        $keyword_labels[$value] = true;
                    }
                }


            }
            else{
                $_REQUEST['keyword_labels'] = "";
            }

            $keyword = "";
            if (isset($_REQUEST['keyword'])) {
                $keyword = $_REQUEST['keyword'];
                $keyword = trim($keyword);
                if ($type_option == "undelivered_cash_sale" or $type_option == "cash_sale") {
                    $keyword = str_replace("UD", "", $keyword);
                }
            }

            if (!$common->error_in_object($return_object)){
                $sql = " ";
                $memo = false;
                $memo_types = array("cash_memo","bill_memo","return_cash_memo","return_bill_memo","distributed_bill_memo","transferred_bill_memo","receipt_memo","service_memo","sms_memo");
                $index_of_memo = $common->index_number_in_list($memo_types,$type_option);
                if (strlen($index_of_memo)){
                    $memo = 1;
                }
                if ($type_option == "cash_sale" or $type_option == "cash_bill"){
                    $sql .= "  inner join invoice_bills on invoice_bills.document_row_id=documents.id ";
                    $sql .= " left join customer_vendors on  customer_vendors.user_id = invoice_bills.receiver_id ";
                    $sql .= " left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id";
                    $sql .= " left join controllers on controllers.user_id = user_sales_records.user_id 
                    ";

                    if ($keyword){
                        $sql .= " left join delivery_challans on delivery_challans.document_row_id_of = invoice_bills.document_row_id ";
                        $sql .= "left join documents as delivery_info on delivery_info.id = delivery_challans.document_row_id ";
                        $sql .= "left join invoice_bill_returns on invoice_bill_returns.document_row_id_of = invoice_bills.document_row_id ";
                        $sql .= "left join documents as return_info on return_info.id = invoice_bill_returns.document_row_id ";
                        $sql .= "left join delivery_changes on delivery_changes.document_row_id_of = delivery_challans.document_row_id ";
                        $sql .= "left join documents as change_info on change_info.id = delivery_changes.document_row_id ";
                        
                        $sql .= "left join recognition_slips on recognition_slips.document_row_id_of = invoice_bills.document_row_id ";
                        $sql .= "left join documents as recognition_info on recognition_info.id = recognition_slips.document_row_id ";
                        
                        $sql .= "left join undelivered_cancel_records on undelivered_cancel_records.document_row_id_of = invoice_bills.document_row_id ";
                        $sql .= "left join documents as cancel_info on cancel_info.id = undelivered_cancel_records.document_row_id 
                        
                        
                        ";
                    }
                }
                elseif ($type_option == "delivery_challan"){
                    $sql .= "  inner join delivery_challans on delivery_challans.document_row_id=documents.id 
                    left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                    left join documents as root_document on root_document.id = invoice_bills.document_row_id 
                    left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                    left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                    left join controllers on controllers.user_id = user_sales_records.user_id 
                    
                    ";
                }
                elseif ($type_option == "undelivered_cash_sale"){
                    $sql .= "  left join invoice_bills on invoice_bills.document_row_id = documents.id  
                    left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                    left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                    left join controllers on controllers.user_id = user_sales_records.user_id 
                    
                    ";
                }

                elseif ($type_option == "sale_return"){
                    $sql .= "  inner join invoice_bill_returns on invoice_bill_returns.document_row_id=documents.id
                    left join documents as root_document on root_document.id = invoice_bill_returns.document_row_id_of
                    left join invoice_bills on invoice_bills.document_row_id = invoice_bill_returns.document_row_id_of
                    left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id
                    left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                    left join controllers on controllers.user_id = user_sales_records.user_id 
                    ";
                }


                elseif ($type_option == "gdn"){
                    $sql .= " inner join gdns on gdns.document_row_id = documents.id ";
                }
                elseif ($type_option == "payment"){
                    $sql .= "left join branches on branches.branch_id = documents.branch_id ";
                }

                elseif ($type_option == "customer_order"){
                    $sql .= " left join orders on orders.document_row_id = documents.id ";
                }

                elseif ($type_option == "sale_recognition" or $type_option == "stock_recognition" or $type_option == "stock_out_recognition"){
                    $sql .= " inner join recognition_slips on recognition_slips.document_row_id = documents.id ";
                }

                elseif ($memo){
                    $sql .= " inner join payments on payments.document_row_id = documents.id 
                    inner join payment_requests on payment_requests.id = payments.request_row_id 
                    inner join documents as root_document on root_document.id = payment_requests.document_row_id ";
                }
                elseif ($document_type == "service" and $type_option == "prescription"){
                    $sql .= " inner join prescriptions on prescriptions.document_row_id = documents.id 
                    left join customer_vendors on customer_vendors.user_id = prescriptions.receiver_id ";
                }
                elseif ($document_type == "service"){
                    $sql .= " inner join services on services.document_row_id = documents.id ";
                }




                $sql .= " left join checked_documents on checked_documents.document_row_id = documents.id 
                where documents.type=:type and documents.type_option=:type_option and documents.active!=:active ";
                $sql_data = array(
                    ":type" => $document_type,
                    ":type_option" => $type_option,
                    ":active" => 2,
                );

                if ($type_option == "undelivered_cash_sale"){
                    $sql .= " and invoice_bills.deliverable = :deliverable_status ";
                    $sql_data[':type_option'] = "cash_sale";
                    $sql_data[':deliverable_status'] = 1;
                }
                if ($memo){
                    $sql .= " and root_document.active != :root_active ";
                    $sql_data[':root_active'] = 2;
                }

                if (isset($_REQUEST['document_id'])){
                    $sql .= " and documents.document_id = :document_id ";
                    $sql_data[':document_id'] = $_REQUEST['document_id'];

                }
                if ($type_option == "customer_order" and $customer_id){
                    $sql .= " and orders.receiver_id = :receiver_id ";
                    $sql_data[':receiver_id'] = $customer_id;
                }
                if ($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){
                    $sql .= " and prescriptions.receiver_id = :receiver_id ";
                    $sql_data[':receiver_id'] = $this->get_customer_id_by_controller_id($common->logged_user_id());
                }



                if ($customer_payments){

                    if (isset($sub_domain_info['customer_id'])){
                        $customer_id = $sub_domain_info['customer_id'];
                    }

                    $sql .= "  and services.receiver_id = :customer_id ";
                    $sql_data[':customer_id']= $customer_id;
                }
                elseif($type_option == "customer_order" ){

                }
                elseif($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){

                }
                elseif(isset($_REQUEST['document_id'])){

                }
                else{
                    $sql .= " and documents.branch_id = :branch_id ";
                    $sql_data[':branch_id']= $logged_branch_id;
                }

                if ($keyword){
                    $like_plus = "";
                    $like_lines = array();
//                    if ($type_option == "cash_sale" or $type_option == "cash_bill" or $type_option == "delivery_challan" or $type_option == "undelivered_cash_sale"){
                    if ($type_option == "cash_sale" or $type_option == "cash_bill"){
                        if ($keyword_labels['receiver_name']){
                            $like_lines[]= " customer_vendors.name like :receiver_name  ";
                            $sql_data[":receiver_name"] = "%".$keyword."%";
                        }

                        if ($keyword_labels['company_name']){
                            $like_lines[] = " customer_vendors.company_name like :company_name  ";
                            $sql_data[":company_name"] = "%".$keyword."%";
                        }

                        if ($keyword_labels['bangla_company_name']) {
                            $like_lines[] = " customer_vendors.bangla_company_name like :bangla_company_name  ";
                            $sql_data[":bangla_company_name"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['sales_person_name']) {
                            $like_lines[] = " controllers.name like :sales_person_name  ";
                            $sql_data[":sales_person_name"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['delivery_member_id']) {
                            $like_lines[] = " delivery_info.member_id like :delivery_member_id  ";
                            $sql_data[":delivery_member_id"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['return_member_id']) {
                            $like_lines[] = " return_info.member_id like :return_member_id  ";
                            $sql_data[":return_member_id"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['change_member_id']) {
                            $like_lines[] = " change_info.member_id like :change_member_id  ";
                            $sql_data[":change_member_id"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['recognition_member_id']) {
                            $like_lines[] = " recognition_info.member_id like :recognition_member_id  ";
                            $sql_data[":recognition_member_id"] = "%" . $keyword . "%";
                        }

                        if ($keyword_labels['cancel_member_id']) {
                            $like_lines[] = " cancel_info.member_id like :cancel_member_id  ";
                            $sql_data[":cancel_member_id"] = "%" . $keyword . "%";
                        }


                    }
                    elseif ($type_option == "sale_return"){
                        $like_plus .= " or customer_vendors.name like :receiver_name  ";
                        $like_plus .= " or customer_vendors.company_name like :company_name  ";
                        $like_plus .= " or customer_vendors.bangla_company_name like :bangla_company_name  ";
                        $like_plus .= " or root_document.member_id like :root_member_id  ";
                        $like_plus .= " or controllers.name like :sales_person_name  ";
                        $sql_data[":receiver_name"] = "%".$keyword."%";
                        $sql_data[":company_name"] = "%".$keyword."%";
                        $sql_data[":bangla_company_name"] = "%".$keyword."%";
                        $sql_data[":root_member_id"] = "%".$keyword."%";
                        $sql_data[":sales_person_name"] = "%".$keyword."%";
                    }

                    /// not join above condition
                    if ($type_option == "delivery_challan"){
                        $like_plus .= " or root_document.member_id like :root_member_id  ";
                        $sql_data[":root_member_id"] = "%".$keyword."%";

                    }
                    elseif ($type_option == "sale_recognition" or $type_option == "stock_recognition" or $type_option == "stock_out_recognition"){
                        $like_plus .= " or recognition_slips.memo_number like :memo_number  ";
                        $sql_data[":memo_number"] = "%".$keyword."%";

                    }
                    elseif ($type_option == "payment"){
                        $like_plus .= " or branches.name like :branch_name  ";
                        $sql_data[":branch_name"] = "%".$keyword."%";
                        $like_plus .= " or branches.member_id like :branch_member_id  ";
                        $sql_data[":branch_member_id"] = "%".$keyword."%";


                    }


                    elseif ($type_option == "cash_sale" or $type_option == "cash_bill"){
                        if ($keyword_labels['memo_number']) {
                            $like_lines[] = " invoice_bills.memo_number like :memo_number  ";
                            $sql_data[":memo_number"] = "%" . $keyword . "%";
                        }

                    }

                    if ($type_option == "cash_sale" or $type_option == "cash_bill") {
                        if ($keyword_labels['date_search']) {
                            $like_lines[] = " documents.time like :date_search  ";
                            $sql_data[":date_search"] = "%" . $keyword . "%";
                        }
                    }
                    else{
                        $like_plus .= " or documents.time like :date_search  ";
                        $sql_data[":date_search"] = "%" . $keyword . "%";
                    }



                    if ($type_option == "cash_sale" or $type_option == "cash_bill") {
                        if ($keyword_labels['document_member_id']) {
                            $like_lines[] = " documents.member_id like :document_member_id  ";
                            $sql_data[":document_member_id"] = "%" . $keyword . "%";
                        }

                        if ($like_lines){
                            $like_plus = join(" or ",$like_lines);
                            $sql .= " and ( $like_plus ) ";
                        }


                    }
                    else{
                        $sql .= " and ( 
                        documents.member_id like :document_member_id $like_plus 
                         ) ";
                        $sql_data[":document_member_id"] = "%" . $keyword . "%";
                    }


                }
                if ($initial_data_only){
                    if (isset($_REQUEST['check_next_query_date'])){
                        $initial_data = array();
                        if (isset($_REQUEST['current_search_date'])){
                            $sql = " where documents.type = :type and documents.type_option = :type_option and date(documents.time) < :current_date
                            and documents.active != :delete ";
                            $sql_data = array(
                                ":type_option" => $type_option,
                                ":delete" => 2,
                                ":type" => $document_type,
                                ":current_date" => $_REQUEST['current_search_date'],

                            );
                            if ($type_option != "customer_order"){
                                if ($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){

                                }
                                else{
                                    $sql .= " and documents.branch_id = :branch_id ";
                                    $sql_data[':branch_id'] = $logged_branch_id;
                                }

                            }



                            $join_query = "";
                            if ($type_option == "undelivered_cash_sale"){
                                $join_query .= " left join invoice_bills on invoice_bills.document_row_id = documents.id ";
                                $sql .= " and invoice_bills.deliverable = :deliverable_status ";
                                $sql_data[':type_option'] = "cash_sale";
                                $sql_data[':deliverable_status'] = 1;
                            }
                            elseif ($type_option == "customer_order" and $customer_id){
                                $join_query .= " left join orders on orders.document_row_id = documents.id ";
                                $sql .= " and orders.receiver_id = :receiver_id ";
                                $sql_data[':receiver_id'] = $customer_id;
                            }
                            elseif($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){
                                $join_query .= " left join prescriptions on prescriptions.document_row_id = documents.id ";
                                $sql .= " and prescriptions.receiver_id = :receiver_id ";
                                $sql_data[':receiver_id'] = $this->get_customer_id_by_controller_id($common->logged_user_id());
                            }


                            $sql .= " order by documents.time desc ";
                            $next_data = $common->retriever("documents","date(documents.time) as date,documents.id",$join_query.$sql,$sql_data);
                            if ($next_data){
                                $initial_data['next_query_date'] = $next_data['date'];

                            }
                            $initial_data['execution_time'] = $common->date_difference($start_time,$common->custom_time());
                            $initial_data['current_search_date'] = $_REQUEST['current_search_date'];
                        }


                        return $initial_data;
                    }
                    else{
                        $sql = " where documents.type = :type and documents.type_option = :type_option and documents.active != :delete ";
                        $sql_data = array(
                            ":delete" => 2,
                            ":type_option" => $type_option,
                            ":type" => $document_type,
                        );
                        if ($type_option != "customer_order"){
                            if ($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){

                            }
                            else{
                                $sql .= " and documents.branch_id = :branch_id ";
                                $sql_data[':branch_id'] = $logged_branch_id;
                            }
                        }

                        $join_query = "";
                        if ($type_option == "undelivered_cash_sale"){
                            $join_query .= " left join invoice_bills on invoice_bills.document_row_id = documents.id ";
                            $sql .= " and invoice_bills.deliverable = :deliverable_status ";
                            $sql_data[':type_option'] = "cash_sale";
                            $sql_data[':deliverable_status'] = 1;
                        }
                        elseif ($type_option == "customer_order" and $customer_id){
                            $join_query .= " left join orders on orders.document_row_id = documents.id ";
                            $sql .= " and orders.receiver_id = :receiver_id ";
                            $sql_data[':receiver_id'] = $customer_id;
                        }
                        elseif($type_option == "prescription" and $common->logged_user_type() == "customer_controller"){
                            $join_query .= " left join prescriptions on prescriptions.document_row_id = documents.id ";
                            $sql .= " and prescriptions.receiver_id = :receiver_id ";
                            $sql_data[':receiver_id'] = $this->get_customer_id_by_controller_id($common->logged_user_id());
                        }

                        $first_data = $common->retriever("documents","date(documents.time) as date,documents.id",$join_query.$sql,$sql_data);
                        $first_execution_time = $common->date_difference($start_time,$common->custom_time());
                        $sql .= " order by documents.time desc ";
                        $last_data = $common->retriever("documents","date(documents.time) as date,documents.id",$join_query.$sql,$sql_data);
                        $last_execution_time = $common->date_difference($start_time,$common->custom_time());
                        $initial_data = array();
                        if ($first_data){
                            $initial_data['first_execution_time'] = $first_execution_time;
                            $initial_data['first_date'] = $first_data['date'];
                        }
                        if($last_data){
                            $first_data['last_execution_time'] = $last_execution_time;
                            $initial_data['last_date'] = $last_data['date'];
                        }

                        return $initial_data;
                    }

                }
                else{
                    if (isset($_REQUEST['current_search_date']) and !$keyword){
                        $sql .= " and date(documents.time) = :date ";
                        $sql_data[':date'] = $_REQUEST['current_search_date'];
                    }

                    $sql .= " order by documents.time desc";

                    if (!$count){
                        $sql .= " limit $skip,$limit";
                    }

                    $columns = "documents.*,
                    concat(extract(day from documents.time),' ',MONTHNAME(documents.time)) as doc_time,
                    documents.authorization_status as authorized,checked_documents.status as check_status_text
                    ";
                    if ($type_option == "cash_sale" or $type_option == "cash_bill" or $type_option == "undelivered_cash_sale" ){
                        $columns .= ",customer_vendors.company_name as receiver_name,controllers.name as flag,customer_vendors.image as receiver_image,invoice_bills.distribution_status";
                    }
                    elseif ($type_option == "sale_return"){
                        $columns .= ",customer_vendors.company_name as receiver_name,controllers.name as flag,customer_vendors.image as receiver_image";
                    }
                    elseif ($type_option == "prescription"){
                        $columns .= ",customer_vendors.company_name as receiver_name,customer_vendors.mobile as flag";
                    }

                    elseif ($type_option == "payment"){
                        $columns .= ",branches.name as receiver_name,branches.member_id as flag";
                    }



//                echo $columns." <br> ".$columns."<br><br>";
//                echo $columns." <br> ".$sql."<br><br><pre>";
//                print_r($sql_data);
                    if ($count){
                        try{
                            $count_data = $common->data_counter("documents",$columns,$sql,$sql_data);
                            $return_object['total'] = $count_data;
                            $return_object['sql'] = $sql;
                            $return_object['sql_data'] = $sql_data;
                            $return_object['status'] = 1;
                            $return_object['labels'] = $_REQUEST['keyword_labels'];
                            $return_object['keyword_data'] = $keyword_labels;
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data count failed for ".$exception->getMessage();
                        }
                    }
                    else{
                        try{
                            $find = $common->retriever("documents",$columns,$sql,$sql_data,true);
                            if ($type_option == "undelivered_cash_sale"){
                                $new_find_data = array();
                                foreach ($find as $item){
                                    $item['member_id'] = "UD".$item['member_id'];
                                    $item['type_option'] = "undelivered_cash_sale";
                                    $new_find_data[] = $item;
                                }
                                $find = $new_find_data;
                            }
                            $return_object['find_data'] = $find;
                            $return_object['status'] = 1;
                            $return_object['sql'] = $sql;
                            $return_object['sql_data'] = $sql_data;
                            $return_object['labels'] = $_REQUEST['keyword_labels'];
                        }catch (Exception $exception){
                            $return_object['errors'][] = "Data find failed for ".$exception->getMessage();
                        }
                    }
                }
//

                $common->connection = $original_connection;

            }

            return $return_object;
        }


        function invoice_bill_items($invoice_row_id, $json=false,$stock=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $join = "";
            if ($stock){
                $join = " left join branch_items on branch_items.item_id = items.item_id 
                left join item_units as default_unit on default_unit.id = items.default_unit_id ";
            }
            $sql = " left join items on items.item_id=invoice_bill_items.item_id 
            left join item_units on item_units.id = invoice_bill_items.unit_id 
            $join 
                where invoice_bill_items.document_row_id = :document_row_id";
            $sql_data = array(
                ":document_row_id" => $invoice_row_id
            );
            $columns = "invoice_bill_items.*,items.name,item_units.unit_name,items.default_unit_id,items.stock_trace";
            if ($stock){
                $sql .= " and branch_items.branch_id = :branch_id ";
                $sql_data[':branch_id'] = $this->common->logged_branch_id();
                $columns .= ",branch_items.stock,default_unit.unit_name as default_unit_name";
            }
            $find_items = $this->common->retriever("invoice_bill_items",$columns,$sql,$sql_data,true);
            if ($find_items){
                $item_ids_for_join = array();
                foreach ($find_items as $item){
                    $item_id = $item['item_id'];
                    $item_ids_for_join[] = "'".$item_id."'";
                }
                $join_item_ids = join(",",$item_ids_for_join);
                $item_units_sql = "where item_id in($join_item_ids) and active != :active";
                $item_units_sql_data = array(
                    ":active" => 2
                );
                $item_units_columns = "item_units.*";
                $item_units = $this->common->retriever("item_units",$item_units_columns,$item_units_sql,$item_units_sql_data,true);
                if ($item_units){
                    $i = 0;
                    foreach ($find_items as $item){
                        $item_id = $item['item_id'];
                        $filter_keys = array(
                            "item_id" => $item_id
                        );
                        $filter_units = $this->common->filter_in_array($item_units,$filter_keys);
                        $find_items[$i]['units'] = $filter_units;
                        $i++;

                    }

                }
                else{
                    $return_object['errors'][] = "Items units not found";
                }

            }

            if ($json){
                $return_object['find_data'] = $find_items;
                $return_object['status'] = 1;
                return $return_object;
            }
            return $find_items;
        }
        function return_invoice_bill_return_items($document_row_id, $json=false,$stock=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $join = "";
            if ($stock){
                $join = " left join branch_items on branch_items.item_id = items.item_id 
                left join item_units as default_unit on default_unit.id = items.default_unit_id ";
            }
            $sql = " left join items on items.item_id=invoice_bill_return_items.item_id 
            left join item_units on item_units.id = invoice_bill_return_items.unit_id 
            $join 
                where invoice_bill_return_items.document_row_id = :document_row_id";
            $sql_data = array(
                ":document_row_id" => $document_row_id
            );
            $columns = "invoice_bill_return_items.*,items.name,item_units.unit_name";
            if ($stock){
                $sql .= " and branch_items.branch_id = :branch_id ";
                $sql_data[':branch_id'] = $this->common->logged_branch_id();
                $columns .= ",branch_items.stock,default_unit.unit_name as default_unit_name";
            }
            $find_items = $this->common->retriever("invoice_bill_return_items",$columns,$sql,$sql_data,true);
            if ($find_items){
                $item_ids_for_join = array();
                foreach ($find_items as $item){
                    $item_id = $item['item_id'];
                    $item_ids_for_join[] = "'".$item_id."'";
                }
                $join_item_ids = join(",",$item_ids_for_join);
                $item_units_sql = "where item_id in($join_item_ids) and active != :active";
                $item_units_sql_data = array(
                    ":active" => 2
                );
                $item_units_columns = "item_units.*";
                $item_units = $this->common->retriever("item_units",$item_units_columns,$item_units_sql,$item_units_sql_data,true);
                if ($item_units){
                    $i = 0;
                    foreach ($find_items as $item){
                        $item_id = $item['item_id'];
                        $filter_keys = array(
                            "item_id" => $item_id
                        );
                        $filter_units = $this->common->filter_in_array($item_units,$filter_keys);
                        $find_items[$i]['units'] = $filter_units;
                        $i++;

                    }

                }
                else{
                    $return_object['errors'][] = "Items units not found";
                }

            }

            if ($json){
                $return_object['find_data'] = $find_items;
                $return_object['status'] = 1;
                return $return_object;
            }
            return $find_items;
        }
        function distributional_invoice_bill_items($invoice_row_id,$json=true,$include_units=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql = " left join items on items.item_id=invoice_bill_items.item_id 
            left join item_units on item_units.id = invoice_bill_items.unit_id 
            left join branch_items on branch_items.item_id = items.item_id 
            left join item_units as default_unit on default_unit.id = items.default_unit_id 
            where invoice_bill_items.document_row_id = :document_row_id
            and branch_items.branch_id = :branch_id ";
            $sql_data = array(
                ":document_row_id" => $invoice_row_id,
                ":branch_id" => $this->common->logged_branch_id()
            );
            $columns = "invoice_bill_items.*,items.name,item_units.unit_name,items.default_unit_id,
            branch_items.stock,default_unit.unit_name as default_unit_name,branch_items.branch_item_id";

            $find_items = $this->common->retriever("invoice_bill_items",$columns,$sql,$sql_data,true);
            /// make stock quantity as invoice/bill items unit id
            if ($find_items){
                $item_ids_for_join = array();
                foreach ($find_items as $item){
                    $item_id = $item['item_id'];
                    $item_ids_for_join[] = "'".$item_id."'";
                }
                $join_item_ids = join(",",$item_ids_for_join);
                $item_units_sql = "where item_id in($join_item_ids) and active != :active";
                $item_units_sql_data = array(
                    ":active" => 2
                );
                $item_units_columns = "item_units.*";
                $item_units = $this->common->retriever("item_units",$item_units_columns,$item_units_sql,$item_units_sql_data,true);
                if ($item_units){
                    $i = 0;
                    $delete_items = array();
                    foreach ($find_items as $item){
                        $item_id = $item['item_id'];
                        $unit_id = $item['unit_id'];
                        $stock = $item['stock'];
                        $default_unit_id = $item['default_unit_id'];
                        $name = $item['name'];
                        $quantity = $item['quantity'];
                        $distribution_amount = $item['distribution_amount'];
                        $return_quantity = $item['return_quantity'];
                        $distributional_quantity = $quantity - ($distribution_amount + $return_quantity);
                        if ($distributional_quantity <= 0){
                            $delete_items[] = $item_id;
                        }
                        $filter_keys = array(
                            "item_id" => $item_id
                        );
                        $filter_units = $this->common->filter_in_array($item_units,$filter_keys);
                        $stock_as_unit = 0;
                        if ($filter_units){
                            $stock_as_unit = $this->common->item_unit_quantity($stock,"default","",$unit_id,$filter_units,$default_unit_id);
                        }
                        else{
                            $return_object['errors'][] = $name." item units not found";
                        }
                        $find_items[$i]['stock_as_unit'] = $stock_as_unit;
                        $find_items[$i]['distributional_quantity'] = $distributional_quantity;
                        if ($include_units){
                            $find_items[$i]['units'] = $filter_units;
                        }
                        $i++;

                    }
                    if ($delete_items){
                        foreach ($delete_items as $item_id){
                            $index = $this->common->index_number_in_array($find_items,"item_id",$item_id);
                            if (strlen($index)){
                                array_splice($find_items,$index,1);
                            }
                        }

                    }
//                    echo "<pre>";
//                    print_r($find_items);

                }
                else{
                    $return_object['errors'][] = "Items units not found";
                }

            }
            if (!$json){
                return $find_items;
            }
            $return_object['find_data'] = $find_items;
            $return_object['status'] = 1;
            return $return_object;
        }



        function invoice_last_update(){
            $data = array(
                "note" => "",
                "remarks" => "",
            );
            $user_cookies = $this->common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            /// get last note by this user
            try{
                $note = $this->common->get_last_update_value("invoice_note",$logged_user_id,true);
                $data['note'] = $note;
            }catch (Exception $exception){

            }
            /// get last remarks by this user
            try{
                $note = $this->common->get_last_update_value("invoice_remarks",$logged_user_id,true);
                $data['remarks'] = $note;
            }catch (Exception $exception){

            }

            return $data;
        }
        function type_of_activities($type=""){
            return $this->initial_data->type_of_activities($type);
        }

        function activities($limit,$skip,$count=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            if (!$common->error_in_object($return_object)){



                $sql = " left join controllers as creator on creator.user_id = activities.user_id  
                left join tags on tags.id = creator.designation 
                where affected_name != :empty 
                ";

                $sql_data = array(
                    ":empty" => ""
                );

                /// if logged user is admin . then activities will be without system designer log
                $user_cookies = $common->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];
                $id_type_name = $common->id_type_name($logged_user_id);
                if ($id_type_name){
                    if ($id_type_name != "system_designer"){
                        $id_type = $common->id_type("system_designer");
                        $sql .= " and activities.user_id not like :system_designer  ";
                        $sql_data[":system_designer"] = $id_type."%";
                    }
                }
                $start_date = "";
                if (isset($_REQUEST['start_date'])){
                    $start_date = $_REQUEST['start_date'];
                }
                $end_date = "";
                if (isset($_REQUEST['end_date'])){
                    $end_date = $_REQUEST['end_date'];
                }
                if ($start_date){
                    $sql .= " and DATE(activities.time)>=:start_date ";
                    $sql_data[':start_date'] = $start_date;
                }

                if ($end_date){
                    $sql .= " and DATE(activities.time)<=:end_date ";
                    $sql_data[':end_date'] = $end_date;

                }


                $sql .= " order by activities.time desc ";
                if (!$count){
                    $sql .= " limit $skip,$limit";
                }

                $columns = "activities.*,creator.name as controller_name,creator.member_id as controller_member_id,creator.image as controller_image,
                tags.tag as controller_designation
               
                ";

                if ($count){
                    try{
                        $count_data = $common->data_counter("activities",$columns,$sql,$sql_data);
                        $return_object['total'] = $count_data;
                        $return_object['status'] = 1;
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Data count failed for ".$exception->getMessage();
                    }
                }
                else{
                    try{
                        $find = $common->retriever("activities",$columns,$sql,$sql_data,true);
                        $return_object['find_data'] = $find;
                        $return_object['status'] = 1;
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Data find failed for ".$exception->getMessage();
                    }
                }
            }

            return $return_object;
        }
        function document_helpers($type,$value,$document_type,$document_sub_type,$limit=true){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['value'])){
                $value = $_REQUEST['value'];
            }
            $user_cookies = $this->common->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];

            $sql = "where type=:type and value like :value and document_type=:document_type and 
            document_type_option=:document_type_option and user_id=:user_id";
            $sql_data = array(
                ":type" => $type,
                ":value" => "%".$value."%",
                ":document_type" => $document_type,
                ":document_type_option" => $document_sub_type,
                ":user_id" => $logged_user_id,
            );
//            echo "<pre>";
//            print_r($sql_data);

            if ($limit){
                $sql .= " limit 10";
            }
            try{
                $find = $this->common->retriever("document_helpers","value",$sql,$sql_data,true);
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function estimate_gdn_invoice_bills($keyword="", $worker_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sub_sql = "(select count(id) from gdn_items as activate 
            where activate.invoice_document_row_id=gdn_items.invoice_document_row_id and activate.active='1')";
            $sql = "left join documents on documents.id=invoice_bills.document_row_id 
            left join gdn_items on gdn_items.invoice_document_row_id=invoice_bills.document_row_id 
            where documents.active !=:active and invoice_bills.worker_id=:worker_id and (gdn_items.id is null or (gdn_items.active = :delete and $sub_sql < 1) ) 
           
            ";
            $sql_data = array(
                ":active" => 2,
                ":delete" => 2,
                ":worker_id" => $worker_id,
            );
            if ($keyword){
                $sql .= " and documents.member_id like :value ";
                $sql_data[":value"] = "%".$keyword."%";
            }
            $sql .= "group by invoice_bills.document_row_id order by documents.time desc,gdn_items.id desc limit 100";
            $columns = "invoice_bills.document_row_id,documents.member_id";
            try{
                $find = $this->common->retriever("invoice_bills",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;
        }
        function get_user_documents($user_id){
//
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql = "left join documents on documents.id=prescriptions.document_row_id 
            where documents.active !=:active and prescriptions.receiver_id=:user_id  
           
            ";
            $sql_data = array(
                ":active" => 2,
                ":user_id" => $user_id,
            );

            $sql .= " order by documents.time desc";
            $columns = "documents.*";
            try{
                $find = $this->common->retriever("prescriptions",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;
        }


        function estimate_return_invoice_bills($keyword,$document_type){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $total_return_quantity = "(
            select sum(invoice_bill_return_items.flat_quantity) as total_return from invoice_bill_return_items 
            left join documents as return_document on return_document.id = invoice_bill_return_items.document_row_id  
            where invoice_bill_return_items.document_row_id_of = invoice_bills.document_row_id and return_document.active = :return_active 
            )";

            $total_sale_purchase_quantity = "(
            select sum(invoice_bill_items.flat_quantity) as total_sale from invoice_bill_items 
            where invoice_bill_items.document_row_id = invoice_bills.document_row_id 
            )";

            $sql = " left join documents on documents.id = invoice_bills.document_row_id 
            left join invoice_bill_returns on invoice_bills.document_row_id = invoice_bill_returns.document_row_id_of
            where documents.active !=:active and documents.branch_id = :branch_id  and documents.type=:document_type 
            ";

            $sql_data = array(
                ":active" => 2,
                ":document_type" => $document_type,
                ":return_active" => 1,
                ":branch_id" => $this->common->logged_branch_id(),
            );

            if ($keyword){
                $sql .= " and documents.member_id like :value ";
                $sql_data[":value"] = "%".$keyword."%";
            }

            $sql .= " having  ($total_return_quantity is null or $total_sale_purchase_quantity > $total_return_quantity) ";
            $sql .= "order by documents.time desc limit 100";
            $columns = "invoice_bills.document_row_id,documents.member_id";
            try{
                $find = $this->common->retriever("invoice_bills",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;
        }

        function gdn_info($document_id){
            $gdn_data = array();
            $sql = "left join documents on documents.id = gdns.document_row_id 
            left join gdn_items on gdn_items.document_row_id = gdns.document_row_id
            left join invoice_bills on invoice_bills.document_row_id = gdn_items.invoice_document_row_id 
            left join documents as invoice_documents on invoice_documents.id = invoice_bills.document_row_id 
            left join controllers as worker on worker.user_id = invoice_bills.worker_id 
            left join chemists as receiver on receiver.user_id = invoice_bills.receiver_id 
            left join tags on tags.id = receiver.market 
            where documents.document_id = :document_id group by gdns.document_row_id";
            $sql_data = array(
                ":document_id" => $document_id
            );
            $columns = "gdns.*,
            group_concat(worker.name,'') as mpo_names,
            group_concat(invoice_documents.member_id,'') as member_ids,
            group_concat(tags.tag,'') as territory_names,
            documents.member_id
            ";
            $find = $this->common->retriever("gdns",$columns,$sql,$sql_data);
            if ($find){
                $gdn_data = $find;
                $document_row_id = $gdn_data['document_row_id'];
                $gdn_data['type_option_name'] = $this->initial_data->document_type_option_name("invoice","gdn");
                $gdn_data['document_type'] = "GDN";
                $print_date = $this->common->text_date_time();
                $issue_date = $this->common->text_date_time("Y-m-d",$gdn_data['issue_date']);
                $gdn_data['print_date'] = $print_date;
                $gdn_data['gdn_date'] = $issue_date;
                $gdn_data['document_id'] = $document_id;
                /// remove duplicates
                $mpo_names_arr = explode(',',$gdn_data['mpo_names']);
                $member_ids_arr = explode(',',$gdn_data['member_ids']);
                $territory_names_arr = explode(',',$gdn_data['territory_names']);
                $gdn_data['mpo_names'] = join(", ",array_unique($mpo_names_arr));
                $gdn_data['member_ids'] = join(", ",array_unique($member_ids_arr));
                $gdn_data['territory_names'] = join(", ",array_unique($territory_names_arr));

                /// get items of this gdn
                $sql = "inner join invoice_bills on invoice_bills.document_row_id = gdn_items.invoice_document_row_id 
                inner join invoice_items on invoice_items.document_row_id=invoice_bills.document_row_id 
                inner join items on items.item_id = invoice_items.item_id 
                inner join documents on documents.id = gdn_items.invoice_document_row_id 
                where gdn_items.document_row_id = :document_row_id group by invoice_items.item_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "invoice_items.*,items.item_name,items.item_code,items.commercial_pack_size,
                sum(invoice_items.total_trade_price) as total_trade_price,
                sum(invoice_items.quantity) as quantity,
                sum(invoice_items.bonus_quantity) as bonus_quantity,
                sum(invoice_items.bonus_quantity)+sum(invoice_items.quantity) as total_quantity,
                sum(invoice_items.total_vat) as total_vat";
                $find_items = $this->common->retriever("gdn_items",$columns,$sql,$sql_data,true);
                $sl = 0;
                $item_baches_list = array();
                // get all batches into a list
                foreach ($find_items as $item){
                    $find_items[$sl]["sl"] = $sl+1;
                    $batches = $item['batches'];
                    $batch_arr = explode(",",$batches);
                    $item_baches_list = array_merge($item_baches_list,$batch_arr);
                    $sl++;
                }
                /// filter unique batches
                $uniqe_batches = array_unique($item_baches_list);
                $join_list = array();
                foreach ($uniqe_batches as $batch){
                    $join_list[] = "'".$batch."'";
                }
                $join_batch_ids = join(",",$join_list);
                $sql = "where batch_id in ($join_batch_ids)";
                $sql_data = array();
                $find_batches = $this->common->retriever("batches","*",$sql,$sql_data,true);
                foreach ($find_batches as $batch_info){
                    $batch_name = $batch_info['name'];
                    $item_id = $batch_info['item_id'];
                    $index_of_gdn_item = $this->common->index_number_in_array($find_items,"item_id",$item_id);
                    if (strlen($index_of_gdn_item)){
                        $gdn_item_info = $find_items[$index_of_gdn_item];
                        if (isset($gdn_item_info['batch_names'])){
                            $find_items[$index_of_gdn_item]['batch_names'][] = $batch_name;
                        }
                        else{
                            $find_items[$index_of_gdn_item]['batch_names'] = array($batch_name);
                        }
                    }

                }
                // convert all item batches as join string
                $i = 0;
                foreach ($find_items as $item){
                    $batch_names = $item['batch_names'];
                    $total_trade_price = $this->common->amount($item['total_trade_price']);
                    $total_vat = $this->common->amount($item['total_vat']);
                    $join = join(", ",$batch_names);
                    $find_items[$i]['batch_names'] = $join;
                    $find_items[$i]['total_trade_price'] = $total_trade_price;
                    $find_items[$i]['total_vat'] = $total_vat;
                    $i++;
                }
                $gdn_data['items'] = $find_items;
            }
            return $gdn_data;
        }
        function memo_info($document_id){
            $cash_memo_info = array();
            $sql = "left join documents on documents.id = payments.document_row_id 
            left join controllers as honor on payments.user_id = honor.user_id 
            left join payment_requests on payment_requests.id = payments.request_row_id 
            left join bank_cashes on bank_cashes.bank_id = payment_requests.bank_id 
            left join controllers as sender on sender.user_id = payment_requests.user_id 
            left join documents as root_document on root_document.id = payment_requests.document_row_id 
            
            where documents.document_id=:document_id";
            $sql_data = array(
                ":document_id" => $document_id
            );
            $columns = "payments.*,sender.name as sender_name,root_document.member_id as root_member_id,root_document.type_option as root_type_option,
            root_document.type as root_type,
            honor.name as honor_name,documents.member_id as memo_member_id,bank_cashes.name as bank_name,
            payment_requests.amount,payment_requests.check_date,payment_requests.transaction_number,payment_requests.note,
            bank_cashes.type as bank_type,bank_cashes.description as bank_details,payment_requests.payment_mode";
            $find = $this->common->retriever("payments",$columns,$sql,$sql_data);
            if ($find){
                $cash_memo_info = $find;
                $cash_memo_info['print_date'] = date("d.m.Y");
                $amount_as_words = $this->common->convertNumberToWord($cash_memo_info['amount']);
                $cash_memo_info['amount_as_words'] = $amount_as_words;
                $cash_memo_info['amount'] = $this->common->number_conversion($cash_memo_info['amount'],"e2b");

                $document_type = $cash_memo_info['root_type'];
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $document_option_name = $cash_memo_info['root_type_option'];
                    $document_type_name = $document_type_info['name'];
                    $cash_memo_info['root_document_type'] = $document_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $document_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $cash_memo_info['root_type_option'] = $option_info['name'];
                    }
                }

            }
            return $cash_memo_info;
        }
        function recognition_slip_info($document_id){
            $sql = "left join documents on documents.id = recognition_slips.document_row_id 
            left join checked_documents on checked_documents.document_row_id=recognition_slips.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join documents as parent_document on parent_document.id = recognition_slips.document_row_id_of 
            left join customer_vendors on customer_vendors.user_id = recognition_slips.ware_house_id 
            left join tags on tags.id = customer_vendors.ware_house_type 
            left join controllers on controllers.user_id = recognition_slips.creator 
            left join controllers as prepare on recognition_slips.creator=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "recognition_slips.*,customer_vendors.name as receiver_name,customer_vendors.address_line_1 as receiver_address_line_1,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            controllers.name as sender_name,controllers.image as sender_image,documents.branch_id,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            branches.name as branch_name,branches.address as branch_address,
            documents.type as document_type,documents.type_option,documents.member_id,documents.recognition_status,
            tags.tag as ware_house_type,parent_document.member_id as parent_member_id,documents.check_status,
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text,
            
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch 
            
            ";
            $recognition_info = $this->common->retriever("recognition_slips",$columns,$sql,$data);
            if ($recognition_info){
                $issue_date= $recognition_info['issue_date'];
                $invoice_time = $recognition_info['time'];
                if ($issue_date != "0000-00-00 00:00:00"){
                    $invoice_time = $issue_date;
                }
                $document_type = $recognition_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $recognition_info['print_date'] = $print_date;
                $recognition_info['invoice_date'] = $invoice_date;
                $recognition_info['document_id'] = $document_id;
                $recognition_info['ware_house_type'] = strtolower($recognition_info['ware_house_type']);
                if ($recognition_info['check_status_text']){
                    $recognition_info['check_status_text'] = $this->common->readable_text($recognition_info['check_status_text']);
                }

                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $recognition_info['currency'] = $currency;
                
                $document_row_id = $recognition_info['document_row_id'];
                $item_sql = "left join items on items.item_id = recognition_slip_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = recognition_slip_items.unit_id 
                where recognition_slip_items.document_row_id = :document_row_id order by recognition_slip_items.id asc";
                $items = $this->common->retriever("recognition_slip_items","recognition_slip_items.*,items.name,item_units.unit_name,items.default_unit_id,brand_info.tag as brand_name",$item_sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $recognition_option_name = $recognition_info['type_option'];
                    $recognition_type_name = $document_type_info['name'];
                    $recognition_info['document_type'] = $recognition_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $recognition_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $recognition_info['type_option_name'] = $option_info['name'];
                    }
                }
                
                $item_ids = array();
                foreach ($items as $item){
                    $item_ids[] = $item['item_id'];
                }

                $join_item_ids = $this->common->sql_in_maker($item_ids);
                $item_units = $this->common->retriever("item_units","*","where item_id in($join_item_ids)",array(),true);

                $adjustment_sql = "left join item_units on item_units.id = recognition_slip_item_adjustments.unit_id 
                where recognition_slip_item_adjustments.document_row_id = :document_row_id";
                $adjustments = $this->common->retriever("recognition_slip_item_adjustments","recognition_slip_item_adjustments.*,item_units.unit_name",$adjustment_sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                $adjustment_status = 0;
                if ($adjustments){
                    $adjustment_status = 1;
                }

                foreach ($items as $index => $item){
                    $line_item_units = $this->common->filter_in_array($item_units,array(
                        "item_id" => $item['item_id']
                    ));
                    $items[$index]['units'] = $line_item_units;
                    $items[$index]['sl'] = $index + 1;

                    $filter_adjustment = $this->common->filter_in_array($adjustments,array(
                        "item_id" => $item['item_id']
                    ),false);
                    if ($filter_adjustment){
                        $adjustment_status = 1;
                        $items[$index]['adjustment'] = $filter_adjustment['quantity']." ".$filter_adjustment['unit_name'];
                    }
                }




                $recognition_info['items'] = $items;
                $recognition_info['adjustment_status'] = $adjustment_status;


                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $recognition_info['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $recognition_info['support_image_available'] = $support_image_available;
                $coordinator_data = $this->document_coordinator_data($document_row_id);
                $recognition_info['coordinator_names'] = $coordinator_data['names'];
                $recognition_info['coordinators'] = $coordinator_data['coordinators'];

                return $recognition_info;
            }
            return array();
        }
        function prescription_info($document_id){
            $sql = "left join documents on documents.id = prescriptions.document_row_id 
            left join checked_documents on checked_documents.document_row_id=prescriptions.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join customer_vendors on customer_vendors.user_id = prescriptions.receiver_id  
            left join controllers as prepare on prescriptions.creator=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
             where documents.document_id = :document_id and prescriptions.active != :delete ";
            $data = array(
                ":document_id" => $document_id,
                ":delete" => 2,
            );

            $columns = "prescriptions.*,customer_vendors.name as receiver_name,customer_vendors.address_line_1 as receiver_address_line_1,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.mobile as receiver_mobile,
            documents.branch_id,customer_vendors.birth_date,customer_vendors.gender as receiver_gender,
            branches.name as branch_name,branches.address as branch_address,
            documents.type as document_type,documents.type_option,documents.member_id,
            documents.check_status,branches.banner as header_image,
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text,
            
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch 
            
            ";
            $prescription_info = $this->common->retriever("prescriptions",$columns,$sql,$data);
            if ($prescription_info){
                $issue_date= $prescription_info['issue_date'];
                $invoice_time = $prescription_info['time'];
                if ($issue_date != "0000-00-00 00:00:00"){
                    $invoice_time = $issue_date;
                }
                $document_type = $prescription_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $prescription_info['print_date'] = $print_date;
                $prescription_info['invoice_date'] = $invoice_date;
                $prescription_info['document_id'] = $document_id;
                $prescription_info['issue_date'] = $this->common->text_date_time("Y-m-d",$issue_date);

                $prescription_info['receiver_age'] = $prescription_info['birth_date'];
                $prescription_info['receiver_gender'] = $this->common->readable_text($prescription_info['receiver_gender']);

                if ($prescription_info['check_status_text']){
                    $prescription_info['check_status_text'] = $this->common->readable_text($prescription_info['check_status_text']);
                }

                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $prescription_info['currency'] = $currency;

                $document_row_id = $prescription_info['document_row_id'];
                $item_sql = "
                where prescription_drugs.document_row_id = :document_row_id and prescription_drugs.active != :delete ";
                $items = $this->common->retriever("prescription_drugs","prescription_drugs.*",$item_sql,array(
                    ":document_row_id" => $document_row_id,
                    ":delete" => 2,
                ),true);
                $prescription_info['drugs'] = $items;

                // complain
                $item_sql = "
                where prescription_complains.document_row_id = :document_row_id and prescription_complains.active != :delete ";
                $items = $this->common->retriever("prescription_complains","prescription_complains.*",$item_sql,array(
                    ":document_row_id" => $document_row_id,
                    ":delete" => 2,
                ),true);

                $prescription_info['complains'] = $items;

                // prescription_advices
                $item_sql = "
                where prescription_advices.document_row_id = :document_row_id and prescription_advices.active != :delete ";
                $items = $this->common->retriever("prescription_advices","prescription_advices.*",$item_sql,array(
                    ":document_row_id" => $document_row_id,
                    ":delete" => 2,
                ),true);
                $prescription_info['advices'] = $items;

                // prescription_advices
                $item_sql = "
                where prescription_investigations.document_row_id = :document_row_id and prescription_investigations.active != :delete ";
                $items = $this->common->retriever("prescription_investigations","prescription_investigations.*",$item_sql,array(
                    ":document_row_id" => $document_row_id,
                    ":delete" => 2,
                ),true);
                $prescription_info['investigations'] = $items;



                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $recognition_option_name = $prescription_info['type_option'];
                    $recognition_type_name = $document_type_info['name'];
                    $prescription_info['document_type'] = $recognition_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $recognition_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $prescription_info['type_option_name'] = $option_info['name'];
                    }
                }


                return $prescription_info;
            }
            return array();
        }

        function damage_out_info($document_id){
            $sql = "left join documents on documents.id = damage_outs.document_row_id 
            left join controllers on controllers.user_id = damage_outs.creator 
            left join checked_documents on checked_documents.document_row_id=damage_outs.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join controllers as prepare on damage_outs.creator=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "damage_outs.*,branches.name as branch_name,branches.address as branch_address,
            controllers.name as sender_name,controllers.image as sender_image,documents.branch_id,
            documents.type as document_type,documents.type_option,documents.member_id,documents.recognition_status,
            documents.check_status,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text
            ";
            $damage_out_info = $this->common->retriever("damage_outs",$columns,$sql,$data);
            if ($damage_out_info){
                $invoice_time = $damage_out_info['time'];
                $document_type = $damage_out_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $damage_out_info['print_date'] = $print_date;
                $damage_out_info['invoice_date'] = $invoice_date;
                $damage_out_info['document_id'] = $document_id;
                if ($damage_out_info['check_status_text']){
                    $damage_out_info['check_status_text'] = $this->common->readable_text($damage_out_info['check_status_text']);
                }
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $damage_out_info['currency'] = $currency;
                $damage_out_info['grand_total'] = $this->common->amount($damage_out_info['grand_total']);
                $damage_out_info['round_amount'] = $this->common->amount($damage_out_info['round_amount']);

                $document_row_id = $damage_out_info['document_row_id'];
                $item_sql = "left join items on items.item_id = damage_out_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = damage_out_items.unit_id 
                where damage_out_items.document_row_id = :document_row_id order by damage_out_items.id asc";
                $items = $this->common->retriever("damage_out_items","damage_out_items.*,items.name,item_units.unit_name,items.default_unit_id,brand_info.tag as brand_name",$item_sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $damage_out_option_name = $damage_out_info['type_option'];
                    $damage_out_type_name = $document_type_info['name'];
                    $damage_out_info['document_type'] = $damage_out_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $damage_out_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $damage_out_info['type_option_name'] = $option_info['name'];
                    }
                }

                $item_ids = array();
                foreach ($items as $item){
                    $item_ids[] = $item['item_id'];
                }

                $join_item_ids = $this->common->sql_in_maker($item_ids);
                $item_units = $this->common->retriever("item_units","*","where item_id in($join_item_ids)",array(),true);

                foreach ($items as $index => $item){
                    $line_item_units = $this->common->filter_in_array($item_units,array(
                        "item_id" => $item['item_id']
                    ));
                    $items[$index]['sl'] = $index + 1;
                    $items[$index]['rate'] = $this->common->amount($item['rate']);
                    $items[$index]['line_total'] = $this->common->amount($item['line_total']);
                }

                $damage_out_info['items'] = $items;

                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $damage_out_info['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $damage_out_info['support_image_available'] = $support_image_available;

                $coordinator_data = $this->document_coordinator_data($document_row_id);
                $damage_out_info['coordinator_names'] = $coordinator_data['names'];
                $damage_out_info['coordinators'] = $coordinator_data['coordinators'];

                return $damage_out_info;
            }
            return array();
        }
        function delivery_change_info($document_id){
            $sql = "left join documents on documents.id = delivery_changes.document_row_id 
            left join controllers on controllers.user_id = delivery_changes.creator 
            left join checked_documents on checked_documents.document_row_id=delivery_changes.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join controllers as prepare on delivery_changes.creator=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
            left join delivery_challans on delivery_challans.document_row_id = delivery_changes.document_row_id_of 
            left join documents as delivery_info on delivery_info.id = delivery_challans.document_row_id 
            left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
            left join documents as invoice_bill_info on invoice_bill_info.id = invoice_bills.document_row_id 
            left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "delivery_changes.*,branches.name as branch_name,branches.address as branch_address,
            customer_vendors.name as receiver_name,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.address_line_1 as receiver_address_line_1,customer_vendors.mobile as receiver_mobile,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            controllers.name as sender_name,controllers.image as sender_image,documents.branch_id,
            documents.type as document_type,documents.type_option,documents.member_id,documents.recognition_status,
            documents.check_status,delivery_info.member_id as delivery_member_id,invoice_bill_info.member_id as invoice_member_id,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,invoice_bills.memo_number,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text
            ";
            $delivery_change_info = $this->common->retriever("delivery_changes",$columns,$sql,$data);
            if ($delivery_change_info){
                $invoice_time = $delivery_change_info['time'];
                $document_type = $delivery_change_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $delivery_change_info['print_date'] = $print_date;
                $delivery_change_info['invoice_date'] = $invoice_date;
                $delivery_change_info['document_id'] = $document_id;
                if ($delivery_change_info['check_status_text']){
                    $delivery_change_info['check_status_text'] = $this->common->readable_text($delivery_change_info['check_status_text']);
                }
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $delivery_change_info['currency'] = $currency;
                $delivery_change_info['grand_total'] = $this->common->amount($delivery_change_info['grand_total']);
                $delivery_change_info['delivered_total'] = $this->common->amount($delivery_change_info['delivered_total']);
                $delivery_change_info['change_total'] = $this->common->amount($delivery_change_info['change_total']);
                $delivery_change_info['round_amount'] = $this->common->amount($delivery_change_info['round_amount']);

                $document_row_id = $delivery_change_info['document_row_id'];
                /// change items
                $item_sql = "left join items on items.item_id = delivery_change_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = delivery_change_items.unit_id 
                where delivery_change_items.document_row_id = :document_row_id order by delivery_change_items.id asc";
                $items = $this->common->retriever("delivery_change_items","delivery_change_items.*,items.name,item_units.unit_name,items.default_unit_id,brand_info.tag as brand_name",$item_sql,array(
                    ":document_row_id" => $document_row_id
                ),true);

                /// change new items
                $item_sql = "left join items on items.item_id = delivery_change_new_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = delivery_change_new_items.unit_id 
                where delivery_change_new_items.document_row_id = :document_row_id order by delivery_change_new_items.id asc";
                $new_items = $this->common->retriever("delivery_change_new_items","delivery_change_new_items.*,items.name,item_units.unit_name,items.default_unit_id,brand_info.tag as brand_name",$item_sql,array(
                    ":document_row_id" => $document_row_id
                ),true);

                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $delivery_change_option_name = $delivery_change_info['type_option'];
                    $delivery_change_type_name = $document_type_info['name'];
                    $delivery_change_info['document_type'] = $delivery_change_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $delivery_change_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $delivery_change_info['type_option_name'] = $option_info['name'];
                    }
                }


                foreach ($items as $index => $item){
                    $items[$index]['sl'] = $index + 1;
                    $items[$index]['rate'] = $this->common->amount($item['rate']);
                    $items[$index]['line_total'] = $this->common->amount($item['line_total']);
                }

                foreach ($new_items as $index => $item){
                    $new_items[$index]['sl'] = $index + 1;
                    $new_items[$index]['rate'] = $this->common->amount($item['rate']);
                    $new_items[$index]['line_total'] = $this->common->amount($item['line_total']);
                }


                $delivery_change_info['items'] = $items;
                $delivery_change_info['new_items'] = $new_items;

                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $delivery_change_info['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $delivery_change_info['support_image_available'] = $support_image_available;

                $coordinator_data = $this->document_coordinator_data($document_row_id);
                $delivery_change_info['coordinator_names'] = $coordinator_data['names'];
                $delivery_change_info['coordinators'] = $coordinator_data['coordinators'];

                return $delivery_change_info;
            }
            return array();
        }

        function delivery_challan_info($document_id){
            $sql = "left join documents on documents.id = delivery_challans.document_row_id 
            left join controllers on controllers.user_id = delivery_challans.creator 
            left join documents as root_document on root_document.id = delivery_challans.document_row_id_of 
            left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
            left join customer_vendors on invoice_bills.receiver_id = customer_vendors.user_id  
            left join user_sales_records on user_sales_records.document_row_id = delivery_challans.document_row_id_of 
            left join show_rooms on show_rooms.show_room_id = user_sales_records.show_room_id 
            left join controllers as sales_person_info on sales_person_info.user_id = user_sales_records.user_id 
            left join controllers as prepare on invoice_bills.creator_id=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "delivery_challans.*,customer_vendors.name as receiver_name,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.address_line_1 as receiver_address_line_1,customer_vendors.mobile as receiver_mobile,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            controllers.name as sender_name,controllers.image as sender_image,documents.branch_id,
            documents.type as document_type,documents.type_option,documents.member_id,
            sales_person_info.mobile as sales_person_mobile,sales_person_info.name as sales_person_name,
            root_document.member_id as root_document_member_id,'' as note,'' as remarks,show_rooms.banner as header_image,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            invoice_bills.note,branches.name as branch_name,invoice_bills.memo_number
            ";
            $delivery_challan_info = $this->common->retriever("delivery_challans",$columns,$sql,$data);
            if ($delivery_challan_info){
                $invoice_bill_row_id = $delivery_challan_info['document_row_id_of'];
                $invoice_time = $delivery_challan_info['time'];
                $document_type = $delivery_challan_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $delivery_challan_info['print_date'] = $print_date;
                $delivery_challan_info['delivery_date'] = $invoice_date;
                $delivery_challan_info['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $delivery_challan_info['currency'] = $currency;

                $document_row_id = $delivery_challan_info['document_row_id'];
                $item_sql = "left join items on items.item_id = delivery_challan_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = delivery_challan_items.unit_id 
                left join invoice_bill_items on invoice_bill_items.item_id = delivery_challan_items.item_id and invoice_bill_items.document_row_id = :root_document_row_id 
                where delivery_challan_items.document_row_id = :document_row_id order by delivery_challan_items.id asc";
                $item_columns ="delivery_challan_items.*,items.name,item_units.unit_name,items.default_unit_id,
                brand_info.tag as brand_name,items.bangla_item_name,invoice_bill_items.flat_quantity as requested_quantity,invoice_bill_items.bonus_quantity as invoice_bonus_quantity,
                invoice_bill_items.rate";
                $items = $this->common->retriever("delivery_challan_items",$item_columns,$item_sql,array(
                    ":document_row_id" => $document_row_id,
                    ":root_document_row_id" => $invoice_bill_row_id,
                ),true);
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $delivery_challan_option_name = $delivery_challan_info['type_option'];
                    $delivery_challan_type_name = $document_type_info['name'];
                    $delivery_challan_info['document_type'] = $delivery_challan_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $delivery_challan_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $delivery_challan_info['type_option_name'] = $option_info['name'];
                    }
                }


                $customization = 0;
                $total_action_on = 0;
                
                foreach ($items as $index => $item){
                    $quantity = $item['quantity'];
                    $return_quantity = $item['return_quantity'];
                    $changed_quantity = $item['changed_quantity'];
                    $flat_quantity = $item['flat_quantity'];
                    $adjustable_quantity = $flat_quantity - ($changed_quantity + $return_quantity);

                    $items[$index]['sl'] = $index + 1;

                    $items[$index]['rate'] = $this->common->amount($item['rate']);
                    $items[$index]['line_total'] = $this->common->amount($item['rate'] * $item['quantity']);

                    $line_action = 1;
                    if (!$adjustable_quantity){
                        $line_action = 0;
                    }
                    if ($item['invoice_bonus_quantity']){
                        $line_action = 0;
                    }
                    if ($line_action){
                        $total_action_on++;
                    }
                    $items[$index]['line_action'] = $line_action;
                    $items[$index]['adjustable_quantity'] = $adjustable_quantity;


                }

                if ($total_action_on){
                    $customization = 1;
                }
                $delivery_challan_info['customization'] = $customization;
                
                $delivery_challan_info['items'] = $items;
                
                return $delivery_challan_info;

            }
            return array();
        }

        function order_info($document_id){
            $sql = "left join documents on documents.id = orders.document_row_id 
            left join customer_vendors on orders.receiver_id = customer_vendors.user_id  
            left join controllers as prepare on orders.creator=prepare.user_id 
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "orders.*,customer_vendors.name as receiver_name,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.address_line_1 as receiver_address_line_1,customer_vendors.mobile as receiver_mobile,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            documents.type as document_type,documents.type_option,documents.member_id,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch
            
            ";
            $order_info = $this->common->retriever("orders",$columns,$sql,$data);
            if ($order_info){
                $invoice_time = $order_info['time'];
                $document_type = $order_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $order_info['print_date'] = $print_date;
                $order_info['order_date'] = $invoice_date;
                $order_info['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $order_info['currency'] = $currency;

                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $order_type_name = $document_type_info['name'];
                    $order_info['document_type'] = $order_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> "customer_order"
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $order_info['type_option_name'] = $option_info['name'];
                    }
                }

                $sql = "left join documents on documents.id = invoice_bills.document_row_id 
                where invoice_bills.order_id = :order_id";
                $invoices = $this->common->retriever("invoice_bills","documents.document_id",$sql,array(
                    ":order_id" => $order_info['document_row_id']
                ),true);
                $amount_keys = array(
                    "grand_total","actual_total_price","total_vat","total_labor_cost","total_transport_cost","total_commission",
                    "net_payable_amount","round_amount","flat_discount","total_paid_amount","total_return_amount",
                    "total_purchase_price","withdrawal_paid_amount","net_withdrawal_amount","change_total","change_delivered_total",
                    "change_balance","total_cancel_amount","bonus_total","total_cash_back"
                );
                foreach ($amount_keys as $key){
                    $order_info[$key] = 0;
                }
                $invoice_bills = array();
                $total_review_customization = 0;
                foreach ($invoices as $invoice){
                    $invoice_info = $this->invoice_bill_info($invoice['document_id'],false);
                    $invoice_bills[] = $invoice_info;
                    foreach ($amount_keys as $key){
                        $order_info[$key] += $invoice_info[$key];
                    }
                    if ($invoice_info['review_customization']){
                        $total_review_customization++;
                    }
                }
                $order_info['review_customization'] = 1;
                if (!$total_review_customization){
                    $order_info['review_customization'] = 0;
                }
                $order_info['invoices'] = $invoice_bills;
                return $order_info;

            }
            return array();
        }

        function undelivered_info($document_id,$remove_bonus_item=false){

            $sql = "left join documents on documents.id = invoice_bills.document_row_id 
            left join customer_vendors on invoice_bills.receiver_id = customer_vendors.user_id  
            left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id 
            left join show_rooms on show_rooms.show_room_id = user_sales_records.show_room_id 
            left join controllers as sales_person_info on sales_person_info.user_id = user_sales_records.user_id 
            left join controllers as prepare on invoice_bills.creator_id=prepare.user_id 
            
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "invoice_bills.*,customer_vendors.name as receiver_name,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.address_line_1 as receiver_address_line_1,customer_vendors.mobile as receiver_mobile,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            prepare.name as sender_name,prepare.image as sender_image,documents.branch_id,
            documents.type as document_type,documents.type_option,documents.member_id,
            sales_person_info.mobile as sales_person_mobile,sales_person_info.name as sales_person_name,
            show_rooms.banner as header_image,'' as remarks,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch
            ";
            $undelivered_info = $this->common->retriever("invoice_bills",$columns,$sql,$data);

            if ($undelivered_info){
                $invoice_time = $undelivered_info['time'];
                $document_type = $undelivered_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $undelivered_info['print_date'] = $print_date;
                $undelivered_info['delivery_date'] = $invoice_date;
                $undelivered_info['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $undelivered_info['currency'] = $currency;

                $document_row_id = $undelivered_info['document_row_id'];
                $item_sql = "left join items on items.item_id = invoice_bill_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = invoice_bill_items.unit_id 
                where invoice_bill_items.document_row_id = :document_row_id having undelivered_quantity > 0 order by invoice_bill_items.id asc";
                $item_columns ="invoice_bill_items.*,items.name,item_units.unit_name,items.default_unit_id,
                brand_info.tag as brand_name,items.bangla_item_name,invoice_bill_items.flat_quantity + invoice_bill_items.bonus_quantity - (invoice_bill_items.delivered_quantity + invoice_bill_items.canceled_quantity) as undelivered_quantity,
                invoice_bill_items.bonus_quantity - invoice_bill_items.delivered_bonus_quantity as undelivered_bonus_quantity";
                $items = $this->common->retriever("invoice_bill_items",$item_columns,$item_sql,array(
                    ":document_row_id" => $document_row_id,
                ),true);
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $delivery_challan_option_name = $undelivered_info['type_option'];
                    $delivery_challan_type_name = $document_type_info['name'];
                    $undelivered_info['document_type'] = $delivery_challan_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> "undelivered_cash_sale"
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $undelivered_info['type_option_name'] = $option_info['name'];
                    }
                }


                foreach ($items as $index => $item){
                    $items[$index]['sl'] = $index + 1;
                    $items[$index]['line_action'] = 1;
                    $items[$index]['adjustable_quantity'] = $this->common->number($item['undelivered_quantity']);
                    $items[$index]['actual_quantity'] = $this->common->number($item['undelivered_quantity'] - $item['bonus_quantity']);
                    $items[$index]['adjustable_bonus_quantity'] = $this->common->number($item['undelivered_bonus_quantity']);
                    $items[$index]['member_id'] = "UD".$undelivered_info['member_id'];
                    $items[$index]['document_id'] = $undelivered_info['document_id'];
                    $items[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);

                    if ($item['bonus_quantity'] and $remove_bonus_item){
                        unset($items[$index]);
                    }
                }
                $undelivered_available = 0;
                if ($items){
                    $undelivered_available = 1;
                }
                $undelivered_info['items'] = $items;
                $undelivered_info['undelivered_available'] = $undelivered_available;

                return $undelivered_info;

            }
            return array();
        }
        function undelivered_cancel_info($document_id){
            $sql = "left join documents on documents.id = undelivered_cancel_records.document_row_id 
            left join invoice_bills on invoice_bills.document_row_id = undelivered_cancel_records.document_row_id_of 
            left join documents as root_document on root_document.id = invoice_bills.document_row_id 
            left join customer_vendors on invoice_bills.receiver_id = customer_vendors.user_id  
            left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id 
            left join show_rooms on show_rooms.show_room_id = user_sales_records.show_room_id 
            left join controllers as sales_person_info on sales_person_info.user_id = user_sales_records.user_id 
            left join controllers as prepare on invoice_bills.creator_id=prepare.user_id 
            left join checked_documents on checked_documents.document_row_id=undelivered_cancel_records.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            
             where documents.document_id = :document_id ";
            $data = array(
                ":document_id" => $document_id
            );

            $columns = "undelivered_cancel_records.*,customer_vendors.name as receiver_name,customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.address_line_1 as receiver_address_line_1,customer_vendors.mobile as receiver_mobile,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            prepare.name as sender_name,prepare.image as sender_image,documents.branch_id,
            documents.type as document_type,documents.type_option,documents.member_id,root_document.member_id as root_member_id,
            sales_person_info.mobile as sales_person_mobile,sales_person_info.name as sales_person_name,
            show_rooms.banner as header_image,'' as remarks,documents.check_status,invoice_bills.memo_number,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text
            
            ";
            $undelivered_cancel_info = $this->common->retriever("undelivered_cancel_records",$columns,$sql,$data);

            if ($undelivered_cancel_info){
                $invoice_time = $undelivered_cancel_info['time'];
                $document_type = $undelivered_cancel_info['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $undelivered_cancel_info['print_date'] = $print_date;
                $undelivered_cancel_info['delivery_date'] = $invoice_date;
                $undelivered_cancel_info['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $undelivered_cancel_info['currency'] = $currency;

                $document_row_id = $undelivered_cancel_info['document_row_id'];
                $item_sql = "left join items on items.item_id = undelivered_cancel_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = undelivered_cancel_items.unit_id 
                where undelivered_cancel_items.document_row_id = :document_row_id order by undelivered_cancel_items.id asc";
                $item_columns ="undelivered_cancel_items.*,items.name,item_units.unit_name,items.default_unit_id,
                brand_info.tag as brand_name,items.bangla_item_name";
                $items = $this->common->retriever("undelivered_cancel_items",$item_columns,$item_sql,array(
                    ":document_row_id" => $document_row_id,
                ),true);
                $document_type_info = $this->initial_data->document_types($document_type);
                if ($document_type_info){
                    $undelivered_cancel_option_name = $undelivered_cancel_info['type_option'];
                    $undelivered_cancel_type_name = $document_type_info['name'];
                    $undelivered_cancel_info['document_type'] = $undelivered_cancel_type_name;
                    $options = $document_type_info['options'];
                    $keys = array(
                        "label"=> $undelivered_cancel_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $undelivered_cancel_info['type_option_name'] = $option_info['name'];
                    }
                }


                foreach ($items as $index => $item){
                    $items[$index]['sl'] = $index + 1;
                    $items[$index]['rate'] = $this->common->amount($item['rate']);
                    $items[$index]['line_total'] = $this->common->amount($item['line_total']);
                    $items[$index]['document_id'] = $undelivered_cancel_info['document_id'];
                    $items[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);

                }

                $undelivered_cancel_info['items'] = $items;
                $undelivered_cancel_info['grand_total'] = $this->common->amount($undelivered_cancel_info['grand_total']);

                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $undelivered_cancel_info['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $undelivered_cancel_info['support_image_available'] = $support_image_available;


                return $undelivered_cancel_info;

            }
            return array();
        }

        function document_activities($document_row_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $document_info = $common->retriever("documents","*","where id = :id",array(
                ":id" => $document_row_id
            ));
            $activities = array();
            if ($document_info){
                $document_id = $document_info['document_id'];
                $affected_ids = array($document_row_id,$document_id);
                /// returns dependency
                $sql = "left join documents on documents.id = invoice_bill_returns.document_row_id 
                 where invoice_bill_returns.document_row_id_of = :document_row_id";
                $columns = "invoice_bill_returns.document_row_id,documents.document_id";
                $dependable_documents = $common->retriever("invoice_bill_returns",$columns,$sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                foreach($dependable_documents as $d){
                    $affected_ids[] = $d['document_row_id'];
                    $affected_ids[] = $d['document_id'];
                }
                ///recognition dependency
                $sql = " where recognition_slips.document_row_id_of = :document_row_id";
                $columns = "recognition_slips.document_row_id";
                $dependable_documents = $common->retriever("recognition_slips",$columns,$sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                foreach($dependable_documents as $d){
                    $affected_ids[] = $d['document_row_id'];
                }
                /// delivery challans dependency
                $sql = " where delivery_challans.document_row_id_of = :document_row_id";
                $columns = "delivery_challans.document_row_id";
                $dependable_documents = $common->retriever("delivery_challans",$columns,$sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                foreach($dependable_documents as $d){
                    $affected_ids[] = $d['document_row_id'];
                }
                // delivery change dependency
                $sql = "left join delivery_challans on delivery_challans.document_row_id = delivery_changes.document_row_id_of 
                 left join documents on documents.id = delivery_changes.document_row_id 
                 where delivery_challans.document_row_id_of = :document_row_id";
                $columns = "delivery_changes.document_row_id,documents.document_id";
                $dependable_documents = $common->retriever("delivery_changes",$columns,$sql,array(
                    ":document_row_id" => $document_row_id
                ),true);
                foreach($dependable_documents as $d){
                    $affected_ids[] = $d['document_row_id'];
                    $affected_ids[] = $d['document_id'];
                }



                $join_ids = $common->sql_in_maker($affected_ids);
                $activity_sql = "left join controllers on controllers.user_id = activities.user_id 
                left join documents on documents.id = activities.affected_id or documents.document_id = activities.affected_id  
                where activities.affected_id in($join_ids) order by activities.time desc";
                $columns = "activities.*,controllers.image,controllers.name,documents.member_id";
                $activities_data = $common->retriever("activities",$columns,$activity_sql,array(),true);
                // merge activity details
                if($activities_data){
                    $type_of_activities = $this->initial_data->type_of_activities();
                    foreach ($activities_data as $index => $activity){
                        $filter = $common->filter_in_array($type_of_activities,array(
                            "label" => $activity['action']
                        ),false);
                        if ($filter){
                            $activities_data[$index]['activity'] = $filter['name'];
                            $activities_data[$index]['icon'] = $filter['icon'];
                            $activities_data[$index]['time'] = $common->next_time(0,0,0,"d, F, Y h:i A",$activity['time']);
                        }

                    }
                    $activities = $activities_data;
                }

            }

            $return_object['activities'] = $activities;
            return $return_object;
        }
        function invoice_related_links($document_row_id){
            $common = $this->common;
            $links = array();

            // recognitions
            $sql = "left join documents on documents.id = recognition_slips.document_row_id 
             where recognition_slips.document_row_id_of = :document_row_id and documents.active != :delete";
            $columns = "documents.*,recognition_slips.document_row_id";
            $dependable_documents = $common->retriever("recognition_slips",$columns,$sql,array(
                ":document_row_id" => $document_row_id,
                ":delete" => 2,
            ),true);
            $total = count($dependable_documents);

            foreach($dependable_documents as $index => $d){
                $sl = $index + 1;
                $link = "/".$d['type']."/".$d['type_option']."/".$d['document_id'];
                $name = $d['type_option'];
                $type_option_name = $this->initial_data->document_type_option_name($d['type'],$d['type_option']);
                if ($type_option_name){
                    $name = $type_option_name;
                }
                if ($total > 1){
                    $name .= " $sl";
                }
                $links[] = array(
                    "link" => $link,
                    "name" => $name,
                    "class" => "uk-badge-warning",
                );

            }

            
            return $links;
        }
        function invoice_bill_info($invoice_id,$bangla_text=true,$activities_data = false,$related_links = false,$all_change_data=false){
            $invoice_data = array();
            $bangla_switch = $this->common->bangla_switch();
//            $sale_return = "(select distinct documents.document_id from invoice_bill_returns
//            left join documents on documents.id = invoice_bill_returns.document_row_id
//            where documents.active=:active_return and invoice_bill_returns.document_row_id_of = invoice_bills.document_row_id)";

            $invoice_sql = "inner join documents on documents.id=invoice_bills.document_row_id 
            left join controllers on controllers.user_id=invoice_bills.creator_id  
            left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
            left join authorized_documents on authorized_documents.document_row_id=invoice_bills.document_row_id 
            left join checked_documents on checked_documents.document_row_id=invoice_bills.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join controllers as prepare on invoice_bills.creator_id=prepare.user_id 
            left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id 
            left join controllers as sales_person_info on sales_person_info.user_id = user_sales_records.user_id 
            left join controllers as sales_coordinator_info on sales_coordinator_info.user_id = invoice_bills.sales_coordinator 
            left join branches on branches.branch_id = documents.branch_id 
            left join couriers on couriers.id = invoice_bills.courier_id 
            where documents.document_id=:document_id";
            $invoice_sql_data = array(
                ":document_id" => $invoice_id,
//                ":active_return" => 1,
            );
            $columns = "invoice_bills.*,documents.member_id,documents.type as document_type,documents.type_option,documents.time as invoice_time,
            customer_vendors.name as receiver_name,customer_vendors.mobile as receiver_mobile,customer_vendors.address_line_1 as receiver_address_line_1,
            customer_vendors.address_line_2 as receiver_address_line_2,customer_vendors.company_name as receiver_company_name,
            customer_vendors.bangla_company_name as receiver_bangla_company_name,
            customer_vendors.email as receiver_email,customer_vendors.image as receiver_image,
            customer_vendors.member_id as receiver_member_id,controllers.name as sender_name,
            controllers.member_id as sender_member_id,documents.check_status,
            documents.authorization_status as authorized,documents.type as document_type,
            documents.payment_status,documents.delivery_status,documents.branch_id,documents.type_option as document_sub_type,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            case when authorize.id is null then '' else authorize.signature end as authorize_signature,
            case when authorize.id is null then 0 else authorize.signature_switch end as authorize_signature_switch,
            
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when check_user.id is null then '' else check_user.name end as check_user_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text,
            
            invoice_bills.net_payable_amount as total_amount,sales_person_info.name as sales_person_name,sales_person_info.mobile as sales_person_mobile,
            sales_coordinator_info.name as sales_coordinator_name,branches.name as branch_name,branches.address as branch_address,
            couriers.name as courier_name
            ";
            $find = $this->common->retriever("invoice_bills",$columns,$invoice_sql,$invoice_sql_data);
            if ($find){
                $invoice_data = $find;
                $invoice_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $invoice_date = $this->common->text_date_time(TIME_FORMAT,$invoice_time);
                $invoice_data['print_date'] = $print_date;
                $invoice_data['type'] = $document_type;
                $invoice_data['invoice_date'] = $invoice_date;
                $invoice_data['document_id'] = $invoice_id;
                if ($invoice_data['check_status_text']){
                    $invoice_data['check_status_text'] = $this->common->readable_text($invoice_data['check_status_text']);
                }
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $invoice_data['currency'] = $currency;
                $invoice_row_id = $invoice_data['document_row_id'];
                $sql = " left join items on items.item_id=invoice_bill_items.item_id 
                left join documents on documents.id = invoice_bill_items.document_row_id 
                left join branch_items on branch_items.item_id = invoice_bill_items.item_id and branch_items.branch_id = documents.branch_id  
                left join tags brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = invoice_bill_items.unit_id 
                left join item_reviews on item_reviews.item_id = invoice_bill_items.item_id and item_reviews.document_row_id = invoice_bill_items.document_row_id 
                where invoice_bill_items.document_row_id = :document_row_id order by invoice_bill_items.id asc";
                $sql_data = array(
                    ":document_row_id" => $invoice_row_id
                );
                $columns = "invoice_bill_items.*,items.name,items.code,item_units.unit_name,brand_info.tag as brand_name,branch_items.stock,
                item_reviews.rating,item_reviews.review,
                case when item_reviews.id is not null then 1 else 0 end 
                as review_status 
                ";
                $find_items = $this->common->retriever("invoice_bill_items",$columns,$sql,$sql_data,true);

                if ($activities_data){
                    $document_activity = $this->document_activities($invoice_row_id);
                    $invoice_data['activities'] = $document_activity['activities'];
                }
                if ($related_links){
                    $invoice_data['related_links'] = $this->invoice_related_links($invoice_row_id);
                }

                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $invoice_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $invoice_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $invoice_data['type_option_name'] = $option_info['name'];
                    }
                }
                $stock_customization = 1;
                $customization = 0;
                $return_adjustment = 0;
                $total_stock_action_on = 0;
                $total_return_action_on = 0;
                $total_review = 0;
                if ($find_items){

                    $recognition_sql = "left join recognition_slips on recognition_slips.document_row_id = recognition_slip_items.document_row_id 
                    left join documents on documents.id = recognition_slip_items.document_row_id 
                    where recognition_slips.document_row_id_of = :document_row_id and recognition_slip_items.active = :pending";
                    $pending_recognition_slip_items = $this->common->retriever("recognition_slip_items","recognition_slip_items.*,documents.member_id as recognition_id",$recognition_sql,array(
                        ":document_row_id" => $invoice_row_id,
                        ":pending" => 0,
                    ),true);

                    $challan_item_sql = "left join delivery_challans on delivery_challans.document_row_id = delivery_challan_items.document_row_id 
                    left join documents on documents.id = delivery_challans.document_row_id 
                    where delivery_challans.document_row_id_of = :document_row_id and documents.active != :delete ";
                    $challan_items = $this->common->retriever("delivery_challan_items","delivery_challan_items.*,documents.member_id as member_id",$challan_item_sql,array(
                        ":document_row_id" => $invoice_row_id,
                        ":delete" => 2,
                    ),true);

                    $return_item_sql = "left join invoice_bill_returns on invoice_bill_returns.document_row_id = invoice_bill_return_items.document_row_id 
                    left join documents on documents.id = invoice_bill_returns.document_row_id 
                    where invoice_bill_returns.document_row_id_of = :document_row_id and documents.active != :delete ";
                    $return_items = $this->common->retriever("invoice_bill_return_items","invoice_bill_return_items.*,documents.member_id as member_id",$return_item_sql,array(
                        ":document_row_id" => $invoice_row_id,
                        ":delete" => 2,
                    ),true);




                    $i = 0;
                    foreach ($find_items as $item){
                        $return_possibility = 0;
                        $quantity = $item['quantity'];
                        $return_quantity = $item['return_quantity'];
                        $canceled_quantity = $item['canceled_quantity'];
                        $bonus_quantity = $item['bonus_quantity'];
                        $delivered_quantity = $item['delivered_quantity'] + $canceled_quantity;

                        $flat_quantity = $item['flat_quantity'];
                        $adjustable_quantity = $flat_quantity + $bonus_quantity - ($delivered_quantity);

                        /// review count
                        if ($item['review_status']){
                            $total_review++;
                        }

                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);
                        $labor_cost = $this->common->amount($item['labor_cost']);
                        $commission = $this->common->amount($item['commission']);
                        $vat = $this->common->amount($item['vat']);
                        if ($bangla_text){
                            if ($bangla_switch){
                                $quantity = $this->common->number_conversion($quantity,"e2b");
                                $rate = $this->common->number_conversion($rate,"e2b");
                                $line_total = $this->common->number_conversion($line_total,"e2b");
                                $labor_cost = $this->common->number_conversion($labor_cost,"e2b");
                                $commission = $this->common->number_conversion($commission,"e2b");
                                $vat = $this->common->number_conversion($vat,"e2b");
                            }
                        }

                        $find_items[$i]['sl'] = $i+1;
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['quantity'] = $quantity;
                        $find_items[$i]['line_total'] = $line_total;
                        $find_items[$i]['labor_cost'] = $labor_cost;
                        $find_items[$i]['commission'] = $commission;
                        $find_items[$i]['vat'] = $vat;
                        $find_items[$i]['adjustable_quantity'] = $adjustable_quantity;
                        $pending = 0;
                        $recognition_id = "";
                        $filter_pending = $this->common->filter_in_array($pending_recognition_slip_items,array(
                            "item_id" => $item['item_id']
                        ),false);
                        if ($filter_pending){
                            $pending = 1;
                            $recognition_id = $filter_pending['recognition_id'];
                        }

                        $find_items[$i]['pending'] = $pending;
                        $find_items[$i]['recognition_id'] = $recognition_id;
                        if ($delivered_quantity and $return_quantity < $delivered_quantity){
                            if ($document_type == "bill" and $item['stock']){
                                $return_possibility = 1;
                                $total_return_action_on += 1;
                            }


                        }
                        $find_items[$i]['return_possibility'] = $return_possibility;
                        $stock_line_action = 1;
                        $return_line_action = 1;
                        $line_action = 1;
                        if (!$return_possibility){
                            $return_line_action = 0;
                        }
                        if ($adjustable_quantity <= 0 ){
                            $stock_line_action = 0;
                        }

                        if ($stock_line_action) {
                            $total_stock_action_on += 1;
                        }
                        if ($return_line_action) {
                            $total_return_action_on += 1;
                        }
                        if (!$return_line_action and !$stock_line_action){
                            $line_action = 0;
                        }

                        $find_items[$i]['stock_line_action'] = $stock_line_action;
                        $find_items[$i]['return_line_action'] = $return_line_action;
                        $find_items[$i]['line_action'] = $line_action;

                        $return_member_ids = array();
                        $challan_member_ids = array();

                        $filter_returns = $this->common->filter_in_array($return_items,array(
                            "item_id" => $item['item_id']
                        ));
                        foreach ($filter_returns as $return_item){
                            $return_member_ids[] = $return_item['member_id'];
                        }

                        $filter_challans = $this->common->filter_in_array($challan_items,array(
                            "item_id" => $item['item_id']
                        ));
                        foreach ($filter_challans as $challan_item){
                            $challan_member_ids[] = $challan_item['member_id'];
                        }
                        $find_items[$i]['challan'] = join(", ",$challan_member_ids);
                        $find_items[$i]['return'] = join(", ",$return_member_ids);


                        $i++;
                    }
                    /// get payment mode

                    if (!$total_stock_action_on){
                        $stock_customization = 0;
                    }
                    if ($total_return_action_on){
                        $return_adjustment = 1;
                    }



                    $invoice_data['items'] = $find_items;
                    $grand_total = $this->common->amount($invoice_data['grand_total']);

                    $actual_total_price = $this->common->amount($invoice_data['actual_total_price']);
                    $total_vat = $this->common->amount($invoice_data['total_vat']);
                    $total_labor_cost = $this->common->amount($invoice_data['total_labor_cost']);
                    $total_transport_cost = $this->common->amount($invoice_data['total_transport_cost']);
                    $total_commission = $this->common->amount($invoice_data['total_commission']);
                    $round_amount = $this->common->amount($invoice_data['round_amount']);
                    $total_return_amount = $this->common->amount($invoice_data['total_return_amount']);
                    $net_payable_amount = $invoice_data['net_payable_amount'];

                    $discount =$this->common->amount($invoice_data['flat_discount']);
                    $bonus_total =$this->common->amount($invoice_data['bonus_total']);
                    if ($bangla_text){
                        if ($bangla_switch){
                            $grand_total = $this->common->number_conversion($grand_total,"e2b");
                            $actual_total_price = $this->common->number_conversion($actual_total_price,"e2b");
                            $total_vat = $this->common->number_conversion($total_vat,"e2b");
                            $total_labor_cost = $this->common->number_conversion($total_labor_cost,"e2b");
                            $total_transport_cost = $this->common->number_conversion($total_transport_cost,"e2b");
                            $total_commission = $this->common->number_conversion($total_commission,"e2b");
                            $round_amount = $this->common->number_conversion($round_amount,"e2b");
                            $discount = $this->common->number_conversion($discount,"e2b");
                            $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                            $total_return_amount = $this->common->number_conversion($total_return_amount,"e2b");
                            $bonus_total = $this->common->number_conversion($bonus_total,"e2b");
                        }
                    }

                    $payable_amount_as_words = $this->common->convertNumberToWord($invoice_data['net_payable_amount']);
                    $invoice_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $invoice_data['grand_total'] = $grand_total;
                    $invoice_data['actual_total_price'] = $actual_total_price;
                    $invoice_data['total_vat'] = $total_vat;
                    $invoice_data['total_labor_cost'] = $total_labor_cost;
                    $invoice_data['total_transport_cost'] = $total_transport_cost;
                    $invoice_data['total_commission'] = $total_commission;
                    $invoice_data['round_amount'] = $round_amount;
                    $invoice_data['discount'] = $discount;
                    $invoice_data['net_payable_amount'] = $net_payable_amount;
                    $invoice_data['total_return_amount'] = $total_return_amount;
                    $invoice_data['bonus_total'] = $bonus_total;


                }
                $invoice_data['stock_customization'] = $stock_customization;
                $invoice_data['return_adjustment'] = $return_adjustment;
                if ($stock_customization or $return_adjustment){
                    $customization = 1;
                }
                $invoice_data['customization'] = $customization;
                $review_customization = 1;
                if (count($find_items) == $total_review){
                    $review_customization = 0;
                }
                $invoice_data['review_customization'] = $review_customization;

                $transport_sql = "left join tags on tags.id = invoice_bill_transports.cost_type 
                left join transports on transports.transport_id = invoice_bill_transports.transport  
                where invoice_bill_transports.document_row_id = :document_row_id";
                $transport_sql_data = array(
                    ":document_row_id" => $invoice_row_id
                );
                $transport_columns = "invoice_bill_transports.*,transports.name as transport,tags.tag as cost_type";
                $transports_data = $this->common->retriever("invoice_bill_transports",$transport_columns,$transport_sql,$transport_sql_data,true);
                $t_i = 0;
                foreach ($transports_data as $transport){
                    $amount = $this->common->amount($transport['amount']);
                    if ($bangla_text){
                        if ($bangla_switch){
                            $amount = $this->common->number_conversion($amount,"e2b");
                        }
                    }

                    $transports_data[$t_i]['amount'] = $amount;
                    $transports_data[$t_i]['sl'] = $t_i+1;
                    $t_i++;
                }
                $invoice_data['transports'] = $transports_data;
                if ($transports_data){
                    $invoice_data['transports_available'] = 1;
                }
                else{
                    $invoice_data['transports_available'] = 0;
                }

                if ($all_change_data){
                    /// return's data
                    $return_sql = " left join documents on documents.id = invoice_bill_returns.document_row_id 
                    where invoice_bill_returns.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $return_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $return_sql_columns = "documents.document_id,documents.member_id";
                    $return_data = $this->common->retriever("invoice_bill_returns",$return_sql_columns,$return_sql,$return_sql_data,true);
                    $return_member_ids = array();
                    foreach ($return_data as $index => $item){
                        $return_data[$index]['sl'] = $index + 1;
                        $return_member_ids[] = $item['member_id'];
                    }
                    $invoice_data['returns'] = $return_data;
                    $invoice_data['return_numbers'] = join(", ",$return_member_ids);

                    /// delivery challan's data
                    $challan_sql = " left join documents on documents.id = delivery_challans.document_row_id 
                    where delivery_challans.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $challan_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $challan_sql_columns = "documents.document_id,documents.member_id";
                    $challan_data = $this->common->retriever("delivery_challans",$challan_sql_columns,$challan_sql,$challan_sql_data,true);
                    $challan_member_ids = array();
                    foreach ($challan_data as $index => $item){
                        $challan_data[$index]['sl'] = $index + 1;
                        $challan_member_ids[] = $item['member_id'];
                    }
                    $invoice_data['challans'] = $challan_data;
                    $invoice_data['challan_numbers'] = join(", ",$challan_member_ids);

                    //// return items
                    $return_sql = "left join invoice_bill_returns on invoice_bill_returns.document_row_id = invoice_bill_return_items.document_row_id  
                    left join documents on documents.id = invoice_bill_returns.document_row_id 
                    left join controllers on controllers.user_id = invoice_bill_returns.creator 
                    left join items on items.item_id = invoice_bill_return_items.item_id 
                    left join item_units on item_units.id = invoice_bill_return_items.unit_id 
                    left join tags on tags.id = items.brand 
                    where invoice_bill_returns.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $return_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $return_sql_columns = "invoice_bill_return_items.*,documents.document_id,documents.member_id,items.name as item_name,item_units.unit_name,
                    controllers.name as creator_name,tags.tag as brand_name,documents.time";
                    $return_items_data = $this->common->retriever("invoice_bill_return_items",$return_sql_columns,$return_sql,$return_sql_data,true);
                    foreach ($return_items_data as $index => $item){
                        $return_items_data[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);
                    }
                    $invoice_data['return_items'] = $return_items_data;

                    //// delivered items
                    $delivery_sql = "left join delivery_challans on delivery_challans.document_row_id = delivery_challan_items.document_row_id  
                    left join documents on documents.id = delivery_challans.document_row_id 
                    left join controllers on controllers.user_id = delivery_challans.creator 
                    left join items on items.item_id = delivery_challan_items.item_id 
                    left join item_units on item_units.id = delivery_challan_items.unit_id 
                    left join tags on tags.id = items.brand 
                    where delivery_challans.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $delivery_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $delivery_sql_columns = "delivery_challan_items.*,documents.document_id,documents.member_id,items.name as item_name,item_units.unit_name,
                    controllers.name as creator_name,tags.tag as brand_name,documents.time";
                    $delivery_items_data = $this->common->retriever("delivery_challan_items",$delivery_sql_columns,$delivery_sql,$delivery_sql_data,true);
                    foreach ($delivery_items_data as $index => $item){
                        $delivery_items_data[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);
                    }
                    $invoice_data['delivery_items'] = $delivery_items_data;

                    //// changed items
                    $delivery_sql = "left join delivery_changes on delivery_changes.document_row_id = delivery_change_new_items.document_row_id  
                    left join documents on documents.id = delivery_changes.document_row_id 
                    left join delivery_challans on delivery_challans.document_row_id = delivery_changes.document_row_id_of 
                    left join controllers on controllers.user_id = delivery_changes.creator 
                    left join items on items.item_id = delivery_change_new_items.item_id 
                    left join item_units on item_units.id = delivery_change_new_items.unit_id 
                    left join tags on tags.id = items.brand 
                    where delivery_challans.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $delivery_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $delivery_sql_columns = "delivery_change_new_items.*,documents.document_id,documents.member_id,items.name as item_name,item_units.unit_name,
                    controllers.name as creator_name,tags.tag as brand_name,documents.time";
                    $delivery_change_new_items_data = $this->common->retriever("delivery_change_new_items",$delivery_sql_columns,$delivery_sql,$delivery_sql_data,true);
                    foreach ($delivery_change_new_items_data as $index => $item){
                        $delivery_change_new_items_data[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);
                    }
                    $invoice_data['delivery_change_new_items'] = $delivery_change_new_items_data;

                    /// undelivered data
                    $undelivered_info = $this->undelivered_info($invoice_data['document_id']);

                    $undelivered_items = array();
                    $cancelable_items = array();
                    if ($undelivered_info){
                        if ($undelivered_info['items']){
                            foreach ($undelivered_info['items'] as $item){
                                if (!$item['bonus_quantity']){
                                    $cancelable_items[] = $item;
                                }
                            }
                            $undelivered_items = $undelivered_info['items'];
                        }
                    }
                    $invoice_data['undelivered_items'] = $undelivered_items;

                    $undelivered_available = 0;
                    if ($cancelable_items){
                        $undelivered_available = 1;
                    }
                    $invoice_data['undelivered_available'] = $undelivered_available;

                    //// Undelivered cancel items
                    $undelivery_cancel_sql = "left join undelivered_cancel_records on undelivered_cancel_records.document_row_id = undelivered_cancel_items.document_row_id  
                    left join documents on documents.id = undelivered_cancel_records.document_row_id 
                    left join controllers on controllers.user_id = undelivered_cancel_records.creator 
                    left join items on items.item_id = undelivered_cancel_items.item_id 
                    left join item_units on item_units.id = undelivered_cancel_items.unit_id 
                    left join tags on tags.id = items.brand 
                    where undelivered_cancel_records.document_row_id_of = :document_row_id_of and documents.active != :active";
                    $undelivery_cancel_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $undelivery_cancel_sql_columns = "undelivered_cancel_items.*,documents.document_id,documents.member_id,items.name as name,item_units.unit_name,
                    controllers.name as creator_name,tags.tag as brand_name,documents.time";
                    $undelivery_cancel_items_data = $this->common->retriever("undelivered_cancel_items",$undelivery_cancel_sql_columns,$undelivery_cancel_sql,$undelivery_cancel_sql_data,true);
                    foreach ($undelivery_cancel_items_data as $index => $item){
                        $undelivery_cancel_items_data[$index]['time'] = $this->common->text_date_time("Y-m-d",$item['time']);
                    }
                    $invoice_data['undelivered_cancel_items'] = $undelivery_cancel_items_data;

                    $all_change_available = 0;
                    if ($delivery_change_new_items_data or $delivery_items_data or $return_items_data or $undelivered_items or $undelivery_cancel_items_data){
                        $all_change_available = 1;
                    }
                    $invoice_data['all_change_available'] = $all_change_available;





                    $return_sql = " left join documents on documents.id = receipts.document_row_id 
                    where receipts.dependency = :document_row_id_of and documents.active != :active";
                    $return_sql_data = array(
                        ":document_row_id_of" => $invoice_row_id,
                        ":active" => 2,
                    );
                    $return_sql_columns = "documents.document_id,documents.type,documents.type_option";
                    $return_back_data = $this->common->retriever("receipts",$return_sql_columns,$return_sql,$return_sql_data,true);
                    foreach ($return_data as $index => $item){
                        $return_data[$index]['sl'] = $index + 1;
                    }
                    $invoice_data['return_back'] = $return_back_data;


                    //// support images
                    $sql = " where support_id = :support_id";
                    $sql_data = array(
                        ":support_id" => $invoice_row_id,
                    );
                    $sql_columns = "support_images.*";
                    $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                    $invoice_data['support_images'] = $image_data;
                    $support_image_available = 0;
                    if ($image_data){
                        $support_image_available = 1;
                    }
                    $invoice_data['support_image_available'] = $support_image_available;

                    $coordinator_data = $this->document_coordinator_data($invoice_row_id);
                    $invoice_data['coordinator_names'] = $coordinator_data['names'];
                    $invoice_data['coordinators'] = $coordinator_data['coordinators'];
                }


            }
            return $invoice_data;
        }
        function document_coordinator_data($document_row_id){
            $names = array();
            $sql = "left join controllers on controllers.user_id = document_coordinators.coordinator 
            where document_coordinators.document_row_id = :document_row_id 
            ";
            $columns = "controllers.name,document_coordinators.coordinator";
            $find = $this->common->retriever("document_coordinators",$columns,$sql,array(
                ":document_row_id" => $document_row_id
            ),true);
            foreach ($find as $item){
                $names[] = $item['name'];
            }
            return array(
                "names" => join(", ",$names),
                "coordinators" => $find
            );

        }
        function deleted_invoice_bill_info($document_id){
            $document_info = array();
            $document_sql = "let join documents on documents.document_row_id = deleted_invoice_bills.document_row_id 
            where documents.document_id=:document_id";
            $document_sql_data = array(
                ":document_id" => $document_id
            );
            $document_columns = "deleted_invoice_bills.*";
            $document_info = $this->common->retriever("deleted_invoice_bills",$document_columns,$document_sql,$document_sql_data);
            if ($document_info){
                $root_document_row_id = $document_info['document_row_id_of'];
                $document_items = $this->invoice_bill_items($root_document_row_id);
                $document_info['items'] = $document_items;
            }
            return $document_info;
        }

        function invoice_bill_return_info($document_id){
            $sale_return_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $bank_reconciliation = "(select count(id) as count from payment_requests where payment_requests.active=:pending 
             and payment_requests.document_row_id = invoice_bill_returns.document_row_id)";
            $sql = "left join documents on invoice_bill_returns.document_row_id = documents.id 
            left join invoice_bills on invoice_bill_returns.document_row_id_of = invoice_bills.document_row_id 
            left join controllers as creator on invoice_bills.creator_id=creator.user_id 
            left join customer_vendors as receiver on invoice_bills.receiver_id=receiver.user_id 
            left join documents as document_of on invoice_bills.document_row_id = document_of.id 
            
            left join authorized_documents on authorized_documents.document_row_id=invoice_bill_returns.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on invoice_bill_returns.user_id=prepare.user_id 
            left join documents as support_document on support_document.id = invoice_bill_returns.support_document_row_id and support_document.active = '1' 
            left join checked_documents on checked_documents.document_row_id=invoice_bill_returns.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            
            
            left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id 
            left join controllers as sales_person_info on sales_person_info.user_id = user_sales_records.user_id 
            left join controllers as sales_coordinator_info on sales_coordinator_info.user_id = invoice_bill_returns.return_coordinator 
            
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
                ":pending" => 0
            );
            $columns = "invoice_bill_returns.*,documents.type as document_type,documents.member_id,document_of.member_id as invoice_number,creator.name as sender_name,
            receiver.name as receiver_name,receiver.mobile as receiver_mobile,receiver.address_line_1 as receiver_address_line_1,
            receiver.address_line_2 as receiver_address_line_2,receiver.company_name as receiver_company_name,receiver.bangla_company_name as receiver_bangla_company_name,
            documents.type_option,$bank_reconciliation as bank_reconciliation,documents.check_status,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text,
            
            
            documents.authorization_status as authorized,
            documents.payment_status,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            case when support_document.id is not null then support_document.document_id else '' end as support_document_id,
            case when support_document.id is not null then support_document.type else '' end as support_document_type,
            case when support_document.id is not null then support_document.type_option else '' end as support_document_sub_type,
            sales_person_info.name as sales_person_name,sales_person_info.mobile as sales_person_mobile,
            sales_coordinator_info.name as sales_coordinator_name,invoice_bills.memo_number
            
            ";
            $find = $this->common->retriever("invoice_bill_returns",$columns,$sql,$sql_data);
            if ($find){
                $sale_return_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time(TIME_FORMAT,$document_time);
                $sale_return_data['print_date'] = $print_date;
                $sale_return_data['document_date'] = $document_date;
                $sale_return_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $sale_return_data['currency'] = $currency;
                $document_row_id = $sale_return_data['document_row_id'];
                $sql = " left join items on items.item_id=invoice_bill_return_items.item_id
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = invoice_bill_return_items.unit_id  
                where invoice_bill_return_items.document_row_id = :document_row_id order by invoice_bill_return_items.id asc";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "invoice_bill_return_items.*,items.name,items.code,item_units.unit_name,brand_info.tag as brand_name";
                $find_items = $this->common->retriever("invoice_bill_return_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $sale_return_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $sale_return_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $sale_return_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $this->common->amount($item['quantity']);
                        $flat_quantity = $this->common->amount($item['flat_quantity']);
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;

                        $i++;
                    }

                    $sale_return_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($sale_return_data['net_payable_amount']);
                    $sale_return_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $grand_total = $this->common->amount($sale_return_data['grand_total']);
                    $policy_reduce = $sale_return_data['policy_reduce'] . "%";
                    $total_fine = $this->common->amount($sale_return_data['total_fine']);
                    $total_policy_reduce = $this->common->amount($sale_return_data['total_policy_reduce']);
                    $net_payable_amount = $sale_return_data['net_payable_amount'];
                    $round_amount = $this->common->amount($sale_return_data['round_amount']);
                    $paid_amount_of_root = $this->common->amount($sale_return_data['paid_amount_of_root']);

                    if ($bangla_switch){
                        $grand_total = $this->common->number_conversion($grand_total,"e2b");
                        $policy_reduce = $this->common->number_conversion($policy_reduce,"e2b");
                        $total_fine = $this->common->number_conversion($total_fine,"e2b");
                        $total_policy_reduce = $this->common->number_conversion($total_policy_reduce,"e2b");
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                        $round_amount = $this->common->number_conversion($round_amount,"e2b");
                        $paid_amount_of_root = $this->common->number_conversion($paid_amount_of_root,"e2b");
                    }
                    $sale_return_data['grand_total'] = $grand_total;
                    $sale_return_data['policy_reduce'] = $policy_reduce;
                    $sale_return_data['total_fine'] = $total_fine;
                    $sale_return_data['total_policy_reduce'] = $total_policy_reduce;
                    $sale_return_data['net_payable_amount'] = $net_payable_amount;
                    $sale_return_data['round_amount'] = $round_amount;
                }

                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $sale_return_data['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $sale_return_data['support_image_available'] = $support_image_available;
                $coordinator_data = $this->document_coordinator_data($document_row_id);
                $sale_return_data['coordinator_names'] = $coordinator_data['names'];
                $sale_return_data['coordinators'] = $coordinator_data['coordinators'];
            }
            return $sale_return_data;
        }
        function distribution_bill_info($document_id){
            $distribute_bill_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on distribute_bills.document_row_id = documents.id 
            left join invoice_bills on distribute_bills.document_row_id_of = invoice_bills.document_row_id 
            left join controllers as creator on invoice_bills.creator_id=creator.user_id 
            left join customer_vendors as receiver on invoice_bills.receiver_id=receiver.user_id 
            left join documents as document_of on invoice_bills.document_row_id = document_of.id 
            
            left join authorized_documents on authorized_documents.document_row_id=distribute_bills.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on distribute_bills.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "distribute_bills.*,documents.type as document_type,documents.member_id,document_of.member_id as bill_number,creator.name as sender_name,
            receiver.name as receiver_name,receiver.mobile as receiver_mobile,receiver.address_line_1 as receiver_address_line_1,
            receiver.address_line_2 as receiver_address_line_2,
            documents.type_option,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when authorized_documents.id is null then 0 else 1 end as authorized,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name";
            $find = $this->common->retriever("distribute_bills",$columns,$sql,$sql_data);

            if ($find){
                $distribute_bill_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $distribute_bill_data['print_date'] = $print_date;
                $distribute_bill_data['document_date'] = $document_date;
                $distribute_bill_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $distribute_bill_data['currency'] = $currency;
                $document_row_id = $distribute_bill_data['document_row_id'];
                $sql = " left join items on items.item_id=distribute_bill_items.item_id
                left join item_units on item_units.id = distribute_bill_items.unit_id  
                where distribute_bill_items.document_row_id = :document_row_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "distribute_bill_items.*,items.name,items.code,item_units.unit_name";
                $find_items = $this->common->retriever("distribute_bill_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $distribute_bill_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $distribute_bill_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $distribute_bill_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $this->common->amount($item['quantity']);
                        $flat_quantity = $this->common->amount($item['flat_quantity']);
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['quantity'] = $quantity;
                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;

                        $i++;
                    }


                    $distribute_bill_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($distribute_bill_data['net_payable_amount']);
                    $distribute_bill_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $distribute_bill_data['net_payable_amount'];
                    $round_amount = $this->common->amount($distribute_bill_data['round_amount']);
                    $distribute_bill_data['en_round_amount'] = $round_amount;
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                        $round_amount = $this->common->number_conversion($round_amount,"e2b");

                    }
                    $distribute_bill_data['net_payable_amount'] = $net_payable_amount;
                    $distribute_bill_data['round_amount'] = $round_amount;

                }
            }
            return $distribute_bill_data;
        }
        
        function transfer_bill_info($document_id){
            $transfer_bill_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on transfer_bills.document_row_id = documents.id 
            left join controllers as creator on transfer_bills.creator_id=creator.user_id 
            left join checked_documents on checked_documents.document_row_id=transfer_bills.document_row_id 
            left join controllers as check_user on checked_documents.user_id=check_user.user_id 
            left join authorized_documents on authorized_documents.document_row_id=transfer_bills.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on transfer_bills.creator_id=prepare.user_id 
            left join branches on branches.branch_id = documents.branch_id 
            
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "transfer_bills.*,documents.type as document_type,documents.member_id,creator.name as sender_name,
            documents.type_option,documents.check_status,branches.name as branch_name,branches.address as branch_address,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            case when authorized_documents.id is null then 0 else 1 end as authorized,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            
            case when check_user.id is null then '' else check_user.name end as check_user_name,
            case when check_user.id is null then '' else check_user.signature end as check_user_signature,
            case when check_user.id is null then 0 else check_user.signature_switch end as check_user_signature_switch,
            case when check_user.id is null then 0 else checked_documents.status end as check_status_text
            ";
            $find = $this->common->retriever("transfer_bills",$columns,$sql,$sql_data);

            if ($find){
                $document_row_id = $find['document_row_id'];

                /// receive voucher info
                $receive_voucher_sql = "left join documents on documents.id = transfer_bills.document_row_id 
                left join branches on branches.branch_id = documents.branch_id 
                where transfer_bills.document_row_id_of = :document_row_id_of";
                $receive_voucher_columns = "documents.member_id,branches.name,branches.address";
                $receive_voucher_info = $this->common->retriever("transfer_bills",$receive_voucher_columns,$receive_voucher_sql,array(
                    ":document_row_id_of" => $document_row_id
                ));
                if ($receive_voucher_info){
                    $find['to_branch_name'] = $receive_voucher_info['name'];
                    $find['to_branch_address'] = $receive_voucher_info['address'];
                    $find['receive_voucher_id'] = $receive_voucher_info['member_id'];
                }
                $transfer_bill_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time(TIME_FORMAT,$document_time);
                $transfer_bill_data['print_date'] = $print_date;
                $transfer_bill_data['document_date'] = $document_date;
                $transfer_bill_data['document_id'] = $document_id;
                if ($transfer_bill_data['check_status_text']){
                    $transfer_bill_data['check_status_text'] = $this->common->readable_text($transfer_bill_data['check_status_text']);
                }
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $transfer_bill_data['currency'] = $currency;

                $sql = " left join items on items.item_id=transfer_bill_items.item_id
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = transfer_bill_items.unit_id  
                where transfer_bill_items.document_row_id = :document_row_id order by transfer_bill_items.id asc";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "transfer_bill_items.*,items.name,items.code,item_units.unit_name,brand_info.tag as brand_name";
                $find_items = $this->common->retriever("transfer_bill_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $transfer_bill_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $transfer_bill_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $transfer_bill_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $item['quantity'];
                        $flat_quantity = $item['flat_quantity'];
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['quantity'] = $quantity;
                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;

                        $i++;
                    }


                    $transfer_bill_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($transfer_bill_data['net_payable_amount']);
                    $transfer_bill_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $transfer_bill_data['net_payable_amount'];
                    $round_amount = $this->common->amount($transfer_bill_data['round_amount']);
                    $transfer_bill_data['en_round_amount'] = $round_amount;
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                        $round_amount = $this->common->number_conversion($round_amount,"e2b");

                    }
                    $transfer_bill_data['net_payable_amount'] = $net_payable_amount;
                    $transfer_bill_data['round_amount'] = $round_amount;

                    //// transport cost information

                    $transport_sql = "left join tags on tags.id = transfer_bill_transports.cost_type 
                    left join transports on transports.transport_id = transfer_bill_transports.transport  
                    where transfer_bill_transports.document_row_id = :document_row_id";
                    $transport_sql_data = array(
                        ":document_row_id" => $document_row_id
                    );
                    $transport_columns = "transfer_bill_transports.*,transports.name as transport,tags.tag as cost_type";
                    $transports_data = $this->common->retriever("transfer_bill_transports",$transport_columns,$transport_sql,$transport_sql_data,true);
                    $t_i = 0;
                    foreach ($transports_data as $transport){
                        $amount = $this->common->amount($transport['amount']);
                        if ($bangla_switch){
                            $amount = $this->common->number_conversion($amount,"e2b");
                        }

                        $transports_data[$t_i]['amount'] = $amount;
                        $transports_data[$t_i]['sl'] = $t_i+1;
                        $t_i++;
                    }
                    $transfer_bill_data['transports'] = $transports_data;
                    if ($transports_data){
                        $transfer_bill_data['transports_available'] = 1;
                    }
                    else{
                        $transfer_bill_data['transports_available'] = 0;
                    }




                }
                //// support images
                $sql = " where support_id = :support_id";
                $sql_data = array(
                    ":support_id" => $document_row_id,
                );
                $sql_columns = "support_images.*";
                $image_data = $this->common->retriever("support_images",$sql_columns,$sql,$sql_data,true);
                $transfer_bill_data['support_images'] = $image_data;
                $support_image_available = 0;
                if ($image_data){
                    $support_image_available = 1;
                }
                $transfer_bill_data['support_image_available'] = $support_image_available;

                $coordinator_data = $this->document_coordinator_data($document_row_id);
                $transfer_bill_data['coordinator_names'] = $coordinator_data['names'];
                $transfer_bill_data['coordinators'] = $coordinator_data['coordinators'];
            }
            return $transfer_bill_data;
        }
        function manufacture_info($document_id){
            $manufacture_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on manufactures.document_row_id = documents.id 
            left join controllers as creator on manufactures.creator_id=creator.user_id 
            
            left join authorized_documents on authorized_documents.document_row_id=manufactures.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on manufactures.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "manufactures.*,documents.type as document_type,documents.member_id,creator.name as sender_name,
            '' as receiver_name,'' as receiver_mobile,'' as receiver_address_line_1,
            '' as receiver_address_line_2,
            documents.type_option,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when authorized_documents.id is null then 0 else 1 end as authorized,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name";
            $find = $this->common->retriever("manufactures",$columns,$sql,$sql_data);

            if ($find){
                $manufacture_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $manufacture_data['print_date'] = $print_date;
                $manufacture_data['document_date'] = $document_date;
                $manufacture_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $manufacture_data['currency'] = $currency;
                $document_row_id = $manufacture_data['document_row_id'];
                $sql = " left join items on items.item_id=manufacture_items.item_id
                left join item_units on item_units.id = manufacture_items.unit_id  
                where manufacture_items.document_row_id = :document_row_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "manufacture_items.*,items.name,items.code,item_units.unit_name";
                $find_items = $this->common->retriever("manufacture_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $manufacture_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $manufacture_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $manufacture_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $this->common->amount($item['quantity']);
                        $flat_quantity = $this->common->amount($item['flat_quantity']);
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['quantity'] = $quantity;
                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;
                        $i++;
                    }

                }

                $raw_materials = array();
                $finished_goods = array();

                foreach ($find_items as $item){
                    if ($item['type'] == 'raw_materials'){
                        $raw_materials[] = $item;
                    }
                    else{
                        $finished_goods[] = $item;
                    }
                }
                $manufacture_data['raw_materials'] = $raw_materials;
                $manufacture_data['finished_goods'] = $finished_goods;
            }
            return $manufacture_data;
        }

        function receipt_info($document_id){
            $receipt_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on receipts.document_row_id = documents.id 
            left join controllers as creator on receipts.creator_id=creator.user_id 
            left join branches on branches.branch_id = documents.branch_id 
            left join authorized_documents on authorized_documents.document_row_id=receipts.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on receipts.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "receipts.*,documents.type as document_type,documents.member_id,creator.name as sender_name,
            documents.type_option,branches.name as branch_name,branches.member_id as branch_member_id,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            documents.authorization_status as authorized,branches.contact_number,
            documents.payment_status,branches.address as branch_address,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name";
            $find = $this->common->retriever("receipts",$columns,$sql,$sql_data);

//            print_r($find);

            if ($find){
                $receipt_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $receipt_data['print_date'] = $print_date;
                $receipt_data['document_date'] = $document_date;
                $receipt_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $receipt_data['currency'] = $currency;
                $document_row_id = $receipt_data['document_row_id'];
                $sql = " left join map_sources on map_sources.id = receipt_items.account_id 
                where receipt_items.document_row_id = :document_row_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "receipt_items.*,map_sources.name as name";
                $find_items = $this->common->retriever("receipt_items",$columns,$sql,$sql_data,true);

                /// get receipt type option name
                $receipt_type_info = $this->initial_data->document_types($document_type);
                if ($receipt_type_info){
                    $receipt_option_name = $receipt_data['type_option'];
                    $receipt_type_name = $receipt_type_info['name'];
                    $receipt_data['document_type'] = $receipt_type_name;
                    $options = $receipt_type_info['options'];
                    $keys = array(
                        "label"=> $receipt_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $receipt_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        if ($item['source']){
                            $source_name = $this->initial_data->document_source_name("receipt",$item['source']);
                            $find_items[$i]['name'] = $source_name;
                        }
                        $amount = $this->common->amount($item['amount']);
                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $amount = $this->common->number_conversion($amount,"e2b");
                        }
                        $find_items[$i]['amount'] = $amount;

                        $i++;
                    }


                    $receipt_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($receipt_data['net_payable_amount']);
                    $receipt_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $receipt_data['net_payable_amount'];
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                    }
                    $receipt_data['net_payable_amount'] = $net_payable_amount;

                }
            }
            return $receipt_data;
        }
        function service_info($document_id){
            $service_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on services.document_row_id = documents.id 
            left join controllers as creator on services.creator_id=creator.user_id 
            left join customer_vendors on customer_vendors.user_id = services.receiver_id 
            left join authorized_documents on authorized_documents.document_row_id=services.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on services.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "services.*,documents.type as document_type,documents.member_id,creator.name as sender_name,
            documents.type_option,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            documents.authorization_status as authorized,
            documents.payment_status,customer_vendors.email as receiver_email,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            customer_vendors.name as receiver_name,customer_vendors.mobile as receiver_mobile,customer_vendors.address_line_1 as receiver_address_line_1,
            customer_vendors.address_line_2 as receiver_address_line_2,
            customer_vendors.member_id as receiver_member_id,documents.branch_id";
            $find = $this->common->retriever("services",$columns,$sql,$sql_data);

            if ($find){
                $service_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $document_type_option = $find['type_option'];
                if ($document_type_option == "one_time_service"){
                    if (!$service_data['prepare_user_name']){
                        $service_data['prepare_user_name'] = "System";
                    }
                    if (!$service_data['sender_name']){
                        $service_data['sender_name'] = "System";
                    }


                }
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $service_data['print_date'] = $print_date;
                $service_data['document_date'] = $document_date;
                $service_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $service_data['currency'] = $currency;
                $document_row_id = $service_data['document_row_id'];

                $sql = " left join map_sources on map_sources.id = service_items.account_id 
                where service_items.document_row_id = :document_row_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "service_items.*,map_sources.name as name";
                $find_items = $this->common->retriever("service_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $service_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $service_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $service_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        if ($item['source']){
                            $source_name = $this->initial_data->document_source_name("service",$item['source']);
                            $find_items[$i]['name'] = $source_name;
                        }
                        $amount = $this->common->amount($item['amount']);
                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $amount = $this->common->number_conversion($amount,"e2b");
                        }
                        $find_items[$i]['amount'] = $amount;

                        $i++;
                    }


                    $service_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($service_data['net_payable_amount']);
                    $service_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $service_data['net_payable_amount'];
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                    }
                    $service_data['net_payable_amount'] = $net_payable_amount;

                }
            }
            return $service_data;
        }
        function sms_recharge_info($document_id){
            $sms_recharge_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on sms_recharges.document_row_id = documents.id 
            left join controllers as creator on sms_recharges.creator_id=creator.user_id 
            left join customer_vendors on customer_vendors.user_id = sms_recharges.receiver_id 
            left join authorized_documents on authorized_documents.document_row_id=sms_recharges.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on sms_recharges.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "sms_recharges.*,documents.type as document_type,documents.member_id,creator.name as sender_name,
            documents.type_option,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            documents.authorization_status as authorized,
            documents.payment_status,customer_vendors.email as receiver_email,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name,
            customer_vendors.name as receiver_name,customer_vendors.mobile as receiver_mobile,customer_vendors.address_line_1 as receiver_address_line_1,
            customer_vendors.address_line_2 as receiver_address_line_2,
            customer_vendors.member_id as receiver_member_id,documents.branch_id";
            $find = $this->common->retriever("sms_recharges",$columns,$sql,$sql_data);

            if ($find){
                $sms_recharge_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $document_type_option = $find['type_option'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $sms_recharge_data['print_date'] = $print_date;
                $sms_recharge_data['document_date'] = $document_date;
                $sms_recharge_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $sms_recharge_data['currency'] = $currency;
                $document_row_id = $sms_recharge_data['document_row_id'];
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $sms_recharge_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $sms_recharge_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $sms_recharge_data['type_option_name'] = $option_info['name'];
                    }
                }
                $find_items = array();
                $sms_recharge_data['items'] = $find_items;
                $payable_amount_as_words = $this->common->convertNumberToWord($sms_recharge_data['net_payable_amount']);
                $sms_recharge_data['amount_as_words'] = $payable_amount_as_words;
                /// make 2 digit total info
                $net_payable_amount = $sms_recharge_data['net_payable_amount'];
                if ($bangla_switch){
                    $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                }
                $sms_recharge_data['net_payable_amount'] = $net_payable_amount;
            }
            return $sms_recharge_data;
        }



        function distributed_bill_info($document_id){
            $distribute_bill_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on distribute_bills.document_row_id = documents.id 
            left join distribute_bills as root_document on distribute_bills.document_row_id_of = root_document.document_row_id 
            left join controllers as creator on root_document.creator_id=creator.user_id 
            left join documents as document_of on root_document.document_row_id = document_of.id 
            left join branches on branches.branch_id = document_of.branch_id 
            
            left join authorized_documents on authorized_documents.document_row_id=distribute_bills.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on distribute_bills.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "distribute_bills.*,documents.type as document_type,documents.member_id,document_of.member_id as bill_number,creator.name as sender_name,
            branches.name as receiver_name,branches.contact_number as receiver_mobile,branches.address as address,
           
            documents.type_option,document_of.branch_id as distribution_branch_id,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            documents.authorization_status as authorized,
            documents.payment_status,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name";
            $find = $this->common->retriever("distribute_bills",$columns,$sql,$sql_data);

            if ($find){
                $distribute_bill_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time("Y-m-d",$document_time);
                $distribute_bill_data['print_date'] = $print_date;
                $distribute_bill_data['document_date'] = $document_date;
                $distribute_bill_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $distribute_bill_data['currency'] = $currency;
                $document_row_id = $distribute_bill_data['document_row_id'];
                $sql = " left join items on items.item_id=distribute_bill_items.item_id
                left join item_units on item_units.id = distribute_bill_items.unit_id  
                where distribute_bill_items.document_row_id = :document_row_id";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "distribute_bill_items.*,items.name,items.code,item_units.unit_name";
                $find_items = $this->common->retriever("distribute_bill_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $distribute_bill_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $distribute_bill_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $distribute_bill_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $this->common->amount($item['quantity']);
                        $flat_quantity = $this->common->amount($item['flat_quantity']);
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
                        $find_items[$i]['quantity'] = $quantity;
                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;

                        $i++;
                    }


                    $distribute_bill_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($distribute_bill_data['net_payable_amount']);
                    $distribute_bill_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $distribute_bill_data['net_payable_amount'];
                    $round_amount = $this->common->amount($distribute_bill_data['round_amount']);
                    $distribute_bill_data['en_round_amount'] = $round_amount;
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                        $round_amount = $this->common->number_conversion($round_amount,"e2b");

                    }
                    $distribute_bill_data['net_payable_amount'] = $net_payable_amount;
                    $distribute_bill_data['round_amount'] = $round_amount;

                }
            }
            return $distribute_bill_data;
        }
        function transferred_bill_info($document_id){
            $transfer_bill_data = array();
            $bangla_switch = $this->common->bangla_switch();
            $sql = "left join documents on transfer_bills.document_row_id = documents.id 
            left join transfer_bills as root_document on transfer_bills.document_row_id_of = root_document.document_row_id 
            left join controllers as creator on root_document.creator_id=creator.user_id 
            left join documents as document_of on root_document.document_row_id = document_of.id 
            left join branches on branches.branch_id = documents.branch_id 
            
            left join authorized_documents on authorized_documents.document_row_id=transfer_bills.document_row_id 
            left join controllers as authorize on  authorized_documents.user_id=authorize.user_id 
            left join controllers as prepare on transfer_bills.creator_id=prepare.user_id 
            where documents.document_id = :document_id";
            $sql_data = array(
                ":document_id" => $document_id,
            );
            $columns = "transfer_bills.*,documents.type as document_type,documents.member_id,document_of.member_id as bill_number,creator.name as sender_name,
            branches.name as branch_name,branches.address as branch_address,
           
            documents.type_option,document_of.branch_id as distribution_branch_id,
            case when prepare.id is null then '' else prepare.name end as prepare_user_name,
            case when prepare.id is null then '' else prepare.signature end as prepare_signature,
            case when prepare.id is null then 0 else prepare.signature_switch end as prepare_signature_switch,
            
            
            documents.authorization_status as authorized,
            documents.payment_status,
            case when authorize.id is null then '' else authorize.name end as authorize_user_name";
            $find = $this->common->retriever("transfer_bills",$columns,$sql,$sql_data);

            if ($find){
                $root_document_row_id = $find['document_row_id_of'];

                /// transfer voucher info
                $transfer_voucher_sql = "left join documents on documents.id = transfer_bills.document_row_id 
                left join branches on branches.branch_id = documents.branch_id 
                where transfer_bills.document_row_id = :document_row_id";
                $transfer_voucher_columns = "documents.member_id,branches.name,branches.address";
                $transfer_voucher_info = $this->common->retriever("transfer_bills",$transfer_voucher_columns,$transfer_voucher_sql,array(
                    ":document_row_id" => $root_document_row_id
                ));
                if ($transfer_voucher_info){
                    $find['from_branch_name'] = $transfer_voucher_info['name'];
                    $find['from_branch_address'] = $transfer_voucher_info['address'];
                    $find['transfer_voucher_id'] = $transfer_voucher_info['member_id'];
                }
                
                $transfer_bill_data = $find;
                $document_time = $find['issue_date'];
                $document_type = $find['document_type'];
                $print_date = $this->common->text_date_time();
                $document_date = $this->common->text_date_time(TIME_FORMAT,$document_time);
                $transfer_bill_data['print_date'] = $print_date;
                $transfer_bill_data['document_date'] = $document_date;
                $transfer_bill_data['document_id'] = $document_id;
                /// for currency
                $software_info = $this->software_info();
                $currency = $software_info['currency'];
                $transfer_bill_data['currency'] = $currency;
                $document_row_id = $transfer_bill_data['document_row_id'];
                $sql = " left join items on items.item_id=transfer_bill_items.item_id
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = transfer_bill_items.unit_id  
                where transfer_bill_items.document_row_id = :document_row_id order by transfer_bill_items.id asc";
                $sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $columns = "transfer_bill_items.*,items.name,items.code,item_units.unit_name,brand_info.tag as brand_name";
                $find_items = $this->common->retriever("transfer_bill_items",$columns,$sql,$sql_data,true);
                /// get invoice type option name
                $invoice_type_info = $this->initial_data->document_types($document_type);
                if ($invoice_type_info){
                    $invoice_option_name = $transfer_bill_data['type_option'];
                    $invoice_type_name = $invoice_type_info['name'];
                    $transfer_bill_data['document_type'] = $invoice_type_name;
                    $options = $invoice_type_info['options'];
                    $keys = array(
                        "label"=> $invoice_option_name
                    );
                    $option_info = $this->initial_data->filter_in_array($options,$keys,false);
                    if ($option_info){
                        $transfer_bill_data['type_option_name'] = $option_info['name'];
                    }
                }
                if ($find_items) {
                    $i = 0;
                    foreach ($find_items as $item) {
                        $item_id = $item['item_id'];
                        $quantity = $this->common->amount($item['quantity']);
//                        $flat_quantity = $this->common->amount($item['flat_quantity']);
                        $rate = $this->common->amount($item['rate']);
                        $line_total = $this->common->amount($item['line_total']);

                        $find_items[$i]['sl'] = $i + 1;
                        if ($bangla_switch){
                            $quantity = $this->common->number_conversion($quantity,"e2b");
                            $flat_quantity = $this->common->number_conversion($flat_quantity,"e2b");
                            $rate = $this->common->number_conversion($rate,"e2b");
                            $line_total = $this->common->number_conversion($line_total,"e2b");

                        }
                        $find_items[$i]['rate'] = $rate;
//                        $find_items[$i]['quantity'] = $quantity;
//                        $find_items[$i]['flat_quantity'] = $flat_quantity;
                        $find_items[$i]['line_total'] = $line_total;

                        $i++;
                    }


                    $transfer_bill_data['items'] = $find_items;
                    $payable_amount_as_words = $this->common->convertNumberToWord($transfer_bill_data['net_payable_amount']);
                    $transfer_bill_data['amount_as_words'] = $payable_amount_as_words;
                    /// make 2 digit total info
                    $net_payable_amount = $transfer_bill_data['net_payable_amount'];
                    $round_amount = $this->common->amount($transfer_bill_data['round_amount']);
                    $transfer_bill_data['en_round_amount'] = $round_amount;
                    if ($bangla_switch){
                        $net_payable_amount = $this->common->number_conversion($net_payable_amount,"e2b");
                        $round_amount = $this->common->number_conversion($round_amount,"e2b");

                    }
                    $transfer_bill_data['net_payable_amount'] = $net_payable_amount;
                    $transfer_bill_data['round_amount'] = $round_amount;

                    //// transport cost information

                    $transport_sql = "left join tags on tags.id = transfer_bill_transports.cost_type 
                    left join transports on transports.transport_id = transfer_bill_transports.transport  
                    where transfer_bill_transports.document_row_id = :document_row_id";
                    $transport_sql_data = array(
                        ":document_row_id" => $document_row_id
                    );
                    $transport_columns = "transfer_bill_transports.*,transports.name as transport,tags.tag as cost_type";
                    $transports_data = $this->common->retriever("transfer_bill_transports",$transport_columns,$transport_sql,$transport_sql_data,true);
                    $t_i = 0;
                    foreach ($transports_data as $transport){
                        $amount = $this->common->amount($transport['amount']);
                        if ($bangla_switch){
                            $amount = $this->common->number_conversion($amount,"e2b");
                        }

                        $transports_data[$t_i]['amount'] = $amount;
                        $transports_data[$t_i]['sl'] = $t_i+1;
                        $t_i++;
                    }
                    $transfer_bill_data['transports'] = $transports_data;
                    if ($transports_data){
                        $transfer_bill_data['transports_available'] = 1;
                    }
                    else{
                        $transfer_bill_data['transports_available'] = 0;
                    }

                }
            }
            return $transfer_bill_data;
        }
        



        function get_document($document_id,$document_type_option,$document_type=""){
            $document_info = array();
            $customer_payments = false;
            $from_main_domain = false;
            $sub_domain_info = array();
            $sub_domain = "";
            $retriever = $this;
            if (isset($_REQUEST['customer_payments'])){
                $customer_payments = true;
            }
            if (isset($_REQUEST['from_main_db'])){
                $from_main_domain = true;
            }
            $original_connection = $this->common->connection;
            if ($customer_payments or $from_main_domain){
                $this->common->connection = $this->common->main_domain_connection;

            }

            if ($document_type_option == "cash_sale" or $document_type_option == "cash_bill" ){
                $document_info = $retriever->invoice_bill_info($document_id,true,true,true,true);
            }
            elseif($document_type_option == "gdn"){
                $document_info = $retriever->gdn_info($document_id);
            }
            elseif($document_type_option == "delivery_challan"){
                $document_info = $retriever->delivery_challan_info($document_id);
            }
            elseif($document_type_option == "customer_order"){
                $document_info = $retriever->order_info($document_id);
            }
            elseif($document_type_option == "prescription"){
                $document_info = $retriever->prescription_info($document_id);
            }


            elseif($document_type_option == "undelivered_cash_sale"){
                $remove_bonus_item = false;
                if (isset($_REQUEST['remove_bonus_item'])){
                    $remove_bonus_item = true;
                }
                $document_info = $retriever->undelivered_info($document_id,$remove_bonus_item);

            }
            elseif($document_type_option == "undelivered_cancel"){
                $document_info = $retriever->undelivered_cancel_info($document_id);
            }

            elseif($document_type_option == "delivery_change"){
                $document_info = $retriever->delivery_change_info($document_id);
            }



            elseif($document_type_option == "cash_memo" or $document_type_option == "bill_memo" or $document_type_option == "return_cash_memo" or
                $document_type_option == "return_bill_memo" or $document_type_option == "distributed_bill_memo" or
                $document_type_option == "transferred_bill_memo" or $document_type_option == "receipt_memo" or $document_type_option == "service_memo"){
                $document_info = $retriever->memo_info($document_id);
            }
            elseif($document_type_option == "sale_return" or $document_type_option == "bill_return" ){
                $document_info = $retriever->invoice_bill_return_info($document_id);

            }
            elseif($document_type_option == "sale_delete" or $document_type_option == "bill_delete" ){
                $document_info = $retriever->deleted_invoice_bill_info($document_id);
            }
            elseif($document_type_option == "distribution_bill" ){
                $document_info = $retriever->distribution_bill_info($document_id);
            }
            elseif($document_type_option == "distributed_bill" ){
                $document_info = $retriever->distributed_bill_info($document_id);
            }
            elseif($document_type_option == "transfer_bill" ){
                $document_info = $retriever->transfer_bill_info($document_id);
            }
            elseif($document_type_option == "materials_and_finished_goods" ){
                $document_info = $retriever->manufacture_info($document_id);
            }
            elseif($document_type_option == "damage_out" ){
                $document_info = $retriever->damage_out_info($document_id);
            }

            elseif($document_type_option == "sale_recognition" or $document_type_option == "stock_recognition"  or $document_type_option == "stock_out_recognition" ){
                $document_info = $retriever->recognition_slip_info($document_id);
            }


            elseif($document_type_option == "transferred_bill" ){
                $document_info = $retriever->transferred_bill_info($document_id);
            }
            elseif($document_type_option == "payment" or $document_type_option == "collection" or $document_type_option == "tax_payment"){
                $document_info = $retriever->receipt_info($document_id);
            }
            elseif($document_type_option == "one_time_service" or $document_type_option == "recurring_service"){
                $document_info = $retriever->service_info($document_id);
            }
            elseif($document_type_option == "sms_recharge"){
                $document_info = $retriever->sms_recharge_info($document_id);
            }
            $this->common->connection = $original_connection;

            return $document_info;
        }
        function bank_cashes($branch_id=""){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $customer_payments = false;
            if (isset($_REQUEST['customer_payments'])){
                $customer_payments = true;
            }
            $original_connection = $common->connection;

            $account_map_info = $this->session_accounts_map_info();
            $accounts_category = $account_map_info['accounts_category'];

            if ($customer_payments){
                $common->connection = $common->main_domain_connection;
                $software_info = $this->software_info_without_error($this->settings_need_false_keys(array(
                    "basic" => true
                )),$common->connection);
                $accounts_map_info = $this->accounts_map_info($software_info['accounts_map']);
                if ($accounts_map_info){
                    $accounts_category = $accounts_map_info['accounts_category'];
                }
                else{
                    $return_object['errors'][] = "Main domain accounts info not found";
                }
            }

            if ($accounts_category){
                if ($customer_payments){
                    if ($branch_id == "first_branch"){
                        // get first branch
                        $first_branch_sql = "where active != :active";
                        $first_branch_sql_data = array(
                            ":active" => 2
                        );
                        $first_branch = $common->retriever("branches","*",$first_branch_sql,$first_branch_sql_data,false,$common->main_domain_connection);
                        if ($first_branch){
                            $branch_id = $first_branch['branch_id'];
                        }
                    }
                }

                $sql = " inner join map_sources on map_sources.dependency = bank_cashes.bank_id 
                where bank_cashes.active = :bank_cash_active and map_sources.active = :map_source_active and map_sources.category_id = :category";
                $sql_data = array(
                    ":bank_cash_active" => 1,
                    ":map_source_active" => 1,
                    ":category" => $accounts_category,
                );


                $columns = "bank_cashes.*";
                try{
                    $find = $common->retriever("bank_cashes",$columns,$sql,$sql_data,true);

                    $return_object['find_data'] = $find;
                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            else{
                $return_object['errors'][] = "Accounts category not found";
            }
            $common->connection = $original_connection;

            return $return_object;
        }
        function bill_invoice_return_total_calculation($sale_return_data){
            $result = false;
            if ($sale_return_data){
                $document_row_id = $sale_return_data[':document_row_id_of'];
                // get document information for this return sale invoice
                $document_sql = "where id=:document_row_id";
                $document_sql_data = array(
                    ":document_row_id" => $document_row_id
                );

                $document_info = $this->common->retriever("documents","*",$document_sql,$document_sql_data);
                if ($document_info){
                    $document_type = $document_info['type'];
                    $document_type_option = $document_info['type_option'];
                    /// first ensure validation information
                    $document_id = $document_info['document_id'];
                    $cash_sale_info = $this->invoice_bill_info($document_id,false);
                    $receiver_id = $cash_sale_info['receiver_id'];
                    $document_items = $cash_sale_info['items'];
                    $items =$sale_return_data['items'];
                    $root_document_total_paid = $cash_sale_info['total_paid_amount'];
                    $i = 1;
                    /// check all item quantity less than or equal sale quantity
                    foreach ($items as $item){
                        $item_id = $item[":item_id"];
                        $return_quantity = $item[":quantity"];
                        $return_rate = $item[":rate"];
                        $filter_keys = array(
                            "item_id" => $item_id
                        );
                        $item_in_document = $this->common->filter_in_array($document_items,$filter_keys,false);

                        if ($item_in_document){
                            $before_quantity = $item_in_document['quantity'];
                            $before_rate = $item_in_document['rate'];
                            $unit_name = $item_in_document['unit_name'];

                            /// check too much quantity over the sale
                            if ($return_quantity > $before_quantity){

                                throw new Exception($i." no. item quantity less than $before_quantity $unit_name");

                            }
                            /// check rate as sale
                            ///
                            if ($return_rate != $before_rate){

                                throw new Exception($i." item rate is must be as before rate:$before_rate , return rate: $return_rate");
                            }

                        }else{
                            throw new Exception($i." Item info empty");
                        }
                        $i++;
                    }
                    $document_net_payable_amount = $cash_sale_info['net_payable_amount'];
                    $document_total_return_amount = $cash_sale_info['total_return_amount'];
                    $total_document_quantity = 0;
                    foreach ($document_items as $item){
                        $total_document_quantity += $item['quantity'];
                    }
                    $average_item_rate_of_document = $document_net_payable_amount / $total_document_quantity;

                    /// now calculation
                    $policy_reduce = $sale_return_data[':policy_reduce'];
                    $grand_total = 0;
                    $total_policy_reduce = 0;
                    $net_payable_amount = 0;
                    $total_fine = 0;
                    $total_return_item = 0;
                    $round_amount = 0;
                    foreach ($items as $item){
                        $quantity = $item[':quantity'];
                        $rate = $item[':rate'];
                        $line_total = $this->common->amount($quantity * $rate);
                        $grand_total += $line_total;
                        $total_return_item += $quantity;

                    }
                    $total_policy_reduce = $this->common->amount(($grand_total*$policy_reduce)/100);
                    $net_payable_amount = $grand_total - $total_policy_reduce;
                    $round_info = $this->common->round($net_payable_amount);
                    $net_payable_amount = $round_info['amount'];
                    $round_amount = $round_info['round_amount'];
                    $average_item_rate_of_return = $net_payable_amount / $total_return_item;

                    $total_rate_of_sale = $total_return_item * $average_item_rate_of_document;
                    $total_rate_of_return = $total_return_item * $average_item_rate_of_return;
                    $total_fine = $total_rate_of_sale - $total_rate_of_return;
                    $total_info = array(
                        "grand_total" => $grand_total,
                        "round_amount" => $round_amount,
                        "total_policy_reduce" => $total_policy_reduce,
                        "net_payable_amount" => $net_payable_amount,
                        "total_fine" => $total_fine,
                        "receiver_id" => $receiver_id,
                        "document_type" => $document_type,
                        "document_type_option" => $document_type_option,
                        "paid_amount_of_root" => $root_document_total_paid,
                        "net_payable_amount_of_root" => $document_net_payable_amount,
                        "total_return_amount_of_root" => $document_total_return_amount,
                        "total_cancel_amount_of_root" => $cash_sale_info['total_cancel_amount'],
                    );
                    $result = $total_info;
                }
                else{
                    throw new Exception("Document info not found");
                }

            }
            else{
                throw new Exception("Data empty");
            }
            return $result;
        }

        function item_units($item_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where item_id=:item_id";
                $sql_data = array(
                    ":item_id" => $item_id
                );
                $columns = '*';
                $territories = $this->common->retriever("item_units",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $territories;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            return $return_object;


        }

        function branches($columns="*",$connection_object=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where active != :active";
                $sql_data = array(
                    ":active" => 2
                );

                $logged_user_type = $this->common->logged_user_type();
                if ($logged_user_type and $logged_user_type != "system_designer"){
                    $user_id = $this->common->logged_user_id();
                    ///get permission branches
                    $permission_sql = "where user_id=:user_id and type=:type and type_option=:type_option and active=:active";
                    $permission_sql_data = array(
                        ":user_id" => $user_id,
                        ":type" => "permission_branch",
                        ":type_option" => "admin",
                        ":active" => 1
                    );
                    $permission_branches = $this->common->retriever("accesses","value",$permission_sql,$permission_sql_data,true);
                    $branch_ids = array();
                    foreach ($permission_branches as $branch){
                        $branch_ids[] = $branch['value'];
                    }
                    $join_branch_ids = $this->common->sql_in_maker($branch_ids);
                    $sql .= " and branch_id in($join_branch_ids) ";
                }

                $branches = $this->common->retriever("branches",$columns,$sql,$sql_data,true,$connection_object);
                $return_object['find_data'] = $branches;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function unit_info($unit_id){
            $sql = " where id = :id ";
            $data = array(
                ":id" => $unit_id,
            );
            $columns = "*";
            $unit_info = $this->common->retriever("item_units",$columns,$sql,$data);
            if ($unit_info){
                return $unit_info;
            }
            return array();
        }

        function get_customer_by_controller($controller_id){
            $sql = " where controller_id = :id ";
            $data = array(
                ":id" => $controller_id,
            );
            $columns = "*";
            $customer_info = $this->common->retriever("customer_vendors",$columns,$sql,$data);
            if ($customer_info){
                return $customer_info;
            }
            return array();
        }

        function get_customer_id_by_controller_id($controller_id){
            $result = "";
            $sql = " where controller_id = :id ";
            $data = array(
                ":id" => $controller_id,
            );
            $columns = "user_id";
            $customer_info = $this->common->retriever("customer_vendors",$columns,$sql,$data);
            if ($customer_info){
                $result = $customer_info['user_id'];
            }
            return $result;
        }

        function branch_info($branch_id,$member_id = false){
            $sql = "left join tags as country_info on country_info.id=branches.country 
              left join controllers on controllers.user_id = branches.incharge_person 
              where branches.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and branches.member_id = :member_id";
                $data[':member_id'] = $branch_id;
            }
            else{
                $sql .= " and branches.branch_id = :branch_id";
                $data[':branch_id'] = $branch_id;
            }
            $columns = "branches.*,controllers.name as incharge_person_name,
            country_info.tag as country_name";
            $branch_info = $this->common->retriever("branches",$columns,$sql,$data);
            if ($branch_info){
                $service_times = $this->common->retriever("branch_service_times","*","where branch_id = :branch_id and user_id = :user_id and active != :delete",array(
                    ":branch_id" => $branch_info['branch_id'],
                    ":user_id" => $this->common->logged_user_id(),
                    ":delete" => 2
                ),true);
                foreach ($service_times as $index => $time_info){
                    $service_times[$index]['start_time'] = $this->common->next_time(0,0,0,"h:i A",$time_info['start_time']);
                    $service_times[$index]['end_time'] = $this->common->next_time(0,0,0,"h:i A",$time_info['end_time']);
                }
                $branch_info['service_times'] = $service_times;
                return $branch_info;
            }
            return array();
        }
        function store_info($branch_id,$member_id = false){
            $sql = "left join tags as country_info on country_info.id=branches.country 
              left join controllers on controllers.user_id = branches.incharge_person 
              where branches.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and branches.member_id = :member_id";
                $data[':member_id'] = $branch_id;
            }
            else{
                $sql .= " and branches.branch_id = :branch_id";
                $data[':branch_id'] = $branch_id;
            }
            $columns = "branches.*,controllers.name as incharge_person_name,
            country_info.tag as country_name";
            $branch_info = $this->common->retriever("branches",$columns,$sql,$data);
            if ($branch_info){
                return $branch_info;
            }
            return array();
        }
        function store_info_by_branch_item_id($branch_item_id){
            $sql = "left join tags as country_info on country_info.id=branches.country 
              left join controllers on controllers.user_id = branches.incharge_person 
              left join branch_items on branch_items.branch_id = branches.branch_id 
              where branch_items.branch_item_id = :branch_item_id";
            $data = array(
                ":branch_item_id" => $branch_item_id,
            );

            $columns = "branches.*,controllers.name as incharge_person_name,
            country_info.tag as country_name";
            $branch_info = $this->common->retriever("branches",$columns,$sql,$data);
            if ($branch_info){
                return $branch_info;
            }
            return array();
        }

        function store_info_by_branch_item_code($branch_item_code){
            $sql = "left join tags as country_info on country_info.id=branches.country 
              left join controllers on controllers.user_id = branches.incharge_person 
              left join branch_items on branch_items.branch_id = branches.branch_id 
              where branch_items.code = :branch_item_code";
            $data = array(
                ":branch_item_code" => $branch_item_code,
            );

            $columns = "branches.*,controllers.name as incharge_person_name,
            country_info.tag as country_name";
            $branch_info = $this->common->retriever("branches",$columns,$sql,$data);
            if ($branch_info){
                return $branch_info;
            }
            return array();
        }



        function show_room_info($show_room_id,$member_id = false){
            $sql = "left join tags as country_info on country_info.id=show_rooms.country 
              left join controllers on controllers.user_id = show_rooms.incharge_person 
              where show_rooms.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and show_rooms.member_id = :member_id";
                $data[':member_id'] = $show_room_id;
            }
            else{
                $sql .= " and show_rooms.show_room_id = :show_room_id";
                $data[':show_room_id'] = $show_room_id;
            }
            $columns = "show_rooms.*,controllers.name as incharge_person_name,
            country_info.tag as country_name";
            $show_room_info = $this->common->retriever("show_rooms",$columns,$sql,$data);
            if ($show_room_info){
                $persons_sql = "left join controllers on controllers.user_id = show_room_users.user_id 
                left join tags on tags.id = controllers.designation 
                where show_room_users.show_room_id = :show_room_id";
                $before_persons = $this->common->retriever("show_room_users","show_room_users.*,controllers.name,tags.tag as designation",$persons_sql,array(
                    ":show_room_id" => $show_room_info['show_room_id']
                ),true);
                $show_room_info['sales_persons'] = $before_persons;

                return $show_room_info;
            }
            return array();
        }
        
        function first_branch_info(){
            $sql = "where branches.active != :active";
            $data = array(
                ":active" => 2,
            );
            $columns = "*";
            $branch_info = $this->common->retriever("branches",$columns,$sql,$data);
            if ($branch_info){
                return $branch_info;
            }
            return array();
        }
        function first_ware_house_info(){
            $sql = "where customer_vendors.active != :active and customer_vendors.ware_house_type != :empty";
            $data = array(
                ":active" => 2,
                ":empty" => "",
            );
            $columns = "*";
            $ware_house_info = $this->common->retriever("customer_vendors",$columns,$sql,$data);
            if ($ware_house_info){
                return $ware_house_info;
            }
            return array();
        }

        function return_ware_house_info(){
            $sql = "left join tags on tags.id = customer_vendors.ware_house_type
            where customer_vendors.active != :active and customer_vendors.ware_house_type != :empty and 
            tags.tag = :ware_house_type";
            $data = array(
                ":active" => 2,
                ":empty" => "",
                ":ware_house_type" => "return warehouse",
            );
            $columns = "customer_vendors.*";
            $ware_house_info = $this->common->retriever("customer_vendors",$columns,$sql,$data);
            if ($ware_house_info){
                return $ware_house_info;
            }
            return array();
        }






        function transport_info($transport_id,$member_id = false){
            $sql = " 
              where transports.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and member_id = :member_id";
                $data[':member_id'] = $transport_id;
            }
            else{
                $sql .= " and transport_id = :transport_id";
                $data[':transport_id'] = $transport_id;
            }
            $columns = "transports.*";
            $transport_info = $this->common->retriever("transports",$columns,$sql,$data);
            if ($transport_info){
                return $transport_info;
            }
            return array();
        }
        function dynamic_report_template_info($template_id){
            $template_sql = "where id = :template_id";
            $template_sql_data = array(
                ":template_id" => $template_id
            );
            $template_sql_columns = "*";
            $template_info = $this->common->retriever("dynamic_report_templates",$template_sql_columns,$template_sql,$template_sql_data);
            if ($template_info) {
                $template_model = $template_info['template'];
                $template_model = json_decode($template_model, true);
                $template_info['template'] = $template_model;
                return $template_info;
            }
            return array();
        }

        function special_item_info($item_id,$member_id = false){
            $sql = " 
              where special_items.id > :id ";
            $data = array(
                ":id" => 0,
            );
            if ($member_id){
                $sql .= " and member_id = :member_id";
                $data[':member_id'] = $item_id;
            }
            else{
                $sql .= " and item_id = :item_id";
                $data[':item_id'] = $item_id;
            }
            $columns = "special_items.*";
            $special_item_info = $this->common->retriever("special_items",$columns,$sql,$data);
            if ($special_item_info){
                $special_item_id = $special_item_info['item_id'];
                $specifications_sql = "left join items on  items.item_id = item_specifications.item_id 
                where item_specifications.special_item_id = :special_item_id and 
                item_specifications.active != :active";
                $specifications_sql_data = array(
                    ":special_item_id" => $special_item_id,
                    ":active" => 2
                );
                $specifications_sql_columns = "item_specifications.*,items.name as item_name";
                $specifications = $this->common->retriever("item_specifications",$specifications_sql_columns,$specifications_sql,$specifications_sql_data,true);
                $special_item_info['specifications'] = $specifications;
                return $special_item_info;
            }
            return array();
        }
        function courier_pricing_rule_info($id){
            $sql = " 
              where courier_pricing_rules.id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "courier_pricing_rules.*";
            $courier_pricing_rule_info = $this->common->retriever("courier_pricing_rules",$columns,$sql,$data);
            if ($courier_pricing_rule_info){
                $courier_pricing_rule_id = $courier_pricing_rule_info['id'];
                $specifications_sql = "
                where courier_pricing_rule_items.rule_id = :rule_id and 
                courier_pricing_rule_items.active != :active order by courier_pricing_rule_items.unit asc";
                $specifications_sql_data = array(
                    ":rule_id" => $courier_pricing_rule_id,
                    ":active" => 2
                );
                $specifications_sql_columns = "courier_pricing_rule_items.*";
                $specifications = $this->common->retriever("courier_pricing_rule_items",$specifications_sql_columns,$specifications_sql,$specifications_sql_data,true);
                $courier_pricing_rule_info['rule_items'] = $specifications;
                return $courier_pricing_rule_info;
            }
            return array();
        }
        function courier_info($id){
            $sql = " 
              where couriers.id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "couriers.*";
            $courier_pricing_rule_info = $this->common->retriever("couriers",$columns,$sql,$data);
            if ($courier_pricing_rule_info){
                $courier_pricing_rule_id = $courier_pricing_rule_info['id'];
                $specifications_sql = "left join tags on tags.id = courier_areas.area 
                left join courier_pricing_rules on courier_pricing_rules.id = courier_areas.rule 
                where courier_areas.courier_id = :courier_id and 
                courier_areas.active != :active";
                $specifications_sql_data = array(
                    ":courier_id" => $courier_pricing_rule_id,
                    ":active" => 2
                );
                $specifications_sql_columns = "courier_areas.*,tags.tag as area_name,courier_pricing_rules.name as rule_name";
                $specifications = $this->common->retriever("courier_areas",$specifications_sql_columns,$specifications_sql,$specifications_sql_data,true);
                $courier_pricing_rule_info['areas'] = $specifications;
                return $courier_pricing_rule_info;
            }
            return array();
        }

        function slider_info($id){
            $sql = " 
              where sliders.id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "sliders.*";
            $slider_info = $this->common->retriever("sliders",$columns,$sql,$data);
            if ($slider_info){
                $slider_info['location_name'] = $this->common->readable_text($slider_info['location']);
                $slider_id = $slider_info['id'];
                //// support images
                $sql = " where slider_id = :support_id order by priority asc";
                $sql_data = array(
                    ":support_id" => $slider_id,
                );
                $sql_columns = "slider_images.*";
                $image_data = $this->common->retriever("slider_images",$sql_columns,$sql,$sql_data,true);
                $slider_info['images'] = $image_data;

                return $slider_info;
            }
            return array();
        }
        function get_slider($type){
            $sql = " 
              where sliders.location = :location and active = :active ";
            $data = array(
                ":location" => $type,
                ":active" => 1,
            );

            $columns = "sliders.*";
            $slider_info = $this->common->retriever("sliders",$columns,$sql,$data);
            if ($slider_info){
                $slider_info['location_name'] = $this->common->readable_text($slider_info['location']);
                $slider_id = $slider_info['id'];
                //// support images
                $sql = " where slider_id = :support_id order by priority asc";
                $sql_data = array(
                    ":support_id" => $slider_id,
                );
                $sql_columns = "slider_images.*";
                $image_data = $this->common->retriever("slider_images",$sql_columns,$sql,$sql_data,true);
                $slider_info['images'] = $image_data;

                return $slider_info;
            }
            return array();
        }


        function product_section_info($id,$all_data=false){
            $sql = "
              where product_sections.id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "product_sections.*";
            $section_info = $this->common->retriever("product_sections",$columns,$sql,$data);
            if ($section_info){
                $section_info['layout_type_name'] = $this->common->readable_text($section_info['layout_type']);
                if ($all_data){
                    $section_ids = array($section_info['id']);

                    $join_rule_ids = $this->common->sql_in_maker($section_ids);
                    $section_blocks_sql = "left join controllers on controllers.user_id = product_section_blocks.description 
                    where product_section_blocks.section_id in($join_rule_ids) and 
                    product_section_blocks.active = :active order by product_section_blocks.priority asc";
                    $section_blocks_sql_data = array(
                        ":active" => 1
                    );
                    $section_blocks_sql_columns = "product_section_blocks.*,
                    controllers.name as item_name,
                    controllers.image as item_image
                     
                    ";
                    $section_blocks = $this->common->retriever("product_section_blocks",$section_blocks_sql_columns,$section_blocks_sql,$section_blocks_sql_data,true);
                    $section_info['blocks'] = $section_blocks;
                }

                return $section_info;
            }
            return array();
        }
        function simple_item_info($id){
            $sql = "left join tags on tags.id = items.brand 
              where items.item_id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "items.*,tags.tag as brand_name";
            $section_info = $this->common->retriever("items",$columns,$sql,$data);
            if ($section_info){
                return $section_info;
            }
            return array();
        }


        function product_section_block_info($id){
            $sql = "left join controllers on controllers.user_id = product_section_blocks.description 
            left join branches on branches.branch_id = product_section_blocks.additional 
            left join product_sections on product_sections.id = product_section_blocks.section_id 
              where product_section_blocks.id = :id ";
            $data = array(
                ":id" => $id,
            );

            $columns = "product_section_blocks.*,controllers.image as item_image,controllers.name as item_name,branches.name as branch_name,
            product_sections.block_per_line,controllers.member_id";
            $section_info = $this->common->retriever("product_section_blocks",$columns,$sql,$data);
            if ($section_info){
                $section_info['block_type_name'] = $this->common->readable_text($section_info['block_type']);
                return $section_info;
            }
            return array();
        }


        

        function courier_pricing_rules(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $sql = " 
              where courier_pricing_rules.active != :delete ";
            $data = array(
                ":delete" => 2,
            );

            $columns = "courier_pricing_rules.*";
            $courier_pricing_rule_info = $this->common->retriever("courier_pricing_rules",$columns,$sql,$data,true);
            if ($courier_pricing_rule_info){
                $rule_ids = array();
                foreach ($courier_pricing_rule_info as $rule){
                    $rule_ids[] = $rule['id'];
                }
                $join_rule_ids = $this->common->sql_in_maker($rule_ids);
                $specifications_sql = "
                where courier_pricing_rule_items.rule_id in($join_rule_ids) and 
                courier_pricing_rule_items.active != :active order by courier_pricing_rule_items.unit asc";
                $specifications_sql_data = array(
                    ":active" => 2
                );
                $specifications_sql_columns = "courier_pricing_rule_items.*";
                $specifications = $this->common->retriever("courier_pricing_rule_items",$specifications_sql_columns,$specifications_sql,$specifications_sql_data,true);

                foreach ($courier_pricing_rule_info as $index => $rule){
                    $filter = $this->common->filter_in_array($specifications,array(
                        "rule_id" => $rule['id']
                    ));
                    $courier_pricing_rule_info[$index]['rule_items'] = $filter;
                }
                $return_object['find_data'] = $courier_pricing_rule_info;
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function check_flash_sale($start_time,$end_time){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $sql = " 
              where product_section_blocks.active != :delete and product_section_blocks.start_time = :start_time and product_section_blocks.end_time = :end_time and 
              product_section_blocks.end_time > :current_time";
            $data = array(
                ":delete" => 2,
                ":start_time" => $start_time,
                ":end_time" => $end_time,
                ":current_time" => $this->common->custom_time(),
            );

            $columns = "product_section_blocks.id";
            $available = $this->common->retriever("product_section_blocks",$columns,$sql,$data);
            if ($available){
                $return_object['status'] = 1;
            }
            return $return_object;
        }



        function product_sections($all_data=true){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $sql = " 
              where product_sections.active = :active order by priority asc";
            $data = array(
                ":active" => 1,
            );

            $columns = "product_sections.*";
            $product_sections = $this->common->retriever("product_sections",$columns,$sql,$data,true);
            if ($product_sections){
                if ($all_data){
                    $section_ids = array();
                    foreach ($product_sections as $rule){
                        $section_ids[] = $rule['id'];
                    }
                    $join_rule_ids = $this->common->sql_in_maker($section_ids);
                    $section_blocks_sql = "left join controllers on controllers.user_id = product_section_blocks.description 
                    where product_section_blocks.section_id in($join_rule_ids) and 
                    product_section_blocks.active = :active and (product_section_blocks.end_time = :empty_time or product_section_blocks.end_time > :current_time) 
                    order by product_section_blocks.priority asc";
                    $section_blocks_sql_data = array(
                        ":active" => 1,
                        ":empty_time" => "0000-00-00",
                        ":current_time" => $this->common->custom_time()
                    );
                    $section_blocks_sql_columns = "product_section_blocks.*,controllers.member_id,
                    controllers.name as item_name,
                    controllers.image as item_image,
                    controllers.active as item_active_status
                     
                    ";
                    $section_blocks = $this->common->retriever("product_section_blocks",$section_blocks_sql_columns,$section_blocks_sql,$section_blocks_sql_data,true);

                    foreach ($product_sections as $index => $rule){
                        $filter = $this->common->filter_in_array($section_blocks,array(
                            "section_id" => $rule['id']
                        ));
                        $available_blocks = array();
                        foreach ($filter as $block){
                            if ($block['block_type'] == "item"){
                                if ($block['item_active_status'] == 1){
                                    $available_blocks[] = $block;
                                }
                            }
                            else{
                                $available_blocks[] = $block;
                            }
                        }
                        $product_sections[$index]['blocks'] = $available_blocks;
                        $product_sections[$index]['block_per_line_sm'] = round($rule['block_per_line'] / 2);
                    }
                }

                $return_object['find_data'] = $product_sections;
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function couriers(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $sql = " 
              where couriers.active = :active ";
            $data = array(
                ":active" => 1,
            );

            $columns = "couriers.*";
            $courier = $this->common->retriever("couriers",$columns,$sql,$data,true);
            if ($courier){
                $courier_ids = array();
                foreach ($courier as $rule){
                    $courier_ids[] = $rule['id'];
                }
                $join_courier_ids = $this->common->sql_in_maker($courier_ids);
                $courier_areas_sql = "left join tags on tags.id = courier_areas.area 
                where courier_areas.courier_id in($join_courier_ids) and 
                courier_areas.active != :active";
                $courier_areas_sql_data = array(
                    ":active" => 2
                );
                $courier_areas_sql_columns = "courier_areas.*,tags.tag as area_name";
                $courier_areas = $this->common->retriever("courier_areas",$courier_areas_sql_columns,$courier_areas_sql,$courier_areas_sql_data,true);

                foreach ($courier as $index => $rule){
                    $filter = $this->common->filter_in_array($courier_areas,array(
                        "courier_id" => $rule['id']
                    ));
                    $courier[$index]['areas'] = $filter;
                }
                $return_object['find_data'] = $courier;
                $return_object['status'] = 1;
            }
            return $return_object;
        }





        function user_wise_item($user_id,$item_id,$document_type){
            $sql = "where type=:type and type_option=:type_option and source=:source ";
            $user_wise_type = "invoice_user_wise_item";
            if ($document_type == "bill"){
                $user_wise_type = "bill_user_wise_item";
            }
            $data = array(
                ":type" => $user_wise_type,
                ":type_option" => $item_id,
                ":source" => $user_id,
            );
            $columns = "*";
            $update_info = $this->common->retriever("last_updates",$columns,$sql,$data);
            if ($update_info){
                $item_id = $update_info['type_option'];
                $json_object = json_decode($update_info['value'],true);
                $data_object = array(
                    "user_id" => $user_id,
                    "item_id" => $item_id,
                    "item_info" => $json_object
                );
                $update_info = $data_object;
                return $update_info;

            }
            return array();
        }
        function user_search($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql = "
            where customer_vendors.active = :active and 
                (
                customer_vendors.member_id like :member_keyword or 
                customer_vendors.name like :name_keyword or 
                customer_vendors.company_name like :company_keyword or 
                customer_vendors.mobile like :mobile_keyword 
                ) 
                limit 100  ";
            $sql_data = array(
                ":active" => 1,
                ":member_keyword" => "%".$keyword."%",
                ":name_keyword" => "%".$keyword."%",
                ":company_keyword" => "%".$keyword."%",
                ":mobile_keyword" => "%".$keyword."%",
            );
            $columns = "customer_vendors.*";
            $users = $this->common->retriever("customer_vendors",$columns,$sql,$sql_data,true);
            foreach ($users as $index => $user){
                $user_type = $this->common->id_type_name($user['user_id']);
                $users[$index]['user_type'] = $this->common->readable_text($user_type);
            }
            $return_object['find_data'] = $users;
            return $return_object;
        }

        function estimate_customer_vendors($user_type,$keyword,$limit=0){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                if ($user_type == "customer" or $user_type == "vendor"  or $user_type == "ware_house"){
                    $id_type = $this->common->id_type($user_type);
                    $branch_id = $this->common->logged_branch_id();
                    $sql = " left join global_patients on global_patients.receiver_id = customer_vendors.user_id 
                     where customer_vendors.active = :active and 
                    (
                    customer_vendors.name like :name_keyword or 
                    customer_vendors.mobile like :mobile_keyword or 
                    customer_vendors.birth_date like :birth_date_keyword 
                    ) ";


                    $sql_data = array(
                        ":active" => 1,
                        ":name_keyword" => "%".$keyword."%",
                        ":mobile_keyword" => "%".$keyword."%",
                        ":birth_date_keyword" => "%".$keyword."%",
                    );
                    if ($user_type != "ware_house"){
                        $sql .= " and customer_vendors.user_id like :user_id ";
                        $sql_data[':user_id'] = $id_type."%";
                    }
                    else{
                        $sql .= " and customer_vendors.ware_house_type != :empty ";
                        $sql_data[':empty'] = "";
                    }


                    if ($this->common->logged_user_type() == "seller"){
                        $sql .= " and (customer_vendors.branch_id = :branch_id or global_patients.doctor_id = :doctor_id) ";
                        $sql_data[':branch_id'] = $this->common->logged_branch_id();
                        $sql_data[':doctor_id'] = $this->common->logged_user_id();
                    }

                    if (isset($_REQUEST['user_id'])){
                        $sql .= " and customer_vendors.user_id = :user_id ";
                        $sql_data[':user_id'] = $_REQUEST['user_id'];
                    }

                    if (!$limit){
                        $sql .= " limit 100 ";
                    }
                    else{
                        $sql .= " limit $limit ";
                    }


                    $columns = "customer_vendors.*";
                    $customer_vendors = $this->common->retriever("customer_vendors",$columns,$sql,$sql_data,true);
                    $i = 0;
                    foreach($customer_vendors as $user){
                        $user_id = $user['user_id'];
                        $id_type = $this->common->id_type_name($user_id);
                        $customer_vendors[$i]["user_type"] = $id_type;
                        $customer_vendors[$i]['age'] = $user['birth_date'];
                        $customer_vendors[$i]['gender'] = $this->common->readable_text($user['gender']);

                        $i++;
                    }
                    $return_object['find_data'] = $customer_vendors;
                }
                else{
                    $id_type = $this->common->id_type($user_type);
                    $branch_id = $this->common->logged_branch_id();
                    $sql = " '  
                     where controllers.active = :active and 
                    (
                    controllers.member_id like :member_keyword or 
                    controllers.name like :name_keyword or 
                    controllers.mobile like :mobile_keyword 
                    ) and 
                    last_updates.id is null and 
                    controllers.user_id like :user_id limit 100";
                    $sql_data = array(
                        ":active" => 1,
                        ":member_keyword" => "%".$keyword."%",
                        ":name_keyword" => "%".$keyword."%",
                        ":mobile_keyword" => "%".$keyword."%",
                        ":user_id" => $id_type."%",
                    );
                    $columns = "controllers.*";
                    $controllers = $this->common->retriever("controllers",$columns,$sql,$sql_data,true);
                    $i = 0;
                    foreach($controllers as $user){
                        $user_id = $user['user_id'];
                        $id_type = $this->common->id_type_name($user_id);
                        $controllers[$i]["user_type"] = $id_type;
                        $i++;
                    }
                    $return_object['find_data'] = $controllers;
                }
                
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function customer_by_controller($controller_id){
            $sql = " left join tags on tags.id = customer_vendors.area 
            left join controllers on controllers.user_id = customer_vendors.sales_person 
            left join tags as ware_house_info on ware_house_info.id = customer_vendors.ware_house_type 
             where customer_vendors.controller_id = :controller_id  
            ";

            $sql_data = array(
                ":controller_id" => $controller_id,
            );

            $columns = "customer_vendors.*,customer_vendors.ware_house_type as ware_house_type_id,tags.tag as area_name,ware_house_info.tag as ware_house_type,
                controllers.name as sales_person_name";
            $customer = $this->common->retriever("customer_vendors",$columns,$sql,$sql_data);
            if ($customer){
                return $customer;
            }
            return array();


        }

        function estimate_sub_domains($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                
                $sql = " left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
                     where customer_vendors.active != :active and 
                    (
                    sub_domains.domain like :domain_keyword or 
                    sub_domains.sub_domain like :name_keyword or 
                    customer_vendors.company_name like :company_keyword 
                    ) limit 100";
                $sql_data = array(
                    ":active" => 2,
                    ":domain_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                    ":company_keyword" => "%".$keyword."%",
                );
                $columns = "sub_domains.*,customer_vendors.company_name";
                $sub_domains = $this->common->retriever("sub_domains",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $sub_domains;

                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function estimate_admins($keyword,$user_id=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{

                $admin_digit = $this->common->id_type("admin");
                $sql = " left join tags on tags.id = controllers.designation 
                     where controllers.active != :active and controllers.user_id like :user_id and 
                    (
                    controllers.name like :name_keyword or 
                    tags.tag like :designation_keyword or 
                    controllers.member_id like :member_id_keyword or
                    controllers.mobile like :mobile_keyword 
                    )";

                $sql_data = array(
                    ":active" => 2,
                    ":designation_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                    ":member_id_keyword" => "%".$keyword."%",
                    ":mobile_keyword" => "%".$keyword."%",
                    ":user_id" => $admin_digit."%",
                );

                if ($user_id){
                    $join_user_ids = $this->common->sql_in_maker(explode(",",$user_id));
                    $sql .= " and controllers.user_id in($join_user_ids) ";
                }
                $sql .= " limit 100";
                $columns = "controllers.*,tags.tag as designation";
                $controllers = $this->common->retriever("controllers",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $controllers;

                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function estimate_show_room_admins($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $assigned_users_sql = "left join show_rooms on show_rooms.show_room_id = show_room_users.show_room_id 
                where show_rooms.active != :delete";
                $assigned_users = $this->common->retriever("show_room_users","show_room_users.*",$assigned_users_sql,array(
                    ":delete" => 2
                ),true);

                $before_ids = array();
                foreach ($assigned_users as $user){
                    $before_ids[] = $user['user_id'];
                }
                $join_before_ids = $this->common->sql_in_maker($before_ids);

                $admin_digit = $this->common->id_type("admin");
                $not_in_query = "";
                if ($before_ids){
                    $not_in_query = " controllers.user_id not in($join_before_ids) and ";
                }

                $sql = " left join tags on tags.id = controllers.designation 
                     where $not_in_query controllers.active != :active and controllers.user_id like :user_id and 
                    (
                    controllers.name like :name_keyword or 
                    tags.tag like :designation_keyword or 
                    controllers.member_id like :member_id_keyword or
                    controllers.mobile like :mobile_keyword 
                    ) limit 100";
                $sql_data = array(
                    ":active" => 2,
                    ":designation_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                    ":member_id_keyword" => "%".$keyword."%",
                    ":mobile_keyword" => "%".$keyword."%",
                    ":user_id" => $admin_digit."%",
                );
                $columns = "controllers.*,tags.tag as designation";
                $controllers = $this->common->retriever("controllers",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $controllers;

                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function password_checker(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $password = "";
            if (isset($_REQUEST['password'])){
                $password = $_REQUEST['password'];
            }

            $reason = "";
            if (isset($_REQUEST['reason'])){
                $reason = $_REQUEST['reason'];
            }
            if (!$reason){
                $return_object['messages'][] = "Reason required";
                return $return_object;
            }

            if ($password){
                $logged_user = $this->simple_controller_info($this->common->logged_user_id());
                if ($logged_user){
                    $md5_password = md5($password);
                    $logged_password = $logged_user['password'];
                    if ($md5_password == $logged_password){
                        $return_object['status'] = 1;
                    }
                    else{
                        $return_object['messages'][] = "Wrong password";
                    }
                }
                else{
                    $return_object['errors'][] = "Logged user info not found";
                }
            }
            else{
                $return_object['messages'][] = "Password required";
            }

            return $return_object;
        }

        function estimate_branch_items($keyword,$item_ids = array(),$limit = 0){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['keyword'])){
                $keyword = $_REQUEST['keyword'];
            }
            $return_object['keyword'] = $keyword;


            try{
                $with_item_ids = "";
                if ($item_ids){
                    if (gettype($item_ids) != 'array'){
                        $item_ids = explode(",",$item_ids);
                    }
                }

                if ($item_ids){
                    $item_ids_for_join = array();
                    foreach ($item_ids as $item_id){
                        $item_ids_for_join[] = "'".$item_id."'";
                    }
                    $join_item_ids = join(",",$item_ids_for_join);
                    $with_item_ids = " and branch_items.item_id in ($join_item_ids) ";
                }
                $stock_check_sql = "";
                if (isset($_REQUEST['document_type'])){
                    if ($_REQUEST['document_type_option'] == "transfer_bill"){
                        $stock_check_sql = " and branch_items.stock > :greater_than ";
                    }
                }

                $branch_id = $this->common->logged_branch_id();
//                $for_keyword = "items.for_sale";
//                if (isset($_REQUEST['document_type'])){
//                    if ($_REQUEST['document_type'] == "bill"){
//                        $for_keyword = "items.for_purchase";
//                    }
//                }
//                $for_sale_bill = " and $for_keyword = :for_keyword ";
                $sql = " left join items on items.item_id = branch_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join tags as group_info on group_info.id = items.group_id 
                left join categories as category_info on category_info.id = items.category  
                
                 where branch_items.active = :active and branch_items.branch_id = :branch_id and 
                 items.active = :item_active $stock_check_sql and 
                (
                items.code like :item_code_keyword or 
                items.name like :name_keyword or 
                group_info.tag like :group_keyword or 
                brand_info.tag like :brand_keyword or 
                items.alternate_name like :alternate_name_keyword or 
                items.bangla_item_name like :bangla_item_name_keyword or 
                items.model_number like :model_number_keyword or 
                category_info.name like :category_keyword or 
                items.barcode like :bar_code_keyword 
                ) $with_item_ids 
                ";
                if($limit){
                    $sql .= " limit $limit ";
                }
                else{
                    $sql .= " limit 100 ";
                }
                $sql_data = array(
                    ":active" => 1,
                    ":item_active" => 1,
                    ":item_code_keyword" => "%".$keyword."%",
                    ":group_keyword" => "%".$keyword."%",
                    ":brand_keyword" => "%".$keyword."%",
                    ":alternate_name_keyword" => "%".$keyword."%",
                    ":model_number_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                    ":bar_code_keyword" => "%".$keyword."%",
                    ":bangla_item_name_keyword" => "%".$keyword."%",
                    ":category_keyword" => "%".$keyword."%",
                    ":branch_id" => $branch_id,
//                    ":for_keyword" => 1,
                );
                if (isset($_REQUEST['document_type'])){
                    if ($_REQUEST['document_type_option'] == "transfer_bill"){
                        $sql_data[":greater_than"] = 0;
                    }
                }

                $columns = "items.name,branch_items.stock,items.default_unit_id,branch_items.average_rate,
                group_info.tag as group_name,brand_info.tag as brand_name,items.model_number,items.code as item_code,
                items.alternate_name,items.item_id,items.category,items.selling_price,items.purchase_price,items.offer_price,
                items.vat_type,items.vat_amount,items.sale_labor_cost_type,items.sale_labor_cost_amount,items.purchase_labor_cost_type,
                items.purchase_labor_cost_amount,items.sale_commission_type,items.sale_commission_amount,items.purchase_commission_type,
                items.purchase_commission_amount,items.tax_account_id,items.bangla_item_name,category_info.name as category_name,
                items.weight_per_unit";
                $items = $this->common->retriever("branch_items",$columns,$sql,$sql_data,true);
                $user_wise_data = array();
                if ($items){
                    $items_ids = array();
                    foreach ($items as $item){
                        $item_id = $item['item_id'];
                        $items_ids[] = $item_id;

                    }
                    $join_item_ids = array();
                    foreach($items_ids as $item_id){
                        $join_item_ids[] = "'".$item_id."'";
                    }
                    $text_join_ids = join(",",$join_item_ids);
                    $unit_sql = "where item_id in($text_join_ids) and active != :active";
                    $unit_sql_data = array(
                        ":active" => 2
                    );
                    $unit_data = $this->common->retriever("item_units","*",$unit_sql,$unit_sql_data,true);
                    $b_i = 0;
                    foreach($items_ids as $item_id){
                        $filter_keys = array(
                            "item_id" => $item_id
                        );
                        $filter = $this->common->filter_in_array($unit_data,$filter_keys);
                        $items[$b_i]["units"] = $filter;
                        $b_i++;
                    }
                    if (isset($_REQUEST['document_type'])){
                        $user_id = $_REQUEST['user_id'];
                        $document_type = $_REQUEST['document_type'];
                        $user_wise_type = "invoice_user_wise_item";
                        if ($document_type == "bill"){
                            $user_wise_type = "bill_user_wise_item";
                        }
                        $user_wise_sql = "where type = :type and type_option in ($text_join_ids) and source=:source";
                        $user_wise_sql_data = array(
                            ":type" => $user_wise_type,
                            ":source" => $user_id
                        );
                        $user_wise_data = $this->common->retriever("last_updates","*",$user_wise_sql,$user_wise_sql_data,true);
                        if ($user_wise_data){
                            $u_i = 0;
                            foreach ($user_wise_data as $item){
                                $item_id = $item['type_option'];
                                $json_object = json_decode($item['value'],true);
                                $data_object = array(
                                    "user_id" => $user_id,
                                    "item_id" => $item_id,
                                    "item_info" => $json_object
                                );
                                $user_wise_data[$u_i] = $data_object;
                                $u_i++;
                            }

                        }
                    }

                }
                $return_object['user_wise_data'] = $user_wise_data;
                $return_object['find_data'] = $items;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function estimate_customer_vendor_items($keyword,$item_ids = array()){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_REQUEST['keyword'])){
                $keyword = $_REQUEST['keyword'];
            }
            $return_object['keyword'] = $keyword;

            try{
                $with_item_ids = "";
                if (gettype($item_ids) != 'array'){
                    $item_ids = explode(",",$item_ids);
                }
                if ($item_ids){
                    $item_ids_for_join = array();
                    foreach ($item_ids as $item_id){
                        $item_ids_for_join[] = "'".$item_id."'";
                    }
                    $join_item_ids = join(",",$item_ids_for_join);
                    $with_item_ids = " and customer_vendor_items.item_id in ($join_item_ids) ";
                }

                $stock_check_sql = " and customer_vendor_items.stock > :greater_than ";

                $branch_id = $this->common->logged_branch_id();
                $for_keyword = "items.for_sale";
                if (isset($_REQUEST['document_type'])){
                    if ($_REQUEST['document_type'] == "bill"){
                        $for_keyword = "items.for_purchase";
                    }
                }

                $for_sale_bill = " and $for_keyword = :for_keyword ";
                $sql = " left join items on items.item_id = customer_vendor_items.item_id 
                left join customer_vendors on customer_vendors.user_id = customer_vendor_items.user_id 
                 where customer_vendor_items.active = :active and 
                 items.active = :item_active and 
                 customer_vendors.active = :customer_vendor_active and customer_vendors.ware_house_type != :ware_house_type
                 $for_sale_bill $stock_check_sql and 
                (
                customer_vendors.name like :name_keyword 
                ) $with_item_ids 
                limit 100";
                $sql_data = array(
                    ":active" => 1,
                    ":ware_house_type" => "",
                    ":item_active" => 1,
                    ":customer_vendor_active" => 1,
                    ":name_keyword" => "%".$keyword."%",
                    ":for_keyword" => 1,
                );
                $sql_data[":greater_than"] = 0;

                $columns = "customer_vendor_items.*,items.default_unit_id,customer_vendors.name,
                customer_vendors.address_line_1,customer_vendors.address_line_2";
                $items = $this->common->retriever("customer_vendor_items",$columns,$sql,$sql_data,true);
                $user_wise_data = array();

                $return_object['user_wise_data'] = $user_wise_data;
                $return_object['find_data'] = $items;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function estimate_transports($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " 
                 where transports.active = :active and 
                (
                transports.member_id like :member_keyword or 
                transports.name like :name_keyword or 
                transports.number like :number_keyword 
                ) 
                limit 100";
                $sql_data = array(
                    ":active" => 1,
                    ":member_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                    ":number_keyword" => "%".$keyword."%",
                );
                $columns = "transports.*";
                $branches = $this->common->retriever("transports",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $branches;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function estimate_tags($keyword,$type,$skip=0,$parent_ids=""){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $keyword = trim($keyword);
                if (gettype($parent_ids) != 'array'){
                    $parent_ids = explode(",",$parent_ids);
                }
                $join_parent_ids = $this->common->sql_in_maker($parent_ids);
                
                $sql = " 
                 where tags.active = :active and tags.type = :type and 
                (
                tags.tag like :keyword 
                ) 
                ";

                $sql_data = array(
                    ":active" => 1,
                    ":type" => $type,
                    ":keyword" => "%".$keyword."%",
                );
                if ($join_parent_ids){
                    $sql .= " and tags.parent_id in($join_parent_ids) ";
                }
                if ($this->common->logged_user_type() == "seller"){
                    $sql .= " and tags.user_id = :user_id ";
                    $sql_data[':user_id'] = $this->common->logged_user_id();
                }
                $limit = 100;
                $sql .= " order by tags.id desc limit $skip,$limit ";

                $columns = "tags.*";
                $tags = $this->common->retriever("tags",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $tags;
                $return_object['status'] = 1;
                $return_object['limit'] = $limit;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function specialities(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " left join specialities on specialities.speciality = tags.id  
                 where tags.active = :active and tags.type = :type 
                ";

                $sql_data = array(
                    ":active" => 1,
                    ":type" => "speciality",
                );
                $sql .= " group by tags.tag ";

                $columns = "tags.*,count(tags.id) as total";
                $tags = $this->common->retriever("tags",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $tags;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function estimate_drugs($keyword,$skip=0,$parent_ids=""){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $join_parent_ids = "";
                $keyword = trim($keyword);
                if($parent_ids){
                    if (gettype($parent_ids) != 'array'){
                        $parent_ids = explode(",",$parent_ids);
                    }
                    $join_parent_ids = $this->common->sql_in_maker($parent_ids);
                }

                $sql = " left join tags as genetic  on genetic.id = drugs.genetic_name 
                left join tags as drug_type on drug_type.id = drugs.drug_type 
                left join tags as company on company.id = drugs.company_name  
                 where drugs.active = :active and 
                (
                drugs.name like :keyword 
                ) 
                ";


                $sql_data = array(
                    ":active" => 1,
                    ":keyword" => "%".$keyword."%",
                );
                if ($join_parent_ids){
                    $sql .= " and drugs.parent_id in($join_parent_ids) ";
                }
                if (isset($_REQUEST['drug_ids'])){
                    if (gettype($_REQUEST['drug_ids']) != 'array'){
                        $_REQUEST['drug_ids'] = explode(",",$_REQUEST['drug_ids']);
                    }
                    $join_drug_ids = $this->common->sql_in_maker($_REQUEST['drug_ids']);
                    $sql .= " and drugs.drug_id in($join_drug_ids) ";
                }

                if ($this->common->logged_user_type() == "seller"){
                    $sql .= " and (drugs.user_id = :user_id or drugs.global = :global) ";
                    $sql_data[':user_id'] = $this->common->logged_user_id();
                    $sql_data[':global'] = 1;
                }
                $limit = 100;
                $sql .= " limit $skip,$limit ";

                $columns = "drugs.*,genetic.tag as genetic_name,drug_type.tag as drug_type,company.tag as company_name";
                $drugs = $this->common->retriever("drugs",$columns,$sql,$sql_data,true);

                $drug_ids = array();
                foreach ($drugs as $drug){
                    $drug_ids[] = $drug['drug_id'];
                }
                $join_drug_ids = $this->common->sql_in_maker($drug_ids);
                $sql = "left join tags on tags.id =  drug_strengths.strength 
                where drug_strengths.drug_id in($join_drug_ids) and drug_strengths.active != :delete";
                $strengths = $this->common->retriever("drug_strengths","tags.tag as strength,tags.id,drug_strengths.drug_id",$sql,array(
                    ":delete" => 2
                ),true);

                // drug type assign
                $sql = "left join tags on tags.id =  drug_types.drug_type 
                where drug_types.drug_id in($join_drug_ids) and drug_types.active != :delete";
                $drug_types = $this->common->retriever("drug_types","tags.tag as drug_type,tags.id,drug_types.drug_id",$sql,array(
                    ":delete" => 2
                ),true);
                // last update assign
                $sql = "
                where source in($join_drug_ids) and user_row_id = :user_id and type = :type ";
                $last_updates = $this->common->retriever("last_updates","last_updates.*",$sql,array(
                    ":type" => "drug_info",
                    ":user_id" => $this->common->logged_user_id(),
                ),true);

                foreach ($drugs as $index => $drug){
                    $drugs[$index]['drug_types'] = $this->common->filter_in_array($drug_types,array("drug_id" => $drug['drug_id']));

                    $drugs[$index]['strengths'] = $this->common->filter_in_array($strengths,array("drug_id" => $drug['drug_id']));


                    $filter_last_update = $this->common->filter_in_array($last_updates,array("source" => $drug['drug_id']));
                    $drugs[$index]['last_update'] = array();
                    foreach ($filter_last_update as $item){
                        $drugs[$index]['last_update'][$item['type_option']] = $item['value'];
                    }
                    if (!$filter_last_update){
                        $drugs[$index]['last_update'] = array(
                            "strength" => "",
                            "drug_type" => "",
                            "frequency" => "",
                            "serving" => "",
                            "serving_type" => "",
                            "note" => "",
                        );
                    }

                }


                
                $return_object['find_data'] = $drugs;
                $return_object['status'] = 1;
                $return_object['limit'] = $limit;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function estimate_controllers($keyword,$skip=0,$controller_type=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $keyword = trim($keyword);

                $sql = " left join specialities on specialities.user_id = controllers.user_id 
                left join tags on tags.id = specialities.speciality  
                left join tags as designation_info on designation_info.id = controllers.designation 
                 where controllers.active = :active and 
                (
                controllers.name like :name_keyword or 
                controllers.expert like :expert_keyword or 
                controllers.mobile like :mobile_keyword or 
                controllers.member_id like :member_keyword or 
                tags.tag like :tag_keyword 
                ) 
                ";


                $sql_data = array(
                    ":active" => 1,
                    ":name_keyword" => "%".$keyword."%",
                    ":expert_keyword" => "%".$keyword."%",
                    ":mobile_keyword" => "%".$keyword."%",
                    ":tag_keyword" => "%".$keyword."%",
                    ":member_keyword" => "%".$keyword."%",
                );

                if (isset($_REQUEST['controller_ids'])){
                    if (gettype($_REQUEST['controller_ids']) != 'array'){
                        $_REQUEST['controller_ids'] = explode(",",$_REQUEST['controller_ids']);
                    }
                    $join_controller_ids = $this->common->sql_in_maker($_REQUEST['controller_ids']);
                    $sql .= " and controllers.user_id in($join_controller_ids) ";
                }
                if ($controller_type){
                    $sql .= " and controllers.user_id like :user_id ";
                    $sql_data[':user_id'] = $this->common->id_type($controller_type)."%";
                }

                $limit = 100;
                $sql .= " group by controllers.id ";
                $sql .= " limit $skip,$limit ";

                $columns = "controllers.*,designation_info.tag as designation";
                $controllers = $this->common->retriever("controllers",$columns,$sql,$sql_data,true);

                $controller_ids = array();
                foreach ($controllers as $controller){
                    $controller_ids[] = $controller['user_id'];
                }
                $join_controller_ids = $this->common->sql_in_maker($controller_ids);
                $sql = "left join tags on tags.id =  specialities.speciality  
                where specialities.user_id in($join_controller_ids) and specialities.active != :delete";
                $specialities = $this->common->retriever("specialities","tags.tag,specialities.user_id",$sql,array(
                    ":delete" => 2
                ),true);

                foreach ($controllers as $index => $controller){
                    $sps = array();
                    $filter = $this->common->filter_in_array($specialities,array(
                        "user_id" => $controller['user_id']
                    ));
                    foreach ($filter as $item){
                        $sps[] = $item['tag'];
                    }
                    $controllers[$index]['speciality'] = join(", ",$sps);
                }
                $return_object['find_data'] = $controllers;
                $return_object['status'] = 1;
                $return_object['limit'] = $limit;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }


        function ware_houses(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql = "left join tags on tags.id = customer_vendors.ware_house_type 
            where customer_vendors.active != :active and customer_vendors.ware_house_type != :empty";
            $data = array(
                ":active" => 2,
                ":empty" => "",
            );
            $columns = "customer_vendors.*,tags.tag as center_type";
            $ware_house_info = $this->common->retriever("customer_vendors",$columns,$sql,$data,true);
            if ($ware_house_info){
                $return_object['find_data'] = $ware_house_info;
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function estimate_special_items($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " 
                 where special_items.active = :active and 
                (
                special_items.member_id like :member_keyword or 
                special_items.name like :name_keyword 
                ) 
                limit 100";
                $sql_data = array(
                    ":active" => 1,
                    ":member_keyword" => "%".$keyword."%",
                    ":name_keyword" => "%".$keyword."%",
                );
                $columns = "special_items.*";
                $special_items = $this->common->retriever("special_items",$columns,$sql,$sql_data,true);
                $user_wise_data = array();
                if ($special_items){
                    $item_ids_for_join = array();
                    foreach ($special_items as $item){
                        $item_id = $item['item_id'];
                        $item_ids_for_join[] = "'".$item_id."'";
                    }
                    $ids_join = join(",",$item_ids_for_join);
                    $stock_check_sql = "";
                    if (isset($_REQUEST['document_type'])){
                        if ($_REQUEST['document_type'] == "invoice"){
                            $stock_check_sql = " and branch_items.stock > :greater_than ";
                        }
                    }

                    $branch_id = $this->common->logged_branch_id();
                    $items_sql = "inner join branch_items on branch_items.item_id = item_specifications.item_id 
                     left join items on items.item_id = branch_items.item_id 
                
                     where item_specifications.special_item_id in ($ids_join) and 
                     branch_items.active = :active and branch_items.branch_id = :branch_id and 
                     items.active = :item_active $stock_check_sql ";
                    $items_sql_data = array(
                        ":active" => 1,
                        ":branch_id" => $branch_id,
                        ":item_active" => 1,
                    );
                    if (isset($_REQUEST['document_type'])){
                        if ($_REQUEST['document_type'] == "invoice"){
                            $items_sql_data[":greater_than"] = 0;
                        }
                    }

                    $item_columns = "items.*,branch_items.stock,item_specifications.special_item_id,item_specifications.name";
                    $items = $this->common->retriever("item_specifications",$item_columns,$items_sql,$items_sql_data,true);
                    $user_wise_data = array();
                    if ($items){
                        /// units data for every item
                        $items_ids = array();
                        foreach ($items as $item){
                            $item_id = $item['item_id'];
                            $items_ids[] = $item_id;

                        }
                        $join_item_ids = array();
                        foreach($items_ids as $item_id){
                            $join_item_ids[] = "'".$item_id."'";
                        }
                        $text_join_ids = join(",",$join_item_ids);
                        $unit_sql = "where item_id in($text_join_ids) and active != :active";
                        $unit_sql_data = array(
                            ":active" => 2
                        );
                        $unit_data = $this->common->retriever("item_units","*",$unit_sql,$unit_sql_data,true);
                        $b_i = 0;
                        foreach($items_ids as $item_id){
                            $filter_keys = array(
                                "item_id" => $item_id
                            );
                            $filter = $this->common->filter_in_array($unit_data,$filter_keys);
                            $items[$b_i]["units"] = $filter;
                            $b_i++;
                        }
                        /// user wise data last update
                        if (isset($_REQUEST['document_type'])){
                            $user_id = $_REQUEST['user_id'];
                            $document_type = $_REQUEST['document_type'];
                            $user_wise_type = "invoice_user_wise_item";
                            if ($document_type == "bill"){
                                $user_wise_type = "bill_user_wise_item";
                            }
                            $user_wise_sql = "where type = :type and type_option in ($text_join_ids) and source=:source";
                            $user_wise_sql_data = array(
                                ":type" => $user_wise_type,
                                ":source" => $user_id
                            );
                            $user_wise_data = $this->common->retriever("last_updates","*",$user_wise_sql,$user_wise_sql_data,true);
                            if ($user_wise_data){
                                $u_i = 0;
                                foreach ($user_wise_data as $item){
                                    $item_id = $item['type_option'];
                                    $json_object = json_decode($item['value'],true);
                                    $data_object = array(
                                        "user_id" => $user_id,
                                        "item_id" => $item_id,
                                        "item_info" => $json_object
                                    );
                                    $user_wise_data[$u_i] = $data_object;
                                    $u_i++;
                                }

                            }
                        }
                        // distribute all items in special item id wise
                        $available_special_items = array();
                        foreach($special_items as $index => $item){
                            $item_id = $item['item_id'];
                            $filter_keys = array(
                                "special_item_id" => $item_id
                            );
                            $filter = $this->common->filter_in_array($items,$filter_keys);
                            if ($filter){
                                $item['items'] = $filter;
                                $available_special_items[] = $item;

                            }

                        }
                        $special_items = $available_special_items;
                    }
                    else{
                        /// if special items not adjusted any main items with stock
                        $special_items = array();
                    }
                }
                $return_object['find_data'] = $special_items;
                $return_object['user_wise_data'] = $user_wise_data;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }




        function estimated_item_specifications($keyword,$excludes=""){

            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            try{
                $exclude_list_for_join = array();
                $explode = explode(",",$excludes);
                foreach($explode as $item_id){
                    $exclude_list_for_join[] = "'".$item_id."'";
                }
                $excludes_join = join(",",$exclude_list_for_join);
                $excludes_sql = "";
                if ($excludes){
                    $excludes_sql = " and items.item_id not in ($excludes)  ";
                }
                $sql_excludes = "(select exclude_sp.item_id from special_items as exclude_si left join item_specifications as exclude_sp on exclude_sp.special_item_id = exclude_si.item_id 
                where exclude_si.active = :sp_active and exclude_sp.item_id is not null )
                ";

                $sql_includes = "(select distinct include_sp.item_id from special_items as include_si  left join item_specifications as include_sp on include_sp.special_item_id = include_si.item_id 
                where include_si.active != :sp_not_active )
                ";

                $sql = "
                left join item_specifications on item_specifications.item_id = items.item_id 
               
                where 
                
                (item_specifications.item_id is null or item_specifications.active != :not_active or items.item_id in($sql_includes)) and 
                items.item_id not in($sql_excludes) and 
                 items.active!=:active and
                (items.name like :name_keyword) 
                
                limit 100";
                $columns = "items.*";
                $sql_data = array(
                    ":active" => 2,
                    ":not_active" => 1,
                    ":sp_active" => 1,
                    ":sp_not_active" => 1,
                    ":name_keyword" => "%".$keyword."%",
                );
                $table = "items";

//                $sql = "left join item_specifications on item_specifications.special_item_id = special_items.item_id
//                where special_items.active = :sp_active  and exclude_sp.item_id is not null ";
//                $columns = "item_specifications.*";
//                $sql_data = array(
//                    ":sp_active" => 1,
//                );
//                $table = "special_items";

                $find = $common->retriever($table,$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $find;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = "Find fail for ".$exception->getMessage();
            }

            return $return_object;
        }
        function estimate_distribution_bills($keyword){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $logged_branch_id = $this->common->logged_branch_id();
                $sql = " 
                left join documents on documents.id = invoice_bills.document_row_id 
                 where documents.active = :active and 
                (
                documents.member_id like :member_keyword 
                ) and invoice_bills.distribution_status = :distribution_status and
                documents.type_option = :type_option and documents.branch_id =:branch_id 
                
                limit 100";
                $sql_data = array(
                    ":active" => 1,
                    ":member_keyword" => "%".$keyword."%",
                    ":distribution_status" => 0,
                    ":type_option" => "cash_bill",
                    ":branch_id" => $logged_branch_id,
                );
                $columns = "invoice_bills.document_row_id,documents.member_id";
                $bills = $this->common->retriever("invoice_bills",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $bills;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function get_receipt_sources(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $data = $this->initial_data->document_source("receipt");
                $options = array();
                if (isset($data['options'])){
                    $options = $data['options'];
                }
                $return_object['find_data'] = $options;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function get_service_sources(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $data = $this->initial_data->document_source("service");
                $options = array();
                if (isset($data['options'])){
                    $options = $data['options'];
                }
                $return_object['find_data'] = $options;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }

        function account_source_parents($accounts_map){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " inner join accounts_maps on accounts_maps.accounts_category = map_sources.category_id 
                 where map_sources.active != :active and map_sources.source_type = :source_type and map_sources.parent_id = :parent_id and accounts_maps.id = :accounts_map";
                $sql_data = array(
                    ":active" => 2,
                    ":parent_id" => 0,
                    ":source_type" => "account",
                    ":accounts_map" => $accounts_map,
                );
                $columns = "map_sources.*";
                $branches = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $branches;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;


        }
        function account_source_childes($parent_id,$extra_type=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sub_sql = "(select accounts.time from accounts 
                left join documents on documents.document_id = accounts.document_id and documents.active = '1' 
                where accounts.account_source = map_sources.id order by accounts.id limit 1 )
                ";
                $sql = "
                left join map_sources as parent_source on parent_source.id = map_sources.parent_id 
                 where map_sources.active != :active and map_sources.source_type = :source_type and map_sources.parent_id = :parent_id 
                 ";
                $sql_data = array(
                    ":active" => 2,
                    ":parent_id" => $parent_id,
                    ":source_type" => "account"
                );
                $columns = "map_sources.*,map_sources.comment as description,parent_source.name as parent_name,
                case when $sub_sql is not null then $sub_sql else '0' end as last_transaction
                ";
                $accounts = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
                foreach ($accounts as $index => $account_info){
                    if ($account_info['last_transaction']){
                        $new_time = $this->common->text_date_time("F d,Y H:i A",$account_info['last_transaction']);
                        $accounts[$index]['last_transaction'] = "Last transaction on ".$new_time;
                    }
                    else{
                        $accounts[$index]['last_transaction'] = "Currently haven't any transaction";
                    }
                }
                $return_object['find_data'] = $accounts;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function account_source_info($id){
            $sql = "
            left join map_sources as parent_source on parent_source.id = map_sources.parent_id 
            left join map_sources as grand_parent_source on grand_parent_source.id = parent_source.parent_id 
             where map_sources.active != :active and map_sources.source_type = :source_type and map_sources.id = :id";
            $sql_data = array(
                ":active" => 2,
                ":id" => $id,
                ":source_type" => "account"
            );
            $columns = "map_sources.*,map_sources.comment as description,parent_source.name as parent_name,
            grand_parent_source.name as grand_parent_name";
            $find = $this->common->retriever("map_sources",$columns,$sql,$sql_data);
            if (!$find){
                return array();
            }
            else{
                if ($find['parent_name'] == "Bank and cash"){
                    $bank_info = $this->bank_cash_info($find['dependency']);
                    if($bank_info){
                        $find['bank_type'] = $bank_info['type'];
                        $find['bank_account_number'] = $bank_info['account_number'];
                    }
                }
            }
            return $find;
        }


        function map_source_comments($type){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where active != :active and type = :type";
                $sql_data = array(
                    ":active" => 2,
                    ":type" => $type
                );
                $columns = "*";
                $finds = $this->common->retriever("tags",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function dynamic_report_templates(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where active != :active";
                $sql_data = array(
                    ":active" => 2,
                );
                $columns = "*";
                $finds = $this->common->retriever("dynamic_report_templates",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function report_templates(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $finds = $this->initial_data->report_templates();
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function report($report_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            try{
                $sql = "
                 where reports.id = :report_id";
                $sql_data = array(
                    ":report_id" => $report_id,
                );
                $columns = "*";
                $report_info = $this->common->retriever("reports",$columns,$sql,$sql_data);
                if ($report_info){
                    $report_type = $report_info['report_type'];
                    $report_template = $report_info['report_template'];
                    $start_date = $report_info['start_date'];
                    $end_date = $report_info['end_date'];
                    $source = $report_info['source'];
                    $branch = $report_info['branch'];

                    if ($report_type == "dynamic"){
                        /// get template
                        $template_sql = "where id = :template_id";
                        $template_sql_data = array(
                            ":template_id" => $report_template
                        );
                        $template_sql_columns = "*";
                        $template_info = $common->retriever("dynamic_report_templates",$template_sql_columns,$template_sql,$template_sql_data);
                        if ($template_info){
                            $template_model = $template_info['template'];
                            $template_model = json_decode($template_model,true);
                            $first_params_ids = array();
                            $second_params_ids = array();
                            $third_params_ids = array();
                            /// get first stages
                            $first_stage_filter_keys = array(
                                "stage_name" => "first_stage"
                            );
                            $first_stage_filter = $common->filter_in_array($template_model,$first_stage_filter_keys);

                            /// get second stages
                            $second_stage_filter_keys = array(
                                "stage_name" => "second_stage"
                            );
                            $second_stage_filter = $common->filter_in_array($template_model,$second_stage_filter_keys);

                            /// get third stages
                            $third_stage_filter_keys = array(
                                "stage_name" => "third_stage"
                            );
                            $third_stage_filter = $common->filter_in_array($template_model,$third_stage_filter_keys);
                            $table_name_with_join = "accounts";
                            $account_sql = "
                            where accounts.id > :initial";
                            $account_sql_data = array(
                                ":initial" => 0
                            );
                            $account_sql_columns = "accounts.*";
                            //first stage condition
                            if ($first_stage_filter){
                                $table_name_with_join .= " inner join mapping on mapping.id = accounts.map_id 
                                inner join map_sources on map_sources.id = mapping.account_source 
                                inner join map_sources as parent on map_sources.parent_id = parent.id 
                                ";
                                $account_sql_columns .= ",parent.id as first_stage";
                            }
                            foreach ($first_stage_filter as $stage){
                                $stage_params = $stage['stage_params'];
                                $params_join = $common->sql_in_maker($stage_params);
                                $account_sql .= " and parent.id in ($params_join) ";
                                $first_params_ids = array_merge($first_params_ids,$stage_params);
                            }
                            //second stage condition
                            if ($second_stage_filter){
                                $account_sql_columns .= ",mapping.account_source as second_stage";
                            }
                            foreach ($second_stage_filter as $stage){
                                $stage_params = $stage['stage_params'];
                                $params_join = $common->sql_in_maker($stage_params);
                                $account_sql .= " and mapping.account_source in ($params_join) ";
                                $second_params_ids = array_merge($second_params_ids,$stage_params);
                            }

                            /// third stage condition
                            if ($third_stage_filter){
                                $table_name_with_join .= " inner join map_sources as document_map_source on document_map_source.id = mapping.document_source 
                                inner join tags on tags.id = document_map_source.comment ";
                                $account_sql_columns .= ",tags.id as third_stage";
                            }
                            foreach ($third_stage_filter as $stage){
                                $stage_params = $stage['stage_params'];
                                $params_join = $common->sql_in_maker($stage_params);
                                $account_sql .= " and tags.id in ($params_join) ";
                                $third_params_ids = array_merge($third_params_ids,$stage_params);
                            }
                            /// join for common columns data
                            $table_name_with_join .= " inner join map_sources as transaction on transaction.id = mapping.document_source  
                             left join documents on documents.document_id = accounts.document_id 
                             left join branches on branches.branch_id = accounts.branch_id 
                             left join customer_vendors on customer_vendors.user_id = accounts.source_id 
                             left join items on items.item_id = accounts.source_id 
                             left join bank_cashes on bank_cashes.bank_id = accounts.source_id 
                             ";
                            $account_sql_columns .= ",documents.type as document_type,documents.type_option as document_type_option,
                            branches.name as branch_name,transaction.transaction_type,
                            case 
                                when items.name is not null then items.name 
                                when customer_vendors.name is not null then customer_vendors.name 
                                when bank_cashes.name is not null then bank_cashes.name 
                               
                                else 'Unknown'
                            end
                            as source_name";

                            $account_sql .= " and DATE(accounts.time)>=:start_date and DATE(accounts.time)<=:end_date ";
                            $account_sql_data[':start_date'] = $start_date;
                            $account_sql_data[':end_date'] = $end_date;
                            $accounts_data = $this->common->retriever($table_name_with_join,$account_sql_columns,$account_sql,$account_sql_data,true);
                            $report_info['accounts_data'] = $accounts_data;
                            $report_info['template'] = $template_model;
                            /// stage params info
                            $params_data = array();
                            //first stage params data
                            $join_params_ids = $common->sql_in_maker($first_params_ids);
                            $params_sql = "where id in($join_params_ids)";
                            $params_sql_data = array();
                            $params_columns = "*,'first_stage' as stage";
                            $get_params = $common->retriever("map_sources",$params_columns,$params_sql,$params_sql_data,true);
                            $params_data = array_merge($params_data,$get_params);

                            //second stage params data
                            $join_params_ids = $common->sql_in_maker($second_params_ids);
                            $params_sql = "where id in($join_params_ids)";
                            $params_sql_data = array();
                            $params_columns = "*,'second_stage' as stage";
                            $get_params = $common->retriever("map_sources",$params_columns,$params_sql,$params_sql_data,true);
                            $params_data = array_merge($params_data,$get_params);

                            //third stage params data
                            $join_params_ids = $common->sql_in_maker($third_params_ids);
                            $params_sql = "where id in($join_params_ids)";
                            $params_sql_data = array();
                            $params_columns = "*,'third_stage' as stage,tag as name";
                            $get_params = $common->retriever("tags",$params_columns,$params_sql,$params_sql_data,true);
                            $params_data = array_merge($params_data,$get_params);
                            $report_info['params_data'] = $params_data;

                            return $report_info;

//                            $return_object['sql'] = $account_sql;
//                            $return_object['table'] = $table_name_with_join;
                        }
                        else{
                            $return_object['errors'][] = "Dynamic template info not found";
                        }

                    }
                    else{
                        $table = "accounts";
                        $join = " ";
                        $accounts_sql = "
                            where accounts.id > :initial";
                        $accounts_sql_data = array(
                            ":initial" => 0
                        );
                        $accounts_sql_columns = "";
                        $accounts_sql .= " and DATE($table.time)>=:start_date and DATE($table.time)<=:end_date ";
                        $accounts_sql_data[':start_date'] = $start_date;
                        $accounts_sql_data[':end_date'] = $end_date;

                        if ($report_type == "sale" or $report_type == "bill"){
                            $collection_map_source_label = "collection";
                            $map_source_label = "cs_net_payable_amount";
                            $document_type = "invoice";
                            if ($report_type == "bill"){
                                $collection_map_source_label = "payment";
                                $document_type = "bill";
                                $map_source_label = "cb_net_payable_amount";
                            }
                            $collection_map_source_name = $common->document_source_option_name($document_type,$collection_map_source_label);
                            if (!$collection_map_source_name){
                                $return_object['errors'][] = "Map source name not found for $report_type ";
                                return $return_object;
                            }

                            $collection_sql = "(select case when sum(amount) is null then 0 else sum(amount) end as total from accounts as collection 
                            inner join mapping as collection_mapping on collection_mapping.id = collection.map_id 
                            inner join map_sources as collection_map_sources on collection_map_sources.id = collection_mapping.document_source 
                            inner join map_sources as collection_parent_map_source on collection_parent_map_source.id = collection_map_sources.parent_id  
                            where collection.document_id = documents.document_id and collection_parent_map_source.name = :collection_total_type and 
                            DATE(collection.time)>=:collection_start_date and DATE(collection.time)<=:collection_end_date 
                            
                            )";

                            $accounts_sql_data[':collection_total_type'] = $collection_map_source_name;
                            $accounts_sql_data[':collection_start_date'] = $start_date;
                            $accounts_sql_data[':collection_end_date'] = $end_date;

                            $join .= " inner join documents on documents.document_id = accounts.document_id 
                            inner join customer_vendors on customer_vendors.user_id = accounts.source_id 
                            inner join mapping on mapping.id = accounts.map_id 
                            inner join map_sources on map_sources.id = mapping.document_source 
                            inner join map_sources as parent_map_source on parent_map_source.id = map_sources.parent_id  
                            
                            ";
                            $map_source_name = $common->document_source_option_name($document_type,$map_source_label);
                            if ($map_source_name){
                                $accounts_sql .= " and parent_map_source.name = :total_type ";
                                $accounts_sql_data[':total_type'] = $map_source_name;
                            }
                            else{
                                $return_object['errors'][] = "Map source name not found";
                                return $return_object;
                            }
                            if ($source){
                                $accounts_sql .= " and accounts.source_id = :source_id ";
                                $accounts_sql_data[':source_id'] = $source;
                            }
                            if ($branch){
                                $accounts_sql .= " and accounts.branch_id = :branch_id ";
                                $accounts_sql_data[':branch_id'] = $branch;
                            }
                            $user_column = "customer_vendors.name as customer_name,";
                            if ($source){
                                $user_column = "";
                            }
                            $payment_column_name = "collection";
                            $document_column_name = "sale_document_id";
                            if ($report_type == "bill"){
                                $payment_column_name = "payment";
                                $document_column_name = "bill_document_id";
                            }
                            $accounts_sql .= " and documents.type = :document_type group by accounts.document_id ";
                            $accounts_sql_data[':document_type'] = $document_type;
                            $accounts_sql_columns .= "DATE_FORMAT(DATE(accounts.time),'%d-%b-%y') as time,
                            $user_column documents.member_id as $document_column_name,accounts.amount,
                            $collection_sql as $payment_column_name,accounts.amount - $collection_sql as due";


                        }
                        elseif ($report_type == "payment" or $report_type == "collection"){

                            $document_type = "receipt";

                            $join .= " inner join documents on documents.document_id = accounts.document_id 
                            inner join mapping on mapping.id = accounts.map_id 
                            inner join map_sources on map_sources.id = mapping.document_source 
                            inner join map_sources as parent_map_source on parent_map_source.id = map_sources.parent_id  
                            
                            ";
                            $receipt_items_sql = "(select  GROUP_CONCAT(source) as items from receipt_items where document_row_id = documents.id)";
                            $bank_names_sql = "(select GROUP_CONCAT(bank_cashes.name) as bank_names from payments 
                            inner join payment_requests on payments.request_row_id = payment_requests.id 
                            inner join bank_cashes on bank_cashes.bank_id = payment_requests.bank_id 
                            where payment_requests.document_row_id = documents.id)";

                            $bank_checks_sql = "(select GROUP_CONCAT(payment_requests.transaction_number) as transaction_number from payments 
                            inner join payment_requests on payments.request_row_id = payment_requests.id 
                            where payment_requests.document_row_id = documents.id)";

                            if ($branch){
                                $accounts_sql .= " and accounts.branch_id = :branch_id ";
                                $accounts_sql_data[':branch_id'] = $branch;
                            }
                            $map_source_name = $common->document_source_option_name($document_type,$report_type);
                            if ($map_source_name){
                                $accounts_sql .= " and parent_map_source.name = :total_type ";
                                $accounts_sql_data[':total_type'] = $map_source_name;
                            }
                            else{
                                $return_object['errors'][] = "Map source name not found";
                                return $return_object;
                            }

                            $accounts_sql .= " and documents.type = :document_type group by accounts.document_id ";
                            $accounts_sql_data[':document_type'] = $document_type;
                            $accounts_sql_columns .= "DATE_FORMAT(DATE(accounts.time),'%d-%b-%y') as time,
                            $receipt_items_sql as receipt_sources,documents.member_id as receipt_id,
                            $bank_checks_sql as transaction_numbers,sum(accounts.amount) as amount,
                            $bank_names_sql as bank_names
                            ";

                        }
                        if ($report_type == "trail_balance"){
                            $debit_params = array("Assets");
                            $credit_params = array("Owner equity","Liability");
                            $important_options_names = $common->important_document_source_options();
                            $join_names = $common->sql_in_maker($important_options_names);
                            $join_debits = $common->sql_in_maker($debit_params);
                            $join_credits = $common->sql_in_maker($credit_params);

                            $credit_amount = "(select sum(credit_accounts.amount) as total from accounts as credit_accounts 
                            inner join documents as credit_documents on credit_documents.document_id = credit_accounts.document_id 
                            inner join mapping as credit_account_mapping on credit_account_mapping.id = credit_accounts.map_id 
                            inner join map_sources as credit_account_map_sources on credit_account_map_sources.id = credit_account_mapping.account_source 
                            inner join map_sources as credit_account_parent_map_source on credit_account_parent_map_source.id = credit_account_map_sources.parent_id  
                            
                            inner join map_sources as credit_document_map_sources on credit_document_map_sources.id = credit_account_mapping.document_source 
                            inner join map_sources as credit_document_parent_map_source on credit_document_parent_map_source.id = credit_document_map_sources.parent_id  
                            where credit_account_parent_map_source.name in($join_credits) and 
                            credit_document_parent_map_source.name in($join_names) and credit_accounts.source_id = accounts.source_id 
                            )";

                            $join .= " inner join documents on documents.document_id = accounts.document_id 
                            inner join mapping as account_mapping on account_mapping.id = accounts.map_id 
                            inner join map_sources as account_map_sources on account_map_sources.id = account_mapping.account_source 
                            inner join map_sources as account_parent_map_source on account_parent_map_source.id = account_map_sources.parent_id  
                            
                            inner join map_sources as document_map_sources on document_map_sources.id = account_mapping.document_source 
                            inner join map_sources as document_parent_map_source on document_parent_map_source.id = document_map_sources.parent_id  
                            left join customer_vendors on customer_vendors.user_id = accounts.source_id 
                            left join items on items.item_id = accounts.source_id 
                            left join bank_cashes on bank_cashes.bank_id = accounts.source_id 
                            ";

                            $accounts_sql .= " and account_parent_map_source.name in($join_debits) and 
                            document_parent_map_source.name in($join_names) group by accounts.source_id";
                            $accounts_sql_columns .= "
                            case 
                                when items.name is not null then items.name  
                                when customer_vendors.name is not null then customer_vendors.name 
                                when bank_cashes.name is not null then bank_cashes.name 
                                else accounts.source_id 
                            end
                            as trail_source,sum(accounts.amount) as debit_amount,$credit_amount as credit_amount";

//                            sum(case when document_map_sources.transaction_type = 'debit' then accounts.amount * -1 else accounts.amount end) as amount";
                        }

                        $accounts_data = $common->retriever($table." ".$join,$accounts_sql_columns,$accounts_sql,$accounts_sql_data,true);
                        $report_info['accounts_data'] = $accounts_data;
                        $report_info['sql'] = $accounts_sql;
                        $report_info['sql_data'] = $accounts_sql_data;
                        $report_info['join'] = $join;
                        return $report_info;
                    }
                    $return_object['status'] = 1;
                }

            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function sub_domain_info($sub_domain,$with_active = false,$from_main_db=false){
            return $this->common->sub_domain_info($sub_domain,$with_active,$from_main_db);
        }
        function sub_domain_info_by_customer($customer_id,$with_active = false){
            return $this->common->sub_domain_info_by_customer($customer_id,$with_active);
        }

        function sub_domain_exist($sub_domain){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
             where sub_domains.sub_domain = :sub_domain and customer_vendors.active != :active";
            $sql_data = array(
                ":sub_domain" => $sub_domain,
                ":active" => 2
            );
            $columns = "sub_domains.*";
            $domain_info = $this->common->retriever("sub_domains",$columns,$sql,$sql_data,false,$this->common->main_domain_connection);
            if ($domain_info){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function referrer_info($token,$active=true){

            $sql_data = array(

            );
            $sql = " left join customer_vendors on customer_vendors.user_id = referrer_tokens.user_id ";
            if ($active){
                $sql .= " and customer_vendors.active != :customer_active ";
                $sql_data[':customer_active'] = 2;
            }
            $sql .= " left join controllers on controllers.user_id = referrer_tokens.user_id ";
            if ($active){
                $sql .= " and controllers.active != :controller_active ";
                $sql_data[':controller_active'] = 2;
            }
            $sql .= " where referrer_tokens.token = :token";
            $sql_data[':token'] = $token;
            $columns = "referrer_tokens.*";
            $find = $this->common->retriever("referrer_tokens",$columns,$sql,$sql_data,false,$this->common->main_domain_connection);
            if ($find){
                return $find;
            }
            return array();
//
        }

        function software_info_by_referral_token($token){
            $result = $this->software_info(true);
            $customer_sql = "where token = :token";
            $customer_sql_data = array(
                ":token" => $token
            );
            $customer_info = $this->common->retriever("referrer_tokens","*",$customer_sql,$customer_sql_data,false,$this->common->main_domain_connection);
            if ($customer_info){
                $user_id = $customer_info['user_id'];
                $software_info = $this->software_info(false,$user_id);
                $result = array_merge($result,$software_info);
            }
            return $result;
        }
        function software_info_by_customer_id($user_id){
            $software_info = $this->software_info(false,$user_id);
            return $software_info;
        }
        function sub_domain_balance(){
            $info = array(
                'company_balance' => -1,
                'sub' => $this->common->sub_domain(),
            );
            $sub_domain = $this->common->sub_domain();
            if ($sub_domain){
                $sub_domain_info = $this->sub_domain_info($sub_domain);
                if ($sub_domain_info){
                    $info['company_balance'] = $sub_domain_info['balance'];
                }

            }
            return $info;
        }

        function sms_account_data(){
            $info = array(
                'bank_reconciliation' => 0,
                'bank_reconciliation_type' => "",
                'balance' => 0,
                'rate_per_sms' => 0,
            );
            $sub_domain = $this->common->sub_domain();
            if ($sub_domain){
                $sub_domain_info = $this->sub_domain_info($sub_domain);

                if ($sub_domain_info){
                    $customer_id = $sub_domain_info['customer_id'];
                    $info['balance'] = $sub_domain_info['sms_balance'];
                    // get rate from settings
                    $settings_sql = "where source = :customer_id and type = :type";
                    $settings_sql_data = array(
                        ":customer_id" => $customer_id,
                        ":type" => "software_sms",
                    );
                    $settings = $this->common->retriever("settings","*",$settings_sql,$settings_sql_data,false,$this->common->main_domain_connection);
                    if ($settings){
                        $json_data = $settings['value'];
                        $data = json_decode($json_data,true);
                        $info['rate_per_sms'] = $data['rate'];
                    }

                    // reconciliation check
                    $reconciliation_sql = "where bank_reconciliation = :status and receiver_id = :receiver_id";
                    $reconciliation_sql_data = array(
                        ":receiver_id" => $customer_id,
                        ":status" => 1,
                    );

                    $reconciliation = $this->common->retriever("sms_recharges","*",$reconciliation_sql,$reconciliation_sql_data,false,$this->common->main_domain_connection);

                    if ($reconciliation){
                        $info['bank_reconciliation'] = 1;
                        $info['bank_reconciliation_type'] = $reconciliation['bank_reconciliation_type'];
                    }
                }

            }
            return $info;
        }
        function self_total_unread_notification(){
            $user_id = "";
            $sql = "where user_id = :user_id and read_status = :read_status and branch_id = :branch_id";
            $sql_data = array(
                ":user_id" => $user_id,
                ":read_status" => 0,
                ":branch_id" => $this->common->logged_branch_id()
            );
            $common = $this->common;
            $count = $common->data_counter("notifications","id",$sql,$sql_data);
            return $count;
        }

        function wallet_data(){
            $info = array(
                'bank_reconciliation' => 0,
                'bank_reconciliation_type' => "",
                'balance' => 0,
            );
            $logged_user_id = $this->common->logged_user_id();
            $account_info = $this->get_customer_by_controller($logged_user_id);
            if ($account_info){
                $info['balance'] = $account_info['balance'];
                $sql = "left join documents on documents.id = receipts.document_row_id 
                where documents.type = :type and documents.type_option = :type_option and documents.active != :delete and 
                documents.branch_id = :branch_id and receipts.bank_reconciliation = :pending and receipts.receiver_id = :receiver_id 
                ";
                $columns = "receipts.bank_reconciliation,receipts.bank_reconciliation_type";
                $reconciliation_data = $this->common->retriever("receipts",$columns,$sql,array(
                    ":type" => "receipt",
                    ":type_option" => "collection",
                    ":branch_id" => "public",
                    ":pending" => 1,
                    ":delete" => 2,
                    ":receiver_id" => $account_info['user_id'],
                ));
                if ($reconciliation_data){
                    $info['bank_reconciliation'] = $reconciliation_data['bank_reconciliation'];
                    $info['bank_reconciliation_type'] = $reconciliation_data['bank_reconciliation_type'];
                }

            }

            return $info;
        }

        function store_wallet_data(){
            $info = array(
                'bank_reconciliation' => 0,
                'bank_reconciliation_type' => "",
                'balance' => 0,
            );
            $logged_branch_id = $this->common->logged_branch_id();
            $account_info = $this->branch_info($logged_branch_id);
            if ($account_info){
                $info['balance'] = $account_info['balance'];
                $sql = "where store_withdrawals.branch_id = :branch_id and store_withdrawals.active = :pending";
                $columns = "store_withdrawals.id";
                $reconciliation_data = $this->common->retriever("store_withdrawals",$columns,$sql,array(
                    ":branch_id" => $logged_branch_id,
                    ":pending" => 0,
                ));
                if ($reconciliation_data){
                    $info['bank_reconciliation'] = 1;
                }

            }

            return $info;
        }


        function wallet_flow_requirement_data(){
            $info = array(
                'customer_id' => $this->common->logged_customer_id(),
                'account_id' => $this->account_receivable_account_id(),
            );

            return $info;
        }
        function store_wallet_flow_requirement_data(){
            $info = array(
                'branch_id' => $this->common->logged_branch_id(),
                'account_ids' => array(),
            );
            $template = $this->store_account_template();
            if (isset($template['store_account_template'])){
                foreach ($template['store_account_template'] as $t_data){
                    if ($t_data['parent'] == "store_account"){
                        $info['account_ids'] = $t_data['store_account_flow'];
                    }
                }
            }

            return $info;
        }


        function wallet_recharge_account_id(){
            $account_id = 0;
            if (isset($_SESSION['wallet_recharge_account_id'])){
                $account_id = $_SESSION['wallet_recharge_account_id'];
            }
            else{
                $accounts_types_data = $this->accounts_types_data(false);
                if (isset($accounts_types_data['find_data'])){
                    foreach ($accounts_types_data['find_data'] as $account){
                        if (strtolower($account['grand_parent_name']) == 'income' and strtolower($account['parent_name']) == 'advance collection' and strtolower($account['name']) == 'wallet recharge'){
                            $account_id = $account['id'];
                            $_SESSION['wallet_recharge_account_id'] = $account_id;
                            break;
                        }
                    }
                }

            }

            return $account_id;
        }
        function store_withdrawal_account_id(){
            $account_id = 0;
            if (isset($_SESSION['store_withdrawal_account_id'])){
                $account_id = $_SESSION['store_withdrawal_account_id'];
            }
            else{
                $accounts_types_data = $this->accounts_types_data(false);
                if (isset($accounts_types_data['find_data'])){
                    foreach ($accounts_types_data['find_data'] as $account){
                        if (strtolower($account['grand_parent_name']) == 'expenses' and strtolower($account['parent_name']) == 'withdrawal' and strtolower($account['name']) == 'store withdrawal'){
                            $account_id = $account['id'];
                            $_SESSION['store_withdrawal_account_id'] = $account_id;
                            break;
                        }
                    }
                }

            }

            return $account_id;
        }

        function account_receivable_account_id(){
            $account_id = 0;
            if (isset($_SESSION['account_receivable_account_id'])){
                $account_id = $_SESSION['account_receivable_account_id'];
            }
            else{
                $accounts_types_data = $this->accounts_types_data(false);
                if (isset($accounts_types_data['find_data'])){
                    foreach ($accounts_types_data['find_data'] as $account){
                        if (strtolower($account['grand_parent_name']) == 'assets' and strtolower($account['parent_name']) == 'expected payments from customers' and strtolower($account['name']) == 'accounts receivable'){
                            $account_id = $account['id'];
                            $_SESSION['account_receivable_account_id'] = $account_id;
                            break;
                        }
                    }
                }

            }

            return $account_id;
        }



        function other_total_unread_notification(){
            $user_id = "xxxx";
            $sql = "where user_id = :user_id and read_status = :read_status";
            $sql_data = array(
                ":user_id" => $user_id,
                ":read_status" => 0
            );
            $sub_domain_info = array();
            $sub_domain = $this->common->sub_domain();
            $retriever = $this;
            $common = $this->common;
            if ($sub_domain) {
                $sub_domain_info = $retriever->sub_domain_info($sub_domain);
                $sql_data[':user_id'] = $sub_domain_info['customer_id'];
            }
            $count = $common->data_counter("notifications","id",$sql,$sql_data,$common->main_domain_connection);
            return $count;
        }

        function total_unread_notification(){
            $self_count = 0;
            $other_count = 0;
            $sub_domain = $this->common->sub_domain();
            if ($sub_domain){
                $other_count = $this->other_total_unread_notification();
            }
            $self_count = $this->self_total_unread_notification();
            return array(
                "self" => $self_count,
                "other" => $other_count,
                "total" => $self_count + $other_count
            );
        }
        function initiative_info(){
            $info = array(
                "database_update" => "Any update request not found"
            );
            $last_db_update_sql = "where type = :type order by id desc";
            $last_db_update_sql_data = array(
                ":type" => "database_update"
            );
            $last_db_update = $this->common->retriever("notifications","*",$last_db_update_sql,$last_db_update_sql_data);
            if ($last_db_update){
                $message = "<span class='uk-text-bold'>Last update info:</span><br>";
                $message .= $last_db_update['message'];
                $message .= "<br>At : ".$last_db_update['time'];
                $info['database_update'] = $message;
            }
            return $info;
        }
        function cart_items($branch_item_ids){
            $branch_item_ids = explode(",",$branch_item_ids);
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $join = $this->common->sql_in_maker($branch_item_ids);
                $sql = "inner join branch_items on branch_items.item_id = items.item_id 
                 where items.active != :active and branch_items.branch_item_id in($join)";
                $sql_data = array(
                    ":active" => 2,
                );
                $columns = "items.*,branch_items.stock,branch_items.branch_item_id";
                $finds = $this->common->retriever("items",$columns,$sql,$sql_data,true);

                // merge units data
                $items_ids = array();
                foreach ($finds as $item){
                    $item_id = $item['item_id'];
                    $items_ids[] = $item_id;

                }
                $join_item_ids = $this->common->sql_in_maker($items_ids);
                $unit_sql = "where item_id in($join_item_ids) and active != :active";
                $unit_sql_data = array(
                    ":active" => 2
                );
                $unit_data = $this->common->retriever("item_units","*",$unit_sql,$unit_sql_data,true);
                // bonus rules
                $bonus_rules_sql = "left join items on items.item_id = item_promotion_rules.item_id 
                    where item_promotion_rules.item_id in($join_item_ids) and item_promotion_rules.active != :delete and items.start_time <= :time_1 and items.end_time >= :time_2 ";
                $bonus_rules = $this->common->retriever("item_promotion_rules","item_promotion_rules.*",$bonus_rules_sql,array(
                    ":delete" => 2,
                    ":time_1" => $this->common->custom_time(),
                    ":time_2" => $this->common->custom_time(),
                ),true);


                foreach($finds as $index => $item){
                    $filter_keys = array(
                        "item_id" => $item['item_id']
                    );
                    $filter = $this->common->filter_in_array($unit_data,$filter_keys);
                    $finds[$index]["units"] = $filter;

                    $item_bonus_rules = $this->common->filter_in_array($bonus_rules,array(
                        "item_id" => $item['item_id']
                    ));
                    $item_bonus_rules = $this->common->aasort_by_order($item_bonus_rules,"sale_quantity","desc");
                    $finds[$index]["bonus_rules"] = $item_bonus_rules;
                }




                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        
        function cart_users($user_ids){
            $user_ids = explode(",",$user_ids);
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $join = $this->common->sql_in_maker($user_ids);
                $sql = " where customer_vendors.active != :active and customer_vendors.user_id in($join)";
                $sql_data = array(
                    ":active" => 2,
                );
                $columns = "*";
                $finds = $this->common->retriever("customer_vendors",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function features(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = " where active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "*";
                $finds = $this->common->retriever("features",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function team_info($id){
            $sql = "left join tags on tags.id = teams.designation 
                 where teams.id = :id";
            $sql_data = array(
                ":id" => $id,
            );
            $columns = "teams.*,tags.tag as designation_name";
            $info = $this->common->retriever("teams",$columns,$sql,$sql_data);
            return $info;

        }
        function teams(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "left join tags on tags.id = teams.designation 
                 where teams.active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "teams.*,tags.tag as designation_name";
                $finds = $this->common->retriever("teams",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function qna(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "
                 where qna.active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "qna.*";
                $finds = $this->common->retriever("qna",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function about_page_videos(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "
                 where about_page_videos.active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "about_page_videos.*";
                $finds = $this->common->retriever("about_page_videos",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function price_plans(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "
                 where active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "*";
                $finds = $this->common->retriever("price_plans",$columns,$sql,$sql_data,true);
                foreach ($finds as $index => $find){
                    $finds[$index]['features'] = json_decode($find['features'],true);
                }
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }


        function business_categories(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "id,name,accounts_map";
                $finds = $this->common->retriever("business_categories",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }
        function accounts_maps(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "id,name";
                $finds = $this->common->retriever("accounts_maps",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

        function accounts_categories(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where active = :active";
                $sql_data = array(
                    ":active" => 1,
                );
                $columns = "*";
                $finds = $this->common->retriever("accounts_categories",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $finds;
                $return_object['status'] = 1;
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }



        function about_page_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
                "features" => array(),
                "teams" => array(),
                "qna" => array(),
                "about_page_videos" => array(),
                "price_calculation_data" => $this->initial_data->price_calculation_requirement(),
                "software_info" => array(),
            );

            $software_info = $this->software_info();
            if (!isset($software_info['errors'])){
                $return_object['software_info'] = $software_info;
            }
            $teams = $this->teams();
            if (isset($teams['find_data'])){
                $return_object['teams'] = $teams['find_data'];
            }
            $features = $this->features();
            if (isset($features['find_data'])){
                $return_object['features'] = $features['find_data'];
            }

            $qna = $this->qna();
            if (isset($qna['find_data'])){
                $return_object['qna'] = $qna['find_data'];
            }

            $about_page_videos = $this->about_page_videos();
            if (isset($about_page_videos['find_data'])){
                $return_object['about_page_videos'] = $about_page_videos['find_data'];
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }

        function accounts_types_data($with_quantity_accounts = true){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );

            $accounts_map_info = $this->common->session_accounts_map_info();
            $accounts_map = $accounts_map_info['accounts_map'];
            if (!$accounts_map){
                $return_object['errors'][] = "Accounts map not set";
            }
            else{
                $sql = " left join map_sources as parent on parent.id = map_sources.parent_id and parent.active = :parent_active 
                left join map_sources as grand_parent on grand_parent.id = parent.parent_id and grand_parent.active = :grand_parent_active 
                left join accounts_categories on accounts_categories.id = map_sources.category_id 
                left join accounts_maps on accounts_maps.accounts_category = accounts_categories.id 
                where grand_parent.parent_id = :empty_parent and map_sources.active = :active and accounts_maps.id = :accounts_map and 
                map_sources.source_type = :source_type 
                ";
                $sql_data = array(
                    ":parent_active" => 1,
                    ":grand_parent_active" => 1,
                    ":active" => 1,
                    ":empty_parent" => 0,
                    ":accounts_map" => $accounts_map,
                    ":source_type" => "account",
                );
                $columns = "map_sources.*,parent.name as parent_name,grand_parent.name as grand_parent_name";
                $accounts_data = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
                if (!$with_quantity_accounts){
                    $customize_data = array();
                    foreach ($accounts_data as $account){
                        $grand_parent_name = $account['grand_parent_name'];
                        $parent_name = $account['parent_name'];
                        $possibility = 1;
                        if (strtolower($grand_parent_name) == 'assets' and strtolower($parent_name) == 'stock'){
                            $possibility = 0;
                        }
                        elseif (strtolower($grand_parent_name) == 'liabilities' and strtolower($parent_name) == 'sms'){
                            $possibility = 0;
                        }

                        if ($possibility){
                            $customize_data[] = $account;
                        }

                    }
                    $accounts_data = $customize_data;
                }
                $return_object['find_data'] = $accounts_data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function map_source_by_id($id){
            $sql = " left join map_sources as  parent on parent.id = map_sources.parent_id 
            left join map_sources as grand_parent on grand_parent.id = parent.parent_id 
            where map_sources.id = :id
                ";
            $sql_data = array(
                ":id" => $id,
            );
            $columns = "map_sources.*,parent.name as parent_name,grand_parent.name as grand_parent_name";
            $find = $this->common->retriever("map_sources",$columns,$sql,$sql_data);
            return $find;

        }
        function map_source_by_dependency($dependency){
            $sql = " left join map_sources as  parent on parent.id = map_sources.parent_id 
            left join map_sources as grand_parent on grand_parent.id = parent.parent_id 
            where map_sources.dependency = :dependency
                ";
            $sql_data = array(
                ":dependency" => $dependency,
            );
            $columns = "map_sources.*,parent.name as parent_name,grand_parent.name as grand_parent_name";
            $find = $this->common->retriever("map_sources",$columns,$sql,$sql_data);
            return $find;

        }


        function accounts_sub_categories_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );

            $accounts_map_info = $this->common->session_accounts_map_info();
            $accounts_map = $accounts_map_info['accounts_map'];
            if (!$accounts_map){
                $return_object['errors'][] = "Accounts map not set";
            }
            else{
                $sql = " left join map_sources as parent on parent.id = map_sources.parent_id and parent.active = :parent_active 
                left join accounts_categories on accounts_categories.id = map_sources.category_id 
                left join accounts_maps on accounts_maps.accounts_category = accounts_categories.id 
                where parent.parent_id = :empty_parent and map_sources.active = :active and accounts_maps.id = :accounts_map and 
                map_sources.source_type = :source_type 
                ";
                $sql_data = array(
                    ":parent_active" => 1,
                    ":active" => 1,
                    ":empty_parent" => 0,
                    ":accounts_map" => $accounts_map,
                    ":source_type" => "account",
                );
                $columns = "map_sources.*,parent.name as parent_name";
                $accounts_data = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
                $return_object['find_data'] = $accounts_data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function sales_taxes_category_id(){
            $id = 0;
            $accounts_sub_categories = $this->accounts_sub_categories_data();
            if (isset($accounts_sub_categories['find_data'])){
                $accounts_sub_categories = $accounts_sub_categories['find_data'];
                foreach ($accounts_sub_categories as $category){
                    if (strtolower($category['name']) == 'sales taxes' and strtolower($category['parent_name']) == 'liabilities'){
                        $id = $category['id'];
                        break;
                    }
                }
            }

            return $id;
        }
        function stock_category_id(){
            $id = 0;
            $accounts_sub_categories = $this->accounts_sub_categories_data();
            if (isset($accounts_sub_categories['find_data'])){
                $accounts_sub_categories = $accounts_sub_categories['find_data'];
                foreach ($accounts_sub_categories as $category){
                    if (strtolower($category['name']) == 'stock' and strtolower($category['parent_name']) == 'assets'){
                        $id = $category['id'];
                        break;
                    }
                }
            }

            return $id;
        }
        function reserve_stock_category_id(){
            $id = 0;
            $accounts_sub_categories = $this->accounts_sub_categories_data();
            if (isset($accounts_sub_categories['find_data'])){
                $accounts_sub_categories = $accounts_sub_categories['find_data'];
                foreach ($accounts_sub_categories as $category){
                    if (strtolower($category['name']) == 'reserve stock' and strtolower($category['parent_name']) == 'assets'){
                        $id = $category['id'];
                        break;
                    }
                }
            }

            return $id;
        }




        function settings_business_category($id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
                "software_info" => array(),
            );
            $software_info = $this->software_info(true);
            $sql = "where id = :id";
            $sql_data = array(
                ":id" => $id,
            );
            $business_category = $this->common->retriever("business_categories","*",$sql,$sql_data);
            if ($business_category){
                $software_info = array_merge($software_info,json_decode($business_category['settings'],true));
                $return_object['software_info'] = $software_info;
                $return_object['name'] = $business_category['name'];
                $return_object['accounts_map'] = $business_category['accounts_map'];
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function software_info_without_error($need = array(),$connection_object=null){
            $software_info = $this->software_info(false,false,$need,false,true,$connection_object);
            return $software_info;
        }
        function accounts_ids_info($ids){
            $join_ids = $this->common->sql_in_maker($ids);
            $sql = " left join map_sources as parent on parent.id = map_sources.parent_id 
            left join map_sources as grand_parent on grand_parent.id = parent.parent_id 
            where map_sources.id in($join_ids) 
            ";
            $sql_data = array();
            $columns = "map_sources.*,parent.name as parent_name,grand_parent.name as grand_parent_name";
            $accounts = $this->common->retriever("map_sources",$columns,$sql,$sql_data,true);
            return $accounts;
        }
        function report_data_by_account_param($account_names,$start_date,$end_date,$account_ids=false,$names_is_parents=false,$branch_id="",$amount_as_negative=true,$user_id="",$options=array(),$report_type=""){
            $result = array();
            $default_options = array(
                "start_time" => "",
                "end_time" => "",
                "by_time" => false,
                "document_id" => null,
                "ending_balance_calculate" => true,
            );
            $options = array_merge($default_options,$options);
            $sql = " inner join documents on documents.document_id = accounts.document_id and documents.active = '1' 
                
                left join map_sources on accounts.account_source = map_sources.id and map_sources.active = '1' 
                left join map_sources as parent on parent.id = map_sources.parent_id 
                left join map_sources as grand_parent on grand_parent.id = parent.parent_id 
                left join map_sources as document_sources on accounts.document_source  = document_sources.id 
                left join map_sources as document_source_parent on document_sources.parent_id  = document_source_parent.id 
                
                where accounts.id > :initial_id and accounts.amount != :empty_amount 
                
                ";

            $sql_data = array(
                ":initial_id" => 0,
                ":empty_amount" => 0,
            );
            if ($report_type){
                $sql .= " and accounts.method = :method ";
                $sql_data[':method'] = $report_type;
            }

            if ($branch_id){
                $sql .= " and accounts.branch_id = :branch_id ";
                $sql_data[':branch_id'] = $branch_id;
            }
            if ($names_is_parents){
                if ($account_ids){
                    $join_names = $this->common->sql_in_maker($account_names);
                    $sql .= " and parent.id in($join_names) ";
                }
                else{
                    $join_names = $this->common->sql_in_maker($account_names);
                    $sql .= " and parent.name in($join_names) ";
                }
            }
            else{
                if ($account_ids){
                    $join_names = $this->common->sql_in_maker($account_names);
                    $sql .= " and map_sources.id in($join_names) ";
                }
                else{
                    $join_names = $this->common->sql_in_maker($account_names);
                    $sql .= " and map_sources.name in($join_names) ";
                }
            }

            if ($options['by_time']){
                if ($options['start_time']){
                    $sql .= " and accounts.time >= :start_time ";
                    $sql_data[':start_time'] = $options['start_time'];
                }
                if ($options['end_time']){
                    $sql .= " and accounts.time >= :end_time ";
                    $sql_data[':end_time'] = $options['end_time'];
                }
                if ($options['ending_balance_calculate']){
                    $sql .= " and accounts.ending_balance_calculate = :calculate ";
                    $sql_data[':calculate'] = 0;
                }

            }
            else{
                $sql .= " and DATE(accounts.time)>=:start_date and DATE(accounts.time)<=:end_date ";
                $sql_data[':start_date'] = $start_date;
                $sql_data[':end_date'] = $end_date;
            }


            if ($user_id){
                if (gettype($user_id) == "array"){
                    $join_user_ids = $this->common->sql_in_maker($user_id);
                    $sql .= " and accounts.source_id in($join_user_ids) ";
                }
                else{
                    $sql .= " and accounts.source_id = :source_id ";
                    $sql_data[':source_id'] = $user_id;
                }

            }

            if ($options['document_id']){
                $sql .= " and accounts.document_id = :document_id ";
                $sql_data[':document_id'] = $options['document_id'];
            }
            $sql .= " group by accounts.id ";
//            $sql .= " order by accounts.id desc ";

            $columns = "accounts.*,map_sources.name,document_sources.transaction_type,map_sources.parent_id,
                parent.name as parent_name,grand_parent.name as grand_parent_name,document_source_parent.comment as transaction_name,
                documents.member_id as document_member_id,documents.type_option as document_type_option,documents.type as document_type,
                accounts.note as event_comment";
            $result = $this->common->retriever("accounts",$columns,$sql,$sql_data,true);

            $customize_list = array();
            foreach ($result as $index => $item){
                $amount = $item['amount'];
                $transaction_type = $item['transaction_type'];
                if ($amount_as_negative){
                    if ($transaction_type == "debit"){
                        $amount = $this->common->negative_number($amount);
                    }
                }

                $item['amount'] = $this->common->amount($amount);
                $customize_list[] = $item;

            }
            $result = $customize_list;
            return $result;
        }

        function profit_and_loss_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->profit_loss_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{
                    $calculative_account_ids = array();
                    $account_types_data = $this->accounts_types_data();
                    $account_types_data = $account_types_data['find_data'];
                    $account_ids_by_heads = array(
                        "income" => array(),
                        "cost_of_goods_sold" => array(),
                        "operating_expense" => array(),
                    );
                    foreach ($account_types_data as $account){
                        $account_name = $account['name'];
                        $account_id = $account['id'];
                        $parent_name = $account['parent_name'];
                        $grand_parent_name = $account['grand_parent_name'];
                        if (strtolower($grand_parent_name) == "income"){
                            $calculative_account_ids[] = $account_id;
                            $account_ids_by_heads['income'][] = $account_id;
                        }
                        elseif (strtolower($grand_parent_name) == "expenses" and strtolower($parent_name) == "operating expense"){
                            $calculative_account_ids[] = $account_id;
                            $account_ids_by_heads['operating_expense'][] = $account_id;
                        }
                        elseif (strtolower($grand_parent_name) == "expenses" and strtolower($parent_name) == "cost of goods sold"){
                            $calculative_account_ids[] = $account_id;
                            $account_ids_by_heads['cost_of_goods_sold'][] = $account_id;
                        }

                    }

                    //// the rule of profit and loss report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$calculative_account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$calculative_account_ids,$start_date,$report_type);
                    $summery_data = array(
                        "income" => 0,
                        "operating_expense" => 0,
                        "cost_of_goods_sold" => 0,
                    );
                    $details_data = array(
                        "income" => array(),
                        "cost_of_goods_sold" => array(),
                        "operating_expense" => array(),
                    );

                    foreach ($account_ids_by_heads as $head => $ids){
                        $head_total = 0;
                        foreach ($ids as $account_id){
                            $account_info = $common->filter_in_array($account_types_data,array(
                                "id" => $account_id
                            ),false);
                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $last_amount = $this->total_amount_for_report($filter_last_data);

                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $start_amount = $this->total_amount_for_report($filter_start_data);
                            $account_total = $last_amount - $start_amount;
                            $head_total += $account_total;
                            if ($account_total){
                                $details_data[$head][] = array(
                                    "id" => $account_id,
                                    "amount" => $account_total,
                                    "name" => $account_info['name']
                                );
                            }

                        }
                        $summery_data[$head] = $head_total;
                    }
                    $return_object['summery_data'] = $summery_data;
                    $details_data['cogs'] = $details_data['cost_of_goods_sold'];
                    $return_object['details'] = $details_data;

                    ///equation of gross profit (total income - cogs)
                    $total_income = $summery_data['income'];
                    $total_cogs = $summery_data['cost_of_goods_sold'];
                    $total_operating_expense = $summery_data['operating_expense'];
                    $gross_profit = $total_income - $total_cogs;
                    ///equation of loss profit (total income - cogs - operating expense)
                    $net_profit = $total_income - $total_cogs - $total_operating_expense;
                    /// percent of gross profit
                    $gross_profit_percent = "0%";

                    if ($common->is_divisional($gross_profit,$total_income)){
                        $gross_profit_percent = ($gross_profit / $total_income) * 100;
                        $gross_profit_percent = $common->amount($gross_profit_percent);
                        $gross_profit_percent .= "%";
                    }
                    /// percent of net profit
                    $net_profit_percent = "0%";

                    if ($common->is_divisional($net_profit,$total_income)){
                        $net_profit_percent = ($net_profit / $total_income) * 100;
                        $net_profit_percent = $common->amount($net_profit_percent);
                        $net_profit_percent .= "%";
                    }

                    $return_object['equation'] = array(
                        "total_income" => $common->amount($total_income),
                        "total_cogs" => $common->amount($total_cogs),
                        "total_operating_expense" => $common->amount($total_operating_expense),
                        "net_profit" => $common->amount($net_profit),
                        "gross_profit" => $common->amount($gross_profit),
                        "net_profit_percent" => $net_profit_percent,
                        "gross_profit_percent" => $gross_profit_percent,
                    );
                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function total_amount_for_report($sources){
            $total_amount = 0;
            foreach ($sources as $source){
                $amount = $source['amount'];

                $total_amount += $amount;
            }
            return $total_amount;
        }

        function balance_sheet_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->balance_sheet_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{

                    $balance_sheet_template = $this->balance_sheet_template();
                    $balance_sheet_template = $balance_sheet_template['balance_sheet_template'];
                    $account_ids = array();
                    foreach ($balance_sheet_template as $field){

                        $keys = array_keys($field);
                        $account_ids = array_merge($account_ids,$field[$keys[1]]);
                    }

                    $account_types_data = $this->accounts_types_data();
                    $account_types_data = $account_types_data['find_data'];


                    $total_bank_and_cash = 0;
                    $total_accounts_receivable = 0;
                    $total_accounts_payable = 0;


                    //// the rule of profit and loss report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$start_date,$report_type);

                    //// profit and loss report by above request information
                    $profit_and_loss_data = array(
                        "current_range" => array(
                            "title" => "Profit between ".$return_object['date_range_string'],
                            "amount" => 0,
                            "link" => "#"
                        ),
                        "prior_range" => array(
                            "title" => "Profit for all prior years",
                            "amount" => 0,
                            "link" => "#"
                        ),

                    );
                    $profit_by_above = $this->profit_and_loss_report_data();
                    if (isset($profit_by_above['equation'])){
                        $profit_and_loss_data['current_range']['amount'] = $profit_by_above['equation']['net_profit'];
                        $above_link = "profit-and-loss-report/";
                        $above_link .= $profit_by_above['report_type']."/";
                        $above_link .= $profit_by_above['start_date']."/";
                        $above_link .= $profit_by_above['end_date']."/";
                        $above_link .= $profit_by_above['branch_id']."";
                        $profit_and_loss_data['current_range']['link'] = $above_link;
                    }
                    $above_year = $common->text_date_time("Y",$start_date." 00:00:00") - 1;
                    $prior_year_start_date = $above_year."-01-01";
                    $prior_year_end_date = $common->last_date_of_date($above_year."-12-01");
                    $_REQUEST['start_date'] = $prior_year_start_date;
                    $_REQUEST['end_date'] = $prior_year_end_date;
                    $profit_by_prior_years = $this->profit_and_loss_report_data();
                    if (isset($profit_by_prior_years['equation'])){
                        $profit_and_loss_data['prior_range']['amount'] = $profit_by_prior_years['equation']['net_profit'];
                        $prior_year_link = "profit-and-loss-report/";
                        $prior_year_link .= $profit_by_prior_years['report_type']."/";
                        $prior_year_link .= $profit_by_prior_years['start_date']."/";
                        $prior_year_link .= $profit_by_prior_years['end_date']."/";
                        $prior_year_link .= $profit_by_prior_years['branch_id']."";
                        $profit_and_loss_data['prior_range']['link'] = $prior_year_link;
                    }

                    foreach ($balance_sheet_template as $index => $field){
                        $keys = array_keys($field);
                        $field_key = $keys[1];
                        $account_ids = $field[$field_key];
                        $head_total = 0;
                        $balance_sheet_template[$index]['account_values'] = array();
                        foreach ($account_ids as $account_id){

                            $account_info = $common->filter_in_array($account_types_data,array(
                                "id" => $account_id
                            ),false);
                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $last_amount = $this->total_amount_for_report($filter_last_data);

                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $start_amount = $this->total_amount_for_report($filter_start_data);
                            $account_total = $last_amount - $start_amount;
                            $head_total += $account_total;
                            if ($account_total){
                                $balance_sheet_template[$index]['account_values'][] = array(
                                    "id" => $account_id,
                                    "amount" => $common->amount($account_total),
                                    "name" => $account_info['name']
                                );
                            }

                            if (strtolower($account_info['name']) == 'accounts receivable' ){
                                $total_accounts_receivable = $common->amount($account_total);
                            }
                            elseif (strtolower($account_info['name']) == 'accounts payable' ){
                                $total_accounts_payable = $common->amount($account_total);
                            }
                        }

                        /// distribution profit loss data in template
                        if ($field_key == "retained_earnings"){
                            $prior_year_range_amount = $profit_and_loss_data['prior_range']['amount'];
                            $current_range_amount = $profit_and_loss_data['current_range']['amount'];
                            if ($common->number($prior_year_range_amount)){
                                $balance_sheet_template[$index]['account_values'][] = array(
                                    "id" => 'manual',
                                    "amount" => $common->amount($prior_year_range_amount),
                                    "name" => $profit_and_loss_data['prior_range']['title'],
                                    "link" => $profit_and_loss_data['prior_range']['link'],
                                );
                                $head_total += $prior_year_range_amount;
                            }
                            if ($common->number($current_range_amount)){
                                $balance_sheet_template[$index]['account_values'][] = array(
                                    "id" => 'manual',
                                    "amount" => $common->amount($current_range_amount),
                                    "name" => $profit_and_loss_data['current_range']['title'],
                                    "link" => $profit_and_loss_data['current_range']['link'],
                                );
                                $head_total += $current_range_amount;
                            }
                        }
                        $balance_sheet_template[$index]['field_total'] = $head_total;
                        $balance_sheet_template[$index]['key'] = $field_key;
                    }



                    $main_heads = array("assets","liabilities","equity");
                    $summery = array(

                    );

                    foreach ($main_heads as $head){
                        $filter_head_fields = $common->filter_in_array($balance_sheet_template,array(
                            "parent" => $head
                        ));
                        $total_heads = 0;
                        $head_fields = array();
                        foreach ($filter_head_fields as $field){
                            $total_heads += $field['field_total'];

                            $head_fields[] = array(
                                "name" => $common->readable_text($field['key']),
                                "label" => $field['key'],
                                "amount" => $common->amount($field['field_total']),
                                "account_values" => $field['account_values'],
                            );
                            if ($field['key'] == "bank_and_cash"){
                                $total_bank_and_cash += $common->amount($field['field_total']);
                            }
                        }
                        $head_info = array(
                            "name" => $common->readable_text($head),
                            "label" => $head,
                            "amount" => $common->amount($total_heads),
                            "fields" => $head_fields
                        );
                        $summery[] = $head_info;

                    }

                    $return_object['summery'] = $summery;

                    //equation rule Bank and cash + To be received - To be paid out = net amount
                    $return_object['equation'] = array(
                        "bank_and_cash" => $total_bank_and_cash,
                        "to_be_received" => $total_accounts_receivable,
                        "to_be_paid_out" => $total_accounts_payable,
                        "net_amount" => $total_bank_and_cash + $total_accounts_receivable - $total_accounts_payable,
                    );

                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function account_balances_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->account_balances_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $software_info = $this->software_info_without_error(array("basic" => true));
                $accounts_map = $software_info['accounts_map'];
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{
                    $root_parents_heads = array("assets","liabilities","equity","income","expenses");
                    $root_parents = array(
                    );
                    foreach ($root_parents_heads as $head){
                        $root_parents[] = array(
                            "key" => $head,
                            "name" => $common->readable_text($head),
                            "account_ids" => array()
                        );
                    }
                    $account_types_data = $this->accounts_types_data(false);
                    $account_types_data = $account_types_data['find_data'];
                    $account_ids = array();
                    foreach ($account_types_data as $account){
                        $grand_parent_name = $account['grand_parent_name'];
                        $account_id = $account['id'];
                        $account_ids[] = $account_id;
                        foreach ($root_parents_heads as $index => $head){
                            if (strtolower($grand_parent_name) == $head ){
                                $root_parents[$index]['account_ids'][] = $account_id;
                            }
                        }
                    }

                    $total_debit = 0;
                    $total_credit = 0;

                    //// the rule of profit and loss report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$start_date,$report_type);

                    $starting_balance_date = $common->next_time(-1,0,0,"Y-m-d",$start_date." 00:00:00");
                    $starting_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$starting_balance_date,$report_type);

                    foreach ($root_parents as $index => $field){
                        $account_ids = $field['account_ids'];
                        $parent_total_ending_balance = 0;
                        $parent_total_starting_balance = 0;
                        $parent_total_debit = 0;
                        $parent_total_credit = 0;
                        $parent_total_movement = 0;
                        $root_parents[$index]['account_values'] = array();
                        foreach ($account_ids as $account_id){

                            $ending_balance = 0;
                            $debit = 0;
                            $credit = 0;
                            $account_info = $common->filter_in_array($account_types_data,array(
                                "id" => $account_id
                            ),false);

                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            foreach ($filter_last_data as $last_data){
                                $line_amount = $last_data['amount'];
                                $line_credit = $last_data['total_credit'];
                                $line_debit = $last_data['total_debit'];

                                $ending_balance += $line_amount;
                                $credit += $line_credit;
                                $debit += $line_debit;
                            }

                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            foreach ($filter_start_data as $start_data){
                                $line_amount = $start_data['amount'];
                                $line_credit = $start_data['total_credit'];
                                $line_debit = $start_data['total_debit'];

                                $ending_balance -= $line_amount;
                                $credit -= $line_credit;
                                $debit -= $line_debit;
                            }

                            if ($ending_balance){
                                $net_movement = 0;
                                $filter_starting_data = $common->filter_in_array($starting_balance_data,array(
                                    "account_id" => $account_id
                                ));
                                $starting_balance = $this->total_amount_for_report($filter_starting_data);


                                $grand_parent_name = $account_info['grand_parent_name'];
                                if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                    $net_movement += $debit - $credit;
                                }
                                else{
                                    $net_movement += $credit - $debit;
                                }

                                $root_parents[$index]['account_values'][] = array(
                                    "id" => $account_id,
                                    "ending_balance" => $common->amount($ending_balance),
                                    "name" => $account_info['name'],
                                    "debit" => $common->amount($debit),
                                    "credit" => $common->amount($credit),
                                    "net_movement" => $common->amount($net_movement),
                                    "starting_balance" => $common->amount($starting_balance),
                                );

                                $parent_total_ending_balance += $ending_balance;
                                $parent_total_credit += $credit;
                                $parent_total_debit += $debit;
                                $parent_total_movement += $net_movement;
                                $parent_total_starting_balance += $starting_balance;

                                $total_debit += $debit;
                                $total_credit += $credit;
                            }

                        }

                        $root_parents[$index]['total_credit'] = $common->amount($parent_total_credit);
                        $root_parents[$index]['total_debit'] = $common->amount($parent_total_debit);
                        $root_parents[$index]['total_movement'] = $common->amount($parent_total_movement);
                        $root_parents[$index]['total_starting_balance'] = $common->amount($parent_total_starting_balance);
                        $root_parents[$index]['total_ending_balance'] = $common->amount($parent_total_ending_balance);
                    }

                    $return_object['rows'] = $root_parents;
                    $return_object['equation'] = array(
                        "total_debit" => $common->amount($total_debit),
                        "total_credit" => $common->amount($total_credit),
                    );
                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }

        function cash_flow_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->cash_flow_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "cash_equivalent";

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{

                    $cash_flow_template = $this->cash_flow_template();
                    $cash_flow_template = $cash_flow_template['cash_flow_template'];
                    $account_ids = array();
                    foreach ($cash_flow_template as $field){
                        $keys = array_keys($field);
                        $account_ids = array_merge($account_ids,$field[$keys[1]]);
                    }

                    $account_types_data = $this->accounts_types_data();
                    $account_types_data = $account_types_data['find_data'];


                    $gross_cash_inflow = 0;
                    $gross_cash_outflow = 0;
                    $total_starting_balance = 0;
                    $total_ending_balance = 0;
                    $net_cash_change = 0;

                    $bank_cashes_accounts_ids = array();
                    foreach ($account_types_data as $account){
                        $parent_name = $account['parent_name'];
                        $grand_parent_name = $account['grand_parent_name'];
                        if (strtolower($grand_parent_name) == "assets" and strtolower($parent_name ) == "bank and cash" ){
                            $bank_cashes_accounts_ids[] = $account['id'];
                        }
                    }
                    $account_ids = array_merge($account_ids,$bank_cashes_accounts_ids);

                    //// the rule in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$start_date,$report_type);



                    $inflow_serialize_data = array();
                    $outflow_serialize_data = array();
                    foreach ($cash_flow_template as $index => $field){
                        $keys = array_keys($field);
                        $field_key = $keys[1];
                        $account_ids = $field[$field_key];
                        $head_total = 0;
                        $cash_flow_template[$index]['account_values'] = array();
                        $account_total = 0;
                        foreach ($account_ids as $account_id){
                            $account_debit = 0;
                            $account_credit = 0;
                            $account_info = $common->filter_in_array($account_types_data,array(
                                "id" => $account_id
                            ),false);
                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            foreach ($filter_last_data as $line_data){
                                $account_credit += $line_data['total_credit'];
                                $account_debit += $line_data['total_debit'];
                                $account_total += $line_data['amount'];
                            }

                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            foreach ($filter_start_data as $line_data){
                                $account_credit -= $line_data['total_credit'];
                                $account_debit -= $line_data['total_debit'];
                                $account_total -= $line_data['amount'];
                            }
                            $grand_parent_name = $account_info['grand_parent_name'];
                            if ($account_total){
                                if ($account_credit and $account_debit){
                                    if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($account_debit),
                                            "name" => $account_info['name']." in",
                                            "flow_type" => 'in',
                                        );
                                        $gross_cash_inflow += $account_debit;
                                        $head_total += $account_debit;
                                        $inflow_serialize_data[] = $account_debit;
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($common->negative_number($account_credit)),
                                            "name" => $account_info['name']." out",
                                            "flow_type" => 'out',
                                        );
                                        $gross_cash_outflow += $account_credit;
                                        $head_total -= $account_credit;
                                        $outflow_serialize_data[] = $account_credit;

                                    }
                                    else{
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($account_credit),
                                            "name" => $account_info['name']." in",
                                            "flow_type" => 'in',
                                        );
                                        $gross_cash_inflow += $account_credit;
                                        $head_total += $account_credit;
                                        $inflow_serialize_data[] = $account_credit;

                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($common->negative_number($account_debit)),
                                            "name" => $account_info['name']." out",
                                            "flow_type" => 'out',
                                        );
                                        $gross_cash_outflow += $account_debit;
                                        $head_total -= $account_debit;
                                        $outflow_serialize_data[] = $account_debit;
                                    }

                                }
                                elseif ($account_debit){
                                    if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($account_debit),
                                            "name" => $account_info['name']."",
                                            "flow_type" => 'in',
                                        );
                                        $gross_cash_inflow += $account_debit;
                                        $head_total += $account_debit;
                                        $inflow_serialize_data[] = $account_debit;
                                    }
                                    else{
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($common->negative_number($account_debit)),
                                            "name" => $account_info['name']."",
                                            "flow_type" => 'out',
                                        );
                                        $gross_cash_outflow += $account_debit;
                                        $head_total += $common->negative_number($account_debit);
                                        $outflow_serialize_data[] = $account_debit;
                                    }
                                }
                                elseif ($account_credit){
                                    if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($common->negative_number($account_credit)),
                                            "name" => $account_info['name']."",
                                            "flow_type" => 'out',
                                        );
                                        $gross_cash_outflow += $account_credit;
                                        $head_total += $common->negative_number($account_credit);
                                        $outflow_serialize_data[] = $account_credit;
                                    }
                                    else{
                                        $cash_flow_template[$index]['account_values'][] = array(
                                            "id" => $account_id,
                                            "amount" => $common->amount($account_credit),
                                            "name" => $account_info['name']."",
                                            "flow_type" => 'in',
                                        );
                                        $gross_cash_inflow += $account_credit;
                                        $head_total += $account_credit;
                                        $inflow_serialize_data[] = $account_credit;
                                    }
                                }

                            }



                        }

                        $cash_flow_template[$index]['field_total'] = $head_total;
                        $cash_flow_template[$index]['key'] = $field_key;
                    }



                    $main_heads = array("operating_activities","investing_activities","financing_activities");
                    $summery = array(

                    );

                    foreach ($main_heads as $head){
                        $filter_head_fields = $common->filter_in_array($cash_flow_template,array(
                            "parent" => $head
                        ));
                        $total_heads = 0;
                        $head_fields = array();
                        foreach ($filter_head_fields as $field){
                            $total_heads += $field['field_total'];
                            $head_fields[] = array(
                                "name" => $common->readable_text($field['key']),
                                "label" => $field['key'],
                                "amount" => $common->amount($field['field_total']),
                                "account_values" => $field['account_values'],
                            );
                        }
                        $head_info = array(
                            "name" => $common->readable_text($head),
                            "label" => $head,
                            "amount" => $common->amount($total_heads),
                            "fields" => $head_fields
                        );
                        $summery[] = $head_info;

                    }

                    $return_object['summery'] = $summery;


                    $starting_balance_rows = array();
                    $ending_balance_rows = array();

                    foreach ($bank_cashes_accounts_ids as $account_id){
                        $account_info = $common->filter_in_array($account_types_data,array(
                            "id" => $account_id
                        ),false);
                        $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));
                        $ending_amount = $this->total_amount_for_report($filter_last_data);

                        $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));
                        $starting_amount = $this->total_amount_for_report($filter_start_data);

                        $total_starting_balance += $starting_amount;
                        $total_ending_balance += $ending_amount;
                        $starting_balance_rows[] = array(
                            "id" => $account_id,
                            "amount" => $common->amount($starting_amount),
                            "name" => $account_info['name'],
                        );
                        $ending_balance_rows[] = array(
                            "id" => $account_id,
                            "amount" => $common->amount($ending_amount),
                            "name" => $account_info['name'],
                        );
                    }
                    $net_cash_change = $gross_cash_inflow - $gross_cash_outflow;
                    $return_object['equation'] = array(
                        "starting_balance_rows" => $starting_balance_rows,
                        "ending_balance_rows" => $ending_balance_rows,
                        "total_starting_balance" => $common->amount($total_starting_balance),
                        "total_ending_balance" => $common->amount($total_ending_balance),
                        "gross_cash_inflow" => $common->amount($gross_cash_inflow),
                        "gross_cash_outflow" => $common->amount($gross_cash_outflow),
                        "net_cash_change" => $common->amount($net_cash_change),
                    );
                    $return_object['serialize_data'] = array(
                        "inflow" => $inflow_serialize_data,
                        "outflow" => $outflow_serialize_data,
                    );


                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function trial_balance_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->trial_balance_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{
                    //// profit and loss report by above request information
                    $profit_and_loss_data = array(
                        "prior_range" => array(
                            "title" => "Profit for all prior years",
                            "amount" => 0,
                            "link" => "#"
                        ),

                    );

                    $above_year = $common->text_date_time("Y",$start_date." 00:00:00") - 1;
                    $prior_year_start_date = $above_year."-01-01";
                    $prior_year_end_date = $common->last_date_of_date($above_year."-12-01");
                    $_REQUEST['start_date'] = $prior_year_start_date;
                    $_REQUEST['end_date'] = $prior_year_end_date;
                    $profit_by_prior_years = $this->profit_and_loss_report_data();
                    if (isset($profit_by_prior_years['equation'])){
                        $profit_and_loss_data['prior_range']['amount'] = $profit_by_prior_years['equation']['net_profit'];
                        $prior_year_link = "profit-and-loss-report/";
                        $prior_year_link .= $profit_by_prior_years['report_type']."/";
                        $prior_year_link .= $profit_by_prior_years['start_date']."/";
                        $prior_year_link .= $profit_by_prior_years['end_date']."/";
                        $prior_year_link .= $profit_by_prior_years['branch_id']."";
                        $profit_and_loss_data['prior_range']['link'] = $prior_year_link;
                    }


                    $account_ids = array();

                    $account_types_data = $this->accounts_types_data(false);
                    $account_types_data = $account_types_data['find_data'];
                    $accounts_root_parents = array(
                        array("label" =>"assets","account_ids" => array()),
                        array("label" => "liabilities","account_ids" => array()),
                        array("label" => "equity", "account_ids" => array()),
                        array("label" => "income", "account_ids" => array()),
                        array("label" => "expenses", "account_ids" => array())
                    );
                    foreach ($account_types_data as $account){
                        $account_ids[] = $account['id'];
                        foreach ($accounts_root_parents as $index => $parent){
                            $head = $parent['label'];
                            if ($head == strtolower($account['grand_parent_name'])){
                                $accounts_root_parents[$index]['account_ids'][] = $account['id'];
                            }
                        }
                    }


                    $total_credit = 0;
                    $total_debit = 0;


                    //// the rule of profit and loss report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$start_date,$report_type);

                    foreach ($accounts_root_parents as $index => $field){
                        $field_key = $field['label'];
                        $account_ids = $field['account_ids'];
                        $credit_head_total = 0;
                        $debit_head_total = 0;
                        $accounts_root_parents[$index]['account_values'] = array();
                        foreach ($account_ids as $account_id){

                            $account_info = $common->filter_in_array($account_types_data,array(
                                "id" => $account_id
                            ),false);
                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $last_amount = $this->total_amount_for_report($filter_last_data);


                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id
                            ));
                            $start_amount = $this->total_amount_for_report($filter_start_data);
                            $account_total = $last_amount - $start_amount;

                            if ($account_total){
                                $debit = 0;
                                $credit = 0;
                                $calculate_side = "debit";

                                if (($field_key == "assets" or $field_key == "expenses") and $account_total < 0){
                                    $calculate_side = "credit";
                                }
                                elseif(($field_key == "liabilities" or $field_key == "equity" or $field_key == "income") and $account_total > 0){
                                    $calculate_side = "credit";
                                }
                                $account_total = abs($account_total);
                                if ($calculate_side == "debit"){
                                    $debit += $account_total;
                                    $debit_head_total += $account_total;
                                    $total_debit += $account_total;
                                }
                                else{
                                    $credit += $account_total;
                                    $credit_head_total += $account_total;
                                    $total_credit += $account_total;
                                }
                                $accounts_root_parents[$index]['account_values'][] = array(
                                    "id" => $account_id,
                                    "name" => $account_info['name'],
                                    "debit" => $common->amount($debit),
                                    "credit" => $common->amount($credit),
                                );
                            }

                        }

                        /// distribution profit loss data in template
                        if ($field_key == "equity"){
                            $prior_year_range_amount = $profit_and_loss_data['prior_range']['amount'];
                            if ($common->number($prior_year_range_amount)){
                                $debit = 0;
                                $credit = 0;
                                $calculate_side = "debit";

                                if (($field_key == "assets" or $field_key == "expenses") and $prior_year_range_amount < 0){
                                    $calculate_side = "credit";
                                }
                                elseif(($field_key == "liabilities" or $field_key == "equity" or $field_key == "income") and $prior_year_range_amount > 0){
                                    $calculate_side = "credit";
                                }
                                $prior_year_range_amount = abs($prior_year_range_amount);
                                if ($calculate_side == "debit"){
                                    $debit += $prior_year_range_amount;
                                    $debit_head_total += $prior_year_range_amount;
                                    $total_debit += $prior_year_range_amount;
                                }
                                else{
                                    $credit += $prior_year_range_amount;
                                    $credit_head_total += $prior_year_range_amount;
                                    $total_credit += $prior_year_range_amount;
                                }

                                $accounts_root_parents[$index]['account_values'][] = array(
                                    "id" => 'manual',
                                    "name" => $profit_and_loss_data['prior_range']['title'],
                                    "link" => $profit_and_loss_data['prior_range']['link'],
                                    "debit" => $common->amount($debit),
                                    "credit" => $common->amount($credit),
                                );
                            }

                        }
                        $accounts_root_parents[$index]['credit_total'] = $common->amount($credit_head_total);
                        $accounts_root_parents[$index]['debit_total'] = $common->amount($debit_head_total);
                        $accounts_root_parents[$index]['name'] = $common->readable_text($field_key);
                    }




                    $return_object['details'] = $accounts_root_parents;

                    $return_object['total_debit'] = $common->amount($total_debit);
                    $return_object['total_credit'] = $common->amount($total_credit);

                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function sales_taxes_report_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->sales_taxes_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['start_date_string'] = $start_date_string;
                $return_object['end_date_string'] = $end_date_string;
                $return_object['report_type'] = $report_type;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                try{
                    $account_ids = array();
                    $account_types_data = $this->accounts_types_data(false);
                    $account_types_data = $account_types_data['find_data'];
                    $accounts_root_parents = array(
                        array("label" =>"assets","account_ids" => array()),
                        array("label" => "liabilities","account_ids" => array()),
                        array("label" => "equity", "account_ids" => array()),
                        array("label" => "income", "account_ids" => array()),
                        array("label" => "expenses", "account_ids" => array())
                    );
                    foreach ($account_types_data as $account){
                        if (strtolower($account['parent_name']) == 'sales taxes' and strtolower($account['grand_parent_name']) == 'liabilities'){
                            $account_ids[] = $account['id'];
                        }
                    }

                    //// the rule of profit and loss report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$end_date,$report_type);
                    $start_date_ending_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$start_date,$report_type);
                    $starting_balance_date = $common->next_time(-1,0,0,"Y-m-d",$start_date." 00:00:00");
                    $starting_balance_data = $common->ending_balances(array(),$branch_id,$account_ids,$starting_balance_date,$report_type);

                    $sales_and_purchases = array(
                        "rows" => array(),
                        "account_ids" => $account_ids,
                    );
                    $payment_and_balance_owning = array(
                        "rows" => array(),
                    );

                    $document_source_ids = array();
                    foreach ($account_ids as $account_id){
                        $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));
                        foreach ($filter_last_data as $last_data){
                            $document_source_wise_data = json_decode($last_data['document_source_wise_total'],true);
                            if (gettype($document_source_wise_data) == 'array'){
                                $document_source_ids = array_merge($document_source_ids,array_keys($document_source_wise_data));
                            }

                        }

                        $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));
                        foreach ($filter_start_data as $start_data){
                            $document_source_wise_data = json_decode($start_data['document_source_wise_total'],true);
                            if (gettype($document_source_wise_data) == 'array') {
                                $document_source_ids = array_merge($document_source_ids,array_keys($document_source_wise_data));
                            }
                        }
                    }

                    $join_document_source_ids = $common->sql_in_maker($document_source_ids);
                    $document_source_list = $common->retriever("map_sources","*","where id in($join_document_source_ids)",array(),true);

                    $total_sale_tax = 0;
                    $total_purchase_tax = 0;
                    $total_net_tax_owning = 0;

                    $total_starting_balance = 0;
                    $total_payment_tax_owning = 0;
                    $total_government_payment = 0;
                    $total_ending_balance = 0;
                    foreach ($account_ids as $account_id){
                        /// rule is last amount - start amount

                        $sale_tax = 0;
                        $purchase_tax = 0;
                        $sale_subjective = 0;
                        $purchase_subjective = 0;
                        $government_payment = 0;
                        $account_info = $common->filter_in_array($account_types_data,array(
                            "id" => $account_id
                        ),false);
                        $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));

                        foreach ($filter_last_data as $last_data){
                            $document_source_wise_data = json_decode($last_data['document_source_wise_total'],true);
                            if (gettype($document_source_wise_data) == 'array'){
                                foreach ($document_source_wise_data as $key => $info){

                                    $document_source_info = $common->filter_in_array($document_source_list,array(
                                        "id" => $key
                                    ),false);
                                    if ($document_source_info){
                                        $additional_name = $document_source_info['additional_name'];
                                        $self_amount = $info['self_amount'];
                                        $subjective_amount = $info['subjective_amount'];
                                        if ($additional_name == 'sale_tax'){
                                            $sale_tax += $self_amount;
                                            $sale_subjective += $subjective_amount;
                                        }
                                        elseif ($additional_name == 'purchase_tax'){
                                            $purchase_tax += $self_amount;
                                            $purchase_subjective += $subjective_amount;
                                        }
                                        elseif ($additional_name == 'government_payment'){
                                            $government_payment += $self_amount;
                                        }

                                    }
                                    else{
                                        $return_object['errors'][] = "Document source info not found of $key";
                                    }
                                }
                            }

                        }


                        $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                            "account_id" => $account_id
                        ));

                        foreach ($filter_start_data as $start_data){
                            $document_source_wise_data = json_decode($start_data['document_source_wise_total'],true);
                            if (gettype($document_source_wise_data) == 'array'){
                                foreach ($document_source_wise_data as $key => $info){
                                    $document_source_info = $common->filter_in_array($document_source_list,array(
                                        "id" => $key
                                    ),false);
                                    if ($document_source_info){
                                        $additional_name = $document_source_info['additional_name'];
                                        $self_amount = $info['self_amount'];
                                        $subjective_amount = $info['subjective_amount'];
                                        if ($additional_name == 'sale_tax'){
                                            $sale_tax -= $self_amount;
                                            $sale_subjective -= $subjective_amount;
                                        }
                                        elseif ($additional_name == 'purchase_tax'){
                                            $purchase_tax -= $self_amount;
                                            $purchase_subjective -= $subjective_amount;
                                        }
                                        elseif ($additional_name == 'government_payment'){
                                            $government_payment -= $self_amount;
                                        }
                                    }
                                    else{
                                        $return_object['errors'][] = "Document source info not found";
                                    }
                                }
                            }

                        }



                        $net_tax_owning = $sale_tax - $purchase_tax;
                        if ($common->number($sale_tax) or $common->number($purchase_tax) or $common->number($sale_subjective) or
                            $common->number($purchase_subjective) or $common->number($net_tax_owning)){
                            $sales_and_purchases['rows'][] = array(
                                "id" => $account_id,
                                "name" => $account_info['name'],
                                "sale_tax" => $common->amount($sale_tax),
                                "purchase_tax" => $common->amount($purchase_tax),
                                "sale_subjective" => $common->amount($sale_subjective),
                                "purchase_subjective" => $common->amount($purchase_subjective),
                                "net_tax_owning" => $common->amount($net_tax_owning),
                            );
                        }

                        $total_sale_tax += $sale_tax;
                        $total_purchase_tax += $purchase_tax;
                        $total_net_tax_owning += $net_tax_owning;

                        //// payment and balance owning
                        $filter_starting_balance_data = $common->filter_in_array($starting_balance_data,array(
                            "account_id" => $account_id
                        ));

                        $starting_balance = 0;
                        foreach ($filter_starting_balance_data as $starting_data){
                            $document_source_wise_data = json_decode($starting_data['document_source_wise_total'],true);
                            if (gettype($document_source_wise_data) == 'array'){
                                foreach ($document_source_wise_data as $key => $info){

                                    $document_source_info = $common->filter_in_array($document_source_list,array(
                                        "id" => $key
                                    ),false);
                                    if ($document_source_info){
                                        $additional_name = $document_source_info['additional_name'];
                                        $self_amount = $info['self_amount'];
                                        $subjective_amount = $info['subjective_amount'];
                                        if ($additional_name == 'sale_tax'){
                                            $starting_balance += $self_amount;
                                        }
                                        elseif ($additional_name == 'purchase_tax'){
                                            $starting_balance -= $self_amount;
                                        }
                                    }
                                    else{
                                        $return_object['errors'][] = "Document source info not found of $key";
                                    }
                                }
                            }

                        }

                        $ending_balance = $net_tax_owning - $government_payment;
                        if ($common->number($starting_balance) or $common->number($net_tax_owning) or $common->number($government_payment) or
                            $common->number($ending_balance) ){

                            $payment_and_balance_owning['rows'][] = array(
                                "id" => $account_id,
                                "name" => $account_info['name'],
                                "starting_balance" => $common->amount($starting_balance),
                                "net_tax_owning" => $common->amount($net_tax_owning),
                                "government_payment" => $common->amount($government_payment),
                                "ending_balance" => $common->amount($ending_balance),
                            );
                        }


                        $total_starting_balance += $starting_balance;
                        $total_payment_tax_owning += $net_tax_owning;
                        $total_government_payment += $government_payment;
                        $total_ending_balance += $ending_balance;




                    }

                    $return_object['sales_and_purchases'] = $sales_and_purchases;
                    $return_object['sales_and_purchases']['equation'] = array(
                        "total_sale_tax" => $common->amount($total_sale_tax),
                        "total_purchase_tax" => $common->amount($total_purchase_tax),
                        "total_net_tax_owning" => $common->amount($total_net_tax_owning),
                    );

                    $return_object['payments_and_balances'] = $payment_and_balance_owning;
                    $return_object['payments_and_balances']['equation'] = array(
                        "total_starting_balance" => $common->amount($total_starting_balance),
                        "total_ending_balance" => $common->amount($total_ending_balance),
                        "total_net_tax_owning" => $common->amount($total_payment_tax_owning),
                        "total_government_payment" => $common->amount($total_government_payment),
                    );



                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function transactions_report(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->transactions_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $report_type = "accural_paid_unpaid";
                if (isset($_REQUEST['report_type'])){
                    if ($_REQUEST['report_type']){
                        $report_type = $_REQUEST['report_type'];
                    }

                }
                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $ending_balance_date = $common->next_time(-1,0,0,"Y-m-d",$start_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                try{
                    $user_id = "";
                    $selected_accounts_type = "";
                    if (isset($_REQUEST['accounts_type'])){
                        $selected_accounts_type = $_REQUEST['accounts_type'];
                    }
                    if (isset($_REQUEST['user_id'])){
                        if ($_REQUEST['user_id'] != "all"){
                            $user_id = $_REQUEST['user_id'];
                        }
                    }
                    if (!$selected_accounts_type){
                        $selected_accounts_type = "all";
                    }

                    $accounts_ids = array();
                    if ($selected_accounts_type != "all"){
                        $accounts_ids[] = $selected_accounts_type;
                    }
                    else{
                        $accounts_types_data = $this->accounts_types_data();
                        if (isset($accounts_types_data['find_data'])){
                            $accounts_types = $accounts_types_data['find_data'];

                            foreach ($accounts_types as $account){
                                $accounts_ids[] = $account['id'];
                            }
                        }
                    }

                    $now = $common->custom_time();
                    $source_ids = array();
                    if ($user_id){
                        $source_ids[] = $user_id;

                    }
                    $last_ending_balance_data = $common->ending_balances($source_ids,$branch_id,$accounts_ids,$ending_balance_date,$report_type);

                    $join_account_ids = $common->sql_in_maker($accounts_ids);
                    $branch_items_by_accounts_sql = "left join branch_items on map_sources.dependency = branch_items.branch_item_id 
                    left join items on items.item_id = branch_items.item_id 
                    left join item_units on item_units.id = items.default_unit_id 
                    where map_sources.id in($join_account_ids)
                    ";
                    $branch_items_by_accounts = $common->retriever("map_sources","map_sources.id,item_units.unit_name",$branch_items_by_accounts_sql,array(),true);

                    $reports_data = $this->report_data_by_account_param($accounts_ids,$start_date,$end_date,true,false,$branch_id,false,$user_id,array(),$report_type);
                    function total_amount($sources,$common) {
                        $total_amount = 0;
                        foreach ($sources as $source){
                            $amount = $source['amount'];

                            $total_amount += $amount;
                        }
                        return $total_amount;
                    }
                    $arranged_data = array();
                    $accounts_info_by_accounts_ids = $this->accounts_ids_info($accounts_ids);
                    if (!$accounts_info_by_accounts_ids){
                        $return_object['errors'][] = "Accounts data not found by account ids";
                    }
                    foreach ($accounts_info_by_accounts_ids as $account_info){
                        $account_id = $account_info['id'];
                        $ending_balance = 0;
                        $ending_balance_data = $common->filter_in_array($last_ending_balance_data,array(
                            "account_id" => $account_id
                        ));
                        foreach ($ending_balance_data as $info){
                            $ending_balance += $info['amount'];
                        }
                        $starting_balance = $ending_balance;
                        $account_change = 0;

                        $total_debit = 0;
                        $total_credit = 0;

                        $filter_data = $common->filter_in_array($reports_data,array(
                            "account_source" => $account_id
                        ));
                        foreach ($filter_data as $index => $item){
                            $amount = $item['amount'];
                            $transaction_type = $item['transaction_type'];
                            $grand_parent_name = $item['grand_parent_name'];

                            if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                if ($transaction_type == "debit"){
                                    $ending_balance += $amount;
                                    $total_debit += $amount;
                                    $account_change += $amount;
                                }
                                else{
                                    $ending_balance -= $amount;
                                    $account_change -= $amount;
                                    $total_credit += $amount;
                                }
                            }
                            else{
                                if ($transaction_type == "credit"){
                                    $ending_balance += $amount;
                                    $account_change += $amount;
                                    $total_credit += $amount;
                                }
                                else{
                                    $ending_balance -= $amount;
                                    $account_change -= $amount;
                                    $total_debit += $amount;
                                }
                            }

                            $filter_data[$index]['line_balance'] = $ending_balance;
                            $filter_data[$index]['time'] = $common->text_date_time("M d, Y",$item['time']);

                        }

                        if ($filter_data){
                            $stock_account = 0;
                            $unit_name = 0;
                            $account_grand_parent_name = $account_info['grand_parent_name'];
                            $account_parent_name = $account_info['parent_name'];
                            if (strtolower($account_grand_parent_name) == 'assets' and strtolower($account_parent_name) == 'stock'){
                                $stock_account = 1;
                                $filter_branch_item = $common->filter_in_array($branch_items_by_accounts,array(
                                    "id" => $account_id,
                                ),false);
                                if ($filter_branch_item){
                                    $unit_name = $filter_branch_item['unit_name'];
                                }
                            }
                            $arranged_data[] = array(
                                "account_name" => $account_info['name'],
                                "path" => "Under: ".$account_info['grand_parent_name']." > ".$account_info['parent_name'],
                                "total_debit" => $total_debit,
                                "total_credit" => $total_credit,
                                "ending_balance" => $ending_balance,
                                "starting_balance" => $starting_balance,
                                "stock_account" => $stock_account,
                                "unit_name" => $unit_name,
                                "account_change" => $account_change,
                                "rows" => $filter_data,
                            );
                        }


                    }

                    $return_object['report_data'] = $arranged_data;

                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function income_expense_by_user_report($type = "income"){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->income_by_customer_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $accounts_map_info = $this->common->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    $return_object['errors'][] = "Accounts map not set";
                }
                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];
                $return_object['type'] = $type;
                try{
                    $user_digit = $common->id_type("customer")."%";
                    if ($type == "expense"){
                        $user_digit = $common->id_type("vendor")."%";
                    }
                    $users_sql = "where active != :active and user_id like :user_id ";
                    $users_sql_columns = "customer_vendors.name,customer_vendors.user_id";
                    $users = $common->retriever("customer_vendors",$users_sql_columns,$users_sql,array(
                        ":user_id" => $user_digit,
                        ":active" => 2
                    ),true);
                    $accounts_ids = array();
                    $accounts_types_data = $this->accounts_types_data(false);
                    if (isset($accounts_types_data['find_data'])){
                        $accounts_types = $accounts_types_data['find_data'];
                        foreach ($accounts_types as $account){
                            if (strtolower($account['grand_parent_name']) == $type){
                                $accounts_ids[] = $account['id'];
                            }

                        }
                    }

                    $now = $common->custom_time();
                    $user_ids = array();
                    $user_rows = array();
                    foreach ($users as $user){
                        $user_ids[] = $user['user_id'];
                        $user_rows[] = array(
                            "user_id" => $user['user_id'],
                            "name" => $user['name'],
                            "all_income" => $common->amount(0),
                            "paid_income" => $common->amount(0),
                        );
                    }
                    $total_all_income = 0;
                    $total_paid_income = 0;

                    //// the rule of report in date range by ending balance = end date data - start date data
                    $last_date_ending_balance_data = $common->ending_balances($user_ids,$branch_id,$accounts_ids,$end_date,"accural_paid_unpaid");
                    $start_date_ending_balance_data = $common->ending_balances($user_ids,$branch_id,$accounts_ids,$start_date,"accural_paid_unpaid");

                    $paid_last_date_ending_balance_data = $common->ending_balances($user_ids,$branch_id,$accounts_ids,$end_date,"cash_equivalent");
                    $paid_start_date_ending_balance_data = $common->ending_balances($user_ids,$branch_id,$accounts_ids,$start_date,"cash_equivalent");


                    foreach ($user_rows as $index => $field){
                        //// calculate accural paid unpaid
                        $accural_total = 0;
                        $paid_total = 0;
                        $user_id = $field['user_id'];
                        foreach ($accounts_ids as $account_id){
                            $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                                "account_id" => $account_id,
                                "source_id" => $user_id
                            ));
                            $last_amount = $this->total_amount_for_report($filter_last_data);

                            $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                                "account_id" => $account_id,
                                "source_id" => $user_id
                            ));
                            $start_amount = $this->total_amount_for_report($filter_start_data);
                            $account_total = $last_amount - $start_amount;
                            $accural_total += $account_total;
                        }
                        foreach ($accounts_ids as $account_id){
                            $filter_last_data = $common->filter_in_array($paid_last_date_ending_balance_data,array(
                                "account_id" => $account_id,
                                "source_id" => $user_id
                            ));
                            $last_amount = $this->total_amount_for_report($filter_last_data);

                            $filter_start_data = $common->filter_in_array($paid_start_date_ending_balance_data,array(
                                "account_id" => $account_id,
                                "source_id" => $user_id
                            ));
                            $start_amount = $this->total_amount_for_report($filter_start_data);
                            $account_total = $last_amount - $start_amount;
                            $paid_total += $account_total;
                        }

                        $user_rows[$index]['all_income'] = $common->amount($accural_total);
                        $user_rows[$index]['paid_income'] = $common->amount($paid_total);
                        $total_all_income += $accural_total;
                        $total_paid_income += $paid_total;

                    }


                    $return_object['rows'] = $user_rows;
                    $return_object['grand_total_income'] = $common->amount($total_all_income);
                    $return_object['grand_total_paid_income'] = $common->amount($total_paid_income);

                    $return_object['status'] = 1;
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }


            return $return_object;
        }
        function undelivered_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }
                
                $customer_id = "";
                if (isset($_REQUEST['customer_id'])){
                    $customer_id = $_REQUEST['customer_id'];
                }
                $document_member_id = "";
                if (isset($_REQUEST['document_member_id'])){
                    $document_member_id = $_REQUEST['document_member_id'];
                }






                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }
                if ($document_member_id){
                    $report_info .= "<p>Invoice/memo: ".$document_member_id;
                    $report_info_array[] = "Invoice/memo: ".$document_member_id;
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }
                if ($customer_id){
                    $user_info = $this->customer_vendor_info($customer_id);
                    $report_info .= "<p>Customer: ".$user_info['company_name'];
                    $report_info_array[] = "Customer: ".$user_info['company_name'];
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = invoice_bill_items.document_row_id 
                left join items on items.item_id = invoice_bill_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join invoice_bills on invoice_bills.document_row_id = invoice_bill_items.document_row_id 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                where documents.active != :delete and invoice_bill_items.delivered_quantity + invoice_bill_items.canceled_quantity < invoice_bill_items.flat_quantity and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "cash_sale",
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and user_sales_records.user_id = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($customer_id){
                    $sales_sql .= " and customer_vendors.user_id = :customer_id ";
                    $sales_sql_data[':customer_id'] = $customer_id;
                }
                if ($document_member_id){
                    $sales_sql .= " and (documents.member_id = :document_member_id or invoice_bills.memo_number = :memo_number) ";
                    $sales_sql_data[':document_member_id'] = $document_member_id;
                    $sales_sql_data[':memo_number'] = $document_member_id;
                }



                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,items.item_id,
                invoice_bill_items.line_total,item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,invoice_bill_items.flat_quantity,invoice_bill_items.delivered_quantity,documents.time,
                invoice_bills.memo_number,customer_vendors.company_name as receiver_name,invoice_bill_items.canceled_quantity,
                customer_vendors.address_line_1,customer_vendors.english_address,invoice_bill_items.bonus_quantity,invoice_bill_items.delivered_bonus_quantity";
                $sales_data = $common->retriever("invoice_bill_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                foreach ($sales_data as $index => $item){
                    $total += $item['line_total'];
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$item['time']);
                    $sales_data[$index]['undelivered_quantity'] = $item['flat_quantity'] - ($item['delivered_quantity'] + $item['canceled_quantity']);
                    $sales_data[$index]['undelivered_bonus_quantity'] = $item['bonus_quantity'] - $item['delivered_bonus_quantity'];
                }
                $return_object['total'] = $total;
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }

                $item_ids = array();
                foreach ($sales_data as $row){
                    $item_ids[] = $row['item_id'];
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();



                $total_data_action = 0;
                if (true){
                    foreach ($item_ids as $item_id){
                        $filter = $common->filter_in_array($sales_data,array(
                            "item_id" => $item_id
                        ));

                        $item_total = 0;
                        $item_bonus_total = 0;
                        foreach ($filter as $item){
                            $item_total += $item['undelivered_quantity'];
                            $item_bonus_total += $item['undelivered_bonus_quantity'];
                        }
                        $unit_name = "";
                        $brand_name = "";
                        $item_name = "";
                        if ($filter){
                            $unit_name = $filter[0]['unit_name'];
                            $brand_name = $filter[0]['brand_name'];
                            $item_name = $filter[0]['item_name'];
                        }
                        $total_data[] = array(
                            "total" => $item_total,
                            "bonus_total" => $item_bonus_total,
                            "unit_name" => $unit_name ,
                            "brand_name" => $brand_name ,
                            "item_name" => $item_name ,
                        );

                    }
                    $total_data_action = 1;
                }
                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total_data_action'] = $total_data_action;

                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row"=>"Undelivered report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"undelivered report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function delete_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->delete_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $admin = "";
                if (isset($_REQUEST['admin'])){
                    $admin = $_REQUEST['admin'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);

                if ($admin){
                    $user_info = $this->simple_controller_info($admin);
                    $report_info .= "<p>Admin: ".$user_info['name'];
                    $report_info_array[] = "Admin: ".$user_info['name'];
                }



                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $delete_sql = "left join controllers on  controllers.user_id = delete_reasons.user_id 
                left join tags on tags.id = controllers.designation 
                left join documents on documents.id = delete_reasons.affected_id and delete_reasons.table_name = 'documents' 
                left join items on items.id = delete_reasons.affected_id and delete_reasons.table_name = 'items' 
                left join branches on branches.id = delete_reasons.affected_id and delete_reasons.table_name = 'branches' 
                left join show_rooms on show_rooms.id = delete_reasons.affected_id and delete_reasons.table_name = 'show_rooms' 
                left join controllers as delete_admin on delete_admin.id = delete_reasons.affected_id and delete_reasons.table_name = 'controllers' 
                left join customer_vendors on customer_vendors.id = delete_reasons.affected_id and delete_reasons.table_name = 'customer_vendors' 
                 where delete_reasons.active != :delete  
                ";
                $delete_sql_data = array(
                    ":delete" => 2,
                );

                if ($admin){
                    $delete_sql .= " and delete_reasons.user_id = :admin ";
                    $delete_sql_data[':admin'] = $admin;
                }


                if ($start_date){
                    $delete_sql .= " and DATE(delete_reasons.time)>=:start_date ";
                    $delete_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $delete_sql .= " and DATE(delete_reasons.time)<=:end_date ";
                    $delete_sql_data[':end_date'] = $end_date;

                }
                $delete_sql .= " order by delete_reasons.id desc ";

                $delete_columns = "delete_reasons.*,controllers.name as user_name,tags.tag as designation_name,
                case 
                    when documents.id is not null and delete_reasons.table_name = 'documents' then documents.member_id 
                    when items.id is not null and delete_reasons.table_name = 'items'  then items.name 
                    when customer_vendors.id is not null and delete_reasons.table_name = 'customer_vendors'  then customer_vendors.name 
                    when branches.id is not null and delete_reasons.table_name = 'branches'  then branches.name 
                    when show_rooms.id is not null and delete_reasons.table_name = 'show_rooms'  then show_rooms.name 
                    when delete_admin.id is not null and delete_reasons.table_name = 'controllers'  then delete_admin.name 
                    
                   
                    else 'Unknown'
                end
                as affected_name";
                $delete_data = $common->retriever("delete_reasons",$delete_columns,$delete_sql,$delete_sql_data,true);

                foreach ($delete_data as $index => $row){
                    $name = "";
                    $name_info = $this->common->initial_data->types_of_delete($row['delete_type']);
                    if ($name_info){
                        $name = $name_info['name'];
                    }
                    $delete_data[$index]['name'] = $name;
                    $delete_data[$index]['time'] = $common->text_date_time("",$row['time']);
                }
                if (!$export) {
                    $return_object['rows'] = $delete_data;
                }
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($delete_data){
                        $excel_rows[] = array("simple_row" => "Delete report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $delete_data;


                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"delete report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function route_history_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->delete_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $admin = "";
                if (isset($_REQUEST['admin'])){
                    $admin = $_REQUEST['admin'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);

                if ($admin){
                    $user_info = $this->simple_controller_info($admin);
                    $report_info .= "<p>Admin: ".$user_info['name'];
                    $report_info_array[] = "Admin: ".$user_info['name'];
                }



                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $delete_sql = "left join controllers on  controllers.user_id = routed_history.user_id 
                left join tags on tags.id = controllers.designation 
                 where routed_history.active != :delete and routed_history.user_id not like :system_user  
                ";
                $type_digit = $common->id_type("system_designer");
                $delete_sql_data = array(
                    ":delete" => 2,
                    ":system_user" => $type_digit."%",
                );

                if ($admin){
                    $delete_sql .= " and routed_history.user_id = :admin ";
                    $delete_sql_data[':admin'] = $admin;
                }


                if ($start_date){
                    $delete_sql .= " and DATE(routed_history.time)>=:start_date ";
                    $delete_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $delete_sql .= " and DATE(routed_history.time)<=:end_date ";
                    $delete_sql_data[':end_date'] = $end_date;

                }
                $delete_sql .= " order by routed_history.id desc ";

                $delete_columns = "routed_history.*,controllers.name as user_name,tags.tag as designation_name";
                $delete_data = $common->retriever("routed_history",$delete_columns,$delete_sql,$delete_sql_data,true);

                foreach ($delete_data as $index => $row){
                    $delete_data[$index]['time'] = $common->text_date_time("",$row['time']);
                }
                if (!$export) {
                    $return_object['rows'] = $delete_data;
                }
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($delete_data){
                        $excel_rows[] = array("simple_row" => "Route history report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $delete_data;

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"route history report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function delivered_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }

                $customer_id = "";
                if (isset($_REQUEST['customer_id'])){
                    $customer_id = $_REQUEST['customer_id'];
                }
                $document_member_id = "";
                if (isset($_REQUEST['document_member_id'])){
                    $document_member_id = $_REQUEST['document_member_id'];
                }



                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }
                if ($document_member_id){
                    $report_info .= "<p>Invoice/memo: ".$document_member_id;
                    $report_info_array[] = "Invoice/memo: ".$document_member_id;
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }
                if ($customer_id){
                    $user_info = $this->customer_vendor_info($customer_id);
                    $report_info .= "<p>Customer: ".$user_info['company_name'];
                    $report_info_array[] = "Customer: ".$user_info['company_name'];
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = delivery_challan_items.document_row_id 
                left join items on items.item_id = delivery_challan_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join delivery_challans on delivery_challans.document_row_id = delivery_challan_items.document_row_id 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                left join documents as invoice_info on invoice_info.id = invoice_bills.document_row_id 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                where documents.active != :delete  
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and user_sales_records.user_id = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($customer_id){
                    $sales_sql .= " and customer_vendors.user_id = :customer_id ";
                    $sales_sql_data[':customer_id'] = $customer_id;
                }
                if ($document_member_id){
                    $sales_sql .= " and (documents.member_id = :document_member_id or invoice_bills.memo_number = :memo_number) ";
                    $sales_sql_data[':document_member_id'] = $document_member_id;
                    $sales_sql_data[':memo_number'] = $document_member_id;
                }



                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,items.item_id,
                item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,delivery_challan_items.flat_quantity,documents.time,customer_vendors.english_address,
                invoice_bills.memo_number,customer_vendors.company_name as receiver_name,delivery_challan_items.bonus_quantity";
                $sales_data = $common->retriever("delivery_challan_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                foreach ($sales_data as $index => $item){
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$item['time']);
                }
                $return_object['total'] = $total;
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }

                $item_ids = array();
                foreach ($sales_data as $row){
                    $item_ids[] = $row['item_id'];
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();



                $total_data_action = 0;
                if (true){
                    foreach ($item_ids as $item_id){
                        $filter = $common->filter_in_array($sales_data,array(
                            "item_id" => $item_id
                        ));

                        $item_total = 0;
                        $item_bonus_total = 0;
                        foreach ($filter as $item){
                            $item_total += $item['flat_quantity'];
                            $item_bonus_total += $item['bonus_quantity'];
                        }
                        $unit_name = "";
                        $brand_name = "";
                        $item_name = "";
                        if ($filter){
                            $unit_name = $filter[0]['unit_name'];
                            $brand_name = $filter[0]['brand_name'];
                            $item_name = $filter[0]['item_name'];
                        }
                        $total_data[] = array(
                            "total" => $item_total,
                            "bonus_total" => $item_bonus_total,
                            "unit_name" => $unit_name ,
                            "brand_name" => $brand_name ,
                            "item_name" => $item_name ,
                        );

                    }
                    $total_data_action = 1;
                }
                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total_data_action'] = $total_data_action;

                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Delivered report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"delivered report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function promotion_delivered_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }

                $customer_id = "";
                if (isset($_REQUEST['customer_id'])){
                    $customer_id = $_REQUEST['customer_id'];
                }
                $document_member_id = "";
                if (isset($_REQUEST['document_member_id'])){
                    $document_member_id = $_REQUEST['document_member_id'];
                }



                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }
                if ($document_member_id){
                    $report_info .= "<p>Invoice/memo: ".$document_member_id;
                    $report_info_array[] = "Invoice/memo: ".$document_member_id;
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }
                if ($customer_id){
                    $user_info = $this->customer_vendor_info($customer_id);
                    $report_info .= "<p>Customer: ".$user_info['company_name'];
                    $report_info_array[] = "Customer: ".$user_info['company_name'];
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = delivery_challan_items.document_row_id 
                left join items on items.item_id = delivery_challan_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join delivery_challans on delivery_challans.document_row_id = delivery_challan_items.document_row_id 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                left join invoice_bill_items on invoice_bill_items.document_row_id = invoice_bills.document_row_id and invoice_bill_items.item_id = delivery_challan_items.item_id 
                left join documents as invoice_info on invoice_info.id = invoice_bills.document_row_id 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                where documents.active != :delete and invoice_bill_items.bonus_quantity > :zero  
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":zero" => 0,
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and user_sales_records.user_id = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($customer_id){
                    $sales_sql .= " and customer_vendors.user_id = :customer_id ";
                    $sales_sql_data[':customer_id'] = $customer_id;
                }
                if ($document_member_id){
                    $sales_sql .= " and (documents.member_id = :document_member_id or invoice_bills.memo_number = :memo_number) ";
                    $sales_sql_data[':document_member_id'] = $document_member_id;
                    $sales_sql_data[':memo_number'] = $document_member_id;
                }



                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,items.item_id,
                item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,delivery_challan_items.flat_quantity,documents.time,customer_vendors.english_address,
                invoice_bills.memo_number,customer_vendors.company_name as receiver_name,delivery_challan_items.bonus_quantity";
                $sales_data = $common->retriever("delivery_challan_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                foreach ($sales_data as $index => $item){
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$item['time']);
                }
                $return_object['total'] = $total;
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }

                $item_ids = array();
                foreach ($sales_data as $row){
                    $item_ids[] = $row['item_id'];
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();



                $total_data_action = 0;
                if (true){
                    foreach ($item_ids as $item_id){
                        $filter = $common->filter_in_array($sales_data,array(
                            "item_id" => $item_id
                        ));

                        $item_total = 0;
                        $item_bonus_total = 0;
                        foreach ($filter as $item){
                            $item_total += $item['flat_quantity'];
                            $item_bonus_total += $item['bonus_quantity'];
                        }
                        $unit_name = "";
                        $brand_name = "";
                        $item_name = "";
                        if ($filter){
                            $unit_name = $filter[0]['unit_name'];
                            $brand_name = $filter[0]['brand_name'];
                            $item_name = $filter[0]['item_name'];
                        }
                        $total_data[] = array(
                            "total" => $item_total,
                            "bonus_total" => $item_bonus_total,
                            "unit_name" => $unit_name ,
                            "brand_name" => $brand_name ,
                            "item_name" => $item_name ,
                        );

                    }
                    $total_data_action = 1;
                }
                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total_data_action'] = $total_data_action;

                $return_object['status'] = 1;


                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Promotion delivered report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"promotion delivered report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function stock_in_out_report($type="in",$export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $ware_house_type = "";
                if (isset($_REQUEST['ware_house_type'])){
                    $ware_house_type = $_REQUEST['ware_house_type'];
                }
                $vendor = "";
                if (isset($_REQUEST['vendor'])){
                    $vendor = $_REQUEST['vendor'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($ware_house_type){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $ware_house_type
                    ));
                    $report_info .= "<p>Vendor type: ".$item_info['tag'];
                    $report_info_array[] = "Vendor type: ".$item_info['tag'];
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }

                if ($vendor){
                    $user_info = $this->customer_vendor_info($vendor);
                    $report_info .= "<p>Vendor: ".$user_info['company_name'];
                    $report_info_array[] = "Vendor: ".$user_info['company_name'];
                }

                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = recognition_slip_items.document_row_id 
                left join items on items.item_id = recognition_slip_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join recognition_slips on recognition_slips.document_row_id = recognition_slip_items.document_row_id 
                left join customer_vendors on customer_vendors.user_id = recognition_slips.ware_house_id 
                left join tags on tags.id = customer_vendors.ware_house_type  
                left join recognition_slip_item_adjustments on recognition_slip_item_adjustments.item_id = recognition_slip_items.item_id and recognition_slip_item_adjustments.document_row_id = recognition_slip_items.document_row_id  
                where documents.active != :delete  and documents.type_option = :type_option and recognition_slip_item_adjustments.id is not null 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "stock_recognition",
                );
                if ($type == "out"){
                    $sales_sql_data[':type_option'] = "stock_out_recognition";
                }
                elseif ($type == "sale"){
                    $sales_sql_data[':type_option'] = "sale_recognition";
                }

                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }

                if ($ware_house_type){
                    $sales_sql .= " and tags.id = :ware_house_type ";
                    $sales_sql_data[':ware_house_type'] = $ware_house_type;
                }
                if ($vendor){
                    $sales_sql .= " and customer_vendors.user_id = :vendor ";
                    $sales_sql_data[':vendor'] = $vendor;
                }

                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,item_units.unit_name,items.name as item_name,
                customer_vendors.company_name as vendor_name,tags.tag as ware_house_type,items.item_id,documents.time,
                recognition_slip_item_adjustments.flat_quantity,recognition_slips.memo_number,items.model_number";
                $sales_data = $common->retriever("recognition_slip_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                $item_ids = array();
                foreach ($sales_data as $index => $row){
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$row['time']);
                    $item_ids[] = $row['item_id'];
                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();
                foreach ($item_ids as $item_id){
                    $filter = $common->filter_in_array($sales_data,array(
                        "item_id" => $item_id
                    ));

                    $item_total = 0;
                    foreach ($filter as $item){
                        $item_total += $item['flat_quantity'];
                    }
                    $unit_name = "";
                    $brand_name = "";
                    $item_name = "";
                    if ($filter){
                        $unit_name = $filter[0]['unit_name'];
                        $brand_name = $filter[0]['brand_name'];
                        $item_name = $filter[0]['item_name'];
                    }
                    $total_data[] = array(
                        "total" => $item_total,
                        "unit_name" => $unit_name ,
                        "brand_name" => $brand_name ,
                        "item_name" => $item_name ,
                    );
                }

                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total'] = $total;
                $return_object['status'] = 1;
                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $report_title = "Stock in";
                        if ($type == "sale"){
                            $report_title = "Sale requisition";
                        }
                        else if ($type == "out"){
                            $report_title = "Stock out";
                        }

                        $excel_rows[] = array("simple_row" => $report_title." report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,$report_title." report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function transfer_report($type="out",$export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }

                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = transfer_bill_items.document_row_id 
                left join branches on branches.branch_id = documents.branch_id 
                left join items on items.item_id = transfer_bill_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join transfer_bills on transfer_bills.document_row_id = transfer_bill_items.document_row_id 
                left join transfer_bills as from_bill on transfer_bills.document_row_id_of = from_bill.document_row_id 
                left join documents as from_document on from_document.id = from_bill.document_row_id 
                left join branches as from_branch on from_branch.branch_id = from_document.branch_id 
                where documents.active != :delete  and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "transferred_bill",
                );
                if ($type == "out"){
                    $sales_sql_data[':type_option'] = "transfer_bill";
                }

                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }

                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,item_units.unit_name,items.name as item_name,
                items.item_id,documents.time,branches.name as branch_name,from_branch.name as from_name,
                transfer_bill_items.flat_quantity,items.model_number";
                $sales_data = $common->retriever("transfer_bill_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                $item_ids = array();
                foreach ($sales_data as $index => $row){
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$row['time']);
                    $item_ids[] = $row['item_id'];
                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();
                foreach ($item_ids as $item_id){
                    $filter = $common->filter_in_array($sales_data,array(
                        "item_id" => $item_id
                    ));

                    $item_total = 0;
                    foreach ($filter as $item){
                        $item_total += $item['flat_quantity'];
                    }
                    $unit_name = "";
                    $brand_name = "";
                    $item_name = "";
                    if ($filter){
                        $unit_name = $filter[0]['unit_name'];
                        $brand_name = $filter[0]['brand_name'];
                        $item_name = $filter[0]['item_name'];
                    }
                    $total_data[] = array(
                        "total" => $item_total,
                        "unit_name" => $unit_name ,
                        "brand_name" => $brand_name ,
                        "item_name" => $item_name ,
                    );
                }

                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total'] = $total;
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $report_title = "Transfer";
                        if ($type=="in"){
                            $report_title = "Receive";
                        }
                        $excel_rows[] = array("simple_row" => $report_title." report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,$report_title." report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function damage_out_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }

                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }

                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = damage_out_items.document_row_id 
                left join branches on branches.branch_id = documents.branch_id 
                left join items on items.item_id = damage_out_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join damage_outs on damage_outs.document_row_id = damage_out_items.document_row_id 
                where documents.active != :delete  and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "damage_out",
                );

                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }

                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,item_units.unit_name,items.name as item_name,
                items.item_id,documents.time,branches.name as branch_name,
                damage_out_items.flat_quantity,items.model_number";
                $sales_data = $common->retriever("damage_out_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                $item_ids = array();
                foreach ($sales_data as $index => $row){
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$row['time']);
                    $item_ids[] = $row['item_id'];
                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();
                foreach ($item_ids as $item_id){
                    $filter = $common->filter_in_array($sales_data,array(
                        "item_id" => $item_id
                    ));

                    $item_total = 0;
                    foreach ($filter as $item){
                        $item_total += $item['flat_quantity'];
                    }
                    $unit_name = "";
                    $brand_name = "";
                    $item_name = "";
                    if ($filter){
                        $unit_name = $filter[0]['unit_name'];
                        $brand_name = $filter[0]['brand_name'];
                        $item_name = $filter[0]['item_name'];
                    }
                    $total_data[] = array(
                        "total" => $item_total,
                        "unit_name" => $unit_name ,
                        "brand_name" => $brand_name ,
                        "item_name" => $item_name ,
                    );
                }

                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }
                $return_object['total'] = $total;
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Damage out report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"damage out report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function local_purchase_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->undelivered_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $ware_house_type = "";
                if (isset($_REQUEST['ware_house_type'])){
                    $ware_house_type = $_REQUEST['ware_house_type'];
                }
                $vendor = "";
                if (isset($_REQUEST['vendor'])){
                    $vendor = $_REQUEST['vendor'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }


                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($ware_house_type){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $ware_house_type
                    ));
                    $report_info .= "<p>Vendor type: ".$item_info['tag'];
                    $report_info_array[] = "Vendor type: ".$item_info['tag'];
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }

                if ($vendor){
                    $user_info = $this->customer_vendor_info($vendor);
                    $report_info .= "<p>Vendor: ".$user_info['company_name'];
                    $report_info_array[] = "Vendor: ".$user_info['company_name'];
                }

                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $sales_sql = "left join documents on documents.id = invoice_bill_items.document_row_id 
                left join items on items.item_id = invoice_bill_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join invoice_bills on invoice_bills.document_row_id = invoice_bill_items.document_row_id 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id  
                left join tags on tags.id = customer_vendors.ware_house_type  
                where documents.active != :delete  and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "cash_bill",
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }


                if ($vendor){
                    $sales_sql .= " and customer_vendors.user_id = :vendor ";
                    $sales_sql_data[':vendor'] = $vendor;
                }

                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }




                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,item_units.unit_name,items.name as item_name,
                customer_vendors.company_name as vendor_name,tags.tag as ware_house_type,items.item_id,
                invoice_bill_items.flat_quantity,invoice_bill_items.rate,documents.time,invoice_bill_items.return_quantity";
                $sales_data = $common->retriever("invoice_bill_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                $item_ids = array();
                foreach ($sales_data as $index => $row){
                    $item_ids[] = $row['item_id'];
                    $sales_data[$index]['rate'] = $common->amount($row['rate'])." ".$software_info['currency'];
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$row['time']);
                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }
                $item_ids = array_unique($item_ids);
                $total_data = array();
                foreach ($item_ids as $item_id){
                    $filter = $common->filter_in_array($sales_data,array(
                        "item_id" => $item_id
                    ));

                    $item_total = 0;
                    $item_return_total = 0;
                    foreach ($filter as $item){
                        $item_total += $item['flat_quantity'];
                        $item_return_total += $item['return_quantity'];
                    }
                    $item_net_quantity = $item_total - $item_return_total;
                    $unit_name = "";
                    $brand_name = "";
                    $item_name = "";
                    if ($filter){
                        $unit_name = $filter[0]['unit_name'];
                        $brand_name = $filter[0]['brand_name'];
                        $item_name = $filter[0]['item_name'];
                    }
                    $total_data[] = array(
                        "total" => $item_total,
                        "return_total" => $item_return_total,
                        "net_total" => $item_net_quantity,
                        "unit_name" => $unit_name ,
                        "brand_name" => $brand_name ,
                        "item_name" => $item_name ,
                    );
                }

                if (!$export) {
                    $return_object['total_data'] = $total_data;
                }

//                foreach ($sales_data as $item){
//                    $total += $item['line_total'];
//                }
                $return_object['total'] = $total;
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Local purchase report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;
                        if ($total_data){
                            $excel_rows[] = array(array("Total data"=>""));
                            $excel_rows[] = $total_data;
                        }

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"local purchase report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function sale_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->sale_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $return_object['ex_start_time'] = $common->custom_time();

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }
                $customer_id = "";
                if (isset($_REQUEST['customer_id'])){
                    $customer_id = $_REQUEST['customer_id'];
                }





                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }
                if ($customer_id){
                    $user_info = $this->customer_vendor_info($customer_id);
                    $report_info .= "<p>Customer: ".$user_info['company_name'];
                    $report_info_array[] = "Customer: ".$user_info['company_name'];
                }


                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;


                $return_sub_sql = "(
                select sum(invoice_bill_return_items.line_total) as total from invoice_bill_return_items 
                left join documents as return_document on return_document.id = invoice_bill_return_items.document_row_id 
                left join invoice_bill_returns on invoice_bill_returns.document_row_id = invoice_bill_return_items.document_row_id 
                where documents.active != '2' and invoice_bill_returns.document_row_id_of = invoice_bill_items.document_row_id and 
                invoice_bill_return_items.item_id = invoice_bill_items.item_id 
                )";

                $cancel_sub_sql = "(
                select sum(undelivered_cancel_items.line_total) as total from undelivered_cancel_items 
                left join documents as cancel_document on cancel_document.id = undelivered_cancel_items.document_row_id 
                left join undelivered_cancel_records on undelivered_cancel_records.document_row_id = undelivered_cancel_items.document_row_id 
                where documents.active != '2' and undelivered_cancel_records.document_row_id_of = invoice_bill_items.document_row_id and 
                undelivered_cancel_items.item_id = invoice_bill_items.item_id 
                )";

                $sales_sql = "left join documents on documents.id = invoice_bill_items.document_row_id 
                left join items on items.item_id = invoice_bill_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join invoice_bills on invoice_bills.document_row_id = invoice_bill_items.document_row_id 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                where documents.active != :delete and invoice_bill_items.line_total > :initial and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":initial" => 0,
                    ":type_option" => "cash_sale",
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and user_sales_records.user_id = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }
                $sales_sql .= " order by documents.id desc ";


                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,
                invoice_bill_items.line_total,item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,items.model_number,customer_vendors.company_name,customer_vendors.english_address,
                case when $return_sub_sql then $return_sub_sql else 0 end as return_total,
                case when $cancel_sub_sql then $cancel_sub_sql else 0 end as cancel_total,
                invoice_bill_items.bonus_quantity,invoice_bill_items.bonus_amount
                ";
                $sales_data = $common->retriever("invoice_bill_items",$sales_columns,$sales_sql,$sales_sql_data,true);
                if (!$export){
                    $return_object['rows'] = $sales_data;
                }



                /// change data
                // change out
                $change_sql = "left join documents on documents.id = delivery_change_new_items.document_row_id
                left join delivery_changes on delivery_changes.document_row_id = delivery_change_new_items.document_row_id 
                left join delivery_challans on delivery_challans.document_row_id = delivery_changes.document_row_id_of 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join items on items.item_id = delivery_change_new_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.item_id = delivery_change_new_items.unit_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                
                where documents.active != :delete
                ";
                $change_sql_data = array(
                    ":delete" => 2,
                );
                if ($branch_id){
                    $change_sql .= " and documents.branch_id = :branch_id ";
                    $change_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $change_sql .= " and customer_vendors.area = :area ";
                    $change_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $change_sql .= " and user_sales_records.user_id = :sales_person ";
                    $change_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $change_sql .= " and items.item_id = :item_id ";
                    $change_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $change_sql .= " and DATE(documents.time)>=:start_date ";
                    $change_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $change_sql .= " and DATE(documents.time)<=:end_date ";
                    $change_sql_data[':end_date'] = $end_date;

                }

                $change_sql .= " order by documents.id desc ";
                $change_sql_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,
                delivery_change_new_items.line_total,item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,items.model_number,customer_vendors.company_name";
                $change_out_data = $common->retriever("delivery_change_new_items",$change_sql_columns,$change_sql,$change_sql_data,true);
                if (!$export) {
                    $return_object['change_out_data'] = $change_out_data;
                }
                /// change in
                $change_sql = "left join documents on documents.id = delivery_change_items.document_row_id
                left join delivery_changes on delivery_changes.document_row_id = delivery_change_items.document_row_id 
                left join delivery_challans on delivery_challans.document_row_id = delivery_changes.document_row_id_of 
                left join invoice_bills on invoice_bills.document_row_id = delivery_challans.document_row_id_of 
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join items on items.item_id = delivery_change_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.item_id = delivery_change_items.unit_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                
                where documents.active != :delete
                ";
                $change_sql_data = array(
                    ":delete" => 2,
                );
                if ($branch_id){
                    $change_sql .= " and documents.branch_id = :branch_id ";
                    $change_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $change_sql .= " and customer_vendors.area = :area ";
                    $change_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $change_sql .= " and user_sales_records.user_id = :sales_person ";
                    $change_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $change_sql .= " and items.item_id = :item_id ";
                    $change_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $change_sql .= " and DATE(documents.time)>=:start_date ";
                    $change_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $change_sql .= " and DATE(documents.time)<=:end_date ";
                    $change_sql_data[':end_date'] = $end_date;

                }

                $change_sql .= " order by documents.id desc ";
                $change_sql_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,
                delivery_change_items.line_total,item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,items.model_number,customer_vendors.company_name";
                $change_in_data = $common->retriever("delivery_change_items",$change_sql_columns,$change_sql,$change_sql_data,true);
                if (!$export) {
                    $return_object['change_in_data'] = $change_in_data;
                }

                $total = 0;
                $invoice_total = 0;
                $return_total = 0;
                $cancel_total = 0;
                $change_in_total = 0;
                $change_out_total = 0;
                $bonus_total = 0;
                foreach ($sales_data as $item){
                    $invoice_total += $item['line_total'];
                    $return_total += $item['return_total'];
                    $cancel_total += $item['cancel_total'];
                    $bonus_total += $item['bonus_amount'];
                }
                foreach ($change_in_data as $item){
                    $change_in_total += $item['line_total'];
                }

                foreach ($change_out_data as $item){
                    $change_out_total += $item['line_total'];
                }


                $return_object['invoice_total'] = $invoice_total;
                $return_object['return_total'] = $return_total;
                $return_object['cancel_total'] = $cancel_total;
                $return_object['change_in_total'] = $change_in_total;
                $return_object['change_out_total'] = $change_out_total;
                $return_object['bonus_total'] = $bonus_total;
                $return_object['total'] = ($invoice_total + $change_out_total) - ($return_total + $cancel_total + $change_in_total + $bonus_total);
                $return_object['status'] = 1;
                $return_object['execution_time'] = $common->date_difference($return_object['ex_start_time'], $common->custom_time(), "Minute %i : Seconds %s");

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Sales report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }

                        $excel_rows[] = array("general_row" => array(
                            "Invoice","Change out","Return","Cancel","Change in","Bonus","Total sale"
                        ));
                        $excel_rows[] = array("general_row" => array(
                            $invoice_total,$change_out_total,$return_total,$cancel_total,$change_in_total,$bonus_total,$return_object['total']
                        ));
                        $excel_rows[] = array("simple_row" => "");

                        $excel_rows[] = $sales_data;
                        if ($change_in_data){
                            $excel_rows[] = array(array("Change in"=>""));
                            $excel_rows[] = $change_in_data;
                        }
                        if ($change_out_data){
                            $excel_rows[] = array(array("Change out"=>""));
                            $excel_rows[] = $change_out_data;
                        }

                        $excel_rows[] = array(array("Calculation"=>""));
                        $excel_rows[] = array(array(
                            "Sales total" => $invoice_total,
                            "Return total" => $return_total,
                            "Cancel total" => $cancel_total,
                            "Change in total" => $change_in_total,
                            "Change out total" => $change_out_total,
                            "Bonus total" => $bonus_total,
                            "Net total" => $return_object['total'],
                        ));
                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"sales report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function customer_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->customer_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $return_object['ex_start_time'] = $common->custom_time();


                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }







                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);

                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }

                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }

                $report_info .= "<p>Date: ".date("M d,Y")."</p>";
                $report_info_array[] = "Date range: ".date("M d,Y")."";



                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;


                $sales_sql = " left join tags on tags.id = customer_vendors.area 
                left join controllers on controllers.user_id = customer_vendors.sales_person 
                where customer_vendors.active != :delete  and customer_vendors.user_id like :customer_id 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":customer_id" => $common->id_type("customer")."%",
                );

                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and customer_vendors.sales_person = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }


                $sales_sql .= " order by customer_vendors.id desc ";


                $sales_columns = "customer_vendors.company_name,customer_vendors.bangla_company_name,customer_vendors.address_line_1 as address,customer_vendors.name as contact_person,tags.tag as location,
                customer_vendors.mobile,controllers.name as sales_person,
                case when customer_vendors.active = 1 then 'active' else 'inactive' end 
                as status 
                ";
                $sales_data = $common->retriever("customer_vendors",$sales_columns,$sales_sql,$sales_sql_data,true);
                if (!$export){
                    $return_object['rows'] = $sales_data;
                }



                $return_object['status'] = 1;
                $return_object['execution_time'] = $common->date_difference($return_object['ex_start_time'], $common->custom_time(), "Minute %i : Seconds %s");

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Customer report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"customer report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function vendor_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->customer_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $return_object['ex_start_time'] = $common->custom_time();


                $vendor_type = "";
                if (isset($_REQUEST['vendor_type'])){
                    $vendor_type = $_REQUEST['vendor_type'];
                }
                $sales_person = "";


                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);

                if ($vendor_type){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $vendor_type
                    ));
                    $report_info .= "<p>Vendor type: ".$item_info['tag'];
                    $report_info_array[] = "Vendor type: ".$item_info['tag'];
                }
                $report_info .= "<p>Date: ".date("M d,Y")."</p>";
                $report_info_array[] = "Date range: ".date("M d,Y")."";

                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;


                $sales_sql = " left join tags on tags.id = customer_vendors.ware_house_type  
                where customer_vendors.active != :delete  and customer_vendors.user_id like :customer_id 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":customer_id" => $common->id_type("vendor")."%",
                );

                if ($vendor_type){
                    $sales_sql .= " and customer_vendors.vendor_type = :vendor_type ";
                    $sales_sql_data[':vendor_type'] = $vendor_type;
                }

                $sales_sql .= " order by customer_vendors.id desc ";


                $sales_columns = "customer_vendors.company_name,customer_vendors.bangla_company_name,customer_vendors.address_line_1 as address,customer_vendors.name as contact_person,tags.tag as vendor_type,
                customer_vendors.mobile,
                case when customer_vendors.active = 1 then 'active' else 'inactive' end 
                as status 
                ";
                $sales_data = $common->retriever("customer_vendors",$sales_columns,$sales_sql,$sales_sql_data,true);
                if (!$export){
                    $return_object['rows'] = $sales_data;
                }



                $return_object['status'] = 1;
                $return_object['execution_time'] = $common->date_difference($return_object['ex_start_time'], $common->custom_time(), "Minute %i : Seconds %s");

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Vendor report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"vendor report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function sale_return_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->sale_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $area = "";
                if (isset($_REQUEST['area'])){
                    $area = $_REQUEST['area'];
                }
                $sales_person = "";
                if (isset($_REQUEST['sales_person'])){
                    $sales_person = $_REQUEST['sales_person'];
                }
                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }




                $start_date = $_REQUEST['start_date'];
                $end_date = $_REQUEST['end_date'];
                $start_date_string = $common->text_date_time("M d,Y",$start_date." 00:00:00");
                $end_date_string = $common->text_date_time("M d,Y",$end_date." 00:00:00");
                $return_object['date_range_string'] = $start_date_string." to ".$end_date_string;
                $return_object['start_date'] = $start_date;
                $return_object['end_date'] = $end_date;
                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                if ($area){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $area
                    ));
                    $report_info .= "<p>Location: ".$item_info['tag'];
                    $report_info_array[] = "Location: ".$item_info['tag'];
                }
                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($sales_person){
                    $user_info = $this->simple_controller_info($sales_person);
                    $report_info .= "<p>Sales person: ".$user_info['name'];
                    $report_info_array[] = "Sales person: ".$user_info['name'];
                }

                $report_info .= "<p>Date range: ".$return_object['date_range_string']."</p>";
                $report_info_array[] = "Date range: ".$return_object['date_range_string']."";
                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;


                $sales_sql = "
                left join documents on documents.id = invoice_bill_return_items.document_row_id 
                left join items on items.item_id = invoice_bill_return_items.item_id 
                left join tags as brand_info on brand_info.id = items.brand 
                left join item_units on item_units.id = items.default_unit_id 
                left join invoice_bill_returns on invoice_bill_returns.document_row_id = invoice_bill_return_items.document_row_id 
                left join invoice_bills on invoice_bills.document_row_id = invoice_bill_returns.document_row_id_of  
                left join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
                left join tags on tags.id = customer_vendors.area 
                left join user_sales_records on user_sales_records.document_row_id = invoice_bills.document_row_id
                left join controllers on controllers.user_id = user_sales_records.user_id 
                where documents.active != :delete and documents.type_option = :type_option 
                ";
                $sales_sql_data = array(
                    ":delete" => 2,
                    ":type_option" => "sale_return",
                );
                if ($branch_id){
                    $sales_sql .= " and documents.branch_id = :branch_id ";
                    $sales_sql_data[':branch_id'] = $branch_id;
                }
                if ($area){
                    $sales_sql .= " and customer_vendors.area = :area ";
                    $sales_sql_data[':area'] = $area;
                }
                if ($sales_person){
                    $sales_sql .= " and user_sales_records.user_id = :sales_person ";
                    $sales_sql_data[':sales_person'] = $sales_person;
                }
                if ($item_id){
                    $sales_sql .= " and items.item_id = :item_id ";
                    $sales_sql_data[':item_id'] = $item_id;
                }
                if ($start_date){
                    $sales_sql .= " and DATE(documents.time)>=:start_date ";
                    $sales_sql_data[':start_date'] = $start_date;

                }
                if ($end_date){
                    $sales_sql .= " and DATE(documents.time)<=:end_date ";
                    $sales_sql_data[':end_date'] = $end_date;

                }

                $sales_columns = "documents.member_id as document_member_id,documents.document_id,documents.type as document_type,
                documents.type_option as document_type_option,brand_info.tag as brand_name,customer_vendors.english_address,
                invoice_bill_return_items.line_total,item_units.unit_name,items.name as item_name,controllers.name as sales_person_name,
                tags.tag as location,customer_vendors.company_name,items.model_number,documents.time,controllers.name as sales_person_name";
                $sales_data = $common->retriever("invoice_bill_return_items",$sales_columns,$sales_sql,$sales_sql_data,true);

                $total = 0;
                foreach ($sales_data as $index => $item){
                    $total += $item['line_total'];
                    $sales_data[$index]['date'] = $common->text_date_time(TIME_FORMAT,$item['time']);
                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }
                $return_object['total'] = $total;
                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Sale return report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;


                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"sale return report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function stock_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->stock_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                if (isset($_REQUEST['branch_id'])){
                    $branch_id = $_REQUEST['branch_id'];
                    if (!$branch_id){
                        $branch_id = $common->logged_branch_id();
                    }
                    elseif ($branch_id == "all"){
                        $branch_id = "";
                    }
                }
                else{
                    $branch_id = $common->logged_branch_id();
                }
                $category = "";
                if (isset($_REQUEST['category'])){
                    $category = $_REQUEST['category'];
                }
                
                $brand = "";
                if (isset($_REQUEST['brand'])){
                    $brand = $_REQUEST['brand'];
                }

                $group = "";
                if (isset($_REQUEST['group'])){
                    $group = $_REQUEST['group'];
                }


                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }

                $return_object['branch_id'] = $_REQUEST['branch_id'];

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);
                if ($branch_id){
                    $branch_info = $this->branch_info($branch_id);
                    $report_info .= "<p>Delivery center: ".$branch_info['name'];
                    $report_info_array[] = "Delivery center: ".$branch_info['name'];
                }
                else{
                    $report_info .= "<p>Delivery center: All";
                    $report_info_array[] = "Delivery center: All";
                }

                if ($brand){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $brand
                    ));
                    $report_info .= "<p>Brand: ".$item_info['tag'];
                    $report_info_array[] = "Brand: ".$item_info['tag'];
                }
                if ($group){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $group
                    ));
                    $report_info .= "<p>Group: ".$item_info['tag'];
                    $report_info_array[] = "Group: ".$item_info['tag'];
                }

                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($category){
                    $info_sql = "
                    where categories.id = :id 
                    ";
                    $item_info = $common->retriever("categories","categories.*",$info_sql,array(
                        ":id" => $category
                    ));
                    $report_info .= "<p>Category: ".$item_info['name'];
                    $report_info_array[] = "Category: ".$item_info['name'];

                }

                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $stock_sql = "left join items on items.item_id = branch_items.item_id 
                left join categories on categories.id = items.category 
                left join tags as brand_info on brand_info.id = items.brand 
                left join tags as group_info on group_info.id = items.group_id 
                left join item_units on item_units.id = items.default_unit_id 
                left join branches on branches.branch_id = branch_items.branch_id 
                where branch_items.id > :initial and items.active != :delete";
                $stock_sql_data = array(
                    ":delete" => 2,
                    ":initial" => 0,
                );
                if ($branch_id){
                    $stock_sql .= " and branch_items.branch_id = :branch_id ";
                    $stock_sql_data[':branch_id'] = $branch_id;
                }
                if ($brand){
                    $stock_sql .= " and items.brand = :brand ";
                    $stock_sql_data[':brand'] = $brand;
                }
                if ($group){
                    $stock_sql .= " and items.group_id = :group_id ";
                    $stock_sql_data[':group_id'] = $group;
                }
                if ($item_id){
                    $stock_sql .= " and items.item_id = :item_id ";
                    $stock_sql_data[':item_id'] = $item_id;
                }
                if ($category){
                    $stock_sql .= " and items.category = :category ";
                    $stock_sql_data[':category'] = $category;
                }



                $sales_columns = "branch_items.stock,item_units.unit_name,brand_info.tag as brand_name,group_info.tag as group_name,
                categories.name as category_name,items.name as item_name,branches.name as branch_name,
                case when categories.name is null then 'Uncategorized' else categories.name end as category_name,
                items.model_number";
                $sales_data = $common->retriever("branch_items",$sales_columns,$stock_sql,$stock_sql_data,true);
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }



                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Stock report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"stock report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }
        function item_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->stock_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $category = "";
                if (isset($_REQUEST['category'])){
                    $category = $_REQUEST['category'];
                }

                $brand = "";
                if (isset($_REQUEST['brand'])){
                    $brand = $_REQUEST['brand'];
                }

                $group = "";
                if (isset($_REQUEST['group'])){
                    $group = $_REQUEST['group'];
                }


                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }

                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);


                if ($brand){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $brand
                    ));
                    $report_info .= "<p>Brand: ".$item_info['tag'];
                    $report_info_array[] = "Brand: ".$item_info['tag'];
                }
                if ($group){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $group
                    ));
                    $report_info .= "<p>Group: ".$item_info['tag'];
                    $report_info_array[] = "Group: ".$item_info['tag'];
                }


                if ($category){
                    $info_sql = "
                    where categories.id = :id 
                    ";
                    $item_info = $common->retriever("categories","categories.*",$info_sql,array(
                        ":id" => $category
                    ));
                    $report_info .= "<p>Category: ".$item_info['name'];
                    $report_info_array[] = "Category: ".$item_info['name'];

                }
                $report_info .= "<p>Date: ".date("M d,Y")."</p>";
                $report_info_array[] = "Date range: ".date("M d,Y")."";

                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $stock_sql = " left join categories on categories.id = items.category 
                left join tags as brand_info on brand_info.id = items.brand 
                left join tags as group_info on group_info.id = items.group_id 
                left join item_units on item_units.id = items.default_unit_id 
                where items.active != :delete";
                $stock_sql_data = array(
                    ":delete" => 2,
                );

                if ($brand){
                    $stock_sql .= " and items.brand = :brand ";
                    $stock_sql_data[':brand'] = $brand;
                }
                if ($group){
                    $stock_sql .= " and items.group_id = :group_id ";
                    $stock_sql_data[':group_id'] = $group;
                }

                if ($category){
                    $stock_sql .= " and items.category = :category ";
                    $stock_sql_data[':category'] = $category;
                }



                $current_time = $common->custom_time();
                $stock_sql_data[':current_time'] = $current_time;
                $sales_columns = "brand_info.tag as brand_name,group_info.tag as group_name,
                categories.name as category_name,items.name as item_name,
                case when categories.name is null then 'Uncategorized' else categories.name end as category_name,
                items.model_number,items.code,item_units.unit_name,
                case when items.active = 1 then 'active' else 'inactive' end as status,
                case when items.end_time > :current_time and promotion_status = 1 then 'Offer on' else 'Offer off' end 
                as promotion_status,items.bangla_item_name 
                ";
                $sales_data = $common->retriever("items",$sales_columns,$stock_sql,$stock_sql_data,true);
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }



                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Item report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }
                        $excel_rows[] = $sales_data;

                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"item report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function promotion_item_report($export=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $validator = new data_validator($common->connection);
            $validation = $validator->stock_report_info_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{

                $branch_id = "";
                $category = "";
                if (isset($_REQUEST['category'])){
                    $category = $_REQUEST['category'];
                }

                $brand = "";
                if (isset($_REQUEST['brand'])){
                    $brand = $_REQUEST['brand'];
                }

                $group = "";
                if (isset($_REQUEST['group'])){
                    $group = $_REQUEST['group'];
                }


                $item_id = "";
                if (isset($_REQUEST['item_id'])){
                    $item_id = $_REQUEST['item_id'];
                }

                $return_object['branch_id'] = $branch_id;


                $software_info = $this->software_info();
                $company_name = $software_info['company_name'];
                $report_info = "<h4>$company_name</h4>";
                $report_info_array = array($company_name);

                if ($brand){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $brand
                    ));
                    $report_info .= "<p>Brand: ".$item_info['tag'];
                    $report_info_array[] = "Brand: ".$item_info['tag'];
                }
                if ($group){
                    $info_sql = "where tags.id = :id 
                    ";
                    $item_info = $common->retriever("tags","*",$info_sql,array(
                        ":id" => $group
                    ));
                    $report_info .= "<p>Group: ".$item_info['tag'];
                    $report_info_array[] = "Group: ".$item_info['tag'];
                }

                if ($item_id){
                    $info_sql = "left join tags on tags.id = items.brand 
                    where items.item_id = :item_id 
                    ";
                    $item_info = $common->retriever("items","items.*,tags.tag as brand_name",$info_sql,array(
                        ":item_id" => $item_id
                    ));
                    $report_info .= "<p>Item: ".$item_info['name']."<span class='uk-display-block uk-text-muted'>".$item_info['brand_name']."</span>";
                    $report_info_array[] = "Item: ".$item_info['name']." ".$item_info['brand_name']."";
                }
                if ($category){
                    $info_sql = "
                    where categories.id = :id 
                    ";
                    $item_info = $common->retriever("categories","categories.*",$info_sql,array(
                        ":id" => $category
                    ));
                    $report_info .= "<p>Category: ".$item_info['name'];
                    $report_info_array[] = "Category: ".$item_info['name'];

                }
                $report_info_array[] = "Date: ".date("M d,Y");
                $report_info .= "<p>Date: ".date("M d,Y");

                $return_object['report_info'] = $report_info;
                $footer_text = "";
                $logged_user_info = $this->simple_controller_info($common->logged_user_id());
                if ($logged_user_info){
                    $footer_text .= "Generated by ".$logged_user_info['name'];
                }
                $footer_text .= " - on ".date("M d,Y H:i:s A");
                $return_object['print_time'] = $footer_text;

                $stock_sql = " left join categories on categories.id = items.category 
                left join tags as brand_info on brand_info.id = items.brand 
                left join tags as group_info on group_info.id = items.group_id 
                left join item_units on item_units.id = items.default_unit_id 
                where items.active != :delete and items.promotion_status = :status and end_time > :current_time";
                $stock_sql_data = array(
                    ":delete" => 2,
                    ":status" => 1,
                    ":current_time" => $common->custom_time(),
                );

                if ($brand){
                    $stock_sql .= " and items.brand = :brand ";
                    $stock_sql_data[':brand'] = $brand;
                }
                if ($group){
                    $stock_sql .= " and items.group_id = :group_id ";
                    $stock_sql_data[':group_id'] = $group;
                }
                if ($item_id){
                    $stock_sql .= " and items.item_id = :item_id ";
                    $stock_sql_data[':item_id'] = $item_id;
                }
                if ($category){
                    $stock_sql .= " and items.category = :category ";
                    $stock_sql_data[':category'] = $category;
                }



                $sales_columns = "item_units.unit_name,brand_info.tag as brand_name,group_info.tag as group_name,
                categories.name as category_name,items.name as item_name,
                case when categories.name is null then 'Uncategorized' else categories.name end as category_name,
                items.model_number,items.item_id,items.promotion_category,items.end_time";
                $sales_data = $common->retriever("items",$sales_columns,$stock_sql,$stock_sql_data,true);
                /// promotion rules merge
                $item_ids = array();
                foreach ($sales_data as $item){
                    $item_ids[] = $item['item_id'];
                }
                $join_item_ids = $common->sql_in_maker($item_ids);
                $promotion_rules = $common->retriever("item_promotion_rules","*","where item_id in($join_item_ids) and active != :delete",array(
                    ":delete" => 2
                ),true);
                foreach ($sales_data as $index => $item){
                    $item_rules = $common->filter_in_array($promotion_rules,array(
                        "item_id" => $item['item_id']
                    ));
                    $promotion_category = "N/A";
                    if ($item['promotion_category']){
                        $promotion_category = $common->readable_text($item['promotion_category']);
                    }
                    $rule_string = "";
                    $rule_string_array = array();
                    foreach ($item_rules as $rule){
                        $line_string = "Sale QTY ".$rule['sale_quantity']." : ";
                        if ($rule['bonus_type'] == "quantity"){
                            $line_string .= "Bonus QTY ".$rule['amount'];
                        }
                        else{
                            $line_string .= "Discount amount ".$rule['amount'];
                        }
                        $rule_string_array[] = $line_string;
                    }
                    $rule_string = join(",<br> ",$rule_string_array);

                    $sales_data[$index]['promotion_category'] = $promotion_category;
                    $sales_data[$index]['rule'] = $rule_string;
                    $sales_data[$index]['end_time'] = $common->text_date_time("",$item['end_time']);


                }
                if (!$export) {
                    $return_object['rows'] = $sales_data;
                }



                $return_object['status'] = 1;

                if ($export){
                    $excel_rows = array();
                    if ($sales_data){
                        $excel_rows[] = array("simple_row" => "Active promotion report");
                        foreach ($report_info_array as $line){
                            $excel_rows[] = array("simple_row" => $line);
                        }

                        $excel_rows[] = $sales_data;


                        try{
                            $result = $common->excel_file_maker_by_group($excel_rows,"active promotion report");
                            $return_object['status'] = 1;
                            $return_object = array_merge($return_object,$result);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                            $return_object['status'] = 0;
                        }
                    }
                    else{
                        $return_object['status']= 0;
                        $return_object['messages'][] = "Data not found";
                    }


                }
            }


            return $return_object;
        }

        function make_peity_visitor_data($rows_data){
            $result = array(
                "total" => 0,
                "data" => ""
            );
            $dates = array();
            foreach ($rows_data as $item){
                $dates[] = $item['date'];
            }
            $dates = array_unique($dates);
            $order_data = array();
            $total = 0;
            foreach ($dates as $date){
                $filter_by_date = $this->common->filter_in_array($rows_data,array(
                    "date" => $date
                ));
                $line_total = $this->total_amount_for_report($filter_by_date);
                $order_data[] = $line_total;
                $total += $line_total;
            }
            if ($rows_data){
                $result['total'] = $total;
                $result['data'] = join(",",$order_data);
            }

            return $result;
        }
        function date_range_account_balance_data($account_ids,$start_date,$end_date,$logged_branch_id){
            $common = $this->common;
            $last_date_ending_balance_data = $common->ending_balances(array(),$logged_branch_id,$account_ids,$end_date,"accural_paid_unpaid");
            $start_date_ending_balance_data = $common->ending_balances(array(),$logged_branch_id,$account_ids,$start_date,"accural_paid_unpaid");

            $total = 0;
            foreach ($account_ids as $account_id){

                $filter_last_data = $common->filter_in_array($last_date_ending_balance_data,array(
                    "account_id" => $account_id
                ));
                $last_amount = $this->total_amount_for_report($filter_last_data);

                $filter_start_data = $common->filter_in_array($start_date_ending_balance_data,array(
                    "account_id" => $account_id
                ));
                $start_amount = $this->total_amount_for_report($filter_start_data);
                $account_total = $last_amount - $start_amount;
                $total += $account_total;
            }
            return $total;
        }
        function dashboard_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $logged_branch_id = $common->logged_branch_id();
            $_REQUEST['branch_id'] = $logged_branch_id;
            //// get
            $current_date = date("Y-m-d");
            $blank_start_date = "0000-00-00";
            $_REQUEST['start_date'] = $blank_start_date;
            $_REQUEST['end_date'] = $current_date;

            /// total sales amount
            $prescriptions_sql = "where documents.active != :delete and documents.type_option = :type_option  and 
            date(documents.time) = :current_date";
            $prescriptions_columns = "1 as amount,time(documents.time) as date";
            $prescription_sql_data = array(
                ":delete" => 2,
                ":type_option" => "prescription",
                ":current_date" => $current_date,
            );
            $prescriptions_sql .= " and documents.branch_id = :branch_id ";
            $prescription_sql_data[':branch_id'] = $logged_branch_id;

            $prescriptions = $common->retriever("documents",$prescriptions_columns,$prescriptions_sql,$prescription_sql_data,true);
            $return_object['total_prescription'] = $this->make_peity_visitor_data($prescriptions);

            /// total appointments
            $appointments_sql = " 
            where appointments.active != :delete  and 
            date(appointments.time) = :current_date";
            $appointments_columns = "time(appointments.time) as date,1 as amount,appointments.active";
            $appointment_sql_data = array(
                ":delete" => 2,
                ":current_date" => $current_date,
            );
            if ($common->logged_user_type() == "seller"){
                $appointments_sql .= " and appointments.doctor_id = :user_id ";
                $appointment_sql_data[':user_id'] = $common->logged_user_id();
            }
            $appointments = $common->retriever("appointments",$appointments_columns,$appointments_sql,$appointment_sql_data,true);

            $return_object['total_appointment'] = $this->make_peity_visitor_data($appointments);
            $return_object['total_done_appointment'] = $this->make_peity_visitor_data($common->filter_in_array($appointments,array(
                "active" => 1
            )));

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }

            return $return_object;
        }
        function offline_data(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array(),
            );
            $common = $this->common;
            $offline_data = array();
            $cookies = $common->user_cookies_data();
            $logged_user_id = $cookies['logged_user_id'];
            $logged_branch_id = $cookies['logged_branch_id'];
            $logged_device_id = $cookies['device'];
            $logged_user_row_id = $cookies['logged_user_row_id'];
//            $software_info = $this->software_info();
            $user_settings = $this->settings_by_controller();
            $offline_settings = $user_settings['offline'];
            $invoice_limit = $offline_settings['invoice_limit'];
            $customer_limit = $offline_settings['customer_limit'];
            /// get logged branch information
            $branch_sql = "where branch_id = :branch_id";
            $branch_sql_data = array(
                ":branch_id" => $logged_branch_id
            );

            $branch_data = $common->retriever("branches","*",$branch_sql,$branch_sql_data);
//            if (!$branch_data){
//                $return_object['errors'][] = "Branch data not found";
//            }
            $offline_data['branches'][] = $branch_data;

            $bank_cash_data = $this->bank_cashes();
            if (isset($bank_cash_data['find_data'])){
                $bank_cash_data = $bank_cash_data['find_data'];
                $offline_data['bank_cashes'] = $bank_cash_data;
            }


            /// get logged user
            $controller_sql = "where user_id = :user_id";
            $controller_sql_data = array(
                ":user_id" => $logged_user_id
            );
            $controller_data = $common->retriever("controllers","controllers.*",$controller_sql,$controller_sql_data);
            if (!$controller_data){
                $return_object['errors'][] = "controller data not found";
            }
            $offline_data['controllers'][] = $controller_data;

            /// customer vendors
            $customer_id_digit = $common->id_type("customer");
            $customers_sql = "inner join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
            where customer_vendors.user_id like :user_id and customer_vendors.active != :active group by invoice_bills.receiver_id order by invoice_bills.id desc limit $customer_limit";
            $customers_sql_data = array(
                ":user_id" => $customer_id_digit."%",
                ":active" => 2,
            );
            $customers_data = $common->retriever("invoice_bills","customer_vendors.*",$customers_sql,$customers_sql_data,true);

            if (count($customers_data) < $customer_limit){
                // customer limit - query customer data + 1 no name customer
                $net_limit = $customer_limit - (count($customers_data) + 1);
                $above_customer_ids = array();
                foreach ($customers_data as $customer){
                    $above_customer_ids[] = $customer['user_id'];
                }
                $join_customer_ids = $common->sql_in_maker($above_customer_ids);
                $net_customer_sql = " where user_id not in($join_customer_ids) and active != :active and user_id like :user_id order by id desc limit $net_limit ";
                $net_customer_data = $common->retriever("customer_vendors","*",$net_customer_sql,array(
                    ":user_id" => $customer_id_digit."%",
                    ":active" => 2,
                ),true);
                $customers_data = array_merge($customers_data,$net_customer_data);
            }
            $offline_data['customer_vendors'] = $customers_data;


            // get no name user
            try{
                // check no name user available in customers data
                $check_noname = $common->filter_in_array($customers_data,array(
                    "name" => "Noname"
                ),false);
                if (!$check_noname){
                    $noname_user = $this->noname_customer();
                    if (!$noname_user){
                        $return_object['errors'][] = "No name customer info not found";
                    }
                    else{
                        $offline_data['customer_vendors'][] = $noname_user;
                    }
                }

            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            /// get device info
            $device_sql = "where id = :id";
            $device_sql_data = array(
                ":id" => $logged_device_id
            );
            $device_data = $common->retriever("devices","devices.*",$device_sql,$device_sql_data);
            if (!$device_data){
                $return_object['errors'][] = "device data not found";
            }
            $offline_data['devices'][] = $device_data;


            /// get branch_items
            $branch_items_sql = "where active != :active";
            $branch_items_sql_data = array(
                ":active" => 2
            );
            $branch_items_data = $common->retriever("branch_items","branch_items.*",$branch_items_sql,$branch_items_sql_data,true);
            $offline_data['branch_items'] = $branch_items_data;

            $branch_item_ids = array();
            foreach ($branch_items_data as $branch_item){
                $branch_item_ids[] = $branch_item['item_id'];
            }

            $join_branch_item_ids = $common->sql_in_maker($branch_item_ids);
            $document_row_ids_by_item_data = $common->retriever("invoice_bill_items","document_row_id","where item_id in($join_branch_item_ids) group by document_row_id",array(),true);

            $document_row_ids_by_item = array();
            foreach ($document_row_ids_by_item_data as $item){
                $document_row_ids_by_item[] = $item['document_row_id'];
            }
            $join_document_row_ids = $common->sql_in_maker($document_row_ids_by_item);
            $customer_ids = array();
            foreach ($customers_data as $customer){
                $customer_ids[] = $customer['user_id'];
            }
            $join_customer_ids = $common->sql_in_maker($customer_ids);
            /// get invoice bills
            $invoice_bills_sql = "inner join documents on documents.id = invoice_bills.document_row_id where documents.type = :type and 
            documents.type_option = :type_option and documents.active != :active and invoice_bills.receiver_id in($join_customer_ids) and 
            invoice_bills.document_row_id in($join_document_row_ids) 
            order by documents.id desc limit $invoice_limit";
            $invoice_bills_sql_data = array(
                ":active" => 2,
                ":type" => "invoice",
                ":type_option" => "cash_sale",
            );
            $invoice_bills_data = $common->retriever("invoice_bills","invoice_bills.*",$invoice_bills_sql,$invoice_bills_sql_data,true);

            $offline_data['invoice_bills'] = $invoice_bills_data;

            $invoice_bill_ids = array();
            foreach ($invoice_bills_data as $invoice){
                $invoice_bill_ids[] = $invoice['document_row_id'];
            }
            $join_invoice_bill_ids = $common->sql_in_maker($invoice_bill_ids);

            /// get documents
            $documents_sql = "where id in($join_invoice_bill_ids)";
            $documents_sql_data = array(
            );
            $documents_data = $common->retriever("documents","documents.*",$documents_sql,$documents_sql_data,true);

            $offline_data['documents'] = $documents_data;

            //// get invoice_creators
            $invoice_creators_sql = "left join controllers on controllers.user_id = invoice_bills.creator_id 
            where invoice_bills.document_row_id in($join_invoice_bill_ids) group by invoice_bills.creator_id";
            $invoice_creators_sql_data = array(
            );
            $invoice_creators_data = $common->retriever("invoice_bills","controllers.*",$invoice_creators_sql,$invoice_creators_sql_data,true);

            $offline_data['invoice_creators'] = $invoice_creators_data;
            

            //// get authorizations
            $authorizations_sql = "left join controllers on controllers.user_id = authorized_documents.user_id 
            where authorized_documents.document_row_id in($join_invoice_bill_ids)  group by authorized_documents.user_id";
            $authorizations_sql_data = array(

            );
            $authorizations_data = $common->retriever("authorized_documents","controllers.*",$authorizations_sql,$authorizations_sql_data,true);

            $offline_data['invoice_authorizers'] = $authorizations_data;

            //// get returns
            $returns_sql = "
            where invoice_bill_returns.document_row_id_of in($join_invoice_bill_ids)";
            $returns_sql_data = array(
            );
            $returns_data = $common->retriever("invoice_bill_returns","invoice_bill_returns.*",$returns_sql,$returns_sql_data,true);

            
            $offline_data['invoice_bill_returns'] = $returns_data;
            $return_document_row_ids = array();
            foreach ($returns_data as $return){
                $return_document_row_ids[] = $return['document_row_id'];
            }
            $join_return_document_ids = $common->sql_in_maker($return_document_row_ids);
            //// get return raw documents
            $return_raw_documents_sql = "where id in($join_return_document_ids)";
            $return_raw_documents_sql_data = array(
            );
            $return_raw_documents_data = $common->retriever("documents","documents.*",$return_raw_documents_sql,$return_raw_documents_sql_data,true);

            $offline_data['documents'] = array_merge($offline_data['documents'],$return_raw_documents_data);
            
            
            //// get document authorizations
            $returns_sql = "
            where authorized_documents.document_row_id in($join_invoice_bill_ids)";
            $returns_sql_data = array(
            );
            $returns_data = $common->retriever("authorized_documents","authorized_documents.*",$returns_sql,$returns_sql_data,true);

            $offline_data['authorized_documents'] = $returns_data;


            /// get invoice bill items
            $invoice_bill_items_sql = "where document_row_id in ($join_invoice_bill_ids)";
            $invoice_bill_items_sql_data = array(
            );
            $invoice_bill_items_data = $common->retriever("invoice_bill_items","invoice_bill_items.*",$invoice_bill_items_sql,$invoice_bill_items_sql_data,true);
            $offline_data['invoice_bill_items'] = $invoice_bill_items_data;

            /// get invoice transports
            $invoice_bill_transports_sql = "where document_row_id in ($join_invoice_bill_ids)";
            $invoice_bill_transports_sql_data = array(
            );
            $invoice_bill_transports_data = $common->retriever("invoice_bill_transports","invoice_bill_transports.*",$invoice_bill_transports_sql,$invoice_bill_transports_sql_data,true);
            $offline_data['invoice_bill_transports'] = $invoice_bill_transports_data;

            /// get item specifications
            $item_specifications_sql = "where active != :active and item_id in($join_branch_item_ids)";
            $item_specifications_sql_data = array(
                ":active" => 2
            );
            $item_specifications_data = $common->retriever("item_specifications","item_specifications.*",$item_specifications_sql,$item_specifications_sql_data,true);
            $offline_data['item_specifications'] = $item_specifications_data;

            /// get item units
            $item_units_sql = "where active != :active and item_id in($join_branch_item_ids)";
            $item_units_sql_data = array(
                ":active" => 2
            );
            $item_units_data = $common->retriever("item_units","item_units.*",$item_units_sql,$item_units_sql_data,true);
            $offline_data['item_units'] = $item_units_data;

            /// get items
            $items_sql = "where active != :active and item_id in($join_branch_item_ids)";
            $items_sql_data = array(
                ":active" => 2
            );
            $items_data = $common->retriever("items","items.*",$items_sql,$items_sql_data,true);
            $offline_data['items'] = $items_data;

            /// get categories
            $categories_sql = "where active != :active";
            $categories_sql_data = array(
                ":active" => 2
            );
            $categories_data = $common->retriever("categories","categories.*",$categories_sql,$categories_sql_data,true);
            $offline_data['categories'] = $categories_data;


            /// get transports
            $transports_sql = "where active != :active";
            $transports_sql_data = array(
                ":active" => 2
            );
            $transports_data = $common->retriever("transports","transports.*",$transports_sql,$transports_sql_data,true);
            $offline_data['transports'] = $transports_data;

            $transport_cost_types = array();
            foreach ($transports_data as $transport){
                $transport_cost_types[] = $transport['cost_type'];
            }
            $join_cost_types = $common->sql_in_maker($transport_cost_types);

            /// get area tags
            $tags_sql = "where active != :active and type = :type";
            $tags_sql_data = array(
                ":active" => 2,
                ":type" => "customer_vendor_area",
            );
            $tags_data = $common->retriever("tags","tags.*",$tags_sql,$tags_sql_data,true);
            $offline_data['tags'] = $tags_data;
            

            /// get last_updates
            $last_updates_sql = "where user_row_id = :user_row_id and device = :device";
            $last_updates_sql_data = array(
                ":device" => $logged_device_id,
                ":user_row_id" => $logged_user_row_id,
            );
            $last_updates_data = $common->retriever("last_updates","last_updates.*",$last_updates_sql,$last_updates_sql_data,true);

            $offline_data['last_updates'] = $last_updates_data;

            /// get payment requests
            $payment_requests_sql = "where document_row_id in($join_invoice_bill_ids)";
            $payment_requests_sql_data = array(
            );
            $payment_requests_data = $common->retriever("payment_requests","payment_requests.*",$payment_requests_sql,$payment_requests_sql_data,true);

            $offline_data['payment_requests'] = $payment_requests_data;

            $payment_request_row_ids = array();
            foreach ($payment_requests_data as $request){
                $payment_request_row_ids[] = $request['id'];
            }
            $join_payment_request_ids = $common->sql_in_maker($payment_request_row_ids);

            /// get payments
            $payments_sql = "where request_row_id in($join_payment_request_ids)";
            $payments_sql_data = array(
            );
            $payments_data = $common->retriever("payments","payments.*",$payments_sql,$payments_sql_data,true);

            $offline_data['payments'] = $payments_data;

            /// get special_items
            $special_items_sql = "where active != :active and item_id in($join_branch_item_ids)";
            $special_items_sql_data = array(
                ":active" => 2
            );
            $special_items_data = $common->retriever("special_items","special_items.*",$special_items_sql,$special_items_sql_data,true);

            $offline_data['special_items'] = $special_items_data;

            /// map sources for sales tax
            $account_map_info = $common->session_accounts_map_info();
            $accounts_map = $account_map_info['accounts_map'];
            if (!$accounts_map){
                $return_object['errors'][] = "Accounts map undefined";
            }
            else{
                $account_types_data = $this->accounts_types_data(false);
                $account_types_data = $account_types_data['find_data'];
                $sales_tax_map_sources = array();
                foreach ($account_types_data as $account){
                    $grand_parent_name = $account['grand_parent_name'];
                    $parent_name = $account['parent_name'];
                    if (strtolower($grand_parent_name) == 'liabilities' and strtolower($parent_name) == 'sales taxes'){
                        unset($account['grand_parent_name']);
                        unset($account['parent_name']);
                        $sales_tax_map_sources[] = $account;
                    }

                }
                $offline_data['map_sources'] = $sales_tax_map_sources;
            }


            $basic_info = $this->basic_info();
            // default settings model
            $offline_data['basic_requirements'][] = array(
                "type" => "common_settings",
                "data" => $this->software_info(true,false,$this->settings_need_false_keys(array(
                    "basic" => true,
                    "pos" => true,
                    "accounts" => true
                )))
            );
            $offline_data['basic_requirements'][] = array(
                "type" => "controller_settings",
                "data" => $basic_info['basic_info']['user_settings']
            );

            // get basic info
            $offline_data['basic_requirements'][] = array(
                "type" => "basic_info",
                "data" => $basic_info['basic_info']
            );

            // get main menus
            $main_menus = $this->main_menus();
            $offline_data['basic_requirements'][] = array(
                "type" => "main_menus",
                "list" => $main_menus['find_data']
            );

            //// make a synced number
            $synced_number = $common->get_last_amount("synced_number","",$logged_user_row_id,$logged_device_id);
            $synced_number = $common->number($synced_number + 1);
            try {
                $update_sync_number = $common->change_last_update("synced_number",$synced_number,"",false,$logged_user_row_id,$logged_device_id);
                if (!$update_sync_number){
                    $return_object['errors'][] = "Sync number update failed";
                }
                else{
                    $offline_data['basic_requirements'][] = array(
                        "type" => "synced_number",
                        "value" => strval($synced_number)
                    );
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            if (!$common->error_in_object($return_object)){
                foreach ($offline_data as $key => $data){
                    $offline_data[$key] = $common->number_provider_of_query_data($data);
                }

                $return_object['offline_data'] = $offline_data;
                $return_object['status'] = 1;
            }
            return $return_object;

        }

    }

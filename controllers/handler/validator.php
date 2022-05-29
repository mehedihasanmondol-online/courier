<?php
    use Rakit\Validation\Validator;
    use Rakit\Validation\Rule;
    class data_validator extends accounts_data_validator {
        public $common;
        public $retriever;
        public $initial;
        function __construct($connection_object = null)
        {
            $db = new common($connection_object);
            $initial = new initial_data($connection_object);
            $this->retriever = new retrieve($connection_object);
            $this->initial = $initial;
            $this->common = $db;
        }
        function validate($rules = [],$messages = [], $methods = false){

            $validate_object = new stdClass();
            $validate_object->status = true;
            $validate_object->messages = [];
            $data_methods = $_REQUEST + $_FILES;
            if ($methods){
                $data_methods = $methods;
            }
            $validator = new Validator($messages);
            try{
                $validator->addValidator('positive_number', new positiveNumber());
                $validator->addValidator('greater_than', new greaterThan());
                $validator->addValidator('less_than', new lessThan());
                $validator->setValidator('integer', new CustomInteger());
            }catch (Exception $exception){
                $validate_object->status = false;
                $validate_object->messages = [$exception->getMessage()];
            }

//            echo "<pre>";
//            print_r($data_methods);
            $validation = $validator->validate($data_methods, $rules);

            if ($validation->fails()) {
                // handling errors
                $errors = $validation->errors();
                $error_list = $errors->all();
                $validate_object->status = false;
                $validate_object->messages = $error_list;
            }
            return $validate_object;
        }

        function controller_info_validator($controller_type,$member_id_validate = true,$connection_object=null){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (!isset($_REQUEST['designation']) and isset($_REQUEST['before_designation'])){
                $_REQUEST['designation'] = $_REQUEST['before_designation'];
            }
            $rules = [
                'name'                  => 'required',
                'member_id'             => 'required',
                'email'                 => 'required|email',
                'mobile'                => 'required|integer|min:10',
                'designation'           => 'required',
//                'joining_date'          => 'required|date',
//                'basic_salary'          => 'required|numeric',
//                'nid'                   => 'required|uploaded_file',
                'password'              => 'required|min:8',
//                'second_contact'        => 'integer|min:10',
                'maximum_device_allow'        => 'integer|positive_number|greater_than:0',
                'commission'        => 'numeric|positive_number',
            ];
            if ($controller_type !== "system_designer" and $controller_type !== "admin" and $controller_type !== "seller" and $controller_type !== "customer_controller" and $controller_type !== "vendor_controller"){
                $rules['department'] = "required";
            }

            if ($controller_type == "seller"){
                $rules['nid'] = "required|uploaded_file";
                unset($rules['designation']);
            }
            if ($controller_type == "customer_controller" or $controller_type == "vendor_controller"){
                unset($rules['email']);
            }


            $same_user = false;
            $maximum_device_allow = 0;
            if (isset($_REQUEST['maximum_device_allow'])){
                $maximum_device_allow = $_REQUEST['maximum_device_allow'];
            }

            // if editable is true. then nid is optional
            if(isset($_REQUEST['edit'])){
                unset($rules['nid']);
                unset($rules['password']);
                if ($_REQUEST['user_id'] == $_SESSION['logged_user_id']){
                    $same_user = true;
                }
            }
            /// if registration of customer/company by public
            if (isset($_REQUEST['registration']) or isset($_REQUEST['auto_sign_up'])){
                unset($rules['designation']);
            }
            $original_connection = $this->common->connection;
            if ($connection_object){
                $this->common->connection = $connection_object;
            }
            $software_info = $this->retriever->software_info_without_error(array(),$this->common->connection);

            $validation = $this->validate($rules,[
                "nid" => "Nid/Passport/License required"
            ]);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{

                $md_5_password = md5($_REQUEST['password']);
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }

                if (isset($_REQUEST['registration'])){
                    $_REQUEST['verify'] = 0;
                }


                $verify = 1;
                if (isset($_REQUEST['verify'])){
                    $verify = $_REQUEST['verify'];
                }
                

                $parcel_create_permission = 0;
                if (isset($_REQUEST['parcel_create_permission'])){
                    $parcel_create_permission = $_REQUEST['parcel_create_permission'];
                }


                $signature_switch = 0;
                if (isset($_REQUEST['signature_switch'])){
                    $signature_switch = $_REQUEST['signature_switch'];
                }

                $department = "";
                if (isset($_REQUEST['department'])){
                    $department = $_REQUEST['department'];
                }

                $commission = 0;
                if ($controller_type == "seller" and isset($_REQUEST['registration'])){
                    $commission = 1;
                }
                if (isset($_REQUEST['commission'])){
                    $commission = $_REQUEST['commission'];
                }
                $return_commission = 0;
                if (isset($_REQUEST['return_commission'])){
                    $return_commission = $_REQUEST['return_commission'];
                }

                if (isset($_REQUEST['before_commission']) and !isset($_REQUEST['commission'])){
                    $commission = $_REQUEST['before_commission'];
                }


                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":member_id" => $_REQUEST['member_id'],
                    ":mobile" => $_REQUEST['mobile'],
                    ":email" => $_REQUEST['email'],
                    ":second_contact" => $_REQUEST['second_contact'],
                    ":password" => $md_5_password,
                    ":designation" => $_REQUEST['designation'] ?? '',
                    ":joining_date" => $_REQUEST['joining_date'] ?? '',
                    ":basic_salary" => $_REQUEST['basic_salary'] ?? 0,
                    ":blood_group" => $_REQUEST['blood_group'] ?? '',
                    ":active" => $active,
                    ":department" => '',
                    ":commission" => $commission,
                    ":delivery_commission" => $_REQUEST['delivery_commission'] ?? 0,
                    ":pickup_commission" => $_REQUEST['pickup_commission'] ?? 0,
                    ":return_commission" => $return_commission,
                    ":address" => $_REQUEST['address'],
                    ":time" => $this->common->custom_time(),
                    ":login_schedule_switch" => $_REQUEST['login_schedule_switch'],
                    ":login_schedule" => $_REQUEST['login_schedule'],
                    ":signature_switch" => $signature_switch,
                    ":expert" => isset($_REQUEST['expert']) ? $_REQUEST['expert'] : "",
                    ":biography" => isset($_REQUEST['biography']) ? $_REQUEST['biography'] : "",
                    ":time_per_patient" => isset($_REQUEST['time_per_patient']) ? $_REQUEST['time_per_patient'] : "",
                    ":location" => $_REQUEST['location'] ?? '',
                    ":website" => $_REQUEST['website'] ?? '',
                    ":bank_information" => $_REQUEST['bank_information'] ?? '',
                    ":parcel_create_permission" => $parcel_create_permission,
                    ":verify" => $verify,
                );


                $return_object['data'] = $data;
                // mobile number existence
                try{
                    $mobile_full_number = $_REQUEST['mobile'];
                    $mobile = substr($mobile_full_number,-10);
                    $sql = " where mobile like :mobile and active != :active ";
                    $sql_data = array(
                        ":mobile" => "%".$mobile,
                        ":active" => 2,
                    );
                    /// editable is true mobile number will be with not self user id
                    if (isset($_REQUEST['edit'])){
                        $sql .= " and user_id != :user_id";
                        $sql_data[":user_id"] = $_REQUEST['user_id'];
                    }
                    $check_mobile = $this->common->retriever("controllers","user_id",$sql,$sql_data,false);
                    if ($check_mobile){
                        $return_object['messages'][] = "Mobile number already exist";
                        $return_object['status'] = 0;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Mobile check error for ".$exception->getMessage();
                }

                if (!isset($_REQUEST['auto_sign_up'])){
                    // email existence
                    try{
                        $email = $_REQUEST['email'];
                        if ($email){
                            $sql = " where email = :email and active != :active ";
                            $sql_data = array(
                                ":email" => $email,
                                ":active" => 2
                            );
                            /// editable is true email will be with not self user id
                            if (isset($_REQUEST['edit'])){
                                $sql .= " and user_id != :user_id";
                                $sql_data[":user_id"] = $_REQUEST['user_id'];
                            }
                            $check_email = $this->common->retriever("controllers","user_id",$sql,$sql_data,false);
                            if ($check_email){
                                $return_object['messages'][] = "Email already exist";
                                $return_object['status'] = 0;
                            }
                        }

                    }catch (Exception $exception){
                        $return_object['errors'][] = "Email check error for ".$exception->getMessage();
                    }
                }


                /// access menu  entry
                if (isset($_REQUEST['menu_ids'])){
                    $menus_ids = $_REQUEST['menu_ids'];
                    $data_for_entry = array();
                    $estimate_menu_ids = $this->initial->estimated_access_menus($controller_type);
                    $user_id = "";
                    $type = "access_menu";
                    $type_option = "admin";
                    $active = 0;
                    if ($menus_ids[0] == "all"){
                        $active = 1;
                    }
                    $first_stage_ids = array(95,42,93,99,100,105,145,146,159,158);
                    $selected_first_stage_ids = array();
                    $time = $this->common->custom_time();
                    foreach ($estimate_menu_ids as $item){
                        $menu_id = $item['id'];
                        if ($menus_ids[0] != "all"){
                            if (!in_array($menu_id,$first_stage_ids)){
                                if (in_array($menu_id,$menus_ids)){
                                    $active = 1;
                                }
                                else{
                                    $active = 0;
                                }
                            }
                            else{
                                if (in_array($menu_id,$menus_ids)){
                                    $selected_first_stage_ids[] = $menu_id;
                                }
                            }

                        }


                        $object = array(
                            ":user_id" => $user_id,
                            ":type" => $type,
                            ":type_option" => $type_option,
                            ":active" => $active,
                            ":time" => $time,
                            ":value" => $menu_id,
                        );
                        $data_for_entry[] = $object;
                    }
                    foreach ($selected_first_stage_ids as $id){
                        $filter_childes = $this->common->filter_in_array($estimate_menu_ids,array(
                            "parent_id" => $id
                        ));
                        foreach ($filter_childes as $menu){

                            $data_for_entry[] = array(
                                ":user_id" => $user_id,
                                ":type" => $type,
                                ":type_option" => $type_option,
                                ":active" => 1,
                                ":time" => $time,
                                ":value" => $menu['id'],
                            );
                        }
                    }
                    $return_object['estimate_access_menus'] = $data_for_entry;
                }
                else{
                    if (isset($_REQUEST['edit'])){
                        $user_type = $this->common->id_type_name($_REQUEST['user_id']);
                        if ($user_type == "admin"){
                            if (isset($_REQUEST['edit']) and ($_REQUEST['user_id'] != $_SESSION['logged_user_id'])){
                                $return_object['messages'][] = "Access menus not set";
                            }
                        }
                    }


                }
                /// Permission parts  entry
                if (isset($_REQUEST['permission_parts'])){
                    $menus_ids = $_REQUEST['permission_parts'];
                    $data_for_entry = array();
                    $estimate_menu_ids = $this->initial->admin_permission_parts();
                    $user_id = "";
                    $type = "permission_part";
                    $type_option = "admin";
                    $active = 0;
                    if ($menus_ids[0] == "all"){
                        $active = 1;
                    }
                    $first_stage_ids = array(1,7,27,40,59,60,69);
                    $second_stage_ids = array(2,8,13,16,20,54,24,28,32,36,41,44,61,70);
                    $selected_first_stage_ids = array();
                    $selected_second_stage_ids = array();
                    $time = $this->common->custom_time();
                    foreach ($estimate_menu_ids as $item){
                        $menu_id = $item['id'];
                        if ($menus_ids[0] != "all"){
                            $process = true;

                            if (in_array($menu_id,$first_stage_ids)){
                                $process = false;
                                if (in_array($menu_id,$menus_ids)){
                                    $selected_first_stage_ids[] = $menu_id;
                                }
                            }
                            elseif (in_array($menu_id,$second_stage_ids)){
                                $process = false;
                                if (in_array($menu_id,$menus_ids)){
                                    $selected_second_stage_ids[] = $menu_id;
                                }
                            }

                            if ($process){
                                if (in_array($menu_id,$menus_ids)){
                                    $active = 1;
                                }
                                else{
                                    $active = 0;
                                }
                            }

                        }

                        $object = array(
                            ":user_id" => $user_id,
                            ":type" => $type,
                            ":type_option" => $type_option,
                            ":active" => $active,
                            ":time" => $time,
                            ":value" => $menu_id,
                        );
                        $data_for_entry[] = $object;
                    }

//                    echo "<pre>";

                    foreach ($selected_first_stage_ids as $id){
                        $filter_childes = $this->common->filter_in_array($estimate_menu_ids,array(
                            "parent_id" => $id
                        ));
                        foreach ($filter_childes as $child){
                            $selected_second_stage_ids[] = $child['id'];
                        }
                    }


                    foreach ($selected_second_stage_ids as $id){
                        $filter_childes = $this->common->filter_in_array($estimate_menu_ids,array(
                            "parent_id" => $id
                        ));
                        foreach ($filter_childes as $menu){

                            $data_for_entry[] = array(
                                ":user_id" => $user_id,
                                ":type" => $type,
                                ":type_option" => $type_option,
                                ":active" => 1,
                                ":time" => $time,
                                ":value" => $menu['id'],
                            );
                        }
                    }


//                    print_r($selected_first_stage_ids);
//                    print_r($selected_second_stage_ids);



                    $return_object['permission_parts'] = $data_for_entry;
                }
                else{
//                    if (isset($_REQUEST['edit'])){
//                        $user_type = $this->common->id_type_name($_REQUEST['user_id']);
//                        if ($user_type == "admin"){
//                            if (isset($_REQUEST['edit']) and ($_REQUEST['user_id'] != $_SESSION['logged_user_id'])){
//                                $return_object['messages'][] = "Permission parts not set";
//                            }
//                        }
//                    }


                }


                /// permission branches entry
                $branches_data = $this->retriever->branches("branch_id,name",$this->common->connection);
                $multiple_branch = $software_info['multiple_branch'];
                if (!$multiple_branch){
                    foreach ($branches_data['find_data'] as $branch){
                        $_REQUEST['permission_branches'][] = $branch['branch_id'];
                    }
                }

                if (isset($_REQUEST['permission_branches'])){
                    $part_ids = $_REQUEST['permission_branches'];
                    $data_for_entry = array();
                    $branches = array();

                    if (isset($branches_data['find_data'])){
                        $branches = $branches_data['find_data'];
                    }



                    $estimate_ids = $branches;
                    $user_id = "";
                    $type = "permission_branch";
                    $type_option = "admin";
                    $active = 0;
                    if ($part_ids[0] == "all"){
                        $active = 1;
                    }
                    $time = $this->common->custom_time();
                    foreach ($estimate_ids as $item){
                        $menu_id = $item['branch_id'];
                        if ($part_ids[0] != "all"){
                            if (in_array($menu_id,$part_ids)){
                                $active = 1;
                            }
                            else{
                                $active = 0;
                            }
                        }
                        $object = array(
                            ":user_id" => $user_id,
                            ":type" => $type,
                            ":type_option" => $type_option,
                            ":active" => $active,
                            ":time" => $time,
                            ":value" => $menu_id,
                        );
                        $data_for_entry[] = $object;
                    }
                    $return_object['permission_branches'] = $data_for_entry;
                }
            }
            //// check branch or access menu available or not
            if($controller_type == "admin" or $controller_type == "worker" or $controller_type == "seller"){
                if (!$same_user){
                    $multiple_branch = $software_info['multiple_branch'];
                    if ($multiple_branch){
                        if (!isset($_REQUEST['permission_branches'])){
                            $return_object['messages'][] = "At least one branch required";
                        }
                    }


                    if($controller_type == "admin"){
                        if (!isset($_REQUEST['menu_ids'])){
                            $return_object['messages'][] = "At least one menu required";
                        }
                    }
                    if (isset($_REQUEST['maximum_device_allow'])){
                        if (!$maximum_device_allow){
                            $return_object['messages'][] = "(Minimum device allow) minimum 1 required";
                        }
                    }


                }

            }

            $this->common->connection = $original_connection;
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }

        function vendor_info_validator($user_type=""){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name'                  => 'required',
                'member_id'             => 'required',
//                'birth_date'          => 'required',
//                'gender'          => 'required',
                'address_line_1'        => 'required',
                'mobile'                => 'required|integer',
                'commission'                => 'numeric|positive_number',
            ];

            $_REQUEST['member_id'] = isset($_REQUEST['member_id']) ? $_REQUEST['member_id'] : "";
            $_REQUEST['company_name'] = isset($_REQUEST['company_name']) ? $_REQUEST['company_name'] : "";
            $_REQUEST['email'] = isset($_REQUEST['email']) ? $_REQUEST['email'] : "";
            $_REQUEST['address_line_2'] = isset($_REQUEST['address_line_2']) ? $_REQUEST['address_line_2'] : "";
            $_REQUEST['area'] = isset($_REQUEST['area']) ? $_REQUEST['area'] : "";

            $_REQUEST['english_address'] = isset($_REQUEST['english_address']) ? $_REQUEST['english_address'] : "";
            $_REQUEST['alternate_name'] = isset($_REQUEST['alternate_name']) ? $_REQUEST['alternate_name'] : "";
            $_REQUEST['birth_date'] = isset($_REQUEST['birth_date']) ? $_REQUEST['birth_date'] : "";
            $_REQUEST['age'] = isset($_REQUEST['age']) ? $_REQUEST['age'] : "";
            $_REQUEST['gender'] = isset($_REQUEST['gender']) ? $_REQUEST['gender'] : "";
            $_REQUEST['commission'] = isset($_REQUEST['commission']) ? $_REQUEST['commission'] : 0;


            if (isset($_REQUEST['from_pos']) or isset($_REQUEST['from_sync'])){
                unset($rules['member_id']);
                unset($rules['company_name']);
                unset($rules['email']);
                unset($rules['address_line_1']);
                unset($rules['address_line_2']);
            }


            if (!$edit){
                if ($user_type == ""){
                    $return_object['errors'][] = "User type not defined";
                }

            }

            if (isset($_REQUEST['from_document'])){
                unset($rules['member_id']);

                $_REQUEST['member_id'] = "";
            }

            $messages = [
                'birth_date' => 'Age required',
                'address_line_1' => 'Address required',
                'bangla_company_name' => 'Company name (Bangla) required',
                'ware_house_type' => 'Vendor type required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                elseif (isset($_REQUEST['registration'])){
                    $active = 1;
                }
                $business_category = "";
                if (isset($_REQUEST['business_category'])){
                    $business_category = $_REQUEST['business_category'];
                }
                $ware_house_type = "";
                if (isset($_REQUEST['ware_house_type'])){
                    $ware_house_type = $_REQUEST['ware_house_type'];
                }
                if (!isset($_REQUEST['second_contact'])){
                    $_REQUEST['second_contact'] = "";
                }
                if (!isset($_REQUEST['bangla_company_name'])){
                    $_REQUEST['bangla_company_name'] = "";
                }
                if (!isset($_REQUEST['contact_person'])){
                    $_REQUEST['contact_person'] = "";
                }
                if (!isset($_REQUEST['sales_person'])){
                    $_REQUEST['sales_person'] = "";
                }
                if (!isset($_REQUEST['area'])){
                    $_REQUEST['area'] = "";
                }





                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":company_name" => $_REQUEST['name'],
                    ":member_id" => $_REQUEST['member_id'],
                    ":mobile" => $_REQUEST['mobile'],
                    ":email" => $_REQUEST['email'],
                    ":area" => $_REQUEST['area'],
                    ":address_line_1" => $_REQUEST['address_line_1'],
                    ":address_line_2" => $_REQUEST['address_line_2'],
                    ":ware_house_type" => $ware_house_type,
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                    ":balance" => 0,
                    ":business_category" => $business_category,
                    ":second_contact" => $_REQUEST['second_contact'],
                    ":bangla_company_name" => $_REQUEST['bangla_company_name'],
                    ":contact_person" => $_REQUEST['contact_person'],
                    ":sales_person" => $_REQUEST['sales_person'],
                    ":english_address" => $_REQUEST['english_address'],
                    ":alternate_name" => $_REQUEST['alternate_name'],
                    ":birth_date" => $_REQUEST['birth_date'],
                    ":gender" => $_REQUEST['gender'],
                    ":commission" => $_REQUEST['commission'],
                );

                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function raw_item_info_validator(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'item_name'            => 'required',
                'item_code'            => 'required',
//                'item_id'              => 'required',
                'price'                => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ":item_name" => $_REQUEST['item_name'],
                    ":item_code" => $_REQUEST['item_code'],
                    ":price" => $_REQUEST['price'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time()
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function item_category_info_validator(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'category_name'            => 'required',
                'id'                => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ":category_name" => $_REQUEST['category_name'],
                    ":id" => $_REQUEST['id'],
                    ":icon" => $_REQUEST['icon'],
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }

        function map_source_info_validator(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name'            => 'required',
                'id'                => 'required',
                'source_type'                => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{

                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":id" => $_REQUEST['id'],
                    ":comment" => $_REQUEST['comment'],
                    ":icon" => $_REQUEST['icon']
                );


                // check existence
                $source_type = $_REQUEST['source_type'];
                $name = $_REQUEST['name'];
                $parent_id = $_REQUEST['parent_id'];
                $accounts_category = $_REQUEST['accounts_category'];
                $sql = "where name=:name and parent_id=:parent_id and active!=:active and source_type=:source_type and id != :id ";
                $sql_data = array(
                    ":name" => $name,
                    ":parent_id" => $parent_id,
                    ":active" => 2,
                    ":source_type" => $source_type,
                    ":id" => $_REQUEST['id'],
                );

                if ($source_type == "account"){
                    $sql .= " and category_id = :category_id ";
                    $sql_data[':category_id'] = $accounts_category;
                }
                $check = $this->common->retriever("map_sources","id",$sql,$sql_data);
                if ($check){
                    $return_object['messages'][] = "Source name already exist";
                    return $return_object;
                }

                //// additional name check
                $additional_name = "";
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
                $data[':additional_name'] = $additional_name;

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function item_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'item_name' => 'required',
                'vat_amount' => 'required|numeric|positive_number',
                'vat_type' => 'required',
                'selling_price' => 'required|numeric|min:1|positive_number',
                'category' => 'required',
                'item_unit' => 'required',
                'notification_amount' => 'numeric|positive_number',
                'purchase_price' => 'numeric|positive_number',
                'offer_price' => 'numeric|positive_number',
                'sale_labor_cost' => 'numeric|positive_number',
                'purchase_labor_cost' => 'numeric|positive_number',
                'sale_commission_amount' => 'numeric|positive_number',
                'purchase_commission_amount' => 'numeric|positive_number',
                'weight_per_unit' => 'required|numeric|positive_number',
                'cash_back' => 'required|numeric|positive_number',
            ];
            $edit = 0;
            if (isset($_REQUEST['edit'])){
                $edit = 1;
            }
            $messages = [
                'bangla_item_name' => 'Item name (Bangla) required',
                'group_id' => 'Item group required',
            ];

            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $stock_trace = 1;
                $for_sale = 0;
                if (isset($_REQUEST['for_sale'])){
                    $for_sale = $_REQUEST['for_sale'];
                }
                $for_purchase = 0;
                if (isset($_REQUEST['for_purchase'])){
                    $for_purchase = $_REQUEST['for_purchase'];
                }
                $first_in_first_out = 0;
                if (isset($_REQUEST['first_in_first_out'])){
                    $first_in_first_out = $_REQUEST['first_in_first_out'];
                }
                $average_price_day = 0;
                if (isset($_REQUEST['average_price_day'])){
                    $average_price_day = $_REQUEST['average_price_day'];
                }
                if (!$first_in_first_out and $average_price_day < 1){
                    $return_object['messages'][] = "Average day must be greater than 0 or switch on first in first out";
                }



                $notification_switch = 0;
                $notification_amount = 0;
                if (isset($_REQUEST['notification_switch'])){
                    $notification_switch = $_REQUEST['notification_switch'];
                    $notification_amount = $_REQUEST['notification_amount'];
                }
                $vat_amount = $_REQUEST['vat_amount'];
                $vat_type = $_REQUEST['vat_type'];
                $account_id = 0;
                if (isset($_REQUEST['account_id'])){
                    $account_id = $_REQUEST['account_id'];
                }
                $data = array(
                    ":name" => $_REQUEST['item_name'],
                    ":code" => isset($_REQUEST['code']) ? $_REQUEST['code'] : "",
                    ":category" => $_REQUEST['category'],
                    ":vat_type" => $vat_type,
                    ":vat_amount" => $vat_amount,
                    ":account_id" => $account_id,

                    ":selling_price" => $_REQUEST['selling_price'],
                    ":purchase_price" => $_REQUEST['purchase_price'] ? $_REQUEST['purchase_price'] : 0,
                    ":offer_price" => isset($_REQUEST['offer_price']) ? $_REQUEST['offer_price'] : 0,
                    ":cash_back" => $_REQUEST['cash_back'] ? $_REQUEST['cash_back'] : 0,
                    ":image" => $this->common->default_image("item"),
                    ":barcode" => isset($_REQUEST['barcode']) ? $_REQUEST['barcode'] : "",
                    ":notification_switch" => $notification_switch,
                    ":notification_amount" => $notification_amount,
                    ":sale_labor_cost_type" => $_REQUEST['sale_labor_cost_type'],
                    ":sale_labor_cost_amount" => $_REQUEST['sale_labor_cost_amount'] ? $_REQUEST['sale_labor_cost_amount'] : 0,

                    ":purchase_labor_cost_type" => $_REQUEST['purchase_labor_cost_type'],
                    ":purchase_labor_cost_amount" => $_REQUEST['purchase_labor_cost_amount'] ? $_REQUEST['purchase_labor_cost_amount'] : 0,

                    ":sale_commission_type" => $_REQUEST['sale_commission_type'],
                    ":sale_commission_amount" => $_REQUEST['sale_commission_amount'] ? $_REQUEST['sale_commission_amount'] : 0,

                    ":purchase_commission_type" => $_REQUEST['purchase_commission_type'],
                    ":purchase_commission_amount" => $_REQUEST['purchase_commission_amount'] ? $_REQUEST['purchase_commission_amount'] : 0,
                    ":weight_per_unit" => $_REQUEST['weight_per_unit'] ? $_REQUEST['weight_per_unit'] : 0,

                    ":active" => $active,
                    ":for_purchase" => $for_purchase,
                    ":stock_trace" => $stock_trace,
                    ":for_sale" => $for_sale,
                    ":average_price_day" => $average_price_day,
                    ":first_in_first_out" => $first_in_first_out,
                    ":brand" => isset($_REQUEST['brand']) ? $_REQUEST['brand'] : "",
                    ":group_id" => isset($_REQUEST['group_id']) ? $_REQUEST['group_id'] : "",
                    ":model_number" => isset($_REQUEST['model_number']) ? $_REQUEST['model_number'] : "",
                    ":alternate_name" => isset($_REQUEST['alternate_name']) ? $_REQUEST['alternate_name'] : "",
                    ":bangla_item_name" => isset($_REQUEST['bangla_item_name']) ? $_REQUEST['bangla_item_name'] : "",
                    ":short_description" => isset($_REQUEST['short_description']) ? $_REQUEST['short_description'] : "",
                    ":description" => isset($_REQUEST['description']) ? $_REQUEST['description'] : "",
                    ":video" => isset($_REQUEST['video']) ? $_REQUEST['video'] : "",
                    ":time" => $this->common->custom_time()
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    $data[':branch_id'] = "";

                }


                // item model existence
                try{
                    $item_model = $_REQUEST['model_number'];
                    if ($item_model){
                        $sql = " where model_number = :item_model and active != :active ";
                        $sql_data = array(
                            ":item_model" => $item_model,
                            ":active" => 2,
                        );
                        /// editable is true item model will be with not self item id
                        if (isset($_REQUEST['edit'])){
                            $sql .= " and item_id != :item_id";
                            $sql_data[":item_id"] = $_REQUEST['item_id'];
                        }
                        $check_item_model = $this->common->retriever("items","item_id",$sql,$sql_data);
                        if ($check_item_model){
                            $return_object['messages'][] = "Item model already exist";
                            $return_object['status'] = 0;
                        }
                    }

                }catch (Exception $exception){
                    $return_object['errors'][] = "Item model check error for ".$exception->getMessage();
                }



                if (!$this->common->error_in_object($return_object)){
                    if (!$account_id){
                        $sale_tax_parent_id = 0;
                        $accounts_category_id = 0;
                        $account_types_data = $this->retriever->accounts_types_data();
                        $account_types_data = $account_types_data['find_data'];
                        $estimate_additional_name = $vat_amount;
                        if ($vat_type == "percent"){
                            $estimate_additional_name .= "%";
                        }
                        foreach ($account_types_data as $account){
                            $grand_parent_name = $account['grand_parent_name'];
                            $parent_name = $account['parent_name'];
                            $additional_name = $account['additional_name'];
                            $accounts_category_id = $account['category_id'];
                            if (strtolower($grand_parent_name) == 'liabilities' and strtolower($parent_name) == 'sales taxes' and $additional_name == $estimate_additional_name){
                                $account_id = $account['id'];
                                break;
                            }


                        }
                        if (!$account_id){
                            if (!$estimate_additional_name){
                                $estimate_additional_name = "0";
                            }
                            $sale_tax_parent_id = $this->retriever->sales_taxes_category_id();
                            if (!$accounts_category_id){
                                $return_object['errors'][] = "Accounts category not found";
                            }
                            else{
                                if (!$sale_tax_parent_id){
                                    $return_object['errors'][] = "Sales taxes category not found";
                                }
                                else{
                                    ///prepare data for make accounts source
                                    $_REQUEST['icon'] = "";
                                    $_REQUEST['name'] = $this->common->readable_text($estimate_additional_name." vat");
                                    $_REQUEST['additional_name'] = $estimate_additional_name;
                                    $_REQUEST['transaction_type'] = "";
                                    $_REQUEST['parent_id'] = $sale_tax_parent_id;
                                    $_REQUEST['advance_type'] = "out";
                                    $_REQUEST['comment'] = "Added from item";
                                    $_REQUEST['accounts_category'] = $accounts_category_id;
                                    $passed = new passed($this->common->connection);
                                    $save_account_source = $passed->add_map_source("account");
                                    if ($save_account_source['status']){
                                        $account_id = $save_account_source['data']['key'];
                                    }
                                    else{
                                        $return_object = $this->common->merge_return_objects($return_object,$save_account_source);
                                    }
                                }
                            }
                        }

                        $data[':account_id'] = $account_id;
                    }
                }





                $return_object['data'] = $data;
                

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function drug_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name' => 'required',
                'strengths' => 'array|required',
                'drug_types' => 'array|required',
                'genetic_name' => 'required',
                'company' => 'required',

            ];
            $edit = 0;
            if (isset($_REQUEST['edit'])){
                $edit = 1;
            }


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $global = 1;
                if ($edit){
                    $global = 0;
                }
                if (isset($_REQUEST['global'])){
                    $global = $_REQUEST['global'];
                }

                
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":genetic_name" => $_REQUEST['genetic_name'],
                    ":company_name" => $_REQUEST['company'],
                    ":global" => $global,
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                    ":image" => $this->common->default_image("drug"),

                );
                if ($edit){
                    unset($data[':time']);
                }

                // drug name existence
                try{
                    $name = $_REQUEST['name'];
                    if ($name){
                        $sql = " where name = :name and active != :active and user_id = :user_id ";
                        $sql_data = array(
                            ":name" => $name,
                            ":active" => 2,
                            ":user_id" => $this->common->logged_user_id(),
                        );
                        /// editable is true item model will be with not self item id
                        if (isset($_REQUEST['edit'])){
                            $sql .= " and drug_id != :drug_id";
                            $sql_data[":drug_id"] = $_REQUEST['drug_id'];
                        }
                        $check_name = $this->common->retriever("drugs","drug_id",$sql,$sql_data);
                        if ($check_name){
                            $return_object['messages'][] = "Drug name already exist";
                            $return_object['status'] = 0;
                        }
                    }

                }catch (Exception $exception){
                    $return_object['errors'][] = "Drug name check error for ".$exception->getMessage();
                }


                $return_object['data'] = $data;


            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function pos_item_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name' => 'required',
                'selling_price' => 'required|numeric|min:1',
                'offer_price' => 'numeric',

            ];
            $edit = 0;
            if (isset($_REQUEST['edit'])){
                $edit = 1;
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $stock_trace = 0;
                if (isset($_REQUEST['stock_trace'])){
                    $stock_trace = $_REQUEST['stock_trace'];
                }
                $for_sale = 0;
                if (isset($_REQUEST['for_sale'])){
                    $for_sale = $_REQUEST['for_sale'];
                }
                $for_purchase = 0;
                if (isset($_REQUEST['for_purchase'])){
                    $for_purchase = $_REQUEST['for_purchase'];
                }

                $notification_switch = 0;
                $notification_amount = 0;
                if (isset($_REQUEST['notification_switch'])){
                    $notification_switch = $_REQUEST['notification_switch'];
                    $notification_amount = $_REQUEST['notification_amount'];
                }
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":selling_price" => $_REQUEST['selling_price'],
                    ":offer_price" => $_REQUEST['offer_price'] ? $_REQUEST['offer_price'] : 0,

                );

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function chemist_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name' => 'required',
                'market' => 'required',
                'territory' => 'required',
                'mobile' => 'required',
                'address' => 'required'
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $market  = $_REQUEST['market'];
                $market_id = $this->common->get_int($market);
                if (!$market_id){
                    $return_object['messages'][] = "Market required";
                }

                $territory  = $_REQUEST['territory'];
                $territory_id = $this->common->get_int($territory);
                if (!$territory_id){
                    $return_object['messages'][] = "Territory required";
                }


                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":market" => $market_id,
                    ":territory" => $territory_id,
                    ":mobile" => $_REQUEST['mobile'],
                    ":email" => $_REQUEST['email'],
                    ":address" => $_REQUEST['address'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time()
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function batch_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name' => 'required',
                'item_id' => 'required',
                'expire_date' => 'required',
                'quantity' => 'required',
                'challan_number' => 'required'
            ];
            if(isset($_REQUEST['edit'])){
                unset($rules['quantity']);
                unset($rules['challan_number']);
            }
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                /// check batch name exist
                $item_id = $_REQUEST['item_id'];
                $name = $_REQUEST['name'];
                $sql = "where name = :name and item_id=:item_id and active!=:active";
                $sql_data = array(
                    ":item_id" => $item_id,
                    ":name" => $name,
                    ":active" => 2
                );
                /// editable is true item batch will be with not self batch id
                if (isset($_REQUEST['edit'])){
                    $sql .= " and batch_id != :batch_id";
                    $sql_data[":batch_id"] = $_REQUEST['batch_id'];
                }
                $find = $this->common->retriever("batches","id",$sql,$sql_data);
                if ($find){
                    $return_object['errors'][] = "Batch name already exist";
                }
                if (isset($_REQUEST['edit'])){
                    $data = array(
                        ":name" => $_REQUEST['name'],
                        ":manufacturing_date" => $_REQUEST['manufacturing_date'],
                        ":expire_date" => $_REQUEST['expire_date'],
                        ":active" => $active,
                        ":time" => $this->common->custom_time()
                    );
                }
                else{
                    $data = array(
                        ":name" => $_REQUEST['name'],
                        ":item_id" => $_REQUEST['item_id'],
                        ":manufacturing_date" => $_REQUEST['manufacturing_date'],
                        ":expire_date" => $_REQUEST['expire_date'],
                        ":quantity" => $_REQUEST['quantity'],
                        ":challan_number" => $_REQUEST['challan_number'],
                        ":active" => $active,
                        ":time" => $this->common->custom_time()
                    );
                }


                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function batch_increment_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'batch_id' => 'required',
                'quantity' => 'required',
                'challan_number' => 'required'
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else {
                $data = array(
                    ":batch_id" => $_REQUEST['batch_id'],
                    ":quantity" => $_REQUEST['quantity'],
                    ":challan_number" => $_REQUEST['challan_number'],
                    ":active" => 1,
                    ":time" => $this->common->custom_time()
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function find_mobile_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'mobile' => 'required|integer|min:5',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function send_code_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'mobile' => 'required',
                'email' => 'required',
                'user_id' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function send_invoice_confirm_code_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'document_row_id' => 'required',
                'method' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function invoice_confirm_info_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'document_row_id' => 'required',
                'code' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function confirm_code_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'confirmation_code' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function new_password_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'new_password' => 'required|min:8',
                'repeat_password' => 'required|same:new_password',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function invoice_bill_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_branch_id = $this->common->logged_branch_id();
            if (isset($_REQUEST['document_branch_id'])){
                $logged_branch_id = $_REQUEST['document_branch_id'];
            }
            if (!$logged_branch_id){
                $return_object['messages'][] = "Select a branch first";
            }
            $rules = [
                'issue_date' => 'required|date',
                'receiver_id' => 'required',
                'type_option' => 'required',
                'document_type' => 'required',
                'area' => 'required',
                'shipping_address' => 'required',
                'name' => 'array',
                'name.*' => 'required',
                'quantity' => 'array',
                'quantity.*' => 'required',
                'charge' => 'array',
                'charge.*' => 'required|positive_number|numeric',
                'rate' => 'array',
                'rate.*' => 'positive_number|numeric',

            ];
            $messages = [
                'worker_id' => 'Staff required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{

                $data = array(
                    "issue_date" => $_REQUEST['issue_date'],
                    "receiver_id" => $_REQUEST['receiver_id'],
                    "sender_id" => isset($_REQUEST['sender_id']) ? $_REQUEST['sender_id'] : "",
                    "type_option" => $_REQUEST['type_option'],
                    "document_type" => $_REQUEST['document_type'],
                    "payment_type" => "",
                    "note" => $_REQUEST['note'],
                    "memo_number" => isset($_REQUEST['memo_number']) ? $_REQUEST['memo_number'] : "",
                    "coordinator" => isset($_REQUEST['coordinator']) ? $_REQUEST['coordinator'] : "",
                    "pickup_agent" => isset($_REQUEST['pickup_agent']) ? $_REQUEST['pickup_agent'] : "",
                    "delivery_agent" => isset($_REQUEST['delivery_agent']) ? $_REQUEST['delivery_agent'] : "",
                    "instant_receive" => isset($_REQUEST['instant_receive']) ? $_REQUEST['instant_receive'] : 0,
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function payment_withdrawal_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_branch_id = $this->common->logged_branch_id();
            if (isset($_REQUEST['document_branch_id'])){
                $logged_branch_id = $_REQUEST['document_branch_id'];
            }
            if (!$logged_branch_id){
                $return_object['messages'][] = "Select a branch first";
            }
            $rules = [
                'issue_date' => 'required|date',
                'receiver_id' => 'required',
                'type_option' => 'required',
                'document_type' => 'required',
                'amount' => 'required|numeric|positive_number',

                'bank_id' => 'required',

            ];
            $messages = [
                'worker_id' => 'Staff required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{

                $data = array(
                    "issue_date" => $_REQUEST['issue_date'],
                    "receiver_id" => $_REQUEST['receiver_id'],
                    "bank_id" => $_REQUEST['bank_id'],
                    "type_option" => $_REQUEST['type_option'],
                    "document_type" => $_REQUEST['document_type'],
                    "amount" => $_REQUEST['amount'],
                    "note" => $_REQUEST['note'],
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function stock_recognition_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_branch_id = $this->common->logged_branch_id();
            if (!$logged_branch_id){
                $return_object['messages'][] = "Select a branch first";
            }
            $rules = [
                'receiver_id' => 'required',
                'type_option' => 'required',
                'document_type' => 'required',
                'item_id' => 'array|required',
                "item_id.*" => "required",
                "quantity" => "array",
                "quantity.*" => "required|numeric|positive_number",
                "item_unit" => "array",
                "item_unit.*" => "required",
            ];
            $messages = [
                'receiver_id' => 'Warehouse required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function damage_out_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_branch_id = $this->common->logged_branch_id();
            if (!$logged_branch_id){
                $return_object['messages'][] = "Select a branch first";
            }
            $rules = [
                'type_option' => 'required',
                'document_type' => 'required',
                'item_id' => 'array|required',
                "item_id.*" => "required",
                "quantity" => "array",
                "quantity.*" => "required|numeric|positive_number",
                "item_unit" => "array",
                "item_unit.*" => "required",
                "rate" => "array",
                "rate.*" => "required|numeric|positive_number",

            ];
            $messages = [
                'receiver_id' => 'Warehouse required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function manufacture_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $logged_branch_id = $this->common->logged_branch_id();
            if (!$logged_branch_id){
                $return_object['messages'][] = "Select a branch first";
            }
            $rules = [
                'issue_date' => 'required|date',
                'type_option' => 'required',
                'document_type' => 'required',
                'item_id' => 'array|required',
                "item_id.*" => "required",
                "quantity" => "array",
                "rate" => "array",
                "quantity.*" => "required|numeric|positive_number",
                "rate.*" => "required|numeric|positive_number",
                "item_unit" => "array",
                "item_unit.*" => "required",
            ];
            $messages = [
                'worker_id' => 'Staff required',
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    "issue_date" => $_REQUEST['issue_date'],
                    "type_option" => $_REQUEST['type_option'],
                    "document_type" => $_REQUEST['document_type'],
                    "note" => "",
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function invoice_bill_items_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'item_id' => 'array|required',
                "item_id.*" => "required",
                "rate" => "array",
                "rate.*" => "required|numeric|positive_number",
                "quantity" => "array",
                "quantity.*" => "required|numeric|positive_number",
//                "commission" => "array",
//                "commission.*" => "required|numeric",

                "item_unit" => "array",
                "item_unit.*" => "required",
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function add_item_to_branch_multiple_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'item_id' => 'array|required',
                "item_id.*" => "required",
                "price" => "array",
                "price.*" => "required|numeric|positive_number",
                "quantity" => "array",
                "quantity.*" => "required|numeric|positive_number",
                "date" => "array",
                "date.*" => "required|date",
                "unit" => "array",
                "unit.*" => "required",
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function gdn_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'invoices' => 'required',
                'issue_date' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":note" => $_REQUEST['note'],
                    ":remarks" => $_REQUEST['remarks'],
                    ":active" => 1,
                    ":issue_date" => $_REQUEST['issue_date'],
                    ":time" => $this->common->custom_time(),
                );
                $gdn_items = array();
                $invoices = $_REQUEST['invoices'];
                foreach ($invoices as $invoice){
                    $new_object = array(
                        ":invoice_document_row_id" => $invoice,
                        ":active" => 1,
                    );
                    $gdn_items[] = $new_object;
                }
                $return_object['data'] = $data;
                $return_object['items'] = $gdn_items;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function sale_return_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'document_row_id' => 'required',
                'amount' => 'numeric|positive_number|required',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function bank_cash_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'bank_cash_type' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $bank_cash_type = $_REQUEST['bank_cash_type'];
//                if ($bank_cash_type === "cash"){
//                    $sql = "where type=:type and active=:active";
//                    $sql_data = array(
//                        ":type" => $bank_cash_type,
//                        ":active" => 1,
//                    );
//                    if (isset($_REQUEST['edit'])){
//                        $bank_id = $_REQUEST['bank_id'];
//                        $sql .= " and bank_id != :bank_id";
//                        $sql_data[':bank_id'] = $bank_id;
//                    }
//                    $exist = $this->common->retriever("bank_cashes","*",$sql,$sql_data);
//                    if ($exist){
//                        $return_object['messages'][] = "Cash already exist";
//                    }
//                }
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":type" => $_REQUEST['bank_cash_type'],
                    ":account_number" => $_REQUEST['account_number'],
                    ":active" => 1,
                    ":description" => $_REQUEST['description'],
                    ":time" => $this->common->custom_time(),
                );

                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function payment_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'document_row_id' => 'required',
                'amount' => 'required',
                'bank_type' => 'required',
                'bank_id' => 'required',
                'payment_mode' => 'required',
            ];
            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function unit_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'unit_name' => 'required',
                'unit_amount' => 'required|numeric',
                'item_id' => 'required',
            ];
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            if ($edit){
                unset($rules['item_id']);
                $rules['unit_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":unit_name" => $_REQUEST['unit_name'],
                    ":unit_amount" => $_REQUEST['unit_amount'],
                    ":item_id" => $_REQUEST['item_id'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 1,
                );
                if ($edit){
                    unset($data[':item_id']);
                    unset($data[':time']);
                    unset($data[':active']);
                    $data[':unit_id'] = $_REQUEST['unit_id'];
                }
                else{
                    /// check existence
                    $sql = "where unit_name=:unit_name and item_id=:item_id and active!=:active";
                    $sql_data = array(
                        ":unit_name" => $data[':unit_name'],
                        ":item_id" => $data[':item_id'],
                        ":active" => 2
                    );
                    $find = $this->common->retriever("item_units","id",$sql,$sql_data);
                    if ($find){
                        $return_object['messages'][] = "This unit name already exist";
                    }

                }

                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function preview_unit_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'item_id' => 'required',
                'preview_unit_id' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":item_id" => $_REQUEST['item_id'],
                    ":preview_unit_id" => $_REQUEST['preview_unit_id'],
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function branch_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'address' => 'required',
                'commission' => 'numeric|positive_number',
            ];

            if (isset($_REQUEST['registration'])){
                unset($rules['country']);
                unset($rules['post_code']);
                unset($rules['since']);
                unset($rules['address']);
            }



            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                // check branch existence
                $sql = "where name=:name and active != :active";
                $sql_data = array(
                    ":name" => $_REQUEST['name'],
                    ":active" => 2,
                );

                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":incharge_person" => $_REQUEST['incharge_person'],
                    ":contact_number" => $_REQUEST['contact_number'],
                    ":country" => $_REQUEST['country'],
                    ":post_code" => $_REQUEST['post_code'],
                    ":email" => $_REQUEST['email'],
                    ":web_address" => $_REQUEST['web_address'],
                    ":address" => $_REQUEST['address'],
                    ":since" => $_REQUEST['since'],
                    ":number_of_employee" => $_REQUEST['number_of_employee'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                    ":banner" => $this->common->default_image("long_banner"),
                    ":logo" => $this->common->default_image("logo"),
                );
                if ($edit){
                    unset($data[':time']);
                }
                if (isset($_REQUEST['start_time'])){
                    foreach ($_REQUEST['start_time'] as $index => $start_time){
                        $end_time = $_REQUEST['end_time'][$index];
                        $part_start_time = explode(" ",$start_time);
                        $part_end_time = explode(" ",$end_time);
                        if (count($part_end_time) != 2 and count($part_start_time) != 2){
                            $return_object['messages'][] = "Wrong format ".$start_time." to ".$end_time;
                        }
                        else{
                            $_REQUEST['start_time'][$index] = date("H:i", strtotime($start_time));
                            $_REQUEST['end_time'][$index] = date("H:i", strtotime($end_time));
                        }
                    }
                    if ($this->common->error_in_object($return_object)){
                        return $return_object;
                    }
                    $check_strings = array();
                    $check_sql_data = array();
                    $current_times = array();
                    foreach($_REQUEST['start_time'] as $index => $start_time){
                        $sl = $index + 1;
                        $end_time = $_REQUEST['end_time'][$index];
                        $start_date_time = "0000-00-00 ".$start_time.":00";
                        $end_date_time = "0000-00-00 ".$end_time.":00";
                        if ($start_date_time >= $end_date_time){
                            $return_object['messages'][] = "End time $sl must be greater than start time";
                        }

                        $check_strings[] = " TIME(start_time)>=:start_time_$sl and DATE(end_time)<=:end_time_$sl ";
                        $check_sql_data["start_time_$sl"] = $start_time.":00";
                        $check_sql_data["end_time_$sl"] = $end_time.":00";
                        $current_times[] = array(
                            "start_time" =>$start_date_time,
                            "end_time" => $end_date_time,
                        );
                    }

                    if ($this->common->logged_user_id()){
                        $join_check_string = join(" or ",$check_strings);
                        $check_sql = "left join branches on branches.branch_id = branch_service_times.branch_id 
                         where branch_service_times.user_id = :user_id and branch_service_times.active != :delete and ($join_check_string)";
                        $check_sql_data[':user_id'] = $this->common->logged_user_id();
                        $check_sql_data[':delete'] = 2;
                        if (isset($_REQUEST['branch_id'])){
                            $check_sql .= " and branch_service_times.branch_id != :branch_id ";
                            $check_sql_data[':branch_id'] = $_REQUEST['branch_id'];
                        }
                        $check_data = $this->common->retriever("branch_service_times","branch_service_times.*,branches.name as branch_name",$check_sql,$check_sql_data,true);
                        if ($check_data){
                            foreach ($current_times as $current_time){
                                $current_start_time = $current_time['start_time'];
                                $current_end_time = $current_time['end_time'];
                                $filter = array_filter($check_data,function ($this_item) use($current_start_time,$current_end_time){
                                    $result = false;
                                    if ( $this_item['start_time'] <= $current_start_time and $this_item['end_time'] >= $current_end_time){
                                        $result = true;
                                    }
                                    return $result;
                                });
                                if ($filter){
                                    $filter = array_values($filter);
                                    $return_object['messages'][] = $this->common->next_time(0,0,0,"H:i",$current_start_time)." to ".$this->common->next_time(0,0,0,"H:i",$current_end_time)." Already exist in (".$filter[0]['branch_name'].")";
                                }

                            }


                        }
                    }

                }
                $return_object['data'] = $data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function store_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'name' => 'required',
                'address' => 'required',
                'mobile' => 'required',
//                'email' => 'required',
                'password' => 'required',
                'chamber_address' => 'required',
                'speciality' => 'required',
                'chamber_name' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function customer_controller_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'name' => 'required',
//                'address' => 'required',
                'mobile' => 'required',
//                'email' => 'required',
                'password' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function show_room_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'address' => 'required',
                'sales_person' => 'required',
//                'country' => 'required',
//                'post_code' => 'required',
//                'email' => 'required',
//                'address' => 'required',
//                'since' => 'required',
            ];

            if (isset($_REQUEST['registration'])){
                unset($rules['country']);
                unset($rules['post_code']);
                unset($rules['since']);
                unset($rules['address']);
            }



            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                // check show_room existence
                $sql = "where name=:name and active != :active";
                $sql_data = array(
                    ":name" => $_REQUEST['name'],
                    ":active" => 2,
                );
                if ($edit){
                    $show_room_id = $_REQUEST['show_room_id'];
                    $sql .= " and show_room_id != :show_room_id";
                    $sql_data[":show_room_id"] = $show_room_id;
                }
                $check = $this->common->retriever("show_rooms","id",$sql,$sql_data);
                if ($check){
                    $return_object['messages'][] = "This showroom name already exist";
                }
                //// check existence of sales persons
                $sales_persons = $_REQUEST['sales_person'];
                $join_sales_persons = $this->common->sql_in_maker($sales_persons);
                $sql = "left join controllers on controllers.user_id = show_room_users.user_id 
                left join show_rooms on show_rooms.show_room_id = show_room_users.show_room_id 
                where show_room_users.user_id in($join_sales_persons) and show_rooms.active != :delete ";
                $sql_data = array(
                    ":delete" => 2
                );
                if ($edit){
                    $show_room_id = $_REQUEST['show_room_id'];
                    $sql .= " and show_room_users.show_room_id != :show_room_id ";
                    $sql_data[":show_room_id"] = $show_room_id;
                }

                $before_persons = $this->common->retriever("show_room_users","controllers.name",$sql,$sql_data,true);
                foreach ($before_persons as $person){
                    $return_object['messages'][] = $person['name']." already assigned in another showroom";
                }
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":contact_number" => $_REQUEST['contact_number'],
                    ":country" => $_REQUEST['country'],
                    ":post_code" => $_REQUEST['post_code'],
                    ":email" => $_REQUEST['email'],
                    ":web_address" => $_REQUEST['web_address'],
                    ":address" => $_REQUEST['address'],
                    ":since" => $_REQUEST['since'],
                    ":number_of_employee" => $_REQUEST['number_of_employee'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                    ":banner" => $this->common->default_image("long_banner"),
                    ":logo" => $this->common->default_image("logo"),
                );
                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function transport_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'number' => 'required',
                'model' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 0;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":number" => $_REQUEST['number'],
                    ":model" => $_REQUEST['model'],
                    ":driver" => $_REQUEST['driver'],
                    ":description" => $_REQUEST['description'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                    ":image" => $this->common->default_image("no_image"),
                );
                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function rider_assign_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'department' => 'required',
                'user_id' => 'required',
                'document_row_ids' => 'array',
                'document_row_ids.*' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function bulk_status_assign_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'status' => 'required',
                'document_row_ids' => 'array',
                'document_row_ids.*' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function special_item_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'units' => 'required',
                'specification' => 'array',
                "specification.*" => "required",
                'item_id' => 'array|required',
                "item_id.*" => "required",
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":units" => $_REQUEST['units'],
                    ":active" => $active,
                    ":time" => $this->common->custom_time(),
                );

                if ($edit){
                    unset($data[':time']);
                    unset($data[':active']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function branch_item_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;

            $rules = [
                'quantity' => 'required|numeric|positive_number',
                'item_unit' => 'required',
                'date' => 'required|date',
                'price' => 'required|numeric|positive_number',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $branch_item_id = "";
                if (isset($_REQUEST['branch_item_id'])){
                    $branch_item_id = $_REQUEST['branch_item_id'];
                }
                $data = array(
                    ":amount" => $_REQUEST['quantity'],
                    ":price" => $_REQUEST['price'],
                    ":item_id" => $_REQUEST['item_id'],
                    ":branch_item_id" => $branch_item_id,
                    ":unit_id" => $_REQUEST['item_unit'],
                    ":date" => $_REQUEST['date'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 1,
                );
                if ($edit){
                    unset($data[':time']);
                    $data[':branch_id'] = $_SESSION['logged_branch_id'];
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){
                        $data[':branch_id'] = $_SESSION['logged_branch_id'];
                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function customer_vendor_item_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'quantity' => 'required|numeric',
                'item_unit' => 'required',
                'date' => 'required|date',
                'price' => 'required|numeric',
                'ware_house_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $branch_item_id = "";
                if (isset($_REQUEST['user_item_id'])){
                    $branch_item_id = $_REQUEST['user_item_id'];
                }
                $data = array(
                    ":amount" => $_REQUEST['quantity'],
                    ":price" => $_REQUEST['price'],
                    ":item_id" => $_REQUEST['item_id'],
                    ":user_item_id" => $branch_item_id,
                    ":unit_id" => $_REQUEST['item_unit'],
                    ":user_id" => $_REQUEST['ware_house_id'],
                    ":date" => $_REQUEST['date'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 1,
                );
                if ($edit){
                    unset($data[':time']);
                }

                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function import_items_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'file' => 'required|uploaded_file:0,100M,xlsx',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function distribution_bill_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'bill' => 'required',
                'issue_date' => 'required|date',
                'branch' => 'array',
                'branch.*' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
                'quantity.*' => 'numeric',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    "bill_row_id" => $_REQUEST['bill'],
                    "issue_date" => $_REQUEST['issue_date'],
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){
                        $data[':branch_id'] = $_SESSION['logged_branch_id'];
                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function transfer_bill_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'issue_date' => 'required|date',
                'branch' => 'required',
                'quantity' => 'array',
                'quantity.*' => 'required|numeric|positive_number',
                'rate' => 'array',
                'rate.*' => 'required|numeric|positive_number',
                'item_unit' => 'array',
                'item_unit.*' => 'required',
                'item_id' => 'array|required',
                'item_item.*' => 'required',

            ];
            $messages = [
                "branch" => "Receiver required"
            ];
            $validation = $this->validate($rules,$messages);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    "branch" => $_REQUEST['branch'],
                    "issue_date" => $_REQUEST['issue_date'],
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){
                        $data[':branch_id'] = $_SESSION['logged_branch_id'];
                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function receipt_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $logged_branch_id = $this->common->logged_branch_id();

            $rules = [
                'issue_date' => 'required|date',
//                'account_id' => 'array',
//                'account_id.*' => 'required',
//                'category_name' => 'array',
//                'category_name.*' => 'required',

                'amount' => 'array',
                'amount.*' => 'required|numeric|positive_number',
                'document_type' => 'required',
                'document_sub_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $user_balance_adjustment = 0;
                if (isset($_REQUEST['user_balance_adjustment'])){
                    $user_balance_adjustment = $_REQUEST['user_balance_adjustment'];
                }
                $dependency = "";
                if (isset($_REQUEST['dependency'])){
                    $dependency = $_REQUEST['dependency'];
                }

                $user_balance_adjustment_type = "in";
                if (isset($_REQUEST['user_balance_adjustment_type'])){
                    $user_balance_adjustment_type = $_REQUEST['user_balance_adjustment_type'];
                }
                $data = array(
                    "note" => $_REQUEST['note'],
                    "issue_date" => $_REQUEST['issue_date'],
                    "receiver_id" => $_REQUEST['receiver_id'],
                    "document_sub_type" => $_REQUEST['document_sub_type'],
                    "document_type" => $_REQUEST['document_type'],
                    "user_balance_adjustment_type" => $user_balance_adjustment_type,
                    "dependency" => $dependency,
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    $join_account_ids = $this->common->sql_in_maker($_REQUEST['account_id']);
                    $account_ids_info = $this->common->retriever("map_sources","id,name","where id in($join_account_ids)",array(),true);
                    // this below condition for advance payment/collection. the rule is only one advance option allow if advance option is available
                    $advance_payment = 0;
                    $normal_account = 0;
                    foreach ($_REQUEST['account_id'] as $index => $account_id){
                        $source = $_REQUEST['source'][$index];
                        $category_name = $_REQUEST['category_name'][$index];
                        if ($account_id and !$category_name){
                            $return_object['messages'][] = $index + 1 ." Category name empty";
                        }
                        elseif (!$source and !$account_id){
                            $return_object['messages'][] = $index + 1 ." Source empty";
                        }
                        if ($account_id){
                            $account_id_info = $this->common->filter_in_array($account_ids_info,array(
                                "id" => $account_id
                            ),false);
                            if ($account_id_info){
                                if (strtolower($account_id_info['name']) == 'advance payment' or strtolower($account_id_info['name']) == 'advance collection'){
                                    $advance_payment++;
                                }
                                else{
                                    $normal_account++;
                                }
                            }
                            else{
                                $return_object['errors'][] = "Account info not found";
                            }
                        }


                    }
                    if (!$normal_account and $advance_payment > 1){
                        $return_object['messages'][] = "Only one advance option allow";
                    }
                    elseif($normal_account and $advance_payment){
                        $return_object['messages'][] = "Sorry! If you select advance item. Then other item not allow.";
                    }
                    if ($advance_payment and !$_REQUEST['receiver_id']){
                        $return_object['messages'][] = "Receiver required";
                    }
                    if ($advance_payment){
                        $user_balance_adjustment = 1;
                    }

                    if ($logged_branch_id){
                        $data['branch_id'] = $logged_branch_id;
                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }

                }
                $data['user_balance_adjustment'] = $user_balance_adjustment;
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function service_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'issue_date' => 'required|date',
                'account_id' => 'array',
                'account_id.*' => 'required',
                'category_name' => 'array',
                'category_name.*' => 'required',
                'amount' => 'array',
                'amount.*' => 'required|numeric',
                'document_type' => 'required',
                'document_sub_type' => 'required',
            ];
            $document_sub_type = "";
            if (isset($_REQUEST['document_sub_type'])){
                $document_sub_type = $_REQUEST['document_sub_type'];

                if ($_REQUEST['document_sub_type'] == "recurring_service"){
                    $rules['start_date'] = "required|date";
                    $rules['days_of_period'] = "required|integer";
                    unset($rules['issue_date']);
                }
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                if (isset($_REQUEST['days_of_period'])){
                    if ($_REQUEST['days_of_period'] < 1){
                        $return_object['messages'][] = "Days of period minimum 1";
                    }
                }
                $data = array(
                    "note" => $_REQUEST['note'],
                    "document_sub_type" => $_REQUEST['document_sub_type'],
                    "document_type" => $_REQUEST['document_type'],
                    "receiver_id" => $_REQUEST['receiver_id'],
                    "issue_date" => "0000-00-00",
                    "start_date" => "0000-00-00",
                    "recurring_date" => "0000-00-00",
                    "notify_date" => "0000-00-00",
                    "days_of_period" => 0,
                );
                if ($document_sub_type == "recurring_service"){
                    $data['start_date'] = $_REQUEST['start_date'];
                    $data['days_of_period'] = $_REQUEST['days_of_period'];
                    $start_date = $data['start_date']." "."00:00:00";
                    $next_date = $this->common->next_time($data['days_of_period'],0,0,"Y-m-d",$start_date);
                    $data['recurring_date'] = $next_date;

                }
                else{
                    $issue_date = $_REQUEST['issue_date'];
                    $notify_period = 7;
                    $data['issue_date'] = $issue_date;
                    $notify_date = $this->common->next_time($notify_period,0,0,"Y-m-d",$issue_date." "."00:00:00");
                    $data['notify_date'] = $notify_date;

                }
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){
                        $data[':branch_id'] = $_SESSION['logged_branch_id'];
                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function sms_recharge_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'issue_date' => 'required|date',
                'receiver_id' => 'required',
                'document_type' => 'required',
                'document_sub_type' => 'required',
                'amount' => 'required|numeric',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $note = "";
                if (isset($_REQUEST['note'])){
                    $note = $_REQUEST['note'];
                }
                $data = array(
                    "note" => $note,
                    "document_sub_type" => $_REQUEST['document_sub_type'],
                    "document_type" => $_REQUEST['document_type'],
                    "receiver_id" => $_REQUEST['receiver_id'],
                    "issue_date" => $_REQUEST['issue_date'],
                    "amount" => $_REQUEST['amount'],
                );

                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function store_withdrawal_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'description' => 'required',
                'amount' => 'required|numeric|positive_number',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    "description" => $_REQUEST['description'],
                    "branch_id" => $this->common->logged_branch_id(),
                    "amount" => $_REQUEST['amount'],
                    "time" => $this->common->custom_time(),
                    "active" => 0,
                );

                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function vendor_withdrawal_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'description' => 'required',
                'amount' => 'required|numeric|positive_number',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":description" => $_REQUEST['description'],
                    ":user_id" => $this->retriever->get_customer_id_by_controller_id($this->common->logged_user_id()),
                    ":amount" => $_REQUEST['amount'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 0,
                );

                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function worker_withdrawal_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'description' => 'required',
                'amount' => 'required|numeric|positive_number',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":description" => $_REQUEST['description'],
                    ":user_id" => $this->common->logged_user_id(),
                    ":amount" => $_REQUEST['amount'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 0,
                );

                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function store_withdrawal_honor_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'bank_id' => 'required',
                'bank_type' => 'required',
                'withdrawal_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function store_withdrawal_cancel_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'withdrawal_id' => 'required',
                'bank_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function dynamic_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
            ];
            if ($edit){
                $rules['report_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function courier_pricing_rule_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
                'unit' => 'array',
                'unit.*' => 'required|positive_number',
                'rate' => 'array',
                'rate.*' => 'required|positive_number',

            ];
            if ($edit){
                $rules['rule_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                /// rule name duplicate check
                $name = $_REQUEST['name'];
                $check_sql = "where name = :name and active != :active";
                $check_sql_data = array(
                    ":name" => $name,
                    ":active" => 2,
                );
                if ($edit){
                    $check_sql .= " and id != :id ";
                    $check_sql_data[':id'] = $_REQUEST['rule_id'];
                }
                $check = $this->common->retriever("courier_pricing_rules","id",$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "This rule name already exist";
                }
                $rule_data = array(
                    ":name" => $name,
                    ":time" => $this->common->custom_time(),
                    ":active" => 1,
                    ":cod" => $_REQUEST['cod'] ?? 0,
                );
                if ($edit){
                    unset($rule_data[':time']);
                    unset($rule_data[':active']);
                }
                $rule_items = array();
                $time = $this->common->custom_time();
                foreach ($_REQUEST['unit'] as $index => $unit){
                    $rule_items[] = array(
                        ":unit" => $unit,
                        ":rate" => $_REQUEST['rate'][$index],
                        ":time" => $time,
                        ":active" => 1
                    );
                }
                $return_object['data'] = $rule_data;
                $return_object['rule_items'] = $rule_items;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function content_sorting_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'table_name' => 'required',
                'ids' => 'array',
                'ids.*' => 'required',
                'serials' => 'array',
                'serials.*' => 'required',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function slider_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
                'location' => 'required',
                'caption' => 'array',
                'link' => 'array',
            ];
            if ($edit){
                $rules['slider_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                /// rule name duplicate check
                $name = $_REQUEST['name'];
                $check_sql = "where name = :name and active != :active";
                $check_sql_data = array(
                    ":name" => $name,
                    ":active" => 2,
                );
                if ($edit){
                    $check_sql .= " and id != :id ";
                    $check_sql_data[':id'] = $_REQUEST['slider_id'];
                }
                $check = $this->common->retriever("sliders","id",$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "This slider name already exist";
                }
                $rule_data = array(
                    ":name" => $name,
                    ":location" => $_REQUEST['location'],
                    ":time" => $this->common->custom_time(),
                    ":active" => 1
                );
                if ($edit){
                    unset($rule_data[':time']);
                }

                $return_object['data'] = $rule_data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function courier_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
                'courier_area' => 'array',
                'courier_area.*' => 'required',
                'rule' => 'array',
                'rule.*' => 'required',

            ];
            if ($edit){
                $rules['courier_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                /// rule name duplicate check
                $name = $_REQUEST['name'];
                $check_sql = "where name = :name and active != :active";
                $check_sql_data = array(
                    ":name" => $name,
                    ":active" => 2,
                );
                if ($edit){
                    $check_sql .= " and id != :id ";
                    $check_sql_data[':id'] = $_REQUEST['courier_id'];
                }
                $check = $this->common->retriever("couriers","id",$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "This courier name already exist";
                }
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $rule_data = array(
                    ":name" => $name,
                    ":time" => $this->common->custom_time(),
                    ":active" => $active
                );
                if ($edit){
                    unset($rule_data[':time']);
                }

                $rule_items = array();
                $time = $this->common->custom_time();
                foreach ($_REQUEST['area'] as $index => $area){
                    $rule_items[] = array(
                        ":area" => $area,
                        ":rule" => $_REQUEST['rule'][$index],
                        ":time" => $time,
                        ":active" => 1
                    );
                }
                $return_object['data'] = $rule_data;
                $return_object['items'] = $rule_items;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function product_section_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
                'layout_type' => 'required',
                'block_per_line' => 'required|positive_number|greater_than:0|less_than:7',

            ];
            if ($edit){
                $rules['section_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                /// rule name duplicate check
                $name = $_REQUEST['name'];
                $check_sql = "where name = :name and active != :active";
                $check_sql_data = array(
                    ":name" => $name,
                    ":active" => 2,
                );
                if ($edit){
                    $check_sql .= " and id != :id ";
                    $check_sql_data[':id'] = $_REQUEST['section_id'];
                }
                $check = $this->common->retriever("product_sections","id",$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "This product section name already exist";
                }
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $rule_data = array(
                    ":name" => $name,
                    ":layout_type" => $_REQUEST['layout_type'],
                    ":block_per_line" => $_REQUEST['block_per_line'],
                    ":time" => $this->common->custom_time(),
                    ":active" => $active
                );
                if ($edit){
                    unset($rule_data[':time']);
                }

                $return_object['data'] = $rule_data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function product_section_block_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'name' => 'required',
                'block_type' => 'required',
                'link' => 'required',
                'section_id' => 'required',

            ];
            if ($edit){
                $rules['block_id'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                /// rule name duplicate check
                $name = $_REQUEST['name'];
                $check_sql = "where name = :name and active != :active and section_id = :section_id";
                $check_sql_data = array(
                    ":name" => $name,
                    ":active" => 2,
                    ":section_id" => $_REQUEST['section_id'],
                );
                if ($edit){
                    $check_sql .= " and id != :id ";
                    $check_sql_data[':id'] = $_REQUEST['block_id'];
                }
                $check = $this->common->retriever("product_section_blocks","id",$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "This product section block name already exist";
                }
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $start_date = isset($_REQUEST['start_date']) ? $_REQUEST['start_date'] : "0000-00-00";
                $end_date = isset($_REQUEST['end_date']) ? $_REQUEST['end_date'] : "0000-00-00";
                $start_time = isset($_REQUEST['start_time']) ? $_REQUEST['start_time'] : "00:00:00";
                $end_time = isset($_REQUEST['end_time']) ? $_REQUEST['end_time'] : "00:00:00";
                $rule_data = array(
                    ":name" => $name,
                    ":block_type" => $_REQUEST['block_type'],
                    ":section_id" => $_REQUEST['section_id'],
                    ":additional" => $_REQUEST['branch_id'],
                    ":description" => $_REQUEST['block_type'] == "item" ? $_REQUEST['item_id'] : $_REQUEST['description'],
                    ":link" => $_REQUEST['link'],
                    ":image" => $this->common->default_image("item"),
                    ":time" => $this->common->custom_time(),
                    ":start_time" => $start_date." ".$start_time,
                    ":end_time" => $end_date." ".$end_time,
                    ":active" => $active
                );
                if ($edit){
                    unset($rule_data[':time']);
                    unset($rule_data[':section_id']);
                }

                $return_object['data'] = $rule_data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function report_generate_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'report_template' => 'required',
                'report_type' => 'required',
                'start_date' => 'required|date',
                'end_date' => 'required|date',
            ];
            $report_type = "";
            if (isset($_REQUEST['report_type'])){
                $report_type = $_REQUEST['report_type'];
            }
//            if ($report_type == "dynamic"){
//                $rules['start_date'] = "required|date";
//                $rules['end_date'] = "required|date";
//            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':name' => "",
                    ':report_template' => $_REQUEST['report_template'],
                    ':report_type' => $_REQUEST['report_type'],
                    ':start_date' => $_REQUEST['start_date'],
                    ':end_date' => $_REQUEST['end_date'],
                    ':branch' => $_REQUEST['branch'],
                    ':source' => $_REQUEST['source'],
                    ':remarks' => $_REQUEST['remarks'],
                    ':creator_id' => $this->common->logged_user_id(),
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function bank_cash_permission_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if ($_REQUEST['assign']){
                $edit = true;
            }

            $rules = [
                'status' => 'required',
                'bank_id' => 'required',
                'assign' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':bank_id' => $_REQUEST['bank_id'],
                    ':time' => $this->common->custom_time(),
                    ':active' => $_REQUEST['status'],
                    ':branch_id' => $this->common->logged_branch_id(),
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){

                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function referral_email_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'subject' => 'required',
                'email' => 'required',
                'description' => 'required',
                'referral_link' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }


            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function data_base_settings()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if ($_REQUEST['assign']){
                $edit = true;
            }

            $rules = [
                'status' => 'required',
                'bank_id' => 'required',
                'assign' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':bank_id' => $_REQUEST['bank_id'],
                    ':time' => $this->common->custom_time(),
                    ':active' => $_REQUEST['status'],
                    ':branch_id' => $this->common->logged_branch_id(),
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){

                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function feature_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'image' => 'array',
                'image.name' => 'required',
                'heading' => 'required',
//                'description' => 'required',
            ];

            if ($edit){
                unset($rules['image']);
                unset($rules['image.name']);
            }


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':heading' => $_REQUEST['heading'],
                    ':description' => $_REQUEST['description'],
                    ':image' => $this->common->default_image("no_image"),
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                );
                if ($edit){
                    unset($data[':time']);
                    unset($data[':active']);
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function price_plan_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }

            $rules = [
                'label' => 'required',
                'name' => 'required',
                'rate' => 'required',
                'default_amount' => 'required',
                'charge_from' => 'required|integer',
                'min' => 'required|integer',
                'max' => 'required|integer',
                'from' => 'required|integer',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $range = 0;
                if (isset($_REQUEST['range'])){
                    $range = 1;
                }
                $required = 0;
                if (isset($_REQUEST['required'])){
                    $required = 1;
                }

                $data = array(
                    ':label' => $_REQUEST['label'],
                    ':name' => $_REQUEST['name'],
                    ':rate' => $_REQUEST['rate'],
                    ':required' => $required,
                    ':default_amount' => $_REQUEST['default_amount'],
                    ':charge_from' => $_REQUEST['charge_from'],
                    ':range' => $range,
                    ':min' => $_REQUEST['min'],
                    ':max' => $_REQUEST['max'],
                    ':from' => $_REQUEST['from'],
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function qna_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'question' => 'required',
                'answer' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':question' => $_REQUEST['question'],
                    ':answer' => $_REQUEST['answer'],
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                );
                if ($edit){
                    unset($data[':time']);
                    unset($data[':active']);
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function about_page_video_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'title' => 'required',
                'category' => 'required',
                'source_key' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':title' => $_REQUEST['title'],
                    ':category' => $_REQUEST['category'],
                    ':source_key' => $_REQUEST['source_key'],
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                );
                if ($edit){
                    unset($data[':time']);
                    unset($data[':active']);
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function team_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'image' => 'array',
                'image.name' => 'required',
                'name' => 'required',
                'designation' => 'required',
                'mobile' => 'required',
                'display_field' => 'required',
            ];

            if ($edit){
                unset($rules['image']);
                unset($rules['image.name']);
            }


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':name' => $_REQUEST['name'],
                    ':designation' => $_REQUEST['designation'],
                    ':mobile' => $_REQUEST['mobile'],
                    ':email' => $_REQUEST['email'],
                    ':description' => $_REQUEST['description'],
                    ':image' => $this->common->default_image("no_image"),
                    ':time' => $this->common->custom_time(),
                    ':active' => 1,
                    ':display_field' => $_REQUEST['display_field'],
                );
                if ($edit){
                    unset($data[':time']);
                    unset($data[':active']);
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function business_category_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'settings' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_map_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'accounts_category' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_category_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function document_mail_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'email' => 'required',
                'template_type' => 'required',
                'template' => 'required',
                'document_id' => 'required',
                'document_type_option' => 'required',
                'document_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function order_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'bank_type' => 'required',
                'payment_mode' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function promotion_adjustment_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $promotion_status = false;
            if (isset($_REQUEST['promotion_status'])){
                $promotion_status = $_REQUEST['promotion_status'];
            }
            $rules = [
                'item_id' => 'required',
                'promotion_status' => 'required',
            ];
            if ($promotion_status){
                $rules = [
                    'item_id' => 'required',
                    'promotion_category' => 'required',
                    'start_date' => 'required|date',
                    'end_date' => 'required|date',
                    'start_time' => 'required',
                    'end_time' => 'required',
                    'promotion_status' => 'required',
                    'bonus_category' => 'array',
                    'bonus_category.*' => 'required',
                    'bonus_type' => 'array',
                    'bonus_type.*' => 'required',
                    'sale_quantity' => 'array',
                    'amount' => 'array',
                    'sale_quantity.*' => 'required|numeric|positive_number|greater_than:0',
                    'amount.*' => 'required|numeric|positive_number|greater_than:0',

                ];
            }


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function invoice_bill_customization_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'document_row_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
//                'center' => 'array',
//                'quantity' => 'array',
//                'quantity.*' => 'required|numeric',
//                'center.*' => 'required',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function review_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'document_row_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
//                'center' => 'array',
//                'quantity' => 'array',
//                'quantity.*' => 'required|numeric',
//                'center.*' => 'required',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function status_change_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
//                'document_row_id' => 'required',
//                'status' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function invoice_request_confirm_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
//                'document_row_id' => 'required',
//                'status' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function delivery_change_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'document_row_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
                'quantity' => 'array',
                'quantity.*' => 'required|numeric|positive_number',
                'item_unit' => 'array',
                'item_unit.*' => 'required',
                'change_quantity.*' => 'numeric|positive_number',


            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function prescription_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'receiver_id' => 'required',
                'drug_id' => 'array|required',
                'drug_id.*' => 'required',
                'drug_name' => 'array|required',
                'drug_name.*' => 'required',
                'strength' => 'array|required',
                'strength.*' => 'required',
                'drug_type' => 'array|required',
                'drug_type.*' => 'required',
                'frequency' => 'array|required',
                'frequency.*' => 'required',

            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function delivery_return_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'document_row_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
//                'change_quantity' => 'array',
//                'change_quantity.*' => 'required|numeric',
                'policy_reduce' => 'numeric|positive_number',


            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function undelivered_cancel_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'document_row_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
//                'change_quantity' => 'array',
//                'change_quantity.*' => 'required|numeric',
                'quantity.*' => 'numeric|positive_number',


            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function data_sync_from_offline_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'data' => 'required',
                'synced_number' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_type_from_cart_of_account_info_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'name' => 'required',
                'parent_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function profit_loss_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function balance_sheet_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function cash_flow_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function trial_balance_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function sales_taxes_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
                'start_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function account_balances_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
                'start_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function transactions_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function income_by_customer_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function sale_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function customer_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function undelivered_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function delete_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function rider_task_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
                'rider_id' => 'required',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function mapping_transaction_method_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'account_source' => 'required',
                'document_source' => 'required',
                'transaction_method' => 'required',
                'accounts_map' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":account_source" => $_REQUEST['account_source'],
                    ":document_source" => $_REQUEST['document_source'],
                    ":transaction_method" => $_REQUEST['transaction_method'],
                    ":accounts_map" => $_REQUEST['accounts_map'],
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function registration_otp_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'mobile' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function custom_software_appointment_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $recaptcha = $recaptcha_switch = 0;
            if (isset($_SESSION['recaptcha'])){
                $recaptcha = $_SESSION['recaptcha'];
            }
            $rules = [
                'name' => 'required',
                'company_name' => 'required',
                'address' => 'required',
                'mobile' => 'required',
                'date' => 'required|date',
                'to_time' => 'required',
                'from_time' => 'required',
            ];

            if ($recaptcha > 3){
                $rules['g-recaptcha-response'] = "required";
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':name' => $_REQUEST['name'],
                    ':company_name' => $_REQUEST['company_name'],
                    ':address' => $_REQUEST['address'],
                    ':mobile' => $_REQUEST['mobile'],
                    ':meeting_time_start' => $_REQUEST['date']." ".$_REQUEST['to_time'].":00",
                    ':meeting_time_end' => $_REQUEST['date']." ".$_REQUEST['from_time'].":00",
                    ':active' => 0,
                    ':time' => $this->common->custom_time(),
                );
                $current_date = date("Y-m-d");
                $sql = " where (date(meeting_time_start) = :start_date or date(meeting_time_end) = :end_date) and active = :active";
                $sql_data = array(
                    ":start_date" => $current_date,
                    ":end_date" => $current_date,
                    ":active" => 0,
                );
                $find = $this->common->retriever("custom_software_appointments","id",$sql,$sql_data);

                $mobile = $_REQUEST['mobile'];
                $mobile_number = substr($mobile,-10);
                $number_sql = " where mobile like :mobile and active = :active";
                $number_sql_data = array(
                    ":mobile" => "%".$mobile_number,
                    ":active" => 0,
                );
                $find_by_this_number = $this->common->retriever("custom_software_appointments","id",$number_sql,$number_sql_data);

                $recaptcha_issue = 0;
                if($find){
                    $recaptcha_issue = 1;
                    $return_object['messages'][] = "Appointment already booked in your time range!";
                }
                elseif($find_by_this_number){
                    $recaptcha_issue = 1;
                    $return_object['messages'][] = "You have already a pending appointment";
                }

                if ($recaptcha_issue){
                    $_SESSION['recaptcha'] = $recaptcha + 1;
                }

                if ($recaptcha_issue and $recaptcha >= 3){
                    $recaptcha_switch = 1;
                }
                else{
                    $recaptcha_switch = 0;
                }
                //// verify recaptcha
                if (isset($_REQUEST['g-recaptcha-response'])){
                    $recaptcha_response = $_REQUEST['g-recaptcha-response'];
                    $recaptcha_info = $this->retriever->recaptcha_info();
                    $secret_key = $recaptcha_info['secret_key'];
                    $ip = $_SERVER['REMOTE_ADDR'];

                    // Prepare POST query
                    $postvars = array(
                        'secret' => $secret_key,
                        'response' => $recaptcha_response,
                        'remoteip' => $ip,
                    );
                    $postdata = http_build_query($postvars);
                    //echo $postdata;
                    // Send POST query via cURL
                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_URL, 'https://www.google.com/recaptcha/api/siteverify');
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
                    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
                    $answer = curl_exec($curl);
                    $result = json_decode($answer,true);
                    if (!$result['success']){
                        $return_object['messages'] = array_merge($return_object['messages'],$result['error-codes']);
                    }

                }

                $return_object['data'] = $data;

            }
            $return_object['recaptcha_switch'] = $recaptcha_switch;
            $return_object['recaptcha_info'] = $this->retriever->recaptcha_info();
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function dynamic_page_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'title' => 'required',
                'content' => 'required',
                'label' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ':name' => $_REQUEST['name'],
                    ':title' => $_REQUEST['title'],
                    ':label' => $_REQUEST['label'],
                    ':description' => $_REQUEST['description'],
                    ':content' => $_REQUEST['content'],
                    ':active' => $active,
                    ':time' => $this->common->custom_time(),
                );
                if ($edit){
                    unset($data[':time']);
                }

                // label existence
                try{
                    $label = $_REQUEST['label'];
                    $sql = " where label = :label and active != :active ";
                    $sql_data = array(
                        ":label" => $label,
                        ":active" => 2
                    );
                    /// editable is true email will be with not self user id
                    if ($edit){
                        $sql .= " and id != :id";
                        $sql_data[":id"] = $_REQUEST['id'];
                    }
                    $check_email = $this->common->retriever("dynamic_pages","id",$sql,$sql_data,false);
                    if ($check_email){
                        $return_object['messages'][] = "Label already exist";
                        $return_object['status'] = 0;
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Label check error for ".$exception->getMessage();
                }

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function video_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'title' => 'required',
                'category' => 'required',
                'page' => 'required',
                'source_key' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ':title' => $_REQUEST['title'],
                    ':category' => $_REQUEST['category'],
                    ':source_key' => $_REQUEST['source_key'],
                    ':page' => $_REQUEST['page'],
                    ':active' => $active,
                    ':time' => $this->common->custom_time(),
                );
                if ($edit){
                    unset($data[':time']);
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function delete_reason_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'reason' => 'required',
                'password' => 'required',
                'table_name' => 'required',
                'affected_id' => 'required',
                'delete_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':reason' => $_REQUEST['reason'],
                    ':table_name' => $_REQUEST['table_name'],
                    ':affected_id' => $_REQUEST['affected_id'],
                    ':delete_type' => $_REQUEST['delete_type'],
                    ':user_id' => $this->common->logged_user_id(),
                    ':active' => 1,
                    ':time' => $this->common->custom_time(),
                );

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function edit_invoice_bill_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
//                'document_type' => 'required',
//                'type_option' => 'required',
                'document_row_id' => 'required',
            ];
            if (isset($_REQUEST['type_option'])){
                $type_option = $_REQUEST['type_option'];
            }

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }

                $note = "";
                if (isset($_REQUEST['note'])){
                    $note = $_REQUEST['note'];
                }

                $data = array(
                    ':document_row_id' => $_REQUEST['document_row_id'],
                    ':memo_number' => $_REQUEST['memo_number'],
                    ':pickup_agent' => $_REQUEST['pickup_agent'],
                    ':delivery_agent' => $_REQUEST['delivery_agent'],
                    ':note' => $note,
                );

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function edit_invoice_bill_return_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'document_type' => 'required',
                'type_option' => 'required',
                'document_row_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }
                $data = array(
                    ':document_row_id' => $_REQUEST['document_row_id'],
                );

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function edit_recognition_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'document_type' => 'required',
                'type_option' => 'required',
                'document_row_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }


            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function edit_undelivered_cancel_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'document_type' => 'required',
                'type_option' => 'required',
                'document_row_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $active = 1;
                if (isset($_REQUEST['active'])){
                    $active = $_REQUEST['active'];
                }


            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }


        function stock_recognition_status_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if(isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'document_row_id' => 'required',
                'document_id' => 'required',
                'item_id' => 'array|required',
                'item_id.*' => 'required',
                'quantity' => 'array',
                'quantity.*' => 'required|numeric|positive_number',
                'unit_id' => 'array',
                'unit_id.*' => 'required',
                'status' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function appointment_frequencies_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'user_id' => 'required',
                'branch_id' => 'required',
                'time_range' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function appointment_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $rules = [
                'user_id' => 'required',
                'branch_id' => 'required',
                'start_time' => 'required',
                'end_time' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":doctor_id" => $_REQUEST['user_id'],
                    ":branch_id" => $_REQUEST['branch_id'],
                    ":receiver_id" => $this->retriever->get_customer_id_by_controller_id($this->common->logged_user_id()),
                    ":start_time" => $_REQUEST['start_time'],
                    ":end_time" => $_REQUEST['end_time'],
                    ":active" => 0,
                    ":time" => $this->common->custom_time(),
                );
                $return_object['data'] = $data;
            }

            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }





        function domain_adjustment_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'sub_domain_id' => 'required',
                'domain' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':id' => $_REQUEST['sub_domain_id'],
                    ':domain' => $_REQUEST['domain'],
                );

                $check_sql = "inner join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
                where sub_domains.domain = :domain and sub_domains.id != :id and customer_vendors.active != :active 
                ";
                $check_sql_data = array(
                    ":domain" => $_REQUEST['domain'],
                    ":id" => $_REQUEST['sub_domain_id'],
                    ":active" => 2,
                );
                $check_columns = "sub_domains.id";
                $check = $this->common->retriever("sub_domains",$check_columns,$check_sql,$check_sql_data);
                if ($check){
                    $return_object['messages'][] = "Domain already used";
                }
                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }







    }
    class positiveNumber extends Rule
    {
        protected $message = "The :attribute must be positive number";

        public function check($value): bool
        {
            if (!$value){
                return true;
            }

            // true for valid, false for invalid
            return $value >= 0;
        }
    }

    class CustomInteger extends Rule
    {
        protected $message = "The :attribute must be integer";

        public function check($value): bool
        {
            $match = preg_match('/\D/',$value);
            if (!$match){
                $value = intval($value);

            }

            return filter_var($value, FILTER_VALIDATE_INT) !== false;
        }
    }


    class greaterThan extends Rule
    {
        /** @var string */
        protected $message = "The :attribute must be greater than :greater_than";

        /** @var array */
        protected $fillableParams = ['greater_than'];

        /**
         * Check the $value is valid
         *
         * @param mixed $value
         * @return bool
         */
        public function check($value): bool
        {
            $result = true;
            $this->requireParameters($this->fillableParams);

            $conditional_value = $this->parameter('greater_than');

            if ($value <= $conditional_value) {
                $result = false;
            }

            return $result;
        }
    }
    class lessThan extends Rule
    {
        /** @var string */
        protected $message = "The :attribute must be less than :less_than";

        /** @var array */
        protected $fillableParams = ['less_than'];

        /**
         * Check the $value is valid
         *
         * @param mixed $value
         * @return bool
         */
        public function check($value): bool
        {
            $result = true;
            $this->requireParameters($this->fillableParams);

            $conditional_value = $this->parameter('less_than');
            if ($value >= $conditional_value) {
                $result = false;
            }

            return $result;
        }
    }



    class accounts_data_validator{
        function map_source_info_validator(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $rules = [
                'name'            => 'required',
                'id'                => 'required',
                'source_type'                => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status){
                $return_object['messages'] = $validation->messages;
            }
            else{

                $data = array(
                    ":name" => $_REQUEST['name'],
                    ":id" => $_REQUEST['id'],
                    ":comment" => $_REQUEST['comment'],
                    ":icon" => $_REQUEST['icon']
                );


                // check existence
                $source_type = $_REQUEST['source_type'];
                $name = $_REQUEST['name'];
                $parent_id = $_REQUEST['parent_id'];
                $accounts_category = $_REQUEST['accounts_category'];
                $sql = "where name=:name and parent_id=:parent_id and active!=:active and source_type=:source_type and id != :id ";
                $sql_data = array(
                    ":name" => $name,
                    ":parent_id" => $parent_id,
                    ":active" => 2,
                    ":source_type" => $source_type,
                    ":id" => $_REQUEST['id'],
                );

                if ($source_type == "account"){
                    $sql .= " and category_id = :category_id ";
                    $sql_data[':category_id'] = $accounts_category;
                }
                $check = $this->common->retriever("map_sources","id",$sql,$sql_data);
                if ($check){
                    $return_object['messages'][] = "Source name already exist";
                    return $return_object;
                }

                //// additional name check
                $additional_name = "";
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
                $data[':additional_name'] = $additional_name;

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;

        }
        function bank_cash_permission_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if ($_REQUEST['assign']){
                $edit = true;
            }

            $rules = [
                'status' => 'required',
                'bank_id' => 'required',
                'assign' => 'required',
            ];


            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ':bank_id' => $_REQUEST['bank_id'],
                    ':time' => $this->common->custom_time(),
                    ':active' => $_REQUEST['status'],
                    ':branch_id' => $this->common->logged_branch_id(),
                );
                if ($edit){
                    unset($data[':time']);
                }
                else{
                    if (isset($_SESSION['logged_branch_id'])){

                    }
                    else{
                        $return_object['messages'][] = "Select a branch first";
                    }
                }

                $return_object['data'] = $data;

            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function business_category_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'settings' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_map_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
                'accounts_category' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_category_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            if (isset($_REQUEST['edit'])){
                $edit = true;
            }
            $rules = [
                'name' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function accounts_type_from_cart_of_account_info_validation()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'name' => 'required',
                'parent_id' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function profit_loss_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function balance_sheet_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function cash_flow_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function trial_balance_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function sales_taxes_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
                'start_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function account_balances_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'end_date' => 'required|date',
                'start_date' => 'required|date',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function transactions_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function income_by_customer_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function sale_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function undelivered_report_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'start_date' => 'required|date',
                'end_date' => 'required|date',
//                'report_type' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }
        function mapping_transaction_method_info_validator()
        {
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $edit = false;
            $rules = [
                'account_source' => 'required',
                'document_source' => 'required',
                'transaction_method' => 'required',
                'accounts_map' => 'required',
            ];

            $validation = $this->validate($rules);
            if (!$validation->status) {
                $return_object['messages'] = $validation->messages;
            }
            else{
                $data = array(
                    ":account_source" => $_REQUEST['account_source'],
                    ":document_source" => $_REQUEST['document_source'],
                    ":transaction_method" => $_REQUEST['transaction_method'],
                    ":accounts_map" => $_REQUEST['accounts_map'],
                );
                $return_object['data'] = $data;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

    }

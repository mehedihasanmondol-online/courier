<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/12/2021
 * Time: 11:51 AM
 */

class SystemDesigner extends Profile
{
    public $model;
    public $assistant;

    use \App\SystemDesigner\Model\SystemDesignerTrait;

    public $generated_password = "";
    public $new_password = "";
    public $designation_id = "";
    public $blood_group_id = "";

    public function __construct($connection=null)
    {
        parent::__construct($connection);
        $this->model = new App\SystemDesigner\Model\SystemDesigner();
        $this->assistant = new CommonAssistant($connection);
        $this->type = "system_designer";
    }

    public function update_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SystemDesigner\Model\SystemDesignerView());
        $sql = "left join profiles on system_designers.user_id = profiles.user_id 
        left join tags as designation_tag on designation_tag.id = system_designers.designation 
        left join tags as blood_group_tag on blood_group_tag.id = system_designers.blood_group 
        where profiles.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("system_designers",$columns,$sql,array(
            ":user_id" => $user_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        $this->login_schedule = json_decode($this->login_schedule,true);
        $this->basic_salary = $this->assistant->number->amount($this->basic_salary);
        return true;
    }

    public function get_system_designer(){
        return $this->assistant->crud->object_vars_by_model(new App\SystemDesigner\Model\SystemDesignerView(),$this);
    }

    public function get_system_designers($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $columns = $this->assistant->crud->columns_by_model(new App\SystemDesigner\Model\SystemDesignerListView());
        $sql = " left join profiles on profiles.user_id = system_designers.user_id 
         where  (profiles.mobile like :mobile or profiles.name like :name) and system_designers.active != :delete";
        $data = array(
            ":mobile" => "%".$search_keyword."%",
            ":name" => "%".$search_keyword."%",
            ":delete" => 2,
        );

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("system_designers",$columns,$sql,$data,true);
        $debugger->status = 1;
        return $debugger;

    }

    public function get_document_check_system_designer($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SystemDesigner\Model\SystemDesignerDocumentCheckView());
        $sql = "left join profiles on system_designers.user_id = profiles.user_id 
        where system_designers.user_id = :user_id ";
        return $this->assistant->crud->retriever("system_designers",$columns,$sql,array(
            ":user_id" => $user_id
        ));

    }

    public function get_document_creator_system_designer($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\SystemDesigner\Model\SystemDesignerDocumentCreatorView());
        $sql = "left join profiles on system_designers.user_id = profiles.user_id 
        where system_designers.user_id = :user_id ";
        return $this->assistant->crud->retriever("system_designers",$columns,$sql,array(
            ":user_id" => $user_id
        ));

    }

    public function add(){
        $debugger_instance = new Debugger();
        try{
            $this->type = "system_designer";
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// মোবাইল নাম্বার  এবং ইমেইল duplicate  কিনা চেক করে নিতে হবে। // step 3
            $email_exist = parent::is_email_exist();
            if ($email_exist){
                $debugger_instance->add_message("Email already used");
            }

            $mobile_exist = parent::is_mobile_exist();
            if ($mobile_exist){
                $debugger_instance->add_message("Mobile number already used");
            }
            $image_upload = $this->save_images();
            if (!$image_upload->status){
                $debugger_instance->merge_issues_from_other($image_upload);
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                /// create profile
                parent::create($this->type);

                //save system designer
                $this->assistant->crud->creator("system_designers",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $mail_send = $this->send_email_of_registration();
                if (!$mail_send->status){
                    $debugger_instance->merge_issues_from_other($mail_send);
                }

                $debugger_instance->data['member_id'] = $this->member_id;
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }
    public function update(){
        $debugger_instance = new Debugger();
        try{
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation(array(
                "password" => "min:8"
            ));
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে user_id field আছে
            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['user_id'] ?? $this->user_id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// মোবাইল নাম্বার  এবং ইমেইল duplicate  কিনা চেক করে নিতে হবে। // step 3
            $email_exist = parent::is_email_exist();
            if ($email_exist){
                $debugger_instance->add_message("Email already used");
            }

            $mobile_exist = parent::is_mobile_exist();
            if ($mobile_exist){
                $debugger_instance->add_message("Mobile number already used");
            }
            $image_upload = $this->save_images();
            if (!$image_upload->status){
                $debugger_instance->merge_issues_from_other($image_upload);
            }


            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;
                /// update profile
                parent::update();

                //update admin
                $sql = "where user_id = :user_id ";
                $this->assistant->crud->modifier("system_designers",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":user_id" => $this->user_id
                    )
                ));

                $debugger_instance->data['member_id'] = $this->member_id;
                if (!$debugger_instance->issue_found()){
                    $debugger_instance->status = 1;
                    $transaction->status = 1;
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }
    public function save_images(){
        $debugger = new Debugger();
        $file_instance = new FileAction();

        $default_image_switch = 1;
        if ($this->user_id){
            $default_image_switch = 0;
        }
        //upload nid image
        $upload_nid = $file_instance->image_uploader("nid",$this->type."nid",$default_image_switch ? "no_image" : '');
        if ($upload_nid->status){
            $upload_data = $upload_nid->data;
            $this->nid = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_nid);
        }

        //upload profile image
        $upload_profile_image = $file_instance->image_uploader("image",$this->type."profile",$default_image_switch ? 'profile' : '');
        if ($upload_profile_image->status){
            $upload_data = $upload_profile_image->data;
            $this->image = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_profile_image);
        }
        //upload signature image
        $upload_signature_image = $file_instance->image_uploader("signature",$this->type."signature",$default_image_switch ? 'no_image' : '');
        if ($upload_signature_image->status){
            $upload_data = $upload_signature_image->data;
            $this->signature = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_signature_image);
        }
        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }

    public function send_email_of_registration(){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $message_instance = new Message();
        $server_instance = new Server();
        $debugger_instance = new Debugger();
        try{
            $mobile_number = $this->mobile;
            $password = $this->generated_password;
            $from_info = array(
                "email" => "mahadirahman23@gmail.com",
                "name" => "Mahadi hasan"
            );

            $from_info['name'] = $setting_instance->company_name or $from_info['email'];
            $from_info['email'] = $setting_instance->email or $from_info['name'];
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
            $send_mail = $message_instance->mail_sender($from_info,$to_info,$subject,$message);
            if (!$send_mail){
                $debugger_instance->add_error("Private mail send fail");
            }
            // send alternative mail
            if ($server_instance->is_online_host()){
                $to_info = array(
                    "email" => "bizcare24@gmail.com",
                    "name" => "Shayaduzzaman"
                );
                $send_mail = $message_instance->mail_sender($from_info,$to_info,$subject,$message);
                if (!$send_mail){
                    $debugger_instance->add_error("Alternative private mail send fail");
                }
            }

        }catch (Exception $exception){
            $debugger_instance->add_error( "Private mail send fail for ".$exception->getMessage());
        }
        if (!$debugger_instance->issue_found()){
            $debugger_instance->status = 1;
        }
        return $debugger_instance;
    }
    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'name'                  => 'required',
//            'member_id'             => 'required',
            'email'                 => 'required|email',
            'mobile'                => 'required|integer|min:10',
            'designation'           => 'required',
            'password'              => 'required|min:8',
        ];
        $rules = array_merge($rules,$update_rules);

        $validation = $validation_instance->validate($rules);
        if (!$validation->status){
            $debugger_instance->messages = $validation->messages;
        }
        else{
            $debugger_instance->status = 1;
        }

        return $debugger_instance;
    }

    public function form_data_collection(){

        $default_password = $this->password;
        $default_active = $this->active;
        $this->password = $_REQUEST['password'] ?? $this->password;
        $this->new_password = $_REQUEST['password'] ?? '';
        $this->active = 0;
        $this->login_schedule_switch = 0;
        $this->signature_switch = 0;
        if ($this->user_id){
            if ($this->user_id == $this->assistant->client->logged_user_id()){
                $this->active = $default_active;
            }
        }
        $this->active = $_REQUEST['active'] ?? $this->active;
        $this->designation = $_REQUEST['designation'] ?? $this->designation;
        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->mobile = $_REQUEST['mobile'] ?? $this->mobile;
        $this->email = $_REQUEST['email'] ?? $this->email;
        $this->second_contact = $_REQUEST['second_contact'] ?? $this->second_contact;
        $this->joining_date = $_REQUEST['joining_date'] ?? $this->joining_date;
        $this->basic_salary = $_REQUEST['basic_salary'] ?? $this->basic_salary;
        $this->blood_group = $_REQUEST['blood_group'] ?? $this->blood_group;
        $this->address = $_REQUEST['address'] ?? $this->address;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->login_schedule_switch = $_REQUEST['login_schedule_switch'] ?? $this->login_schedule_switch;
        $this->login_schedule = $_REQUEST['login_schedule'] ?? $this->login_schedule;
        $this->login_schedule = json_encode($this->login_schedule);
        $this->signature_switch = $_REQUEST['signature_switch'] ?? $this->signature_switch;


        /// password encripted by md5
        if (!$this->user_id){
            $string_instance = new StringAction();
            $this->password = $string_instance->password_generator();
        }
        $this->generated_password = $this->password;
        $this->password = md5($this->password);
        if ($this->user_id and !$this->new_password){
            $this->password = $default_password;
        }

        return true;
    }
    public function delete($user_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($user_id,&$debugger){
                $profile_instance = new Profile($this->assistant->crud->connection);
                $profile_instance->update_properties($user_id);

                $debugger->add_property('description',$profile_instance->name);

                $this->assistant->crud->connection = $transaction->connection;
                $this->assistant->crud->modifier("profiles","where user_id = :user_id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":user_id" => $user_id
                    )
                ));

                $this->assistant->crud->modifier("system_designers","where user_id = :user_id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":user_id" => $user_id
                    )
                ));
                $transaction->status = 1;


            },function ($transaction) use(&$debugger){
                $debugger->add_error($transaction->error);
            },$this->assistant->crud->connection);

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
            $debugger->add_message("Delete successful");
        }
        return $debugger;
    }

}
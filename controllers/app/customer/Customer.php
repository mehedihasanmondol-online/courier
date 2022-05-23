<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/14/2021
 * Time: 5:31 PM
 */

class Customer extends Profile
{
    public $model;
    public $assistant;

    use \App\Customer\Model\CustomerTrait;

    public $sale_person_id = "";
    public $location_id = "";
    public $generated_password = "";
    public $new_password = "";
    public $type = "";
    public $amount = 0;
    public $assigned = 0;

    use CustomerVendorBalanceUpdateTrait;

    public function __construct($connection=null)
    {
        parent::__construct($connection);
        $this->model = new App\Customer\Model\Customer();
        $this->assistant = new CommonAssistant($connection);
        $this->type = "customer";
    }

    public function update_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Customer\Model\CustomerView());
        $sql = "left join profiles on customers.user_id = profiles.user_id 
        left join profiles as sale_person_profile on sale_person_profile.user_id = customers.sale_person 
        left join tags as location_tag on location_tag.id = customers.location  
        
        left join accounts_last_updates as balance_update on balance_update.user_id = customers.user_id and 
        balance_update.account_id = :receivable_account_id and balance_update.branch_id = '' and balance_update.service_id = '' and 
        balance_update.additional_service_id = '' and balance_update.connector_id = ''   
        
        
        where customers.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("customers",$columns,$sql,array(
            ":user_id" => $user_id,
            ":receivable_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_receivable_account()
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        $this->balance = $this->assistant->number->negative_number($this->assistant->number->amount($this->balance,2));

        if ($result){
            $this->assigned = 1;
        }
        else{
            $this->assigned = 0;
        }
        return true;
    }
    public function get_customer(){
        return $this->assistant->crud->object_vars_by_model(new App\Customer\Model\CustomerView(),$this);
    }
    public function update_config_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Customer\Model\CustomerConfigView());
        $sql = "where customers.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("customers",$columns,$sql,array(
            ":user_id" => $user_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;
    }

    public function customer_document_data($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Customer\Model\CustomerDocumentView());
        $sql = "left join profiles on profiles.user_id = customers.user_id 
        where customers.user_id = :user_id ";
        return $this->assistant->crud->retriever("customers",$columns,$sql,array(
            ":user_id" => $user_id
        ));

    }

    public function update_balance($user_id,$balance){
        $this->assistant->crud->modifier("customers","where user_id = :user_id",array(
            "updates" => array(
                "balance" => $balance
            ),
            "condition_data" => array(
                ":user_id" => $user_id
            )
        ));
        return true;
    }

    public function estimate_customers($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);
        $user_ids = $requirement['user_ids'] ?? '';
        if (gettype($user_ids) != 'array'){
            $user_ids = explode(",",$user_ids);
        }
        $user_ids = $array_instance->remove_empty_elements($user_ids);

        $sql = " left join profiles on profiles.user_id = customers.user_id  
        left join tags as location_tag on location_tag.id = customers.location  
        left join profiles as sale_person_info on sale_person_info.user_id = customers.sale_person   
         where profiles.active = :active and 
        (
            customers.contact_person like :contact_person_keyword or 
            profiles.name like :name_keyword or 
            sale_person_info.name like :sale_person_name_keyword or 
            profiles.mobile like :mobile_keyword or 
            profiles.member_id like :member_keyword 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":sale_person_name_keyword" => "%".$search_keyword."%",
            ":contact_person_keyword" => "%".$search_keyword."%",
            ":name_keyword" => "%".$search_keyword."%",
            ":mobile_keyword" => "%".$search_keyword."%",
            ":member_keyword" => "%".$search_keyword."%",
        );

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and customers.user_id in($join_user_ids) ";
        }

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }


        $columns = $this->assistant->crud->columns_by_model(new App\Customer\Model\CustomerListSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("customers",$columns,$sql,$sql_data,true);
        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_ids ? 0 : 1);

        return $debugger;
    }
    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("customers");
        try{
            $data_table->column_update("member_id","profiles.member_id");
//            $data_table->column_update("sale_person","sale_person_profile.name");
//            $data_table->column_update("location","location_tag.tag");
            $data_table->column_update("mobile","profiles.mobile");
            $data_table->column_update("name","profiles.name");
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Customer\Model\CustomerListDataTableView());

        $sql = " left join profiles on customers.user_id = profiles.user_id 
        left join profiles as sale_person_profile on sale_person_profile.user_id = customers.sale_person 
        left join tags as location_tag on location_tag.id = customers.location  
         where  customers.active != :delete and $data_table->like_sql 
         $data_table->order_sql
         ";
        $data = array(
            ":delete" => 2,
        );
        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);
        $debugger->status = 1;
        return $debugger;

    }

    public function add(){
        $debugger_instance = new Debugger();
        try{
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

                //save customer
                $this->assistant->crud->creator("customers",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $debugger_instance->data['member_id'] = $this->member_id;
                $debugger_instance->add_property('member_id',$this->member_id);
                $debugger_instance->add_property('user_id',$this->user_id);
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
            $validation_result = $this->form_data_validation();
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

                //update vendor
                $sql = "where user_id = :user_id ";
                $this->assistant->crud->modifier("customers",$sql,array(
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

        //upload profile image
        $upload_profile_image = $file_instance->image_uploader("image",$this->type."profile",$default_image_switch ? 'profile' : '');
        if ($upload_profile_image->status){
            $upload_data = $upload_profile_image->data;
            $this->image = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_profile_image);
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }

    public function form_data_validation($update_rules=array()){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'name'                  => 'required',
            'mobile'                => 'required|integer|min:10',
            'address_line_1'           => 'required',
        ];
        $rules = array_merge($rules,$update_rules);

        if (isset($_REQUEST['from_document'])){
            unset($rules['bangla_name']);
        }
        $validation = $validation_instance->validate($rules,array(
            "address_line_1" => "Address required",
            "bangla_name" => "Company name bangla required",
            "sales_person" => "Sales person required",
            "area" => "Location required"
        ));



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
        if ($this->user_id){
            if ($this->user_id == $this->assistant->client->logged_user_id()){
                $this->active = $default_active;
            }
        }
        $this->active = $_REQUEST['active'] ?? $this->active;

        $this->mobile = $_REQUEST['mobile'] ?? $this->mobile;
        $this->email = $_REQUEST['email'] ?? $this->email;
        $this->second_contact = $_REQUEST['second_contact'] ?? $this->second_contact;
        $this->address = $_REQUEST['address_line_1'] ?? $this->address;
        $this->address_in_english =  $_REQUEST['english_address'] ?? $this->address_in_english;
        $this->time = $this->assistant->time->current_time_stamp();
        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->bangla_name = $_REQUEST['bangla_name'] ?? $this->bangla_name;
        $this->contact_person = $_REQUEST['contact_person'] ?? $this->contact_person;
        $this->sale_person = $_REQUEST['sales_person'] ?? $this->sale_person;
        $this->location = $_REQUEST['area'] ?? $this->location;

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

                $this->assistant->crud->modifier("customers","where user_id = :user_id",array(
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

    public function sale_person_update($sale_person_id,$customer_id){
        return $this->assistant->crud->modifier("customers","sale_person = :sale_person_id where user_id = :customer_id",array(
            ":sale_person_id" => $sale_person_id,
            ":customer_id" => $customer_id,
        ));

    }

    public function get_default_customer(){
        $debugger = new Debugger();
        try{
            $customer_id = "";
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_properties('software_default_customer','','','');
            if ($setting_instance->value){
                $customer_id = $setting_instance->value;
            }
            else{
                $_REQUEST['name'] = "Unknown";
                $_REQUEST['address_line_1'] = "Unknown";
                $_REQUEST['contact_person'] = "Unknown";
                $_REQUEST['second_contact'] = "Unknown";
                $_REQUEST['active'] = 1;
                $_REQUEST['mobile'] = "0158745745845874";

                new MysqlTransaction(function ($transaction) use(&$debugger,&$setting_instance,&$customer_id){
                    $customer_add = $this->add();
                    if ($customer_add->status){
                        $setting_instance->value = $this->user_id;
                        $setting_instance->assign();
                        $customer_id = $this->user_id;
                        $transaction->status = 1;

                    }
                    else{
                        $debugger->merge_issues_from_other($customer_add);
                    }

                },function ($transaction) use(&$debugger){
                    $debugger->add_error($transaction->error);
                },$this->assistant->crud->connection);



            }

            $get_customer_info = $this->estimate_customers(array(
                "user_ids" => $customer_id
            ),1);
            $debugger->data = $get_customer_info->data[0] ?? array();


        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->status = 1;
        }

        return $debugger;
    }

}
<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/14/2021
 * Time: 5:42 PM
 */

class Vendor extends Profile
{
    public $model;
    public $assistant;

    use \App\Vendor\Model\VendorTrait;

    public $vendor_type_id = "";
    public $generated_password = "";
    public $new_password = "";
    public $type = "";

    public $amount = 0;
    use CustomerVendorBalanceUpdateTrait;

    public function __construct($connection=null)
    {
        parent::__construct($connection);
        $this->model = new App\Vendor\Model\Vendor();
        $this->assistant = new CommonAssistant($connection);
        $this->type = "vendor";
    }

    public function update_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Vendor\Model\VendorView());
        $sql = "left join profiles on vendors.user_id = profiles.user_id 
        left join tags as vendor_type_tag on vendor_type_tag.id = vendors.vendor_type 
        
        left join accounts_last_updates as balance_update on balance_update.user_id = vendors.user_id and 
        balance_update.account_id = :payable_account_id and balance_update.branch_id = '' and balance_update.service_id = '' and 
        balance_update.additional_service_id = '' and balance_update.connector_id = ''   
        
        where vendors.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("vendors",$columns,$sql,array(
            ":user_id" => $user_id,
            ":payable_account_id" => (new AccountsMask($this->assistant->crud->connection))->get_payable_account()

        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        $this->balance = $this->assistant->number->negative_number($this->assistant->number->amount($this->balance,2));

        return true;
    }

    public function get_vendor(){
        return $this->assistant->crud->object_vars_by_model(new App\Vendor\Model\VendorView(),$this);
    }

    public function update_balance($user_id,$balance){
        $this->assistant->crud->modifier("vendors","where user_id = :user_id",array(
            "updates" => array(
                "balance" => $balance
            ),
            "condition_data" => array(
                ":user_id" => $user_id
            )
        ));
        return true;
    }

    public function get_vendors($requirement=array(),$limit=0,$skip=0){
//        $debugger = new Debugger();
//        $search_keyword = $requirement['search_keyword'] ?? '';
//        $columns = $this->assistant->crud->columns_by_model(new App\SystemDesigner\Model\SystemDesignerListView());
//        $sql = " left join profiles on profiles.user_id = system_designers.user_id
//         where  (profiles.mobile like :mobile or system_designers.name like :name) and system_designers.active != :delete";
//        $data = array(
//            ":mobile" => "%".$search_keyword."%",
//            ":name" => "%".$search_keyword."%",
//            ":delete" => 2,
//        );
//
//        if ($limit){
//            $sql .= " limit $skip,$limit ";
//        }
//        $debugger->data = $this->assistant->crud->retriever("system_designers",$columns,$sql,$data,true);
//        $debugger->status = 1;
//        return $debugger;

    }

    public function vendor_document_data($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Vendor\Model\VendorDocumentView());
        $sql = "left join profiles on profiles.user_id = vendors.user_id 
        where vendors.user_id = :user_id ";
        return $this->assistant->crud->retriever("vendors",$columns,$sql,array(
            ":user_id" => $user_id
        ));

    }

    public function estimate_vendors($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $search_keyword = trim($search_keyword);
        $user_ids = $requirement['user_ids'] ?? '';
        $vendor_type = $requirement['vendor_type'] ?? '';
        if (gettype($user_ids) != 'array'){
            $user_ids = explode(",",$user_ids);
        }

        $user_ids = $array_instance->remove_empty_elements($user_ids);

        $sql = " left join profiles on profiles.user_id = vendors.user_id  
        left join tags as vendor_type_tag on vendor_type_tag.id = vendors.vendor_type  
         where profiles.active = :active and 
        (
            vendors.contact_person like :contact_person_keyword or 
            profiles.name like :name_keyword or 
            profiles.mobile like :mobile_keyword or 
            profiles.member_id like :member_keyword 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":contact_person_keyword" => "%".$search_keyword."%",
            ":name_keyword" => "%".$search_keyword."%",
            ":mobile_keyword" => "%".$search_keyword."%",
            ":member_keyword" => "%".$search_keyword."%",
        );

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and vendors.user_id in($join_user_ids) ";
        }

        if ($vendor_type){
            $sql .= " and vendors.vendor_type = :vendor_type ";
            $sql_data[':vendor_type'] = $vendor_type;
        }

        $sql .= " limit $skip,$limit ";

        $columns = $this->assistant->crud->columns_by_model(new App\Vendor\Model\VendorListSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("vendors",$columns,$sql,$sql_data,true);
        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_ids ? 0 : 1);

        return $debugger;
    }

    public function data_table_format_list($requirement=array()){
        $debugger = new Debugger();
        $data_table = new DataTable("vendors");
        try{
            $data_table->column_update("member_id","profiles.member_id");
            $data_table->column_update("mobile","profiles.mobile");
            $data_table->column_update("name","profiles.name");
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        $columns = $this->assistant->crud->columns_by_model(new App\Vendor\Model\VendorListDataTableView());

        $sql = " left join profiles on profiles.user_id = vendors.user_id 
        left join tags as vendor_type_tag on vendor_type_tag.id = vendors.vendor_type 
         where  vendors.active != :delete and $data_table->like_sql 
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

                //save vendor
                $this->assistant->crud->creator("vendors",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $debugger_instance->data['member_id'] = $this->member_id;
                $debugger_instance->add_property('user_id',$this->user_id);
                $debugger_instance->add_property('member_id',$this->member_id);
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
                $this->assistant->crud->modifier("vendors",$sql,array(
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
//            'member_id'             => 'required',
            'mobile'                => 'required|integer|min:10',
            'address_line_1'           => 'required',
        ];
        $rules = array_merge($rules,$update_rules);

        $validation = $validation_instance->validate($rules,array(
            "address_line_1" => "Address required",
            "ware_house_type" => "Vendor type required"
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
        $this->time = $this->assistant->time->current_time_stamp();
        $this->vendor_type = $_REQUEST['ware_house_type'] ?? $this->vendor_type;
        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->bangla_name = $_REQUEST['bangla_name'] ?? $this->bangla_name;
        $this->contact_person = $_REQUEST['contact_person'] ?? $this->contact_person;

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

                $this->assistant->crud->modifier("vendors","where user_id = :user_id",array(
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
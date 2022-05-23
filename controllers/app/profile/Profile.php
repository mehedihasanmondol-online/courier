<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/7/2021
 * Time: 8:00 PM
 */

class Profile
{
    private $model;
    public $assistant;

    use \App\Profile\Model\ProfileTrait;

    public $assigned = 0;

    public function __construct($connection=null)
    {
        $this->assistant = new CommonAssistant($connection);
        $this->model = new App\Profile\Model\Profile();
    }

    public function update_properties_by_member_id($member_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileView());
        $sql = "
        where profiles.member_id = :member_id ";
        $result = $this->assistant->crud->retriever("profiles",$columns,$sql,array(
            ":member_id" => $member_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->assigned = 1;

        }
        else{
            $this->assigned = 0;
        }
        return true;
    }
    public function update_properties($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileView());

        $sql = "
        where profiles.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("profiles",$columns,$sql,array(
            ":user_id" => $user_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;
    }

    public function update_properties_with_password($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileWithPasswordView());

        $sql = "
        where profiles.user_id = :user_id ";
        $result = $this->assistant->crud->retriever("profiles",$columns,$sql,array(
            ":user_id" => $user_id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }
        return true;
    }

    public function accounts_description($user_id){
        $this->update_properties($user_id);
        return $this->name."(".$this->member_id.")";
    }

    public function estimate_profiles($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $profile_type = $requirement['profile_type'] ?? '';
        $search_keyword = trim($search_keyword);
        $user_ids = $requirement['user_ids'] ?? '';
        if (gettype($user_ids) != 'array'){
            $user_ids = explode(",",$user_ids);
        }
        $user_ids = $array_instance->remove_empty_elements($user_ids);

        $sql = " 
         where profiles.active = :active and 
        (
            profiles.name like :name_keyword or 
            profiles.mobile like :mobile_keyword or 
            profiles.member_id like :member_keyword 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":name_keyword" => "%".$search_keyword."%",
            ":mobile_keyword" => "%".$search_keyword."%",
            ":member_keyword" => "%".$search_keyword."%",
        );

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and profiles.user_id in($join_user_ids) ";
        }
        if ($profile_type){
            $sql .= " and profiles.type = :type ";
            $sql_data[':type'] = $profile_type;
        }


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }


        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileListSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("profiles",$columns,$sql,$sql_data,true);
        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_ids ? 0 : 1);

        return $debugger;
    }

    public function estimate_sale_reference($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $profile_type = $requirement['profile_type'] ?? '';
        $sale_reference = $requirement['sale_reference'] ?? '';
        $search_keyword = trim($search_keyword);
        $user_ids = $requirement['user_ids'] ?? '';
        if (gettype($user_ids) != 'array'){
            $user_ids = explode(",",$user_ids);
        }

        $user_ids = $array_instance->remove_empty_elements($user_ids);

        $sql = " 
        left join admins on admins.user_id = profiles.user_id 
        left join doctors on doctors.user_id = profiles.user_id 
        left join tags as admin_designation_tag on admin_designation_tag.id = admins.designation 
        left join tags as doctor_designation_tag on doctor_designation_tag.id = doctors.designation 
         where profiles.active = :active and 
        (
            profiles.name like :name_keyword or 
            profiles.mobile like :mobile_keyword or 
            profiles.member_id like :member_keyword 
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":name_keyword" => "%".$search_keyword."%",
            ":mobile_keyword" => "%".$search_keyword."%",
            ":member_keyword" => "%".$search_keyword."%",
        );

        if ($user_ids){
            $join_user_ids = $this->assistant->crud->sql_in_maker($user_ids);
            $sql .= " and profiles.user_id in($join_user_ids) ";
        }
        if ($profile_type){
            $sql .= " and profiles.type = :type ";
            $sql_data[':type'] = $profile_type;
        }

        if ($sale_reference){
            $sale_reference_types = $this->assistant->crud->sql_in_maker(array("admin","doctor"));
            $sql .= " and profiles.type in($sale_reference_types)";
        }

        if ($limit){
            $sql .= " limit $skip,$limit ";
        }




        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileListSelectizeView());
        $debugger->data = $this->assistant->crud->retriever("profiles",$columns,$sql,$sql_data,true);

        $query_user_ids = array();
        foreach ($debugger->data as $item){
            $query_user_ids[] = $item['user_id'];
        }

        $profile_tags = (new ProfileTag($this->assistant->crud->connection))->get_multiple_tags($query_user_ids);
        foreach ($debugger->data as $index => $item){
            $designation = $item['admin_designation'];
            if ($item['user_type'] == 'doctor'){
                $designation = $item['doctor_designation'];
            }
            
            $tags = $array_instance->query_in_array($profile_tags,array(
                "user_id" => $item['user_id']
            ),true);

            $tag_names = array();
            foreach ($tags as $tag){
                $tag_names[] = $tag['tag_name'];
            }
            $debugger->data[$index]['tag'] = $item['user_type'] == 'admin' ? join(", ",$tag_names) : 'Doctor';
            $debugger->data[$index]['designation'] = $designation;
        }

        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $user_ids ? 0 : 1);

        return $debugger;
    }





    public function create($id_type_name){
        $result = false;
        $client_instance = new Client();
        $id_maker_instance = new IdMaker($this->assistant->crud->connection);
        $member_id_maker_instance = new MemberIdMaker($this->assistant->crud->connection);

        /// make user id
        $id_maker_instance->create($id_type_name,$client_instance->logged_user_row_id(),$client_instance->logged_user_device());
        $this->user_id = $id_maker_instance->generated_id;

        // make member id
        $member_id_maker_instance->create($id_type_name,$client_instance->logged_user_row_id(),$client_instance->logged_user_device());
        $this->member_id = $member_id_maker_instance->generated_id;


        return $this->assistant->crud->creator("profiles",$this->assistant->crud->prepare_insert_data($this->model,$this));
    }

    public function update(){
        $sql = "where user_id = :user_id";
        return $this->assistant->crud->modifier("profiles",$sql,array(
            "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
            "condition_data" => array(
                ":user_id" => $this->user_id
            )
        ));

    }

    function password_checker(){
        $debugger = new Debugger();
        $password = $_REQUEST['password'] ?? '';
        $reason = $_REQUEST['reason'] ?? '';
        try{
            $validation_instance = new DataValidator();
            $rules = [
                'password'                  => 'required',
                'reason'                 => 'required',
            ];

            $validation = $validation_instance->validate($rules);
            if (!$validation->status){
                $debugger->messages = $validation->messages;
            }
            else{
                $this->update_properties_with_password($this->assistant->client->logged_user_id());

                $md5_password = md5($password);
                $logged_password = $this->password;
                if ($md5_password == $logged_password){
                    $debugger->status = 1;
                }
                else{
                    $debugger->add_message("Wrong password");
                }
            }


        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }


    public function is_mobile_exist(){
        $result = false;
        $mobile = substr($this->mobile,-10);
        $sql = " where mobile like :mobile and active != :active ";

        $sql_data = array(
            ":mobile" => "%".$mobile,
            ":active" => 2,
        );

        /// editable is true mobile number will be with not self user id
        if ($this->user_id){
            $sql .= " and user_id != :user_id";
            $sql_data[":user_id"] = $this->user_id;
        }
        return $this->assistant->crud->retriever("profiles","user_id",$sql,$sql_data,false);

    }

    public function is_email_exist(){
        $sql = " where email = :email and active != :active ";

        $sql_data = array(
            ":email" => $this->email,
            ":active" => 2,
        );
        /// editable is true email will be with not self user id
        if ($this->user_id){
            $sql .= " and user_id != :user_id";
            $sql_data[":user_id"] = $this->user_id;
        }
        if (!$this->email){
            return false;
        }
        return $this->assistant->crud->retriever("profiles","user_id",$sql,$sql_data);

    }

    public function enrol_requirement($profile_type){
        $debugger = new Debugger();
        $menu_instance = new Menu();
        $page_component_instance = new PageComponent();
        $array_instance = new ArrayAction();
        $branch_instance = new Branch();
        $estimate_access_menus = $menu_instance->estimated_access_menus($profile_type);
        $debugger->data['access_menus'] = $estimate_access_menus;

        $branch_tree = array();
        $branches = $branch_instance->all_type_branches()->data;
        foreach ($branch_instance->branch_types as $branch_type){
            $filter = $array_instance->query_in_array($branches,array("type" => $branch_type['label']),true);
            if ($filter){
                $branch_tree[] = array(
                    "id" => $branch_type['label'],
                    "name" => $branch_type['name'],
                    "childes" => $filter
                );
            }
        }

        $debugger->data['access_branches'] = $branch_tree;
        $debugger->data['access_page_components'] = $page_component_instance->get_components();
        $debugger->status = 1;
        return $debugger;
    }

    public function user_info($user_id){
        $user_info = array();
        $this->update_properties($user_id);

        if ($this->type == "admin"){
            $admin_instance = new Admin($this->assistant->crud->connection);
            $admin_instance->update_properties($user_id);
            $user_info = $admin_instance->get_admin();
        }
        elseif($this->type == "system_designer"){
            $system_designer_instance = new SystemDesigner($this->assistant->crud->connection);
            $system_designer_instance->update_properties($user_id);
            $user_info = $system_designer_instance->get_system_designer();
        }
        elseif($this->type == "vendor"){
            $vendor_instance = new Vendor($this->assistant->crud->connection);
            $vendor_instance->update_properties($user_id);
            $user_info = $vendor_instance->get_vendor();
        }
        elseif($this->type == "customer"){
            $customer_instance = new Customer($this->assistant->crud->connection);
            $customer_instance->update_properties($user_id);
            $user_info = $customer_instance->get_customer();
        }
        elseif($this->type == "doctor"){
            $customer_instance = new Doctor($this->assistant->crud->connection);
            $customer_instance->update_properties($user_id);
            $user_info = $customer_instance->get_doctor();
        }



        return $user_info;
    }

    public function sale_person_by_name($name){
        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileView());
        $sql = "
        where profiles.name like :user_name and profiles.name != :delete";
        return $this->assistant->crud->retriever("profiles",$columns,$sql,array(
            ":user_name" => $name,
            ":delete" => 2
        ));

    }

    public function get_document_sale_person($user_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Profile\Model\ProfileDocumentSalePersonView());
        $sql = "
        where profiles.user_id = :user_id ";
        return $this->assistant->crud->retriever("profiles",$columns,$sql,array(
            ":user_id" => $user_id
        ));

    }

    public function user_document_check_info($user_id){
        $user_info = array();
        $id_information = new IdInformation();
        if (!$user_id){
            return $user_info;
        }
        $type_name = $id_information->id_type_name($user_id);
        if ($type_name == "admin"){
            $admin_instance = new Admin($this->assistant->crud->connection);
            $user_info = $admin_instance->get_document_check_admin($user_id);
        }
        elseif($type_name == "system_designer"){
            $system_designer_instance = new SystemDesigner($this->assistant->crud->connection);
            $user_info = $system_designer_instance->get_document_check_system_designer($user_id);
        }

        return $user_info;
    }
    public function user_document_creator_info($user_id){
        $user_info = array();
        if (!$user_id){
            return $user_info;
        }
        $id_information = new IdInformation();
        $type_name = $id_information->id_type_name($user_id);
        if ($type_name == "admin"){
            $admin_instance = new Admin($this->assistant->crud->connection);
            $user_info = $admin_instance->get_document_creator_admin($user_id);
        }
        elseif($type_name == "system_designer"){
            $system_designer_instance = new SystemDesigner($this->assistant->crud->connection);
            $user_info = $system_designer_instance->get_document_creator_system_designer($user_id);
        }

        return $user_info;
    }

    public function active_status_update($active,$user_id){
        return $this->assistant->crud->modifier("profiles","active = :active where user_id = :user_id",array(
            ":active" => $active,
            ":user_id" => $user_id,
        ));

    }




}
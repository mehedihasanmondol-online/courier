<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/8/2021
 * Time: 11:30 AM
 */

class Branch
{
    public $model;
    public $assistant;

    use \App\Branch\Model\BranchTrait;

    public $incharge_person_id = "";
    public $branch_types = array(
        array(
            "label" => "delivery_center",
            "name" => "Delivery center",
        ),
        array(
            "label" => "office",
            "name" => "Office",
        ),
        array(
            "label" => "showroom",
            "name" => "Showroom",
        ),
        array(
            "label" => "factory",
            "name" => "Factory",
        ),
        array(
            "label" => "warehouse",
            "name" => "Warehouse",
        ),

    );
    public function __construct($connection = null)
    {

        $this->model = new App\Branch\Model\Branch();
        $this->assistant = new CommonAssistant($connection);

    }

    public function update_properties($branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchView());
        $sql = "left join profiles as incharge_person_profile on incharge_person_profile.user_id = branches.incharge_person  
        where branches.branch_id = :branch_id";
        $data = array(
            ":branch_id" => $branch_id,
        );

        $result = $this->assistant->crud->retriever("branches",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if (!$result){
            $this->time = $this->assistant->time->current_time_stamp();
        }
        else{
            $this->banner_switch = intval($this->banner_switch);
        }

        return true;

    }

    public function update_properties_by_member_id($member_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchView());
        $sql = "left join profiles as incharge_person_profile on incharge_person_profile.user_id = branches.incharge_person  
        where branches.member_id = :member_id";
        $data = array(
            ":member_id" => $member_id,
        );

        $result = $this->assistant->crud->retriever("branches",$columns,$sql,$data);
        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        if ($result){
            $this->banner_switch = intval($this->banner_switch);
        }

        return true;

    }


    public function get_branch(){
        return $this->assistant->crud->object_vars_by_model(new App\Branch\Model\BranchView(),$this);
    }

    public function branch_document_data($branch_id){
        $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchDocumentView());
        $sql = "
        where branches.branch_id = :branch_id ";
        return $this->assistant->crud->retriever("branches",$columns,$sql,array(
            ":branch_id" => $branch_id
        ));

    }

    function branches($type="branch"){
        $debugger_instance = new Debugger();
        $client_instance = $this->assistant->client;

        try{
            $sql = "left join profiles as incharge_person_profile on incharge_person_profile.user_id = branches.incharge_person 
                 where branches.active != :active";
            $sql_data = array(
                ":active" => 2,
                ":type" => $type
            );

            $logged_user_type = $client_instance->logged_user_type();

            if ($logged_user_type and $logged_user_type == "admin"){
                $access_instance = new Access($this->assistant->crud->connection);
                $user_id = $client_instance->logged_user_id();

                $permission_branches = $access_instance->get_accesses($user_id,"permission_branch","admin");
                $branch_ids = array();
                foreach ($permission_branches as $branch){
                    $branch_ids[] = $branch['value'];
                }
                $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
                $sql .= " and branches.branch_id in($join_branch_ids) ";
            }
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_branch_types_property();
            $branch_types = array();
            foreach ($setting_instance->branch_types as $key => $value){
                if ($value){
                    $branch_types[] = $key;
                }
            }

            if($branch_types){
                $join_branch_types = $this->assistant->crud->sql_in_maker($branch_types);
                $sql .= " and branches.type in($join_branch_types)";
            }

            $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchListView());
            $branches = $this->assistant->crud->retriever("branches",$columns,$sql,$sql_data,true);

            $debugger_instance->data = $branches;
            $debugger_instance->status = 1;
        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }
        return $debugger_instance;


    }

    function all_type_branches(){
        $debugger_instance = new Debugger();
        $client_instance = $this->assistant->client;

        try{
            $sql = " where branches.active != :active";
            $sql_data = array(
                ":active" => 2,
            );

            $logged_user_type = $client_instance->logged_user_type();


            if ($logged_user_type and $logged_user_type == "admin"){
                $access_instance = new Access($this->assistant->crud->connection);
                $user_id = $client_instance->logged_user_id();

                $permission_branches = $access_instance->get_accesses($user_id,"permission_branch","admin");
                $branch_ids = array();
                foreach ($permission_branches as $branch){
                    $branch_ids[] = $branch['value'];
                }
                $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
                $sql .= " and branches.branch_id in($join_branch_ids) ";
            }
            $setting_instance = new Setting($this->assistant->crud->connection);
            $setting_instance->update_branch_types_property();
            $branch_types = array();
            foreach ($setting_instance->branch_types as $key => $value){
                if ($value){
                    $branch_types[] = $key;
                }
            }

            if($branch_types){
                $join_branch_types = $this->assistant->crud->sql_in_maker($branch_types);
                $sql .= " and branches.type in($join_branch_types)";
            }
            $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchListView());
            $branches = $this->assistant->crud->retriever("branches",$columns,$sql,$sql_data,true);

            $debugger_instance->data = $branches;
            $debugger_instance->status = 1;
        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }
        return $debugger_instance;


    }

    public function get_branches($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();

        $search_keyword = $requirement['search_keyword'] ?? '';
        $type = $requirement['type'] ?? '';
        $branch_ids = $requirement['branch_ids'] ?? '';
        if (gettype($branch_ids) != 'array'){
            $branch_ids = explode(",",$branch_ids);
        }

        $branch_ids = $array_instance->remove_empty_elements($branch_ids);

        $columns = $this->assistant->crud->columns_by_model(new App\Branch\Model\BranchListView());
        $sql = " where  branches.active != :delete ";
        $data = array(
            ":delete" => 2,
        );

        if ($type){
            $sql .= " and branches.type = :type ";
            $data[':type'] = $type;
        }

        if ($search_keyword){
            $sql .= " and (branches.name like :name) ";
            $data[':name'] = "%".$search_keyword."%";
        }

        if ($branch_ids){
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and branches.branch_id in($join_branch_ids) ";
        }

        $logged_user_type = $this->assistant->client->logged_user_type();

        if ($logged_user_type and $logged_user_type == "admin"){
            $access_instance = new Access($this->assistant->crud->connection);
            $user_id = $this->assistant->client->logged_user_id();

            $permission_branches = $access_instance->get_accesses($user_id,"permission_branch","admin");
            $branch_ids = array();
            foreach ($permission_branches as $branch){
                $branch_ids[] = $branch['value'];
            }
            $join_branch_ids = $this->assistant->crud->sql_in_maker($branch_ids);
            $sql .= " and branches.branch_id in($join_branch_ids) ";
        }

        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_branch_types_property();
        $branch_types = array();
        foreach ($setting_instance->branch_types as $key => $value){
            if ($value){
                $branch_types[] = $key;
            }
        }

        if($branch_types){
            $join_branch_types = $this->assistant->crud->sql_in_maker($branch_types);
            $sql .= " and branches.type in($join_branch_types)";
        }


        if ($limit){
            $sql .= " limit $skip,$limit ";
        }
        $debugger->data = $this->assistant->crud->retriever("branches",$columns,$sql,$data,true);
        $debugger->status = 1;

        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", $branch_ids ? 0 : 1);
        return $debugger;

    }

    public function is_name_exist(){
        $sql = " where name = :name and active != :active ";

        $sql_data = array(
            ":name" => $this->name,
            ":active" => 2,
        );
        /// editable is true name will be with not self user id
        if ($this->branch_id){
            $sql .= " and branch_id != :branch_id";
            $sql_data[":branch_id"] = $this->branch_id;
        }
        return $this->assistant->crud->retriever("branches","branch_id",$sql,$sql_data);

    }

    public function save_activity($action){
        $activity_instance = new Activity($this->assistant->crud->connection);
        $description = $this->name." ".(new StringAction())->readable_text($this->type)." ".$action."ed. #".$this->member_id;
        $activity_instance->user_id = $this->assistant->client->logged_user_id();
        $activity_instance->affected_id = $this->branch_id;
        $activity_instance->description = $description;
        $activity_instance->table_name = "branches";
        $activity_instance->device = $this->assistant->client->logged_user_device();
        $activity_instance->time = $this->assistant->time->current_time_stamp();
        $activity_instance->link = "branch/".$this->type."/".$this->member_id;
        $activity_instance->create();
    }
    public function save_access_if_admin(){
        if ($this->assistant->client->logged_user_type() == "admin"){
            $access_instance = new Access($this->assistant->crud->connection);
            $access_instance->user_id = $this->assistant->client->logged_user_id();
            $access_instance->type = "permission_branch";
            $access_instance->type_option = "admin";
            $access_instance->active = 1;
            $access_instance->value = $this->branch_id;
            $access_instance->add();
        }
        return true;
    }



    public function add($type){
        $debugger_instance = new Debugger();
        try{
            $this->type = $type;
            //প্রথমে  validation করতে হবে। step 1
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }
            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// নাম duplicate  কিনা চেক করে নিতে হবে। // step 3
            $name_exist = $this->is_name_exist();
            if ($name_exist){
                $debugger_instance->add_message("Name already used");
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
                $id_maker_instance = new IdMaker($this->assistant->crud->connection);
                $member_id_maker_instance = new MemberIdMaker($this->assistant->crud->connection);

                /// make branch id
                $id_maker_instance->create($this->type,$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device());
                $this->branch_id = $id_maker_instance->generated_id;

                // make member id
                $member_id_maker_instance->create($this->type,$this->assistant->client->logged_user_row_id(),$this->assistant->client->logged_user_device());
                $this->member_id = $member_id_maker_instance->generated_id;


                //save branch
                $this->assistant->crud->creator("branches",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $this->save_access_if_admin();
                //save activity
                $this->save_activity("add");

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
            $validation_result = $this->form_data_validation();
            if (!$validation_result->status){
                $debugger_instance->merge_issues_from_other($validation_result);
                return $debugger_instance;
            }

            // যেহেতু edit request তাই Form data এর মধ্যে branch_id field আছে
            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['branch_id'] ?? $this->branch_id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// নাম duplicate  কিনা চেক করে নিতে হবে। // step 3
            $name_exist = $this->is_name_exist();
            if ($name_exist){
                $debugger_instance->add_message("Name already used");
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

                //update branch
                $sql = "where branch_id = :branch_id ";
                $this->assistant->crud->modifier("branches",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":branch_id" => $this->branch_id
                    )
                ));

                //save activity
                $this->save_activity("edit");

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
        if ($this->branch_id){
            $default_image_switch = 0;
        }

        //upload logo image
        $upload_logo_image = $file_instance->image_uploader("logo",$this->type."logo",$default_image_switch ? 'logo' : '');
        if ($upload_logo_image->status){
            $upload_data = $upload_logo_image->data;
            $this->logo = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_logo_image);
        }

        //upload banner image
        $upload_banner_image = $file_instance->image_uploader("banner",$this->type."banner",$default_image_switch ? 'long_banner' : '');
        if ($upload_banner_image->status){
            $upload_data = $upload_banner_image->data;
            $this->banner = $upload_data['file_path'];
        }
        else{
            $debugger->merge_issues_from_other($upload_banner_image);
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
            'address'           => 'required',
//            'incharge_person'           => 'required',
        ];
        $rules = array_merge($rules,$update_rules);

        $validation = $validation_instance->validate($rules,array(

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

        $this->active = 0;
        $this->banner_switch = 0;
        $this->active = $_REQUEST['active'] ?? $this->active;
        $this->banner_switch = $_REQUEST['banner_switch'] ?? $this->banner_switch;
        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->address = $_REQUEST['address'] ?? $this->address;
        $this->incharge_person = $_REQUEST['incharge_person'] ?? $this->incharge_person;
        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }
    public function delete($branch_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($branch_id){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assistant->crud->modifier("branches","where branch_id = :branch_id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":branch_id" => $branch_id
                    )
                ));
                $this->save_activity("delete");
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
    public function activate_branch($branch_id){
        $debugger = new Debugger();
        if (!$branch_id){
            $debugger->add_message("Unknown ");
        }
        else{
            $this->update_properties($branch_id);
            if (!$this->branch_id){
                $debugger->add_message("Not found");
            }
            elseif($this->active == 2){
                $debugger->add_message("Deleted");
            }
            else{
                try{
                    $last_update_instance = new LastUpdate($this->assistant->crud->connection);
                    $last_update_instance->update_properties("activate_branch","",$this->assistant->client->logged_user_id(),$this->assistant->client->logged_user_device());

                    $last_update_instance->value = $branch_id;
                    $last_update_instance->assign();
                    if (!$debugger->issue_found()){
                        $app_requirement = new AppRenderRequirement($this->assistant->crud->connection);
                        $app_requirement->update_properties();
                        $debugger->add_property("basic_info",$app_requirement->get_requirement());
                        $debugger->status = 1;
                        $debugger->add_message("Activated");
                    }
                }catch (Exception $exception){
                    $debugger->add_error($exception->getMessage());
                }

            }
        }

        return $debugger;
    }

}
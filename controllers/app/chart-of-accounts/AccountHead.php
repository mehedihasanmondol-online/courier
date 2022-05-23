<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/20/2021
 * Time: 8:39 AM
 */

class AccountHead
{
    public $model;
    public $assistant;

    use \App\AccountHead\Model\AccountHeadTrait;
    public $auto_map = false;

    public function __construct($connection=null)
    {
        $this->model = new App\AccountHead\Model\AccountHead();
        $this->assistant = new CommonAssistant($connection);
    }

    public function update_properties($id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadView());
        $sql = "
        where accounts_heads.id = :id ";
        $result = $this->assistant->crud->retriever("accounts_heads",$columns,$sql,array(
            ":id" => $id
        ));

        foreach ($result as $key => $value){
            $this->$key = $value;
        }

        return true;
    }
    public function get_accounts_head(){
        return $this->assistant->crud->object_vars_by_model(new App\AccountHead\Model\AccountHeadView(),$this);
    }

    public function accounts_types_data($business_type_id){
        $sql = " left join secondary_accounts as parent on parent.id = accounts_heads.secondary_account_id and parent.active = :parent_active 
                left join primary_accounts as grand_parent on grand_parent.id = parent.primary_account_id and grand_parent.active = :grand_parent_active 
                where accounts_heads.business_type_id = :business_type_id and accounts_heads.active = :active  having parent_exist > 0 and grand_parent_exist > 0 
                ";
        $sql_data = array(
            ":parent_active" => 1,
            ":grand_parent_active" => 1,
            ":active" => 1,
            ":business_type_id" => $business_type_id,
        );
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountTypesView());
        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$sql_data,true);
    }

    public function get_accounts_parent_names($account_ids,$business_type_id){
        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $sql = " left join secondary_accounts as parent on parent.id = accounts_heads.secondary_account_id and parent.active = :parent_active 
                left join primary_accounts as grand_parent on grand_parent.id = parent.primary_account_id and grand_parent.active = :grand_parent_active 
                where accounts_heads.business_type_id = :business_type_id and accounts_heads.active = :active and accounts_heads.id in($join_account_ids)  
                having parent_exist > 0 and grand_parent_exist > 0 
                ";
        $sql_data = array(
            ":parent_active" => 1,
            ":grand_parent_active" => 1,
            ":active" => 1,
            ":business_type_id" => $business_type_id,
        );
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountTypesView());
        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$sql_data,true);
    }





    public function get_selected_accounts_heads($account_ids){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadListView());
        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $sql = " 
         where  accounts_heads.active != :delete and accounts_heads.id in($join_account_ids) ";
        $data = array(
            ":delete" => 2,
        );

        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);


    }
    public function get_secondary_accounts_heads($secondary_account_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadView());
        $sql = " 
         where secondary_account_id = :secondary_account_id ";
        $data = array(
            ":secondary_account_id" => $secondary_account_id,
        );

        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);


    }


    public function get_selected_accounts_heads_with_parent_info($account_ids){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadListWithParentView());
        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $sql = " left join secondary_accounts as parent on parent.id = accounts_heads.secondary_account_id  
                left join primary_accounts as grand_parent on grand_parent.id = parent.primary_account_id  
               
         where  accounts_heads.id in($join_account_ids) ";
        $data = array(
        );

        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);

    }

    public function get_simple_account_heads($business_type_id){
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadView());

        $sql = " 
         where  accounts_heads.business_type_id = :business_type_id ";
        $data = array(
            ":business_type_id" => $business_type_id
        );

        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);

    }




    public function estimate_account_heads_in_element_match($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $array_instance = new ArrayAction();
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $document_type_option = $requirement['type'] ?? '';

        $document_element_id = 0;
        $document_type_option_id = 0;
        $account_ids = array();

        $mask_list = (new AccountsReportTemplate())->get_accounts_mask_list("voucher_accounts",$document_type_option);
        $account_ids = array();
        foreach ($mask_list as $item){
            if ($item['accounts_ids'] and $item['mask'] == $document_type_option){
                $account_ids = array_merge($account_ids,explode(",",$item['accounts_ids']));
            }

        }


        $search_keyword = $requirement['search_keyword'] ?? '';

        $search_keyword = trim($search_keyword);

        $join_account_ids = $this->assistant->crud->sql_in_maker($account_ids);
        $sql = " left join secondary_accounts on secondary_accounts.id = accounts_heads.secondary_account_id 
        left join primary_accounts on primary_accounts.id = secondary_accounts.primary_account_id 
         where accounts_heads.active = :active and accounts_heads.secondary_account_id in($join_account_ids) and 
        (
            accounts_heads.name like :name_keyword
        ) 
        ";


        $sql_data = array(
            ":active" => 1,
            ":name_keyword" => "%".$search_keyword."%",
        );

        $sql .= " limit $skip,$limit ";

        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadReceiptSourceView());
        $debugger->data = $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$sql_data,true);

        $user_base_mask_list = (new AccountsReportTemplate())->get_accounts_mask_list("voucher_user_accounts");
        $other_base_mask_list = (new AccountsReportTemplate())->get_accounts_mask_list("voucher_other_accounts");

        $user_base_account_ids = array();
        foreach ($user_base_mask_list as $item){
            $user_base_account_ids = array_merge($user_base_account_ids,explode(",",$item['accounts_ids']));
        }
        
        $other_base_account_ids = array();
        foreach ($other_base_mask_list as $item){
            $other_base_account_ids = array_merge($other_base_account_ids,explode(",",$item['accounts_ids']));
        }
        


        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['type'] = $document_type_option;
        }
        $debugger->status = 1;
        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", 1);

        return $debugger;
    }

    public function get_accounts_heads($secondary_account_id){
        $debugger = new Debugger();
        $branch_id = $this->assistant->client->logged_branch_id();
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadListNormalMapView());
        $sql = " left join document_elements_in_accounts as document_element on document_element.accounts_id = accounts_heads.id and 
        accounts_heads.business_type_id = document_element.business_type_id 
        left join secondary_accounts on secondary_accounts.id = accounts_heads.secondary_account_id 
        left join document_elements_in_accounts as group_element on group_element.accounts_id = secondary_accounts.id 
        left join branch_bank_cashes on branch_bank_cashes.bank_id = accounts_heads.id and branch_bank_cashes.branch_id = '$branch_id' 
        left join accounts on accounts.account_id = accounts_heads.id 
         where  accounts_heads.active != :delete and accounts_heads.secondary_account_id = :secondary_account_id group by accounts_heads.id ";
        $data = array(
            ":delete" => 2,
            ":secondary_account_id" => $secondary_account_id,
        );

        $result = $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);

        /// is this account bank cash or not
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($setting_instance->business_type_id);
        $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

        foreach ($result as $index => $item){
            $result[$index]['bank_cash_account'] = $item['secondary_account_id'] == $bank_cash_account ? 1 : 0;
            $result[$index]['last_transaction'] = $item['last_transaction'] ? $this->assistant->time->text_date_time("",$item['last_transaction']) : '';
        }

        $debugger->status = 1;
        $debugger->data = $result;
        return $debugger;

    }

    public function get_accounts_heads_with_document_element_assign($secondary_account_id,$document_type_option_id){
        $debugger = new Debugger();

        $branch_id = $this->assistant->client->logged_branch_id();
        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadListMapView());
        $sql = " left join document_elements_in_accounts as document_element on document_element.accounts_id = accounts_heads.id and 
        document_element.document_type_option_id  = '$document_type_option_id'  and 
        accounts_heads.business_type_id = document_element.business_type_id 
        left join secondary_accounts on secondary_accounts.id = accounts_heads.secondary_account_id 
        left join document_elements_in_accounts as group_element on group_element.accounts_id = secondary_accounts.id and group_element.document_type_option_id = '$document_type_option_id'  and 
            accounts_heads.business_type_id = group_element.business_type_id 
        
        left join branch_bank_cashes on branch_bank_cashes.bank_id = accounts_heads.id and branch_bank_cashes.branch_id = '$branch_id' 
         where  accounts_heads.active != :delete and accounts_heads.secondary_account_id = :secondary_account_id ";
        $data = array(
            ":delete" => 2,
            ":secondary_account_id" => $secondary_account_id,
        );

        $assign_sql = $sql . " group by accounts_heads.id ";
        $assign_data = $this->assistant->crud->retriever("accounts_heads",$columns,$assign_sql,$data,true);

        $element_sql = $sql . " having document_element_assign > 0";
        $elements_data = $this->assistant->crud->retriever("accounts_heads",$columns,$element_sql,$data,true);

        //প্রতেকটা account id এর সাথে কতটা element map করা আছে তা এই result এ দিতে হবে।
        $business_type_id = 0;
        if ($assign_data){
            $business_type_id = $assign_data[0]['business_type_id'];
        }


        /// what type elements stock / financial
        $_REQUEST['business_type_id'] = $business_type_id;

        $document_elements = (new DocumentType())->document_elements_by_id($document_type_option_id);
        $array_instance = new ArrayAction();
        foreach ($assign_data as $index => $item){
            $elements = $array_instance->query_in_array($elements_data,array(
                "id" => $item['id']
            ),true);
            foreach ($elements as $e_index => $element){
                $element_info = $array_instance->query_in_array($document_elements,array(
                    "id" => $element['document_element_id']
                ));
                $elements[$e_index]['document_element_name'] = $element_info ? $element_info['name'] : '';
            }
            $assign_data[$index]['elements'] = $elements;

        }

        /// is this account bank cash or not
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($setting_instance->business_type_id);
        $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

        foreach ($assign_data as $index => $item){
            $assign_data[$index]['bank_cash_account'] = $item['secondary_account_id'] == $bank_cash_account ? 1 : 0;
        }

        $debugger->status = 1;
        $debugger->data = $assign_data;

        return $debugger;

    }

    public function auto_map_assign(){
        $account_head_map_instance = new AccountHeadMap($this->assistant->crud->connection);
        $document_element_in_instance = new DocumentElementsInAccounts($this->assistant->crud->connection);


        $default_map_instance = new AccountsDefaultMap($this->assistant->crud->connection);
        $default_maps = $default_map_instance->get_default_maps($this->secondary_account_id,$this->business_type_id);

        /* সময় সল্পতার কারনে এখানে realy যেটা হত তা করা সম্ভব হলনা। তবে এই solution টাও একবারে perfect result দিবে।
         যেহেতু default map account id দিয়ে করা আছে এবং account head map account_id,element_id দিয়ে আছে । তাই শুধু account id
         দিয়ে query করলে element সহ rows আসবে।
         সারমর্ম হল : যেখানে একটা row আসতো সেখানে একের অধিক row আসবে।
        */

        $account_ids = array();
        $document_type_option_ids = array();
        foreach ($default_maps as $map){
            $account_ids[] = $map['account_id'];
            $document_type_option_ids[] = $map['document_type_option_id'];
        }

        $account_ids = array_unique($account_ids);
        $document_type_option_ids = array_unique($document_type_option_ids);
        $account_head_maps = (new AccountHeadMap($this->assistant->crud->connection))->get_accounts_head_maps($account_ids,$document_type_option_ids)->data;

        if (!$default_maps){
            throw new Exception("Default map not found");
        }



        foreach ($account_head_maps as $map){
            $account_head_map_instance->business_type_id = $map['business_type_id'];
            $account_head_map_instance->document_type_option_id = $map['document_type_option_id'];
            $account_head_map_instance->account_id = $this->id;
            $account_head_map_instance->transaction_type = $map['transaction_type'];
            $account_head_map_instance->transaction_method = $map['transaction_method'];
            $account_head_map_instance->adjustment_account_id = $map['adjustment_account_id'];
            $account_head_map_instance->document_element_id = $map['document_element_id'];
            $account_head_map_instance->adjustment_transaction_type = $map['adjustment_transaction_type'];
            $account_head_map_instance->create();

            /// document element in account assign for map option open of settings
            $document_element_in_instance->business_type_id = $map['business_type_id'];
            $document_element_in_instance->document_type_option_id = $map['document_type_option_id'];
            $document_element_in_instance->accounts_id = $this->id;
            $document_element_in_instance->document_element_id = $map['document_element_id'];
            $document_element_in_instance->generated_by = 'auto';
            $document_element_in_instance->create();

        }


        return true;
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

            /// Name duplicate  কিনা চেক করে নিতে হবে। // step 3
            if ($this->is_name_exist()){
                $debugger_instance->add_message("Name already used");
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //save accounts head
                $this->assistant->crud->creator("accounts_heads",$this->assistant->crud->prepare_insert_data($this->model,$this));

                $this->id = $this->assistant->crud->last_insert_id();
                $debugger_instance->add_property("id",$this->id);
//                if ($this->auto_map){
//                    $this->auto_map_assign();
//                }

                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_accounts_head();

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

            // যেহেতু edit request তাই Form data এর মধ্যে id field আছে
            // Default value দিয়ে দিলাম
            $this->update_properties($_REQUEST['id'] ?? $this->id);

            /// এরপর ফর্ম এর ডাটা কালেক্ট করে নিতে হবে। step 2
            $this->form_data_collection();

            /// Name duplicate  কিনা চেক করে নিতে হবে। // step 3

            if ($this->is_name_exist()){
                $debugger_instance->add_message("Name already used");
            }

            if ($debugger_instance->issue_found()){
                return $debugger_instance;
            }

            new MysqlTransaction(function ($transaction) use(&$debugger_instance){
                $this->assistant->crud->connection = $transaction->connection;

                //update business category
                $sql = "where id = :id ";
                $this->assistant->crud->modifier("accounts_heads",$sql,array(
                    "updates" => $this->assistant->crud->prepare_insert_data($this->model,$this),
                    "condition_data" => array(
                        ":id" => $this->id
                    )
                ));

                $debugger_instance->add_property("id",$this->id);
                if (!$debugger_instance->issue_found()){

                    $debugger_instance->data = $this->get_accounts_head();

                    $debugger_instance->status = 1;
                    $transaction->status = 1;

                    $debugger_instance->add_message("Updated");
                }

            },function ($transaction) use(&$debugger_instance){/// on error call back
                $debugger_instance->add_error($transaction->error);
            },$this->assistant->crud->connection);


        }catch (Exception $exception){
            $debugger_instance->add_error($exception->getMessage());
        }

        return $debugger_instance;
    }


    public function is_name_exist(){
        $sql = " where name = :name and secondary_account_id = :secondary_account_id and active != :active ";

        $sql_data = array(
            ":name" => $this->name,
            ":secondary_account_id" => $this->secondary_account_id,
            ":active" => 2,
        );

        /// editable is true name will be with not self id
        if ($this->id){
            $sql .= " and id != :id";
            $sql_data[":id"] = $this->id;
        }
        return $this->assistant->crud->retriever("accounts_heads","id",$sql,$sql_data);

    }

    public function form_data_validation(){
        $debugger_instance = new Debugger();
        $validation_instance = new DataValidator();
        $rules = [
            'name' => 'required',
            'business_type_id' => 'required',
            'secondary_account_id' => 'required',
        ];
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

        $this->name = $_REQUEST['name'] ?? $this->name;
        $this->id = $_REQUEST['id'] ?? $this->id;
        $this->description = $_REQUEST['comment'] ?? $this->description;
        $this->business_type_id = $_REQUEST['business_type_id'] ?? $this->business_type_id;
        $this->secondary_account_id = $_REQUEST['secondary_account_id'] ?? $this->secondary_account_id;
        $this->bank_type = $_REQUEST['bank_type'] ?? $this->bank_type;
        $this->auto_map = $_REQUEST['auto_map'] ?? $this->auto_map;
        $this->active = 1;
        $this->time = $this->assistant->time->current_time_stamp();

        return true;
    }



    public function delete($id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($id,&$debugger){
                $this->assistant->crud->connection = $transaction->connection;

                $this->update_properties($id);
                $debugger->add_property('description',$this->name);

                $this->assistant->crud->modifier("accounts_heads","where id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $id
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

    public function delete_by_secondary_account($secondary_account_id){
        $debugger = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use($secondary_account_id){
                $this->assistant->crud->connection = $transaction->connection;

                $this->assistant->crud->modifier("accounts_heads","where secondary_account_id = :id",array(
                    "updates" => array(
                        "active" => 2
                    ),
                    "condition_data" => array(
                        ":id" => $secondary_account_id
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


    public function bank_type_heads($branch_id="",$with_assign=true){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($setting_instance->business_type_id);


        $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

        $branch_id = $branch_id ? $branch_id : $this->assistant->client->logged_branch_id();

        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadBankCashView());
        $sql = " left join branch_bank_cashes on branch_bank_cashes.bank_id = accounts_heads.id and branch_bank_cashes.branch_id = '$branch_id' 
          where  accounts_heads.active != :delete  and 
          accounts_heads.secondary_account_id = :secondary_account_id 
        ";
        $data = array(
            ":delete" => 2,
            ":secondary_account_id" => $bank_cash_account,
        );

        if ($with_assign){
            $sql .= ' and branch_bank_cashes.active = :active ';
            $data[':active'] = 1;
        }


        $sql .= ' group by accounts_heads.id  ';

        return $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data,true);
    }

    public function bank_type_head($bank_id = 0, $branch_id=""){
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($setting_instance->business_type_id);
        $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);

        $branch_id = $branch_id ? $branch_id : $this->assistant->client->logged_branch_id();

        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadBankCashBalanceView());
        $sql = " left join branch_bank_cashes on branch_bank_cashes.bank_id = accounts_heads.id and branch_bank_cashes.branch_id = '$branch_id' 
          
          left join accounts_last_updates as bank_update on bank_update.service_id = '' and 
        bank_update.account_id = accounts_heads.id and bank_update.branch_id = '' and 
        bank_update.additional_service_id = '' and bank_update.connector_id = '' and bank_update.user_id = ''   
            
          where  accounts_heads.active != :delete and accounts_heads.id = :account_id and 
          accounts_heads.secondary_account_id = :secondary_account_id  group by accounts_heads.id 
        ";

        $data = array(
            ":delete" => 2,
            ":secondary_account_id" => $bank_cash_account,
            ":account_id" => $bank_id,

        );

        $result = $this->assistant->crud->retriever("accounts_heads",$columns,$sql,$data);
        $result['balance'] = $this->assistant->number->amount($result['balance'] ?? 0 );
        return $result;
    }


    public function data_table_format_bank_cash_list($requirement=array()){
        $debugger = new Debugger();
        $setting_instance = new Setting($this->assistant->crud->connection);
        $setting_instance->update_property();
        $accounts_mask_instance = new AccountsMask($this->assistant->crud->connection);
        $get_mask_list = $accounts_mask_instance->get_accounts_mask_list($setting_instance->business_type_id);
        $bank_cash_account = $accounts_mask_instance->get_mask_account_id("bank_cash",$get_mask_list);


        $data_table = new DataTable("accounts_heads");
        try{
            $data_table->column_update("balance","bank_update.cash_equivalent_balance");
            $data_table->sql_generate();

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }
        $branch_id = $this->assistant->client->logged_branch_id();

        $columns = $this->assistant->crud->columns_by_model(new App\AccountHead\Model\AccountHeadBankCashDataTableView());
        $sql = " left join secondary_accounts on secondary_accounts.id = accounts_heads.secondary_account_id 
        
        left join accounts_last_updates as bank_update on bank_update.service_id = '' and 
        bank_update.account_id = accounts_heads.id and bank_update.branch_id = '' and 
        bank_update.additional_service_id = '' and bank_update.connector_id = '' and bank_update.user_id = ''   
            
         left join branch_bank_cashes on branch_bank_cashes.bank_id = accounts_heads.id and branch_bank_cashes.branch_id = '$branch_id' 
          
          where  accounts_heads.active != :delete and secondary_accounts.active != :secondary_delete and 
          accounts_heads.secondary_account_id = :secondary_account_id  and branch_bank_cashes.active = :branch_active  
          
          and $data_table->like_sql group by accounts_heads.id 
         $data_table->order_sql
         ";
        $data = array(
            ":delete" => 2,
            ":branch_active" => 1,
            ":secondary_delete" => 2,
            ":secondary_account_id" => $bank_cash_account,
        );

        $data = array_merge($data,$data_table->sql_bind_data);
        $debugger->data = $data_table->get_formatted_data($sql,$data,$columns);
        foreach ($debugger->data['data'] as $index => $item){
            $debugger->data['data'][$index]['balance'] = $this->assistant->number->amount($item['balance'],2);
        }
        $debugger->status = 1;
        return $debugger;

    }

}
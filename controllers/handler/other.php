<?php
    use MatthiasMullie\Minify;
    use Rah\Danpu\Dump;
    use Rah\Danpu\Export;
    use Ifsnop\Mysqldump as IMysqldump;

    class other extends accounts_other {
        public $common;
        public $validator;
        public $retriever;
        public $connection;
        function __construct($connection_object=null)
        {
            $con = new common($connection_object);
            $this->validator = new data_validator($connection_object);
            $this->retriever = new retrieve($connection_object);
            $this->common = $con;
            $this->connection = $con->connection;
        }


        function install(){
            $db_host = $db_name = $db_user_name = $db_password = null;
            extract($_REQUEST);
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($db_host) and isset($db_name) and isset($db_user_name) and isset($db_password)){

                if (empty($db_host)){
                    $return_object['messages'][] = "Host name empty!";
                }
                if (empty($db_name)){
                    $return_object['messages'][] = "Database name empty!";
                }
                if (empty($db_user_name)){
                    $return_object['messages'][] = "Database user name empty!";
                }

            }
            else{
                $return_object['errors'][] = "Data not defined";
            }
            // Check any error for next execution
            if (count($return_object['errors']) or count($return_object['messages'])){
                return $return_object;
            }

            $config_file = "/controllers/installer/db-config.php";
            $new_data = "";
            $open_file = fopen($config_file,'r+');
            while (!feof($open_file)){
                $line = fgets($open_file);
                $explode = explode('=',$line);
                $variable = trim($explode[0]);
                if ($variable == '$db_host'){
                    $new_data .= "\t".'$db_host = "'.$db_host.'";'."\n";
                }
                elseif($variable == '$db_name'){
                    $new_data .= "\t".'$db_name = "'.$db_name.'";'."\n";
                }
                elseif($variable == '$db_user_name'){
                    $new_data .= "\t".'$db_user_name = "'.$db_user_name.'";'."\n";
                }
                elseif($variable == '$db_password'){
                    $new_data .= "\t".'$db_password = "'.$db_password.'";'."\n";
                }
                else{
                    $new_data .= $line;
                }
            }
            $new_data .= "";
            file_put_contents($config_file,$new_data);
            $return_object['status'] = 1;
            return $return_object;
        }
        function compress(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $css_source_list = array(
                PROJECT_ROOT."static/app/bower_components/uikit/css/uikit.almost-flat.min.css",
                PROJECT_ROOT."static/app/assets/skins/dropify/css/dropify.css",
                PROJECT_ROOT."static/app/assets/css/main.css",
                PROJECT_ROOT."static/app/assets/css/themes/themes_combined.min.css",
                PROJECT_ROOT."static/app/assets/css/login_page.min.css",
                PROJECT_ROOT."static/app/assets/css/print.css",
                PROJECT_ROOT."static/app/assets/css/style.css"
            );
            $js_source_list = array(
                PROJECT_ROOT."static/app/assets/js/angular.min.js",
                PROJECT_ROOT."static/app/assets/js/angular-route.min.js",
                PROJECT_ROOT."static/app/assets/js/angular-sanitize.min.js",
                PROJECT_ROOT."static/app/assets/js/common.min.js",
                PROJECT_ROOT."static/app/assets/js/uikit_custom.js",
                PROJECT_ROOT."static/app/assets/js/altair_admin_common.js",
                PROJECT_ROOT."static/app/assets/js/custom/uikit_fileinput.min.js",
                PROJECT_ROOT."static/app/bower_components/dropify/dist/js/dropify.min.js",
                PROJECT_ROOT."static/app/bower_components/jquery-ui/jquery-ui.min.js",

                PROJECT_ROOT."static/app/bower_components/handlebars/handlebars.min.js",
                PROJECT_ROOT."static/app/assets/js/custom/handlebars_helpers.min.js",
                PROJECT_ROOT."static/app/assets/js/functions.js",
                PROJECT_ROOT."static/app/assets/js/custom.js",
                PROJECT_ROOT."static/app/assets/js/app.js",
            );
            // Css compress
            // Start with first css element
            $css_minifier = new Minify\CSS($css_source_list[0]);
            // delete first css element in css list
            unset($css_source_list[0]);
            foreach ($css_source_list as $item){
                $css_minifier->add($item);
            }
            $css_save_path = PROJECT_ROOT."static/app/assets/css/compress.min.css";
            $status = $css_minifier->minify($css_save_path);
            if ($status){
                $return_object['messages'][] = "Css compress done";
            }
            else{
                $return_object['errors'][] = "Css compress error";
            }

            // Js compress
            // Start with first js element
            $js_minifier = new Minify\JS($js_source_list[0]);
            // delete first js element in js list
            unset($js_source_list[0]);
            foreach ($js_source_list as $item){
                $js_minifier->add($item);
            }
            $js_save_path = PROJECT_ROOT."static/app/assets/js/compress.min.js";
            $status = $js_minifier->minify($js_save_path);
            if ($status){
                $return_object['messages'][] = "Js compress done";
            }
            else{
                $return_object['errors'][] = "Js compress error";
            }
            $return_object['status'] = 1;
            return $return_object;
        }
        function db_schema_for_offline(){
            $prepare = $this->connection->prepare("show tables");
            $prepare->execute();
            $tables = $prepare->fetchAll(PDO::FETCH_COLUMN);
            $table_schema = array();
            $i = 0;
            $required_tables = array(
                "bank_cashes","branches","controllers","customer_vendors","devices","documents","invoice_bills","branches",
                "invoice_bill_items","invoice_bill_transports","items","item_specifications","item_units","payment_requests",
                "last_updates","special_items","sub_domains","branch_items","transports","payments","invoice_bill_returns",
                "authorized_documents","tags","categories","map_sources"
            );
            foreach ($tables as $table){
                $exist = $this->common->index_number_in_list($required_tables,$table);
                if (strlen($exist)){
                    //get table columns
                    $prepare = $this->connection->prepare("SHOW COLUMNS FROM $table");
                    $prepare->execute();
                    $columns = $prepare->fetchAll(PDO::FETCH_ASSOC);
                    $column_fields = array();
                    if ($columns){
                        $column_fields[] = array(
                            "name" => "new_added",
                            "primaryKey" => false,
                            "autoIncrement" => false,
                            "dataType" => "number"
                        );
                        $column_fields[] = array(
                            "name" => "edited",
                            "primaryKey" => false,
                            "autoIncrement" => false,
                            "dataType" => "number"
                        );
                        $column_fields[] = array(
                            "name" => "deleted",
                            "primaryKey" => false,
                            "autoIncrement" => false,
                            "dataType" => "number"
                        );


                    }
                    foreach ($columns as $info){
                        $column_name = $info['Field'];
                        $column_type = $info['Type'];
                        $column_key = $info['Key'];
                        $column_extra = $info['Extra'];
                        $type = explode('(',$column_type);
                        $type_name = $type[0];
                        //check data type
                        $data_type = "";
                        if ($type_name == "int"){
                            $data_type = "number";
                        }
                        elseif($type_name == 'varchar'){
                            $data_type = "string";
                        }
                        elseif($type_name == 'double'){
                            $data_type = "number";
                        }

                        if($column_name == "document_row_id" or $column_name == "unit_id" or $column_name == "default_unit_id"  or
                            $column_name == "preview_unit_id" or
                            $column_name == "request_row_id" or $column_name == "parent_id" or $column_name == "category"){
                            $data_type = "number";
                        }


                        /// check auto increment
                        $auto_increment = false;
                        if ($column_extra == 'auto_increment'){
//                            $auto_increment = true;
                        }
                        // check primary key
                        $primary_key = false;
                        if ($column_key == "PRI"){
                            $primary_key = true;
                        }
                        $data = array(
                            "name" => $column_name,
                            "primaryKey" => $primary_key,
                            "autoIncrement" => $auto_increment,
                            "dataType" => $data_type
                        );
                        if ($auto_increment){
                            unset($data['dataType']);
                        }
                        $column_fields[] = $data;

                    }
                    $table_schema[] = array(
                        "name" => $table,
                        "columns" => $column_fields
                    );
                }

            }

            $table_schema[] = array(
                "name" => "basic_requirements",
                "columns" => array(
                    array(
                        "name" => "new_added",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "number"
                    ),
                    array(
                        "name" => "edited",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "number"
                    ),
                    array(
                        "name" => "deleted",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "number"
                    ),
                    array(
                        "name" => "type",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "string"
                    ),
                    array(
                        "name" => "value",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "string"
                    ),

                    array(
                        "name" => "data",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "object"
                    ),
                    array(
                        "name" => "list",
                        "primaryKey" => false,
                        "autoIncrement" => false,
                        "dataType" => "array"
                    ),


                )
            );
            $filter_keys = array(
                "name" => "controllers"
            );
            $controllers_schema = $this->common->filter_in_array($table_schema,$filter_keys,false);
            if ($controllers_schema){
                $invoice_creator_schema = $controllers_schema;
                $invoice_creator_schema['name'] = "invoice_creators";
                $table_schema[] = $invoice_creator_schema;

                $authorizer_schema = $controllers_schema;
                $authorizer_schema['name'] = "invoice_authorizers";
                $table_schema[] = $authorizer_schema;
            }


            return $table_schema;
        }
        function sub_domain_db_format_backup(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $requirement = array(
                "latest_db" => array(
                    "db_host" => "",
                    "db_name" => "",
                    "db_user_name" => "",
                    "db_password" => "",
                ),
                "old_db" => array(
                    "db_host" => "",
                    "db_name" => "",
                    "db_user_name" => "",
                    "db_password" => "",
                ),
            );

            $main_connection = null;
            $backup_connection = null;

            // connection of customer database format
            try {
                $local_format_db_info = new local_format_db();
                $db_host = $local_format_db_info->db_host;
                $db_name = $local_format_db_info->db_name;
                $db_user_name = $local_format_db_info->db_user_name;
                $db_password = $local_format_db_info->db_password;
                if ($common->is_online_host()){
                    $format_helper_db = new format_db();
                    $db_host = $format_helper_db->db_host;
                    $db_name = $format_helper_db->db_name;
                    $db_user_name = $format_helper_db->db_user_name;
                    $db_password = $format_helper_db->db_password;
                }
                $requirement['old_db']['db_host'] = $db_host;
                $requirement['old_db']['db_name'] = $db_name;
                $requirement['old_db']['db_user_name'] = $db_user_name;
                $requirement['old_db']['db_password'] = $db_password;
                $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user_name, $db_password);
                $backup_connection = $pdo;

            } catch (PDOException $e) {
                $return_object['errors'][] = "Sub domain format db connection error";
            }
            //connection of main domain database
            if ($common->is_main_domain()) {
                $common->connection = $common->main_domain_connection;
                $main_connection_info = array();
                try{
                    $main_connection_info = $common->db_info();
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

                try {
                    $db_host = $main_connection_info['db_host'];
                    $db_name = $main_connection_info['db_name'];
                    $db_user_name = $main_connection_info['db_user_name'];
                    $db_password = $main_connection_info['db_password'];
                    $requirement['latest_db']['db_host'] = $db_host;
                    $requirement['latest_db']['db_name'] = $db_name;
                    $requirement['latest_db']['db_user_name'] = $db_user_name;
                    $requirement['latest_db']['db_password'] = $db_password;
                    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user_name, $db_password);
                    $main_connection = $pdo;
                } catch (PDOException $e) {
                    $return_object['errors'][] = "Main db connection error";
                }
            }
            else{
                $return_object['messages'][] = "Not allow from sub domain";
            }

            //// empty for all tables in format helper db
            $db_schema = $common->get_db_tables_schema($backup_connection);
            $truncate_tables = array();
            foreach ($db_schema as $table){
                $table_name = $table['table_name'];
                $truncate_tables[] = "TRUNCATE `".$table_name."`";
            }
            $truncate_sql = join(";",$truncate_tables);
            try{
                $backup_connection->exec($truncate_sql);
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            if ($common->error_in_object($return_object)){
                return $return_object;
            }
            else{
                $update_customer_format = $common->db_schema_update($requirement);
                if ($update_customer_format['status']){
                    $required_data_tables = [
                        "accounts_categories","accounts_maps","business_categories","mapping","map_sources","bank_cashes",
                        ];

                    function insert_query_with_data($connection,$table_name){
                        $new_query = "";
                        $other = new other($connection);
                        $table_data = $other->db_table_data($connection,$table_name);
                        if ($table_data){
                            $columns_names = $other->common->column_names_by_table($connection,$table_name);
                            if (!$columns_names){
                                throw new Exception("Column names not found of $table_name");
                            }

                            $last_item = $table_data[count($table_data) - 1];
                            $auto_increment_id = $last_item['id'] + 1;
                            $new_query .= " INSERT INTO `$table_name` (";
                            $columns_for_join  = array();
                            foreach ($columns_names as $column_name){
                                $columns_for_join[] = "`$column_name`";
                            }
                            $new_query .= join(",",$columns_for_join);
                            $new_query .= ") VALUES \n ";
                            $table_data_list = array();
                            foreach ($table_data as $tag_info){
                                $data_string = "(";
                                $data_for_join = array();
                                foreach ($columns_names as $column_name){
                                    $column_data = addslashes($tag_info[$column_name]);
                                    $data_for_join[] = "'$column_data'";
                                }
                                $data_string .= join(",",$data_for_join);
                                $data_string .= ")";
                                $table_data_list[] = $data_string;
                            }
                            $join_table_data = join(",\n",$table_data_list).";\n";
                            $new_query .= $join_table_data;
                            $new_query .= "ALTER TABLE `$table_name` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=$auto_increment_id;\n";

                        }
                        return $new_query;

                    }

                    $query = "";

                    foreach ($required_data_tables as $table_name){
                        try{
                            $query .= insert_query_with_data($main_connection,$table_name);
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    /// update tables
                    $backup_connection->exec("START TRANSACTION; ".$query." COMMIT;");

                    /// generate format backup

                    try {
                        /// get last updates table data only bank cashes of main db
                        $bank_cashes_last_updates = $common->retriever("last_updates","*","where type = :type",array(
                            ":type" => "bank_cash"
                        ),true);
                        $columns = "type,type_option,value,user_row_id,device,time,source";
                        $values = ":type,:type_option,:value,:user_row_id,:device,:time,:source";
                        $save_data = array();
                        foreach ($bank_cashes_last_updates as $last_update){
                            $save_data[] = array(
                                ":type" => $last_update['type'],
                                ":type_option" => $last_update['type_option'],
                                ":value" => $last_update['value'],
                                ":user_row_id" => $last_update['user_row_id'],
                                ":device" => $last_update['device'],
                                ":time" => $last_update['time'],
                                ":source" => $last_update['source'],
                            );
                        }
                        $save_bank_cash_last_updates = $common->creator("last_updates",$columns,$values,$save_data,true,$backup_connection);
                        if (!$save_bank_cash_last_updates){
                            $return_object['errors'][] = "Bank cash last updates not assign";
                            return $return_object;
                        }
                        $db_engine = "mysql";
                        $db_name = $requirement['old_db']['db_name'];
                        $db_host = $requirement['old_db']['db_host'];
                        $db_user_name = $requirement['old_db']['db_user_name'];
                        $db_password = $requirement['old_db']['db_password'];
                        $dump = new IMysqldump\Mysqldump("$db_engine:host=$db_host;dbname=$db_name", $db_user_name, $db_password);
                        $backup_url = PROJECT_ROOT.'initializer/customer-db/blank_heeshab_db.sql';
                        if (!$common->file_deleter($backup_url)){
                            $return_object['errors'][] = "Before file not deleted";
                        }
                        $dump->start($backup_url);
                    } catch (\Exception $e) {
                        $return_object['errors'][] = 'Backup generate failed with message: ' . $e->getMessage();
                    }


                }
                else{
                    $return_object['messages'] = array_merge($return_object['messages'],$update_customer_format['messages']);
                    $return_object['errors'] = array_merge($return_object['errors'],$update_customer_format['errors']);
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Backup done";
            }


            return $return_object;

        }
        function main_database_backup(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            if ($common->is_main_domain()){
                /// generate format backup
                try {
                    $db_info = $common->db_info();
                    $db_engine = "mysql";
                    $db_name = $db_info['db_name'];
                    $db_host = $db_info['db_host'];
                    $db_user_name = $db_info['db_user_name'];
                    $db_password = $db_info['db_password'];
                    $dump = new IMysqldump\Mysqldump("$db_engine:host=$db_host;dbname=$db_name", $db_user_name, $db_password);
                    $backup_url = PROJECT_ROOT.'initializer/courier.sql';
                    if (!$common->file_deleter($backup_url)){
                        $return_object['errors'][] = "Before file not deleted";
                    }
                    $dump->start($backup_url);
                } catch (Exception $e) {
                    $return_object['errors'][] = 'Backup generate failed with message: ' . $e->getMessage();
                }

            }
            else{
                $return_object['messages'][] = "Only allow from main domain";
            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Database backup done";
            }
            return $return_object;
        }
        function system_normal_reset(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;

            $db_schema = $common->get_db_tables_schema($common->connection);
            $truncate_tables = array();
            $exclude_tables = array("accounts_maps","bank_cashes","controllers","devices","features",
                "last_updates","mapping","map_sources","qna","settings","teams","business_categories",
                "price_plans","accounts_categories","sliders","slider_images",
                "tags","product_sections","product_section_blocks"
                );
            foreach ($db_schema as $table){
                $table_name = $table['table_name'];
                if (!strlen($common->index_number_in_list($exclude_tables,$table_name))){
                    $truncate_tables[] = "TRUNCATE `".$table_name."`";
                }
            }
            $truncate_sql = join(";",$truncate_tables);
            try{
                $common->connection->exec($truncate_sql);
                //// back cashes balance empty
                $bank_balance_empty = $common->modifier("bank_cashes","balance = :balance",array(
                    ":balance" => 0
                ));
                if (!$bank_balance_empty){
                    $return_object['errors'][] = "Bank balance not update";
                }
                /// delete items accounts dependency data from map sources
                $join_advance_type = $common->sql_in_maker(array("branch_item","customer_vendor_item"));
                $deletable_sql = "where 
                ( (additional_name REGEXP '[0-9]'  and advance_type = :advance_type ) or advance_type in($join_advance_type)) and 
                category_id > :initial and source_type = :source_type
                ";
                $deletable_data = $common->retriever("map_sources","id",$deletable_sql,array(
                    ":advance_type" => "out",
                    ":initial" => 0,
                    ":source_type" => "account"
                ),true);
                $deletable_ids = array();
                foreach ($deletable_data as $item){
                    $deletable_ids[] = $item['id'];
                }
                try{
                    $join_deletable_ids = $common->sql_in_maker($deletable_ids);
                    $delete_sql = "where id in($join_deletable_ids)";
                    $delete = $common->deleter("map_sources",$delete_sql,array());
                    if (!$delete){
                        $return_object['errors'][] = "Map sources data not delete";
                    }
                }catch (Exception $exception){

                }


                try{
                    $join_deletable_ids = $common->sql_in_maker($deletable_ids);
                    $delete_sql = "where account_source in($join_deletable_ids)";
                    $delete = $common->deleter("mapping",$delete_sql,array());
                    if (!$delete){
                        $return_object['errors'][] = "Mapping data not delete";
                    }
                }catch (Exception $exception){

                }

                /// delete tags without designation,blood group
                $exclude_tag_types = array("designation","blood_group");
                $join_exclude_tags = $common->sql_in_maker($exclude_tag_types);
                try{
                    $delete = $common->deleter("tags","where type not in($join_exclude_tags)",array());
                    if (!$delete){
                        $return_object['errors'][] = "Tags data not delete";
                    }
                }catch (Exception $exception){

                }
                
                /// delete controllers without system designer and devices
                try{
                    $delete = $common->deleter("controllers","where user_id not like :user_id",array(
                        ":user_id" => $common->id_type("system_designer")."%"
                    ));
                    if (!$delete){
                        $return_object['errors'][] = "controllers data not delete";
                    }
                    else{
                        $net_controllers = $common->retriever("controllers","user_id","",array(),true);
                        $controller_ids = array();
                        foreach ($net_controllers as $controller){
                            $controller_ids[] = $controller['user_id'];
                        }
                        $join_ids = $common->sql_in_maker($controller_ids);
                        $delete = $common->deleter("devices","where user_id in($join_ids)",array(

                        ));

                    }
                }catch (Exception $exception){

                }

                /// delete settings
                try{
                    $delete = $common->deleter("settings","where (type not like :type) or (type like :also_type and source != :empty) ",array(
                        ":type" => "software_%",
                        ":also_type" => "software_%",
                        ":empty" => "",
                    ));
                    if (!$delete){
                        $return_object['errors'][] = "settings data not delete";
                    }

                }catch (Exception $exception){

                }




            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Done";
            }
            return $return_object;
        }
        function clear_documents_and_stock(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $truncate_tables = array();
            $clear_tables = array("accounts","accounts_ending_balances","accounts_last_updates","activities","bank_cash_increments",
                "bank_cash_initial_amounts","checked_documents","deleted_invoice_bills","delete_reasons","documents","document_coordinators",
                "document_element_transactions","file_execution_status","invoice_bills",
                "invoice_bill_items","invoice_bill_returns","notifications","notifications","invoice_status","orders","payments","payment_requests",
                "receipts","receipt_items","routed_history","sms_recharges","sms_reports","store_withdrawals","user_sales_records","withdrawals"
                );
            foreach ($clear_tables as $table_name){
                $truncate_tables[] = "TRUNCATE `".$table_name."`";
            }
            $truncate_sql = join(";",$truncate_tables);
            try{
                $common->connection->exec($truncate_sql);

            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Done";
            }
            return $return_object;
        }


        function db_table_data($connection,$table_name){
            $sql = "";
            $sql_data = array(
            );
            $columns = "*";
            $prepare = $connection->prepare("select * from $table_name");
            $prepare->execute();
            $finds = $prepare->fetchAll(PDO::FETCH_ASSOC);
            return $finds;
        }

        function sub_domain_database_update($customer_id=""){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            if ($common->is_main_domain()){
                $common->connection = $common->main_domain_connection;
                // get all companies data
                $companies_sql = "inner join sub_domains on sub_domains.customer_id = customer_vendors.user_id 
                 where customer_vendors.active != :delete";
                $companies_sql_data = array(
                    ":delete" => 2
                );
                if ($customer_id){
                    $companies_sql .= " and customer_vendors.user_id = :customer_id";
                    $companies_sql_data[':customer_id'] = $customer_id;
                }
                $companies_columns = "sub_domains.*";
                $companies = $common->retriever("customer_vendors",$companies_columns,$companies_sql,$companies_sql_data,true);

                // update companies database update status as (not update / 0)
                $update_sql = "database_update = :update where active != :delete";
                $update_sql_data = array(
                    ":delete" => 2,
                    ":update" => 0,
                );
                if ($customer_id){
                    $update_sql .= " and user_id = :user_id";
                    $update_sql_data[':user_id'] = $customer_id;
                }
                try{
                    $update = $common->modifier("customer_vendors",$update_sql,$update_sql_data);
                    if (!$update){
                        $return_object['errors'][] = "Database update status failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
                if (!$common->error_in_object($return_object)){
                    $main_db_info = array();
                    try{
                        $main_db_info = $common->db_info();
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                    $updates_entries = array();
                    $time = $common->custom_time();
                    $total_error = 0;
                    foreach ($companies as $company){
                        $requirement = array(
                            "latest_db" => array(
                                "db_host" => $main_db_info['db_host'],
                                "db_name" => $main_db_info['db_name'],
                                "db_user_name" => $main_db_info['db_user_name'],
                                "db_password" => $main_db_info['db_password'],
                            ),
                            "old_db" => array(
                                "db_host" => $company['db_host'],
                                "db_name" => $company['db_name'],
                                "db_user_name" => $company['db_user_name'],
                                "db_password" => $company['db_password'],
                            ),
                        );
                        $update_db = $common->db_schema_update($requirement);
                        $return_object['errors'] = $update_db['errors'];
                        $return_object['messages'] = $update_db['messages'];
                        if ($common->error_in_object($return_object)){
                            $messages = array_merge($return_object['errors'],$return_object['messages']);
                            $message = join(".\n",$messages);
                            $updates_entries[] = array(
                                ":database_update_time" => $time,
                                ":database_update" => 0,
                                ":database_update_message" => $message,
                                ":user_id" => $company['customer_id'],
                            );
                            $total_error++;
                        }
                        else{
                            $updates_entries[] = array(
                                ":database_update_time" => $time,
                                ":database_update" => 1,
                                ":database_update_message" => "Up to date",
                                ":user_id" => $company['customer_id'],
                            );
                        }
                    }

                    // update status
                    if ($updates_entries){
                        try{
                            $update_sql = "database_update = :database_update,database_update_time=:database_update_time,
                            database_update_message=:database_update_message where user_id = :user_id";
                            $update_status = $common->modifier("customer_vendors",$update_sql,$updates_entries,true);
                            if (!$update_status){
                                $return_object['errors'][] = "Update status not change";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                    if (!$customer_id){
                        // send notification
                        $columns = "type,user_id,sender_id,short_message,message,read_status,branch_id,active,time";
                        $values = ":type,:user_id,:sender_id,:short_message,:message,:read_status,:branch_id,:active,:time";
                        $sql_data = array(
                            ":type" => "database_update",
                            ":user_id" => "",
                            ":sender_id" => "system",
                            ":short_message" => "Error found ($total_error)",
                            ":message" => "Total ($total_error) error found in companies database update",
                            ":read_status" => 0,
                            ":branch_id" => "",
                            ":active" => 1,
                            ":time" => $time
                        );
                        if (!$total_error){
                            $sql_data[':short_message'] = "Database update done";
                            $sql_data[':message'] = "Up to date";
                        }
                        try{
                            $send_notification = $common->creator("notifications",$columns,$values,$sql_data);
                            if (!$send_notification){
                                $return_object['errors'][] = "Error notification not send";
                            }
                            else{
                                $update_message = "<span class='uk-text-bold'>Last update info:</span><br>";
                                $update_message .= $sql_data[':message'];
                                $update_message .= "<br>At : ".$sql_data[':time'];
                                $return_object['update_info'] = $update_message;
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }

                }

            }
            else{
                $return_object['errors'][] = "This option is only for main domain.";
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Done";
            }
            return $return_object;

        }
        function main_domain_database_update(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            if (true){
                $common->connection = $common->main_domain_connection;
                $main_db_info = array();
                try{
                    $main_db_info = $common->db_info();
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

                if ($common->is_online_host()){
                    $schema_update_db_info = new latest_db_for_schema_update();
                }
                else{
                    $schema_update_db_info = new local_latest_db_for_schema_update();
                }


                $requirement = array(
                    "old_db" => array(
                        "db_host" => $main_db_info['db_host'],
                        "db_name" => $main_db_info['db_name'],
                        "db_user_name" => $main_db_info['db_user_name'],
                        "db_password" => $main_db_info['db_password'],
                    ),
                    "latest_db" => array(
                        "db_host" => $schema_update_db_info->db_host,
                        "db_name" => $schema_update_db_info->db_name,
                        "db_user_name" => $schema_update_db_info->db_user_name,
                        "db_password" => $schema_update_db_info->db_password,
                    ),
                );



                try {

                    $db_host = $requirement['latest_db']['db_host'];
                    $db_name = $requirement['latest_db']['db_name'];
                    $db_user_name = $requirement['latest_db']['db_user_name'];;
                    $db_password = $requirement['latest_db']['db_password'];;
                    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user_name, $db_password);

                } catch (PDOException $e) {
                    $return_object['errors'][] = "Online localhost database connection error";
                    $return_object['messages'][] = "Upload localhost database";
                }
                $update_db = $common->db_schema_update($requirement);
                $return_object['messages'] = array_merge($update_db['messages'],$return_object['messages']);
                $return_object['errors'] = array_merge($update_db['errors'],$return_object['errors']);

            }
            else{
                $return_object['errors'][] = "This option is only for main domain.";
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
                $return_object['messages'][] = "Done";
            }
            return $return_object;

        }

        function logout(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            if (isset($_SESSION['sub_domain'])){
                // store sub domain sessions
                $sub_domain = $_SESSION['sub_domain'];
                $is_domain_adjustment = $is_main_domain = null;
                if (isset($_SESSION['is_domain_adjustment'])){
                    $is_domain_adjustment = $_SESSION['is_domain_adjustment'];
                }
                if (isset($_SESSION['is_main_domain'])){
                    $is_main_domain = $_SESSION['is_main_domain'];
                }

                /// clear all session
                session_unset();
                $_SESSION['sub_domain'] = $sub_domain;
                if ($is_domain_adjustment){
                    $_SESSION['is_domain_adjustment'] = $is_domain_adjustment;
                }
                if ($is_main_domain){
                    $_SESSION['is_main_domain'] = $is_main_domain;
                }

            }
            else{
                session_unset();
            }

//            session_destroy();
            $protocol = $this->common->site_protocol();
            $main_domain = $this->common->main_domain();
            $root_path = $protocol.'://'.$main_domain.'/login';
//            if ($this->common->sub_domain() and $this->common->is_domain_adjustment()){
//                $root_path = $protocol.'://'.$main_domain.'/login';
//            }

            $return_object['redirect_url'] = $root_path;
            return $return_object;
        }
        function deleter($table_name,$id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                if($table_name == "map_sources"){
                    $sql = "where id = :id";
                    $sql_data = array(
                        ":id" => $id
                    );
                    $find = $this->common->retriever($table_name,"*",$sql,$sql_data);
                    if ($find){
                        if ($find['source_type'] == "account"){
                            //find out any transaction entry in this account source
                            $transaction_sql = "left join accounts on accounts.map_id = mapping.id 
                            left join map_sources on map_sources.id = mapping.account_source 
                            where mapping.account_source = :account_id 
                            ";
                            $transaction_sql_data = array(
                                ":account_id" => $find['id']
                            );
                            $transaction_columns = "accounts.*";
                            $transaction = $this->common->retriever("mapping",$transaction_columns,$transaction_sql,$transaction_sql_data);
                            if ($transaction){
                                $return_object['errors'][] = "Delete not allow because accounts entries already exist";
                                return $return_object;
                            }
                        }

                    }

                }
                elseif ($table_name == "bank_cashes"){
                    //// try to delete accounts source first
                    $sql = " inner join map_sources on map_sources.dependency = bank_cashes.bank_id 
                    where bank_cashes.id = :id 
                    ";
                    $sql_data = array(
                        ":id" => $id
                    );
                    $columns = "map_sources.*";
                    $find_dependency_in_bank_cashes = $this->common->retriever("bank_cashes",$columns,$sql,$sql_data);
                    if ($find_dependency_in_bank_cashes){
                        $delete_account_source = $this->deleter("map_sources",$find_dependency_in_bank_cashes['id']);
                        if (!$delete_account_source['status']){
                            return $delete_account_source;
                        }
                    }
                }
                $sql = " active=:active where id=:id";
                $data = array(
                    ":id" => $id,
                    ":active" => 2
                );
                $delete = $this->common->modifier($table_name,$sql,$data);
                if ($delete){
                    $return_object['status'] = 1;
                    $return_object['id'] = $id;
                    $return_object['table_name'] = $table_name;

                    /// record for activities this task
                    $activity = "";
                    $affected_id = "";
                    $sql = "where id = :id";
                    $sql_data = array(
                        ":id" => $id
                    );
                    $find = $this->common->retriever($table_name,"*",$sql,$sql_data);
                    if ($find){
                        if ($table_name == "controllers"){
                            $user_id = $find['user_id'];
                            $id_type_name = $this->common->id_type_name($user_id);
                            $activity = "delete_".$id_type_name;
                            $affected_id = $user_id;
                        }
                        elseif ($table_name == "items"){
                            $affected_id = $find['item_id'];
                            $activity = "delete_item";
                        }
                        elseif ($table_name == "chemists"){
                            $affected_id = $find['user_id'];
                            $activity = "delete_chemist";
                        }
                        elseif ($table_name == "vendors"){
                            $affected_id = $find['user_id'];
                            $activity = "delete_vendor";
                        }
                        elseif ($table_name == "raw_items"){
                            $affected_id = $find['item_id'];
                            $activity = "delete_raw_item";
                        }
                        elseif ($table_name == "batches"){
                            $affected_id = $find['batch_id'];
                            $activity = "delete_batch";
                        }
                        elseif ($table_name == "bank_cashes"){
                            $affected_id = $find['bank_id'];
                            $activity = "delete_bank_cash";
                        }
                        elseif ($table_name == "accounts_maps"){
                            $affected_id = $find['id'];
                            $activity = "delete_accounts_map";
                        }
                        elseif ($table_name == "accounts_categories"){
                            $affected_id = $find['id'];
                            $activity = "delete_accounts_category";
                        }


                        elseif ($table_name == "customer_vendors"){
                            $affected_id = $find['user_id'];
                            $id_type_name = $this->common->id_type_name($affected_id);
                            $activity = "delete_".$id_type_name;

                        }

                        if ($table_name == "map_sources" and $find['source_type'] == "account"){
                            /// find out dependency
                            $accounts_category_id = $find['category_id'];
                            $sql = "where dependency = :dependency and source_type = :source_type and transaction_type = :transaction_type and 
                            category_id = :category_id";
                            $columns = "*";
                            $sql_data = array(
                                ":dependency" => $find['id'],
                                ":source_type" => "document",
                                ":transaction_type" => "",
                                ":category_id" => $accounts_category_id,

                            );
                            $find_out = $this->common->retriever("map_sources",$columns,$sql,$sql_data);
                            if ($find_out){
                                $id = $find_out['id'];
                                $sql = " active=:active where id=:id";
                                $data = array(
                                    ":id" => $id,
                                    ":active" => 2
                                );
                                try{
                                    $delete = $this->common->modifier($table_name,$sql,$data);
                                    if (!$delete){
                                        $return_object['errors'][] = "Dependency not delete of this account type";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage();
                                }


                            }
                        }



                        if($activity){
                            try{
                                $record = $this->common->add_activities($activity,$affected_id);
                                if (!$record){
                                    $return_object['errors'][] = "Activity record failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                            }
                        }


                    }


                }
                else{
                    $return_object['errors'][] = "Delete failed!";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
            }

            return $return_object;
        }
        function permanent_deleter($table_name,$column_name,$value){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where $column_name=:$column_name";
                $data = array(
                    ":$column_name" => $value,
                );
                $delete = $this->common->deleter($table_name,$sql,$data);
                if ($delete){
                    $return_object['status'] = 1;
                }
                else{
                    $return_object['errors'][] = "Delete failed!";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
            }

            return $return_object;
        }

        function support_document_deleter($id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            try{
                $info = $this->common->retriever("support_images","*","where id = :id",array(
                    ":id" => $id
                ));
                if ($info){
                    $sql = "where id=:id";
                    $data = array(
                        ":id" => $id,
                    );
                    $delete = $this->common->deleter("support_images",$sql,$data);
                    if ($delete){
                        $return_object['status'] = 1;
                        $this->common->file_deleter($info['image']);
                    }
                    else{
                        $return_object['errors'][] = "Delete failed!";
                    }
                }
                else{
                    $return_object['errors'][] = "Data not found or delete";
                }

            }catch (Exception $exception){
                $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
            }

            return $return_object;
        }
        function slider_image_deleter($id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            try{
                $info = $this->common->retriever("slider_images","*","where id = :id",array(
                    ":id" => $id
                ));
                if ($info){
                    $sql = "where id=:id";
                    $data = array(
                        ":id" => $id,
                    );
                    $delete = $this->common->deleter("slider_images",$sql,$data);
                    if ($delete){
                        $return_object['status'] = 1;
                        $this->common->file_deleter($info['image']);
                    }
                    else{
                        $return_object['errors'][] = "Delete failed!";
                    }
                }
                else{
                    $return_object['errors'][] = "Data not found or delete";
                }

            }catch (Exception $exception){
                $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
            }

            return $return_object;
        }

        function device_reset($user_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if ($user_id){
                try{
                    $reset = $this->common->modifier("devices","active = :new_status where user_id = :user_id and active != :delete",array(
                        ":new_status" => 2,
                        ":delete" => 2,
                        ":user_id" => $user_id
                    ));
                    if ($reset){
                        $return_object['status'] = 1;

                    }
                    else{
                        $return_object['errors'][] = "Device reset failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            else{
                $return_object['errors'][] = "User id undefined";
            }

            return $return_object;
        }

        function map_remover($document_source,$account_source,$accounts_map){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                $sql = "where document_source=:document_source and accounts_map = :accounts_map";
                $data = array(
                    ":document_source" => $document_source,
                    ":accounts_map" => $accounts_map,
//                    ":account_source" => $account_source,
                );
                $delete = $this->common->deleter("mapping",$sql,$data);
                if ($delete){
                    $return_object['status'] = 1;

                    /// remove advance options mapping / copy map
                    try {
                        $sql = "where dependency=:document_source and accounts_map = :accounts_map";
                        $data = array(
                            ":document_source" => $document_source,
                            ":accounts_map" => $accounts_map,
                        );
                        $delete = $this->common->deleter("mapping", $sql, $data);
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Delete failed!";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
            }

            return $return_object;
        }

        function document_helper_delete(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            if (isset($_REQUEST['document_type']) and isset($_REQUEST['document_type_option']) and isset($_REQUEST['type'])){
                $document_type = $_REQUEST['document_type'];
                $document_type_option = $_REQUEST['document_type_option'];
                $type = $_REQUEST['type'];
                $value = $_REQUEST['value'];
                $user_cookies = $this->common->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];

                try{
                    $sql = "where document_type=:document_type and document_type_option = :document_type_option 
                    and user_id=:user_id and type=:type and value=:value";
                    $data = array(
                        ":document_type" => $document_type,
                        ":document_type_option" => $document_type_option,
                        ":user_id" => $logged_user_id,
                        ":type" => $type,
                        ":value" => $value,
                    );
                    $delete = $this->common->deleter("document_helpers",$sql,$data);
                    if ($delete){
                        $return_object['status'] = 1;
                    }
                    else{
                        $return_object['errors'][] = "Delete failed!";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = "Delete fail for ".$exception->getMessage();
                }
            }
            else{
                $return_object['errors'][] = "Information empty for delete";
            }


            return $return_object;
        }

        function send_code_forgot_user(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->send_code_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $user_id = $_REQUEST['user_id'];
                $mobile = $_REQUEST['mobile'];
                $email = $_REQUEST['email'];
                $confirmation_number = rand(100000, 999999);
                $conf_object = array(
                    "number" => $confirmation_number,
                    "expire" => $this->common->next_time(0,0,5),
                    "user_id" => $user_id,
                );
                /// save the session info
                $_SESSION['confirmation'] = $conf_object;
                // confirm again this user info is correct
                $sql = "where user_id = :user_id and active = :active and email = :email and mobile = :mobile";
                $sql_data = array(
                    ":user_id" => $user_id,
                    ":active" => 1,
                    ":email" => $email,
                    ":mobile" => $mobile
                );

                $find = $this->common->retriever("controllers","*",$sql,$sql_data);
                if ($find){
                    $user_email = $find['email'];
                    $user_name = $find['name'];

                    $from_email = "info.tims@page71.org";
                    $from_name = "Tims";
                    $software_info = $this->retriever->software_info();
                    if (isset($software_info['company_name'])){
                        $from_name = $software_info['company_name'];
                    }
                    if (isset($software_info['email'])){
                        $from_email = $software_info['email'];
                    }

                    $from_info = array(
                        "name" => $from_name,
                        "email" => $from_email
                    );
                    $to_info = array(
                        "name" => $user_name,
                        "email" => $user_email
                    );
                    $subject = "New password confirmation code";
                    $messages = "<p>Your password recovery confirmation code is below</p>";
                    $messages .= "<h2>".$confirmation_number."</h2>";
                    // send this mail
                    try{
                        $send = $this->common->mail_sender($from_info,$to_info,$subject,$messages);
                        if ($send){
                            $return_object['status'] = 1;
                            $return_object['confirmation_code'] = $confirmation_number;
                        }
                        else{
                            $return_object['errors'][] = "Code send fail";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = "Code send fail for ".$exception->getMessage();
                    }
                }
                else{
                    $return_object['errors'][] = "Wrong information";
                }


            }
            return $return_object;
        }
        function invoice_confirmation_code_send(){
            $return_object = array(
                "status" => 0,
                "return_message" => '',
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->send_invoice_confirm_code_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $method = $_REQUEST['method'];
                $document_row_id = $_REQUEST['document_row_id'];
                $confirmation_number = rand(100000, 999999);
                $update_data = array(
                    ":confirmation_code" => $confirmation_number,
                    ":confirmation_expire" => $this->common->next_time(0,0,5),
                    "document_row_id" => $document_row_id,
                );

                /// update invoice
                $sql = "confirmation_code = :confirmation_code, confirmation_expire=:confirmation_expire where document_row_id = :document_row_id ";

                try{
                    if ($method == "fail"){
                        $sql = "
                            left join documents on documents.id = invoice_bills.document_row_id 
                            where invoice_bills.document_row_id = :document_row_id";
                        $invoice_info = $this->common->retriever("invoice_bills",
                            "
                                documents.member_id,documents.document_id,
                                documents.payment_status,documents.type as document_type,
                                documents.type_option as document_sub_type,
                                invoice_bills.receiver_id,
                                invoice_bills.total_charge
                                ",
                            $sql,array(
                                ":document_row_id" => $document_row_id
                            ));

                        $retriever = new retrieve($this->connection);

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


                            (new SMS($this->connection))->send($controller_info['mobile'],$software_info['parcel_delivery_failed'],$sms_param_instance->get_data());

                            $return_object['return_message'] = "Delivery failed message send.";
                        }
                    }
                    elseif ($method == "man_trust"){
                        $return_object['return_message'] = "Delivered by None confirmation.";
                        $return_object['status'] = 1;

                    }

                    else{
                        $update = $this->common->modifier("invoice_bills",$sql,$update_data);
                        if ($update){
                            $message = "Your delivery confirmation code is ";
                            $message .= $confirmation_number;
                            if ($method == "sms"){
                                $sql = "
                            left join documents on documents.id = invoice_bills.document_row_id 
                            where invoice_bills.document_row_id = :document_row_id";
                                $invoice_info = $this->common->retriever("invoice_bills",
                                    "
                                documents.member_id,documents.document_id,
                                documents.payment_status,documents.type as document_type,
                                documents.type_option as document_sub_type,
                                invoice_bills.receiver_id,
                                invoice_bills.total_charge
                                ",
                                    $sql,array(
                                        ":document_row_id" => $document_row_id
                                    ));

                                $retriever = new retrieve($this->connection);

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
                                    $sms_param_instance->confirmation_code = $confirmation_number;
                                    $sms_param_instance->total_amount = $invoice_info['total_charge'];
                                    $sms_param_instance->document_preview_link = $this->common->site_protocol()."://".$this->common->main_domain()."/".$sms_param_instance->document_type."/".$sms_param_instance->document_sub_type."/".$invoice_info['document_id'];


                                    (new SMS($this->connection))->send($controller_info['mobile'],$software_info['parcel_delivery_confirmation'],$sms_param_instance->get_data());

                                    $return_object['return_message'] = "Code send your mobile";
                                    $return_object['status'] = 1;
                                }

                            }
                            else{
                                $return_object['return_message'] = "Code send customer account";
                                $return_object['status'] = 1;
                            }
                        }
                        else{
                            $return_object['errors'][] = "Information update failed";
                        }
                    }

                }catch (Exception $exception){

                }
            }
            return $return_object;
        }

        function confirm_code(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $validation = $this->validator->confirm_code_validation();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
                $confirmation_code = $_REQUEST['confirmation_code'];
                if (isset($_SESSION['confirmation'])){
                    $confirmation_info = $_SESSION['confirmation'];
                    $expire = $confirmation_info['expire'];
                    $number = $confirmation_info['number'];
                    if ($expire < date("Y-m-d H:i:s")){
                        $return_object['messages'][] = "Token expire";
                    }
                    elseif($confirmation_code != $number){
                        $return_object['messages'][] = "Confirmation code not matched!";
                    }
                    else{
                        $return_object['status'] = 1;
                    }
                }
                else{
                    $return_object['messages'][] = "We don't have any secret code from you";
                }
            }
            return $return_object;
        }
        function activate_as_worker($user_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            if ($user_id){
                $user_info = $this->retriever->controller_info($user_id);
                if ($user_info){
                    $return_object['activate_worker'] = $user_info;
                    $_SESSION['activate_user_id'] = $user_info['user_id'];
                    $return_object['status'] = 1;
                }
                else{
                    $return_object['errors'][] = "Invalid user id for activate worker";
                }
            }
            else{
                $return_object['errors'][] = "Activate user id undefined";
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
                    $basic_info = $this->retriever->basic_info();
                    if (isset($basic_info['basic_info'])){
                        $return_object['basic_info'] = $basic_info['basic_info'];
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
        function deactivate_branch(){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            unset($_SESSION['logged_branch_id']);

            return $return_object;
        }

        function authorize_token_generate($sub_domain){
            $return_object = array(
                "status" => 1,
                "errors" => array(),
                "messages" => array()
            );
            $time = $this->common->custom_time();
            $expire = $this->common->next_time(0,0,1);
            $logged_user_id = $this->common->logged_user_id();
            $original_connection = $this->common->connection;
            $logged_user_sql = "where user_id = :user_id ";
            $logged_user_sql_data = array(
                ":user_id" => $logged_user_id
            );
            $logged_user_info = $this->common->retriever("controllers","mobile,user_id",$logged_user_sql,$logged_user_sql_data);
            /// check any token available for this logged user
            $check_sql = "where user_id = :user_id";
            $check_sql_data = array(
                ":user_id" => $logged_user_id
            );
            $user_token = "";
            $check = $this->common->retriever("authorize_tokens","*",$check_sql,$check_sql_data);
            // if already exist. then update expire time
            if ($check){
                $user_token = $check['token'];
                $update_sql = "expire = :expire where user_id = :user_id";
                $update_sql_data = array(
                    ":expire" => $expire,
                    ":user_id" => $logged_user_id
                );
                try{
                    $update = $this->common->modifier("authorize_tokens",$update_sql,$update_sql_data);
                    if (!$update){
                        $return_object['errors'][] = "Update failed of authorize token";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            // if not exist . then create new token
            else{
                $token = $this->common->token_generator(8,"authorize_tokens");
                $user_token = $token;
                $columns = "token,user_id,expire";
                $values = ":token,:user_id,:expire";
                $data = array(
                    ":token" => $token,
                    ":user_id" => $logged_user_id,
                    ":expire" => $expire
                );
                try{
                    $send = $this->common->creator("authorize_tokens",$columns,$values,$data);
                    if (!$send){
                        $return_object['errors'][] = "New token save failed";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }
            /// delete all expire token
            $delete_sql = "where expire < :time";
            $delete_sql_data = array(
                ":time" => $time
            );
            try{
                $delete = $this->common->deleter("authorize_tokens",$delete_sql,$delete_sql_data);
                if (!$delete){
                    $return_object['errors'][] = "Expire token delete failed";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            $return_object['token'] = $user_token;

            $sub_domain_info = $this->retriever->sub_domain_info($sub_domain);
            if ($sub_domain_info){
                $sub_domain_connection = $this->common->connection_by_sub_domain($sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password']);
                if (!$sub_domain_connection){
                    $return_object['errors'][] = "Sub domain connection failed";
                    return $return_object;
                }
                else{
                    $this->common->connection = $sub_domain_connection;
                }
                $sub_domain_common = $this->common;
                $mobile = $logged_user_info['mobile'];
                $min_mobile = substr($mobile,-10);
                $sql = " where mobile like :mobile and  active != :delete";
                $data = array(
                    ":mobile" => "%".$min_mobile,
                    ":delete" => 2,
                );
                $sub_domain_user = $sub_domain_common->retriever("controllers","user_id,id",$sql,$data);
                if ($sub_domain_user){
                    $update_sql = "authorize_token = :authorize_token where user_id = :user_id";
                    $update_sql_data = array(
                        ":user_id" => $sub_domain_user['user_id'],
                        ":authorize_token" => $user_token
                    );
                    try{
                        $update = $sub_domain_common->modifier("controllers",$update_sql,$update_sql_data);
                        if (!$update){
                            $return_object['errors'][] = "Token update failed for register user";
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }
                }
                $this->common->connection = $original_connection;


            }
            else{
                $return_object['errors'][] = "Sub domain info not found";
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }



            return $return_object;
        }
        function site_authorization($token){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );

            $common = $this->common;
            $time = $common->custom_time();
            $original_connection = $common->connection;
            /// destroy sub domain session if db session exist
            $common->connection = $common->main_domain_connection;
            $main_domain_common = $common;
            $main_domain_retriever = $this->retriever;

            /// get token info
            $token_sql = "where token = :token and expire >= :expire";
            $token_sql_data = array(
                ":token" => $token,
                ":expire" => $time
            );
            $token_info = $main_domain_common->retriever("authorize_tokens","*",$token_sql,$token_sql_data);
            if ($token_info){
                $user_id = $token_info['user_id'];
                $sub_domain_info = $main_domain_retriever->sub_domain_info(sub_domain);
                if ($sub_domain_info){
                    /// check this user id is valid into main domain db
                    $valid_sql = "where user_id = :user and active != :active";
                    $valid_sql_data = array(
                        ":user" => $user_id,
                        ":active" => 2,
                    );
                    $valid = $main_domain_common->retriever("controllers","*",$valid_sql,$valid_sql_data);
                    if ($valid){
                        if ($valid['active'] == 0){
                            $return_object['messages'][] = "You are now inactive";
                        }
                        else{
                            /// set sub domain db
                            $sub_domain_connection = $common->connection_by_sub_domain($sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password']);
                            if (!$sub_domain_connection){
                                $return_object['errors'][] = "Sub domain connection failed";
                                return $return_object;
                            }
                            else{
                                $common->connection = $sub_domain_connection;
                            }
                            $sub_domain_common = $common;
                            $sub_domain_retriever = new retrieve($common->connection);
                            $sub_domain_passed = new passed($common->connection);
                            // check this user is available before
                            $mobile = $valid['mobile'];
                            $min_mobile = substr($mobile,-10);
                            $sql = " where mobile like :mobile and  active != :delete";
                            $data = array(
                                ":mobile" => "%".$min_mobile,
                                ":delete" => 2,
                            );
                            $check_before = $sub_domain_common->retriever("controllers","user_id,id",$sql,$data);
                            if ($check_before){
                                $_SESSION['logged_user_id'] = $check_before['user_id'];
                                $device_id = $sub_domain_common->assign_device();
                                if ($device_id){
                                    $_SESSION['logged_user_row_id'] = $check_before['id'];
                                    $_SESSION['device'] = $device_id;
                                    $software_info = $sub_domain_retriever->software_info_without_error($sub_domain_retriever->settings_need_false_keys(array(
                                        "basic" => true
                                    )));
                                    $account_map_info = $sub_domain_retriever->accounts_map_info($software_info['accounts_map']);
                                    if ($account_map_info){
                                        $_SESSION['accounts_map'] = $account_map_info['id'];
                                        $_SESSION['accounts_category'] = $account_map_info['accounts_category'];
                                    }
                                    $return_object['status'] = 1;
                                }
                                else{
                                    unset($_SESSION['logged_user_id']);
                                }
                                $return_object['user'] = $sub_domain_common->user_cookies_data();

                            }
                            else{
                                $user_type = $common->id_type_name($user_id);
                                $enrole_basic_info = $sub_domain_retriever->controller_enrol_basic_info($user_type);
                                if (isset($enrole_basic_info['member_id'])){
                                    $member_id = $enrole_basic_info['member_id'];
                                    $_REQUEST['auto_sign_up'] = true;
                                    $_REQUEST['name'] = $valid['name'];
                                    $_REQUEST['member_id'] = $member_id;
                                    $_REQUEST['email'] = $valid['email'];
                                    $_REQUEST['mobile'] = $valid['mobile'];
                                    $_REQUEST['second_contact'] = "";
                                    $_REQUEST['password'] = $common->password_generator();
                                    $_REQUEST['designation'] = "";
                                    $_REQUEST['joining_date'] = "";
                                    $_REQUEST['blood_group'] = "";
                                    $_REQUEST['address'] = "";
                                    $_REQUEST['basic_salary'] = "0";
                                    $_REQUEST['login_schedule_switch'] = 0;
                                    $_REQUEST['login_schedule'] = "";
                                    $_REQUEST['active'] = 1;
                                    $_REQUEST['menu_ids'] = array("all");
                                    $_REQUEST['permission_parts'] = array("all");
                                    $_REQUEST['token_user'] = 1;
                                    $_REQUEST['authorize_token'] = "";

                                    // token user registration for don't copy user in main domain
                                    $_REQUEST['token_user_registration'] = 1;

                                    /// create admin
                                    $admin_create = $sub_domain_passed->add_controller($user_type);
                                    if (isset($admin_create['status'])){
                                        if (!$admin_create['status']){
                                            $return_object['errors'] = $admin_create['errors'];
                                            $return_object['messages'] = $admin_create['messages'];
                                        }
                                        else{
                                            /// update password as root user
                                            $sql = "password = :password where user_id = :user_id";
                                            $sql_data = array(
                                                ":password" => $valid['password'],
                                                ":user_id" => $admin_create['user_id']
                                            );
                                            try{
                                                $update = $sub_domain_common->modifier("controllers",$sql,$sql_data);
                                                if (!$update){
                                                    $return_object['errors'][] = "Password modified failed";
                                                }
                                                else{
                                                    $sql = " where user_id = :user_id";
                                                    $data = array(
                                                        ":user_id" => $admin_create['user_id'],
                                                    );
                                                    $new_user_info = $sub_domain_common->retriever("controllers","user_id,id",$sql,$data);

                                                    /// logged by new user info
                                                    $_SESSION['logged_user_id'] = $admin_create['user_id'];
                                                    $device_id = $sub_domain_common->assign_device();

                                                    if ($device_id){
                                                        $_SESSION['logged_user_row_id'] = $new_user_info['id'];
                                                        $_SESSION['device'] = $device_id;
                                                        $software_info = $sub_domain_retriever->software_info_without_error($sub_domain_retriever->settings_need_false_keys(array(
                                                            "basic" => true
                                                        )));
                                                        $account_map_info = $sub_domain_retriever->accounts_map_info($software_info['accounts_map']);
                                                        if ($account_map_info){
                                                            $_SESSION['accounts_map'] = $account_map_info['id'];
                                                            $_SESSION['accounts_category'] = $account_map_info['accounts_category'];
                                                        }
                                                        $return_object['status'] = 1;
                                                    }
                                                    else{
                                                        unset($_SESSION['logged_user_id']);
                                                    }
                                                }
                                            }catch (Exception $exception){
                                                $return_object['errors'][] = $exception->getMessage();
                                            }
                                        }

                                    }
                                    else{
                                        $return_object['errors'][] = "Automatically admin add failed";
                                    }

                                }
                                else{
                                    $return_object['errors'][] = "Admin member id not defined";
                                }
                            }
//                    $common->sub_domain_session_destroy();
                        }
                    }
                    else{
                        $return_object['messages'][] = "Invalid user";
                    }
                }
                else{
                    $return_object['errors'][] = "Sub domain info not found";
                }

            }
            else{
                $return_object['status'] = 2;
            }

            return $return_object;
        }


        function item_line_total_calculation($item_info,$pos=false,$with_offer_price=true){
            $line_total_data = array(
                "line_total" => 0,
                "rate" => 0,
                "quantity" => 0,
                "labor_cost" => 0,
                "commission" => 0,
                "vat" => 0,
                "grand_total" => 0,
                "discount" => 0,
                "name" => 0,
                "bonus_quantity" => 0,
                "bonus_amount" => 0,
                "bonus_id" => 0,
                "cash_back" => 0,
            );
            /// line total calculation
            $rate = $item_info['rate'];
            if ($pos and !$with_offer_price){
                $selling_price = $item_info['selling_price'];
                $rate = $selling_price;
            }

            $quantity = $item_info['quantity'];
            $flat_quantity = $item_info['flat_quantity'];
            $line_total = $this->common->amount($quantity * $rate);

            $line_total_data['line_total'] = $line_total;
            $line_total_data['quantity'] = $quantity;
            $line_total_data['rate'] = $rate;
            $line_total_data['name'] = $item_info['name'];

            /// bonus calculation
            $bonus_rule = $item_info['bonus_rule'];
            $bonus_quantity = 0;
            $bonus_amount = 0;
            $bonus_id = 0;
            if ($bonus_rule){
                $bonus_id = $bonus_rule['id'];
                if ($bonus_rule['bonus_category'] == "ratio"){
                    $number_of_stage = 0;
                    $depend_on_amount = $bonus_rule['sale_quantity'];
                    $bonus_type = $bonus_rule['bonus_type'];

                    if ($this->common->is_divisional($quantity,$depend_on_amount)){
                        $number_of_stage = floor($quantity / $depend_on_amount);
                    }

                    if ($bonus_type == "quantity"){

                        $bonus_quantity = $number_of_stage * $bonus_rule['amount'];
                        $bonus_amount = $bonus_quantity * $rate;
                    }
                    else{
                        $bonus_amount = $number_of_stage * $bonus_rule['amount'];
                    }

                }
                else{
                    $bonus_type = $bonus_rule['bonus_type'];

                    if ($bonus_type == "quantity"){
                        $bonus_quantity = $bonus_rule['amount'];
                        $bonus_amount = $bonus_quantity * $rate;
                    }
                    else{
                        $bonus_amount = $bonus_rule['amount'];
                    }
                }
            }

            if ($bonus_quantity){
                $line_total_data['line_total'] += $bonus_amount;
            }

            $line_total_data['bonus_quantity'] = $bonus_quantity;
            $line_total_data['bonus_amount'] = $bonus_amount;
            $line_total_data['bonus_id'] = $bonus_id;
            //labor cost
            $labor_cost_amount = $item_info['labor_cost_amount'];
            $labor_cost_type = $item_info['labor_cost_type'];
            if ($labor_cost_type == "percent"){
                $labor_cost_amount = ($line_total * $labor_cost_amount) / 100;
            }
            else{
                $labor_cost_amount = $flat_quantity * $labor_cost_amount;
            }
            $labor_cost_amount = $this->common->amount($labor_cost_amount);
            $line_total_data['labor_cost'] = $labor_cost_amount;

            //vat
            $vat_amount = $item_info['vat_amount'];
            $vat_type = $item_info['vat_type'];
            if ($vat_type == "percent"){
                $vat_amount = ($line_total * $vat_amount) / 100;
            }
            $vat_amount = $this->common->amount($vat_amount);
            $line_total_data['vat'] = $vat_amount;

            //commission
            $commission_amount = $item_info['commission_amount'];
            $commission_type = $item_info['commission_type'];
            if ($commission_type == "percent"){
                $commission_amount = ($line_total * $commission_amount) / 100;
            }
            else{
                $commission_amount = $flat_quantity * $commission_amount;
            }
            $commission_amount = $this->common->amount($commission_amount);
            $line_total_data['commission'] = $commission_amount;
            $grand_line_total = ($line_total + $labor_cost_amount + $vat_amount) - $commission_amount;
            $line_total_data['grand_total'] = $grand_line_total;
            $line_total_data['cash_back'] = $grand_line_total * $item_info['cash_back'] / 100;

            // line discount
            if ($pos and $with_offer_price and $item_info['selling_price'] > 0){
                $selling_price_calculation = $this->item_line_total_calculation($item_info,$pos,false);
                $selling_price_grand_total = $selling_price_calculation['grand_total'];
                $line_discount = $selling_price_grand_total - $grand_line_total;
                $line_total_data['discount'] = $line_discount;

            }
            return $line_total_data;


        }
        function invoice_bill_items_of_form($pos=false){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this->common;
            $branch_id = $common->logged_branch_id();
            if (isset($_REQUEST['document_branch_id'])){
                $branch_id = $_REQUEST['document_branch_id'];
            }
            $document_type = $_REQUEST['document_type'];
            $logged_user_type = $common->logged_user_type();
            $validation = $this->validator->invoice_bill_items_validator();
            if (!$validation['status']){
                $messages = $validation['messages'];
                $errors = $validation['errors'];
                $return_object['errors'] = $errors;
                $return_object['messages'] = $messages;

            }
            else{
//                $invoice_bill_items = array();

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


//                $return_object['errors'][] = "test";
                $item_ids = $_REQUEST['item_id'];
                $item_quantities = $_REQUEST['quantity'];
                $item_units = $_REQUEST['item_unit'];
                $item_rates = $_REQUEST['rate'];
                $item_commissions = $_REQUEST['commission'];
                $item_commission_types = array();

                if (isset($_REQUEST['commission_type'])){
                    $item_commission_types = $_REQUEST['commission_type'];
                }
                $item_labor_cost_types = array();
                if (isset($_REQUEST['labor_cost_type'])){
                    $item_labor_cost_types = $_REQUEST['labor_cost_type'];
                }

                $item_labor_cost_amounts = array();
                if (isset($_REQUEST['labor_cost_amount'])){
                    $item_labor_cost_amounts = $_REQUEST['labor_cost_amount'];
                }

                $item_vat_amounts = array();
                if (isset($_REQUEST['vat_amount'])){
                    $item_vat_amounts = $_REQUEST['vat_amount'];
                }

                $item_vat_types = array();
                if (isset($_REQUEST['vat_type'])){
                    $item_vat_types = $_REQUEST['vat_type'];
                }
                $item_tax_account_ids = array();
                if (isset($_REQUEST['tax_account_id'])){
                    $item_tax_account_ids = $_REQUEST['tax_account_id'];
                }

                $item_id_list = array();

                /// record invoice_bill items as object
                $invoice_bill_item_list = array();
                foreach ($item_ids as $i => $item_id){
                    $item_id_list[] = "'".$item_id."'";
                    $quantity = $item_quantities[$i];
                    $unit_id = $item_units[$i];
                    $rate = $item_rates[$i];
                    $commission = $item_commissions[$i];
                    $invoice_bill_item_list[] = array(
                        "quantity" => $quantity,
                        "unit_id" => $unit_id,
                        "item_id" => $item_id,
                        "rate" => $rate,
                        "commission" => $commission
                    );
                    if (isset($item_vat_amounts[$i])){
                        $invoice_bill_item_list['vat_amount'] = $item_vat_amounts[$i];
                    }
                    if (isset($item_vat_types[$i])){
                        $invoice_bill_item_list['vat_type'] = $item_vat_types[$i];
                    }
                    if (isset($item_commission_types[$i])){
                        $invoice_bill_item_list['commission_type'] = $item_commission_types[$i];
                    }
                    if (isset($item_labor_cost_amounts[$i])){
                        $invoice_bill_item_list['labor_cost_amount'] = $item_labor_cost_amounts[$i];
                    }
                    if (isset($item_labor_cost_types[$i])){
                        $invoice_bill_item_list['labor_cost_type'] = $item_labor_cost_types[$i];
                    }
                    if (isset($item_tax_account_ids[$i])){
                        $invoice_bill_item_list['tax_account_id'] = $item_tax_account_ids[$i];
                    }
                }
                ///first get all item for real information
                $item_id_join = join(",",$item_id_list);
                $item_sql = "left join items on items.item_id = branch_items.item_id  
                left join item_units on item_units.id = items.default_unit_id 
                where branch_items.item_id in ($item_id_join) group by branch_items.item_id";
                $item_sql_data = array();
                $item_columns = "items.*,branch_items.stock,item_units.unit_name,items.first_in_first_out";
                $find_items = $this->common->retriever("branch_items",$item_columns,$item_sql,$item_sql_data,true);

                /// get all item units  of this document items
                $item_units_sql = "where item_id in ($item_id_join)";
                $item_units_sql_data = array();
                $item_units_data = $common->retriever("item_units","*",$item_units_sql,$item_units_sql_data,true);

                // bonus rules
                $bonus_rules_sql = "left join items on items.item_id = item_promotion_rules.item_id 
                where item_promotion_rules.item_id in($item_id_join) and item_promotion_rules.active != :delete and items.start_time <= :time_1 and items.end_time >= :time_2 ";
                $bonus_rules = $common->retriever("item_promotion_rules","item_promotion_rules.*",$bonus_rules_sql,array(
                    ":delete" => 2,
                    ":time_1" => $common->custom_time(),
                    ":time_2" => $common->custom_time(),
                ),true);

                $full_info_of_items = array();
                $items_data_for_purchase_price = array();
                $items_data_for_average_price = array();
                foreach ($invoice_bill_item_list as $invoice_bill_item_info){
                    $item_id = $invoice_bill_item_info['item_id'];
                    $filter_keys = array(
                        "item_id" => $item_id
                    );
                    $item = $common->filter_in_array($find_items,$filter_keys,false);
                    /// if invoice_bill item info and find item info matched
                    if ($item){
                        $item_info = $item;
                        $item_name = $item['name'];

                        $merge_item_info = $invoice_bill_item_info;
                        $merge_item_info['offer_price'] = $item_info['offer_price'];
                        $merge_item_info['selling_price'] = $item_info['selling_price'];
                        $merge_item_info['name'] = $item_info['name'];


                        $item_full_info_object = array_merge(array(),$invoice_bill_item_info);
                        $item_full_info_object['tax_account_id'] = $item_info['tax_account_id'];
                        $item_full_info_object['weight_per_unit'] = $item_info['weight_per_unit'];
                        if (isset($invoice_bill_item_info['tax_account_id'])){
                            $item_full_info_object['tax_account_id'] = $invoice_bill_item_info['tax_account_id'];
                        }

                        $stock = $item['stock'];
                        $unit_id = $invoice_bill_item_info['unit_id'];
                        $quantity = $invoice_bill_item_info['quantity'];
                        try{
                            $this_item_units = $common->filter_in_array($item_units_data,$filter_keys);
                            if (!$this_item_units){
                                $return_object['errors'][] = "Item units data not found";
                            }
                            $quantity_as_default_unit = $common->item_unit_quantity($quantity,$unit_id,$item_id,"default",$this_item_units);
                            $item_full_info_object['flat_quantity'] = $quantity_as_default_unit;
                            $items_data_for_purchase_price[] = array(
                                "item_id" => $item_id,
                                "quantity" => $quantity_as_default_unit,
                            );
                            $items_data_for_average_price[] = $item_id;



                            /// validation off when data from sync
                            if ($document_type == "invoice"){
                                if ($stock == 0){
                                    $return_object['messages'][] = "Stock out of ".$item_name;
                                }
                                elseif($stock < $quantity_as_default_unit){
                                    $unit_name = $item['unit_name'];
                                    $return_object['messages'][] = "Quantity not more than $stock $unit_name"." of ".$item_name;
                                }
                            }


                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage()." of ".$item_name;
                        }

                        // labor cost
                        $labor_cost_amount = $item_info['sale_labor_cost_amount'];
                        $labor_cost_type = $item_info['sale_labor_cost_type'];
                        if ($document_type == "bill"){
                            $labor_cost_amount = $item_info['purchase_labor_cost_amount'];
                            $labor_cost_type = $item_info['purchase_labor_cost_type'];
                        }

                        if (isset($invoice_bill_item_info['labor_cost_amount'])){
                            $labor_cost_amount = $invoice_bill_item_info['labor_cost_amount'];
                        }
                        if (isset($invoice_bill_item_info['labor_cost_type'])){
                            $labor_cost_type = $invoice_bill_item_info['labor_cost_type'];
                        }

                        $merge_item_info['labor_cost_amount'] = $labor_cost_amount;
                        $merge_item_info['labor_cost_type'] = $labor_cost_type;

                        $item_full_info_object['labor_cost_amount'] = $labor_cost_amount;
                        $item_full_info_object['labor_cost_type'] = $labor_cost_type;


                        // vat
                        $vat_amount = $item_info['vat_amount'];
                        $vat_type = $item_info['vat_type'];

                        if (isset($invoice_bill_item_info['vat_amount'])){
                            $vat_amount = $invoice_bill_item_info['vat_amount'];
                        }
                        if (isset($invoice_bill_item_info['vat_type'])){
                            $vat_type = $invoice_bill_item_info['vat_type'];
                        }


                        $item_full_info_object['vat_amount'] = $vat_amount;
                        $item_full_info_object['vat_type'] = $vat_type;

                        $merge_item_info['vat_amount'] = $vat_amount;
                        $merge_item_info['vat_type'] = $vat_type;
                        $merge_item_info['flat_quantity'] = $item_full_info_object['flat_quantity'];


                        // commission
                        $commission_amount = $invoice_bill_item_info['commission'];
                        $commission_type = $item_info['sale_commission_type'];
                        if ($document_type == "bill"){
                            $commission_type = $item_info['purchase_commission_type'];
                        }

                        if (isset($invoice_bill_item_info['commission_type'])){
                            $commission_type = $invoice_bill_item_info['commission_type'];
                        }

                        $item_full_info_object['commission_amount'] = $commission_amount;
                        $item_full_info_object['commission_type'] = $commission_type;

                        $merge_item_info['commission_amount'] = $commission_amount;
                        $merge_item_info['commission_type'] = $commission_type;

                        $from_recognition = false;
                        if (isset($_REQUEST['from_recognition'])){
                            $from_recognition = true;
                        }
                        if ($from_recognition){
                            $merge_item_info['commission_amount'] = 0;
                            $merge_item_info['vat_amount'] = 0;
                            $merge_item_info['labor_cost_amount'] = 0;
                        }

                        /// if bonus available
                        $rule_of_bonus = array();
                        $merge_item_info['cash_back'] = 0;
                        if ($document_type == "invoice"){
                            $merge_item_info['cash_back'] = $item_info['cash_back'];
                            if ($item_info['promotion_status']){
                                $item_bonus_rules = $common->filter_in_array($bonus_rules,array(
                                    "item_id" => $item_id
                                ));
                                if ($item_bonus_rules){
                                    if ($item_info['promotion_category'] == "manual"){
                                        $item_bonus_rules = $common->aasort_by_order($item_bonus_rules,"sale_quantity","desc");

                                        foreach ($item_bonus_rules as $rule){
                                            if ($rule['sale_quantity'] <= $quantity){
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
                        }

                        $merge_item_info['bonus_rule'] = $rule_of_bonus;

                        $line_calculation = $this->item_line_total_calculation($merge_item_info,$pos);
                        $item_full_info_object['line_total'] = $line_calculation['line_total'];
                        $item_full_info_object['labor_cost'] = $line_calculation['labor_cost'];
                        $item_full_info_object['commission'] = $line_calculation['commission'];
                        $item_full_info_object['vat'] = $line_calculation['vat'];
                        $item_full_info_object['offer_discount'] = $line_calculation['discount'];
                        $item_full_info_object['name'] = $line_calculation['name'];
                        $item_full_info_object['bonus_quantity'] = $line_calculation['bonus_quantity'];
                        $item_full_info_object['bonus_amount'] = $line_calculation['bonus_amount'];
                        $item_full_info_object['bonus_id'] = $line_calculation['bonus_id'];
                        $item_full_info_object['cash_back'] = $line_calculation['cash_back'];
                        $item_full_info_object['cash_back_percent'] = $merge_item_info['cash_back'];
                        /// grand line total
                        $grand_line_total = $line_calculation['grand_total'];
                        $rate_per_unit = 0;
                        if ($common->is_divisional($grand_line_total,$quantity)){
                            $rate_per_unit = $grand_line_total / $quantity;
                        }
                        $grand_line_total = $this->common->amount($grand_line_total);
                        $rate_per_unit = $this->common->amount($rate_per_unit);
                        $item_full_info_object['grand_line_total'] = $grand_line_total;
                        $item_full_info_object['rate_per_unit'] = $rate_per_unit;
                        $full_info_of_items[] = $item_full_info_object;

                    }
                    else{
                        $return_object['errors'][] = "item not matched with branch items";
                    }
                }

                if ($document_type == "invoice"){
                    $purchase_price_of_items_by_branch = new multiple_branches_document_base_stock_update(array(
                        array(
                            "branch_id" => $branch_id,
                            "items" => $items_data_for_purchase_price
                        )
                    ),$common->connection);
                    $return_object['errors'] = array_merge($return_object['errors'],$purchase_price_of_items_by_branch->errors);
                    $purchase_price_of_items = $common->filter_in_array($purchase_price_of_items_by_branch->purchase_price_of_items,array(
                        "branch_id" => $branch_id
                    ));

                    $average_price_of_items_by_branch = new multiple_branches_average_price_assign(array(
                        array(
                            "branch_id" => $branch_id,
                            "items" => $items_data_for_average_price
                        )
                    ),$common->connection);
                    $return_object['errors'] = array_merge($return_object['errors'],$average_price_of_items_by_branch->errors);
                    $average_price_of_items = $common->filter_in_array($average_price_of_items_by_branch->average_price_data(),array(
                        "branch_id" => $branch_id
                    ));


                    foreach ($find_items as $index => $item){
                        $full_item_info = $full_info_of_items[$index];
                        $purchase_price_data = array();
                        $purchase_price = 0;
                        $item_id = $item['item_id'];
                        $first_in_first_out = $item['first_in_first_out'];
                        if ($first_in_first_out){
                            $filter = $common->filter_in_array($purchase_price_of_items,array(
                                "item_id" => $item_id
                            ));
                            foreach ($filter as $price_info){
                                $purchase_price_data[] = array(
                                    "purchase_rate" => $price_info['purchase_rate'],
                                    "flat_quantity" => $price_info['flat_quantity'],
                                    "mode" => "First in first out",
                                );
                                $purchase_price += $price_info['purchase_rate'] * $price_info['flat_quantity'];
                            }
                            $full_info_of_items[$index]['purchase_price_data'] = $purchase_price_data;
                        }
                        else{
                            $filter = $common->filter_in_array($average_price_of_items,array(
                                "item_id" => $item_id
                            ));
                            foreach ($filter as $price_info){
                                $purchase_price_data[] = array(
                                    "purchase_rate" => $price_info['average_rate'],
                                    "flat_quantity" => $full_item_info['flat_quantity'],
                                    "mode" => "Average",
                                );
                                $purchase_price += $price_info['average_rate'] * $full_item_info['flat_quantity'];
                            }
                            $full_info_of_items[$index]['purchase_price_data'] = $purchase_price_data;
                        }
                        $full_info_of_items[$index]['line_purchase_price'] = $purchase_price;

                    }

                }

                $return_object['data'] = $full_info_of_items;
            }
            if (!$this->common->error_in_object($return_object)){
                $return_object['status'] = 1;

            }
            return $return_object;

        }
        function invoice_bill_items_adjustment_data(){
            $common = $this->common;
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $ware_house_ids = array();
            $logged_branch_id = $common->logged_branch_id();
            $document_row_id = $_REQUEST['document_row_id'];
            $invoice_bill_items = $this->retriever->invoice_bill_items($document_row_id,false);
            $item_ids = $_REQUEST['item_id'];
            $join_item_ids = $common->sql_in_maker($item_ids);
            $sql = "left join items on items.item_id = branch_items.item_id 
                where branch_items.item_id in($join_item_ids) and branch_items.branch_id = :branch_id";
            $branch_items = $common->retriever("branch_items","branch_items.*,items.default_unit_id",$sql,array(
                ":branch_id" => $logged_branch_id,
            ),true);
            $stock_out_data = array();
            $adjustment_data = array();
            $return_adjustment_data = array();
            $return_data = array();

            if ($branch_items){
                foreach ($item_ids as $index => $item_id){
                    $sl = $index+1;
                    $process = false;

                    if (isset($_REQUEST[$item_id."_stock_out_select"])){
                        $process = true;
                    }

                    if (isset($_REQUEST[$item_id.'_return_quantity'])){
                        if ($_REQUEST[$item_id.'_return_quantity'] and isset($_REQUEST[$item_id."_return_select"])){
                            $return_data[] = array(
                                "item_id" => $item_id,
                                "quantity" => $_REQUEST[$item_id.'_return_quantity'],
                                "remarks" => $_REQUEST[$item_id.'_remarks'],
                            );
                        }
                    }


                    if ($process){
                        $centers = array();
                        $center_quantities = array();
                        if (isset($_REQUEST[$item_id."_stock_out_center"])){
                            $centers = $_REQUEST[$item_id."_stock_out_center"];
                        }

                        if (isset($_REQUEST[$item_id."_stock_out_quantity"])){
                            $center_quantities = $_REQUEST[$item_id."_stock_out_quantity"];
                        }

                        $item_data = array();
                        foreach ($centers as $center_index => $center){
                            $center_type = "delivery_center";
                            $center_id = $logged_branch_id;
                            if ($center != "delivery_center"){
                                $center_type = "ware_house";
                                $center_id = $center;
                                $ware_house_ids[] = $center_id;
                            }
                            $quantity = $center_quantities[$center_index];
                            $item_data[] = array(
                                "center_type" => $center_type,
                                "center_id" => $center_id,
                                "quantity" => $quantity,
                            );

                        }
                        if ($item_data){
                            $stock_out_data[$item_id] = $item_data;
                        }

                    }

                }
            }
            else{
                $return_object['errors'][] = "Branch items not found";
            }
            $ware_houses = $this->retriever->ware_houses();
            if (isset($ware_houses['find_data'])){
                $ware_houses = $ware_houses['find_data'];
            }
            else{
//                $return_object['errors'][] = "Warehouse data not found";
            }

            $items_units = $common->retriever("item_units","*","where item_id in($join_item_ids)",array(),true);
            if (!$items_units){
                $return_object['errors'][] = "Item units not found";
            }

            if (!$common->error_in_object($return_object)){
                foreach ($stock_out_data as $item_id => $out_info){
                    $invoice_bill_item = $common->filter_in_array($invoice_bill_items,array(
                        "item_id" => $item_id
                    ),false);
                    if ($invoice_bill_item){
                        $delivered_quantity = $invoice_bill_item['delivered_quantity'];
                        $item_name = $invoice_bill_item['name'];
                        $adjustment_unit = $invoice_bill_item['unit_id'];
                        $return_quantity = $invoice_bill_item['return_quantity'];
                        $flat_quantity = $invoice_bill_item['flat_quantity'];
                        $bonus_quantity = $invoice_bill_item['bonus_quantity'];
                        $adjustable_quantity = $flat_quantity + $bonus_quantity - ($delivered_quantity);

                        $item_units = $common->filter_in_array($items_units,array(
                            "item_id" => $item_id
                        ));
                        if ($item_units){
                            $item_total_quantity = 0;
                            foreach ($out_info as $center_info){
                                $item_total_quantity += $center_info['quantity'];
                                $center_type = $center_info['center_type'];
                                $center_quantity = $center_info['quantity'];
                                $center_id = $center_info['center_id'];
                                if ($center_type == "delivery_center"){
                                    $stock_info = $common->filter_in_array($branch_items,array(
                                        "item_id" => $item_id
                                    ),false);
                                    if ($stock_info){
                                        try {
                                            $flat_center_quantity = $common->item_unit_quantity($center_quantity,$adjustment_unit,$item_id,"default",$item_units);
                                            if ($stock_info['stock'] < $flat_center_quantity){
                                                $return_object['messages'][] = "Stock out of $item_name in delivery center";
                                            }
                                            else{
                                                $adjustment_data[] = array(
                                                    "item_id" => $item_id,
                                                    "document_row_id" => $document_row_id,
                                                    "center_type" => "delivery_center",
                                                    "center_id" => $center_id,
                                                    "quantity" => $center_quantity,
                                                    "flat_quantity" => $flat_center_quantity,
                                                    "unit_id" => $adjustment_unit,
                                                );
                                            }

                                        }catch (Exception $exception){
                                            $return_object['errors'][] = $exception->getMessage();
                                        }

                                    }
                                    else{
                                        $return_object['errors'][] = "Stock info not found of $item_name";
                                    }
                                }
                                else{

                                    try {
                                        $flat_center_quantity = $common->item_unit_quantity($center_quantity,$adjustment_unit,$item_id,"default",$item_units);
                                        $warehouse_info = $common->filter_in_array($ware_houses,array(
                                            "user_id" => $center_id
                                        ),false);
                                        if ($warehouse_info){
                                            $adjustment_data[] = array(
                                                "item_id" => $item_id,
                                                "document_row_id" => $document_row_id,
                                                "center_type" => strtolower($warehouse_info['center_type']),
                                                "center_id" => $center_id,
                                                "quantity" => $center_quantity,
                                                "flat_quantity" => $flat_center_quantity,
                                                "unit_id" => $adjustment_unit,
                                            );
                                        }
                                        else{
                                            $return_object['errors'][] = "Warehouse info not found of $item_name";
                                        }


                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }
                                }
                            }
                            try {
                                $adjustment_flat_quantity = $common->item_unit_quantity($item_total_quantity,$adjustment_unit,$item_id,"default",$item_units);
                                if ($adjustment_flat_quantity > $adjustable_quantity){
                                    $return_object['messages'][] = "Too more adjustments in $item_name";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }

                        }
                        else{
                            $return_object['errors'][] = $item_name. " item units not found";
                        }

                    }
                    else{
                        $return_object['errors'][] = "Invoice bill item info not found by stock out data";
                    }
                }
                foreach ($return_data as $item){
                    $item_id = $item['item_id'];
                    $quantity = $item['quantity'];
                    $filter_invoice_bill_item = $common->filter_in_array($invoice_bill_items,array(
                        "item_id" => $item_id
                    ),false);
                    if ($filter_invoice_bill_item){
                        $item_units = $common->filter_in_array($items_units,array(
                            "item_id" => $item_id
                        ));
                        $unit_id = $filter_invoice_bill_item['unit_id'];
                        try {
                            $flat_quantity = $common->item_unit_quantity($quantity,$unit_id,$item_id,"default",$item_units);
                            $returnable_quantity = $filter_invoice_bill_item['delivered_quantity'] - $filter_invoice_bill_item['return_quantity'];
                            if ($flat_quantity > $returnable_quantity){
                                $returnable_quantity_by_unit = $common->item_unit_quantity($returnable_quantity,$filter_invoice_bill_item['default_unit_id'],$item_id,$unit_id,$item_units);
                                $return_object['messages'][] = "Return quantity not more than $returnable_quantity_by_unit of ".$filter_invoice_bill_item['name'];
                            }
                            else{
                                $return_adjustment_data[] = array(
                                    "item_id" => $item_id,
                                    "quantity" => $quantity,
                                    "unit_id" => $filter_invoice_bill_item['unit_id'],
                                    "document_row_id" => $filter_invoice_bill_item['document_row_id'],
                                    "remarks" => $item['remarks'],
                                    "flat_quantity" => $flat_quantity,
                                    "rate" => $filter_invoice_bill_item['rate'],
                                );
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                    }
                    else{
                        $return_object['errors'][] = "Invoice bill item not found";
                    }
                }

            }

            /// validate quantity field
            $rules = [
                '*.quantity'            => 'required|numeric|positive_number',
            ];
            try{
                if ($adjustment_data){
                    $validation = $this->validator->validate($rules,[],$adjustment_data);

                    if (!$validation->status){
                        $return_object['messages'][] = "Adjustment data error";
                        $return_object['messages'] = array_merge($return_object['messages'],$validation->messages);
                    }
                }

                if ($return_adjustment_data){
                    $validation = $this->validator->validate($rules,[],$return_adjustment_data);
                    if (!$validation->status){
                        $return_object['messages'][] = "Return adjustment data error";
                        $return_object['messages'] = array_merge($return_object['messages'],$validation->messages);
                    }
                }

            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            $return_object['adjustment_data'] = $adjustment_data;
            $return_object['return_adjustment_data'] = $return_adjustment_data;

            if ($return_adjustment_data){
                $return_ware_house = $this->retriever->return_ware_house_info();
                if (!$return_ware_house){
                    $return_object['messages'][] = "(Return warehouse) not found";
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }



        function document_deleter($document_id,$document_sub_type,$support_document_validation=true){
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

            /// reverse calculate accounts ending balance
            try{
                /// document info
                $simple_document_info = $common->retriever("documents","*","where document_id = :document_id",array(
                    ":document_id" => $document_id
                ));

                if ($simple_document_info){
                    if ($simple_document_info['active'] == 3){
                        $return_object['messages'][] = "Already deleted";
                        return $return_object;
                    }
                    else if ($simple_document_info['delivery_status'] == 'delivered' and $simple_document_info['type_option'] == "courier"){
                        $return_object['messages'][] = "Not deletable. Because delivered";
                        return $return_object;
                    }

                    $settings_instance = new Setting($common->connection);
                    $settings_instance->update_property();

                    $document_type_option_id = 0;
                    if ($simple_document_info['type_option'] == 'courier'){
                        $document_type_option_id = 1;
                    }
                    elseif ($simple_document_info['type_option'] == 'merchant'){
                        $document_type_option_id = 42;
                    }
                    elseif ($simple_document_info['type_option'] == 'rider'){
                        $document_type_option_id = 43;
                    }



                    $account_manager = new AccountsDeleteAdjustment($this->common->connection,$document_id,$simple_document_info['branch_id'],$document_type_option_id);
                    $result = $account_manager->execute();
                    if (!$result->status){
                        $return_object = $this->common->merge_return_objects($return_object,$result->conclusion());
                    }
                    else{
                        // deactivate this document data
                        $delete_sql = "active=:active where document_id = :document_id";
                        $delete_sql_data = array(
                            ":document_id" => $document_id,
                            ":active" => 2
                        );
                        $document_delete = $common->modifier("documents",$delete_sql,$delete_sql_data);
                        if (!$document_delete){
                            $return_object['errors'][] = "Document delete error";
                        }
                        else{
                            $action = "delete_".$document_sub_type;
                            $add_activity = $common->add_activities($action,$document_id);
                            if (!$add_activity){
                                $return_object['errors'][] = "Activity not added";
                            }
                            $return_object['status'] = 1;


                            $return_object['document_row_id'] = $simple_document_info['id'];
                        }
                    }

                }

            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }


            return $return_object;
        }


        function tags_deleter(){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            try{
                if (isset($_REQUEST['tags'])){
                    $tags = $_REQUEST['tags'];
                    if (gettype($tags) != "array"){
                        $tags = explode(",",$_REQUEST['tags']);
                    }

                    $sql = "active=:active where id=:id";
                    if (isset($_REQUEST['delete_by_tag'])){
                        $sql = "active=:active where tag=:id";
                    }
                    $delete_data = array();
                    $controller_type = $this->common->logged_user_type();
                    $logged_user_id = $this->common->logged_user_id();
                    if ($controller_type == "seller"){
                        $sql .= " and user_id = :user_id ";
                    }
                    foreach ($tags as $tag_id){

                        if ($controller_type == "seller"){
                            $delete_data[] = array(
                                ":active" => 2,
                                ":id" => $tag_id,
                                ":user_id" => $logged_user_id,
                            );
                        }
                        else{
                            $delete_data[] = array(
                                ":active" => 2,
                                ":id" => $tag_id
                            );
                        }


                    }

                    $delete = $this->common->modifier("tags",$sql,$delete_data,true);
                    if (!$delete){
                        $return_object['errors'][] = "Tags delete failed";
                    }
                    else{
                        $return_object['status'] = 1;
                    }
                }
                else{
                    $return_object['errors'][] = "Tags empty";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }
            return $return_object;
        }

    }
    class accounts_other{
        function remove_default_map($map_id){
            return (new AccountsDefaultMap())->remove_default_map($map_id)->conclusion();
        }
        function remove_map($map_id){
            return (new AccountHeadMap())->remove_map($map_id)->conclusion();
        }
        function document_type_options(){
            $debugger = new Debugger();
            $debugger->status = 1;
            $debugger->data = (new DocumentType())->get_type_options();
            return $debugger->conclusion();
        }
        function document_types(){
            $debugger = new Debugger();
            $debugger->status = 1;
            $debugger->data = (new DocumentType())->document_types;
            return $debugger->conclusion();
        }
        function accounts_requirement_backup(){
            return (new ExportAccountsRequirement())->export()->conclusion();
        }
    }
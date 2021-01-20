<?php
    require_once(project_root."/controllers/installer/db-config.php");
    use Rah\Danpu\Dump;
    use Rah\Danpu\Import;
    use DeviceDetector\DeviceDetector;
    use DeviceDetector\Parser\Device\DeviceParserAbstract;
    class common extends db
    {
        protected $host_of_db;
        protected $name_of_db;
        protected $name_of_db_user;
        protected $password_of_user;
        public $connection;
        public $main_domain_connection;
        public $sub_domain_connection;
        public $connection_status = 1;
        public $initial_data;

        function __construct($connection_object=null)
        {
//            global $db_host, $db_name, $db_password, $db_user_name;
            $this->host_of_db = $this->db_host;
            $this->name_of_db = $this->db_name;
            $this->name_of_db_user = $this->db_user_name;
            $this->password_of_user = $this->db_password;
            if ($this->is_localhost()){
                $local_db_info = new local_db();
                $this->host_of_db = $local_db_info->db_host;
                $this->name_of_db = $local_db_info->db_name;
                $this->name_of_db_user = $local_db_info->db_user_name;
                $this->password_of_user = $local_db_info->db_password;
            }
            elseif ($_SERVER['HTTP_HOST'] == "digitcare.xyz" and $this->is_online_host()){
                $test_db_info = new online_test_db();
                $this->host_of_db = $test_db_info->db_host;
                $this->name_of_db = $test_db_info->db_name;
                $this->name_of_db_user = $test_db_info->db_user_name;
                $this->password_of_user = $test_db_info->db_password;
            }
            

            $this->initial_data = new initial_data();
            /// main domain connection
            try {
                $main_domain_pdo = new PDO("mysql:host=$this->host_of_db;dbname=$this->name_of_db", $this->name_of_db_user, $this->password_of_user);
//                $pdo->exec("set names utf8");
//                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->main_domain_connection = $main_domain_pdo;
                $this->connection = $this->main_domain_connection;
            } catch (PDOException $e) {
                $this->connection_status = 0;
//                die("connection off");
            }
            $sub_domain = $this->sub_domain();
            if ($sub_domain){
                $sub_domain_info = $this->sub_domain_info($sub_domain);
                if ($sub_domain_info){
                    try {
                        $sub_domain_host = $sub_domain_info['db_host'];
                        $sub_domain_db_name = $sub_domain_info['db_name'];
                        $sub_domain_db_user_name = $sub_domain_info['db_user_name'];
                        $sub_domain_db_password = $sub_domain_info['db_password'];
                        $sub_domain_pdo = new PDO("mysql:host=$sub_domain_host;dbname=$sub_domain_db_name", $sub_domain_db_user_name, $sub_domain_db_password);
                        //                $pdo->exec("set names utf8");
                        //                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        $this->sub_domain_connection = $sub_domain_pdo;
                        $this->connection = $this->sub_domain_connection;
                    } catch (PDOException $e) {
                        //                die("connection off");
                    }
                }
                else{
                    die("Sub domain info undefined");
                }

            }

            if ($connection_object){
                $this->connection = $connection_object;
            }


        }
        function vesta_info(){
            return array(
                "domain" => "psoft.win",
                "user" => "admin",
                "password" => "asha9130261",
            );
        }
        function cpanel_info(){
            return array(
                "domain" => "salamnbrothers.com",
                "user" => "salam2brother",
                "password" => "J[m%zn?yyL!u",
            );
        }

        function db_info(){
            $info = array(
                "db_host" => $this->host_of_db,
                "db_name" => $this->name_of_db,
                "db_user_name" => $this->name_of_db_user,
                "db_password" => $this->password_of_user

            );
            $sub_domain = $this->sub_domain();
            if ($sub_domain){
                $sub_domain_info = $this->sub_domain_info($sub_domain);
                if ($sub_domain_info){
                    $info = array(
                        "db_host" => $sub_domain_info['db_host'],
                        "db_name" => $sub_domain_info['db_name'],
                        "db_user_name" => $sub_domain_info['db_user_name'],
                        "db_password" => $sub_domain_info['db_password'],

                    );
                }
                else{
                    throw new Exception("Sub domain info not found for db info()");
                }
            }
            return $info;
        }
        function aasort (&$array, $key) {
            $sorter=array();
            $ret=array();
            reset($array);
            foreach ($array as $ii => $va) {
                $sorter[$ii]=$va[$key];
            }
            asort($sorter);
            foreach ($sorter as $ii => $va) {
                $ret[$ii]=$array[$ii];
            }
            $array=$ret;
        }
        function aasort_by_order ($array,$key,$order="asc") {
            $this->aasort($array,$key);
            if ($order == "desc"){
                $array = array_reverse($array);
            }
            return $array;
        }


        function import_customer_db($sub_domain,$db_host="",$db_user_name="",$db_password="",$db_engine="mysql"){
            $return_object = array(

            );
            /// arrange all information by matching with default
            $retriever = new retrieve($this->connection);
            $software_info = $retriever->software_info_without_error($retriever->settings_need_false_keys(array(
                "basic" => true
            )));
            $db_prefix = $software_info['company_db_prefix'];
            $db_name = $db_prefix."_".$sub_domain;
            if (!$db_user_name){
                $db_user_name = $this->name_of_db_user;
            }
            if (!$db_password){
                $db_password = $this->password_of_user;
            }
            if (!$db_host){
                $db_host = $this->host_of_db;
            }
            // make database
            $original_db_name = $db_name;


            if ($this->is_online_host()){
                $db_name = $sub_domain;
                $original_db_name = $db_name;
                $host_manager = $software_info['host_manager'];
                for ($i = 1; $i >= 0;$i++) {
                    if ($host_manager == "vesta") {
                        $vesta_info = $this->vesta_info();
                        // Server credentials
                        $vst_hostname = $vesta_info['domain'];
                        $vst_username = $vesta_info['user'];
                        $vst_password = $vesta_info['password'];
                        $vst_returncode = 'yes';
                        $vst_command = 'v-add-database';

                        // New Database
                        $username = $db_prefix;// as vesta user name
                        $db_name = $db_name;
                        $db_user = $db_name;
                        $db_pass = $db_password;

                        // Prepare POST query
                        $postvars = array(
                            'user' => $vst_username,
                            'password' => $vst_password,
                            'returncode' => $vst_returncode,
                            'cmd' => $vst_command,
                            'arg1' => $username,
                            'arg2' => $db_name,
                            'arg3' => $db_user,
                            'arg4' => $db_pass
                        );
                        $postdata = http_build_query($postvars);

                        // Send POST query via cURL
                        $curl = curl_init();
                        curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
                        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                        curl_setopt($curl, CURLOPT_POST, true);
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
                        $answer = curl_exec($curl);

                        // Check result
                        if ($answer == 0) {
                            $db_name = $username . "_" . $db_name;
                            $db_user_name = $username . "_" . $db_user;
                            break;
                        } elseif ($answer == 4) {
                            $db_name = $original_db_name . "_" . $i;
                        } else {

                            throw new Exception("Query returned error code: " . $answer . "\n");
                            break;
                        }
                    }
                    elseif($host_manager == "cpanel"){
                        $cpanel_info = $this->cpanel_info();
                        $host_name = $cpanel_info['domain'];
                        $host_user_name = $cpanel_info['user'];
                        $host_user_password = $cpanel_info['password'];
                        try {
                            $cpanel_api = new cpanelAPI($host_user_name,$host_user_password,$host_name);

                            $username = $db_prefix;// as vesta user name
                            $max_length = 63;
                            if (strlen($username."_".$db_name) > $max_length){
                                $prefix_length = strlen($username."_");
                                $net_length = $max_length - $prefix_length;
                                $db_name = substr($db_name,0,$net_length);
                            }
                            $db_user = $db_name;
                            $db_pass = $db_password;

                            //create database
                            $errors = array();
                            $messages = array();
                            $warnings = array();
                            $createdb = $cpanel_api->uapi->Mysql->create_database(array('name' => $username . "_" .$db_name)); //Create the database
                            if ($createdb->errors){
                                $errors = array_merge($errors,$createdb->errors);
                            }
                            if ($createdb->messages){
                                $messages = array_merge($messages,$createdb->messages);
                            }
                            if ($createdb->warnings){
                                $warnings = array_merge($warnings,$createdb->warnings);
                            }

                            //create user
                            $usr = $cpanel_api->uapi->Mysql->create_user(array('name' => $username . "_" .$db_user, 'password' => $db_pass)); //create a user for the new database

                            if ($usr->errors){
                                $errors = array_merge($errors,$usr->errors);
                            }
                            if ($usr->messages){
                                $messages = array_merge($messages,$usr->messages);
                            }
                            if ($usr->warnings){
                                $warnings = array_merge($warnings,$usr->warnings);
                            }

                            $db_exist = 0;
                            if (!$createdb->status){
                                foreach ($errors as $error){
                                    $exist_match = preg_match("/^.*cannot be created because it already exists\.$/",$error);
                                    if ($exist_match){
                                        $db_exist = 1;
                                    }
                                }
                            }

                            //add user
                            $addusr = $cpanel_api->uapi->Mysql->set_privileges_on_database(array('user' => $username . "_" .$db_user, 'database' => $username . "_" .$db_name, 'privileges' => 'ALL'));
                            if ($addusr->errors){
                                $errors = array_merge($errors,$addusr->errors);
                            }
                            if ($addusr->messages){
                                $messages = array_merge($messages,$addusr->messages);
                            }
                            if ($addusr->warnings){
                                $warnings = array_merge($warnings,$addusr->warnings);
                            }

                            $answer = 0;
                            if ($createdb->status and $usr->status and $addusr->status){
                                $answer = 1;
                            }
                            elseif ($db_exist){
                                $answer = 4;
                            }

                            // Check result
                            if ($answer == 1) {
                                $db_name = $username . "_" . $db_name;
                                $db_user_name = $username . "_" . $db_user;
                                break;
                            } elseif ($answer == 4) {
                                $db_name = $i."_".$original_db_name ;
                            } else {
                                $error_message = "";
                                if ($errors){
                                    $error_message .= "Db request errors\n";
                                    $error_message .= join(" \n",$errors);
                                }
                                if ($messages){
                                    $error_message .= "Db request messages\n";
                                    $error_message .= join(" \n",$messages);
                                }
                                if ($warnings){
                                    $error_message .= "Db request warnings\n";
                                    $error_message .= join(" \n",$warnings);
                                }

                                throw new Exception($error_message);
                                break;
                            }
                        }catch (Exception $exception){
                            throw new Exception($exception->getMessage());
                        }

                    }
                    else{
                        throw new Exception("Unknown host manager");
                        break;
                    }
                }

            }
            else{
                for ($i = 1; $i >= 0;$i++){
                    try{
                        $sql = "CREATE DATABASE IF NOT EXISTS ".$db_name;
                        $create_db = $this->connection->exec($sql);
                        if ($create_db){
                            break;
                        }
                        else{
                            $db_name = $original_db_name."_".$i;
                        }
                    }catch (Exception $exception){
                        throw new Exception("Error for database create : ".$exception->getMessage());
                        break;
                    }
                }
            }



            try {
                $dump = new Dump;
                $dump
                    ->file(project_root.'initializer/customer-db/blank_heeshab_db.sql')
                    ->dsn("$db_engine:dbname=$db_name;host=$db_host")
                    ->user($db_user_name)
                    ->pass($db_password)
                    ->tmp(project_root.'initializer/customer-db/tmp');

                new Import($dump);
            } catch (Exception $e) {
                throw new Exception('Import failed with message: ' . $e->getMessage());
            }
            $return_object = array(
                "db_name" => $db_name,
                "db_engine" => $db_engine,
                "db_user_name" => $db_user_name,
                "db_password" => $db_password,
                "db_host" => $db_host
            );

            return $return_object;

        }
        function sub_domain_info($sub_domain,$with_active = false,$from_main_db=false){
            $common = $this;
            $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
            left join referrer_tokens on referrer_tokens.user_id = customer_vendors.user_id 
             where sub_domains.sub_domain = :sub_domain  and customer_vendors.active != :delete ";
            $sql_data = array(
                ":sub_domain" => $sub_domain,
                ":delete" => 2,
            );
            if ($with_active){
                $sql .= " and customer_vendors.active = :active ";
                $sql_data[':active'] = 1;
            }
            $columns = "customer_vendors.*,sub_domains.*,referrer_tokens.token as referral_token";

            $domain_info = $common->retriever("sub_domains",$columns,$sql,$sql_data,false,$this->main_domain_connection);

            if ($domain_info){
                if (!$domain_info['database_update']){
                    die("Database not up to date");
                }
                return $domain_info;
            }
            return array();
        }

        function sub_domain_info_by_customer($customer_id,$with_active = false){
            $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
            left join referrer_tokens on referrer_tokens.user_id = customer_vendors.user_id 
             where sub_domains.customer_id = :customer_id ";
            $sql_data = array(
                ":customer_id" => $customer_id,
            );
            if ($with_active){
                $sql .= " and customer_vendors.active != :active";
                $sql_data[':active'] = 2;
            }
            $columns = "customer_vendors.*,sub_domains.*,referrer_tokens.token as referral_token";
            $domain_info = $this->retriever("sub_domains",$columns,$sql,$sql_data,false,$this->main_domain_connection);
            if ($domain_info){
                if (!$domain_info['database_update']){
                    die("Database not up to date");
                }
                return $domain_info;
            }
            return array();
        }

        function sub_domain(){
            $sub_domain = null;
            /// sub domain always null for single domain app
            return $sub_domain;

            if (isset($_SESSION['sub_domain'])){
                $sub_domain = $_SESSION['sub_domain'];
            }
            else{
                $server_name = $_SERVER['SERVER_NAME'];
                /// remove (www.) if available of this name string
                $server_name = str_replace("www.","",$server_name);
                /// devide name string
                $explode = explode(".",$server_name);
                /// is sub domain available ? if explode count = 3 then its true or false
                if (count($explode) == 3){
                    $sub_domain = $explode[0];
                }

                if ($this->app_sub_domain() == $sub_domain){
                    $sub_domain = null;
                }
                else{
                    if (!$sub_domain){
                        /// check domain adjustment
                        $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
                        where customer_vendors.active != :active and sub_domains.domain = :domain";
                        $domain_adjustment = $this->retriever("sub_domains","sub_domains.*",$sql,array(
                            ":active" => 2,
                            ":domain" => $this->main_domain()
                        ),false,$this->main_domain_connection);

                        if ($domain_adjustment){
                            $sub_domain = $domain_adjustment['sub_domain'];
                            $sub_domain_info = $this->sub_domain_info($sub_domain,false,true);
//                            $_SESSION['sub_domain_info'] = $sub_domain_info;
                            $_SESSION['sub_domain'] = $sub_domain_info['sub_domain'];
                        }
                    }
                    else{
                        $sub_domain_info = $this->sub_domain_info($sub_domain,false,true);
                        if ($sub_domain_info){
                            $_SESSION['sub_domain'] = $sub_domain_info['sub_domain'];
                        }

                    }

                }
            }

            return $sub_domain;
        }

        function app_sub_domain(){
            return "app";
        }
        function is_app_domain(){
            $result = false;
            if ($this->sub_domain() == $this->app_sub_domain()){
                $result = true;
            }
            return $result;
        }

        function is_localhost(){
            $result = false;
            $server_address = $_SERVER['SERVER_ADDR'];
            if ($server_address == "127.0.0.1" or $server_address == "::1" ){
                $result = true;
            }
            else{
                $explode_server_address = explode(".",$server_address);
                if (count($explode_server_address) >= 2){
                    if ($explode_server_address[0].".".$explode_server_address[1] == "192.168"){
                        $result = true;
                    }
                }
            }


            return $result;
        }

        function is_online_host(){
            $result = false;
            if (!$this->is_localhost()){
                $result = true;
            }
            return $result;
        }

        function is_sub_domain_active(){
            $result = false;
            if (isset($_SESSION['sub_domain'])){
                $result = true;
            }
            return $result;
        }
        function domain_adjustment(){
            $result = false;
            $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
                where customer_vendors.active != :active and sub_domains.domain = :domain";
            $domain_adjustment = $this->retriever("sub_domains","sub_domains.*",$sql,array(
                ":active" => 2,
                ":domain" => $this->main_domain()
            ),false,$this->main_domain_connection);
            if ($domain_adjustment){
                $result = $domain_adjustment;
            }

            return $result;
        }

        function is_domain_adjustment(){
            $result = false;
            /// check domain adjustment
            if (isset($_SESSION['is_domain_adjustment'])){
                if ($_SESSION['is_domain_adjustment']){
                    $result = true;
                }
            }
            else{
                $sql = "left join customer_vendors on customer_vendors.user_id = sub_domains.customer_id 
                where customer_vendors.active != :active and sub_domains.domain = :domain";
                $domain_adjustment = $this->retriever("sub_domains","sub_domains.*",$sql,array(
                    ":active" => 2,
                    ":domain" => $this->main_domain()
                ),false,$this->main_domain_connection);
                if ($domain_adjustment){
                    $result = true;
                    $_SESSION['is_domain_adjustment'] = true;
                }
                else{
                    $_SESSION['is_domain_adjustment'] = false;
                }
            }

            return $result;
        }


        function is_main_domain(){
            $result = false;
            $sub_domain = $this->sub_domain();
            if (!$sub_domain){
                if (isset($_SESSION['is_main_domain'])){
                    if ($_SESSION['is_main_domain']){
                        $result = true;
                    }
                }
                else{
                    if (!$this->is_domain_adjustment()){
                        $result = true;
                        $_SESSION['is_main_domain'] = true;
                    }
                    else{
                        $_SESSION['is_main_domain'] = false;
                    }
                }

            }


            return $result;
        }

        function main_domain(){
            $server_name = $_SERVER['SERVER_NAME'];
            /// remove (www.) if available of this name string
            $server_name = preg_replace("/www\./","",$server_name,1);
            /// devide name string
            $explode = explode(".",$server_name);
            /// is sub domain available ? if explode count = 3 then its true or false
            if (count($explode) == 3){
                $sub_domain = $explode[0];
                // remove sub domain part
                $server_name = preg_replace("/".$sub_domain."\./","",$server_name,1);
            }

            if($this->site_port() != 80 && $this->site_port() != 443){
                $server_name .= ":".$this->site_port();
            }
            return $server_name;
        }

        function site_protocol(){
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
            return $protocol;
        }
        function site_port(){
            $port = 80;
            if (isset($_SERVER['SERVER_PORT'])){
                $port = $_SERVER['SERVER_PORT'];
            }

            return $port;
        }


        function sub_domain_session_add($sub_domain,$db_host,$db_name,$db_user_name,$db_password,$referral_token,$db_engine,$force=true){
            if ($this->sub_domain() or $force){
                $_SESSION['sub_domain'] = $sub_domain;
                $_SESSION['db_host'] = $db_host;
                $_SESSION['db_name'] = $db_name;
                $_SESSION['db_user_name'] = $db_user_name;
                $_SESSION['db_password'] = $db_password;
                $_SESSION['db_engine'] = $db_engine;
                $_SESSION['referral_token'] = $referral_token;
            }

        }
        function connection_by_sub_domain($db_host,$db_name,$db_user_name,$db_password){
            $connection = null;
            try {
                $connection = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user_name, $db_password);
            } catch (PDOException $e) {
            }
            return $connection;
        }
        
        function sub_domain_session_destroy(){
            if (isset($_SESSION['sub_domain'])){
                unset($_SESSION['sub_domain']);
                unset($_SESSION['db_host']);
                unset($_SESSION['db_name']);
                unset($_SESSION['db_user_name']);
                unset($_SESSION['db_password']);
                unset($_SESSION['db_engine']);
                unset($_SESSION['referral_token']);
            }

        }
        function date_difference($start_date,$end_date,$format="Minute %i : Seconds %s"){
            $start_date = new DateTime($start_date);
            $end_date = new DateTime($end_date);
            $day_difference = $end_date->diff($start_date)->format($format);
            return $day_difference;
        }
        function age_calculator($birth_date){
            $age = $this->date_difference($birth_date,date("Y-m-d"),"%y,%m,%d");
            $age_data = array();
            $age_parts = explode(",",$age);
            if ($age_parts[0]){
                $age_data[] = $age_parts[0]." Year ";
            }
            if ($age_parts[1]){
                $age_data[] = $age_parts[1]." Month";
            }
            if ($age_parts[2]){
                $age_data[] = $age_parts[2]." Day ";
            }
            return  join(" ",$age_data);
        }

        function next_recurring_date($start_date,$current_date,$days_of_period){
            $day_difference = $this->date_difference($start_date,$current_date);
            $range = ceil($day_difference / $days_of_period);
            if (!$range){
                $range = 1;
            }
            $start_date = $start_date." "."00:00:00";
            $next_date = "0000-00-00";
            for ($i = 1; $i <= $range; $i++){
                $next_date = $this->next_time($days_of_period,0,0,"Y-m-d",$start_date);
                $start_date = $next_date." "."00:00:00";
            }
            return $next_date;
        }

        function custom_time(){
            return date("Y-m-d H:i:s");
        }
        function am_pm_time_format($time){
            $result = 0;
            $explode = explode(" ",$time);
            if (count($explode) == 2){
                $result = $time;
            }
            else{
                $default_format = date("Y-m-d ".$time.":00");
                $result = $this->text_date_time("h:i A",$default_format);
            }
            return  $result;
        }

        function first_date_of_date($date){
            $d = new DateTime($date);
            $d->modify('first day of this month');
            return $d->format('Y-m-d');
        }
        function last_date_of_date($date){
            $d = new DateTime($date);
            $d->modify('last day of this month');
            return $d->format('Y-m-d');
        }

        function number_from_text($str,$multiple=false){
            $d = preg_match_all("/-?\d+\.?\:?\d*/",$str,$matches);
            $data = $matches[0];
            if (!$multiple){
                if ($data){
                    return $data[0];
                }
                else{
                    return false;
                }
            }
            return $data;
        }

        function string_from_text($str,$multiple=false){
            $d = preg_match_all("/[^0-9]+(?<!:)(?<!\.)[^0-9]?/",$str,$matches);
            $data = $matches[0];
            if (!$multiple){
                if ($data){
                    return $data[0];
                }
                else{
                    return false;
                }
            }
            return $data;
        }
        function flat_percent_amount_info($amount){
            $bangla_switch = $this->bangla_switch();
            if ($bangla_switch){
                $amount = $this->number_conversion($amount,"b2e");

            }
            $result = array(
                "amount" => 0,
                "type" => "flat",
                "error" => ""
            );
            if ($amount){
                $number = $this->number_from_text($amount);
                $string = $this->string_from_text($amount);
                if ($number){
                    $error = "";
                    $type = "flat";
                    if ($string){
                        if ($string != "p"){
                            $error = "Unknown format";
                        }
                        else{
                            $type = "percent";
                        }
                    }


                    $result = array(
                        "amount" => $number,
                        "type" => $type,
                        "error" => $error
                    );
                }
            }
            return $result;
        }


        function get_db_tables_schema($connection=null)
        {
            if (!$connection){
                $connection = $this->connection;
            }
            $prepare = $connection->prepare("show tables");
            $prepare->execute();
            $tables = $prepare->fetchAll(PDO::FETCH_COLUMN);
            $table_schema = array();
            foreach ($tables as $table) {
                $prepare = $connection->prepare("SHOW INDEXES FROM $table");
                $prepare->execute();
                $indexes = $prepare->fetchAll(PDO::FETCH_ASSOC);

                //get table columns
                $prepare = $connection->prepare("SHOW COLUMNS FROM $table");
                $prepare->execute();
                $columns = $prepare->fetchAll(PDO::FETCH_ASSOC);
                $table_schema[] = array(
                    "table_name" => $table,
                    "columns" => $columns,
                    "indexes" => $indexes
                );
            }
            return $table_schema;
        }
        function tables_auto_increment_schema($db_name="",$connection=null)
        {
            if (!$connection){
                $connection = $this->connection;
            }
            $prepare = $connection->prepare("SELECT AUTO_INCREMENT,TABLE_NAME 
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = '$db_name'");
            $prepare->execute();
            $schema = $prepare->fetchAll(PDO::FETCH_ASSOC);

            return $schema;
        }
        function column_names_by_table($connection,$table_name){
            $prepare = $connection->prepare("SHOW COLUMNS FROM $table_name");
            $prepare->execute();
            $columns = $prepare->fetchAll(PDO::FETCH_ASSOC);
            $column_names = array();

            foreach ($columns as $info){
                $column_name = $info['Field'];
                $column_names[] = $column_name;

            }
            return $column_names;
        }

        function db_schema_update($materials){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            // latest db is new changes
            // and old db is updatable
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
            $requirement = array_merge($requirement,$materials);
            $latest_connection = $old_connection = null;
            if ($materials){
                // check material is valid
                if (!isset($materials['latest_db'])){
                    $return_object['errors'][] = "Latest database information not set";
                }
                else{
                    foreach ($requirement['latest_db'] as $key => $value){
                        if (!$value and $key != "db_password"){
                            $return_object['errors'][] = "Latest database ($key) not set";
                        }
                    }
                }
                if (!isset($materials['old_db'])){
                    $return_object['errors'][] = "Old database information not set";
                }
                else{
                    foreach ($requirement['old_db'] as $key => $value){
                        if (!$value and $key != "db_password"){
                            $return_object['errors'][] = "Old database ($key) not set";
                        }
                    }
                }
                if (!$this->error_in_object($return_object)){
                    $latest_db_schema = array();
                    $old_db_schema = array();
                    $old_db_auto_increment_data = array();
                    // get latest database schema
                    try {
                        $latest_db_host = $requirement['latest_db']['db_host'];
                        $latest_db_name = $requirement['latest_db']['db_name'];
                        $latest_db_user_name = $requirement['latest_db']['db_user_name'];
                        $latest_db_password = $requirement['latest_db']['db_password'];
                        $latest_connection = new PDO("mysql:host=$latest_db_host;dbname=$latest_db_name", $latest_db_user_name, $latest_db_password);
                        $latest_db_schema = $this->get_db_tables_schema($latest_connection);
                    } catch (PDOException $e) {
                        $return_object['errors'][] = $e->getMessage();
                    }
                    // get old database schema
                    try {
                        $old_db_host = $requirement['old_db']['db_host'];
                        $old_db_name = $requirement['old_db']['db_name'];
                        $old_db_user_name = $requirement['old_db']['db_user_name'];
                        $old_db_password = $requirement['old_db']['db_password'];
                        $old_connection = new PDO("mysql:host=$old_db_host;dbname=$old_db_name", $old_db_user_name, $old_db_password);
                        $old_db_schema = $this->get_db_tables_schema($old_connection);
//                        $old_db_auto_increment_data = $this->tables_auto_increment_schema($old_db_name,$old_connection);

                    } catch (PDOException $e) {
                        $return_object['errors'][] = $e->getMessage();
                    }
                    if (!$latest_db_schema){
                        $return_object['errors'][] = "Latest database schema empty";
                    }
//                    if (!$old_db_schema){
//                        $return_object['errors'][] = "Old database schema empty";
//                    }
    //                print_r($latest_db_schema);
                    if ($this->error_in_object($return_object)){
                        return $return_object;
                    }
                    $update_query = "";

                    // compare together and make expected query
                    foreach ($latest_db_schema as $latest_table_schema){
                        $table_name = $latest_table_schema['table_name'];
                        $filter_keys = array(
                            "table_name" => $table_name
                        );
                        $old_table_schema = $this->filter_in_array($old_db_schema,$filter_keys,false);
                        // if old table not found as current table name
                        if (!$old_table_schema){

                            $create_params = array();
                            $auto_increment = "";
                            foreach ($latest_table_schema['columns'] as $column){
                                $column_name = $column['Field'];
                                $column_type = $column['Type'];
                                $type_explode = explode("(",rtrim($column_type,")"));
                                $type_name = $type_explode[0];
                                $type_length = "";
                                if (isset($type_explode[1])){
                                    $type_length = $type_explode[1];
                                }

                                $column_null = $column['Null'];
                                $column_key = $column['Key'];
                                $column_default = $column['Default'];
                                $column_extra = $column['Extra'];
                                $column_line_sql = "\t $column_name $type_name";
                                if ($type_length){
                                    $column_line_sql .= "($type_length) ";
                                }

                                $default_value = " DEFAULT ";
                                if ($column_null == "NO"){
                                    $default_value = " NOT ";
                                }
                                $column_line_sql .= $default_value." NULL";
                                if ($column_default){
                                    $column_line_sql .= " DEFAULT '$column_default'";
                                }
                                if ($column_extra == "auto_increment"){
                                    $auto_increment .= "-- \n";
                                    $auto_increment .= "-- Auto increment for table ($table_name) \n";
                                    $auto_increment .= "-- \n";
                                    $auto_increment .= " ALTER TABLE $table_name \n";
                                    $auto_increment .= "\t MODIFY $column_line_sql AUTO_INCREMENT;\n";
                                }
                                $create_params[] = $column_line_sql;


                            }
                            $join_create_params = join(",\n",$create_params);
                            if ($join_create_params){
                                $update_query .= "-- \n";
                                $update_query .= "-- Add new table ($table_name) schema \n";
                                $update_query .= "-- \n";
                                $update_query .= "CREATE TABLE $table_name (\n";
                                $update_query .= $join_create_params;
                                $update_query .= "\n)";
                                $update_query .= ";\n";
                            }

                            // make index query
                            $index_data_obj = array();
                            foreach ($latest_table_schema['indexes'] as $index_data){
                                $index_table_name = $index_data['Table'];
                                $index_key = $index_data['Key_name'];
                                $index_column = $index_data['Column_name'];
                                $index_primary = "";
                                if ($index_key == "PRIMARY"){
                                    $index_primary = " PRIMARY";
                                    $index_key = "";
                                }
                                else{
                                    $index_key = " $index_key";
                                }

                                $index_line = "\t ADD $index_primary KEY $index_key ($index_column)";

                                $index_data_obj[$index_table_name][] = $index_line;

                            }
                            foreach ($index_data_obj as $table_name => $lines){
                                $update_query .= "-- \n";
                                $update_query .= "-- Indexes for  ($table_name) \n";
                                $update_query .= "-- \n ";
                                $update_query .= "ALTER TABLE $table_name \n";
                                $update_query .= join(",\n",$lines);
                            }

                            if ($index_data_obj){
                                $update_query .= ";\n";
                            }
                            // add auto increment line if available
                            if ($auto_increment){
                                $update_query .= $auto_increment;
                            }
                            else{
                                $auto_increment = "";
                            }
                        }
                        // if any change into old and latest table schema
                        elseif($latest_table_schema != $old_table_schema){

                            $update_params = array();
                            $auto_increment = "";
                            foreach ($latest_table_schema['columns'] as $column){
                                // get old column data by this column name
                                $column_name = $column['Field'];
                                $old_column_filter_keys = array(
                                    "Field" => $column_name
                                );
                                $old_column = $this->filter_in_array($old_table_schema['columns'],$old_column_filter_keys,false);
                                if ($old_column != $column){

                                    $column_type = $column['Type'];
                                    $type_explode = explode("(",rtrim($column_type,")"));
                                    $type_name = $type_explode[0];
                                    $type_length = "";
                                    if (isset($type_explode[1])){
                                        $type_length = $type_explode[1];
                                    }

                                    $column_null = $column['Null'];
                                    $column_key = $column['Key'];
                                    $column_default = $column['Default'];
                                    $column_extra = $column['Extra'];
                                    $column_line_sql = " $column_name $type_name";
                                    if ($type_length){
                                        $column_line_sql .= "($type_length) ";
                                    }

                                    $default_value = " DEFAULT ";
                                    if ($column_null == "NO"){
                                        $default_value = " NOT ";
                                    }
                                    $column_line_sql .= $default_value." NULL";
                                    if ($column_default){
                                        $column_line_sql .= " DEFAULT '$column_default'";
                                    }
                                    if ($column_extra == "auto_increment"){
                                        $auto_increment .= "-- \n";
                                        $auto_increment .= "-- Auto increment for table ($table_name) \n";
                                        $auto_increment .= "-- \n";
                                        $auto_increment .= " ALTER TABLE $table_name \n";
                                        $auto_increment .= "\t MODIFY $column_line_sql AUTO_INCREMENT;\n";
                                    }
                                    // if latest  column not exist. then add this column at old table
                                    if (!$old_column){
                                        $update_params[] = "\t ADD ".$column_line_sql;
                                    }
                                    // if column exist into latest version but something changed. then update this column at old table
                                    elseif($old_column != $column){
                                        $update_params[] = "\t MODIFY ".$column_line_sql;
                                    }
                                }



                            }
                            $join_update_params = join(",\n",$update_params);
                            if ($join_update_params){
                                $update_query .= "-- \n";
                                $update_query .= "-- Update table ($table_name) schema \n";
                                $update_query .= "-- \n";
                                $update_query .= "ALTER TABLE $table_name \n";
                                $update_query .= $join_update_params;
                                $update_query .= ";\n";
                            }
                            // add auto increment line if available
                            if ($auto_increment){
                                //check auto increment column in old table
                                $increment_filter_keys = array(
                                    "Extra" => "auto_increment"
                                );
                                $check_increment = $this->filter_in_array($old_table_schema['columns'],$increment_filter_keys,false);
                                if (!$check_increment){
                                    $update_query .= $auto_increment;
                                }

                            }
                            else{
                                $auto_increment = "";
                            }

                            // make index query
                            $index_data_obj = array();
                            foreach ($latest_table_schema['indexes'] as $index_data){

                                $index_table_name = $index_data['Table'];
                                $index_key = $index_data['Key_name'];
                                $index_column = $index_data['Column_name'];

                                // check this index key is exist in old database table
                                $old_index_filter_keys = array(
                                    "Column_name" => $index_column
                                );
                                $old_index_data = $this->filter_in_array($old_table_schema['indexes'],$old_index_filter_keys,false);
                                /// remove cardinality eky from both object // and solution will be next time
                                if ($old_index_data){
                                    unset($old_index_data['Cardinality']);
                                    unset($index_data['Cardinality']);
                                }

                                if ($old_index_data != $index_data){
                                    $index_primary = "";
                                    if ($index_key == "PRIMARY"){
                                        $index_primary = "PRIMARY";
                                        $index_key = "";
                                    }

                                    if (!$old_index_data){
                                        $index_line = "\t ADD $index_primary KEY $index_key ($index_column)";
                                        $index_data_obj[$index_table_name][] = $index_line;
                                    }
                                    elseif( $index_data != $old_index_data){
                                        /// delete old index
                                        if (isset($old_index_data['Key_name'])){
                                            $old_index_key = $old_index_data['Key_name'];
                                            $index_line = "\t DROP INDEX $old_index_key";
                                            $index_data_obj[$index_table_name][] = $index_line;
                                        }
                                        // add new index
                                        $index_line = "\t ADD $index_primary KEY $index_key ($index_column)";
                                        $index_data_obj[$index_table_name][] = $index_line;

                                    }
                                }
                            }
                            foreach ($index_data_obj as $table_name => $lines){
                                if ($lines){
                                    $update_query .= "--\n";
                                    $update_query .= "-- Indexes for  ($table_name) \n";
                                    $update_query .= "--\n";
                                    $update_query .= "ALTER TABLE $table_name \n";
                                    $update_query .= join(",\n",$lines);
                                }

                            }
                            if ($index_data_obj){
                                $update_query .= ";\n";
                            }
                        }

                    }
                    if ($update_query){
                        try{
                            $old_connection->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING );
                            $update_status = $old_connection->exec("START TRANSACTION; ".$update_query." COMMIT;");
                            
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }


                }

            }
            else{
                $return_object['errors'][] = "Material empty";
            }
            if (!$this->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
            return $return_object;
        }

        function request()
        {
            extract($_REQUEST);

        }

        function getBrowser()
        {
            $u_agent = $_SERVER['HTTP_USER_AGENT'];
            $bname = 'Unknown';
            $platform = 'Unknown';
            $version = "";

            //First get the platform?
            if (preg_match('/linux/i', $u_agent)) {
                $platform = 'linux';
            } elseif (preg_match('/macintosh|mac os x/i', $u_agent)) {
                $platform = 'mac';
            } elseif (preg_match('/windows|win32/i', $u_agent)) {
                $platform = 'windows';
            }

            // Next get the name of the useragent yes seperately and for good reason
            if (preg_match('/MSIE/i', $u_agent) && !preg_match('/Opera/i', $u_agent)) {
                $bname = 'Internet Explorer';
                $ub = "MSIE";
            } elseif (preg_match('/Firefox/i', $u_agent)) {
                $bname = 'Mozilla Firefox';
                $ub = "Firefox";
            } elseif (preg_match('/Chrome/i', $u_agent)) {
                $bname = 'Google Chrome';
                $ub = "Chrome";
            } elseif (preg_match('/Safari/i', $u_agent)) {
                $bname = 'Apple Safari';
                $ub = "Safari";
            } elseif (preg_match('/Opera/i', $u_agent)) {
                $bname = 'Opera';
                $ub = "Opera";
            } elseif (preg_match('/Netscape/i', $u_agent)) {
                $bname = 'Netscape';
                $ub = "Netscape";
            }
            else{
                $ub = "Unknown";
            }

            // finally get the correct version number
            $known = array('Version', $ub, 'other');
            $pattern = '#(?<browser>' . join('|', $known) .
                ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
            if (!preg_match_all($pattern, $u_agent, $matches)) {
                // we have no matching number just continue
            }

            // see how many we have
            $i = count($matches['browser']);
            if ($i != 1) {
                //we will have two since we are not using 'other' argument yet
                //see if version is before or after the name
                if (strripos($u_agent, "Version") < strripos($u_agent, $ub)) {
                    $version = $matches['version'][0];
                } else {
                    $version = $matches['version'][1];
                }
            } else {
                $version = $matches['version'][0];
            }

            // check if we have a number
            if ($version == null || $version == "") {
                $version = "?";
            }

            return array(
                'userAgent' => $u_agent,
                'name' => $bname,
                'version' => $version,
                'platform' => $platform,
                'pattern' => $pattern
            );
        }

        function default_image($type,$all_data=false){
            $data = array(
                "profile" => "static/app/assets/img/default/profile.png",
                "item" => "static/app/assets/img/default/item.png",
                "drug" => "static/app/assets/img/default/drug.png",
                "logo" => "static/app/assets/img/default/logo.png",
                "banner" => "static/app/assets/img/default/banner.png",
                "long_banner" => "static/app/assets/img/default/banner-long.jpg",
                "challan" => "static/app/assets/img/default/challan.png",
                "no_image" => "static/app/assets/img/default/no-image.png",
                "question" => "static/app/assets/img/default/question.jpg",
            );
            if ($all_data){
                return $data;
            }
            elseif (isset($data[$type])){
                return $data[$type];
            }

            return 0;
        }
        function folder_maker($directory){
            $result = "";
            $date_root = project_root.$directory;
            if (!file_exists($date_root)){
                $status = mkdir($date_root,0777,true);
                if (!$status){
                    return "";
                }
            }
            return $directory."/";
        }

        function compress_image($source_url, $destination_url, $quality=50)
        {
            try{
                $image = null;
                if (file_exists($source_url)){
                    $info = getimagesize($source_url);
                    if ($info['mime'] == 'image/jpeg') $image = imagecreatefromjpeg($source_url);
                    if ($image){
                        $result = imagejpeg($image, $destination_url, $quality);
                    }
                }


            }catch (Exception $exception){

            }
            return true;
        }

        function image_uploader($input_name,$prefix,$default=''){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            /// if expected file missing or empty
            if (!isset($_FILES[$input_name]['name']) or empty($_FILES[$input_name]['name'])){
                $default_image = $this->default_image($default);
                if ($default_image){
                    $data = array(
                        "file_path" => $default_image
                    );
                    $return_object['status'] = 1;
                    $return_object['upload_data'] = $data;
                }
                return $return_object;
            }

            $directory = "media/images/".date("Y/m/d");
            $date_root = project_root.$directory;
            if (!file_exists($date_root)){
                $status = mkdir($date_root,0777,true);
                if (!$status){
                    $return_object['errors'][] = "Folder not created";
                    return $return_object;
                }
            }
            $storage = new \Upload\Storage\FileSystem($date_root);
            $file = new \Upload\File($input_name, $storage);

            // Optionally you can rename the file on upload
            $new_filename = uniqid();
            $total_file_name = $prefix.$new_filename;
            $total_file_name = preg_replace("/\s+/","_",$total_file_name);
            $file->setName($total_file_name);

            // Validate file upload
            // MimeType List => http://www.iana.org/assignments/media-types/media-types.xhtml
            $file->addValidations(array(
                // Ensure file is of type "image/png"
                new \Upload\Validation\Mimetype(array('image/png', 'image/gif','image/jpg','image/jpeg')),

                //You can also add multi mimetype validation
                //new \Upload\Validation\Mimetype(array('image/png', 'image/gif'))

                // Ensure file is no larger than 5M (use "B", "K", M", or "G")
                new \Upload\Validation\Size('100M')
            ));

            // Access data about the file that has been uploaded
            $data = array(
                'file_path'  => $directory."/".$file->getNameWithExtension(),
            );
            $this->compress_image(project_root.$data['file_path'],project_root.$data['file_path']);

            // Try to upload file
            try {
                // Success!
                $file->upload();
            } catch (\Exception $e) {
                // Fail!
                $errors = $file->getErrors();
                $return_object['errors'][] = $errors;
            }
            if (!$return_object['errors']){
                $return_object['status'] = 1;
                $return_object['upload_data'] = $data;
            }
            return $return_object;
        }
        function multiple_image_uploader($input_name,$prefix,$default=''){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $list_of_files = array();
            /// if expected file missing or empty
            if (!isset($_FILES[$input_name]['name']) or empty($_FILES[$input_name]['name'])){
                $default_image = $this->default_image($default);
                if ($default_image){
                    $data = array(
                        "file_path" => $default_image
                    );
                    $list_of_files[] = $data;
                }
                return $return_object;
            }
            else{
                $directory = "media/images/".date("Y/m/d");
                $date_root = project_root.$directory;
                if (!file_exists($date_root)){
                    $status = mkdir($date_root,0777,true);
                    if (!$status){
                        $return_object['errors'][] = "Folder not created";
                        return $return_object;
                    }
                }

                foreach ($_FILES[$input_name]['name'] as $index => $name){
                    $sl = $index + 1;
                    $before_file = "";
                    if (isset($_REQUEST['default_file'][$index])){
                        $before_file = $_REQUEST['default_file'][$index];
                    }
                    if ($before_file and !$name){
                        $list_of_files[] = array(
                            "file_path" => $before_file,
                            "index" => $index,
                            "before_file" => true,
                        );
                    }
                    else{
                        $tmp_file = $_FILES[$input_name]['tmp_name'][$index];
                        // Optionally you can rename the file on upload
                        $new_filename = uniqid();
                        $name_split = explode(".",$name);
                        if ($name_split){
                            $extension = $name_split[count($name_split)-1];
                            $name = ".".$extension;
                        }

                        $total_file_name = $prefix.$new_filename."_".$name;

                        $total_file_name = preg_replace("/\s+/","_",$total_file_name);
                        $file_path = $directory."/".$total_file_name;
                        $file_move = move_uploaded_file($tmp_file,$date_root."/".$total_file_name);
                        if ($file_move){
                            $list_of_files[] = array(
                                "file_path" => $file_path,
                                "index" => $index,
                            );
                            $this->compress_image(project_root.$file_path,project_root.$file_path);
                        }
                        else{
                            $return_object['errors'][] = $sl. " file upload failed";
                        }
                    }


                }

            }

            $return_object['upload_data'] = $list_of_files;
            if (!$this->error_in_object($return_object)){
                $return_object['status'] = 1;
            }

            return $return_object;
        }

        function retriever($table_name,$columns,$sql,$data=array(),$multiple_data=false,$connection_object=null){
            $find_data = array();
            $connection = $this->connection;
            if ($connection_object){
                $connection = $connection_object;
            }

            $query = $connection->prepare("select $columns from $table_name $sql");
            $query->execute($data);

            if ($multiple_data){
                $result = $query->fetchAll(PDO::FETCH_ASSOC);
                $find_data = $result;
            }
            else{
                $result = $query->fetch(PDO::FETCH_ASSOC);
                if (isset($result['active'])){
                    $result['active'] = intval($result['active']);
                }

                $find_data = $result;
            }
            return $find_data;
        }
        function data_counter($table_name,$columns,$sql,$data=array(),$connection_object=null){
            $connection = $this->connection;
            if ($connection_object){
                $connection = $connection_object;
            }

            $query = $connection->prepare("select $columns from $table_name $sql");
            $query->execute($data);
            $count = $query->rowCount();
            return $count;
        }

        function modifier($table_name,$sql,$data=array(),$multiple=false,$connection_object=null){
            $connection = $this->connection;
            if ($connection_object){
                $connection = $connection_object;
            }
            $query = $connection->prepare("update $table_name set $sql");
            if ($multiple){
                try{
                    $total_data = count($data);
                    $total_response = 0;
                    $connection->beginTransaction();
                    foreach ($data as $item){
                        /// if table will be dynamic fom item
                        if (isset($item['table_name'])){
                            $table_name = $item['table_name'];
                            unset($item['table_name']);
                            $query = $connection->prepare("update $table_name set $sql");
                        }

                        $send = $query->execute($item);
                        if (!$send){
                            $error_info = "Error in $table_name when modify";
                            throw new Exception($error_info);
                        }
                        else{
                            $total_response++;
                        }
                    }
                    $connection->commit();
                    if ($total_data == $total_response){
                        return true;
                    }

                }catch (Exception $exception){
                    throw new Exception("Bulk data not pass for ".$exception->getMessage()." in ".$table_name." when modify");
                }
            }
            $action = $query->execute($data);
            if ($action){
                return true;
            }
            else{
                $error_info = "Error in $table_name when modify";
                throw new Exception($error_info);
            }
        }
        function deleter($table_name,$sql,$data=array(),$multiple=false,$connection_object=null){
            $connection = $this->connection;
            if ($connection_object){
                $connection = $connection_object;
            }
            $query = $connection->prepare("delete from $table_name $sql");
            if ($multiple){
                try{
                    $total_data = count($data);
                    $total_response = 0;
                    $connection->beginTransaction();
                    foreach ($data as $item){
                        $send = $query->execute($item);
                        if (!$send){
                            $error_info = "Error in $table_name when delete";
                            throw new Exception($error_info);
                        }
                        else{
                            $total_response++;
                        }
                    }
                    $connection->commit();
                    if ($total_data == $total_response){
                        return true;
                    }

                }catch (Exception $exception){
                    throw new Exception("Bulk data not pass for ".$exception->getMessage()." in ".$table_name." when delete");
                }
            }
            $action = $query->execute($data);
            if ($action){
                return true;
            }
            else{
                $error_info = "Error in $table_name when delete";
                throw new Exception($error_info);
            }
        }

        function creator($table_name,$columns,$values,$data=array(),$multiple = false,$connection_object=null,$get_inserted_ids = false){
            $inserted_ids = array();
            $connection = $this->connection;
            if ($connection_object){
                $connection = $connection_object;
            }
            $query = $connection->prepare("insert into $table_name ($columns) values ($values)");
            if ($multiple){
                try{
                    $total_data = count($data);
                    $total_response = 0;
                    $connection->beginTransaction();
                    foreach ($data as $item){
                        $offline_id = null;
                        if (isset($item['offline_id'])){
                            $offline_id = $item['offline_id'];
                            unset($item['offline_id']);
                        }
                        $send = $query->execute($item);
                        if (!$send){
                            $error_info = "Error in $table_name when create";
                            throw new Exception($error_info);
                        }
                        else{
                            if ($get_inserted_ids){
                                if ($offline_id){
                                    $inserted_ids[$connection->lastInsertId()] = array(
                                        "online_id" => $connection->lastInsertId(),
                                        "offline_id" => $offline_id,
                                    );
                                }
                                else{
                                    $inserted_ids[] = $connection->lastInsertId();
                                }

                            }
                            $total_response++;
                        }
                    }
                    $connection->commit();
                    if ($get_inserted_ids){
                        return $inserted_ids;
                    }
                    if ($total_data == $total_response){
                        return true;
                    }

                }catch (Exception $exception){
                    throw new Exception("Bulk data not pass for ".$exception->getMessage()." in ".$table_name." when create");
                }
            }

            $action = $query->execute($data);
            if ($action){
                return true;
            }
            else{

                $error_info = "Error in $table_name when create";
                throw new Exception($error_info);
            }
        }

        function id_type($type=''){
            //for ensure last update type is available
            $data=array(
                "system_designer" => "000",
                "admin" =>"001",
                "worker" =>"002",
                "seller" =>"003",
                "item" =>"004",
                "chemist" =>"005",
                "vendor" =>"006",
                "raw_item" =>"007",
                "batch" =>"008",
                "document" =>"009",
                "bank_cash" =>"010",
                "branch" =>"011",
                "customer" =>"012",
                "transport" =>"013",
                "special_item" =>"014",
                "branch_item" =>"015",
                "map_source" =>"016",
                "customer_vendor_item" =>"017",
                "recognition_slip" =>"018",
                "show_room" =>"019",
                "customer_controller" =>"019",
                "courier" =>"020",
                "drug" =>"021",
            );
            if ($type){
                if (isset($data[$type])){
                    return $data[$type];
                }else{
                    return false;
                }
            }
            else{
                return $data;
            }

            /// option types maybe below
            //.. member_id,any user_id,
        }
        function id_type_option($type=''){
            //for ensure last update type is available
            $data=array(
                "invoice" => "1",
                "bill" => "2",
                "receipt" => "3",
                "branch_item" => "4",
                "bank_cash" => "5",
                "service" => "6",
                "sms" => "7",
                "manufacture" => "8",
                "customer_vendor_item" => "9",
                "recognition" => "10",
                "order" => "11",
                "wallet" => "12",
            );
            if ($type){
                if (isset($data[$type])){
                    return $data[$type];
                }else{
                    return false;
                }
            }
            else{
                return $data;
            }

            /// option types maybe below
            //.. member_id,any user_id,
        }

        function member_id_prefix($type=""){
            $data = array(
                "admin" => 'A',
                "system_designer" => "S",
                "worker" => "W",
                "seller" => "SS",
                "chemist" => "C",
                "vendor" => "V",
                "customer" => "CR",
                "raw_item" => "R",
                "cash_sale" => "CS",
                "sale_return" => "SR",
//                "collection" => "CL",
                "due_sale" => "DS",
                "gdn" => "GD",
                "cash_bill" => "CB",
                "bill_return" => "BR",
                "due_bill" => "DB",
                "batch_enrolment" => "BE",
                "stock_increment" => "SI",
                "initial_balance" => "IB",
                "cash_memo" => "CM",
                "bill_memo" => "BM",
                "return_cash_memo" => "RCM",
                "return_bill_memo" => "RBM",
                "branch" => "B",
                "transport" => "T",
                "sale_delete" => "SD",
                "bill_delete" => "BD",
                "special_item" => "IS",
                "distribution_bill" => "DN",
                "distributed_bill" => "DT",
                "distributed_bill_memo" => "DTM",
                "transfer_bill" => "TB",
                "transferred_bill" => "TDB",
                "transferred_bill_memo" => "TBM",
                "collection" => "CN",
                "payment" => "PT",
                "tax_payment" => "TP",
                "receipt_memo" => "RM",
                "one_time_service" => "OS",
                "recurring_service" => "RS",
                "service_memo" => "SM",
                "return_bill_delete" => "RBD",
                "sms_recharge" => "SMSR",
                "sms_memo" => "SMSM",
                "materials_and_finished_goods" => "MAFG",
                "send_sms" => "SS",
                "customer_vendor_stock_increment" => "CVSI",
                "recognition_slip" => "RNS",
                "sale_recognition" => "SRN",
                "delivery_challan" => "DC",
                "stock_recognition" => "STRN",
                "stock_out_recognition" => "STORN",
                "damage_out" => "DO",
                "show_room" => "SOR",
                "delivery_change" => "DCC",
                "undelivered_cancel" => "UNC",
                "customer_controller" => "CC",
                "customer_order" => "CO",
                "wallet_recharge" => "WR",
                "courier" => "CRR",
                "prescription" => "PRN",

            );

            if ($type){
                if (isset($data[$type])){
                    $result = $data[$type];
                    return $result;
                }
                else{
                    return false;
                }
            }
            else{
                return $data;
            }
        }
        function currency_symbol_name($symbol,$language="en"){
            $result = "";
            $symbol_list = array(
                "৳" => array(
                    "bn" => "টাকা",
                    "en" => "taka"
                ),
                "$" => array(
                    "bn" => "ডলার",
                    "en" => "dollar"
                ),

            );
            if (isset($symbol_list[$symbol])){
                $result = $symbol_list[$symbol][$language];
            }
            return $result;
        }
        function get_last_update($type,$option="",$user_row_id="",$device="",$table_name="last_updates",$source=''){
            $condition = " where type=:type and type_option=:option and user_row_id=:user_row_id and device=:device and source=:source ";
            $data = array(
                ":type" => $type,
                ":option" => $option,
                ":user_row_id" => $user_row_id,
                ":device" => $device,
                ":source" => $source,
            );
            $last_update = $this->retriever($table_name,"*",$condition,$data);
            return $last_update;
        }

        function get_last_update_value($type,$option="",$default_user_info=false,$user_row_id="",$device_id=""){
            if ($default_user_info){
                $user_cookies = $this->user_cookies_data();
                $user_row_id = $user_cookies['logged_user_row_id'];
                $device_id = $user_cookies['device'];
            }
            $info = $this->get_last_update($type,$option,$user_row_id,$device_id);
            if ($info){
                return $info['value'];
            }
            return "";
        }

        function get_last_amount($type,$option="",$user_row_id="",$device=""){
            $info = $this->get_last_update($type,$option,$user_row_id,$device);
            $amount = 0;
            if ($info){
                $amount=$info['value'];
            }
            return $amount;
        }
        function getRealIpAddr()
        {
            if (!empty($_SERVER['HTTP_CLIENT_IP']))   //check ip from share internet
            {
                $ip=$_SERVER['HTTP_CLIENT_IP'];
            }
            elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))   //to check ip is pass from proxy
            {
                $ip=$_SERVER['HTTP_X_FORWARDED_FOR'];
            }
            else
            {
                $ip=$_SERVER['REMOTE_ADDR'];
            }
            return $ip;
        }
        function get_ip_id(){
            return 0;
        }
        function id_info($id,$info_type){
            $id_type = substr($id,0,3);
            $serial = substr($id,3,10);
            $user_row_id = substr($id,13,10);
            $device_row_id = substr($id,23,10);
            $option = substr($id,33,33);
            $self = $id_type.$serial.$user_row_id.$device_row_id;
            if ($info_type == "type"){
                return $id_type;
            }
            elseif ($info_type == "serial"){
                return $serial;
            }
            elseif ($info_type == "user_row_id"){
                return $user_row_id;
            }
            elseif ($info_type == "device_row_id"){
                return $device_row_id;
            }
            elseif ($info_type == "option"){
                return $option;
            }
            elseif ($info_type == "self"){
                return $self;
            }
            else{
                throw new Exception("Id info not found");
            }
        }
        function type_name($type){
            $data=array_flip($this->id_type());
            return $data[$type];
        }

        function id_type_name($user_id){
            try{
                $id_info=$this->id_info($user_id,"type");
            }catch (Exception $exception){
                return false;
            }
            return $type_name=$this->type_name($id_info);
        }
        function password_generator(){
            return rand(10000000,99999999);
        }
        function mail_sender($from_info, $to_info, $subject, $message){
            $result = 0;
            try{
                if (!isset($from_info)){
                    throw new Exception("From info not set");
                }
                else{
                    if (!isset($from_info['email'])){
                        throw new Exception("From email not set");
                    }
                    if (!isset($from_info['name'])){
                        throw new Exception("From name not set");
                    }
                }
                if (!isset($to_info)){
                    throw new Exception("To info not set");
                }
                else{
                    if (!isset($to_info['email'])){
                        throw new Exception("To email not set");
                    }
//                    if (!isset($to_info['name'])){
//                        throw new Exception("To name not set");
//                    }
                }
                if (!$message){
                    throw new Exception("Message not set");
                }
                try{
                    $response_code = $this->third_party_mail_sender($from_info,$to_info,$subject,$message);
                }catch (Exception $exception){
                    throw new Exception("Mail send failed of third party for ".$exception->getMessage());
                }
                if ($response_code == 200 or $response_code == 202){
                    $result = 1;
                }
                else{
                    $to = $to_info['email'];
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";

                    // More headers
                    $from_email = $from_info['email'];
                    $headers .= "From: <$from_email>" . "\r\n";

                    $status = mail($to,$subject,$message,$headers);
                    if ($status){
                        $result = 1;
                    }
                }
            }catch (Exception $exception){
                throw new Exception("Mail not send for ".$exception->getMessage());
            }
            return $result;
        }
        function third_party_mail_sender($from_info, $to_info, $subject, $message){
            $email = new \SendGrid\Mail\Mail();
            $email->setFrom($from_info['email'], $from_info['name']);
            $email->setSubject($subject);
            $email->addTo($to_info['email'], $to_info['name']);
            $email->addContent(
                "text/html", $message
            );
            $sendgrid = new \SendGrid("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");
            try {
                $response = $sendgrid->send($email);
                return $response->statusCode();
            } catch (Exception $e) {
                throw new Exception("Send grid mail send fail for ". $e->getMessage());
            }
        }
        function sms_sender($sms,$numbers){
            $result = array(
                "insertedSmsIds" => 0000,
                "isError" => false,
                "message" => "Success",
                "errorCode" => 0,
            );
            $user_id = "page71";
            $password = "Page71123";
            if ($this->is_online_host()){
                $url = "https://powersms.banglaphone.net.bd/httpapi/sendsms?userId=$user_id&password=$password&smsText=$sms&commaSeperatedReceiverNumbers=$numbers";
                $server_response=file_get_contents($url);
                $server_response=json_decode($server_response,true);
                if ($server_response){
                    $result = array_merge($result,$server_response);
                }
            }
            return $result;

        }

        function get_int($string){
            return preg_replace('/\D/', '', $string);
        }
        function get_int_without_row_id($string){
            // $logged_cookies
            $logged_cookies = $this->user_cookies_data();
            $device_row_id = $logged_cookies['device'];
            $logged_user_row_id = $logged_cookies['logged_user_row_id'];
            $replace_str = $logged_user_row_id.$device_row_id;
            $int = $this->get_int($string);
            return preg_replace("/$replace_str/", '', $int,1);
        }

        function file_deleter($file_name){
            $result = true;
            $default_images = $this->default_image("",true);
            foreach ($default_images as $image){
                $image_name = project_root.$image;
                if($file_name == $image_name){
                    return true;
                }
            }
            if (file_exists($file_name)){
                $status = unlink($file_name);
                if (!$status){
                    $result = false;
                }
            }
            else{
                $result = true;
            }
            return $result;
        }
        function session_accounts_map_info(){
            $result = array(
                "accounts_category" => 0,
                "accounts_map" => 0
            );
            if (isset($_SESSION['accounts_category'])){
                $result['accounts_category'] = $_SESSION['accounts_category'];
            }
            if (isset($_SESSION['accounts_map'])){
                $result['accounts_map'] = $_SESSION['accounts_map'];
            }

            return $result;
        }

        function user_cookies_data(){
            $return_object = array(
                "logged_user_id" => "",
                "device" => "",
                "logged_user_row_id" => "",
                "logged_branch_id" => "public",
            );
            if (isset($_SESSION['logged_user_id'])){
                $return_object['logged_user_id'] = $_SESSION['logged_user_id'];
            }
            if (isset($_SESSION['device'])){
                $return_object['device'] = $_SESSION['device'];
            }
            if (isset($_SESSION['logged_user_row_id'])){
                $return_object['logged_user_row_id'] = $_SESSION['logged_user_row_id'];
            }
            if (isset($_SESSION['logged_branch_id'])){
                $return_object['logged_branch_id'] = $_SESSION['logged_branch_id'];
            }

            return $return_object;
        }

        function logged_user_type(){
            $user_cookies = $this->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            if ($logged_user_id){
                return $this->id_type_name($logged_user_id);
            }
            return '';

        }
        function logged_user_id(){
            $user_cookies = $this->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            return $logged_user_id;
        }

        function assign_device(){

            $result = "";
            if (isset($_SESSION['logged_user_id'])){
                $user_id = $_SESSION['logged_user_id'];
                $controller_info = $this->retriever("controllers","*","where user_id = :user_id",array(
                    ":user_id" => $user_id
                ));

                if ($controller_info){
                    $maximum_device_allow = $controller_info['maximum_device_allow'];

                    $ip = $this->getRealIpAddr();
                    DeviceParserAbstract::setVersionTruncation(DeviceParserAbstract::VERSION_TRUNCATION_NONE);

                    $userAgent = $_SERVER['HTTP_USER_AGENT']; // change this to the useragent you want to parse

                    $dd = new DeviceDetector($userAgent);

                    $dd->parse();

                    if (!$dd->isBot()) {
                        $clientInfo = $dd->getClient();
                        $osInfo = $dd->getOs();
                        $device_type = $dd->getDeviceName();
                        $device_name = $osInfo['name'];
                        $version = $osInfo['version'];
                        $platform = $osInfo['platform'];
                        $brand = $dd->getBrandName();
                        $model = $dd->getModel();
                        $client_type = $clientInfo['type'];
                        $client_name = $clientInfo['name'];

                        $device_info = array(
                            ":user_id" => $user_id,
                            ":ip" => $ip ? $ip : "",
                            ":name" => $device_name ? $device_name : "",
                            ":brand_name" => $brand ? $brand : "",
                            ":model_number" => $model ? $model : "",
                            ":type" => $device_type ? $device_type : "",
                            ":version" => $version ? $version : "",
                            ":platform" => $platform ? $platform : "",
                            ":client_type" => $client_type ? $client_type : "",
                            ":client_name" => $client_name ? $client_name : "",
                        );
                        //check if exist
                        $check_sql = "where user_id=:user_id and ip=:ip and name = :name and brand_name = :brand_name and model_number = :model_number and 
                        type = :type and version = :version and platform = :platform and client_type = :client_type and client_name = :client_name and 
                        active != :delete";
                        $check_sql_data = $device_info;
                        $get_data = $this->retriever("devices","id",$check_sql,array_merge($check_sql_data,array(":delete" => 2)));

                        if (!$get_data){
                            if ($this->id_type_name($user_id) != "system_designer"){
                                $before_assigned_devices = $this->retriever("devices","id","where user_id = :user_id and active != :delete",array(
                                    ":user_id" => $user_id,
                                    ":delete" => 2
                                ),true);
                                if (count($before_assigned_devices) >= $maximum_device_allow){
                                    /// suspend user
                                    try{
                                        $update = $this->modifier("controllers","active = :active where user_id = :user_id",array(
                                            ":user_id" => $user_id,
                                            ":active" => 0
                                        ));
                                        if (!$update){
                                            throw new Exception("Status change failed of logged user");
                                        }
                                    }catch (Exception $exception){

                                    }
                                    
                                    throw new Exception("You are not allowed for this device!<br> Contact your IT Admin.");
                                }
                            }


                            $columns = "user_id,ip,name,brand_name,model_number,type,version,platform,client_type,client_name,time,active";
                            $values = ":user_id,:ip,:name,:brand_name,:model_number,:type,:version,:platform,:client_type,:client_name,:time,:active";

                            $data = array_merge($device_info,array(
                                ":time" => $this->custom_time(),
                                ":active" => 1
                            ));
                            try{
                                $creator= $this->creator("devices",$columns,$values,$data);
                                if ($creator){
                                    $result = $this->connection->lastInsertId();
                                }
                            }catch (Exception $exception){
                            }
                        }
                        else{
                            $result = $get_data['id'];
                        }

                    }
                }


            }
            return $result;

        }
        function error_in_object($object_data){
            $result = false;
            if ($object_data['errors'] or $object_data['messages']){
                $result = true;
            }
            return $result;
        }
        function merge_return_objects($object_data,$object_data_2){
            $status = $object_data['status'];
            $errors = array_merge($object_data['errors'],$object_data_2['errors']);
            $messages = array_merge($object_data['messages'],$object_data_2['messages']);
            $object_data = array_merge($object_data,$object_data_2);
            $object_data['status'] = $status;
            $object_data['errors'] = $errors;
            $object_data['messages'] = $messages;
            return $object_data;
        }

        function next_time($day=0,$hour=0,$minute=0,$format="Y-m-d H:i:s",$timestamp=null){
            if ($timestamp){
                $explode = explode(" ",$timestamp);
                $date = $explode[0];
                $time = $explode[1];
                $explode_date = explode("-",$date);
                $year = $explode_date[0];
                $month = $explode_date[1];
                $day = $explode_date[2] + $day;
                $explode_time = explode(":",$time);
                $hour = $explode_time[0] + $hour;
                $minute = $explode_time[1] + $minute;
                $next_time = date($format,mktime($hour,$minute,0,$month,$day,$year));
                return $next_time;
            }


            $next_time=date($format,strtotime("+$day days  $hour hours $minute minutes"));
            return $next_time;
        }

        function due_date($issue_date,$due_day){
            $iss_date=explode("-",$issue_date);
            $d=$iss_date[2];
            $m=$iss_date[1];
            $y=$iss_date[0];
            $time=mktime(0,0,0,$m,$d,$y);
            $due_date=date("Y-m-d",strtotime("+$due_day days",$time));
            return $due_date;
        }
        function amount($amount, $separator=""){
            if (!$amount){
                $amount = 0;
            }
            return number_format($amount,2,".",$separator);
        }
        function number($amount){
            $number = floatval($amount);
            return $number;
        }
        function is_divisional($divisional_amount, $division_by){
            $result = false;
            if ($this->number($division_by)){
                $result = true;
            }
            return $result;
        }

        function get_flat_rate($item_info){
            $trade_price = $this->number($item_info['trade_price']);
            $vat = $this->number($item_info['vat']);
            $vat_type = $item_info['vat_type'];
            $discount = $this->number($item_info['discount']);
            $discount_type = $item_info['discount_type'];
            if ($vat_type == "percent"){
                $vat = ($trade_price*$vat)/100;
            }
            if ($discount_type == "percent"){
                $discount = ($trade_price*$discount)/100;
            }
            $calc_rate = ($trade_price - $discount) + $vat;
            $flat_rate = $this->amount($calc_rate);
            return $flat_rate;
        }
        function logged_branch_id(){
            $branch_id = "public";
            if (isset($_SESSION['logged_branch_id'])){
                $branch_id = $_SESSION['logged_branch_id'];
            }
            return $branch_id;
        }

        function logged_customer_id(){
            $customer_id = "public";
            if (isset($_SESSION['logged_customer_id'])){
                $customer_id = $_SESSION['logged_customer_id'];
            }
            return $customer_id;
        }


        function document_id_maker($type,$type_option="",$last_amount="",$branch_id=""){
            $result = false;
            $id_maker = $member_id_maker = "";
            $user_cookies = $this->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $logged_branch_id = $this->logged_branch_id();
            if ($branch_id){
                $logged_branch_id = $branch_id;
            }
            if (!$logged_branch_id){
                throw new Exception("Branch required in document id maker type of ( $type) and type option of ($type_option)");
            }
            /// check the type is exist
            $document_info = $this->initial_data->document_types($type);
            if ($document_info){
                /// check the type option in this document type
                if ($document_info['options']){
                    $options = $document_info['options'];
                    $filter_keys = array(
                        "label" => $type_option
                    );
                    $filter = $this->initial_data->filter_in_array($options,$filter_keys,false);
                    if (!$filter){
                        throw new Exception("Document type option is invalid");
                    }
                }
                else{
                    throw new  Exception("Document type option undefined");
                }

            }
            try{
                /// make document id
                $id_maker = new id_maker("document",$logged_user_row_id,$device,$type,$last_amount,$this->connection);
                if ($id_maker->generate_id){
                    $document_id = $id_maker->generate_id;
                    $result = $document_id;
                }
                else{
                    throw new  Exception("Document id not generated");
                }

            }catch (Exception $exception){
                throw new Exception("Document id creator".$exception->getMessage());
            }
            return $result;

        }
        function document_member_id_maker($type,$type_option="",$last_amount="",$branch_id=""){
            $result = false;
            $id_maker = $member_id_maker = "";
            $user_cookies = $this->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $logged_branch_id = $this->logged_branch_id();
            if ($branch_id){
                $logged_branch_id = $branch_id;
            }
            if (!$logged_branch_id){
                throw new Exception("Branch required in document member id maker type of ( $type) and type option of ($type_option)");
            }
            /// check the type is exist
            $document_info = $this->initial_data->document_types($type);
            if ($document_info){
                /// check the type option in this document type
                if ($document_info['options']){
                    $options = $document_info['options'];
                    $filter_keys = array(
                        "label" => $type_option
                    );
                    $filter = $this->initial_data->filter_in_array($options,$filter_keys,false);
                    if (!$filter){
                        throw new Exception("Document type option is invalid");
                    }
                }
                else{
                    throw new  Exception("Document type option undefined");
                }

            }
            //// make document member id
            //:: if you know member id allow only document type ? but you should be able to maked by document types option key;
            //:: but make sure, you have member id prefix as option type key, which is required for (member id prefixer in common)
            try{
                $member_id_maker = new member_id_maker($type_option,$logged_user_row_id,$device,$last_amount,$this->connection);

                if ($member_id_maker->generate_id){
                    $member_id = $member_id_maker->generate_id.date("-Y");
                    $result = $member_id;
                }
                else{
                    throw new Exception("Member id not generated for document ");
                }

            }catch (Exception $exception){
                throw new Exception($exception->getMessage());
            }
            return $result;

        }
        function document_creator($type,$type_option="",$branch_id="",$document_raw_info=array()){
            $result = false;
            $id_maker = $member_id_maker = "";
            $user_cookies = $this->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $logged_branch_id = $this->logged_branch_id();
            if ($branch_id){
                $logged_branch_id = $branch_id;
            }
            if (!$logged_branch_id){
                throw new Exception("Branch required in document creator type of ( $type) and type option of ($type_option)");
            }
            $common = $this;
            $date_time = $common->custom_time();
//            if (isset($_REQUEST['issue_date'])){
//                $time = $common->text_date_time("H:i:s",$date_time);
//                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
//            }

            /// check the type is exist
            $document_info = $this->initial_data->document_types($type);
            if ($document_info){
                /// check the type option in this document type
                if ($document_info['options']){
                    $options = $document_info['options'];
                    $filter_keys = array(
                        "label" => $type_option
                    );
                    $filter = $this->initial_data->filter_in_array($options,$filter_keys,false);
                    if (!$filter){
                        throw new Exception("Document type option is invalid");
                    }
                }
                else{
                    throw new  Exception("Document type option undefined");
                }

            }
            try{
                /// make document id
                $id_maker = new id_maker("document",$logged_user_row_id,$device,$type,"",$this->connection);
                if ($id_maker->generate_id){
                    $document_id = $id_maker->generate_id;
                    $member_id = "";
                    $sql_columns = "branch_id,document_id,type,type_option,member_id,active,time,authorization_status,payment_status,delivery_status,recognition_status";
                    $sql_values = ":branch_id,:document_id,:type,:type_option,:member_id,:active,:time,:authorization_status,:payment_status,:delivery_status,:recognition_status";
                    $sql_data = array(
                        ":document_id" => $document_id,
                        ":branch_id" => $logged_branch_id,
                        ":type" => $type,
                        ":type_option" => $type_option,
                        ":member_id" => "",
                        ":time" => $date_time,
                        ":active" => 1,
                        ":authorization_status" => 0,
                        ":payment_status" => "unpaid",
                        ":delivery_status" => "undelivered",
                        ":recognition_status" => "pending",
                    );

                    /// if document info exist on parameter then document id maker and member id maker not need.
                    if ($document_raw_info){
                        $sql_data[':document_id'] = $document_raw_info['document_id'];
                        $sql_data[':member_id'] = $document_raw_info['member_id'];
                        $document_id = $document_raw_info['document_id'];
                        $member_id = $document_raw_info['member_id'];
                    }

                    //// make document member id
                    //:: if you know member id allow only document type ? but you should be able to maked by document types option key;
                    //:: but make sure, you have member id prefix as option type key, which is required for (member id prefixer in common)
                    try{
                        $member_id_maker = new member_id_maker($type_option,$logged_user_row_id,$device,"",$this->connection);

                        if ($member_id_maker->generate_id){
                            $member_id = $member_id_maker->generate_id.date("-Y");
                            $sql_data[':member_id'] = $member_id;
                        }
                        else{
                            throw new Exception("Member id not generated for document ");
                        }

                    }catch (Exception $exception){
                        throw new Exception($exception->getMessage());
                    }

                    try{
                        $save_document = $this->creator("documents",$sql_columns,$sql_values,$sql_data);
                        if ($save_document){
                            $row_id = $this->connection->lastInsertId();
                            $document_info = array(
                                "row_id" => $row_id,
                                "document_id" => $document_id,
                                "member_id" => $member_id
                            );
                            $result = $document_info;
                            if (!$document_raw_info) {
                                //update last value of document id maker
                                try {
                                    $update = $id_maker->update();
                                    if (!$update->status) {
                                        $result = false;
                                    }
                                } catch (Exception $exception) {
                                    throw new Exception($exception->getMessage());
                                }
                                //update last value of document member id
                                try {
                                    $update = $member_id_maker->update();
                                    if (!$update->status) {
                                        $result = false;
                                    }
                                } catch (Exception $exception) {
                                    throw new Exception($exception->getMessage());
                                }
                            }

                        }
                    }catch (Exception $exception){
                        throw new  Exception($exception->getMessage());
                    }

                }
                else{
                    throw new  Exception("Document id not generated");
                }

            }catch (Exception $exception){
                throw new Exception("Document id creator".$exception->getMessage());
            }

            return $result;

        }

        function custom_filter($array, $column, $key){
            return (array_search($key, array_column($array, $column)));
        }
        function index_number_in_array($array, $column, $key){
            return $this->custom_filter($array,$column,$key);
        }
        function index_number_in_list($array, $key){
            return $a = array_search($key, $array);
        }

        function negative_number($number){
            return $number - ($number + $number);
        }
        function document_source_option_name($document_type,$option_label){
            $label_name = "";
            $document_type_info = $this->initial_data->document_source($document_type);
            $options = $document_type_info['options'];
            $keys = array(
                "label"=> $option_label
            );
            $option_info = $this->initial_data->filter_in_array($options,$keys,false);
            if ($option_info){
                $label_name = $option_info['name'];
            }
            return $label_name;
        }

        function stock_incrementer($batch_id,$amount){
            $result = false;
            try{
                $sql = "value = value + :amount where type=:batch";
                $sql_data = array(
                    ":batch" => $batch_id,
                    ":amount" => $amount,
                );
                $update = $this->modifier("last_updates",$sql,$sql_data);
                if ($update){
                    $result = true;
                }
                else{
                    throw new Exception("Item stock not updated");
                }

            }catch (Exception $exception){
                throw new Exception("Stock incrementer fail for".$exception->getMessage());
            }

            return $result;

        }
        function change_last_update($type,$value,$option="",$default_user_info=false,$user_row_id="",$device_id=""){
            $result = false;
            try{
                if ($default_user_info){
                    $user_cookies = $this->user_cookies_data();
                    $user_row_id = $user_cookies['logged_user_row_id'];
                    $device_id = $user_cookies['device'];
                }

                $last_update = new assign_last_update($type,$option,$user_row_id,$device_id,$value,"last_updates","",$this->connection);
                $status = $last_update->status;
                if ($status){
                    return $status;
                }
            }catch (Exception $exception){
                throw new Exception("Last update change failed for ".$exception->getMessage());
            }
            return $result;
        }

        function filter_in_array($list,$filter_keys,$list_data=true,$negative=false,$original_index=false,$lower_string=false){
            return $this->initial_data->filter_in_array($list,$filter_keys,$list_data,$negative,$original_index,$lower_string);
        }
        function total_amount_for_report($sources){
            $total_amount = 0;
            foreach ($sources as $source){
                $amount = $source['amount'];

                $total_amount += $amount;
            }
            return $total_amount;
        }

        function account_manager($document_model,$branch_id="",$from_main_domain=false){
            $result = false;
            $logged_branch_id = $this->logged_branch_id();
            if ($branch_id){
                $logged_branch_id = $branch_id;
            }
            if (!$logged_branch_id){
                throw new Exception("Branch required in account manager type ");
            }
            $common = $this;
            $date_time = $common->custom_time();

            $sub_domain_info = array();
            $sub_domain = $this->sub_domain();
            $original_connection = $common->connection;
            if ($from_main_domain){
                $common->connection = $common->main_domain_connection;
                $sub_domain_info = $this->sub_domain_info($sub_domain);
            }
            $retriever = new retrieve($common->connection);
            $software_info = $retriever->software_info(false,false,array("basic"=>true),false,true);
            $accounts_map = $software_info['accounts_map'];
            if (!$accounts_map){
                throw new Exception("Accounts map not set");
            }

            if ($document_model){
                if (isset($document_model['document_id']) and isset($document_model['document_type']) and isset($document_model['source'])){
                    $document_id = $document_model['document_id'];
                    $document_type = $document_model['document_type'];
                    // get this document type initial info for match mapping
                    $type_info = $this->initial_data->document_source($document_type);
                    if ($type_info){
                        $document_name = $type_info['name'];
                        $sources = $document_model['source'];
                        $document_options = $type_info['options'];
                        $sub_query = "(select transaction_type.id from map_sources  as document 
                        left join map_sources as event on document.id=event.parent_id 
                        left join map_sources as transaction_type on event.id=transaction_type.parent_id
                        where document.name=:document_name and document.active=:document_active and 
                        event.active = :event_active and transaction_type.active = :transaction_active)";
                        $columns = "map.*,parent.name as event_name,source.name as source_name,acc_source.dependency as account_source_dependency,
                        acc_grand_parent.name as account_source_grand_parent,acc_parent.name as account_source_parent";
                        $sql = " as map 
                        left join map_sources as source on map.document_source = source.id and source.active = '1' 
                        left join  map_sources as parent on source.parent_id = parent.id and parent.active = '1' 
                        left join map_sources as acc_source on map.account_source = acc_source.id and acc_source.active = '1' 
                        left join  map_sources as acc_parent on acc_source.parent_id = acc_parent.id and acc_parent.active = '1' 
                        left join  map_sources as acc_grand_parent on acc_parent.parent_id = acc_grand_parent.id and acc_grand_parent.active = '1' 
                        where map.document_source in $sub_query and map.accounts_map = :accounts_map";
                        $sql_data = array(
                            ":document_name" => $document_name,
                            ":document_active" => 1,
                            ":transaction_active" => 1,
                            ":event_active" => 1,
                            ":accounts_map" => $accounts_map,
                        );
                        /// get map sources by document type in mapping
                        $map_sources = $common->retriever("mapping",$columns,$sql,$sql_data,true);

                        $possible_list = array();
                        $data_list = array();
                        $source_ids = array();
                        $advance_source_ids = array();
                        foreach ($sources as $source){
                            $source_label = $source['name'];
                            $amount = $source['amount'];
                            $source_id = $source['source_id'];
                            $account_id = 0;
                            $method = "accural_paid_unpaid";
                            $note = "";
                            $subjective_amount = 0;
                            if (isset($source['method'])){
                                $method = $source['method'];
                            }
                            if (isset($source['account_id'])){
                                $account_id = $source['account_id'];
                            }
                            if (isset($source['note'])){
                                $note = $source['note'];
                            }
                            if (isset($source['subjective_amount'])){
                                $subjective_amount = $source['subjective_amount'];
                            }

                            $bank_id = "";
                            if (isset($source['bank_id'])){
                                $bank_id = $source['bank_id'];
                            }
                            $advance_source = "";
                            if (isset($source['advance_source'])){
                                $advance_source = $source['advance_source'];
                            }

                            $source_ids[] = $source_id;
                            $advance_source_ids[] = $advance_source;
                            //find this event info
                            $find_keys = array(
                                "label" => $source_label
                            );

                            $filter = $this->initial_data->filter_in_array($document_options,$find_keys,false);
                            if ($filter){
                                $source_name = $filter['name'];
                                /// now filter again for ensure this event is exist in map sources
                                $exist_find_keys = array(
                                    "event_name" => $source_name
                                );

                                $map_exist = $this->initial_data->filter_in_array($map_sources,$exist_find_keys);

                                if (!$map_exist){
//                                    throw new Exception("Map not exist for ".$source_name." event");
                                }
                                else{
                                    $i = 0;
                                    foreach ($map_exist as $map_item){
                                        $account_source = $map_item['account_source'];
                                        if (!$map_item['account_source_grand_parent']){
                                            if (!$account_id){
                                                throw new Exception("Account id undefined for parent wise map");
                                            }
                                            $account_source = $account_id;
                                        }
                                        $map_exist[$i]["amount"] = $amount;
                                        $map_exist[$i]["note"] = $note;
                                        $map_exist[$i]["account_source"] = $account_source;
                                        $map_exist[$i]["method"] = $method;
                                        $map_exist[$i]["bank_id"] = $bank_id;
                                        $map_exist[$i]["source_id"] = $source_id;
                                        $map_exist[$i]["advance_source"] = $advance_source;
                                        $map_exist[$i]["subjective_amount"] = $subjective_amount;

                                        $i++;
                                    }
                                    $possible_list = array_merge($possible_list,$map_exist);
                                }
                            }
                        }
                        if ($possible_list){
                            /// make entries for accounts
                            // one possible list upto 3 entry
                            foreach ($possible_list as $item){
                                $this_method = $item['method'];
                                $transaction_method_of_map = $item['transaction_method'];
                                $transaction_methods = explode(",",$transaction_method_of_map);
                                foreach ($transaction_methods as $t_method){
                                    if ($t_method == "cash_equivalent"){
                                        if ($this_method == "cash_only"){
                                            $data_list[] = array(
                                                ":document_id" => $document_id,
                                                ":branch_id" => $logged_branch_id,
                                                ":source_id" => $item['source_id'],
                                                ":advance_source" => $item['advance_source'],
                                                ":amount" => $item['amount'],
                                                ":method" => "cash_only",
                                                ":account_source" => $item['account_source'],
                                                ":document_source" => $item['document_source'],
                                                ":subjective_amount" => $item['subjective_amount'],
                                                ":note" => $item['note'],
                                                ":active" => 1,
                                                ":time" => $date_time
                                            );
                                        }
                                        $data_list[] = array(
                                            ":document_id" => $document_id,
                                            ":branch_id" => $logged_branch_id,
                                            ":source_id" => $item['source_id'],
                                            ":advance_source" => $item['advance_source'],
                                            ":amount" => $item['amount'],
                                            ":method" => $t_method,
                                            ":account_source" => $item['account_source'],
                                            ":document_source" => $item['document_source'],
                                            ":subjective_amount" => $item['subjective_amount'],
                                            ":note" => $item['note'],
                                            ":active" => 1,
                                            ":time" => $date_time
                                        );
                                    }
                                    else{
                                        $data_list[] = array(
                                            ":document_id" => $document_id,
                                            ":branch_id" => $logged_branch_id,
                                            ":source_id" => $item['source_id'],
                                            ":advance_source" => $item['advance_source'],
                                            ":amount" => $item['amount'],
                                            ":method" => $t_method,
                                            ":account_source" => $item['account_source'],
                                            ":document_source" => $item['document_source'],
                                            ":subjective_amount" => $item['subjective_amount'],
                                            ":note" => $item['note'],
                                            ":active" => 1,
                                            ":time" => $date_time
                                        );
                                    }
                                }


                            }

                            if ($data_list){
                                /// sent all data in accounts
                                $columns = "branch_id,document_id,source_id,amount,active,time,method,advance_source,account_source,document_source,note,subjective_amount";
                                $values = ":branch_id,:document_id,:source_id,:amount,:active,:time,:method,:advance_source,:account_source,:document_source,:note,:subjective_amount";
                                try{
                                    $send = $common->creator("accounts",$columns,$values,$data_list,true);
                                    if ($send){
                                        $result = true;
                                    }
                                }catch (Exception $exception){
                                    throw new Exception($exception->getMessage());
                                }
                            }
                        }
                        else{
//                            throw new Exception("Empty document source");
                        }
//                        return true;

                        //// calculate ending  balance before this time of all accounts
                        $now = $date_time;
                        $source_ids = array_unique($source_ids);
                        $ending_balance_date = $common->text_date_time("Y-m-d",$now);
                        $last_ending_balance_data = $common->ending_balances($source_ids,$logged_branch_id,array(),$ending_balance_date);

                        $accounts_types_data = $retriever->accounts_types_data();
                        if (isset($accounts_types_data['find_data'])){
                            $accounts_ids = array();
                            foreach ($accounts_types_data['find_data'] as $account){
                                $accounts_ids[] = $account['id'];
                            }
                            try{
                                $new_accounts_data = $retriever->report_data_by_account_param($accounts_ids,"","",true,false,$logged_branch_id,false,"",array(
                                    "by_time" => true,
                                    "document_id" => $document_id
                                ));
                                $possible_account_ids = array();
                                foreach ($new_accounts_data as $account_entry){
                                    $possible_account_ids[] = $account_entry['account_source'];
                                }
                                $possible_account_ids = array_unique($possible_account_ids);

                                $expected_methods = array("accural_paid_unpaid","cash_only","cash_equivalent");

                                //// make line new ending balance with some rule of accounts transactions
                                $ending_balance_updater = $this->ending_balance_updater($expected_methods,$source_ids,$accounts_types_data,$possible_account_ids,$last_ending_balance_data,$new_accounts_data,$logged_branch_id,$now,$advance_source_ids,$common);
                                if ($ending_balance_updater){
                                    $result = true;
                                }
                                /// update accounts calculate status
                                $accounts_calculate_update_entries = array();
                                foreach ($new_accounts_data as $info){
                                    $accounts_calculate_update_entries[] = array(
                                        ":id" => $info['id'],
                                        ":ending_balance_calculate" => 1
                                    );
                                }
                                if ($accounts_calculate_update_entries){
                                    try{
                                        $update_sql = "ending_balance_calculate = :ending_balance_calculate where id = :id";
                                        $update_calculate_status = $common->modifier("accounts",$update_sql,$accounts_calculate_update_entries,true);
                                        if (!$update_calculate_status){
                                            throw new Exception("Ending balance calculate status not change");
                                        }
                                    }catch (Exception $exception){
                                        throw new Exception($exception->getMessage());
                                    }
                                }
                            }catch (Exception $exception){
                                throw new Exception($exception->getMessage());
                            }


                        }
                        else{
                            throw new Exception("Accounts types not found");
                        }

                    }
                    else{
                        throw new Exception("Document type name undefined");
                    }

                }
            }
            $common->connection = $original_connection;
            // this bellow line will be removed when proper solution in come in.
            $result = true;
            return $result;
        }

        function action_of_delete_accounts_endings($document_id,$logged_branch_id){
            $result = false;
            $common = $this;
            $retriever = new retrieve($common->connection);
            //// calculate ending  balance before this time of all accounts
            $accounts_entries = $common->retriever("accounts","*","where document_id = :document_id",array(
                ":document_id" => $document_id
            ),true);
            $source_ids = array();
            $advance_source_ids = array();
            foreach ($accounts_entries as $account_entry){
                $source_ids[] = $account_entry['source_id'];
                $advance_source_ids[] = $account_entry['advance_source'];
            }
            $now = $common->custom_time();
            $source_ids = array_unique($source_ids);
            $last_ending_balance_data = $common->ending_balances($source_ids,$logged_branch_id);
            $accounts_types_data = $retriever->accounts_types_data();
            if (isset($accounts_types_data['find_data'])){
                $accounts_ids = array();
                foreach ($accounts_types_data['find_data'] as $account){
                    $accounts_ids[] = $account['id'];
                }
                try{
                    $new_accounts_data = $retriever->report_data_by_account_param($accounts_ids,"","",true,false,$logged_branch_id,false,"",array(
                        "by_time" => true,
                        "document_id" => $document_id,
                        "ending_balance_calculate" => false,
                    ));
                    /// reverse all accounts transaction types
                    foreach ($new_accounts_data as $index => $account_info){
                        $transaction_type = $account_info['transaction_type'];
                        $reverse_rule = array(
                            "credit" => "debit",
                            "debit"  => "credit"
                        );
                        $new_accounts_data[$index]['transaction_type'] = $reverse_rule[$transaction_type];
                    }

                    $expected_methods = array("accural_paid_unpaid","cash_only","cash_equivalent");

                    $possible_account_ids = array();
                    foreach ($new_accounts_data as $account_entry){
                        $possible_account_ids[] = $account_entry['account_source'];
                    }

                    $possible_account_ids = array_unique($possible_account_ids);
                    //// make line new ending balance with some rule of accounts transactions
                    $ending_balance_update = $this->ending_balance_updater($expected_methods,$source_ids,$accounts_types_data,$possible_account_ids,$last_ending_balance_data,$new_accounts_data,$logged_branch_id,$now,$advance_source_ids,$common);
                    if ($ending_balance_update){
                        $result = true;
                    }


                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }

            }
            else{
                throw new Exception("Accounts types not found");
            }
            $result = true;

            return $result;
        }
        function ending_balance_updater($expected_methods,$source_ids,$accounts_types_data,$possible_account_ids,$last_ending_balance_data,$new_accounts_data,$logged_branch_id,$now,$advance_source_ids,$common_object){
            $result = false;
            $common = $common_object;
            $new_ending_balance_entries = array();
            foreach ($expected_methods as $method){
                foreach ($source_ids as $source_id){
                    foreach ($accounts_types_data['find_data'] as $account_info){
                        $account_id = $account_info['id'];
                        if (strlen($common->index_number_in_list($possible_account_ids,$account_id))){
                            $ending_balance = 0;
                            $total_debit = 0;
                            $total_credit = 0;
                            $document_source_wise_total = array();
                            $last_ending = $common->filter_in_array($last_ending_balance_data,array(
                                "source_id" => $source_id,
                                "account_id" => $account_id,
                                "method" => $method,
                            ),false);

                            if ($last_ending){
                                $ending_balance = $last_ending['amount'];
                                $document_source_wise_total_array = $last_ending['document_source_wise_total'];
                                $json_decode = json_decode($document_source_wise_total_array,true);
                                if (gettype($json_decode) == "array"){
                                    $document_source_wise_total = $json_decode;
                                }
                                $total_credit = $last_ending['total_credit'];
                                $total_debit = $last_ending['total_debit'];
                            }
                            $starting_balance = $ending_balance;
                            $current_credit = 0;
                            $current_debit = 0;
                            $filter_array = array(
                                "account_source" => $account_id,
                                "source_id" => $source_id,
                                "method" => $method,
                            );
                            $filter_data = $common->filter_in_array($new_accounts_data,$filter_array);

                            foreach ($filter_data as $index => $item){
                                $amount = $item['amount'];
                                $transaction_type = $item['transaction_type'];
                                $grand_parent_name = $item['grand_parent_name'];
                                $document_source = $item['document_source'];
                                $subjective_amount = $item['subjective_amount'];
                                $entry_method = $item['method'];
                                $calculate = true;
                                if ($calculate){
                                    if (strtolower($grand_parent_name) ==  "assets" or strtolower($grand_parent_name) ==  "expenses"){
                                        if ($transaction_type == "debit"){
                                            $ending_balance += $amount;
                                            $total_debit += $amount;
                                            $current_debit += $amount;
                                        }
                                        else{
                                            $ending_balance -= $amount;
                                            $total_credit += $amount;
                                            $current_credit += $amount;
                                        }
                                    }
                                    else{
                                        if ($transaction_type == "credit"){
                                            $ending_balance += $amount;
                                            $total_credit += $amount;
                                            $current_credit += $amount;
                                        }
                                        else{
                                            $ending_balance -= $amount;
                                            $total_debit += $amount;
                                            $current_debit += $amount;
                                        }
                                    }
                                    if (isset($document_source_wise_total[$document_source])){
                                        $document_source_wise_total[$document_source]['subjective_amount'] += $subjective_amount;
                                        $document_source_wise_total[$document_source]['self_amount'] += $amount;
                                    }
                                    else{
                                        $document_source_wise_total[$document_source]['subjective_amount'] = $subjective_amount;
                                        $document_source_wise_total[$document_source]['self_amount'] = $amount;
                                    }

                                }

                            }

                            if ($current_credit or $current_debit){
                                $new_ending_balance_entries[] = array(
                                    ":branch_id" => $logged_branch_id,
                                    ":amount" => $ending_balance,
                                    ":source_id" => $source_id,
                                    ":account_id" => $account_id,
                                    ":method" => $method,
                                    ":time" => $now,
                                    ":total_debit" => $total_debit,
                                    ":total_credit" => $total_credit,
                                    ":document_source_wise_total" => json_encode($document_source_wise_total),
                                );
                            }

                        }



                    }
                }
            }

            if ($new_ending_balance_entries){
                try{
                    $ending_columns = "source_id,account_id,amount,time,branch_id,method,total_debit,total_credit,document_source_wise_total";
                    $ending_values = ":source_id,:account_id,:amount,:time,:branch_id,:method,:total_debit,:total_credit,:document_source_wise_total";
                    $send = $common->creator("accounts_ending_balances",$ending_columns,$ending_values,$new_ending_balance_entries,true);
                    if (!$send){
                        throw new Exception("Ending balance last update not send");
                    }
                    else{
                        /// we are calculating of bank cash,user balance,item stock
                        // find out user ids from model source id
                        // find out branch_item_id,bank cash from model advance source
                        $customer_ids = array();
                        $vendor_ids = array();
                        $bank_ids = array();
                        $branch_item_ids = array();
                        $customer_vendor_item_ids = array();
                        $account_receivable_account_id = 0;
                        $account_payable_account_id = 0;
                        $sms_account_id = 0;
                        foreach ($accounts_types_data['find_data'] as $account){
                            $account_grand_parent_name = $account['grand_parent_name'];
                            $account_name = $account['name'];
                            if (strtolower($account_grand_parent_name) == 'liabilities' and strtolower($account_name) == 'accounts payable'){
                                $account_payable_account_id = $account['id'];
                            }
                            if (strtolower($account_grand_parent_name) == 'liabilities' and strtolower($account_name) == 'sms'){
                                $sms_account_id = $account['id'];
                            }
                            if (strtolower($account_grand_parent_name) == 'assets' and strtolower($account_name) == 'accounts receivable'){
                                $account_receivable_account_id = $account['id'];
                            }
                        }
                        $user_account_ids = array_unique(array($account_payable_account_id,$account_receivable_account_id,$sms_account_id));

                        foreach (array_unique(array_merge($source_ids,$advance_source_ids)) as $source_id){
                            if ($source_id and strlen($source_id) == 66){
                                $id_type_name = $this->id_type_name($source_id);
                                if ($id_type_name == "customer"){
                                    $customer_ids[] = $source_id;
                                }
                                elseif ($id_type_name == "vendor"){
                                    $vendor_ids[] = $source_id;
                                }
                                elseif ($id_type_name == "bank_cash"){
                                    $bank_ids[] = $source_id;
                                }
                                elseif ($id_type_name == "branch_item"){
                                    $branch_item_ids[] = $source_id;
                                }
                                elseif ($id_type_name == "customer_vendor_item"){
                                    $customer_vendor_item_ids[] = $source_id;
                                }


                            }
                        }
                        $join_bank_branch_item_ids = $common->sql_in_maker(array_merge($bank_ids,$branch_item_ids,$customer_vendor_item_ids));

                        $map_sources_by_advance_source = $common->retriever("map_sources","*","where dependency in($join_bank_branch_item_ids)",array(),true);
                        $bank_cash_account_ids = array();
                        $branch_item_account_ids = array();
                        $reserve_branch_item_account_ids = array();
                        $customer_vendor_item_account_ids = array();

                        foreach ($bank_ids as $bank_id){
                            $filter = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $bank_id
                            ),false);
                            if ($filter){
                                $bank_cash_account_ids[] = $filter['id'];
                            }
                        }

                        foreach ($branch_item_ids as $branch_item_id){
                            $filter = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $branch_item_id,
                                "advance_type" => "branch_item"
                            ),false);
                            if ($filter){
                                $branch_item_account_ids[] = $filter['id'];
                            }
                        }
                        foreach ($branch_item_ids as $branch_item_id){
                            $filter = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $branch_item_id,
                                "advance_type" => "reserve_branch_item"
                            ),false);
                            if ($filter){
                                $reserve_branch_item_account_ids[] = $filter['id'];
                            }
                        }

                        foreach ($customer_vendor_item_ids as $customer_vendor_item_id){
                            $filter = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $customer_vendor_item_id
                            ),false);
                            if ($filter){
                                $customer_vendor_item_account_ids[] = $filter['id'];
                            }
                        }
                        $store_account_ids = array();
                        $retriever = new retrieve();
                        $store_account_template = $retriever->store_account_template();
                        if (isset($store_account_template['store_account_template'])){
                            $template = $store_account_template['store_account_template'];
                            foreach ($template as $t_data){
                                if ($t_data['parent'] == "store_account"){
                                    $store_account_ids = $t_data['store_account_flow'];
                                }
                            }
                        }



                        $current_date = date("Y-m-d");
                        $customer_ids = array_unique($customer_ids);
                        $vendor_ids = array_unique($vendor_ids);
                        $bank_ids = array_unique($bank_ids);
                        $branch_item_ids = array_unique($branch_item_ids);
                        $last_ending_balance_users = $this->ending_balances(array_merge($customer_ids,$vendor_ids),null,$user_account_ids,$current_date,"accural_paid_unpaid");
                        $last_ending_balance_bank_cashes = $this->ending_balances(array(),null,$bank_cash_account_ids,$current_date,"cash_equivalent");
                        $last_ending_balance_branch_items = $this->ending_balances(array(),null,$branch_item_account_ids,$current_date,"accural_paid_unpaid");
                        $last_ending_balance_reserve_branch_items = $this->ending_balances(array(),null,$reserve_branch_item_account_ids,$current_date,"accural_paid_unpaid");
                        $last_ending_balance_store_accounts = $this->ending_balances(array(),$logged_branch_id,$store_account_ids,$current_date,"accural_paid_unpaid");

                        //// user balance update
                        $user_balance_update_entries = array();
                        $user_sms_balance_update_entries = array();
                        $bank_cash_update_entries = array();
                        $branch_item_update_entries = array();
                        $reserve_branch_item_update_entries = array();
                        $customer_vendor_item_update_entries = array();
                        $store_update_entries = array();
                        foreach ($customer_ids as $user_id){
                            $filter_last_data = $common->filter_in_array($last_ending_balance_users,array(
                                "account_id" => $account_receivable_account_id,
                                "source_id" => $user_id,
                            ));
                            $account_balance = $this->total_amount_for_report($filter_last_data);
                            /// receivable balance negative meaning user balance positive
                            /// and receivable balance positive meaning user balance negative
                            if ($account_balance > 0){
                                $account_balance = $this->negative_number($account_balance);
                            }
                            elseif($account_balance < 0){
                                $account_balance = abs($account_balance);
                            }
                            $user_balance_update_entries[] = array(
                                ":new_balance" => $account_balance,
                                ":user_id" => $user_id
                            );
                        }

                        //// sms balance
                        foreach ($customer_ids as $user_id){
                            $filter_last_data = $common->filter_in_array($last_ending_balance_users,array(
                                "account_id" => $sms_account_id,
                                "source_id" => $user_id,
                            ));
                            $account_balance = $this->total_amount_for_report($filter_last_data);

                            $user_sms_balance_update_entries[] = array(
                                ":new_balance" => $account_balance,
                                ":user_id" => $user_id
                            );
                        }



                        foreach ($vendor_ids as $user_id){
                            $filter_last_data = $common->filter_in_array($last_ending_balance_users,array(
                                "account_id" => $account_payable_account_id,
                                "source_id" => $user_id,
                            ));
                            $account_balance = $this->total_amount_for_report($filter_last_data);
                            /// receivable balance negative meaning user balance positive
                            /// and receivable balance positive meaning user balance negative
                            if ($account_balance > 0){
                                $account_balance = $this->negative_number($account_balance);
                            }
                            elseif($account_balance < 0){
                                $account_balance = abs($account_balance);
                            }

                            $user_balance_update_entries[] = array(
                                ":new_balance" => $account_balance,
                                ":user_id" => $user_id
                            );
                        }


                        foreach ($bank_ids as $bank_id){
                            $filter_account_info = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $bank_id
                            ),false);
                            if ($filter_account_info){
                                $filter_last_data = $common->filter_in_array($last_ending_balance_bank_cashes,array(
                                    "account_id" => $filter_account_info['id'],
                                ));
                                $account_balance = $this->total_amount_for_report($filter_last_data);
                                $bank_cash_update_entries[] = array(
                                    ":new_balance" => $account_balance,
                                    ":bank_id" => $bank_id
                                );
                            }
                        }
                        foreach ($branch_item_ids as $branch_item_id){
                            $filter_account_info = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $branch_item_id,
                                "advance_type" => "branch_item"
                            ),false);
                            if ($filter_account_info){
                                $filter_last_data = $common->filter_in_array($last_ending_balance_branch_items,array(
                                    "account_id" => $filter_account_info['id'],
                                ));
                                $account_balance = $this->total_amount_for_report($filter_last_data);
                                $branch_item_update_entries[] = array(
                                    ":new_balance" => $account_balance,
                                    ":branch_item_id" => $branch_item_id
                                );
                            }
                        }
                        /// reserve stock
                        foreach ($branch_item_ids as $branch_item_id){
                            $filter_account_info = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $branch_item_id,
                                "advance_type" => "reserve_branch_item"
                            ),false);
                            if ($filter_account_info){
                                $filter_last_data = $common->filter_in_array($last_ending_balance_reserve_branch_items,array(
                                    "account_id" => $filter_account_info['id'],
                                ));
                                $account_balance = $this->total_amount_for_report($filter_last_data);
                                $reserve_branch_item_update_entries[] = array(
                                    ":new_balance" => $account_balance,
                                    ":branch_item_id" => $branch_item_id
                                );
                            }
                        }


                        foreach ($customer_vendor_item_ids as $customer_vendor_item_id){
                            $filter_account_info = $common->filter_in_array($map_sources_by_advance_source,array(
                                "dependency" => $customer_vendor_item_id
                            ),false);
                            if ($filter_account_info){
                                $filter_last_data = $common->filter_in_array($last_ending_balance_branch_items,array(
                                    "account_id" => $filter_account_info['id'],
                                ));
                                $account_balance = $this->total_amount_for_report($filter_last_data);
                                $customer_vendor_item_update_entries[] = array(
                                    ":new_balance" => $account_balance,
                                    ":user_item_id" => $customer_vendor_item_id
                                );
                            }
                        }

                        //// store account balance
                        if ($last_ending_balance_store_accounts){
                            $account_balance = $this->total_amount_for_report($last_ending_balance_store_accounts);
                            $store_update_entries[] = array(
                                ":new_balance" => $account_balance,
                                ":branch_id" => $logged_branch_id
                            );
                        }




                        //// update all account information
                        $user_balance_update = $common->modifier("customer_vendors","balance = :new_balance where user_id = :user_id",$user_balance_update_entries,true);
                        if (!$user_balance_update){
                            throw new Exception("Customer vendor balance update failed");
                        }
                        //// update all sms account information
                        $user_sms_balance_update = $common->modifier("customer_vendors","sms_balance = :new_balance where user_id = :user_id",$user_sms_balance_update_entries,true);
                        if (!$user_sms_balance_update){
                            throw new Exception("User sms balance update failed");
                        }

                        $bank_cash_balance_update = $common->modifier("bank_cashes","balance = :new_balance where bank_id = :bank_id",$bank_cash_update_entries,true);
                        if (!$bank_cash_balance_update){
                            throw new Exception("Bank cash balance update failed");
                        }
                        $branch_item_balance_update = $common->modifier("branch_items","stock = :new_balance where branch_item_id = :branch_item_id",$branch_item_update_entries,true);
                        if (!$branch_item_balance_update){
                            throw new Exception("Branch item stock update failed");
                        }
                        $branch_item_balance_update = $common->modifier("branch_items","reserve_stock = :new_balance where branch_item_id = :branch_item_id",$reserve_branch_item_update_entries,true);
                        if (!$branch_item_balance_update){
                            throw new Exception("Branch item stock update failed");
                        }


                        $customer_vendor_item_balance_update = $common->modifier("customer_vendor_items","stock = :new_balance where user_item_id = :user_item_id",$customer_vendor_item_update_entries,true);
                        if (!$customer_vendor_item_balance_update){
                            throw new Exception("Branch item stock update failed");
                        }
                        $store_account_update = $common->modifier("branches","balance = :new_balance where branch_id = :branch_id",$store_update_entries,true);
                        if (!$store_account_update){
                            throw new Exception("Store account update failed");
                        }

                        //// calculation update of branch items with stock and reserve stock
                        $join_branch_item_ids = $this->sql_in_maker($branch_item_ids);
                        if($join_branch_item_ids){
                            $stock_update = $common->modifier("branch_items","stock = stock - reserve_stock where branch_item_id in($join_branch_item_ids)",array());
                            if (!$stock_update){
                                throw new Exception("Stock account update failed");
                            }
                        }


                        


                    }
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
                $result = true;
            }
            else{
                $result = true;
            }
            return $result;
        }
        function map_source_by_document_type($document_type){
            $result = array();
            $type_info = $this->initial_data->document_source($document_type);
            if ($type_info) {
                $accounts_map_info = $this->session_accounts_map_info();
                $accounts_map = $accounts_map_info['accounts_map'];
                if (!$accounts_map){
                    throw new Exception("Accounts map not set");
                }

                $document_name = $type_info['name'];
                $sub_query = "(select transaction_type.id from map_sources  as document 
                left join map_sources as event on document.id=event.parent_id 
                left join map_sources as transaction_type on event.id=transaction_type.parent_id
                where document.name=:document_name and document.active=:document_active and 
                event.active = :event_active and transaction_type.active = :transaction_active)";
                $columns = "map.*,parent.name as event_name,source.name as source_name,acc_source.dependency as account_source_dependency,
                acc_grand_parent.name as account_source_grand_parent,acc_parent.name as account_source_parent";
                $sql = " as map 
                left join map_sources as source on map.document_source = source.id and source.active = '1' 
                left join  map_sources as parent on source.parent_id = parent.id and parent.active = '1' 
                left join map_sources as acc_source on map.account_source = acc_source.id and acc_source.active = '1' 
                left join  map_sources as acc_parent on acc_source.parent_id = acc_parent.id and acc_parent.active = '1' 
                left join  map_sources as acc_grand_parent on acc_parent.parent_id = acc_grand_parent.id and acc_grand_parent.active = '1' 
                where map.document_source in $sub_query and map.accounts_map = :accounts_map";
                $sql_data = array(
                    ":document_name" => $document_name,
                    ":document_active" => 1,
                    ":transaction_active" => 1,
                    ":event_active" => 1,
                    ":accounts_map" => $accounts_map,
                );
                /// get map sources by document type in mapping
                $map_sources = $this->retriever("mapping",$columns,$sql,$sql_data,true);
                $result = $map_sources;
            }
            else{
                throw new Exception("Document type name undefined");
            }
            return $result;
        }
        function accounts_entries($document_model,$map_source_param = array()){
            $result = array();
            $logged_branch_id = $this->logged_branch_id();
            if (isset($document_model['branch_id'])){
                $logged_branch_id = $document_model['branch_id'];
                if (!$logged_branch_id){
                    throw new Exception("Branch required");
                }
            }
            else{
                throw new Exception("Branch required in model key");
            }
            $common = $this;
            $date_time = $common->custom_time();
            if (isset($_REQUEST['issue_date'])){
                $time = $common->text_date_time("H:i:s",$date_time);
                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
            }

            if ($document_model){
                if (isset($document_model['document_id']) and isset($document_model['document_type']) and isset($document_model['source'])){
                    $document_id = $document_model['document_id'];
                    $document_type = $document_model['document_type'];
                    // get this document type initial info for match mapping
                    $type_info = $this->initial_data->document_source($document_type);
                    if ($type_info){
                        $document_name = $type_info['name'];
                        $sources = $document_model['source'];
                        $document_options = $type_info['options'];

                        $map_sources = array();
                        if ($map_source_param){
                            $map_sources = $map_source_param;
                        }
                        else{
                            /// get map sources by document type in mapping
                            try{
                                $map_sources = $this->map_source_by_document_type($document_type);
                            }catch (Exception $exception){
                                throw new Exception($exception->getMessage());
                            }
                        }

                        $possible_list = array();
                        $data_list = array();
                        $source_ids = array();
                        $advance_source_ids = array();
                        foreach ($sources as $source){
                            $source_label = $source['name'];
                            $amount = $source['amount'];
                            $source_id = $source['source_id'];
                            $account_id = 0;
                            $method = "accural_paid_unpaid";
                            $note = "";
                            $subjective_amount = 0;
                            if (isset($source['method'])){
                                $method = $source['method'];
                            }
                            if (isset($source['account_id'])){
                                $account_id = $source['account_id'];
                            }
                            if (isset($source['note'])){
                                $note = $source['note'];
                            }
                            if (isset($source['subjective_amount'])){
                                $subjective_amount = $source['subjective_amount'];
                            }

                            $bank_id = "";
                            if (isset($source['bank_id'])){
                                $bank_id = $source['bank_id'];
                            }
                            $advance_source = "";
                            if (isset($source['advance_source'])){
                                $advance_source = $source['advance_source'];
                            }

                            $source_ids[] = $source_id;
                            $advance_source_ids[] = $advance_source;
                            //find this event info
                            $find_keys = array(
                                "label" => $source_label
                            );

                            $filter = $this->initial_data->filter_in_array($document_options,$find_keys,false);
                            if ($filter){
                                $source_name = $filter['name'];
                                /// now filter again for ensure this event is exist in map sources
                                $exist_find_keys = array(
                                    "event_name" => $source_name
                                );

                                $map_exist = $this->initial_data->filter_in_array($map_sources,$exist_find_keys);

                                if (!$map_exist){
//                                    throw new Exception("Map not exist for ".$source_name." event");
                                }
                                else{
                                    $i = 0;
                                    foreach ($map_exist as $map_item){
                                        $account_source = $map_item['account_source'];
                                        if (!$map_item['account_source_grand_parent']){
                                            if (!$account_id){
                                                throw new Exception("Account id undefined for parent wise map");
                                            }
                                            $account_source = $account_id;
                                        }
                                        $map_exist[$i]["amount"] = $amount;
                                        $map_exist[$i]["note"] = $note;
                                        $map_exist[$i]["account_source"] = $account_source;
                                        $map_exist[$i]["method"] = $method;
                                        $map_exist[$i]["bank_id"] = $bank_id;
                                        $map_exist[$i]["source_id"] = $source_id;
                                        $map_exist[$i]["advance_source"] = $advance_source;
                                        $map_exist[$i]["subjective_amount"] = $subjective_amount;

                                        $i++;
                                    }
                                    $possible_list = array_merge($possible_list,$map_exist);
                                }
                            }
                        }
                        if ($possible_list){
                            /// make entries for accounts
                            // one possible list upto 3 entry
                            foreach ($possible_list as $item){
                                $this_method = $item['method'];
                                $transaction_method_of_map = $item['transaction_method'];
                                $transaction_methods = explode(",",$transaction_method_of_map);
                                foreach ($transaction_methods as $t_method){
                                    if ($t_method == "cash_equivalent"){
                                        if ($this_method == "cash_only"){
                                            $data_list[] = array(
                                                ":document_id" => $document_id,
                                                ":branch_id" => $logged_branch_id,
                                                ":source_id" => $item['source_id'],
                                                ":advance_source" => $item['advance_source'],
                                                ":amount" => $item['amount'],
                                                ":method" => "cash_only",
                                                ":account_source" => $item['account_source'],
                                                ":document_source" => $item['document_source'],
                                                ":subjective_amount" => $item['subjective_amount'],
                                                ":note" => $item['note'],
                                                ":active" => 1,
                                                ":time" => $date_time
                                            );
                                        }
                                        $data_list[] = array(
                                            ":document_id" => $document_id,
                                            ":branch_id" => $logged_branch_id,
                                            ":source_id" => $item['source_id'],
                                            ":advance_source" => $item['advance_source'],
                                            ":amount" => $item['amount'],
                                            ":method" => $t_method,
                                            ":account_source" => $item['account_source'],
                                            ":document_source" => $item['document_source'],
                                            ":subjective_amount" => $item['subjective_amount'],
                                            ":note" => $item['note'],
                                            ":active" => 1,
                                            ":time" => $date_time
                                        );
                                    }
                                    else{
                                        $data_list[] = array(
                                            ":document_id" => $document_id,
                                            ":branch_id" => $logged_branch_id,
                                            ":source_id" => $item['source_id'],
                                            ":advance_source" => $item['advance_source'],
                                            ":amount" => $item['amount'],
                                            ":method" => $t_method,
                                            ":account_source" => $item['account_source'],
                                            ":document_source" => $item['document_source'],
                                            ":subjective_amount" => $item['subjective_amount'],
                                            ":note" => $item['note'],
                                            ":active" => 1,
                                            ":time" => $date_time
                                        );
                                    }
                                }


                            }

                            if ($data_list){
                                $result = $data_list;
                            }
                        }
                        else{
//                            throw new Exception("Empty document source");
                        }
                    }
                    else{
                        throw new Exception("Document type name undefined");
                    }

                }
            }
            return $result;
        }
        function accounts_ending_balance_entries($document_model,$map_source_param = array()){
            $result = false;
            $logged_branch_id = $this->logged_branch_id();
            if (isset($document_model['branch_id'])){
                $logged_branch_id = $document_model['branch_id'];
                if (!$logged_branch_id){
                    throw new Exception("Branch required");
                }
            }
            else{
                throw new Exception("Branch required in model key");
            }
            $common = $this;
            $date_time = $common->custom_time();
            if (isset($_REQUEST['issue_date'])){
                $time = $common->text_date_time("H:i:s",$date_time);
                $date_time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$time);
            }

            if ($document_model){
                if (isset($document_model['document_id']) and isset($document_model['document_type']) and isset($document_model['source'])){
                    $document_id = $document_model['document_id'];
                    $document_type = $document_model['document_type'];
                    // get this document type initial info for match mapping
                    $type_info = $this->initial_data->document_source($document_type);
                    if ($type_info){
                        $document_name = $type_info['name'];
                        $sources = $document_model['source'];
                        $document_options = $type_info['options'];

                        $map_sources = array();
                        if ($map_source_param){
                            $map_sources = $map_source_param;
                        }
                        else{
                            /// get map sources by document type in mapping
                            try{
                                $map_sources = $this->map_source_by_document_type($document_type);
                            }catch (Exception $exception){
                                throw new Exception($exception->getMessage());
                            }
                        }

                        $possible_list = array();
                        $data_list = array();
                        $source_ids = array();
                        $advance_source_ids = array();
                        foreach ($sources as $source){
                            $source_label = $source['name'];
                            $amount = $source['amount'];
                            $source_id = $source['source_id'];
                            $account_id = 0;
                            $method = "accural_paid_unpaid";
                            $note = "";
                            $subjective_amount = 0;
                            if (isset($source['method'])){
                                $method = $source['method'];
                            }
                            if (isset($source['account_id'])){
                                $account_id = $source['account_id'];
                            }
                            if (isset($source['note'])){
                                $note = $source['note'];
                            }
                            if (isset($source['subjective_amount'])){
                                $subjective_amount = $source['subjective_amount'];
                            }

                            $bank_id = "";
                            if (isset($source['bank_id'])){
                                $bank_id = $source['bank_id'];
                            }
                            $advance_source = "";
                            if (isset($source['advance_source'])){
                                $advance_source = $source['advance_source'];
                            }

                            $source_ids[] = $source_id;
                            $advance_source_ids[] = $advance_source;
                            //find this event info
                            $find_keys = array(
                                "label" => $source_label
                            );

                            $filter = $this->initial_data->filter_in_array($document_options,$find_keys,false);
                            if ($filter){
                                $source_name = $filter['name'];
                                /// now filter again for ensure this event is exist in map sources
                                $exist_find_keys = array(
                                    "event_name" => $source_name
                                );

                                $map_exist = $this->initial_data->filter_in_array($map_sources,$exist_find_keys);

                                if (!$map_exist){
//                                    throw new Exception("Map not exist for ".$source_name." event");
                                }
                                else{
                                    $i = 0;
                                    foreach ($map_exist as $map_item){
                                        $account_source = $map_item['account_source'];
                                        if (!$map_item['account_source_grand_parent']){
                                            if (!$account_id){
                                                throw new Exception("Account id undefined for parent wise map");
                                            }
                                            $account_source = $account_id;
                                        }
                                        $map_exist[$i]["amount"] = $amount;
                                        $map_exist[$i]["note"] = $note;
                                        $map_exist[$i]["account_source"] = $account_source;
                                        $map_exist[$i]["method"] = $method;
                                        $map_exist[$i]["bank_id"] = $bank_id;
                                        $map_exist[$i]["source_id"] = $source_id;
                                        $map_exist[$i]["advance_source"] = $advance_source;
                                        $map_exist[$i]["subjective_amount"] = $subjective_amount;

                                        $i++;
                                    }
                                    $possible_list = array_merge($possible_list,$map_exist);
                                }
                            }
                        }
                        if ($possible_list){

                        }
                        else{
//                            throw new Exception("Empty document source");
                        }


                        $retriever = new retrieve($common->connection);
                        //// calculate ending  balance before this time of all accounts
                        $now = $date_time;
                        $source_ids = array_unique($source_ids);
                        $ending_balance_date = $common->text_date_time("Y-m-d",$now);
                        $last_ending_balance_data = $common->ending_balances($source_ids,$logged_branch_id,array(),$ending_balance_date);

                        $accounts_types_data = $retriever->accounts_types_data();
                        if (isset($accounts_types_data['find_data'])){
                            $accounts_ids = array();
                            foreach ($accounts_types_data['find_data'] as $account){
                                $accounts_ids[] = $account['id'];
                            }
                            try{
                                $new_accounts_data = $retriever->report_data_by_account_param($accounts_ids,"","",true,false,$logged_branch_id,false,"",array(
                                    "by_time" => true,
                                    "document_id" => $document_id
                                ));
                                $possible_account_ids = array();
                                foreach ($new_accounts_data as $account_entry){
                                    $possible_account_ids[] = $account_entry['account_source'];
                                }
                                $possible_account_ids = array_unique($possible_account_ids);

                                $expected_methods = array("accural_paid_unpaid","cash_only","cash_equivalent");

                                //// make line new ending balance with some rule of accounts transactions
                                $ending_balance_updater = $this->ending_balance_updater($expected_methods,$source_ids,$accounts_types_data,$possible_account_ids,$last_ending_balance_data,$new_accounts_data,$logged_branch_id,$now,$advance_source_ids,$common);
                                if ($ending_balance_updater){
                                    $result = true;
                                }
                                /// update accounts calculate status
                                $accounts_calculate_update_entries = array();
                                foreach ($new_accounts_data as $info){
                                    $accounts_calculate_update_entries[] = array(
                                        ":id" => $info['id'],
                                        ":ending_balance_calculate" => 1
                                    );
                                }
                                if ($accounts_calculate_update_entries){
                                    try{
                                        $update_sql = "ending_balance_calculate = :ending_balance_calculate where id = :id";
                                        $update_calculate_status = $common->modifier("accounts",$update_sql,$accounts_calculate_update_entries,true);
                                        if (!$update_calculate_status){
                                            throw new Exception("Ending balance calculate status not change");
                                        }
                                    }catch (Exception $exception){
                                        throw new Exception($exception->getMessage());
                                    }
                                }
                            }catch (Exception $exception){
                                throw new Exception($exception->getMessage());
                            }


                        }
                        else{
                            throw new Exception("Accounts types not found");
                        }


                    }
                    else{
                        throw new Exception("Document type name undefined");
                    }

                }
            }
            return $result;
        }

        function ending_balances($source_ids=array(),$branch_id=null,$account_ids=array(),$last_date=null,$transaction_method=""){
            $common = $this;
            $source_ids = array_unique($source_ids);
            $join_source_ids = $common->sql_in_maker($source_ids);
            $ending_balance_sql = " as eb_1
            where eb_1.id IN (
                SELECT MAX(eb_2.id)
                FROM accounts_ending_balances as eb_2 
                ";

            $ending_balance_sql .= "
            where 
            eb_2.id > :initial_id  
            ";
            if ($source_ids){
                $ending_balance_sql .= "
                and eb_2.source_id in($join_source_ids) 
                ";
            }

            $sql_data = array(
                ":initial_id" => 0
            );
            if ($account_ids){
                $join_account_ids = $common->sql_in_maker($account_ids);
                $ending_balance_sql .= " and eb_2.account_id in($join_account_ids)";
            }
            if ($branch_id){
                $ending_balance_sql .= " and eb_2.branch_id = :branch_id ";
                $sql_data[':branch_id'] = $branch_id;
            }
            if ($transaction_method){
                $ending_balance_sql .= " and eb_2.method = :method ";
                $sql_data[':method'] = $transaction_method;
            }

            if ($last_date){
                $ending_balance_sql .= " and DATE(eb_2.time) <= :end_date ";
                $sql_data[':end_date'] = $last_date;
            }

            $ending_balance_sql .= "
                GROUP BY eb_2.source_id,eb_2.account_id,eb_2.method,eb_2.branch_id
            ";

            $ending_balance_sql .= " ) ";
            $ending_balance_sql .= " order by eb_1.id desc";

            $last_ending_balance_data = $common->retriever("accounts_ending_balances","eb_1.*,date(eb_1.time) as date",$ending_balance_sql,$sql_data,true);

            return $last_ending_balance_data;
        }
        function viewable_document_options(){
            return array(
                "cash_sale","sale_return","cash_bill","bill_return","transfer_bill","transferred_bill",
                "delivery_challan","sale_recognition","stock_recognition","damage_out",
            );
        }

        function bangla_switch(){
            return 0;
        }
        function number_conversion ($number_str,$type){
            $EnglishToBanglaNumber= array("1" =>"১","2" =>"২","3" =>"৩","4" =>"৪","5" =>"৫","6" =>"৬","7" =>"৭","8" =>"৮","9" =>"৯","0" =>"০","%"=>"%");
            $BanglaToEnglishNumber=array_flip($EnglishToBanglaNumber);
            $array = array();
            if($type=="b2e"){
                $array= $BanglaToEnglishNumber;
            }
            elseif($type=="e2b"){
                $array= $EnglishToBanglaNumber;
            }
            elseif($type=="e2e"){
                $array=array();
            }
            $data=$number_str;
            foreach($array as $key=>$number){
                $data=str_replace($key,$number,$data);
            }
            return $data;
        }
        function invoice_bill_calculation($data){
            $result = false;
            if ($data){
                $grand_total = 0;
                $actual_total_price = 0;
                $total_purchase_price = 0;
                $total_vat = 0;
                $total_labor_cost = 0;
                $total_transport_cost = 0;
                $total_commission = 0;
                $discount = 0;
                $net_payable_amount = 0;
                $total_bonus_amount = 0;
                $total_cash_back = 0;
                $round_amount = 0;
                $invoice_items = $data['items'];
                $transport_items = $data['transport_items'];
                $document_type = $data['document_type'];
                $item_discounts = array();


                foreach ($invoice_items as $item_info){
                    if ($document_type == "invoice"){
                        $total_purchase_price += $item_info['line_purchase_price'];
                    }
                    $line_total = $item_info['line_total'];

                    // bonus amount
                    $bonus_amount = $item_info['bonus_amount'];
                    $total_bonus_amount += $bonus_amount;

                    $actual_total_price += $line_total;
                    
                    // labor cost

                    $labor_cost_amount = $item_info['labor_cost'];
                    $total_labor_cost += $labor_cost_amount;
                    $total_cash_back += $item_info['cash_back'];

                    // commission

                    $commission_amount = $item_info['commission'];
                    $total_commission += $commission_amount;




                    // vat
                    $vat_amount = $item_info['vat'];
                    $total_vat += $vat_amount;

                    // offer discount
                    if ($item_info['offer_discount']){
                        $item_discounts[] = array(
                            "amount" => $item_info['offer_discount'],
                            "name" => $item_info['name']
                        );
                    }



                }
                /// transport cost
                $total_transport_cost = 0;
                $t_i = 1;
                foreach ($transport_items as $transport_item){
                    $transport_id = $transport_item['transport_id'];
                    $cost_type = $transport_item['cost_type'];
                    $amount = $transport_item['amount'];
                    $amount = floatval($amount);
                    if (!$transport_id){
                        throw new Exception("Transport empty of line no. ".$t_i);
                    }
                    if (!$cost_type){
                        throw new Exception("Transport empty cost type of line no. ".$t_i);
                    }
                    if (!$amount){
                        throw new Exception("Transport amount more than 0 of line no. ".$t_i);
                    }
                    $total_transport_cost += $amount;

                }
                if (isset($_REQUEST['transport_cost'])){
                    if ($_REQUEST['transport_cost']){
                        $total_transport_cost = $_REQUEST['transport_cost'];
                    }
                }
                if (isset($_REQUEST['labor_cost'])){
                    if ($_REQUEST['labor_cost']){
                        $total_labor_cost = $_REQUEST['labor_cost'];
                    }
                }
                $courier_id = "0";
                if (isset($_REQUEST['courier'])){
                    $total_transport_cost = 0;
                    //// now courier is required
                    if (isset($_REQUEST['courier_id'])){
                        $courier_id = $_REQUEST['courier_id'];
                    }
                    $retriever = new retrieve();
                    $courier_info = $retriever->courier_info($courier_id);
                    if (!$courier_info){
                        throw new Exception("Courier info not found");
                    }
                    else{
                        $area = $_REQUEST['area'];
                        $rule_area = $this->filter_in_array($courier_info['areas'],array(
                            "area" => $area
                        ),false);
                        if ($rule_area){
                            $rule_id = $rule_area['rule'];
                            $rule_info = $retriever->courier_pricing_rule_info($rule_id);
                            if ($rule_info){
                                $rules = $rule_info['rule_items'];
                                foreach ($invoice_items as $item_info){
                                    $quantity = $item_info['flat_quantity'];
                                    $courier_unit = $item_info['weight_per_unit'] * $quantity;
                                    $rule_found = false;

                                    foreach($rules as $rule_item){
                                        if ($courier_unit <= $rule_item['unit']){
                                            $total_transport_cost += $rule_item['rate'];
                                            $rule_found = true;
                                            break;
                                        }

                                    }
                                    if(!$rule_found){
                                        $last_rule = $rules[count($rules) - 1];
                                        $total_transport_cost += $last_rule['rate'];
                                    }
                                }
                            }

                        }
                    }
                }


                // grand total
                $grand_total = ($actual_total_price + $total_labor_cost + $total_transport_cost + $total_vat) - $total_commission - $total_bonus_amount;
                $grand_total = $this->amount($grand_total);
                //// total information
                $discount = $data['discount'];
                $discount = $this->amount($discount);
                $discount_type = $data['discount_type'];
                if ($discount_type == "percent"){
                    $discount = ($grand_total*$discount)/100;
                    $discount = $this->amount($discount);
                }

                $net_payable_amount = $grand_total - $discount;
                /// action for round figure of net payable amount
                $round_info = $this->round($net_payable_amount);
                $round_amount = $round_info['round_amount'];
                $net_payable_amount = $round_info['amount'];

                $result = array(
                    "grand_total" => $this->amount($grand_total),
                    "actual_total_price" => $this->amount($actual_total_price),
                    "total_vat" => $this->amount($total_vat),
                    "total_labor_cost" => $this->amount($total_labor_cost),
                    "total_transport_cost" => $this->amount($total_transport_cost),
                    "total_commission" => $this->amount($total_commission),
                    "discount" => $this->amount($discount),
                    "net_payable_amount" => $this->amount($net_payable_amount),
                    "round_amount" => $this->amount($round_amount),
                    "item_discounts" => $item_discounts,
                    "total_purchase_price" => $total_purchase_price,
                    "total_bonus_amount" => $total_bonus_amount,
                    "total_cash_back" => $total_cash_back,
                );
            }else{
                throw new Exception("Invoice data undefined for calculation");
            }
            return $result;
        }
        function transfer_bill_calculation($items_data,$transport_items = array()){
            $result = false;
            if ($items_data){
                $grand_total = 0;
                $net_payable_amount = 0;
                $round_amount = 0;
                $document_type = "bill";
                foreach ($items_data as $item_info){
                    $line_total = $item_info['line_total'];
                    $grand_total += $line_total;
                }
                /// transport cost
                $total_transport_cost = 0;
                $t_i = 1;
                foreach ($transport_items as $transport_item){
                    $transport_id = $transport_item['transport_id'];
                    $cost_type = $transport_item['cost_type'];
                    $amount = $transport_item['amount'];
                    $amount = floatval($amount);
                    if (!$transport_id){
                        throw new Exception("Transport empty of line no. ".$t_i);
                    }
                    if (!$cost_type){
                        throw new Exception("Transport empty cost type of line no. ".$t_i);
                    }
                    if (!$amount){
                        throw new Exception("Transport amount more than 0 of line no. ".$t_i);
                    }
                    $total_transport_cost += $amount;

                }
                $grand_total = $this->amount($grand_total + $total_transport_cost);
                /// action for round figure of net payable amount
                $round_info = $this->round($grand_total);
                $round_amount = $round_info['round_amount'];
                $net_payable_amount = $round_info['amount'];
                $result = array(
                    "net_payable_amount" => $this->amount($net_payable_amount),
                    "round_amount" => $this->amount($round_amount),
                    "transport_cost" => $this->amount($total_transport_cost),
                );
            }else{
                throw new Exception("Transfer items data undefined for calculation");
            }
            return $result;
        }
        function receipt_calculation(){
            $result = false;
            $sources = $_REQUEST['account_id'];
            $amounts = $_REQUEST['amount'];
            if (!$sources){
                throw new Exception("At least 1 source required");
            }
            else{
                $net_payable_amount = 0;
                foreach($amounts as $index => $amount){
                    $net_payable_amount += $amount;
                }
                $result = array(
                    "net_payable_amount" => $this->amount($net_payable_amount),
                );
            }
            return $result;
        }


        function item_stock_value($data=array()){
            $default_data = array_merge(array(
                    "before_quantity" => 0,
                    "before_stock_value" => 0,
                    "current_total_quantity" => 0,
                    "current_total_price" => 0
            ),$data);

            $before_quantity = $default_data['before_quantity'];
            $before_stock_value = $default_data['before_stock_value'];
            $current_total_quantity = $default_data['current_total_quantity'];
            $current_total_price = $default_data['current_total_price'];
            $current_average_price = 0;
            if ($this->number($current_total_quantity)){
                $current_average_price = $current_total_price / $current_total_quantity;
            }

            $now_total_quantity = $before_quantity + $current_total_quantity;
            $now_total_price = $before_stock_value + $current_total_price;
            $new_stock_value = $before_stock_value;
            if ($this->number($now_total_price)){
                $new_stock_value = $now_total_quantity / $now_total_price;
            }
            return array(
                "total_quantity" => $now_total_quantity,
                "stock_value" => $new_stock_value
            );

        }


        function round($amount){
            $round = floor($amount);
            $round_amount = $this->amount($amount - $round);
            $round_info = array(
                "amount" => $this->amount($round),
                "round_amount" => $round_amount,
            );
            return $round_info;
        }

        function text_date_time($format="",$date_time=""){
            if (!$date_time){
                $date_time = date("Y-m-d H:i:s");
            }
            if (!$format){
                $format = "M j Y g:i A";
            }
            return date($format, strtotime($date_time));
        }

        function convertNumberToWordEn($num = false)
        {
            $num = str_replace(array(',', ' '), '' , trim($num));
            if(! $num) {
                return false;
            }
            $num = (int) $num;
            $words = array();
            $list1 = array('', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven',
                'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'
            );
            $list2 = array('', 'ten', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety', 'hundred');
            $list3 = array('', 'thousand', 'million', 'billion', 'trillion', 'quadrillion', 'quintillion', 'sextillion', 'septillion',
                'octillion', 'nonillion', 'decillion', 'undecillion', 'duodecillion', 'tredecillion', 'quattuordecillion',
                'quindecillion', 'sexdecillion', 'septendecillion', 'octodecillion', 'novemdecillion', 'vigintillion'
            );
            $num_length = strlen($num);
            $levels = (int) (($num_length + 2) / 3);
            $max_length = $levels * 3;
            $num = substr('00' . $num, -$max_length);
            $num_levels = str_split($num, 3);
            for ($i = 0; $i < count($num_levels); $i++) {
                $levels--;
                $hundreds = (int) ($num_levels[$i] / 100);
                $hundreds = ($hundreds ? ' ' . $list1[$hundreds] . ' hundred' . ' ' : '');
                $tens = (int) ($num_levels[$i] % 100);
                $singles = '';
                if ( $tens < 20 ) {
                    $tens = ($tens ? ' ' . $list1[$tens] . ' ' : '' );
                } else {
                    $tens = (int)($tens / 10);
                    $tens = ' ' . $list2[$tens] . ' ';
                    $singles = (int) ($num_levels[$i] % 10);
                    $singles = ' ' . $list1[$singles] . ' ';
                }
                $words[] = $hundreds . $tens . $singles . ( ( $levels && ( int ) ( $num_levels[$i] ) ) ? ' ' . $list3[$levels] . ' ' : '' );
            } //end for loop
            $commas = count($words);
            if ($commas > 1) {
                $commas = $commas - 1;
            }
            return implode(' ', $words);
        }

        function convertNumberToWord($number){
            $result = $number;
            $bangla_switch = $this->bangla_switch();
            $retrieve = new retrieve($this->connection);
            $software_info = $retrieve->software_info();
            $currency = $software_info['currency'];
            if ($bangla_switch){
                $bangla_word_converter = new BanglaNumberToWord();
                $amount_as_words = $bangla_word_converter->numToWord($number);
                $result = $amount_as_words." ".$this->currency_symbol_name($currency,"bn");
            }
            else{
                $amount_as_words = $this->convertNumberToWordEn($number);
                $result = trim($amount_as_words.$this->currency_symbol_name($currency,"en"));
            }
            return $result;

        }
        function add_activities($action,$affected_id,$description=""){
            $result = false;
            $user_cookies = $this->user_cookies_data();
            $logged_user_id = $user_cookies['logged_user_id'];
            $device_id = $user_cookies['device'];
            /// check first this action is exist in type of activities
            $action_info = $this->initial_data->type_of_activities($action);
            if ($action_info){

                $affected_name = $action_info['name'];
                $affected_description = "";
                $affected_link = "";
                if (isset($action_info['table'])){
                    $table_name = $action_info['table'];
                    $link_start = "";
                    if ($table_name == "documents"){
                        $sql_columns = "type,type_option,document_id,member_id,active";
                        $sql = "where document_id = :document_id or id = :id";
                        $document_info = $this->retriever("documents",$sql_columns,$sql,array(
                            ":document_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($document_info){
                            $affected_name = $document_info['member_id'];
                            if ($document_info['active'] != 2){
                                $affected_link = $link_start.$document_info['type']."/".$document_info['type_option']."/".$document_info['document_id'];
                            }

                        }
                    }
                    elseif ($table_name == "items"){
                        $sql_columns = "name,item_id,active";
                        $sql = "where item_id = :item_id or id = :id";
                        $info = $this->retriever("items",$sql_columns,$sql,array(
                            ":item_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($info){
                            $affected_name = $info['name'];
                            if ($info['active'] != 2){
                                $affected_link = $link_start."item/".$info['item_id'];
                            }

                        }
                    }
                    elseif ($table_name == "controllers"){
                        $sql_columns = "name,user_id,active,member_id";
                        $sql = "where user_id = :user_id or id = :id";
                        $info = $this->retriever("controllers",$sql_columns,$sql,array(
                            ":user_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($info){
                            $affected_name = $info['name'];
                            if ($info['active'] != 2){
                                $affected_link = $link_start."profile/".$info['member_id'];
                            }

                        }
                    }
                    elseif ($table_name == "branches"){
                        $sql_columns = "name,branch_id,active,member_id";
                        $sql = "where branch_id = :branch_id or id = :id";
                        $info = $this->retriever("branches",$sql_columns,$sql,array(
                            ":branch_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($info){
                            $affected_name = $info['name'];
                            if ($info['active'] != 2){
                                $affected_link = $link_start."branch/".$info['member_id'];
                            }

                        }
                    }
                    elseif ($table_name == "show_rooms"){
                        $sql_columns = "name,show_room_id,active,member_id";
                        $sql = "where show_room_id = :show_room_id or id = :id";
                        $info = $this->retriever("show_rooms",$sql_columns,$sql,array(
                            ":show_room_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($info){
                            $affected_name = $info['name'];
                            if ($info['active'] != 2){
                                $affected_link = $link_start."show-room/".$info['member_id'];
                            }

                        }
                    }
                    elseif ($table_name == "customer_vendors"){
                        $sql_columns = "name,user_id,active,member_id,company_name";
                        $sql = "where user_id = :user_id or id = :id";
                        $info = $this->retriever("customer_vendors",$sql_columns,$sql,array(
                            ":user_id" => $affected_id,
                            ":id" => $affected_id,
                        ));
                        if ($info){
                            $affected_name = $info['company_name'];
                            if ($info['active'] != 2){
                                $id_type_name = $this->id_type_name($info['user_id']);
                                $affected_link = $link_start."$id_type_name/".$info['member_id'];
                            }

                        }
                    }




                }
                if ($description){
                    $affected_description = $description;
                }

                try{
                    $columns = "user_id,affected_id,action,device,time,affected_name,link,description";
                    $values = ":user_id,:affected_id,:action,:device,:time,:affected_name,:link,:description";
                    $data = array(
                        ":user_id" => $logged_user_id,
                        ":affected_id" => $affected_id,
                        ":action" => $action,
                        ":device" => $device_id,
                        ":affected_name" => $affected_name,
                        ":description" => $affected_description,
                        ":link" => $affected_link,
                        ":time" => $this->custom_time()
                    );
                    $send = $this->creator("activities",$columns,$values,$data);
                    if ($send){
                        $result = true;
                    }
            }catch (Exception $exception){
                    throw new Exception("Activities add failed");
                }
            }
            else{
                throw new Exception("Invalid activities action");
            }
            return $result;
        }
        function before_current_template_generator($data){
            $format = array(
                "name" => array("item_1","item_2") //first parameter before /// last parameter current
            );
            $output = "";
            foreach ($data as $key => $info){
                $before_heading_name = $this->readable_text("Before ".$key);
                $after_heading_name = $this->readable_text("After ".$key);
                $output .= "<div> <span class='uk-text-bold'> $before_heading_name:</span> ".$info[0]."</div>";
                $output .= "<div> <span class='uk-text-bold'> $after_heading_name:</span> ".$info[1]."</div>";
            }
            return $output;
        }
        function readable_text($string){
            $clean = preg_replace("/([-]+|[_]+)/"," ",$string);
            $first_character_upper = ucfirst($clean);
            return $first_character_upper;
        }
        function excel_file_maker($data,$type=""){
            $result = array();
            $user_cookies = $this->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device_id = $user_cookies['device'];
            try{
                if ($data){
                    $header = [];
                    $first_row = $data[0];
                    foreach ($first_row as $key => $value){
                        $heading_text = $this->readable_text($key);
                        $format = "string";
                        if ($key == "id"){
                            $format = "integer";
                        }
                        elseif($key == "time"){
                            $format = "datetime";
                        }
                        elseif($key == "active"){
                            $format = "integer";
                        }
                        $header[$heading_text] = $format;
                    }
                    $wExcel = new Ellumilel\ExcelWriter();
                    $wExcel->writeSheetHeader('Sheet1', $header);
                    $wExcel->setAuthor('Page 71.org');
                    foreach ($data as $column){
                        $column_data = [];
                        foreach ($column as $key => $value){
                            $column_data[] = $value;
                        }
                        $wExcel->writeSheetRow('Sheet1', $column_data);
                    }
                    $file_name = $type." ".$logged_user_row_id." ".$device_id."_excel_data_".date('d-m-Y_').".xlsx";
                    $folder = "media/export/".date("d/m/Y");
                    $folder_maker = $this->folder_maker($folder);
                    if ($folder_maker){
                        $full_file_path = $folder_maker.$file_name;
                        $wExcel->writeToFile(project_root.$full_file_path);
                        $result['file_name'] = $file_name;
                        $result['file_path'] = $full_file_path;
                    }
                    else{
                        throw new Exception("Folder maker failed");
                    }
                }
                else{
                    throw new Exception("Empty data for excel file");
                }


            }catch (Exception $exception){
                throw new Exception("Excel file failed ".$exception->getMessage());
            }
            return $result;

        }
        function excel_file_maker_by_group($data,$type=""){
            $result = array();
            $user_cookies = $this->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device_id = $user_cookies['device'];
            try{
                //// if you have any error  (Failed to create temporary sheet file) like this
                /**
                 * go to onesheet writer src/ directory open sheetfile.php
                 * then replace this below line in constructor()
                 * $this->filePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid(null, 1) . '.xml';

                 * By this line
                 * $this->filePath = project_root."initializer/tmp" . DIRECTORY_SEPARATOR . uniqid(null, 1) . '.xml';

                 * and
                 *
                 * go to onesheet writer src/ directory open finalizer.php
                 * then replace this below line in finalize()
                 * $zipFileUrl = sys_get_temp_dir() . '/' . uniqid();

                 * By this line
                 * $zipFileUrl = project_root."initializer/tmp" . '/' . uniqid();

                 *
                 */
                if ($data){
                    $onesheet = new \OneSheet\Writer();

                    $boldHeader = (new OneSheet\Style\Style())->setFontBold();

                    foreach ($data as $group_index => $group_rows){
                        if (isset($group_rows['simple_row'])){
                            $onesheet->addRow(array($group_rows['simple_row']));
                        }
                        elseif (isset($group_rows['general_row'])){
                            $onesheet->addRow($group_rows['general_row']);
                        }

                        else{
                            $header = [];
                            $first_row = $group_rows[0];
                            foreach ($first_row as $key => $value){
                                $heading_text = $this->readable_text($key);
                                $header[] = $heading_text;
                            }
                            $onesheet->addRow($header,$boldHeader);

                            foreach ($group_rows as $column){
                                $column_data = [];
                                foreach ($column as $key => $value){
                                    $column_data[] = $value;
                                }
                                $onesheet->addRow($column_data);
                            }
                        }

                    }

                    $file_name = $type." ".$logged_user_row_id." ".$device_id."_excel_data_".date('d-m-Y_').".xlsx";
                    $folder = "media/export/".date("d/m/Y");
                    $folder_maker = $this->folder_maker($folder);
                    if ($folder_maker){
                        $full_file_path = $folder_maker.$file_name;
                        $result['file_name'] = $file_name;
                        $result['file_path'] = $full_file_path;
                        $onesheet->writeToFile(project_root.$full_file_path);
                    }
                    else{
                        throw new Exception("Folder maker failed");
                    }
                }
                else{
                    throw new Exception("Empty data for excel file");
                }


            }catch (Exception $exception){
                throw new Exception("Excel file failed ".$exception->getMessage());
            }
            return $result;

        }


        function update_document_helpers($helpers=array(),$document_type,$document_type_option){
            $result = false;
            if ($helpers){
                $user_cookies = $this->user_cookies_data();
                $logged_user_id = $user_cookies['logged_user_id'];
                $join_text_list = array();
                $join_type_list = array();
                /// get values and prepare for check existence
                foreach ($helpers as $key => $value){
                    $join_text_value = "'".$value."'";
                    $join_type_value = "'".$key."'";
                    $join_text_list[] = $join_text_value;
                    $join_type_list[] = $join_type_value;
                }
                $join_text = join(",",$join_text_list);
                $join_type = join(",",$join_type_list);
                $sql = "where value in($join_text) and type in($join_type) and document_type=:document_type and document_type_option=:document_type_option";
                $sql_data = array(
                    ":document_type" => $document_type,
                    ":document_type_option" => $document_type_option,
                );

                try{
                    $find_becomes = $this->retriever("document_helpers","*",$sql,$sql_data,true);
                    /// make new entries
                    $new_entries = array();
                    foreach ($helpers as $key => $value){
                        $filter_keys = array(
                            "type" => $key,
                            "value" => $value
                        );
                        $filter = $this->filter_in_array($find_becomes,$filter_keys,false);
                        if (!$filter){
                            $entry_object = array(
                                ":user_id" => $logged_user_id,
                                ":document_type" => $document_type,
                                ":document_type_option" => $document_type_option,
                                ":type" => $key,
                                ":value" => $value,
                                ":active" => 1,
                                ":time" => $this->custom_time(),
                            );
                            $new_entries[] = $entry_object;
                        }

                    }
                    /// save new entries if available
                    if ($new_entries){
                        try{
                            $columns = "user_id,document_type,document_type_option,type,value,active,time";
                            $values = ":user_id,:document_type,:document_type_option,:type,:value,:active,:time";
                            $send = $this->creator("document_helpers",$columns,$values,$new_entries,true);
                            if (!$send){
                                throw new Exception("Document helpers data not send");
                            }
                            else{
                                $result = true;
                            }
                        }catch (Exception $exception){
                            throw new Exception($exception->getMessage());
                        }

                    }
                    else{
                        $result = true;
                    }
                }catch (Exception $exception){
                    throw new Exception( $exception->getMessage());
                }
            }
            else{
                throw new Exception("Helpers not found");
            }
            return $result;

        }
        function add_worker_territories($worker_id,$territories){
            $result = false;
            if (!$worker_id){
                throw new Exception("Worker undefined");
            }
            elseif(!$territories){
                throw new Exception("Territoies undefined");
            }
            else{
                try{
                    $territory_join_list = array();
                    foreach ($territories as $territory_id){
                        $territory_join_list[] = "'".$territory_id."'";
                    }
                    $join = join(",",$territory_join_list);
                    $sql = "where worker_id=:worker_id";
                    $sql_data = array(
                        ":worker_id" => $worker_id
                    );
                    $find_data = $this->retriever("worker_territories","*",$sql,$sql_data,true);
                    // delete existence in tags
                    // deleted territories
                    $deleted_territories = array();
                    foreach ($find_data as $item){
                        $territory_id = $item['territory_id'];
                        $index = $this->index_number_in_list($territories,$territory_id);
                        if (strlen($index)){
                            array_splice($territories,$index,1);
                        }
                        else{
                            $deleted_territories[] = $territory_id;
                        }
                    }
                    /// remove from table of deleted territories
                    $delete_sql = "where worker_id=:worker_id and territory_id=:territory_id";
                    $delete_sql_data = array();
                    foreach ($deleted_territories as $territory_id){
                        $delete_sql_data[] = array(
                            ":territory_id" => $territory_id,
                            ":worker_id" => $worker_id
                        );
                    }
                    $delete = $this->deleter("worker_territories",$delete_sql,$delete_sql_data,true);
                    if (!$delete){
                        throw new Exception("Remove territories faied");
                    }

                    $columns = "worker_id,territory_id";
                    $values = ":worker_id,:territory_id";
                    $new_entries = array();
                    foreach ($territories as $territory_id){
                        $new_entries[] = array(
                            ":worker_id" => $worker_id,
                            ":territory_id" => $territory_id
                        );
                    }
                    $send = $this->creator("worker_territories",$columns,$values,$new_entries,true);
                    if ($send){
                        $result = true;
                    }
                    else{
                        throw new Exception("Worker territory not saved");
                    }
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
            }
            return $result;
        }

        function assign_payment_status($document_row_id,$document=array(),$manual_update=false){
            $result = "unpaid";
            /// document short info from documents table
            $document_info = $document;
            if (!$document_info){
                $document_sql = "where id = :document_row_id";
                $document_sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $document_info = $this->retriever("documents","*",$document_sql,$document_sql_data);
            }
            if (!$document_info){
                throw new Exception("Document info not found of documents table");
            }
            else{
                $document_type = $document_info['type'];
                $document_sub_type = $document_info['type_option'];
                if (isset($document_info['total_paid_amount']) and isset($document_info['net_payable_amount'])  and isset($document_info['total_policy_reduce']) and isset($document_info['total_return_amount'])  and isset($document_info['paid_amount_of_root']) ){
                    $modified_document_info = $document_info;
                }
                else{
                    $modified_table = "";
                    if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                        $modified_table = "invoice_bill_returns";
                    }
                    elseif ($document_sub_type == "distributed_bill"){
                        $modified_table = "distribute_bills";
                    }
                    elseif ($document_sub_type == "transferred_bill"){
                        $modified_table = "transfer_bills";
                    }
                    elseif ($document_type == "receipt"){
                        $modified_table = "receipts";
                    }
                    elseif ($document_type == "service"){
                        $modified_table = "services";
                    }
                    elseif ($document_type == "sms"){
                        $modified_table = "sms_recharges";
                    }


                    else{
                        $modified_table = "invoice_bills";
                    }
                    // get modified document full info
                    $modified_document_sql = "where document_row_id = :document_row_id";
                    $modified_document_sql_data = array(
                        ":document_row_id" => $document_row_id
                    );
                    $modified_document_info = $this->retriever($modified_table,"*",$modified_document_sql,$modified_document_sql_data);

                }
                if (!$modified_document_info){
                    throw new Exception("Modified document info not found");
                }
                else{
                    $net_payable_amount = $modified_document_info['net_payable_amount'];
                    $total_paid_amount = $modified_document_info['total_paid_amount'];
                    if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                        $policy_reduce = $modified_document_info['total_policy_reduce'];
                        $root_payment_amount = $modified_document_info['paid_amount_of_root'];
                        $net_payable_amount = $root_payment_amount + $policy_reduce;
                    }
                    if ($document_sub_type == "cash_sale" or $document_sub_type == "cash_bill"){
                        $total_paid_amount = $total_paid_amount + $modified_document_info['total_return_amount'];
                    }
                    if ($total_paid_amount < $net_payable_amount && $total_paid_amount != 0){
                        $result = "partial_paid";
                    }
                    elseif($total_paid_amount >= $net_payable_amount){
                        $result = "paid";
                    }
                    elseif ($total_paid_amount == 0){
                        $result = "unpaid";
                    }

                    if (!$manual_update){
                        /// change status
                        $status_change_sql = "payment_status = :status where id = :document_row_id";
                        $status_change_sql_data = array(
                            ":status" => $result,
                            ":document_row_id" => $document_row_id
                        );
                        try{
                            $change_status = $this->modifier("documents",$status_change_sql,$status_change_sql_data);
                            if (!$change_status){
                                throw new Exception("Document payment status change failed");
                            }
                        }catch (Exception $exception){
                            throw new Exception($exception->getMessage());
                        }
                    }

                }
            }
            return $result;
        }
        function assign_delivery_status($document_row_id,$document=array(),$manual_update=false){
            $result = "undelivered";
            /// document short info from documents table
            $document_info = $document;
            if (!$document_info){
                $document_sql = "where id = :document_row_id";
                $document_sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $document_info = $this->retriever("documents","*",$document_sql,$document_sql_data);
            }
            if (!$document_info){
                throw new Exception("Document info not found of documents table");
            }
            else{
                $invoice_bill_items = $this->retriever("invoice_bill_items","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ),true);
                $total_flat_quantity = 0;
                $total_delivered_quantity = 0;
                $total_return_quantity = 0;
                $total_canceled_quantity = 0;
                $total_bonus_quantity = 0;
                foreach ($invoice_bill_items as $item){
                    $total_flat_quantity += $item['flat_quantity'];
                    $total_bonus_quantity += $item['bonus_quantity'];
                    $total_delivered_quantity += $item['delivered_quantity'];
                    $total_return_quantity += $item['return_quantity'];
                    $total_canceled_quantity += $item['canceled_quantity'];
                }
                $total_paid_quantity = ($total_delivered_quantity + $total_canceled_quantity) - $total_return_quantity;
                $total_flat_quantity += $total_bonus_quantity;
                $adjustable_quantity = ($total_flat_quantity - $total_return_quantity) - $total_paid_quantity;

                if ($total_canceled_quantity == $total_flat_quantity){
                    $result = "canceled";
                }
                elseif ($adjustable_quantity <= 0 and !$total_canceled_quantity){
                    $result = "delivered";
                }
                elseif ($adjustable_quantity <= 0 and $total_canceled_quantity){
                    $result = "partial_delivered";
                }

                elseif ($adjustable_quantity and $total_paid_quantity != 0){
                    $result = "partial_delivered";
                }
                elseif($document_info['delivery_status'] != "undelivered"){
                    $result = $document_info['delivery_status'];
                }


                if (!$manual_update){
                    /// change status
                    $status_change_sql = "delivery_status = :status where id = :document_row_id";
                    $status_change_sql_data = array(
                        ":status" => $result,
                        ":document_row_id" => $document_row_id
                    );
                    try{
                        $change_status = $this->modifier("documents",$status_change_sql,$status_change_sql_data);
                        if (!$change_status){
                            throw new Exception("Document delivery status change failed");
                        }
                        else{
                            if ($document_info['type_option'] == "cash_sale"){
                                $invoice_info = $this->retriever("invoice_bills","order_id","where document_row_id = :document_row_id",array(
                                    ":document_row_id" => $document_row_id
                                ));

                                if ($invoice_info){
                                    $order_id = $invoice_info['order_id'];
                                    $order_sql = "left join documents on documents.id = invoice_bills.document_row_id 
                                    where invoice_bills.order_id = :order_id and documents.active != :delete";
                                    $order_columns = "documents.delivery_status,invoice_bills.order_id,documents.id";
                                    $order_data = $this->retriever("invoice_bills",$order_columns,$order_sql,array(
                                        ":order_id" => $order_id,
                                        ":delete" => 2,
                                    ),true);
                                    $status_verifier = array(
                                        "undelivered" => 0,
                                        "delivered" => 0,
                                        "partial_delivered" => 0,
                                        "canceled" => 0,
                                    );
                                    $order_status = "undelivered";

                                    foreach ($order_data as $item){
                                        if ($item['delivery_status'] == "undelivered"){
                                            $status_verifier['undelivered'] += 1;
                                        }
                                        elseif($item['delivery_status'] == "delivered"){
                                            $status_verifier['delivered'] += 1;
                                        }
                                        elseif($item['delivery_status'] == "partial_delivered"){
                                            $status_verifier['partial_delivered'] += 1;
                                        }
                                        elseif($item['delivery_status'] == "canceled"){
                                            $status_verifier['canceled'] += 1;
                                        }

                                    }
                                    $total_order = count($order_data);
                                    if ($total_order){
                                        if ($total_order == $status_verifier['delivered']){
                                            $order_status = "delivered";
                                        }
                                        elseif ($total_order == $status_verifier['undelivered']){
                                            $order_status = "undelivered";
                                        }
                                        elseif ($total_order == $status_verifier['canceled']){
                                            $order_status = "canceled";
                                        }

                                        else{
                                            $order_status = "partial_delivered";
                                        }
                                        $status_change_sql_data = array(
                                            ":status" => $order_status,
                                            ":document_row_id" => $order_id
                                        );
                                        $change_status = $this->modifier("documents",$status_change_sql,$status_change_sql_data);
                                        if (!$change_status){
                                            throw new Exception("Order document delivery status change failed");
                                        }

                                    }
                                }

                            }



                        }
                    }catch (Exception $exception){
                        throw new Exception($exception->getMessage());
                    }
                    $document_id = $document_info['document_id'];
                    $retriever = new retrieve();
                    $undelivered_info = $retriever->undelivered_info($document_id);

                    $deliverable = 0;
                    if (isset($undelivered_info['items'])){
                        if ($undelivered_info['items']){
                            $deliverable = 1;
                        }
                    }

                    try{
                        $update_sql = "deliverable = :deliverable where document_row_id = :document_row_id";
                        $change_status = $this->modifier("invoice_bills",$update_sql,array(
                            ":deliverable" => $deliverable,
                            ":document_row_id" => $document_row_id
                        ));
                        if (!$change_status){
                            throw new Exception("Deliverable change failed");
                        }
                    }catch (Exception $exception){
                        throw new Exception($exception->getMessage());
                    }
                }
            }
            return $result;
        }
        function assign_recognition_status($document_row_id,$document=array(),$manual_update=false){
            $result = "pending";
            /// document short info from documents table
            $document_info = $document;
            if (!$document_info){
                $document_sql = "where id = :document_row_id";
                $document_sql_data = array(
                    ":document_row_id" => $document_row_id
                );
                $document_info = $this->retriever("documents","*",$document_sql,$document_sql_data);
            }
            if (!$document_info){
                throw new Exception("Document info not found of documents table");
            }
            else{
                $recognition_slip_items = $this->retriever("recognition_slip_items","*","where document_row_id = :document_row_id",array(
                    ":document_row_id" => $document_row_id
                ),true);

                $total_item = count($recognition_slip_items);
                $total_cancel = 0;
                $total_done = 0;
                foreach ($recognition_slip_items as $item){
                    if ($item['active'] == 3){
                        $total_cancel += 1;
                    }
                    elseif($item['active'] == 1){
                        $total_done += 1;
                    }
                }
                if ($total_item == $total_cancel){
                    $result = "canceled";
                }
                elseif($total_done){
                    $result = "done";
                }

                if (!$manual_update){
                    /// change status
                    $status_change_sql = "recognition_status = :status where id = :document_row_id";
                    $status_change_sql_data = array(
                        ":status" => $result,
                        ":document_row_id" => $document_row_id
                    );
                    try{
                        $change_status = $this->modifier("documents",$status_change_sql,$status_change_sql_data);
                        if (!$change_status){
                            throw new Exception("Document delivery status change failed");
                        }
                    }catch (Exception $exception){
                        throw new Exception($exception->getMessage());
                    }
                }
            }
            return $result;
        }

        function due_amount($document_info){
            $default_object = array(
                "net_payable_amount" => 0,
                "total_paid_amount" => 0,
                "document_type" => "",
                "document_sub_type" => "",
                "total_policy_reduce" => 0,
                "paid_amount_of_root" => 0,
                "total_return_amount" => 0,
            );

            $default_object = array_merge($default_object,$document_info);
            $document_info = $default_object;
            /// if bangla input available then convert all infor to english
            foreach ($document_info as $key => $value){
                $document_info[$key] = $this->number_conversion($value,"b2e");
            }

            $document_sub_type = $document_info['document_sub_type'];
            $net_payable_amount = $document_info['net_payable_amount'];
            $total_paid_amount = $document_info['total_paid_amount'];

            if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                $policy_reduce = $document_info['total_policy_reduce'];
                $root_payment_amount = $document_info['paid_amount_of_root'];
                $net_payable_amount = $root_payment_amount + $policy_reduce;
            }
            if ($document_sub_type == "cash_sale" or $document_sub_type == "cash_bill"){
                $total_paid_amount = $total_paid_amount + $document_info['total_return_amount'];
            }

            $due_amount = $this->amount($net_payable_amount - $total_paid_amount);
            return $due_amount;
        }
        function table_name_by_document_type($document_sub_type,$document_type){
            $table_name = "invoice_bills";
            if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                $table_name = "invoice_bill_returns";
            }
            elseif ($document_sub_type == "distributed_bill"){
                $table_name = "distribute_bills";
            }
            elseif ($document_sub_type == "transferred_bill"){
                $table_name = "transfer_bills";
            }
            elseif ($document_type == "receipt"){
                $table_name = "receipts";
            }
            elseif ($document_type == "service"){
                $table_name = "services";
            }
            elseif ($document_type == "sms"){
                $table_name = "sms_recharges";
            }
            return $table_name;
        }
        function paid_tax_amount_calculate($item_line_amount,$item_line_vat,$paid_amount,$net_payable_amount){
            $result = array(
                "subjective" => 0,
                "paid_vat" => 0
            );
            $line_total = $item_line_amount + $item_line_vat;
            if ($this->is_divisional($line_total,$net_payable_amount)){
                $line_percent = $line_total / $net_payable_amount;
                $line_paid_amount = $line_percent * $paid_amount;
                if ($this->is_divisional($item_line_vat,$line_total)){
                    $vat_percent = $item_line_vat / $line_total;
                    $vat_paid_amount = $vat_percent * $line_paid_amount;
                    $item_paid_amount = $line_paid_amount - $vat_paid_amount;
                    $result['subjective'] = $item_paid_amount;
                    $result['paid_vat'] = $vat_paid_amount;
                }
            }
            return $result;
        }
        function paid_amount_of_tax_payment_item($paid_amount,$net_payable_amount,$item_line_amount){
            $result = 0;
            if ($this->is_divisional($paid_amount,$net_payable_amount)){
                $payment_percent = $paid_amount / $net_payable_amount;
                $item_paid_amount = $payment_percent * $item_line_amount;
                $result = $item_paid_amount;
            }
            return $result;
        }


        function payment_assign($model){
            $result = false;
            $payment_status = false;
            $original_connection = $this->connection;
            if ($model){
                $amount = $model['amount'];
                $receiver_id = $model['receiver_id'];
                $request_row_id = $model['request_row_id'];
                $document_of = $model['document_of'];
                $document_sub_type = $model['document_sub_type'];
                $document_type = $model['document_type'];
                /// create a document first
                try{
                    $type_option = "cash_memo";
                    if ($document_type == "bill"){
                        $type_option = "bill_memo";
                    }
                    if ($document_sub_type == "sale_return"){
                        $type_option = "return_cash_memo";
                    }
                    elseif ($document_sub_type == "bill_return"){
                        $type_option = "return_bill_memo";
                    }
                    elseif ($document_sub_type == "distributed_bill"){
                        $type_option = "distributed_bill_memo";
                    }
                    elseif ($document_sub_type == "transferred_bill"){
                        $type_option = "transferred_bill_memo";
                    }
                    elseif ($document_type == "receipt"){
                        $type_option = "receipt_memo";
                    }
                    elseif ($document_type == "service"){
                        $type_option = "service_memo";
                    }
                    elseif ($document_type == "sms"){
                        $type_option = "sms_memo";
                    }


                    /* get root document info for account entry.
                     because accounts payment entry is assign by request document id
                    */

                    $get_root_document_sql = "where documents.id = :root_document_row_id";
                    $get_root_document_sql_data = array(
                        ":root_document_row_id" => $document_of
                    );
                    $get_root_document_columns = "*";

                    $root_document_id = "";
                    $get_root_document_info = $this->retriever("documents",$get_root_document_columns,$get_root_document_sql,$get_root_document_sql_data);
                    if ($get_root_document_info){
                        $root_document_id = $get_root_document_info['document_id'];
                    }
                    else{
                        throw new Exception("Root document info not found");
                    }

                    $document_creator = $this->document_creator($document_type,$type_option,$get_root_document_info['branch_id']);
                    if ($document_creator) {
                        $request_sql = "inner join map_sources on map_sources.dependency = payment_requests.bank_id 
                        left join map_sources to_bank_map_source on to_bank_map_source.dependency = payment_requests.to_bank_id 
                        left join bank_cashes as to_bank_cash on to_bank_cash.bank_id = payment_requests.to_bank_id 
                        where payment_requests.id=:id";
                        $request_sql_data = array(
                            ":id" => $request_row_id
                        );
                        $request_columns = "payment_requests.*,map_sources.id as account_id,to_bank_map_source.id as to_bank_account_id,to_bank_cash.type as to_bank_type";
                        $request_info = $this->retriever("payment_requests",$request_columns,$request_sql,$request_sql_data);
                        if ($request_info){
                            $document_row_id = $document_creator["row_id"];
                            $document_id = $document_creator["document_id"];
                            $request_payment_mode = $request_info['payment_mode'];
                            $account_id = $request_info['account_id'];
                            $transaction_method = "cash_equivalent";
                            if ($request_payment_mode == "cash"){
                                $transaction_method = "cash_only";
                            }
                            $request_bank_id = $request_info['bank_id'];
                            $request_to_bank_id = $request_info['to_bank_id'];
                            //// entry for accounts
                            $account_model = array(
                                "document_type" => $document_type,
                                "document_id" => $root_document_id,
                                "source" => array(

                                )
                            );
                            $account_model_source = array(
                                "name" => "",
                                "amount" => $amount,
                                "source_id" => $receiver_id,
                                "method" => $transaction_method,
                                "advance_source" => $request_bank_id,
                                "account_id" => $account_id,
                            );

                            if ($document_sub_type == "sale_return"){
                                $account_model_source['name'] = "return_payment";
                            }
                            elseif ($document_sub_type == "bill_return"){
                                $account_model_source['name'] = "return_collection";
                            }
                            elseif ($document_sub_type == "transferred_bill"){
                                $account_model_source['name'] = "transferred_bill_payment";
                            }
                            elseif ($document_sub_type == "distributed_bill"){
                                $account_model_source['name'] = "distributed_bill_payment";
                            }
                            elseif ($document_sub_type == "one_time_service"){
                                $account_model_source['name'] = "collection";
                            }
                            elseif ($document_sub_type == "tax_payment"){
                                $account_model_source['name'] = "payment";
                            }

                            else{
                                $source_type = "collection";
                                if ($document_type == "bill" or $document_sub_type == "payment"){
                                    $source_type = "payment";
                                }
                                $account_model_source['name'] = $source_type;
                            }
                            $account_model['source'][] = $account_model_source;

                            //// record for tax payment/collection
                            if ($document_sub_type == "cash_sale" or $document_sub_type == "cash_bill"){
                                $prefix = "cs";
                                if ($document_sub_type == "cash_bill"){
                                    $prefix = "cb";
                                }
                                ///// accounts source for sales taxes
                                $invoice_bill_info = $this->retriever("invoice_bills","net_payable_amount,total_vat",
                                    "where document_row_id = :document_row_id",array(
                                    ":document_row_id" => $document_of
                                ));

                                $invoice_bill_items = $this->retriever("invoice_bill_items","vat,line_total,item_id,tax_account_id,vat_amount","where document_row_id = :document_row_id",array(
                                    ":document_row_id" => $document_of
                                ),true);
                                if ($invoice_bill_info and $invoice_bill_items){
                                    foreach ($invoice_bill_items as $item){
                                        if ($item['vat']){
                                            $paid_tax_info_of_this_item = $this->paid_tax_amount_calculate($item['line_total'],$item['vat'],$amount,$invoice_bill_info['net_payable_amount'],$item['vat_amount']);

                                            $account_model['source'][] = array(
                                                "name" => $prefix."_vat_collection",
                                                "amount" => $paid_tax_info_of_this_item['paid_vat'],
                                                "source_id" => $receiver_id,
                                                "account_id" => $item['tax_account_id'],
                                                "advance_source" => $item['item_id'],
                                                "subjective_amount" => $paid_tax_info_of_this_item['subjective'],
                                                "method" => $transaction_method,
                                            );
                                        }

                                    }
                                }
                                else{
                                    throw new Exception("Document info not found");
                                }


                            }
                            //// record for tax payment sales taxes
                            elseif ($document_sub_type == "tax_payment"){
                                ///// accounts source for sales taxes
                                $receipt_info = $this->retriever("receipts","net_payable_amount", "where document_row_id = :document_row_id",array(
                                    ":document_row_id" => $document_of
                                ));

                                $receipt_items = $this->retriever("receipt_items","amount,account_id","where document_row_id = :document_row_id",array(
                                    ":document_row_id" => $document_of
                                ),true);
                                if ($receipt_info and $receipt_items){
                                    foreach ($receipt_items as $item){
                                        $paid_amount_of_tax_payment_item = $this->paid_amount_of_tax_payment_item($amount,$receipt_info['net_payable_amount'],$item['amount']);
                                        $account_model['source'][] = array(
                                            "name" => "tax_payment",
                                            "amount" => $paid_amount_of_tax_payment_item,
                                            "source_id" => $receiver_id,
                                            "account_id" => $item['account_id'],
                                            "method" => $transaction_method,
                                        );

                                    }
                                }
                                else{
                                    throw new Exception("Document info not found");
                                }


                            }

                            //// record accounts data
                            try{
                                $status = $this->account_manager($account_model,$get_root_document_info['branch_id']);
                                if (!$status){
                                    throw new Exception("Accounts not adjust");
                                }
                                else{

                                    // entry for payments data
                                    $user_cookies = $this->user_cookies_data();
                                    $logged_user_id = $user_cookies['logged_user_id'];
                                    $columns = "user_id,document_row_id,request_row_id,active,time";
                                    $values = ":user_id,:document_row_id,:request_row_id,:active,:time";
                                    $data = array(
                                        ":user_id" => $logged_user_id,
                                        ":document_row_id" => $document_row_id,
                                        ":request_row_id" => $request_row_id,
                                        ":active" => 1,
                                        ":time" => $this->custom_time()
                                    );
                                    $send = $this->creator("payments",$columns,$values,$data);
                                    if (!$send){
                                        throw new Exception("Payment record save failed");
                                    }
                                    else{
                                        // get payment modes
                                        $payment_modes = $this->payment_modes($document_of);
                                        $sql = "total_paid_amount = total_paid_amount + :new_payment,payment_modes = :payment_modes,
                                            bank_reconciliation = :reconciliation_status 
                                            where document_row_id=:document_row_id";
                                        $sql_data = array(
                                            ":document_row_id" => $document_of,
                                            ":new_payment" => $amount,
                                            ":payment_modes" => $payment_modes,
                                            ":reconciliation_status" => 0
                                        );
                                        $table_name = "invoice_bills";
                                        if ($document_sub_type == "sale_return" or $document_sub_type == "bill_return"){
                                            $table_name = "invoice_bill_returns";
                                        }
                                        elseif ($document_sub_type == "distributed_bill"){
                                            $table_name = "distribute_bills";
                                        }
                                        elseif ($document_sub_type == "transferred_bill"){
                                            $table_name = "transfer_bills";
                                        }
                                        elseif ($document_type == "receipt"){
                                            $table_name = "receipts";
                                        }
                                        elseif ($document_type == "service"){
                                            $table_name = "services";
                                        }
                                        elseif ($document_type == "sms"){
                                            $table_name = "sms_recharges";
                                        }


                                        $update = $this->modifier($table_name,$sql,$sql_data);
                                        if ($update){
                                            /// change status of this payment root document
                                            try{
                                                $payment_status = $this->assign_payment_status($document_of,$get_root_document_info);

                                                // support document info for receipt. that means payment status of return document
                                                if ($document_type == "receipt"){
                                                    $receipt_info = $this->retriever("receipts","user_balance_adjustment_type,user_balance_adjustment,dependency", "where document_row_id = :document_row_id",array(
                                                        ":document_row_id" => $document_of
                                                    ));

                                                    $support_document_sql = "where support_document_row_id = :document_row_id";
                                                    $support_document_sql_data = array(
                                                        ":document_row_id" => $document_of
                                                    );
                                                    $support_document_columns = "*";
                                                    $support_document = $this->retriever("invoice_bill_returns",$support_document_columns,$support_document_sql,$support_document_sql_data);
                                                    if ($support_document){
                                                        $update_support_document_sql = "payment_status = :status where id = :document_row_id ";
                                                        $update_support_document_sql_data = array(
                                                            ":status" => $payment_status,
                                                            ":document_row_id" => $support_document['document_row_id']
                                                        );
                                                        try{
                                                            $update_support_document = $this->modifier("documents",$update_support_document_sql,$update_support_document_sql_data);
                                                            if (!$update_support_document){
                                                                throw new Exception("Support document payment status not changed");
                                                            }
                                                            else{
                                                                $root_document_payment_sql = "total_paid_amount = total_paid_amount + :amount where support_document_row_id = :id";
                                                                $update_support_document_of_receipt = $this->modifier("invoice_bill_returns",$root_document_payment_sql,array(
                                                                    ":id" => $document_of,
                                                                    ":amount" => $amount,
                                                                ));
                                                            }
                                                        }catch (Exception $exception){
                                                            throw new Exception($exception->getMessage());
                                                        }

                                                    }

                                                }

                                            }catch (Exception $exception){
                                                throw new Exception($exception->getMessage());
                                            }

                                            //// update root document total paid
                                            if ($document_sub_type == "distributed_bill" or $document_sub_type == "transferred_bill"){
                                                $root_table_name = "distribute_bills";
                                                if ($document_sub_type == "transferred_bill"){
                                                    $root_table_name = "transfer_bills";
                                                }
                                                $root_payment_modes = $this->payment_modes($document_of,$root_table_name);

                                                /// get root document row id
                                                $get_root_sql = "left join $root_table_name as distribution_bill on 
                                                     $root_table_name.document_row_id_of = distribution_bill.document_row_id
                                                     left join documents on documents.id = distribution_bill.document_row_id 
                                                    where $root_table_name.document_row_id = :request_row_id";
                                                $get_root_sql_data = array(
                                                    ":request_row_id" => $document_of,
                                                );
                                                $get_root_sql_columns = "distribution_bill.document_row_id,documents.document_id,distribution_bill.receiver_id,documents.branch_id";
                                                $get_root_info = $this->retriever("$root_table_name",$get_root_sql_columns,$get_root_sql,$get_root_sql_data);
                                                if ($get_root_info){
                                                    $to_bank_transaction_method = "cash_equivalent";
                                                    if ($request_info['to_bank_type'] == "cash"){
                                                        $to_bank_transaction_method = "cash_only";
                                                    }
                                                    $to_bank_account_id = $request_info['to_bank_account_id'];

                                                    /// account manager for root document
                                                    $account_model = array(
                                                        "document_type" => $document_type,
                                                        "document_id" => $get_root_info['document_id'],
                                                        "source" => array(

                                                        )
                                                    );
                                                    $account_model_source = array(
                                                        "name" => "",
                                                        "amount" => $amount,
                                                        "source_id" => $get_root_info['receiver_id'],
                                                        "method" => $to_bank_transaction_method,
                                                        "advance_source" => $request_to_bank_id,
                                                        "account_id" => $to_bank_account_id,
                                                    );

                                                    if ($document_sub_type == "distributed_bill"){
                                                        $account_model_source['name'] = "distribution_bill_payment";
                                                    }
                                                    else if ($document_sub_type == "transferred_bill"){
                                                        $account_model_source['name'] = "transfer_bill_payment";
                                                    }
                                                    $account_model['source'][] = $account_model_source;

                                                    $status = $this->account_manager($account_model,$get_root_info['branch_id']);
                                                    if (!$status){
                                                        throw new Exception("Accounts not adjust for distribution/transfer bill");
                                                    }


                                                    $root_row_id = $get_root_info['document_row_id'];
                                                    $root_document_update_sql = "
                                                        root_bill.total_paid_amount = root_bill.total_paid_amount + :new_payment,
                                                        root_bill.payment_modes = :payment_modes  
                                                        where root_bill.document_row_id = :document_row_id
                                                        ";
                                                    $root_document_update_sql_data = array(
                                                        ":new_payment" => $amount,
                                                        ":document_row_id" => $root_row_id,
                                                        ":payment_modes" => $root_payment_modes,
                                                    );
                                                    try{
                                                        $update_total_paid_of_root = $this->modifier($root_table_name." as root_bill ",$root_document_update_sql,$root_document_update_sql_data);
                                                        if (!$update_total_paid_of_root){
                                                            throw new Exception("Root document total paid amount update failed");
                                                        }

                                                    }catch (Exception $exception){
                                                        throw new Exception($exception->getMessage());
                                                    }
                                                }
                                                else{
                                                    throw new Exception("Root document info empty");
                                                }
                                            }

                                            /// update bank cash balance amount
                                            if ($request_info){
                                                $payment_mode = $request_info['payment_mode'];
                                                if (true) {
                                                    $update_amount = $amount;
                                                    if ($document_sub_type == "cash_bill" or $document_sub_type == "sale_return" or
                                                        $document_sub_type == "distributed_bill" or $document_sub_type == "transferred_bill" or
                                                        $document_sub_type == "payment"  )

                                                    {
                                                        $update_amount = $this->negative_number($update_amount);
                                                    }

                                                    $result = $payment_status;

                                                }

                                                if ($payment_mode == "self") {
                                                    /// too more accounts entry for advance collection/payment management
                                                    if ($document_sub_type == "cash_sale" or $document_sub_type == "cash_bill"){
                                                        $account_model = array(
                                                            "document_type" => $document_type,
                                                            "document_id" => $root_document_id,
                                                            "source" => array(

                                                            )
                                                        );
                                                        $account_model_source = array(
                                                            "name" => "",
                                                            "amount" => $amount,
                                                            "source_id" => $receiver_id,
                                                            "method" => $transaction_method,
                                                            "advance_source" => $request_bank_id,
                                                            "account_id" => $account_id,
                                                        );

                                                        if ($document_sub_type == "cash_sale"){
                                                            $account_model_source['name'] = "self_account_collection";
                                                        }
                                                        else if ($document_sub_type == "cash_bill"){
                                                            $account_model_source['name'] = "self_account_payment";
                                                        }
                                                        $account_model['source'][] = $account_model_source;

                                                        $status = $this->account_manager($account_model,$get_root_document_info['branch_id']);
                                                        if (!$status){
                                                            throw new Exception("Accounts not adjust for advance
                                                             collection/payment balance management");
                                                        }


                                                    }

                                                    $result = $payment_status;
                                                }

                                                if ($payment_mode == "cash_on_delivery") {
                                                    /// too more accounts entry for cash on delivery
                                                    if ($document_sub_type == "cash_sale"){
                                                        $account_model = array(
                                                            "document_type" => $document_type,
                                                            "document_id" => $root_document_id,
                                                            "source" => array(

                                                            )
                                                        );
                                                        $account_model_source = array(
                                                            "name" => "cash_on_delivery_collection",
                                                            "amount" => $amount,
                                                            "source_id" => $receiver_id,
                                                            "method" => $transaction_method,
                                                            "advance_source" => $request_bank_id,
                                                            "account_id" => $account_id,
                                                        );

                                                        $account_model['source'][] = $account_model_source;

                                                        $status = $this->account_manager($account_model,$get_root_document_info['branch_id']);
                                                        if (!$status){
                                                            throw new Exception("Accounts not adjust for advance
                                                             collection/payment balance management");
                                                        }


                                                    }

                                                    $result = $payment_status;
                                                }

                                                /// referral bonus record if document type service
                                                $sub_domain = $this->sub_domain();
                                                if($document_type == "service" and $this->is_main_domain()){
                                                    $main_domain_retriever = new retrieve($this->connection);
                                                    $main_domain_common = $this;
                                                    $sub_domain_info = $main_domain_retriever->sub_domain_info_by_customer($receiver_id);
                                                    if ($sub_domain_info){
                                                        $customer_id = $sub_domain_info['customer_id'];
                                                        $referrer = $sub_domain_info['referrer'];
                                                        if ($referrer){
                                                            $record_columns = "referrer,referral_user,payment_document_row_id,active,time";
                                                            $record_values = ":referrer,:referral_user,:payment_document_row_id,:active,:time";
                                                            $record_data = array(
                                                                ":referrer" => $referrer,
                                                                ":referral_user" => $customer_id,
                                                                ":payment_document_row_id" => $document_row_id,
                                                                ":active" => 1,
                                                                ":time" => $main_domain_common->custom_time()
                                                            );
                                                            try{
                                                                $send = $main_domain_common->creator("referral_bonus_records",$record_columns,$record_values,$record_data);
                                                                if (!$send){
                                                                    throw new Exception("Referral bonus record failed");
                                                                }
                                                            }catch (Exception $exception){
                                                                throw new Exception($exception->getMessage());
                                                            }
                                                        }

                                                    }

                                                }

                                                if (($document_sub_type == "cash_sale" or $document_sub_type == "one_time_service") and !$this->is_main_domain()){
                                                    $retriever = new retrieve($this->connection);
                                                    $software_info = $retriever->software_info();
                                                    $sms_handler = $software_info['sms']['handler'];
                                                    $sms_switch = $software_info['sms'][$document_type];
                                                    $rate_per_sms = $software_info['sms']["rate"];
                                                    $minimum_amount = $software_info['sms'][$document_type."_minimum_amount"];
                                                    // if sms sending requirement is available
                                                    if ($sms_handler and $sms_switch and $amount <= $minimum_amount){
                                                        /// get document data depend by template params
                                                        $document_template_params_sql = "inner join documents on documents.id = $table_name.document_row_id 
                                                        inner join branches on branches.branch_id = documents.branch_id 
                                                        inner join customer_vendors on customer_vendors.user_id = $table_name.receiver_id 
                                                        where  documents.id = :document_row_id";
                                                        $document_template_params_sql_data = array(
                                                            ":document_row_id" => $document_of,
                                                        );
                                                        $document_params_columns = "$table_name.*,customer_vendors.name as user_name,documents.payment_status,branches.name as branch_name,
                                                        documents.type as document_type,documents.type_option as document_sub_type,documents.member_id as document_number,
                                                        $table_name.net_payable_amount as total_amount,documents.document_id,
                                                        customer_vendors.email as user_email,customer_vendors.mobile as user_mobile";
                                                        $document_template_params_data = $this->retriever($table_name,$document_params_columns,$document_template_params_sql,$document_template_params_sql_data);
                                                        if (!$document_template_params_data){
                                                            throw new Exception("Document params data not found");
                                                        }
                                                        else{
                                                            $template_maker = new Mustache_Engine(array(
                                                                'escape' => function($value) {
                                                                    return $value;
                                                                }
                                                            ));
                                                            $template = $software_info[$document_type."_sms_template"];
                                                            $info = $document_template_params_data;
                                                            $currency = $software_info['currency'];
                                                            $company_logo = $software_info['logo'];
                                                            $company_name = $software_info['company_name'];
                                                            $company_email = $software_info['email'];
                                                            $main_domain = $this->main_domain();
                                                            $protocol = $this->site_protocol();
                                                            $preview_link = $protocol."://";
                                                            if ($sub_domain){
                                                                $preview_link .= $sub_domain.".";
                                                            }
                                                            $preview_link .= $main_domain."/".$info['document_type']."/".$info['document_sub_type']."/".$info['document_id'];
                                                            $document_preview_link = "<a href='$preview_link'> Preview link</a>";
                                                            $due_amount = $this->due_amount($info);
                                                            $info['document_preview_link'] = $document_preview_link;
                                                            $info['company_name'] = $company_name;
                                                            $info['company_logo'] = $company_logo;
                                                            $info['due_amount'] = $due_amount." ".$currency;
                                                            $info['total_amount'] = $info['total_amount']." ".$currency;
                                                            $message = $template_maker->render($template,$info);

                                                            $character_length_per_sms = "160";
                                                            $length_of_sms = strlen($message);
                                                            $sms_amount = ceil($length_of_sms / $character_length_per_sms);
                                                            $sub_domain_company_id = $software_info['sub_domain_company_id'];
                                                            $valid_for_sms_send = false;
                                                            /// if main domain payment sms sending on
                                                            if ($this->is_main_domain()){
                                                                $valid_for_sms_send = true;
                                                            }
                                                            /// sms balance check for send sms
                                                            else{
                                                                $company_sms_account = $retriever->sms_account_data();
                                                                $company_sms_balance = $company_sms_account['balance'];
                                                                if (!$rate_per_sms){
                                                                    $valid_for_sms_send = true;
                                                                }
                                                                else if($company_sms_balance > 0){
                                                                    $net_sms = $company_sms_balance / $rate_per_sms;
                                                                    if ($net_sms >= $sms_amount){
                                                                        $valid_for_sms_send = true;
                                                                    }
                                                                }
                                                            }
                                                            if ($valid_for_sms_send){
                                                                $sms_send = $this->sms_sender($message,$info['user_mobile']);
                                                                if ($sms_send){

                                                                    $status = 0;
                                                                    if (!$sms_send['isError']){
                                                                        $status = 1;
                                                                    }
                                                                    $reports_columns = "user_id,type,amount,rate_per_sms,status,message,active,time,sms_id";
                                                                    $reports_values = ":user_id,:type,:amount,:rate_per_sms,:status,:message,:active,:time,:sms_id";
                                                                    $reports_data = array(
                                                                        ":user_id" => $info['receiver_id'],
                                                                        ":type" => $document_type,
                                                                        ":amount" => $sms_amount,
                                                                        ":rate_per_sms" => $rate_per_sms,
                                                                        ":status" => $status,
                                                                        ":message" => $message,
                                                                        ":active" => 1,
                                                                        ":time" => $this->custom_time(),
                                                                        ":sms_id" => $sms_send['insertedSmsIds']
                                                                    );
                                                                    try{
                                                                        $save_report = $this->creator("sms_reports",$reports_columns,$reports_values,$reports_data);
                                                                        if (!$save_report){
                                                                            throw new Exception("Sms report data not save");
                                                                        }
                                                                        else{
                                                                            $original_connection = $this->connection;
                                                                            /// sms balance release for sub domain
                                                                            if (!$this->is_main_domain() and $status){
                                                                                /// accounts sms balance adjustment by main domain information
                                                                                $this->connection = $this->main_domain_connection;
                                                                                $retriever->common->connection = $this->connection;
                                                                                $main_domain_first_branch = $retriever->first_branch_info();
                                                                                $sub_domain_info = $retriever->sub_domain_info($this->sub_domain());
                                                                                if ($main_domain_first_branch){
                                                                                    if ($sub_domain_info){
                                                                                        $first_branch_id = $main_domain_first_branch['branch_id'];
                                                                                        $document_creator = $this->document_creator("sms","send_sms",$first_branch_id);
                                                                                        if ($document_creator) {
                                                                                            $document_id = $document_creator["document_id"];

                                                                                            $account_model = array(
                                                                                                "document_type" => "sms",
                                                                                                "document_id" => $document_id,
                                                                                                "source" => array(

                                                                                                )
                                                                                            );
                                                                                            $account_model_source = array(
                                                                                                "name" => "send_sms",
                                                                                                "amount" => $sms_amount * $rate_per_sms,
                                                                                                "source_id" => $sub_domain_info['customer_id'],
                                                                                            );
                                                                                            $account_model['source'][] = $account_model_source;

                                                                                            $status = $this->account_manager($account_model,$first_branch_id,true);
                                                                                            if (!$status){
                                                                                                throw new Exception("Accounts not adjust for advance
                                                                                                collection/payment balance management");
                                                                                            }
                                                                                        }
                                                                                        else{
                                                                                            throw new Exception("Created document info not found");
                                                                                        }
                                                                                    }
                                                                                    else{
                                                                                        throw new Exception("Sub domain info not found");
                                                                                    }

                                                                                }
                                                                                else{
                                                                                    throw new Exception("main domain first branch not found");
                                                                                }


                                                                            }
                                                                        }
                                                                    }catch (Exception $exception){
                                                                        throw new Exception($exception->getMessage());
                                                                    }
                                                                }
                                                                else{
                                                                    throw new Exception("Sms sending data undefined");
                                                                }
                                                            }


                                                        }
                                                    }

                                                }

                                            }
                                            else{
                                                throw new Exception("Request info not found");
                                            }

                                        }
                                        else{
                                            throw new Exception("Total paid amount not updated");
                                        }

                                    }

                                }
                            }catch (Exception $exception){
                                throw new Exception($exception->getMessage());
                            }
                        }
                        else{
                            throw new Exception("Payment request info not found");
                        }


                    }

                }catch (Exception $exception){
                    throw new Exception( $exception->getMessage());
                }

            }
            else{
                throw new Exception("Payment model empty");
            }

            return $result;
        }
        function generateRandomString($length = 10) {
            $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $charactersLength = strlen($characters);
            $randomString = '';
            for ($i = 0; $i < $length; $i++) {
                $randomString .= $characters[rand(0, $charactersLength - 1)];
            }
            return $randomString;
        }
        function barcode_generator($str,$type="TYPE_CODE_128"){
            if($type=="TYPE_CODE_128"){
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                return base64_encode($generator->getBarcode($str, $generator::TYPE_CODE_128));
            }
            elseif($type=="TYPE_CODE_39"){
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                return base64_encode($generator->getBarcode($str, $generator::TYPE_CODE_39));
            }
            elseif($type=="TYPE_INTERLEAVED_2_5"){
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                return base64_encode($generator->getBarcode($str, $generator::TYPE_INTERLEAVED_2_5));
            }
            elseif($type=="TYPE_EAN_2"){
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                return base64_encode($generator->getBarcode($str, $generator::TYPE_EAN_2));
            }
            elseif($type=="TYPE_UPC_A"){
                $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                return base64_encode($generator->getBarcode($str, $generator::TYPE_UPC_A));
            }

        }
        function item_unit_quantity($quantity,$input_unit_id,$item_id="",$output_unit_id="default",$units=false,$default_unit_id = false,$unit_name=false,$bangla=false){
            $result = false;
            $item_units = array();
            $output_unit_name = "";
            $default_unit_amount = $output_unit_amount = $input_unit_amount = 0;

            if ($units){
                $item_units = $units;
            }
            else{
                try{
                    $sql = "where item_units.item_id=:item_id";
                    $sql_data = array(
                        ":item_id" => $item_id
                    );
                    $columns = '*';
                    $item_units = $this->retriever("item_units",$columns,$sql,$sql_data,true);
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
            }
            if (!$default_unit_id){
                try{
                    $default_unit_sql = "where items.item_id=:item_id";
                    $default_unit_sql_data = array(
                        ":item_id" => $item_id
                    );
                    $default_unit_columns = 'items.default_unit_id';
                    $default_unit_info = $this->retriever("items",$default_unit_columns,$default_unit_sql,$default_unit_sql_data);

                    if ($default_unit_info){
                        $default_unit_id = $default_unit_info['default_unit_id'];
                    }
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
            }


            $default_unit_filter_keys = array(
                "id" => $default_unit_id
            );
            $default_unit_info = $this->filter_in_array($item_units,$default_unit_filter_keys,false);
            if ($default_unit_info){
                $default_unit_amount = $default_unit_info['unit_amount'];
            }
            else{
                throw new Exception("Default unit info not found");
            }

            if($output_unit_id=="default"){
                $output_unit_id=$default_unit_id;
            }
            if($input_unit_id=="default"){
                $input_unit_id=$default_unit_id;
            }
            $output_unit_filter_keys = array(
                "id" => $output_unit_id
            );
            $output_unit_info = $this->filter_in_array($item_units,$output_unit_filter_keys,false);
            if ($output_unit_info){
                $output_unit_amount = $output_unit_info['unit_amount'];
                $output_unit_name = $output_unit_info['unit_name'];
            }
            else{
                throw new Exception("Output unit info not found");
            }
            $input_unit_filter_keys = array(
                "id" => $input_unit_id
            );
            $input_unit_info = $this->filter_in_array($item_units,$input_unit_filter_keys,false);
            if ($input_unit_info){
                $input_unit_amount = $input_unit_info['unit_amount'];
            }
            else{
                throw new Exception("Input unit info not found");
            }

            $item_unit_qnt=($default_unit_amount/$input_unit_amount)*$quantity*$output_unit_amount;
//            $item_unit_qnt = $this->amount($item_unit_qnt);
            if($unit_name){
//                if ($bangla){
//                    $item_unit_qnt = $this->number_conversion($item_unit_qnt);
//                }
                $item_unit_qnt=$item_unit_qnt." ".$output_unit_name;
            }
            $result = $item_unit_qnt;
            return $result;

        }

        function item_unit_price($price,$input_unit_id,$item_id="",$output_unit_id="default",$units=false,$default_unit_id = false,$unit_name=false,$bangla=false){
            $result = false;
            $item_units = array();
            $output_unit_name = "";
            $default_unit_amount = $output_unit_amount = $input_unit_amount = 0;

            if ($units){
                $item_units = $units;
            }
            else{
                try{
                    $sql = "where item_units.item_id=:item_id";
                    $sql_data = array(
                        ":item_id" => $item_id
                    );
                    $columns = '*';
                    $item_units = $this->retriever("item_units",$columns,$sql,$sql_data,true);
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
            }
            if (!$default_unit_id){
                try{
                    $default_unit_sql = "where items.item_id=:item_id";
                    $default_unit_sql_data = array(
                        ":item_id" => $item_id
                    );
                    $default_unit_columns = 'items.default_unit_id';
                    $default_unit_info = $this->retriever("items",$default_unit_columns,$default_unit_sql,$default_unit_sql_data);

                    if ($default_unit_info){
                        $default_unit_id = $default_unit_info['default_unit_id'];
                    }
                }catch (Exception $exception){
                    throw new Exception($exception->getMessage());
                }
            }


            $default_unit_filter_keys = array(
                "id" => $default_unit_id
            );
            $default_unit_info = $this->filter_in_array($item_units,$default_unit_filter_keys,false);
            if ($default_unit_info){
                $default_unit_amount = $default_unit_info['unit_amount'];
            }
            else{
                throw new Exception("Default unit info not found");
            }

            if($output_unit_id=="default"){
                $output_unit_id=$default_unit_id;
            }
            if($input_unit_id=="default"){
                $input_unit_id=$default_unit_id;
            }
            $output_unit_filter_keys = array(
                "id" => $output_unit_id
            );
            $output_unit_info = $this->filter_in_array($item_units,$output_unit_filter_keys,false);
            if ($output_unit_info){
                $output_unit_amount = $output_unit_info['unit_amount'];
                $output_unit_name = $output_unit_info['unit_name'];
            }
            else{
                throw new Exception("Output unit info not found");
            }
            $input_unit_filter_keys = array(
                "id" => $input_unit_id
            );
            $input_unit_info = $this->filter_in_array($item_units,$input_unit_filter_keys,false);
            if ($input_unit_info){
                $input_unit_amount = $input_unit_info['unit_amount'];
            }
            else{
                throw new Exception("Input unit info not found");
            }

            $item_unit_qnt=($default_unit_amount/$output_unit_amount)*$price*$input_unit_amount;

//            $item_unit_qnt = $this->amount($item_unit_qnt);
            if($unit_name){
//                if ($bangla){
//                    $item_unit_qnt = $this->number_conversion($item_unit_qnt);
//                }
                $item_unit_qnt=$item_unit_qnt." ".$output_unit_name;
            }
            $result = $item_unit_qnt;
            return $result;

        }
        function delivery_challan_maker($model){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this;
            if (isset($model['branch_id']) and isset($model['items']) and isset($model['document_row_id_of'])){
                $branch_id = $model['branch_id'];
                $items = $model['items'];
                $logged_user_id = $common->logged_user_id();
                $time = $common->custom_time();
                $document_row_id_of = $model['document_row_id_of'];
                try {
                    $document_creator = $common->document_creator("invoice","delivery_challan",$branch_id);
                    if ($document_creator) {
                        $document_row_id = $document_creator["row_id"];
                        $document_id = $document_creator["document_id"];
                        $challan_sql_data = array(
                            ":document_row_id" => $document_row_id,
                            ":document_row_id_of" => $document_row_id_of,
                            ":active" => 1,
                            ":time" => $time,
                            ":creator_id" => $logged_user_id,
                        );

                        $challan_item_entries = array();
                        $item_ids = array();
                        foreach ($items as $item){
                            $challan_item_entries[] = array(
                                ":document_row_id" => $document_row_id,
                                ":item_id" => $item['item_id'],
                                ":unit_id" => $item['unit_id'],
                                ":quantity" => $item['quantity'],
                                ":flat_quantity" => $item['flat_quantity'],
                                ":time" => $time,
                                ":active" => 1,
                            );
                            $item_ids[] = $item['item_id'];
                        }

                        $columns = "document_row_id,document_row_id_of,active,time,creator";
                        $values = ":document_row_id,:document_row_id_of,:active,:time,:creator_id";
                        $save = $common->creator("delivery_challans",$columns,$values,$challan_sql_data);
                        if ($save){
                            $columns = "document_row_id,item_id,unit_id,quantity,flat_quantity,time,active";
                            $values = ":document_row_id,:item_id,:unit_id,:quantity,:flat_quantity,:time,:active";
                            $save = $common->creator("delivery_challan_items",$columns,$values,$challan_item_entries,true);
                            if ($save){
                                $return_object['status'] = 1;
                                $join_item_ids = $common->sql_in_maker($item_ids);
                                $invoice_bill_items_sql = "where item_id in($join_item_ids) and document_row_id = :document_row_id";
                                $invoice_bill_items = $common->retriever("invoice_bill_items","delivered_quantity,flat_quantity,item_id,bonus_quantity",$invoice_bill_items_sql,array(
                                    ":document_row_id" => $document_row_id_of
                                ),true);
                                $delivered_sql = "left join delivery_challans on delivery_challan_items.document_row_id = delivery_challans.document_row_id 
                                left join documents on documents.id = delivery_challans.document_row_id 
                                where document_row_id_of = :document_row_id and documents.active != :delete and delivery_challan_items.bonus_quantity > :zero";
                                $delivered_columns = "delivery_challan_items.item_id,delivery_challan_items.bonus_quantity";
                                $before_bonus_delivered_items = $common->retriever("delivery_challan_items",$delivered_columns,$delivered_sql,array(
                                    ":document_row_id" => $document_row_id_of,
                                    ":delete" => 2,
                                    ":zero" => 0,
                                ),true);

                                $update_bonus_delivered_entries = array();
                                $invoice_bonus_delivered_entries = array();
                                foreach ($invoice_bill_items as $item){
                                    $flat_quantity = $item['flat_quantity'];
                                    $delivered_quantity = $item['delivered_quantity'];
                                    if ($item['bonus_quantity']){
                                        if ($delivered_quantity > $flat_quantity){
                                            $bonus_quantity = $delivered_quantity - $flat_quantity;
                                            $before_bonus_delivered_data = $common->filter_in_array($before_bonus_delivered_items,array(
                                                ":item_id" => $item['item_id']
                                            ));
                                            $before_bonus_delivered = 0;
                                            foreach ($before_bonus_delivered_data as $d_item){
                                                $before_bonus_delivered += $d_item['bonus_quantity'];
                                            }
                                            $bonus_quantity -= $before_bonus_delivered;
                                            $total_bonus_delivered = $before_bonus_delivered + $bonus_quantity;
                                            if ($bonus_quantity > 0){
                                                $update_bonus_delivered_entries[] = array(
                                                    ":item_id" => $item['item_id'],
                                                    ":bonus_quantity" => $bonus_quantity,
                                                    ":update_quantity" => $bonus_quantity,
                                                    ":update_quantity_flat" => $bonus_quantity,
                                                    ":document_row_id" => $document_row_id
                                                );
                                            }
                                            $invoice_bonus_delivered_entries[] = array(
                                                ":document_row_id" => $document_row_id_of,
                                                ":item_id" => $item['item_id'],
                                                ":delivered_bonus_quantity" => $total_bonus_delivered,
                                            );

                                        }
                                    }
                                }

                                if ($update_bonus_delivered_entries){
                                    try{
                                        $update_sql = "bonus_quantity = :bonus_quantity,quantity = quantity - :update_quantity,flat_quantity = flat_quantity - :update_quantity_flat  where document_row_id = :document_row_id and item_id = :item_id";
                                        $update_bonus = $common->modifier("delivery_challan_items",$update_sql,$update_bonus_delivered_entries,true);
                                        if (!$update_bonus){
                                            $return_object['errors'][] = "Bonus delivered not updated";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }

                                }
                                if ($invoice_bonus_delivered_entries){
                                    try{
                                        $update_sql = "delivered_bonus_quantity = :delivered_bonus_quantity  where document_row_id = :document_row_id and item_id = :item_id";
                                        $update_bonus = $common->modifier("invoice_bill_items",$update_sql,$invoice_bonus_delivered_entries,true);
                                        if (!$update_bonus){
                                            $return_object['errors'][] = "Bonus delivered not updated in invoice bills items";
                                        }
                                    }catch (Exception $exception){
                                        $return_object['errors'][] = $exception->getMessage();
                                    }

                                }


                                /// record for activities this task
                                try{
                                    $record = $common->add_activities("delivery_challan",$document_row_id);
                                    if (!$record){
                                        $return_object['errors'][] = "Activity record failed";
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = "Record activities failed for ".$exception->getMessage();
                                }

                            }
                            else{
                                $return_object['errors'][] = "Challan items save failed";
                            }
                        }
                        else{
                            $return_object['errors'][] = "Challan save failed";
                        }

                    }

                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }

            }
            else{
                $return_object['errors'][] = "Challan required information undefined";
            }
            return $return_object;

        }


        function is_bank_balance_available($amount,$bank_id){
            $result = false;
            $sql = "where bank_id=:bank_id";
            $sql_data = array(
                ":bank_id" => $bank_id
            );
            $find = $this->retriever("bank_cashes","*",$sql,$sql_data);
            if ($find){
                $balance = $find['balance'];
                if ($balance >= $amount ){
                    $result = true;
                }
            }
            return $result;
        }
        function payment_modes($invoice_row_id,$root_bill_table_name="",$payments_data=array()){
            $payment_mode_sql = "left join payment_requests on payment_requests.id = payments.request_row_id 
                    where payment_requests.document_row_id=:document_row_id";
            if ($root_bill_table_name){
                $payment_mode_sql = "left join payment_requests on payment_requests.id = payments.request_row_id 
                left join $root_bill_table_name on $root_bill_table_name.document_row_id = payment_requests.document_row_id 
                left join $root_bill_table_name as root_bill on $root_bill_table_name.document_row_id_of = root_bill.document_row_id 
                left join $root_bill_table_name as childes on root_bill.document_row_id = childes.document_row_id_of 
                left join payment_requests as child_payment_requests on child_payment_requests.document_row_id = childes.document_row_id 
                left join bank_cashes on bank_cashes.bank_id = child_payment_requests.to_bank_id 
                    where payment_requests.document_row_id=:document_row_id";
            }
            if ($root_bill_table_name){
                $payment_mode_sql .= " group by bank_cashes.bank_id ";
            }
            $payment_mode_sql_data = array(
                ":document_row_id" => $invoice_row_id
            );
            $payment_mode_columns = "distinct payment_requests.payment_mode";
            if ($root_bill_table_name){
                $payment_mode_columns = "bank_cashes.type";

            }
            if ($payments_data){
                $payment_mode = $payments_data;
            }
            else{
                $payment_mode = $this->retriever("payments",$payment_mode_columns,$payment_mode_sql,$payment_mode_sql_data,true);
            }
            $payment_modes = array();
            foreach ($payment_mode as $mode){
                $mode_type = "";
                if ($root_bill_table_name){
                    $mode_type = $mode['type'];
                }
                else{
                    $mode_type = $mode['payment_mode'];
                }

                if ($mode_type){
                    $mode_info = array();
                    if ($root_bill_table_name){
                        $mode_info = $this->initial_data->bank_cash_types($mode_type);
                    }
                    else{
                        $mode_info = $this->initial_data->payment_modes($mode_type);
                    }

                    if ($mode_info){
                        $mode_name = $mode_info['name'];
                        $payment_modes[] = $mode_name;
                    }
                }
            }
            $payment_mode_names = join(", ",$payment_modes);
            return $payment_mode_names;
        }
        function flat_price($quantity,$price,$flat_quantity){
            $result = 0;
            $total_price = $quantity * $price;
            if ($this->is_divisional($total_price,$flat_quantity)){
                $result = $total_price / $flat_quantity;
            }
            else{
                $result = $total_price;
            }

            return $result;
        }
        function available_amount_for_auto_payment($net_payable_amount,$user_id,$user_info=array()){
            $payment_amount = 0;
            $receiver_id = $user_id;
            $user_balance_sql = "where user_id = :user_id";
            $user_balance_sql_data = array(
                ":user_id" => $receiver_id
            );
            $user_balance_columns = "balance";
            if (!$user_info){
                $user_info = $this->retriever("customer_vendors",$user_balance_columns,$user_balance_sql,$user_balance_sql_data);
            }
            if ($user_info) {
                $user_before_balance = $user_info['balance'];
                $payment_amount = 0;
                if ($net_payable_amount <= $user_before_balance) {
                    $payment_amount = $net_payable_amount;
                }
//                elseif ($user_before_balance > 0) {
//                    $payment_amount = $user_before_balance;
//                }
            }
            else{
                throw new Exception("User info empty for available amount four auto payment");
            }
            return $payment_amount;
        }
        function sql_in_maker($list){
            $list = array_unique($list);
            $ids_for_join = array();
            foreach ($list as $item){
                $ids_for_join[] = "'".$item."'";
            }
            $join_ids = join(",",$ids_for_join);
            return $join_ids;
        }

        function number_provider_of_query_data($sql_data,$remove_id_column=false){
            $array_number_fields = array("active","authorization_status","id","online_sync","signature_switch",
                "login_schedule_switch","token_user","database_update","bank_reconciliation","distribution_status",
                "reconciliation_payment","referral_bonus_level","notification_switch","for_sale","for_purchase","stock_trace",
                "document_row_id","unit_id","default_unit_id","balance","net_payable_amount","total_paid_amount","total_return_amount",
                "grand_total","actual_total_price","total_vat","total_labor_cost","total_transport_cost","total_commission",
                "round_amount","discount","flat_discount","quantity","flat_quantity","rate","line_total","labor_cost","commission",
                "commission_amount","vat","vat_amount","grand_line_total","rate_per_unit","distribution_amount","return_quantity",
                "selling_price","purchase_price","offer_price","notification_amount","vat_amount","sale_labor_cost_amount",
                "purchase_labor_cost_amount","sale_commission_amount","purchase_commission_amount","amount","basic_salary","sms_balance",
                "unit_amount","stock","average_rate","request_row_id","parent_id","category","preview_unit_id","total_purchase_price",
                "withdrawal_paid_amount","net_withdrawal_amount","line_purchase_price","first_in_first_out","average_price_day",
                "fixed","labor_cost_amount");

            foreach ($sql_data as $index => $info){
                foreach ($info as $key => $value){
                    if ($key != "online_sync"){
                        if (strlen($this->index_number_in_list($array_number_fields,$key))){
                            $sql_data[$index][$key] = $this->number($value);
                        }
                    }

                }

                $sql_data[$index]['new_added'] = 0;
                $sql_data[$index]['edited'] = 0;
                $sql_data[$index]['deleted'] = 0;
            }
            return $sql_data;
        }
        function important_document_source_options(){
            $deleted_options = array(
                "cs_labor_cost",
                "cs_transport_cost",
                "cs_commission",
                "cs_discount",
                "cs_vat",
                "cs_item",
                "cs_actual_total_amount",
                "return_net_payable_amount",
                "return_item",
                "return_actual_total_amount",
                "cb_labor_cost",
                "cb_transport_cost",
                "cb_commission",
                "cb_discount",
                "cb_vat",
                "cb_item",
                "cb_actual_total_amount",
                "return_net_payable_amount",
                "return_item",
                "return_actual_total_amount",
                "dn_net_payable_amount",
                "dn_round_amount",
                "dn_purchase_rate_net_payable_amount",
                "dn_purchase_rate_round_amount",
                "dn_item",
                "dt_purchase_rate_net_payable_amount",
                "dt_purchase_rate_round_amount",
                "dt_item",
                "tb_net_payable_amount",
                "tb_round_amount",
                "tb_item",
                "tdb_item",
                "stock_increment",
            );
            $options = array();
            foreach ($this->initial_data->document_source() as $source){
                $source_options = $source['options'];
                $options = array_merge($options,$source_options);
            }
            foreach ($deleted_options as $label){
                $index = $this->index_number_in_array($options,"label",$label);
                if (strlen($index)){
                    array_splice($options,$index,1);
                }
            }
            $options_names = array();
            foreach ($options as $option){
                $options_names[] = $option['name'];
            }
            return $options_names;

        }
        
        function token_generator($chars = 8,$table_name = "referrer_tokens",$column = "token") {
            $letters = 'abcefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';
            $token = substr(str_shuffle($letters), 0, $chars);
            for ($i = 1; $i >= 0;$i++){
                $sql = "where $column = :token";
                $sql_data = array(
                    ":token" => $token
                );
                $check = $this->retriever($table_name,"*",$sql,$sql_data);
                if (!$check){
                    break;
                }
                else{
                    $token = substr(str_shuffle($letters), 0, $chars);
                }
            }
            return $token;
        }
        function cron_list(){
            $list = array();
            // Get environment variables and protect resource for unauthorized use

            // Define schedule
            $username = 'admin';
            $vesta_info = $this->vesta_info();
            //$output, $return_var);
        // Server credentials
            $vst_hostname = $vesta_info['domain'];
            $vst_username = $vesta_info['user'];
            $vst_password = $vesta_info['password'];
            $vst_returncode = 'no'; // THIS IS THE MOST IMPORTANT THING
            $vst_command = 'v-list-cron-jobs';

            // Prepare POST query
            $postvars = array(
                'user' => $vst_username,
                'password' => $vst_password,
                'returncode' => $vst_returncode,
                'cmd' => $vst_command,
                'arg1' => $username,
                'arg2' => 'json' // THIS LINE OPTIONAL
            );
            $postdata = http_build_query($postvars);
            //echo $postdata;
            // Send POST query via cURL
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
            curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
            $answer = curl_exec($curl);
            $result = json_decode($answer,true);
            // Check result
            if($answer == 0) {
                $list = $result;
            } 
            return $list;
        }
        function cron_add($cron_type,$customer_id){
            $result = false;
            $cron_types = array(
                "recurring_service" => "recurring-service.php",
                "service_notification" => "service-notification.php",
                "due_notification" => "due-notification.php",
            );
            $vesta_info = $this->vesta_info();
            // Define schedule
            $username = $vesta_info['user'];
            $min = '0';
            $hour = '12';
            if ($cron_type == "service_notification"){
                $hour = '2';
            }
            if ($cron_type == "due_notification"){
                $hour = '4';
            }
            $week = '*';
            $month = '*';
            $wday = '*';
            $main_domain = $this->main_domain();
            $cmd = 'php /home/admin/web/'.$main_domain.'/public_html/controllers/cron/'.$cron_types[$cron_type];
            if ($customer_id){
                $cmd .= " customer_id=".$customer_id;
            }
            $cron_list = $this->cron_list();
            $filter_keys = array(
                "CMD" => $cmd
            );
            $filter = $this->filter_in_array($cron_list,$filter_keys,false);
            if ($filter){
                $result = true;
            }
            else{
                //$output, $return_var);
                // Server credentials
                $vst_hostname = $vesta_info['domain'];
                $vst_username = $vesta_info['user'];
                $vst_password = $vesta_info['password'];
                $vst_returncode = 'yes';
                $vst_command = 'v-add-cron-job';

                // Prepare POST query
                $postvars = array(
                    'user' => $vst_username,
                    'password' => $vst_password,
                    'returncode' => $vst_returncode,
                    'cmd' => $vst_command,
                    'arg1' => $username,
                    'arg2' => $min,
                    'arg3' => $hour,
                    'arg4' => $week,
                    'arg5' => $month,
                    'arg6' => $wday,
                    'arg7' => $cmd
                );
                $postdata = http_build_query($postvars);

                // Send POST query via cURL
                $curl = curl_init();
                curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
                curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
                $answer = curl_exec($curl);

                // Check result
                if($answer == 0) {
                    $result = true;
                }
            }

            return $result;

        }
        function cron_delete($cron_type,$customer_id){
            $result = false;
            if($this->is_online_host()){
                $cron_types = array(
                    "recurring_service" => "recurring-service.php",
                    "service_notification" => "service-notification.php",
                    "due_notification" => "due-notification.php",
                );
                $main_domain = $this->main_domain();
                $cmd = 'php /home/admin/web/'.$main_domain.'/public_html/controllers/cron/'.$cron_types[$cron_type];
                if ($customer_id){
                    $cmd .= " customer_id=".$customer_id;
                }
                $cron_list = $this->cron_list();
                $filter_keys = array(
                    "CMD" => $cmd
                );
                $filter = $this->filter_in_array($cron_list,$filter_keys,false);
                if (!$filter){
                    $result = true;
                }
                else{
                    $vesta_info = $this->vesta_info();
                    // Define schedule
                    $username = $vesta_info['user'];

                    //$output, $return_var);
                    // Server credentials
                    $vst_hostname = $vesta_info['domain'];
                    $vst_username = $vesta_info['user'];
                    $vst_password = $vesta_info['password'];
                    $vst_returncode = 'yes';
                    $vst_command = 'v-delete-cron-job';

                    // Prepare POST query
                    $postvars = array(
                        'user' => $vst_username,
                        'password' => $vst_password,
                        'returncode' => $vst_returncode,
                        'cmd' => $vst_command,
                        'arg1' => $username,
                        'arg2' => $filter['JOB']        // WHICH CRONJOB DO YOU WANT TO DELETE? CRONJOB ID COMES HERE.
                    );
                    $postdata = http_build_query($postvars);
                    //echo $postdata;
                    // Send POST query via cURL
                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_URL, 'https://' . $vst_hostname . ':8083/api/');
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
                    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
                    $answer = curl_exec($curl);
                    // Check result
                    if($answer == 0) {
                        $result = true;
                    }

                }
            }
            else{
                $result = true;
            }

            return $result;

        }
        function customer_cron_delete($user_id,$return_json=true){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $result = false;
            /// delete crons this company/customer
            $customer_settings_model = array(
                "software_recurring_service",
                "software_service_notification",
                "software_due_notification",
            );
            $modifier = new modify($this->connection);
            foreach ($customer_settings_model as $type){
                $_REQUEST['type'] = $type;
                $_REQUEST['value'] = 0;
                $_REQUEST['customer_settings'] = true;
                $_REQUEST['customer_id'] = $user_id;
                $description_update = $modifier->software_info_update();
                if (!$this->error_in_object($description_update)){
                    $return_object['status'] = 1;
                    $result = true;
                }
                else{
                    $return_object['errors'] = array_merge($return_object['errors'],$description_update['errors']);
                    $return_object['messages'] = array_merge($return_object['messages'],$description_update['messages']);
                }
            }
            if ($return_json){
                return $return_object;
            }
            else{
                return $result;
            }

        }

        function public_pages(){
            $public_pages = array(
                "add-controller/system_designer",
                "login",
                "logout",
                "profile",
                "registration",
                "doctor-registration",
                "customer-registration",
                "customer",
                "company",
                "store",
                "forgot-password",
                "switch-site",
                "products",
                "item",
                "home",
                "index",
                "",
                "item-details",
                "flash-sale",
                "service",
                "doctors",
                "doctor",
                "appointments",
//                "invoice",
//                "bill",
//                "receipt",
            );
            return $public_pages;
        }
        function is_public_page($request_uri){
            $result = false;
            $request_page = $request_uri;
            $request_page = trim($request_page,"/");
            $explode_page = explode("/",$request_page);
            $root_page = $explode_page[0];
            $public_pages = $this->public_pages();
            if (strlen($this->index_number_in_list($public_pages,$request_page)) or  strlen($this->index_number_in_list($public_pages,$root_page))){
                $result = true;
            }
            return $result;
        }
        function settings_merge($new_db_settings_result,$default_settings=array()){
            $software_info = $default_settings;
            if (!$default_settings){
                $retriever = new retrieve($this->connection);
                $default_settings = $retriever->software_info(true);
            }
            $number_params = array(
                "https",
                "recurring_service",
                "service_notification",
                "due_notification",
                "multiple_branch",
                "pos",
                "about_page_default_price_plan",
            );
            $json_params = array(
                "construction_mode",
                "referral_bonus",
                "sms",
                "invoice_bill_options",
                "required_documents",
                "document_authorization",
                "pos_print_width",
                "about_page_rsc",
                "about_page_seo",
                "about_page_footer_links",
                "about_page_socials",
                "pos_print_notes",
                "about_page_attention",
                "pos_print_logo",
                "offline",
                "balance_sheet_template",
                "cash_flow_template",
                "store_account_template",
            );
            foreach ($default_settings as $key => $value){
                $filter_keys = array(
                    "type" => "software_".$key
                );
                $filter = $this->filter_in_array($new_db_settings_result,$filter_keys,false);
                if($filter){
                    if(strlen($this->index_number_in_list($number_params,$key))){
                        $software_info[$key] = floatval($filter['value']);
                    }
                    elseif(strlen($this->index_number_in_list($json_params,$key))){
                        $software_info[$key] = json_decode($filter['value'],true);
                    }
                    else{
                        $software_info[$key] = $filter['value'];
                    }

                }

            }
            return $software_info;
        }

        function customer_vendor_item_assign($item_ids,$customer_vendor_id){
            $return_object = array(
                "status" => 0,
                "errors" => array(),
                "messages" => array()
            );
            $common = $this;
            //// make new branch item id
            $user_cookies = $common->user_cookies_data();
            $user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $id_type = "customer_vendor_item";
            $option = "user_id";
            $last_amount_of_customer_vendor_item_id = $common->get_last_amount($id_type,$option,$user_row_id,$device);

            $item_ids_join = $common->sql_in_maker($item_ids);
            $before_sql = " where item_id in($item_ids_join) and user_id = :user_id and active != :delete";
            $before_sql_data = array(
                ":delete" => 2,
                ":user_id" => $customer_vendor_id,
            );

            $before_sql_columns = "*";
            $before_data = $common->retriever("customer_vendor_items",$before_sql_columns,$before_sql,$before_sql_data,true);

            $new_entries = array();
            $time = $common->custom_time();
            $new_customer_vendor_item_ids = array();

            foreach ($item_ids as $item_id){
                $filter_keys = array(
                    "item_id" => $item_id,
                );
                $filter = $common->filter_in_array($before_data,$filter_keys,false);
                if (!$filter){
                    try {
                        $id_maker = new id_maker($id_type,$user_row_id,$device,"",$last_amount_of_customer_vendor_item_id,$common->connection);
                        $customer_vendor_item_id = $id_maker->generate_id;

                        $last_amount_of_customer_vendor_item_id += 1;
                        $new_customer_vendor_item_ids[] = $customer_vendor_item_id;
                        $new_entries[] = array(
                            ":item_id" => $item_id,
                            ":user_item_id" => $customer_vendor_item_id,
                            ":user_id" => $customer_vendor_id,
                            ":stock" => 0,
                            ":active" => 1,
                            ":time" => $time
                        );


                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage();
                    }

                }
            }
            if ($new_entries){
                $retriever = new retrieve($common->connection);
                $stock_category_id = $retriever->stock_category_id();
                if (!$stock_category_id){
                    $return_object['errors'][] = "Stock accounts category undefined ";
                }
                else{
                    $accounts_map_info = $common->session_accounts_map_info();
                    $accounts_category = $accounts_map_info['accounts_category'];
                    if (!$accounts_category){
                        $return_object['errors'][] = "Accounts category not defined";
                    }
                    $items_info = $common->retriever("items","item_id,name","where item_id in($item_ids_join)",array(),true);

                    $map_source_entries = array();
                    $customer_vendor_info = $retriever->customer_vendor_info($customer_vendor_id);
                    if (!$customer_vendor_info){
                        $return_object['errors'][] = "Customer vendor info not found";
                    }
                    else{
                        foreach ($new_customer_vendor_item_ids as $customer_vendor_item_id){
                            $filter_by_new_entry = $common->filter_in_array($new_entries,array(
                                ":user_item_id" => $customer_vendor_item_id
                            ),false);
                            if ($filter_by_new_entry){
                                $item_info = $common->filter_in_array($items_info,array(
                                    "item_id" => $filter_by_new_entry[':item_id']
                                ),false);
                                if ($item_info){
                                    $map_source_entries[] = array(
                                        ":name" => $item_info['name']." ".$customer_vendor_info['name'],
                                        ":parent_id" => $stock_category_id,
                                        ":source_icon" => '<i class="material-icons">play_arrow</i>',
                                        ":active" => 1,
                                        ":time" => $time,
                                        ":source_type" => "account",
                                        ":advance_type" => "customer_vendor_item",
                                        ":category_id" => $accounts_category,
                                        ":dependency" => $customer_vendor_item_id,
                                    );

                                }
                                else{
                                    $return_object['errors'][] = "Item info not found in items";
                                }
                            }
                            else{
                                $return_object['errors'][] = "Item not found in increment entries";
                            }

                        }
                        if ($map_source_entries){
                            $map_source_columns = "name,parent_id,source_icon,active,time,source_type,advance_type,category_id,dependency";
                            $map_source_values = ":name,:parent_id,:source_icon,:active,:time,:source_type,:advance_type,:category_id,:dependency";
                            try {
                                $send_new_map_sources = $common->creator("map_sources",$map_source_columns,$map_source_values,$map_source_entries,true);
                                if (!$send_new_map_sources){
                                    $return_object['errors'][] = "Map source data not send";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }

                }
            }

            if (!$common->error_in_object($return_object)){
                try{
                    $update_last_update = $common->change_last_update($id_type,$last_amount_of_customer_vendor_item_id,$option,false,$user_row_id,$device);
                    if (!$update_last_update){
                        $return_object['errors'][] = "Last update failed of customer vendor item create counting";
                    }
                    else{
                        if ($new_entries){
                            $columns = "item_id,user_item_id,stock,time,active,user_id";
                            $values = ":item_id,:user_item_id,:stock,:time,:active,:user_id";
                            try{
                                $send_data = $common->creator("customer_vendor_items",$columns,$values,$new_entries,true);
                                if (!$send_data){
                                    $return_object['errors'][] = "New customer vendor items data send failed";
                                }
                                else{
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

                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }

            return $return_object;
        }


}

    class assign_last_update{
        public $common;
        public $status;
        function __construct($type,$option,$user_row_id,$device,$value,$table_name="last_updates",$source='',$connection_object=null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            // last update info
            $last_update_info = $common->get_last_update($type,$option,$user_row_id,$device,$table_name,$source);
            if ($last_update_info){
                try{
                    $sql = " value=:value where type=:type and type_option=:option and user_row_id=:user_row_id and device=:device and source=:source ";
                    $data = array(
                        ":value" => $value,
                        ":type" => $type,
                        ":option" => $option,
                        ":user_row_id" => $user_row_id,
                        ":device" => $device,
                        ":source" => $source,
                    );
                    $status = $common->modifier($table_name,$sql,$data);
                    if ($status){
                        $this->status = 1;
                    }
                    else{
                        $this->status = 0;
                    }
                }catch (Exception $exception){
                    throw new Exception("Last value not updated for ".$type.$option.$user_row_id.$device." in modify sql");
                }
            }else{
                try{
                    $columns = "type,type_option,user_row_id,device,value,time,source";
                    $values = ":type,:option,:user_row_id,:device,:value,:time,:source";
                    $data = array(
                        ":value" => $value,
                        ":type" => $type,
                        ":option" => $option,
                        ":user_row_id" => $user_row_id,
                        ":device" => $device,
                        ":source" => $source,
                        ":time" => $common->custom_time(),
                    );
                    $status = $common->creator($table_name,$columns,$values,$data);
                    if ($status){
                        $this->status = 1;
                    }
                    else{
                        $this->status = 0;
                    }
                }catch (Exception $exception){
                    throw new Exception("Last value not updated for ".$type.$option.$user_row_id.$device." in insert sql");
                }
            }
        }

    }
    class id_maker{
        public $common;
        public $generate_id;
        public $type;
        public $option;
        public $user_row_id;
        public $device;
        public $value;
        public $last_amount;
        public $connection;
        function __construct($type,$user_row_id,$device,$option="",$last_amount="",$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            $this->connection = $connection_object;
            if ($type == "system_designer" or isset($_REQUEST['registration'])  or isset($_REQUEST['auto_sign_up']) ){
                if (!$user_row_id){
                    $user_row_id = 0;
                }
                if (!$device){
                    $device = 0;
                }

            }

            $this->type = $type;
            $this->option = "user_id";
            $this->user_row_id = $user_row_id;
            $this->device = $device;
            // last update info
            try{
                if (!strlen($last_amount)){
                    $last_amount = $common->get_last_amount($type,$this->option,$user_row_id,$device);
                }

                $this->last_amount = $last_amount;
                $next_amount = $last_amount + 1;
                $this->value = $next_amount;

                //id type digit
                $id_type_digit_part = $common->id_type($type);
                $serial_part = str_pad($next_amount,10,0,STR_PAD_LEFT);

                if ($type != "system_designer" and !isset($_REQUEST['registration']) and !isset($_REQUEST['auto_sign_up']) and !$user_row_id){
                    throw new Exception("User row id missing");
                }
                if ($type != "system_designer" and !isset($_REQUEST['registration']) and !isset($_REQUEST['auto_sign_up']) and !$device){
                    throw new Exception("Device is missing");
                }

                $user_id_part = str_pad($user_row_id,10,0,STR_PAD_LEFT);
                $device_part = str_pad($device,10,0,STR_PAD_LEFT);
                $type_option_id= "";
                if ($option){
                    $type_option_id = $common->id_type_option($option);
                    if (!$type_option_id){
                        throw new Exception("Type option undefined");
                    }
                }

                if (strlen($option) == 66){
                    //get parent id of option
                    try{
                        $option = $common->id_info($option,"self");
                    }catch (Exception $exception){
                        throw new Exception($exception->getMessage());
                    }

                }
                elseif($type_option_id){
                    $option = $type_option_id;
                }
                elseif(strlen($option) > 33){
                    throw new Exception("Option is too long.");
                }
                $option_part = str_pad($option,33,0,STR_PAD_LEFT);
                $id = $id_type_digit_part.$serial_part.$user_id_part.$device_part.$option_part;
                $this->generate_id = $id;
            }
            catch (Exception $exception){
                throw new Exception("Id maker failed. The error is ".$exception->getMessage());
            }
        }
        function update(){
            return $assigner = new assign_last_update($this->type,$this->option,$this->user_row_id,$this->device,$this->value,"last_updates","",$this->connection);
        }
    }
    class token_maker{
        public $common;
        public $generate_id;
        public $type;
        public $option;
        public $user_row_id;
        public $device;
        public $value;
        public $last_amount;
        public $connection;
        function __construct($last_amount="",$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            $this->connection = $connection_object;

            $user_cookies = $common->user_cookies_data();
            $user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $type = "token";

            $this->type = $type;
            $this->option = "referrer";
            $this->user_row_id = $user_row_id;
            $this->device = $device;
            // last update info
            try{
                if (!strlen($last_amount)){
                    $last_amount = $common->get_last_amount($type,$this->option,$user_row_id,$device);
                }

                $this->last_amount = $last_amount;
                $next_amount = $last_amount + 1;
                $this->value = $next_amount;
                $id = "ref".$next_amount;
                $this->generate_id = $id;
            }
            catch (Exception $exception){
                throw new Exception("Token maker failed. The error is ".$exception->getMessage());
            }
        }
        function update(){
            return $assigner = new assign_last_update($this->type,$this->option,$this->user_row_id,$this->device,$this->value,"last_updates","",$this->connection);
        }
    }

    class member_id_maker{
        public $common;
        public $generate_id;
        public $type;
        public $option;
        public $user_row_id;
        public $device;
        public $value;
        public $last_amount;
        public $connection;
        function __construct($type,$user_row_id,$device_row_id,$last_amount="",$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            $this->connection = $connection_object;
            if ($type == "system_designer" or isset($_REQUEST['registration'])  or isset($_REQUEST['auto_sign_up']) ){
                if (!$user_row_id){
                    $user_row_id = 0;
                }
                if (!$device_row_id){
                    $device_row_id = 0;
                }
            }
            $this->type = $type;
            $this->option = "member_id";
            $this->user_row_id = $user_row_id;
            $this->device = $device_row_id;
            // last update info
            try{
                if (!strlen($last_amount)){
                    $last_amount = $common->get_last_amount($type,$this->option,$user_row_id,$device_row_id);
                }
                $this->last_amount = $last_amount;
                $next_amount = $last_amount + 1;
                $this->value = $next_amount;
                $prefix = $common->member_id_prefix($type);
                if (!$prefix){
                    throw new Exception("Member id prefix undefined");
                }
                if ($type != "system_designer" and !isset($_REQUEST['registration']) and !isset($_REQUEST['auto_sign_up']) and !$user_row_id){
                    throw new Exception("User row id missing");
                }
                if ($type != "system_designer" and !isset($_REQUEST['registration']) and !isset($_REQUEST['auto_sign_up']) and !$device_row_id){
                    throw new Exception("Device is missing");
                }
                $member_id = $prefix.$user_row_id.$device_row_id.$next_amount;
                $this->generate_id = $member_id;
            }
            catch (Exception $exception){
                throw new Exception("Member Id maker failed. The error is ".$exception->getMessage());
            }

        }
        function update($value=""){
            if ($value){
                $this->value = $value;
            }
            return $assigner = new assign_last_update($this->type,$this->option,$this->user_row_id,$this->device,$this->common->number($this->value),"last_updates","",$this->connection);
        }

    }

    class multiple_document_creator{
        /*$list = array(
                array(
                    "type" => "bill",
                    "type_option" => "distribution_bill",
                    "branch_id" => ""
                ),
                ....
            );*/
        public $status = 0;
        public $errors = array();
        public $messages = array();
        public $new_documents_entries = array();
        public $update_entries_last_updates = array();
        public $new_entries_last_updates = array();
        public $document_ids_for_join = array();
        public $common;
        function __construct($list,$connection_object = null)
        {
            if (!$list){
                $this->errors[] = "List empty for multiple document creator";
            }
            $common = new common($connection_object);
            $this->common = $common;
            $time = $common->custom_time();
            $current_time = $time;
            if (isset($_REQUEST['issue_date'])){
                $just_time = $common->text_date_time("H:i:s",$time);
                $time = $common->text_date_time("Y-m-d H:i:s",$_REQUEST['issue_date']." ".$just_time);
            }
            $user_cookies = $common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            $last_amount_of_types = array();
            $types = array();
            // get unique types make by list
            foreach ($list as $sl => $item) {

                $type = $item['type_option'];
                $index = $common->index_number_in_list($types,$type);
                if (!strlen($index)){
                    $types[] = $type;
                }
            }
            $types[] = "document";
            $types_for_join = array();
            foreach ($types as $type){
                $types_for_join[] = "'".$type."'";
            }
            $join_types = join(",",$types_for_join);
            /// find enlisted types
            $types_sql = "where type in ($join_types) and type_option in ('user_id','member_id') and 
            user_row_id=:user_row_id and device=:device";
            $types_sql_data = array(
                ":user_row_id" => $logged_user_row_id,
                ":device" => $device
            );
            $types_sql_columns = "*";
            $type_list = $common->retriever("last_updates",$types_sql_columns,$types_sql,$types_sql_data,true);

            // make new entries of last updates which is not existence
            $new_entries_last_updates = array();
            foreach ($types as $index => $type){
                $last_amount = 0;
                if ($type == "document"){
                    $filter_keys = array(
                        "type" => $type,
                        "type_option" => "user_id"
                    );
                    $filter = $common->filter_in_array($type_list,$filter_keys,false);
                    if (!$filter){
                        $new_entries_last_updates[] = array(
                            ":type" => "document",
                            ":type_option" => "user_id",
                            ":value" => 0,
                            ":user_row_id" => $logged_user_row_id,
                            ":device" => $device,
                            ":time" => $current_time
                        );
                    }
                    else{
                        $last_amount = $filter['value'];
                    }



                }
                else{
                    $filter_keys = array(
                        "type" => $type,
                        "type_option" => "member_id"
                    );
                    $filter = $common->filter_in_array($type_list,$filter_keys,false);
                    if (!$filter){
                        $new_entries_last_updates[] = array(
                            ":type" => $type,
                            ":type_option" => "member_id",
                            ":value" => 0,
                            ":user_row_id" => $logged_user_row_id,
                            ":device" => $device,
                            ":time" => $current_time
                        );
                    }
                    else{
                        $last_amount = $filter['value'];
                    }
                }
                $last_amount_of_types[$type] = $last_amount;

            }

            $new_documents_entries = array();
            $document_ids_for_join = array();
            foreach ($list as $sl => $item){
                /// make document id
                $type = $item['type'];
                $type_option = $item['type_option'];
                $branch_id = $item['branch_id'];
                $document_entry = array(
                    ":type" => $type,
                    ":type_option" => $type_option,
                    ":branch_id" => $branch_id,
                    ":time" => $time,
                    ":active" => 1,
                    ":authorization_status" => 0,
                    ":payment_status" => "unpaid",
                );

                try{
                    $last_document_amount = $last_amount_of_types['document'];
                    $document_id = $common->document_id_maker($type,$type_option,$last_document_amount,$branch_id);
                    if ($document_id){
                        $document_entry[':document_id'] = $document_id;
                        $document_ids_for_join[] = "'".$document_id."'";
                        $last_amount_of_types['document'] = $last_document_amount + 1;
                    }
                    else{
                        $this->errors[] = "$sl no. document id not generated";
                    }
                    $last_amount_of_types['document'] = $last_document_amount+1;
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
                /// make document member id
                try{
                    $last_member_id_amount = $last_amount_of_types[$type_option];
                    $document_member_id = $common->document_member_id_maker($type,$type_option,$last_member_id_amount,$branch_id);
                    if ($document_member_id){
                        $document_entry[':member_id'] = $document_member_id;
                        $last_amount_of_types[$type_option] = $last_member_id_amount+1;
                    }
                    else{
                        $this->errors[] = "$sl no. document member id not generated";
                    }

                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
                $new_documents_entries[] = $document_entry;

            }
            $update_entries_last_updates = array();
            foreach ($last_amount_of_types as $type => $amount){
                $update_entry = array(
                    ":type" => $type,
                    ":value" => $amount,
                    ":user_row_id" => $logged_user_row_id,
                    ":device" => $device,
                );
                if ($type == "document"){
                    $update_entry[":type_option"] = "user_id";
                }
                else{
                    $update_entry[":type_option"] = "member_id";
                }
                $update_entries_last_updates[] = $update_entry;
            }
            $this->new_documents_entries = $new_documents_entries;
            $this->document_ids_for_join = $document_ids_for_join;
            $this->new_entries_last_updates = $new_entries_last_updates;
            $this->update_entries_last_updates = $update_entries_last_updates;


        }
        function action(){
            $common = $this->common;
            $documents = array();
            if (!$this->errors){
                /// send new entries for last updates
                $new_last_updates_columns = "type,type_option,value,user_row_id,device,time";
                $new_last_updates_values = ":type,:type_option,:value,:user_row_id,:device,:time";
                try{
                    $send_new_last_updates = $common->creator("last_updates",$new_last_updates_columns,$new_last_updates_values,$this->new_entries_last_updates,true);
                    if ($send_new_last_updates){
                        $update_last_updates_sql = "value = :value where type=:type and type_option=:type_option and 
                        user_row_id=:user_row_id and device=:device";
                        try{
                            $update_last_updates = $common->modifier("last_updates",$update_last_updates_sql,$this->update_entries_last_updates,true);
                            if ($update_last_updates){
                                $new_documents_columns = "branch_id,document_id,type,type_option,member_id,time,active,authorization_status,payment_status";
                                $new_documents_values = ":branch_id,:document_id,:type,:type_option,:member_id,:time,:active,:authorization_status,:payment_status";
                                try{
                                    $send_new_documents = $common->creator("documents",$new_documents_columns,$new_documents_values,$this->new_documents_entries,true);
                                    if ($send_new_documents){

                                    }
                                    else{
                                        $this->errors[] = "New document send failed";
                                    }
                                }catch (Exception $exception){
                                    $this->errors[] = $exception->getMessage();
                                }

                            }
                            else{
                                $this->errors[] = "Update failed for last updates";
                            }
                        }catch (Exception $exception){
                            $this->errors[] = "Error for update last updates. ".$exception->getMessage();
                        }
                    }
                    else{
                        $this->errors[] = "New last updates data send failed";
                    }
                }catch (Exception $exception){
                    $this->errors[] = "Error for new last updates entry . ".$exception->getMessage();
                }
            }
            if (!$this->errors){
                $join_document_ids = join(",",$this->document_ids_for_join);
                $documents_sql = "where document_id in ($join_document_ids)";
                $documents_sql_data = array();
                $documents_columns = "*";
                $documents = $common->retriever("documents",$documents_columns,$documents_sql,$documents_sql_data,true);
            }
            return $documents;
        }
    }
    class multiple_branch_vendor{
        /*$list = array("branch_id_1",...);*/
        public $errors = array();
        public $new_last_update_entries = array();
        public $update_last_updates_entries = array();
        public $new_vendors_entries = array();
        public $branch_wise_vendors = array();
        public $common;

        function __construct($list,$connection_object=null)
        {

            $common = new common($connection_object);
            $this->common = $common;
            $time = $common->custom_time();
            $user_cookies = $common->user_cookies_data();
            $logged_user_row_id = $user_cookies['logged_user_row_id'];
            $device = $user_cookies['device'];
            if (!$list){
                $this->errors[] = "List empty for multiple branch vendor";
            }
            $new_last_update_entries = array();
            $update_last_updates_entries = array();
            // last amount assigned vendor user id/member id
            $last_vendor_amount_sql = "where type=:type and type_option in('user_id','member_id') and 
            user_row_id=:user_row_id and device=:device";
            $last_vendor_amount_sql_data = array(
                ":type" => "vendor",
                ":user_row_id" => $logged_user_row_id,
                ":device" => $device
            );
            $last_vendor_amount_columns = "*";
            $last_vendor_amount_data = $common->retriever("last_updates",$last_vendor_amount_columns,$last_vendor_amount_sql,$last_vendor_amount_sql_data,true);
            $last_user_id_amount = 0;
            $last_member_id_amount = 0;
            // check user id last amount is available
            $type_options = array("user_id","member_id");
            foreach ($type_options as $type_option){
                $filter_keys = array(
                    "type_option" => $type_option
                );
                $filter = $common->filter_in_array($last_vendor_amount_data,$filter_keys,false);
                if ($filter){
                    if ($type_option == "user_id"){
                        $last_user_id_amount = $filter['value'];
                    }
                    else{
                        $last_member_id_amount = $filter['value'];
                    }
                }
                else{
                    $new_last_update_entries[] = array(
                        ":type" => "vendor",
                        ":type_option" => $type_option,
                        ":value" => 0,
                        ":user_row_id" => $logged_user_row_id,
                        ":device" => $device,
                        ":time" => $time
                    );
                }
            }
            $branch_id_for_join = array();
            foreach ($list as $branch_id){
                $branch_id_for_join[] = "'".$branch_id."'";
            }
            $join_branch_ids = join(",",$branch_id_for_join);
            $before_branch_vendors_sql = "inner join customer_vendors on customer_vendors.user_id = last_updates.value 
            where last_updates.type=:type and last_updates.type_option in ($join_branch_ids) and 
            customer_vendors.active != :active";
            $before_branch_vendors_sql_data = array(
                ":type" => "branch_vendor",
                ":active" => 2,
            );
            $before_branch_vendors_columns = "last_updates.*,customer_vendors.user_id";
            $before_branch_vendors = $common->retriever("last_updates",$before_branch_vendors_columns,$before_branch_vendors_sql,$before_branch_vendors_sql_data,true);

            $get_branches_info_sql = "where branch_id in($join_branch_ids)";
            $get_branches_info_sql_data = array();
            $get_branches_info = $common->retriever("branches","name,branch_id",$get_branches_info_sql,$get_branches_info_sql_data,true);

            $branch_wise_vendors = array();
            $new_vendors_entries = array();
            $new_account_sources_entries = array();
            foreach ($list as $sl => $branch_id){
                $filter_keys = array(
                    "type_option" => $branch_id
                );
                $filter = $common->filter_in_array($before_branch_vendors,$filter_keys,false);
                if ($filter){
                    $branch_wise_vendors[$branch_id] = $filter['user_id'];
                }
                else{
                    $branch_name = "";
                    $filter_branch_keys = array(
                        "branch_id" => $branch_id
                    );
                    $filter_branch = $common->filter_in_array($get_branches_info,$filter_branch_keys,false);

                    if ($filter_branch){
                        $branch_name = $filter_branch['name'];
                    }
                    else{
                        $this->errors[] = "$sl no. error : branch info not found";
                    }
                    $vendor_entry = array(
                        ":name" => "Default vendor of $branch_name",
                        ":company_name" => "",
                        ":email" => "",
                        ":mobile" => "",
                        ":address_line_1" => "",
                        ":address_line_2" => "",
                        ":area" => "",
                        ":active" => 1,
                        ":time" => $time,
                        ":image" => $common->default_image("profile"),
                        ":nid" => "",
                        ":trade_license" => "",
                        ":balance" => 0,
                    );
                    // user id maker
                    try{
                        $id_maker = new id_maker("vendor",$logged_user_row_id,$device,"",$last_user_id_amount,$common->connection);
                        if ($id_maker->generate_id){
                            $user_id = $id_maker->generate_id;
                            $vendor_entry[':user_id'] = $user_id;
                            $branch_wise_vendors[$branch_id] = $user_id;
                            $last_user_id_amount += 1;
                            /// assign branch default vendor on last updates
                            $new_last_update_entries[] = array(
                                ":type" => "branch_vendor",
                                ":type_option" => $branch_id,
                                ":value" => $user_id,
                                ":user_row_id" => "",
                                ":device" => "",
                                ":time" => $time
                            );

                        }
                        else{
                            $this->errors[] = "User id not generated in $sl no. branch";
                        }
                    }catch (Exception $exception){
                        $this->errors[] = "$sl no. error : ".$exception->getMessage();
                    }
                    // member id maker
                    try{
                        $member_id_maker = new member_id_maker("vendor",$logged_user_row_id,$device,$last_member_id_amount,$common->connection);
                        if ($member_id_maker->generate_id){
                            $vendor_entry[':member_id'] = $member_id_maker->generate_id;
                            $last_member_id_amount += 1;
                        }
                        else{
                            $this->errors[] = "Member id not generated in $sl no. branch";
                        }
                    }catch (Exception $exception){
                        $this->errors[] = "$sl no. error : ".$exception->getMessage();
                    }
                    $new_vendors_entries[] = $vendor_entry;

                }
            }
            /// updates entries for last updates
            foreach ($type_options as $type_option){
                $last_amount = 0;
                if ($type_option == "user_id"){
                    $last_amount = $last_user_id_amount;
                }
                else{
                    $last_amount = $last_member_id_amount;
                }
                $update_last_updates_entries[] = array(
                    ":type" => "vendor",
                    ":type_option" => $type_option,
                    ":user_row_id" => $logged_user_row_id,
                    ":device" => $device,
                    ":value" => $last_amount
                );

            }
            $this->branch_wise_vendors = $branch_wise_vendors;
            $this->new_last_update_entries = $new_last_update_entries;
            $this->update_last_updates_entries = $update_last_updates_entries;
            $this->new_vendors_entries = $new_vendors_entries;

        }
        function action(){
            $common = $this->common;
            $vendors = array();
            if (!$this->errors){
                /// send new entries for last updates
                $new_last_updates_columns = "type,type_option,value,user_row_id,device,time";
                $new_last_updates_values = ":type,:type_option,:value,:user_row_id,:device,:time";
                try{
                    $send_new_last_updates = $common->creator("last_updates",$new_last_updates_columns,$new_last_updates_values,$this->new_last_update_entries,true);
                    if ($send_new_last_updates){
                        $update_last_updates_sql = "value = :value where type=:type and type_option=:type_option and 
                        user_row_id=:user_row_id and device=:device";
                        try{
                            $update_last_updates = $common->modifier("last_updates",$update_last_updates_sql,$this->update_last_updates_entries,true);
                            if ($update_last_updates){
                                // new vendors entry
                                $new_vendors_columns = "user_id,member_id,name,company_name,email,mobile,address_line_1,address_line_2,
                                area,active,time,image,nid,trade_license,balance";
                                $new_vendors_values = ":user_id,:member_id,:name,:company_name,:email,:mobile,:address_line_1,:address_line_2,
                                :area,:active,:time,:image,:nid,:trade_license,:balance";
                                try{
                                    $send_new_vendors = $common->creator("customer_vendors",$new_vendors_columns,$new_vendors_values,$this->new_vendors_entries,true);
                                    if ($send_new_vendors){
                                    }
                                    else{
                                        $this->errors[] = "Error new vendors entries ";
                                    }
                                }catch (Exception $exception){
                                    $this->errors[] = "Error new vendors entry : ".$exception->getMessage();
                                }
                            }
                            else{
                                $this->errors[] = "Update failed for last updates";
                            }
                        }catch (Exception $exception){
                            $this->errors[] = "Error for update last updates. ".$exception->getMessage();
                        }
                    }
                    else{
                        $this->errors[] = "New last updates data send failed";
                    }
                }catch (Exception $exception){
                    $this->errors[] = "Error for new last updates entry . ".$exception->getMessage();
                }

            }
            if (!$this->errors){
                $vendors = $this->branch_wise_vendors;
            }
            return $vendors;
        }
    }
    class multiple_document_accounts_manager{
        /*$list = array(
            array(
                "document_type" => "bill or ...",
                "document_id" => "document long id",
                "branch_id" => "branch id",
                "source" => array(
                    array(
                        "name" => "net_payable_amount or ...",
                        "amount" => "01201 or ...",
                        "source_id" => "receiver id or item id...",
                    )
                    ....
                )
            )

            ....
        );*/
        public $errors = array();
        public $new_entries_accounts = array();
        public $new_entries_accounts_ending_balance = array();
        public $accounts_calculate_update_entries = array();
        public $common;
        public $list;
        public $map_source_model;
        function __construct($list,$document_type="",$connection_object=null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            $this->list = $list;
            if (!$list){
                $this->errors[] = "List empty for multiple document accounts manager";
            }
            else{
                $new_entries_accounts = array();
                $new_entries_accounts_ending_balance = array();
                $accounts_calculate_update_entries = array();
                try{
                    /// arrange map sources
                    $map_source_model = array();
                    foreach ($list as $model){
                        $document_type = $model['document_type'];
                        if (!isset($map_source_model[$document_type])){
                            $map_source_model[$document_type] = array();
                        }
                    }
                    /// get map sources by map source model
                    foreach ($map_source_model as $key => $value){
                        $map_sources = $common->map_source_by_document_type($key);
                        $map_source_model[$key] = $map_sources;
                    }

                    $this->map_source_model = $map_source_model;
                    if ($map_source_model){
                        foreach ($list as $index => $model){
                            $sl = $index+1;
                            $document_type = $model['document_type'];
                            $map_sources = $map_source_model[$document_type];
                            if ($map_sources){
                                try{
                                    $entries = $common->accounts_entries($model,$map_sources);
                                    if ($entries){
                                        $new_entries_accounts = array_merge($new_entries_accounts,$entries);
                                    }
                                    else{
                                        $this->errors[] = "$sl no. accounts entries empty";
                                    }
                                }catch (Exception $exception){
                                    $this->errors[] = "$sl no. :".$exception->getMessage();
                                }

                            }
                            else{
                                $this->errors[] = "$document_type"." map sources not found";
                            }

                        }
                    }
                    else{
                        $this->errors[] = "Map source model empty";
                    }

                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
                $this->new_entries_accounts = $new_entries_accounts;

            }

        }
        function action(){
            $result = false;
            $common = $this->common;
            if (!$this->errors){
                $columns = "branch_id,document_id,source_id,amount,active,time,method,advance_source,account_source,document_source,note,subjective_amount";
                $values = ":branch_id,:document_id,:source_id,:amount,:active,:time,:method,:advance_source,:account_source,:document_source,:note,:subjective_amount";
                try{
                    $send = $common->creator("accounts",$columns,$values,$this->new_entries_accounts,true);
                    if ($send){
                        $result = true;
                    }
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }


                /// accounts ending balance calculation
                try{
                    /// arrange map sources
                    $map_source_model = $this->map_source_model;
                    foreach ($this->list as $index => $model){
                        $sl = $index+1;
                        $document_type = $model['document_type'];
                        $map_sources = $map_source_model[$document_type];
                        if ($map_sources){
                            try{
                                $ending_balance_entries = $common->accounts_ending_balance_entries($model,$map_sources);
                            }catch (Exception $exception){
                                $this->errors[] = "$sl no. :".$exception->getMessage();
                            }

                        }
                        else{
                            $this->errors[] = "$document_type"." map sources not found";
                        }

                    }

                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }

            }
            return $result;
        }
    }
    class multiple_branches_items_manager{
//        $list = array(
//            array(
//                "item_id" => "item_id long...",
//                "branch_id" => "branch_id long...",
//            )
//        );
        public $errors = array();
        public $new_entries = array();
        public $new_branch_item_ids = array();
        public $common;
        function __construct($list,$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            if (!$list){
                $this->errors[] = "List empty for multiple branches items manager ";
            }
            else{
                //// make new branch item id
                $user_cookies = $common->user_cookies_data();
                $user_row_id = $user_cookies['logged_user_row_id'];
                $device = $user_cookies['device'];
                $id_type = "branch_item";
                $option = "user_id";
                $last_amount_of_branch_item_id = $common->get_last_amount($id_type,$option,$user_row_id,$device);

                $item_ids_for_join = array();
                $branch_ids_for_join = array();
                foreach ($list as $item){
                    $item_ids_for_join[] = "'".$item['item_id']."'";
                    $branch_ids_for_join[] = "'".$item['branch_id']."'";
                }
                $item_ids_join = join(",",$item_ids_for_join);
                $branch_ids_join = join(",",$branch_ids_for_join);
                $before_sql = " where item_id in($item_ids_join) and branch_id in ($branch_ids_join) and active != :delete";
                $before_sql_data = array(
                    ":delete" => 2
                );

                $before_sql_columns = "*";
                $before_data = $common->retriever("branch_items",$before_sql_columns,$before_sql,$before_sql_data,true);

                $new_entries = array();
                $time = $common->custom_time();
                $new_branch_item_ids = array();
                foreach ($list as $item){
                    $item_id =$item['item_id'];
                    $branch_id =$item['branch_id'];
                    $filter_keys = array(
                        "item_id" => $item_id,
                        "branch_id" => $branch_id
                    );
                    $filter = $common->filter_in_array($before_data,$filter_keys,false);
                    if (!$filter){
                        try {
                            $id_maker = new id_maker($id_type,$user_row_id,$device,"",$last_amount_of_branch_item_id,$common->connection);
                            $branch_item_id = $id_maker->generate_id;

                            $last_amount_of_branch_item_id += 1;
                            $new_branch_item_ids[] = $branch_item_id;
                            $new_entries[] = array(
                                ":branch_id" => $branch_id,
                                ":item_id" => $item_id,
                                ":branch_item_id" => $branch_item_id,
                                ":stock" => 0,
                                ":active" => 1,
                                ":time" => $time
                            );


                        }catch (Exception $exception){
                            $this->errors[] = $exception->getMessage();
                        }

                    }
                }
                $this->new_entries = $new_entries;
                if ($this->new_entries){
                    $retriever = new retrieve($common->connection);
                    $stock_category_id = $retriever->stock_category_id();
                    if (!$stock_category_id){
                        $this->errors = "Stock accounts category undefined ";
                    }
                    else{
                        $accounts_map_info = $common->session_accounts_map_info();
                        $accounts_category = $accounts_map_info['accounts_category'];
                        if (!$accounts_category){
                            $this->errors = "Accounts category not defined";
                        }
                        $items_info = $common->retriever("items","item_id,name","where item_id in($item_ids_join)",array(),true);
                        $branches = $common->retriever("branches","branch_id,name","where branch_id in($branch_ids_join)",array(),true);

                        $map_source_entries = array();
                        foreach ($new_branch_item_ids as $branch_item_id){
                            $filter_by_new_entry = $common->filter_in_array($new_entries,array(
                                ":branch_item_id" => $branch_item_id
                            ),false);
                            if ($filter_by_new_entry){
                                $item_info = $common->filter_in_array($items_info,array(
                                    "item_id" => $filter_by_new_entry[':item_id']
                                ),false);
                                if ($item_info){
                                    $branch_info = $common->filter_in_array($branches,array(
                                        "branch_id" => $filter_by_new_entry[':branch_id']
                                    ),false);
                                    if (!$branch_info){
                                        $this->errors[] = "Branch info not found";
                                    }
                                    else{
                                        $map_source_entries[] = array(
                                            ":name" => $item_info['name']." ".$branch_info['name'],
                                            ":parent_id" => $stock_category_id,
                                            ":source_icon" => '<i class="material-icons">play_arrow</i>',
                                            ":active" => 1,
                                            ":time" => $time,
                                            ":source_type" => "account",
                                            ":advance_type" => "branch_item",
                                            ":category_id" => $accounts_category,
                                            ":dependency" => $branch_item_id,
                                        );
                                    }
                                    
                                }
                                else{
                                    $this->errors[] = "Item info not found in items";
                                }
                            }
                            else{
                                $this->errors[] = "Item not found in increment entries";
                            }

                        }
                        if ($map_source_entries){
                            $map_source_columns = "name,parent_id,source_icon,active,time,source_type,advance_type,category_id,dependency";
                            $map_source_values = ":name,:parent_id,:source_icon,:active,:time,:source_type,:advance_type,:category_id,:dependency";
                            try {
                                $send_new_map_sources = $common->creator("map_sources",$map_source_columns,$map_source_values,$map_source_entries,true);
                                if (!$send_new_map_sources){
                                    $this->errors[] = "Map source data not send";
                                }
                            }catch (Exception $exception){
                                $this->errors[] = $exception->getMessage();
                            }
                        }
                    }
                }

                if (!$this->errors){
                    try{
                        $update_last_update = $common->change_last_update($id_type,$last_amount_of_branch_item_id,$option,false,$user_row_id,$device);
                        if (!$update_last_update){
                            $this->errors[] = "Last update failed of branch item create counting";
                        }

                    }catch (Exception $exception){
                        $this->errors[] = $exception->getMessage();
                    }
                }
            }
        }
        function action(){
            $common = $this->common;
            $result = false;
            if (!$this->errors){
                if ($this->new_entries){
                    $columns = "item_id,branch_item_id,branch_id,stock,time,active";
                    $values = ":item_id,:branch_item_id,:branch_id,:stock,:time,:active";
                    try{
                        $send_data = $common->creator("branch_items",$columns,$values,$this->new_entries,true);
                        if (!$send_data){
                            $this->errors[] = "New branch items data send failed";
                        }
                        else{
                            $result = true;
                        }
                    }catch (Exception $exception){
                        $this->errors[] = $exception->getMessage();
                    }
                }
                else{
                    $result = true;
                }
            }
            return $result;
        }
    }

    // document base stock creator
    class multiple_branches_document_base_stock_creator
    {
        /*$list = array(
            array(
                "branch_id" => "branch long id...",
                "items" => array(
                    array(
                        "item_id" => "item_id long id...",
                        "quantity" => "number of flat quantity",
                        "rate" => "rate",
                        "document_row_id" => "document row id"
                    )
                )
            )
        );
        */
        public $errors = array();
        public $average_price_assign_list = array();
        public $new_entries = array();
        public $common;
        function __construct($list,$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            if (!$list){
                $this->errors[] = "document base stock creator list empty";
            }
            else{
                $new_entries = array();
                $average_price_assign_list = array();
                $time = $common->custom_time();
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $items = $item['items'];
                    $item_ids = array();
                    foreach ($items as $item_info){
                        $new_entries[] = array(
                            ":stock" => $item_info['quantity'],
                            ":rate" => $item_info['rate'],
                            ":item_id" => $item_info['item_id'],
                            ":branch_id" => $branch_id,
                            ":document_row_id" => $item_info['document_row_id'],
                            ":time" => $time,
                            ":active" => 1,
                        );
                        $item_ids[] = $item_info['item_id'];
                    }
                    $average_price_assign_list[] = array(
                        "branch_id" => $branch_id,
                        "items" => $item_ids
                    );
                }
                $this->new_entries = $new_entries;
                $this->average_price_assign_list = $average_price_assign_list;

            }
        }
        function action(){
            $common = $this->common;
            $result = false;
            if (!$this->errors){
                $document_base_stock_columns = "branch_id,item_id,document_row_id,stock,rate,time,active";
                $document_base_stock_values = ":branch_id,:item_id,:document_row_id,:stock,:rate,:time,:active";
                try{
                    $send_new_data = $common->creator("document_base_stocks",$document_base_stock_columns,$document_base_stock_values,$this->new_entries,true);
                    if ($send_new_data){
                        $average_assign_manager = new multiple_branches_average_price_assign($this->average_price_assign_list,$common->connection);
                        $assign_average = $average_assign_manager->action();
                        if (!$assign_average){
                            $this->errors = $average_assign_manager->errors;
                            $this->errors[] = "Average price assign failed";
                        }
                        else{
                            $result = true;
                        }
                    }
                    else{
                        $this->errors[] = "New document base stock data send failed";
                    }
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
            }
            return $result;
        }
    }

    class multiple_branches_average_price_assign{
    /* $list = array(
        array(
            "branch_id" => "branch long id...",
            "items" => array(item_id,item_id,...)
        )
    );
    */

        public $common;
        public $errors = array();
        public $average_rate_update_entries = array();
        public $connection;

        function __construct($list,$connection_object = null)
        {

            $common = new common($connection_object);
            $this->common = $common;
            if (!$list){
                $this->errors[] = "Empty list for average price";
            }
            else{
                $branches_for_join = array();
                $item_ids_for_join = array();
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $branches_for_join[] = "'".$branch_id."'";
                    $item_ids = $item['items'];
                    foreach ($item_ids as $item_id){
                        $item_ids_for_join[] = "'".$item_id."'";
                    }
                }
                $join_branch_ids = join(",",$branches_for_join);
                $join_item_ids = join(",",$item_ids_for_join);
                $get_sql = " left join items on items.item_id = document_base_stocks.item_id 
                where document_base_stocks.branch_id in($join_branch_ids) and document_base_stocks.item_id in($join_item_ids) and document_base_stocks.stock > :greater_than";
                $get_sql_data = array(
                    ":greater_than" => 0
                );
                $get_columns = "document_base_stocks.*,items.name,items.first_in_first_out,items.average_price_day";
                $get_data = $common->retriever("document_base_stocks",$get_columns,$get_sql,$get_sql_data,true);
                $average_price_updates = array();
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $item_ids = $item['items'];
                    $filter_keys = array(
                        "branch_id" => $branch_id
                    );
                    $filter = $common->filter_in_array($get_data,$filter_keys);
                    foreach ($item_ids as $item_id){
                        $total_item = 0;
                        $total_price = 0;
                        $items_filter_keys = array(
                            "item_id" => $item_id
                        );
                        $items_filter = $common->filter_in_array($filter,$items_filter_keys);

                        if ($items_filter){
                            $first_item_time = $items_filter[0]['time'];
                            $average_price_day = $items_filter[0]['average_price_day'];
                            $maximum_time_for_average = $common->next_time($average_price_day,0,0,"Y-m-d H:i:s",$first_item_time);
//
                            foreach ($items_filter as $index => $item){
//                                $item_time = $item['time'];
//                                if ($item_time <= $maximum_time_for_average){
//                                    $total_item += 1;
//                                    $total_price += $item['rate'];
//                                }

                                // average price using weighed average rule
                                $item_time = $item['time'];
                                $item_stock = $item['stock'];
                                $item_rate = $item['rate'];
                                if ($item_time <= $maximum_time_for_average){
                                    $total_item += $item_stock;
                                    $total_price += $item_rate * $item_stock;
                                }

                            }
                        }

                        $average_rate = 0;
                        if ($common->is_divisional($total_price,$total_item)){
                            $average_rate = $total_price / $total_item;
                            $average_rate = $common->amount($average_rate);
                        }
                        $average_price_updates[] = array(
                            ":branch_id" => $branch_id,
                            ":item_id" => $item_id,
                            ":average_rate" => $average_rate
                        );

                    }


                }
                $this->average_rate_update_entries = $average_price_updates;
            }
        }
        function action(){
            $result = false;
            $common = $this->common;
            if (!$this->errors){
                $update_sql = "average_rate = :average_rate  where branch_id = :branch_id and item_id = :item_id";
                try{
                    $update = $common->modifier("branch_items",$update_sql,$this->average_rate_update_entries,true);
                    if (!$update){
                        $this->errors[] = "Average rate updates failed";
                    }
                    else{
                        $result = true;
                    }
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
            }
            return $result;
        }
        function average_price_data(){
            $result = array();
            foreach ($this->average_rate_update_entries as $item){
                $result[] = array(
                    "branch_id" => $item[':branch_id'],
                    "item_id" => $item[':item_id'],
                    "average_rate" => $item[':average_rate'],
                );
            }
            return $result;
        }

    }

    /// document base stock remover / bill wise stock manager
    class multiple_branches_document_base_stock_update{
        /*$list = array(
            array(`
                "branch_id" => "branch long id...",
                "items" => array(
                    array(
                        "item_id" => "item_id long id...",
                        "quantity" => "number of flat quantity"
                    )
                )
            )
        );
        */

        public $errors = array();
        public $document_base_update_entries = array();
        public $average_price_assign_list = array();
        public $purchase_price_of_items = array();
        public $common;
        function __construct($list,$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            if (!$list){
                $this->errors[] = "List empty for document base stock update";
            }
            else{
                $branch_ids_for_join = array();
                $sub_queries_for_join = array();
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $branch_ids_for_join[] = "'".$branch_id."'";
                    $items = $item['items'];
                    foreach ($items as $index => $item_info){
                        $sub_table_name = "sub_".$index."_table";
                        $quantity = $item_info['quantity'];
                        $item_id = $item_info['item_id'];
                        $sub_queries_for_join[] = " document_base_stocks.id in(SELECT
                          $sub_table_name.id 
                        FROM document_base_stocks as $sub_table_name 
                        WHERE $sub_table_name.item_id = '$item_id' and $sub_table_name.branch_id = '$branch_id' and $sub_table_name.stock > 0 
                        ) ";

                    }
                }
                ///// sum base query if any solution this type query then use them
                /*
                 id in(SELECT
                          O.id
                        FROM document_base_stocks as O
                        WHERE item_id = '$item_id' and branch_id = '$branch_id'
                        HAVING (SELECT
                             sum(stock) FROM document_base_stocks
                           WHERE id <= O.id and branch_id = '$branch_id' and item_id = '$item_id') >= $quantity or (O.stock > 0 and id <= O.id) ";

                 */
                $join_sub_queries = join(" or ", $sub_queries_for_join);
                $get_sql = "where $join_sub_queries";
                $get_sql_columns = "document_base_stocks.*";
                $get_sql_data = array();
                $get_document_base_stocks = $common->retriever("document_base_stocks",$get_sql_columns,$get_sql,$get_sql_data,true);
//                echo $get_sql;
//                echo "<pre>";
//                print_r($get_document_base_stocks);
                $document_base_stock_updates = array();
                $average_price_assign_list = array();
                $purchase_price_of_items = array();
                /// update document base stocks
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $items = $item['items'];
                    $item_ids = array();
                    foreach ($items as $item_index => $item_info){
                        $sl = $item_index + 1;
                        $item_id = $item_info['item_id'];
                        $item_ids[] = $item_id;
                        $quantity = $item_info['quantity'];
                        $filter_keys = array(
                            "item_id" => $item_id,
                            "branch_id" => $branch_id
                        );

                        $filter = $common->filter_in_array($get_document_base_stocks,$filter_keys,true,false,true);
                        foreach ($filter as $index => $item){
                            $stock = $item['stock'];
                            $row_id = $item['id'];
                            $rate = $item['rate'];
                            if ($quantity){
                                $available_quantity = 0;
                                if ($stock >= $quantity){
                                    $stock = $stock - $quantity;
                                    $available_quantity = $quantity;
                                    $quantity = 0;
                                    $get_document_base_stocks[$index]['stock'] = $stock;


                                }
                                else{
                                    $quantity = $quantity - $stock;
                                    $available_quantity = $stock;
                                    $stock = 0;
                                    /// delete this stock data from list
                                    array_splice($get_document_base_stocks,$index,1);
                                }
                                $document_base_stock_updates[] = array(
                                    ":id" => $row_id,
                                    ":stock" => $stock
                                );

                                $purchase_price_of_items[] = array(
                                    "purchase_rate" => $rate,
                                    "flat_quantity" => $available_quantity,
                                    "item_id" => $item_id,
                                    "branch_id" => $branch_id,
                                );

                            }

                        }
                        if ($quantity){
//                            $this->errors[] = "Not enough quantity in document base stock";

                        }
                    }
                    $average_price_assign_list[] = array(
                        "branch_id" => $branch_id,
                        "items" => $item_ids
                    );
                }

                $this->average_price_assign_list = $average_price_assign_list;
                $this->document_base_update_entries = $document_base_stock_updates;
                $this->purchase_price_of_items = $purchase_price_of_items;

            }
        }

        function action(){
            $common = $this->common;
            $result = false;
            if (!$this->errors){
                $update_document_base_stocks_sql = "stock = :stock where id=:id";
                try{
                    $update = $common->modifier("document_base_stocks",$update_document_base_stocks_sql,$this->document_base_update_entries,true);
                    if (!$update){
                        $this->errors[] = "Document base stock updates failed";
                    }
                    else{
                        $average_assign_manager = new multiple_branches_average_price_assign($this->average_price_assign_list,$common->connection);
                        $assign_average = $average_assign_manager->action();
                        if (!$assign_average){
                            $this->errors = $average_assign_manager->errors;
                            $this->errors[] = "Average price assign failed";
                        }
                        else{
                            $result = true;
                        }
                    }
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
            }
            return $result;
        }
    }

    /// for bill delete or return / remove stock document wise
    class document_base_stocks_updates{
        /*$list = array(
            array(
                "branch_id" => "branch id long ...",
                "items" => array(
                    array(
                        "item_id" => "item long id ...",
                        "document_row_id" => "document row id long ...",
                        "quantity" => "number of flat quantity...",
                    )
                )
            )
        );
        */
        public $errors = array();
        public $update_entries = array();
        public $average_price_assign_list = array();
        public $common;
        function __construct($list,$connection_object = null)
        {
            $common = new common($connection_object);
            $this->common = $common;
            if (!$list){
                $this->errors[] = "Document base update entries list empty";
            }
            else{
                $document_base_update_entries = array();
                $average_price_assign_list = array();
                foreach ($list as $item){
                    $branch_id = $item['branch_id'];
                    $items = $item['items'];
                    $item_ids = array();
                    foreach ($items as $item_info){
                        $document_base_update_entries[] = array(
                            ":item_id" => $item_info['item_id'],
                            ":document_row_id" => $item_info['document_row_id'],
                            ":update_quantity" => $item_info['quantity'],
                            ":branch_id" => $branch_id
                        );

                        $item_ids[] = $item_info['item_id'];
                    }
                    $average_price_assign_list[] = array(
                        "branch_id" => $branch_id,
                        "items" => $item_ids
                    );

                }
                $this->update_entries = $document_base_update_entries;
                $this->average_price_assign_list = $average_price_assign_list;
            }
        }

        function action(){
            $common = $this->common;
            $result = false;
            if (!$this->errors){
                /// update document base quantities for this root document
                $update_document_base_quantities_sql = "stock = stock - :update_quantity where 
                document_row_id = :document_row_id and item_id = :item_id and branch_id = :branch_id";
                try{
                    $update_document_base_quantities = $common->modifier("document_base_stocks",$update_document_base_quantities_sql,$this->update_entries,true);
                    if (!$update_document_base_quantities){
                        $this->errors[] = "Update document base quantities failed";
                    }
                    else{
                        $average_assign_manager = new multiple_branches_average_price_assign($this->average_price_assign_list,$common->connection);
                        $assign_average = $average_assign_manager->action();
                        if (!$assign_average){
                            $this->errors = $average_assign_manager->errors;
                            $this->errors[] = "Average price assign failed";
                        }
                        else{
                            $result = true;
                        }
                    }
                }catch (Exception $exception){
                    $this->errors[] = $exception->getMessage();
                }
            }

            return $result;
        }

    }

    class multiple_auto_payment{
    /*$list = array(
        array(
            "amount" => "document net payable amount..",
            "receiver_id" => "customer vendor long id..",
            "document_row_id" => "document row id..",
            "document_sub_type" => "document sub type / type option",
            "document_type" => "document type..",
        )
    );
    */
    public $errors = array();
    public $new_payment_document_row_ids = array();
    public $common;
    function __construct($list,$connection_object = null)
    {
        $common = new common($connection_object);
        $this->common = $common;
        if (!$list){
            $this->errors[] = "Document base update entries list empty";
        }
        else{
            $retriever = new retrieve($common->connection);
            $self_payment_bank_cash = $retriever->self_payment_bank_cash();
            if($self_payment_bank_cash){
                $bank_id = $self_payment_bank_cash['bank_id'];
                $bank_type = $self_payment_bank_cash['type'];
                $payment_mode = "self";
                $transaction_method = "cash_equivalent";
                $payment_account_id = $self_payment_bank_cash['account_id'];
                $logged_user_id = $common->logged_user_id();
                $time = $common->custom_time();
                $receiver_ids = array();
                foreach ($list as $model_index => $model){
                    $model_sl = $model_index + 1;
                    if ($model){
                        $receiver_ids[] = $model['receiver_id'];

                    }
                    else{
                        $this->errors[] = $model_sl." model empty";
                    }
                }
                if (!$this->errors){
                    // get receivers which is able to auto payment
                    $receiver_ids_join = $common->sql_in_maker($receiver_ids);
                    $receiver_data_sql = "where user_id in($receiver_ids_join) and balance > :balance";
                    $receiver_columns = "*";
                    $receiver_sql_data = array(
                        ":balance" => 0
                    );
                    $receiver_data = $common->retriever("customer_vendors",$receiver_columns,$receiver_data_sql,$receiver_sql_data,true);
                    $payment_request_new_entries = array();
                    /// filter from root list by above receiver data
                    $document_row_ids = array();
                    foreach ($receiver_data as $user){
                        $receiver_id = $user['user_id'];
                        $balance = $user['balance'];
                        $filter_keys = array(
                            "receiver_id" => $receiver_id
                        );
                        $filter = $common->filter_in_array($list,$filter_keys);
                        foreach ($filter as $model){
                            $amount = $model['amount'];
                            $document_row_id = $model['document_row_id'];
                            if ($balance){
                                $document_row_ids[] = $document_row_id;
                                if ($balance >= $amount){
                                    $balance -= $amount;
                                    $payment_request_new_entries[] = array(
                                        ":user_id" => $logged_user_id,
                                        ":document_row_id" => $document_row_id,
                                        ":bank_id" => $bank_id,
                                        ":amount" => $amount,
                                        ":check_date" => "0000-00-00",
                                        ":transaction_number" => "",
                                        ":note" => "",
                                        ":active" => 1,
                                        ":time" => $time,
                                        ":payment_mode" => $payment_mode,
                                        ":to_bank_id" => "",
                                        ":reconciliation_payment" => 0
                                    );
                                }
                                else{
                                    $payment_request_new_entries[] = array(
                                        ":user_id" => $logged_user_id,
                                        ":document_row_id" => $document_row_id,
                                        ":bank_id" => $bank_id,
                                        ":amount" => $balance,
                                        ":check_date" => "0000-00-00",
                                        ":transaction_number" => "",
                                        ":note" => "",
                                        ":active" => 1,
                                        ":time" => $time,
                                        ":payment_mode" => $payment_mode,
                                        ":to_bank_id" => "",
                                        ":reconciliation_payment" => 0
                                    );
                                    $balance = 0;
                                }
                            }


                        }


                    }
                    if ($payment_request_new_entries){
                        $payment_request_columns = "user_id,document_row_id,bank_id,amount,check_date,transaction_number,note,active,time,payment_mode,to_bank_id,reconciliation_payment";
                        $payment_request_values = ":user_id,:document_row_id,:bank_id,:amount,:check_date,:transaction_number,:note,:active,:time,:payment_mode,:to_bank_id,:reconciliation_payment";
                        try{
                            $send = $common->creator("payment_requests",$payment_request_columns,$payment_request_values,$payment_request_new_entries,true);
                            if (!$send){
                                $this->errors[] = "Payment request data send failed";
                            }
                            else{
                                $join_document_row_ids = $common->sql_in_maker($document_row_ids);
                                $request_data_sql = "left join documents on documents.id = payment_requests.document_row_id   
                                left join invoice_bills on invoice_bills.document_row_id = documents.id 
                                left join invoice_bill_returns on invoice_bill_returns.document_row_id = documents.id 
                                left join invoice_bills as root_document on invoice_bill_returns.document_row_id_of = root_document.document_row_id  
                                left join distribute_bills on distribute_bills.document_row_id = documents.id 
                                left join receipts on receipts.document_row_id = documents.id 
                                left join services on services.document_row_id = documents.id 
                                left join transfer_bills on transfer_bills.document_row_id = documents.id 
                                where payment_requests.document_row_id in($join_document_row_ids)";
                                $request_sql_data = array();
                                $request_data_columns = "payment_requests.*,documents.*,payment_requests.id,
                                documents.type,documents.type_option,
                                case 
                                    when invoice_bills.id is not null then invoice_bills.receiver_id 
                                    when distribute_bills.id is not null then distribute_bills.receiver_id 
                                    when root_document.id is not null then root_document.receiver_id 
                                    when services.id is not null then services.receiver_id 
                                    when transfer_bills.id is not null then transfer_bills.receiver_id 
                                    else ''
                                end as receiver_id
                                ";
                                $request_data = $common->retriever("payment_requests",$request_data_columns,$request_data_sql,$request_sql_data,true);
                                if (!$request_data){
                                    $this->errors[] = "Payment request data not found";
                                }
                                else{
                                    $document_params = array(
                                        array(
                                            "type" => "invoice",
                                            "type_option" => "cash_sale",
                                            "payment_type" => "cash_memo",
                                            "table_name" => "invoice_bills",
                                            "account_model_key" => "collection"
                                        ),
                                        array(
                                            "type" => "bill",
                                            "type_option" => "cash_bill",
                                            "payment_type" => "bill_memo",
                                            "table_name" => "invoice_bills",
                                            "account_model_key" => "payment"
                                        ),
                                        array(
                                            "type" => "invoice",
                                            "type_option" => "sale_return",
                                            "payment_type" => "return_cash_memo",
                                            "table_name" => "invoice_bill_returns",
                                            "account_model_key" => "return_payment"
                                        ),
                                        array(
                                            "type" => "bill",
                                            "type_option" => "bill_return",
                                            "payment_type" => "return_bill_memo",
                                            "table_name" => "invoice_bill_returns",
                                            "account_model_key" => "return_collection"
                                        ),
                                        array(
                                            "type" => "bill",
                                            "type_option" => "distributed_bill",
                                            "payment_type" => "distributed_bill_memo",
                                            "table_name" => "distribute_bills",
                                            "account_model_key" => "distributed_bill_payment"
                                        ),
                                        array(
                                            "type" => "bill",
                                            "type_option" => "transferred_bill",
                                            "payment_type" => "transferred_bill_memo",
                                            "table_name" => "transfer_bills",
                                            "account_model_key" => "transferred_bill_payment"
                                        ),
                                        array(
                                            "type" => "receipt",
                                            "type_option" => "",
                                            "payment_type" => "receipt_memo",
                                            "table_name" => "receipts"
                                        ),
                                        array(
                                            "type" => "receipt",
                                            "type_option" => "payment",
                                            "payment_type" => "receipt_memo",
                                            "table_name" => "receipts",
                                            "account_model_key" => "payment"
                                        ),
                                        array(
                                            "type" => "receipt",
                                            "type_option" => "collection",
                                            "payment_type" => "receipt_memo",
                                            "table_name" => "receipts",
                                            "account_model_key" => "collection"
                                        ),

                                        array(
                                            "type" => "service",
                                            "type_option" => "",
                                            "payment_type" => "service_memo",
                                            "table_name" => "services"
                                        ),

                                        array(
                                            "type" => "service",
                                            "type_option" => "one_time_service",
                                            "payment_type" => "service_memo",
                                            "table_name" => "services",
                                            "account_model_key" => "collection"
                                        ),



                                    );

                                    $new_payments_entries = array();
                                    $total_paid_update_entries = array();
                                    // generate some document ids
                                    $list_of_multiple_document_creator = array();

                                    foreach ($request_data as $request){
                                        $document_row_id = $request['document_row_id'];
                                        $amount = $request['amount'];
                                        $document_type = $request['type'];
                                        $document_type_option = $request['type_option'];
                                        $branch_id = $request['branch_id'];
                                        $param_filter_keys = array(
                                            "type" => $document_type,
                                            "type_option" => $document_type_option
                                        );
                                        if ($document_type == "receipt" or $document_type == "service"){
                                            $param_filter_keys["type_option"] = "";
                                        }

                                        $param_info = $common->filter_in_array($document_params,$param_filter_keys,false);
                                        if ($param_info){
                                            $list_of_multiple_document_creator[] = array(
                                                "type" => $document_type,
                                                "type_option" => $param_info['payment_type'],
                                                "branch_id" => $branch_id
                                            );
                                            $new_payments_entries[] = array(
                                                ":user_id" => $logged_user_id,
                                                ":document_row_id" => "",
                                                ":request_row_id" => $request['id'],
                                                ":active" => 1,
                                                ":time" => $time,

                                            );
                                            $table_name = $param_info['table_name'];
                                            $total_paid_update_entries[] = array(
                                                ":update_amount" => $amount,
                                                ":document_row_id" => $document_row_id,
                                                "table_name" => $table_name
                                            );

                                        }
                                        else{
                                            $this->errors[] = $document_type.' '.$document_type_option." undefined";
                                        }

                                    }
                                    // create multiple document for payment memo document record
                                    if ($list_of_multiple_document_creator){
                                        $multiple_document_creator = new multiple_document_creator($list_of_multiple_document_creator,$common->connection);
                                        $multiple_documents = $multiple_document_creator->action();
                                        if (!$multiple_documents){
                                            $this->errors = $multiple_document_creator->errors;
                                            $this->errors[] = "Multiple document data not save";
                                        }
                                        else{
                                            $list_of_account_model = array();
                                            // distribute new documents info into new payments record
                                            foreach ($multiple_documents as $document_index => $document){
                                                $new_payments_entries[$document_index][':document_row_id'] = $document['id'];
                                                $this->new_payment_document_row_ids[] = $document['id'];
                                                /// for accounts/account information update
                                                $request_type = $request_data[$document_index]['type'];
                                                $request_type_option = $request_data[$document_index]['type_option'];
                                                $document_param_filter_keys = array(
                                                    "type" => $request_type,
                                                    "type_option" => $request_type_option
                                                );

                                                $filter_document_param = $common->filter_in_array($document_params,$document_param_filter_keys,false);
                                                if (!$filter_document_param){
                                                    $this->errors[] = "Document ($request_type) param ($request_type_option) not found for accounts manager";
                                                }
                                                else{
                                                    $account_model_key = $filter_document_param['account_model_key'];
                                                    $root_document_id = $request_data[$document_index]['document_id'];
                                                    $document_branch_id = $request_data[$document_index]['branch_id'];
                                                    $amount = $request_data[$document_index]['amount'];
                                                    $receiver_id = $request_data[$document_index]['receiver_id'];
                                                    if (!$receiver_id){
                                                        $receiver_id = $common->document_source_option_name($request_type,$request_type_option);
                                                    }
                                                    $list_of_account_model[] = array(
                                                        "document_type" => $request_type,
                                                        "document_id" => $root_document_id,
                                                        "branch_id" => $document_branch_id,
                                                        "source" => array(
                                                            array(
                                                                "name" => $account_model_key,
                                                                "amount" => $amount,
                                                                "source_id" => $receiver_id,
                                                                "method" => $transaction_method,
                                                                "advance_source" => $bank_id,
                                                                "account_id" => $payment_account_id,
                                                            )
                                                        )
                                                    );
                                                }
                                            }
                                            // save new payments data
                                            try{
                                                $payment_columns = "user_id,document_row_id,request_row_id,active,time";
                                                $payment_values = ":user_id,:document_row_id,:request_row_id,:active,:time";
                                                $send_payments = $common->creator("payments",$payment_columns,$payment_values,$new_payments_entries,true);
                                                if (!$send_payments){
                                                    $this->errors[] = "New payment data send failed";
                                                }
                                                else{
                                                    /// update total paid amount
                                                    try{
                                                        $total_paid_sql = "total_paid_amount = total_paid_amount + :update_amount where document_row_id = :document_row_id";
                                                        $update_total_paid = $common->modifier("",$total_paid_sql,$total_paid_update_entries,true);
                                                        if (!$update_total_paid){
                                                            $this->errors[] = "Update total amount failed";
                                                        }
                                                        else{
                                                            /// payment modes and payment status assign
                                                            $payment_mode_sql = "left join payment_requests on payment_requests.id = payments.request_row_id 
                                                        where payment_requests.document_row_id in($join_document_row_ids) group by payment_requests.payment_mode";
                                                            $payment_mode_sql_data = array();
                                                            $payment_mode_columns = "payment_requests.payment_mode,payment_requests.document_row_id";
                                                            $payment_modes_data = $common->retriever("payments",$payment_mode_columns,$payment_mode_sql,$payment_mode_sql_data,true);
                                                            if (!$payment_modes_data){
                                                                $this->errors[] = "Payment modes query data not found";

                                                            }
                                                            else{
                                                                $documents_data_sql = "left join invoice_bills on invoice_bills.document_row_id = documents.id 
                                                            left join distribute_bills on distribute_bills.document_row_id = documents.id 
                                                            left join invoice_bill_returns on invoice_bill_returns.document_row_id = documents.id 
                                                            left join receipts on receipts.document_row_id = documents.id 
                                                            left join services on services.document_row_id = documents.id 
                                                            left join transfer_bills on transfer_bills.document_row_id = documents.id 
                                                            where documents.id in($join_document_row_ids)";
                                                                $documents_sql_data = array();
                                                                $documents_columns = "
                                                            case 
                                                                when invoice_bills.id is not null then invoice_bills.net_payable_amount 
                                                                when distribute_bills.id is not null then distribute_bills.net_payable_amount 
                                                                when invoice_bill_returns.id is not null then invoice_bill_returns.net_payable_amount 
                                                                when receipts.id is not null then receipts.net_payable_amount 
                                                                when services.id is not null then services.net_payable_amount 
                                                                when transfer_bills.id is not null then transfer_bills.net_payable_amount 
                                                                else 0
                                                            end as net_payable_amount,
                                                            case 
                                                                when invoice_bills.id is not null then invoice_bills.total_paid_amount 
                                                                when distribute_bills.id is not null then distribute_bills.total_paid_amount 
                                                                when invoice_bill_returns.id is not null then invoice_bill_returns.total_paid_amount 
                                                                when receipts.id is not null then receipts.total_paid_amount 
                                                                when services.id is not null then services.total_paid_amount 
                                                                when transfer_bills.id is not null then transfer_bills.total_paid_amount 
                                                                else 0
                                                            end as total_paid_amount,
                                                            case 
                                                                when invoice_bills.id is not null then invoice_bills.total_return_amount 
                                                                else 0
                                                            end as total_return_amount,
                                                            case 
                                                                when invoice_bill_returns.id is not null then invoice_bill_returns.total_policy_reduce 
                                                                else 0
                                                            end as total_policy_reduce,
                                                            case 
                                                                when invoice_bill_returns.id is not null then invoice_bill_returns.paid_amount_of_root 
                                                                else 0
                                                            end as paid_amount_of_root,
                                                            documents.id as document_row_id,
                                                            documents.type,
                                                            documents.type_option,
                                                            documents.branch_id
                                                            
                                                            ";

                                                                $documents = $common->retriever("documents",$documents_columns,$documents_data_sql,$documents_sql_data,true);

                                                                if (!$documents){
                                                                    $this->errors[] = "Documents data not found";
                                                                }
                                                                else{
                                                                    $documents_updates_entries = array();
                                                                    $documents_data_updates_entries = array();// for unknown type, which is any table name. like invoice_bill,receipts,services

                                                                    foreach ($document_row_ids as $document_row_id){
                                                                        $filter_keys = array(
                                                                            "document_row_id" => $document_row_id
                                                                        );
                                                                        $payment_mode_data = $common->filter_in_array($payment_modes_data,$filter_keys);
                                                                        if (!$payment_mode_data){
                                                                            $this->errors[] = "Payment mode filter data not found";
                                                                        }
                                                                        $payment_mode = "";
                                                                        try{
                                                                            $payment_mode = $common->payment_modes($document_row_id,"",$payment_mode_data);
                                                                            if (!$payment_mode){
                                                                                $this->errors[] = "Payment mode not found";
                                                                            }
                                                                        }catch (Exception $exception){
                                                                            $this->errors[] = $exception->getMessage();
                                                                        }
                                                                        $payment_status = "";
                                                                        $document_filter_data = $common->filter_in_array($documents,$filter_keys,false);
                                                                        if (!$document_filter_data){
                                                                            $this->errors[] = "Document filter data not found";
                                                                        }
                                                                        else{
                                                                            try{
                                                                                $payment_status = $common->assign_payment_status($document_row_id,$document_filter_data,true);
                                                                                if (!$payment_status){
                                                                                    $this->errors[] = "Payment status undefined";
                                                                                }
                                                                            }catch (Exception $exception){
                                                                                $this->errors[] = $exception->getMessage();
                                                                            }

                                                                            $document_type = $document_filter_data['type'];
                                                                            $document_type_option = $document_filter_data['type_option'];
                                                                            $branch_id = $document_filter_data['branch_id'];
                                                                            $param_filter_keys = array(
                                                                                "type" => $document_type,
                                                                                "type_option" => $document_type_option
                                                                            );
                                                                            if ($document_type == "receipt" or $document_type == "service"){
                                                                                $param_filter_keys["type_option"] = "";
                                                                            }

                                                                            $param_info = $common->filter_in_array($document_params,$param_filter_keys,false);
                                                                            if ($param_info){
                                                                                $table_name = $param_info['table_name'];
                                                                                $documents_data_updates_entries[] = array(
                                                                                    "table_name" => $table_name,
                                                                                    ":payment_modes" => $payment_mode,
                                                                                    ":document_row_id" => $document_row_id
                                                                                );
                                                                            }
                                                                            else{
                                                                                $this->errors[] = "Document param not found";
                                                                            }


                                                                        }

                                                                        $documents_updates_entries[] = array(
                                                                            ":id" => $document_row_id,
                                                                            ":payment_status" => $payment_status
                                                                        );

                                                                    }
                                                                    if ($documents_updates_entries){
                                                                        // update payment status
                                                                        try{
                                                                            $payment_status_sql = "payment_status = :payment_status where id = :id";
                                                                            $update_payment_status = $common->modifier("documents",$payment_status_sql,$documents_updates_entries,true);
                                                                            if (!$update_payment_status){
                                                                                $this->errors[] = "Payment status update failed";
                                                                            }
                                                                            else{
                                                                                if ($documents_data_updates_entries){
                                                                                    // update payment modes
                                                                                    try{
                                                                                        $update_payment_mode_sql = "payment_modes = :payment_modes where document_row_id = :document_row_id ";
                                                                                        $update_payment_mode = $common->modifier("",$update_payment_mode_sql,$documents_data_updates_entries,true);
                                                                                        if (!$update_payment_mode){
                                                                                            $this->errors[] = "payment modes update failed";
                                                                                        }
                                                                                    }catch (Exception $exception){
                                                                                        $this->errors[] = $exception->getMessage();
                                                                                    }
                                                                                }
                                                                            }
                                                                        }catch (Exception $exception){
                                                                            $this->errors[] = $exception->getMessage();
                                                                        }
                                                                    }
                                                                }

                                                            }


                                                        }
                                                    }catch (Exception $exception){
                                                        $this->errors[] = $exception->getMessage();
                                                    }
                                                }
                                            }catch (Exception $exception){
                                                $this->errors[] = $exception->getMessage();
                                            }
                                            // save accounts data
                                            if ($list_of_account_model){
                                                $accounts_manager = new multiple_document_accounts_manager($list_of_account_model,"",$common->connection);
                                                $save = $accounts_manager->action();
                                                if (!$save){
                                                    $this->errors = $accounts_manager->errors;
                                                    $this->errors[] = "Accounts data save failed";
                                                }
                                            }

                                        }
                                    }

                                }
                            }
                        }catch (Exception $exception){
                            $this->errors[] = $exception->getMessage();
                        }
                    }

                }
            }
            else{
                $this->errors[] = "Self payment bank cash not assigned";
            }

        }
    }

    function action(){
        $common = $this->common;
        $result = false;
        if (!$this->errors){
            $result = true;
        }
        return $result;
    }

}


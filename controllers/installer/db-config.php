<?php
global $db_host,$db_name,$db_user_name,$db_password;
$db_host = "localhost";
$db_name = "cccccccccccc";
$db_user_name = "root";
$db_password = "";

class db{
    protected $db_host = "localhost";
    protected $db_name = "admin_courier";
    protected $db_user_name = "admin_courier";
    protected $db_password = "rCxn7XtTb9";

    public function __construct()
    {
        if (file_exists(PROJECT_ROOT.'.env')){
            $arr = M1\Env\Parser::parse(file_get_contents(PROJECT_ROOT.'.env'));
            if(isset($arr['DB_NAME'])){
                $this->db_host = $arr['DB_HOST'] ?? '';
                $this->db_name = $arr['DB_NAME'] ?? '';
                $this->db_user_name = $arr['DB_USER_NAME'] ?? '';
                $this->db_password = $arr['DB_USER_PASSWORD'] ?? '';
            }
        }

    }
}

class online_test_db{
    public $db_host = "localhost";
    public $db_name = "dddddddddddddd";
    public $db_user_name = "ddddddddddddddddddddddd";
    public $db_password = "g9Zy4zgaIE";
}


class local_db{
    public $db_host = "localhost";
    public $db_name = "courier";
//	    public $db_name = "online_emterp";
    public $db_user_name = "root";
    public $db_password = "";
}

class latest_db_for_schema_update{
    public $db_host = "localhost";
    public $db_name = "admin_courier_scm_updater";
    public $db_user_name = "admin_cour_sc_up";
    public $db_password = "BwxP5A5nnx";
}

class local_latest_db_for_schema_update{
    public $db_host = "localhost";
    public $db_name = "fffffffffffffffff";
    public $db_user_name = "root";
    public $db_password = "";
}


class format_db{
    public $db_host = "localhost";
    public $db_name = "fffffffffffff";
    public $db_user_name = "admin_d_fmt_uper";
    public $db_password = "D9x3Ox99HL";
}
class local_format_db{
    public $db_host = "localhost";
    public $db_name = "ssssssssss";
    public $db_user_name = "root";
    public $db_password = "";
}

?>
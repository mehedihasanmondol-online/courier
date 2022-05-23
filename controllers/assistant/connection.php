<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 7/6/2021
 * Time: 3:56 PM
 */

class Connection extends db
{
    protected $host_of_db;
    protected $name_of_db;
    protected $name_of_db_user;
    protected $password_of_user;
    protected $db_engine = "mysql";
    public $connection;

    function __construct($connection=null)
    {
        parent::__construct();

        // প্রথমেই অনলাইনএর  কানেকশনটা সেট করা হয়েছে।
        $this->host_of_db = $this->db_host;
        $this->name_of_db = $this->db_name;
        $this->name_of_db_user = $this->db_user_name;
        $this->password_of_user = $this->db_password;
        // যদি অফলাইন কানেকশন হয় তাহলে লোকাল ডেভেলপমেন্টের ডাটাবেস কানেকশন সেট করা হয়েছে।
        $server = new Server();
        if ($server->is_localhost()){
            $local_db_info = new local_db();
            $this->host_of_db = $local_db_info->db_host;
            $this->name_of_db = $local_db_info->db_name;
            $this->name_of_db_user = $local_db_info->db_user_name;
            $this->password_of_user = $local_db_info->db_password;
        }

        if (!$connection){
            try {
                $pdo = new PDO("mysql:host=$this->host_of_db;dbname=$this->name_of_db", $this->name_of_db_user, $this->password_of_user);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->connection = $pdo;

            } catch (PDOException $e) {
//                die("connection off");
            }
        }



    }
    function db_info(){
        $info = array(
            "db_host" => $this->host_of_db,
            "db_name" => $this->name_of_db,
            "db_user_name" => $this->name_of_db_user,
            "db_password" => $this->password_of_user

        );
        return $info;
    }
}
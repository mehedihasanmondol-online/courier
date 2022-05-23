<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/28/2021
 * Time: 11:00 AM
 */

use Ifsnop\Mysqldump as IMysqldump;

class ExportAccountsRequirement extends Connection
{
    public function __construct()
    {
        parent::__construct();
        (new FileAction())->folder_maker('initializer/chart-of-accounts');
    }



    public function export(){
        $debugger = new Debugger();
        try {
            $db_engine = "mysql";
            $dump = new IMysqldump\Mysqldump("$db_engine:host=$this->host_of_db;dbname=$this->name_of_db", $this->name_of_db_user, $this->password_of_user,array(
                'include-tables' => (new AccountsRequirement())->included_tables
            ));

            $backup_url = PROJECT_ROOT.'initializer/chart-of-accounts/accounts-requirement.sql';

            if (!(new FileAction())->file_deleter($backup_url)){
                $debugger->add_error("Before file not deleted");
            }

            $dump->start($backup_url);


        } catch (Exception $e) {
            $debugger->add_error( 'Backup generate failed with message: ' . $e->getMessage());
        }

        if (!$debugger->issue_found()){
            $debugger->add_message('Accounts requirement backup done');
            $debugger->status = 1;

        }
        return $debugger;
    }

}
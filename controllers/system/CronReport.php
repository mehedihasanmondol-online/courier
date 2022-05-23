<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/9/2021
 * Time: 1:28 PM
 */

class CronReport
{
    public $model;
    public $assistant;

    use \System\CronReport\Model\CronReportTrait;

    public $cron_types = array(

    );

    public function __construct($connection = null)
    {

        $this->model = new System\CronReport\Model\CronReport();
        $this->assistant = new CommonAssistant($connection);
        $server_domain = $this->assistant->client->main_domain();

        $this->cron_types = array(
            array(
                "name" => 'Ending balance',
                "label" => 'ending_balance_update',
                "icon" => "<i class='material-icons'>account_balance</i>",
                "command" => 'php /home/admin/web/'.$server_domain.'/public_html/controllers/cron/ending-balance-updater.php',
                "time" => array(
                    "day" => "*",
                    "hour" => 1,
                    "minute" => 1
                )

            ),
            array(
                "name" => 'Overdue reminder',
                "label" => 'invoice_overdue_reminder',
                "icon" => "<i class='material-icons'>account_balance</i>",
                "command" => 'php /home/admin/web/'.$server_domain.'/public_html/controllers/cron/due-notification.php',
                "time" => array(
                    "day" => "*",
                    "hour" => 1,
                    "minute" => 1
                )

            ),
            array(
                "name" => 'Cron test',
                "label" => 'test',
                "icon" => "<i class='material-icons'>account_balance</i>",
                "command" => 'php /home/admin/web/'.$server_domain.'/public_html/controllers/cron/test.php',
                "time" => array(
                    "day" => "*",
                    "hour" => "*",
                    "minute" => "*/5"
                )

            ),


        );
        //// convert hour to server timezone if hour and minute available
        foreach ($this->cron_types as $index => $cron_type){
            if ($cron_type['time']['hour'] !== '*' and $cron_type['time']['minute'] !== '*'){
                $cron_time = date("Y-m-d ").str_pad($cron_type['time']['hour'],2,0,STR_PAD_LEFT).":".str_pad($cron_type['time']['minute'],2,0,STR_PAD_LEFT).":00";
                $server_time = $this->assistant->time->time_convert_by_zone($cron_time);
                $this->cron_types[$index]['time']['hour'] = $this->assistant->time->text_date_time("G",$server_time);

            }
        }

    }
    public function create(){
        $result = $this->assistant->crud->creator("cron_reports",$this->assistant->crud->prepare_insert_data($this->model,$this));
        $this->id = $this->assistant->crud->last_insert_id();
        return $result;
    }

    public function update_cron($cron_type,$status){
        $array_instance = new ArrayAction();
        $cron_manager = new CronManager();
        $cron_info = $array_instance->query_in_array($this->cron_types,array(
            "label" => $cron_type
        ));

        if ($cron_info and (new Server())->is_online_host()){
            $cron_list = $cron_manager->cron_list();
            if ($array_instance->query_in_array($cron_list,array("CMD" => $cron_info['command']))){
                $cron_manager->cron_delete($cron_info['command']);
            }

            if ($status){
                $cron_manager->cron_add($cron_info['command'],array(
                    "hour" => $cron_info['time']['hour'],
                    "day" => $cron_info['time']['day'],
                    "minute" => $cron_info['time']['minute'],
                ));
            }


        }
        return true;
    }

    public function update_cron_status($cron_type,$status){
        $debugger_instance = new Debugger();
        try{
            new MysqlTransaction(function ($transaction) use(&$debugger_instance,$cron_type,$status){
                $this->assistant->crud->connection = $transaction->connection;
                $this->update_cron($cron_type,$status);

                if (!$debugger_instance->issue_found()){
                    $debugger_instance->add_message('updated');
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

    public function get_cron_reports($requirement=array(),$limit=0,$skip=0){
        $debugger = new Debugger();
        $search_keyword = $requirement['search_keyword'] ?? '';
        $type = $requirement['type'] ?? '';

        $columns = $this->assistant->crud->columns_by_model(new System\CronReport\Model\CronReportView());
        $sql = " where  cron_reports.type = :type ";
        $data = array(
            ":type" => $type,
        );

        if ($search_keyword){
            $sql .= " and (branches.name like :name) ";
            $data[':name'] = "%".$search_keyword."%";
        }

        $sql .= " order by cron_reports.status asc,cron_reports.active asc,cron_reports.time desc limit $skip,$limit ";
        $debugger->data = $this->assistant->crud->retriever("cron_reports",$columns,$sql,$data,true);
        $debugger->status = 1;
        foreach ($debugger->data as $index => $item){
            $debugger->data[$index]['time_string'] = $this->assistant->time->text_date_time("",$item['time']);
            $debugger->data[$index]['report'] = json_decode($item['report'],true) ;
        }

        $debugger->add_property("limit", $limit);
        $debugger->add_property("limit_action", true ? 0 : 1);
        return $debugger;

    }

    public function cron_error_solve($report_id){
        $debugger = new Debugger();
        try{
            $update = $this->assistant->crud->modifier("cron_reports","where id = :id",array(
                "updates" => array(
                    "active" => 1,
                    "solutioner" => $this->assistant->client->logged_user_id(),
                ),
                "condition_data" => array(
                    ":id" => $report_id
                )
            ));

            if ($update){
                $profile_instance = new Profile($this->assistant->crud->connection);
                $profile_instance->update_properties($this->assistant->client->logged_user_id());
                $debugger->add_property('solutioner',$profile_instance->name);
                $debugger->add_message('Status updated');
                $debugger->status = 1;
            }

        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }

        return $debugger;
    }

    public function cron_status($type){
        $debugger = new Debugger();
        try{
            $array_instance = new ArrayAction();
            $cron_info = $array_instance->query_in_array($this->cron_types,array(
                "label" => $type
            ));

            if ($cron_info){
                $cron_manager = new CronManager();
                $cron_list = $cron_manager->cron_list();
                $debugger->add_property('cron_list',$cron_list);
                if ($array_instance->query_in_array($cron_list,array("CMD" => $cron_info['command']))){
                    $debugger->data = 1;
                }
                else{
                    $debugger->data = 0;
                }
            }
        }catch (Exception $exception){
            $debugger->add_error($exception->getMessage());
        }
        return $debugger;
    }
}
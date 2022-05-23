<?php

set_time_limit(0);

require_once(dirname(__FILE__) . '/../../define.php');
require_once(PROJECT_ROOT . "controllers/packages/vendor/autoload.php");

$assistant = new CommonAssistant();
$limit = 500;

$debugger = new Debugger();
$push_pull_instance = new PushPullNotification($assistant->crud->connection);
$debugger->status = 1;
$cron_report_instance = new CronReport($assistant->crud->connection);
$cron_report_instance->type = 'push_notification_sender';
$cron_report_instance->status = 1;
$cron_report_instance->report = json_encode($debugger->conclusion());
$cron_report_instance->time = $assistant->time->current_time_stamp();
$cron_report_instance->short_message = $debugger->status ? 'Done' : 'Failed';
$cron_report_instance->active = $debugger->status ? 1 : 0;
$cron_report_instance->create();

echo "Push notification sender running...";
while (true){
    try{
        $push_pull_instance->send_campaign_notifications(0,$limit);

    }catch (Exception $exception){}

}

?>

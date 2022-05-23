<?php
/**
 * Created by PhpStorm.
 * User: bizca
 * Date: 10/9/2021
 * Time: 1:29 PM
 */

namespace System\CronReport\Model;

trait CronReportTrait{
    public $id = "";
    public $type = "";
    public $status = "";
    public $report = "";
    public $time = '';
    public $active = '';
    public $short_message = '';
    public $solutioner = '';
}


class CronReport
{
    use CronReportTrait;
}

class CronReportSchema implements \ModelInterface
{
    use CronReportTrait;

    public function get_schema()
    {
        // TODO: Implement get_schema() method.
    }
    public function table_name()
    {
        // TODO: Implement table_name() method.
    }
}

class CronReportView extends CronReport {
    public function __construct()
    {
        $this->id = "cron_reports.id";
        $this->type = "cron_reports.type";
        $this->active = "cron_reports.active";
        $this->report = "cron_reports.report";
        $this->short_message = "cron_reports.short_message";
        $this->status = "cron_reports.status";
        $this->time = "cron_reports.time";
    }
}
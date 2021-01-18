<?php
    /// unlimited time script execution
    set_time_limit(0);
    $customer_id = "";
    if (isset($argv)){
        parse_str($argv[1],$params);
        $customer_id=$params['customer_id'];
    }

    require_once(dirname(__FILE__) . '/../../define.php');
    require_once(project_root."controllers/packages/vendor/autoload.php");
    $return_object = array(
        "status" => 0,
        "errors" => array(),
        "messages" => array()
    );
    // initialize object by customer id if exist or default object
    $common = new common();
    $retriever = $software_info = null;
    if ($customer_id){
        $sub_domain_info = $common->sub_domain_info_by_customer($customer_id);
        $connection_by_sub_domain = $common->connection_by_sub_domain($sub_domain_info['db_host'],$sub_domain_info['db_name'],$sub_domain_info['db_user_name'],$sub_domain_info['db_password']);
        if (!$connection_by_sub_domain){
            $return_object['errors'][] = "Connection can't assign by customer information";
        }
        else{
            $common->connection = $connection_by_sub_domain;
        }
    }
    $retriever = new retrieve($common->connection);
    $software_info = $retriever->software_info_without_error();


    $date = date("Y-m-d");
    $time = $common->custom_time();
    if (!$common->error_in_object($return_object)){
        $template = $software_info['due_notification_template'];
        $currency = $software_info['currency'];
        // if due notification on
        if ($software_info['due_notification']){
            /// if due notification cron date is not set
            $date_update_sql = "due_notification_cron_date = :due_notification 
        where due_notification_cron_date = :blank_date or due_notification_cron_date < :less_date";
            $date_update_sql_data = array(
                ":due_notification" => $date,
                ":less_date" => $date,
                ":blank_date" => "0000-00-00",
            );
            try{
                $update = $common->modifier("branches",$date_update_sql,$date_update_sql_data);
                if (!$update){
                    $return_object['errors'][] = "Branches due notification date update failed";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }

            // get available branches for due notification
            $branches_sql = "where due_notification_cron_date = :current_date and active = :active ";
            $branches_sql_data = array(
                ":current_date" => $date,
                ":active" => 1
            );
            $branches = $common->retriever("branches","*",$branches_sql,$branches_sql_data,true);
            $branches_notify_time_updates = array();
            foreach ($branches as $branch){
                // get available invoice_bills of this day for recurring
                $branch_id = $branch['branch_id'];
                $invoice_bills_sql = "inner join documents on documents.id = invoice_bills.document_row_id 
            inner join branches on branches.branch_id = documents.branch_id 
            inner join customer_vendors on customer_vendors.user_id = invoice_bills.receiver_id 
            where documents.branch_id = :branch_id and notify_date = :current_date and documents.active = :active and 
            documents.type_option = :type_option and documents.payment_status != :status";
                $invoice_bills_sql_data = array(
                    ":branch_id" => $branch_id,
                    ":current_date" => $date,
                    ":active" => 1,
                    ":type_option" => "cash_sale",
                    ":status" => "paid",
                );
                $company_logo = $software_info['logo'];
                $company_name = $software_info['company_name'];
                $company_email = $software_info['email'];
                $protocol = $common->site_protocol();
                $main_domain = $common->main_domain();
                $img_src = $protocol."://".$main_domain."/".$company_logo;
                $company_logo = "<img width='150px' src='$img_src' alt='$company_name logo'>";
                $sub_domain = $common->sub_domain();
                $invoice_bills_columns = "customer_vendors.name as user_name,documents.payment_status,branches.name as branch_name,
            documents.type as document_type,documents.type_option as document_sub_type,documents.member_id as document_number,
            invoice_bills.issue_date,invoice_bills.net_payable_amount as total_amount,
            invoice_bills.receiver_id,invoice_bills.notify_date,invoice_bills.document_row_id,
            documents.document_id,invoice_bills.net_payable_amount,invoice_bills.total_paid_amount,invoice_bills.total_return_amount,
            customer_vendors.email as user_email
            ";
                $invoice_bills = $common->retriever("invoice_bills",$invoice_bills_columns,$invoice_bills_sql,$invoice_bills_sql_data,true);
                $notification_entries = array();
                $update_service_entries = array();
                $email_templates = array();
                $template_maker = new Mustache_Engine(array(
                    'escape' => function($value) {
                        return $value;
                    }
                ));
                foreach ($invoice_bills as $info){

                    $preview_link = $protocol."://";
                    if ($sub_domain){
                        $preview_link .= $sub_domain.".";
                    }
                    $preview_link .= $main_domain."/".$info['document_type']."/".$info['document_sub_type']."/".$info['document_id'];
                    $document_preview_link = "<a href='$preview_link'> Preview link</a>";
                    $due_amount = $common->due_amount($info);
                    $info['document_preview_link'] = $document_preview_link;
                    $info['company_name'] = $company_name;
                    $info['company_logo'] = $company_logo;
                    $info['due_amount'] = $due_amount." ".$currency;
                    $info['total_amount'] = $info['total_amount']." ".$currency;

                    $short_message = $common->readable_text($info['payment_status'])." Invoice with ".$info['due_amount']." ".$currency;
                    $message = $template_maker->render($template,$info);
                    $notification_entries[] = array(
                        ":type" => "due_notification",
                        ":user_id" => $info['receiver_id'],
                        ":short_message" => $short_message,
                        ":message" => $message,
                        ":read_status" => 0,
                        ":branch_id" => $branch_id,
                        ":active" => 1,
                        ":time" => $time
                    );
                    $email_templates[] = array(
                        "to_info" => array(
                            "name" => $info['user_name'],
                            "email" => $info['user_email']
                        ),
                        "from_info" => array(
                            "name" => $company_name,
                            "email" => $company_email
                        ),
                        "subject" => $short_message,
                        "message" => $message

                    );

                    $notify_date = $info['notify_date'];
                    $next_service_notify_date = $common->next_time(7,0,0,"Y-m-d",$notify_date." "."00:00:00");
                    $update_service_entries[] = array(
                        ":notify_date" => $next_service_notify_date,
                        ":document_row_id" => $info['document_row_id']
                    );
                }
                // send new notifications
                if ($notification_entries){
                    try{
                        $columns = "type,user_id,short_message,message,read_status,branch_id,active,time";
                        $values = ":type,:user_id,:short_message,:message,:read_status,:branch_id,:active,:time";
                        $send = $common->creator("notifications",$columns,$values,$notification_entries,true);
                        if ($send){
                            // update invoice_bills notification date
                            if ($update_service_entries){
                                try{
                                    $update_sql = "notify_date = :notify_date where document_row_id = :document_row_id";
                                    $update_invoice_bills = $common->modifier("invoice_bills",$update_sql,$update_service_entries,true);
                                    if ($update_invoice_bills){

                                    }
                                    else{
                                        $return_object['errors'][] = "Service notify date update failed in ".$branch['name'];
                                    }
                                }catch (Exception $exception){
                                    $return_object['errors'][] = $exception->getMessage()." in ".$branch['name'];
                                }
                            }
                        }
                        else{
                            $return_object['errors'][] = "New notifications send failed in ".$branch['name'];
                        }
                    }catch (Exception $exception){
                        $return_object['errors'][] = $exception->getMessage()." in ".$branch['name'];
                    }


                }
                if (!$common->error_in_object($return_object)){
                    $current_notify_date = $branch['due_notification_cron_date'];
                    $next_notify_date = $common->next_time(1,0,0,"Y-m-d",$current_notify_date." "."00:00:00");

                    $branches_notify_time_updates[] = array(
                        ":notify_date" => $next_notify_date,
                        ":branch_id" => $branch_id,
                    );
                }
                /// send email notification
                if ($email_templates){
                    foreach ($email_templates as $email_index => $email_template){
                        try{
                            $from_info = $email_template['from_info'];
                            $to_info = $email_template['to_info'];
                            $subject = $email_template['subject'];
                            $message = $email_template['message'];
                            $send_email = $common->mail_sender($from_info,$to_info,$subject,$message);
                            if (!$send_email){
                                $return_object['errors'] = "Email send failed of ".$to_info['name']." = ".$to_info['email'];
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                }


            }

            if ($branches_notify_time_updates){
                try{
                    $update_sql = "due_notification_cron_date = :notify_date where branch_id = :branch_id";
                    $update = $common->modifier("branches",$update_sql,$branches_notify_time_updates,true);
                    if (!$update){
                        $return_object['errors'][] = "Branches cron date not update";
                    }
                }catch (Exception $exception){
                    $return_object['errors'][] = $exception->getMessage();
                }
            }
            if (!$common->error_in_object($return_object)){
                $return_object['status'] = 1;
            }
        }
        else{
            $return_object['status'] = 1;
            $return_object['messages'][] = "due notification switch off";
        }
    }


    $common->connection = $common->main_domain_connection;
    $columns = "cron_type,user_id,status,report,active,time,short_message";
    $values = ":cron_type,:user_id,:status,:report,:active,:time,:short_message";
    $status = 0;
    $subject = "";
    if (!$common->error_in_object($return_object)){
        $status = 1;
        $subject = "Successfully done ";
    }
    if (!$status){
        $total_error = count($return_object['errors']);
        $total_error += count($return_object['messages']);
        $subject = $total_error." error found ";
    }
    $data = array(
        ":cron_type" => "due_notification",
        ":status" => $status,
        ":user_id" => $customer_id,
        ":report" => json_encode($return_object),
        ":active" => 1,
        ":time" => $time,
        ":short_message" => $subject,
    );
    try{
        $common->creator("cron_reports",$columns,$values,$data);
    }catch (Exception $exception){
        echo $exception->getMessage();
    }
    print_r($return_object);

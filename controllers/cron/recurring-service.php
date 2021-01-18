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
        $referral_bonus_levels = $software_info['referral_bonus'];

        // if recurring service on
        if ($software_info['recurring_service']){
            /// if service recurring cron date is not set
            $date_update_sql = "recurring_service_cron_date = :recurring_date 
            where recurring_service_cron_date = :blank_date or recurring_service_cron_date < :less_date";
            $date_update_sql_data = array(
                ":recurring_date" => $date,
                ":less_date" => $date,
                ":blank_date" => "0000-00-00",
            );
            try{
                $update = $common->modifier("branches",$date_update_sql,$date_update_sql_data);
                if (!$update){
                    $return_object['errors'][] = "Branches recurring date update failed";
                }
            }catch (Exception $exception){
                $return_object['errors'][] = $exception->getMessage();
            }


            // get available branches for recurring service
            $branches_sql = "where recurring_service_cron_date = :current_date and active = :active ";
            $branches_sql_data = array(
                ":current_date" => $date,
                ":active" => 1
            );
            $branches = $common->retriever("branches","*",$branches_sql,$branches_sql_data,true);
            $branches_cron_time_updates = array();
            foreach ($branches as $branch){
                // get available services of this day for recurring
                $branch_id = $branch['branch_id'];
                $services_sql = "inner join documents on documents.id = services.document_row_id 
            inner join customer_vendors on customer_vendors.user_id = services.receiver_id 
            where documents.branch_id = :branch_id and recurring_date = :current_date and documents.active = :active and 
            documents.type_option = :type_option";
                $services_sql_data = array(
                    ":branch_id" => $branch_id,
                    ":current_date" => $date,
                    ":active" => 1,
                    ":type_option" => "recurring_service"
                );
                $services_columns = "services.*,customer_vendors.name as receiver_name,customer_vendors.referral_bonus_level,
            documents.type,documents.type_option";
                $services = $common->retriever("services",$services_columns,$services_sql,$services_sql_data,true);

                /// below new payment line for referral bonus calculate
                $new_payment_document_row_ids = array();

                $services_row_ids = array();
                $receiver_ids = array();
                foreach ($services as $info){
                    $services_row_ids[] = $info['document_row_id'];
                    $receiver_ids[] = $info['receiver_id'];
                }

                $join_receiver_ids = $common->sql_in_maker($receiver_ids);
                /// update bonus level for receivers and with main domain
                if (!$customer_id){
                    $month_ini = new DateTime("first day of last month");
                    $month_end = new DateTime("last day of last month");
                    $bonus_records_sql = "where referral_bonus_records.referrer in($join_receiver_ids) and DATE(referral_bonus_records.time)>=:start_date and 
                DATE(referral_bonus_records.time)<=:end_date group by referral_bonus_records.referral_user ";
                    $bonus_records_sql_data = array(
                        ":start_date" => $month_ini->format("Y-m-d"),
                        ":end_date" => $month_end->format("Y-m-d"),
                    );
                    $bonus_columns = "count(id) as total_payment,referral_bonus_records.referrer";
                    $bonus_records = $common->retriever("referral_bonus_records",$bonus_columns,$bonus_records_sql,$bonus_records_sql_data,true);

                    $bonus_label_updates = array();
                    foreach ($receiver_ids as $referrer){
                        $total_payment = 0;
                        $filter_keys = array(
                            "referrer" => $referrer
                        );
                        $filter = $common->filter_in_array($bonus_records,$filter_keys);
                        if ($filter){
                            $total_payment = count($filter);
                            if ($total_payment >= 3){
                                $total_payment = 3;
                            }
                        }
                        $bonus_label_updates[] = array(
                            ":user_id" => $referrer,
                            ":referral_bonus_level" => $total_payment
                        );
                    }
                    if ($bonus_label_updates){
                        $bonus_label_update_sql = "referral_bonus_level = :referral_bonus_level where user_id = :user_id";
                        try{
                            $bonus_label_update = $common->modifier("customer_vendors",$bonus_label_update_sql,$bonus_label_updates,true);
                            if (!$bonus_label_update){
                                $return_object['errors'][] = "Bonus level not update";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                    }
                }
                // bonus levels for main domain settings table by receiver ids
                $bonus_level_sql = "inner join customer_vendors on customer_vendors.user_id = settings.source 
            where settings.source in($join_receiver_ids) and settings.type = :type";
                $bonus_level_sql_data = array(
                    ":type" => "software_referral_bonus"
                );
                $bonus_level_sql_columns = "settings.source as user_id,settings.value,settings.type,settings.type_option,
            customer_vendors.referral_bonus_level";
                $receiver_bonus_levels = $common->retriever("settings",$bonus_level_sql_columns,$bonus_level_sql,$bonus_level_sql_data,true);


                if ($services){
                    // recurring services items
                    $join_document_row_ids = $common->sql_in_maker($services_row_ids);
                    $services_items_sql = "where document_row_id in($join_document_row_ids) and active = :active";
                    $services_columns = "service_items.*";
                    $services_items_sql_data = array(
                        ":active" => 1,
                    );
                    $services_items = $common->retriever("service_items",$services_columns,$services_items_sql,$services_items_sql_data,true);
                    $list_of_documents = array();
                    foreach ($services as $service){
                        $list_of_documents[] = array(
                            "type" => "service",
                            "type_option" => "one_time_service",
                            "branch_id" => $branch_id
                        );
                    }
                    /// create multiple document ids for bulk documents
                    $multiple_document_manager = new multiple_document_creator($list_of_documents,$common->connection);
                    // action will be update last update value of crated multiple documents ids
                    $new_documents = $multiple_document_manager->action();
                    if (!$new_documents){
                        $return_object['errors'] = $multiple_document_manager->errors;
                        $return_object['errors'][] = "Document ids not generated";
                    }
                    else{
                        $new_services = array();
                        $new_services_items = array();
                        $list_of_account_manager = array();
                        $list_of_account_information_manager = array();
                        $customer_balance_updates = array();
                        $services_next_recurring_date = array();
                        $list_of_auto_payment = array();
                        // arrange recurring services data as bulk

                        foreach ($services as $index => $service){
                            $receiver_bonus_level = 0;
                            $user_bonus_values = $referral_bonus_levels;

                            $receiver_id = $service['receiver_id'];

                            //if main database
                            if (!$customer_id){
                                $bonus_filter_keys = array(
                                    "user_id" => $receiver_id
                                );
                                $bonus_filter = $common->filter_in_array($receiver_bonus_levels,$bonus_filter_keys,false);

                                if ($bonus_filter){
                                    $receiver_bonus_level = $bonus_filter['referral_bonus_level'];
                                    $json_bonus_levels = $bonus_filter['value'];
                                    $user_bonus_values = json_decode($json_bonus_levels,true);
                                }
                                else{
                                    $return_object['errors'][] = "Bonus level not found of ".$service['receiver_name'];
                                }
                            }
                            $service_document_row_id = $service['document_row_id'];
                            $document = $new_documents[$index];
                            $document_id = $document['document_id'];
                            $document_row_id = $document['id'];
                            $recurring_date = $service['recurring_date'];
                            $days_of_period = $service['days_of_period'];
                            $next_recurring_date = $common->next_time($days_of_period,0,0,"Y-m-d",$recurring_date." "."00:00:00");
                            $services_next_recurring_date[] = array(
                                ":recurring_date" => $next_recurring_date,
                                ":document_row_id" => $service_document_row_id
                            );

                            $account_model = array(
                                "document_type" => "service",
                                "document_id" => $document_id,
                                "branch_id" => $branch_id,
                                "source" => array()
                            );

                            /// get this service items into retrieved services items using filter
                            $service_items_filter_keys = array(
                                "document_row_id" => $service_document_row_id
                            );
                            $filter_service_items = $common->filter_in_array($services_items,$service_items_filter_keys);
                            if (!$filter_service_items){
                                $return_object['errors'][] = "Service items not found";
                            }
                            else{
                                /// if receiver bonus level is available . means it referral bonus
                                if ($receiver_bonus_level){
                                    $document_type_info = $common->initial_data->document_source("service");
                                    // bonus type option key for new referral item for this recurring service
                                    if (!$document_type_info){
                                        $return_object['errors'][] = "Document type info not found";
                                    }
                                    else{
                                        $type_options = $document_type_info['options'];
                                        $filter_keys_of_bonus = array(
                                            "label" => $receiver_bonus_level."_referral_bonus"
                                        );
                                        $filter_bonus_key = $common->filter_in_array($type_options,$filter_keys_of_bonus,false);
                                        if (!$filter_bonus_key){
                                            $return_object['errors'][] = "Bonus key not found in service options";
                                        }
                                        else{
                                            $filter_service_items[] = array(
                                                "document_row_id" => '',
                                                "source" => $filter_bonus_key['label'],
                                                "account_id" => "",
                                                "amount" => $common->negative_number($referral_bonus_levels[$filter_bonus_key['label']]),
                                                "time" => "",
                                                "active" => 0
                                            );
                                        }

                                    }
                                }
                                $net_payable_amount = 0;

                                foreach ($filter_service_items as $item){
                                    $net_payable_amount += $item['amount'];
                                    $new_services_items[] = array(
                                        ":document_row_id" => $document_row_id,
                                        ":amount" => $item['amount'],
                                        ":source" => $item['source'],
                                        ":account_id" => $item['account_id'],
                                        ":active" => 1,
                                        ":time" => $time
                                    );
                                    if ($item['account_id']){
                                        $account_model['source'][] = array(
                                            "name" => $item['source'],
                                            "amount" => $item['amount'],
                                            "source_id" => $service['receiver_id'],
                                            "account_id" => $item['account_id'],
                                        );
                                    }
                                    else{
                                        $account_model['source'][] = array(
                                            "name" => $item['source'],
                                            "amount" => $item['amount'],
                                            "source_id" => $service['receiver_id']
                                        );
                                    }

                                }
                                $notify_date = $common->next_time(7,0,0,"Y-m-d",$date." "."00:00:00");
                                $new_services[] = array(
                                    ":document_row_id" => $document_row_id,
                                    ":receiver_id" => $service['receiver_id'],
                                    ":net_payable_amount" => $net_payable_amount,
                                    ":total_paid_amount" => 0,
                                    ":issue_date" => $date,
                                    ":start_date" => "0000-00-00",
                                    ":days_of_period" => 0,
                                    ":note" => "Recurring service",
                                    ":active" => 1,
                                    ":time" => $time,
                                    ":payment_modes" => "",
                                    ":bank_reconciliation" => 0,
                                    ":creator_id" => "",
                                    ":image" => "",
                                    ":bank_reconciliation_type" => "",
                                    ":recurring_date" => "0000-00-00",
                                    ":notify_date" => $notify_date,
                                );

                                $list_of_account_manager[] = $account_model;

                                $list_of_auto_payment[] = array(
                                    "amount" => $net_payable_amount,
                                    "receiver_id" => $service['receiver_id'],
                                    "document_row_id" => $document_row_id,
                                    "document_sub_type" => $document['type_option'],
                                    "document_type" => $document['type'],
                                );


                            }

                        }

                        /// send new services
                        $service_columns = "document_row_id,receiver_id,net_payable_amount,total_paid_amount,issue_date,start_date,
                        days_of_period,note,active,time,payment_modes,bank_reconciliation,creator_id,image,bank_reconciliation_type,recurring_date,notify_date";
                        $service_values = ":document_row_id,:receiver_id,:net_payable_amount,:total_paid_amount,:issue_date,:start_date,
                        :days_of_period,:note,:active,:time,:payment_modes,:bank_reconciliation,:creator_id,:image,:bank_reconciliation_type,:recurring_date,:notify_date";
                        try{
                            $send = $common->creator("services",$service_columns,$service_values,$new_services,true);
                            if (!$send){
                                $return_object['errors'][] = "New services data send failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }

                        /// send new services items
                        $service_items_columns = "document_row_id,source,source_name,amount,time,active";
                        $service_items_values = ":document_row_id,:source,:source_name,:amount,:time,:active";
                        try{
                            $send = $common->creator("service_items",$service_items_columns,$service_items_values,$new_services_items,true);
                            if (!$send){
                                $return_object['errors'][] = "New services items data send failed";
                            }
                        }catch (Exception $exception){
                            $return_object['errors'][] = $exception->getMessage();
                        }
                        /// multiple document account manger
                        $account_manager = new multiple_document_accounts_manager($list_of_account_manager,"service",$common->connection);
                        $accounts_save = $account_manager->action();
                        if (!$accounts_save){
                            $return_object['errors'] = $account_manager->errors;
                            $return_object['errors'][] = "Accounts data not save";
                        }

                        // auto payment generate if customer balance available from advance payment
                        $auto_payment_manager = new multiple_auto_payment($list_of_auto_payment,$common->connection);
                        $auto_payment = $auto_payment_manager->action();
                        $new_payment_document_row_ids = $auto_payment_manager->new_payment_document_row_ids;
                        if (!$auto_payment){
                            $return_object['errors'] = $auto_payment_manager->errors;
                            $return_object['errors'][] = "Auto payment failed";
                        }


                        if (!$common->error_in_object($return_object)){
                            // update recurring date
                            $recurring_sql = "recurring_date = :recurring_date where document_row_id = :document_row_id";
                            try{
                                $update = $common->modifier("services",$recurring_sql,$services_next_recurring_date,true);
                                if (!$update){
                                    $return_object['errors'][] = "Recurring not update of services";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }
                    }
                }

                if (!$common->error_in_object($return_object)){
                    $next_cron = $common->next_time(1,0,0,"Y-m-d",$date." "."00:00:00");
                    $branches_cron_time_updates[] = array(
                        ":branch_id" => $branch_id,
                        ":recurring_service_cron_date" => $next_cron
                    );

                }

                // record for referral payment bonus
                if ($new_payment_document_row_ids and !$customer_id){
                    $join_ids = $common->sql_in_maker($new_payment_document_row_ids);
                    $payments_sql = " inner join payment_requests on payment_requests.id = payments.request_row_id 
                    inner join services on services.document_row_id = payment_requests.document_row_id 
                    inner join customer_vendors on customer_vendors.user_id = services.receiver_id 
                    where payments.document_row_id in($join_document_row_ids)";
                    $payments_sql_data = array();
                    $payments_columns = "customer_vendors.referrer,customer_vendors.user_id,payments.document_row_id";
                    $new_payments = $common->retriever("payments",$payments_columns,$payments_sql,$payments_sql_data,true);
                    if (!$new_payments){
                        $return_object['errors'][] = "New payments data empty for referral bonus record";
                    }
                    else{
                        $bonus_records = array();
                        foreach ($new_payments as $payment_info){
                            $bonus_records[] = array(
                                ":referrer" => $payment_info['referrer'],
                                ":referral_user" => $payment_info['user_id'],
                                ":payment_document_row_id" => $payment_info['document_row_id'],
                                ":active" => 1,
                                ":time" => $common->custom_time()
                            );
                        }
                        if ($bonus_records){
                            $record_columns = "referrer,referral_user,payment_document_row_id,active,time";
                            $record_values = ":referrer,:referral_user,:payment_document_row_id,:active,:time";
                            try{
                                $send_new_records = $common->creator("referral_bonus_records",$record_columns,$record_values,$bonus_records,true);
                                if (!$send_new_records){
                                    $return_object['errors'][] = "New bonus records data send failed";
                                }
                            }catch (Exception $exception){
                                $return_object['errors'][] = $exception->getMessage();
                            }
                        }

                    }

                }
            }
            /// update branch cron date for service recurring
            if ($branches_cron_time_updates){
                try{
                    $update_sql = "recurring_service_cron_date = :recurring_service_cron_date where branch_id = :branch_id";
                    $update = $common->modifier("branches",$update_sql,$branches_cron_time_updates,true);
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
            $return_object['messages'][] = "Recurring service switch off";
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
        ":cron_type" => "recurring_service",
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

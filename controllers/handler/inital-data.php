<?php

    class initial_data{
        public $transaction_methods;
        public $connection;
        function __construct($connection_object = null)
        {
            $this->connection = $connection_object;
            $this->transaction_methods = array("accural_paid_unpaid","cash_only","cash_equivalent");
        }
        function menus(){
            $list = array(

                array(
                    "id" => 8,
                    "menu_name" => "System designers",
                    "parent_id" => 1,
                    "link" => "handlers/system_designer",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),

                array(
                    "id" => 15,
                    "menu_name" => "Feature settings",
                    "parent_id" => 1,
                    "link" => "settings",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 17,
//                    "menu_name" => "Document source",
//                    "parent_id" => 1,
//                    "link" => "document-source",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 33,
                    "menu_name" => "Bank cashes",
                    "parent_id" => 100,
                    "link" => "bank-cashes",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 34,
                    "menu_name" => "Bank",
                    "parent_id" => 146,
                    "link" => "bank-reconciliations",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 39,
                    "menu_name" => "Transports",
                    "parent_id" => 1,
                    "link" => "transports",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 51,
//                    "menu_name" => "Import items",
//                    "parent_id" => 1,
//                    "link" => "import-items",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 108,
                    "menu_name" => "Import customers",
                    "parent_id" => 1,
                    "link" => "import-customers",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 157,
                    "menu_name" => "Import chart of accounts",
                    "parent_id" => 1,
                    "link" => "import-chart-of-accounts",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),


//                array(
//                    "id" => 52,
//                    "menu_name" => "Special items",
//                    "parent_id" => 1,
//                    "link" => "special-items",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 48,
//                    "menu_name" => "Branch bank cashes",
//                    "parent_id" => 1,
//                    "link" => "branch-bank-cashes",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 55,
                    "menu_name" => "Mobile bank",
                    "parent_id" => 146,
                    "link" => "mobile-bank-reconciliations",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 57,
//                    "menu_name" => "Notification templates",
//                    "parent_id" => 1,
//                    "link" => "notification-templates",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 60,
//                    "menu_name" => "Mail templates",
//                    "parent_id" => 1,
//                    "link" => "mail-templates",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 61,
//                    "menu_name" => "SMS templates",
//                    "parent_id" => 1,
//                    "link" => "sms-templates",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 63,
//                    "menu_name" => "SMS recharges",
//                    "parent_id" => 1,
//                    "link" => "sms",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 59,
//                    "menu_name" => "Notifications",
//                    "parent_id" => 1,
//                    "link" => "notifications",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 72,
                    "menu_name" => "Chart of accounts",
                    "parent_id" => 100,
                    "link" => "chart-of-accounts",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 70,
//                    "menu_name" => "Accounts maps",
//                    "parent_id" => 1,
//                    "link" => "accounts-maps",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 73,
//                    "menu_name" => "Accounts categories",
//                    "parent_id" => 1,
//                    "link" => "accounts-categories",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 85,
//                    "menu_name" => "Domain adjustment",
//                    "parent_id" => 1,
//                    "link" => "domain-adjustment",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),

                /// reports
                array(
                    "id" => 74,
                    "menu_name" => "Profit & Loss",
                    "parent_id" => 105,
                    "link" => "profit-and-loss-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 153,
                    "menu_name" => "Sales",
                    "parent_id" => 105,
                    "link" => "sales-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 154,
                    "menu_name" => "Cash book",
                    "parent_id" => 105,
                    "link" => "sales-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),


                array(
                    "id" => 75,
                    "menu_name" => "Account Transactions",
                    "parent_id" => 105,
                    "link" => "transactions-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 84,
//                    "menu_name" => "Balance Sheet",
//                    "parent_id" => 71,
//                    "link" => "balance-sheet-report",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 76,
                    "menu_name" => "Cash Flow",
                    "parent_id" => 105,
                    "link" => "cash-flow-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 155,
                    "menu_name" => "To be received",
                    "parent_id" => 105,
                    "link" => "customer-balance-report",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "promoter" => 0,
                    "worker" => 1,
                    "system_designer" => 1,
                    "side_bar_view" => 1
                ),
                array(
                    "id" => 156,
                    "menu_name" => "To be paid out",
                    "parent_id" => 105,
                    "link" => "supplier-balance-report",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "promoter" => 0,
                    "worker" => 1,
                    "system_designer" => 1,
                    "side_bar_view" => 1
                ),
                array(
                    "id" => 77,
                    "menu_name" => "Sales Tax",
                    "parent_id" => 105,
                    "link" => "sales-tax-report",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 78,
//                    "menu_name" => "Income by Customer",
//                    "parent_id" => 71,
//                    "link" => "income-by-customer-report",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 80,
//                    "menu_name" => "Expenses by Vendor",
//                    "parent_id" => 71,
//                    "link" => "expense-by-vendor-report",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 82,
//                    "menu_name" => "Account Balances",
//                    "parent_id" => 71,
//                    "link" => "account-balances-report",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 83,
//                    "menu_name" => "Trial Balance",
//                    "parent_id" => 71,
//                    "link" => "trial-balance-report",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),



            );
            $common = new common($this->connection);
            if ($common->is_main_domain()){
//                $list[] = array(
//                    "id" => 57,
//                    "menu_name" => "Crons",
//                    "parent_id" => 1,
//                    "link" => "crons",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                );
                $list[] = array(
                    "id" => 64,
                    "menu_name" => "Initiative",
                    "parent_id" => 1,
                    "link" => "initiate",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
                $list[] = array(
                    "id" => 66,
                    "menu_name" => "About page",
                    "parent_id" => 1,
                    "link" => "about-page-settings",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );

                $list[] = array(
                    "id" => 68,
                    "menu_name" => "Business categories",
                    "parent_id" => 1,
                    "link" => "business-categories",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
//                $list[] = array(
//                    "id" => 87,
//                    "menu_name" => "Appointments",
//                    "parent_id" => 1,
//                    "link" => "appointments",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                );
//                $list[] = array(
//                    "id" => 88,
//                    "menu_name" => "Registration requests",
//                    "parent_id" => 1,
//                    "link" => "registration-requests",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                );
                $list[] = array(
                    "id" => 89,
                    "menu_name" => "Dynamic page manager",
                    "parent_id" => 1,
                    "link" => "dynamic-page-manager",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
//                $list[] = array(
//                    "id" => 90,
//                    "menu_name" => "Video manager",
//                    "parent_id" => 1,
//                    "link" => "video-manager",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                );

            }
            else{

                $list[] = array(
                    "id" => 38,
                    "menu_name" => "Customers",
                    "parent_id" => 2,
                    "link" => "customers",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
                $list[] = array(
                    "id" => 68,
                    "menu_name" => "Business categories",
                    "parent_id" => 2,
                    "link" => "business-categories",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
                $list[] = array(
                    "id" => 50,
                    "menu_name" => "Payment",
                    "parent_id" => 0,
                    "link" => "#",
                    "icon" => "<i class='material-icons'>payment</i>",
                    "active" => 1,
                    "menu_type" => "multiple",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 1,
                    "system_designer" => 1
                );
//                $list[] = array(
//                    "id" => 49,
//                    "menu_name" => "Payment reducer",
//                    "parent_id" => 50,
//                    "link" => "payment-reducer",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                );
                $list[] = array(
                    "id" => 56,
                    "menu_name" => "Payments",
                    "parent_id" => 50,
                    "link" => "payments",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                );
//                $list[] = array(
//                    "id" => 62,
//                    "menu_name" => "SMS logs",
//                    "parent_id" => 2,
//                    "link" => "sms-logs",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                );

            }
            $list[] = array(
                "id" => 69,
                "menu_name" => "My company",
                "parent_id" => 1,
                "link" => "my-company",
                "icon" => "",
                "active" => 1,
                "menu_type" => "single",
                "admin" => 0,
                "seller" => 0,
                "worker" => 0,
                "system_designer" => 1
            );

            // settings wise menu
            $retriever = new retrieve($this->connection);
            $software_info = $retriever->software_info();
            $multiple_branch_switch = $software_info['multiple_branch'];
            if (!$multiple_branch_switch){

                $remove_list = array("add-branch","branches","branch-bank-cashes","branch-items","items");
                foreach ($remove_list as $link){
                    $index = $common->index_number_in_array($list,"link",$link);
                    if (strlen($index)){
                        array_splice($list,$index,1);
                        if ($link == "branch-items"){
                            $list[] = array(
                                "id" => 40,
                                "menu_name" => "Items",
                                "parent_id" => 2,
                                "link" => "branch-items",
                                "icon" => "",
                                "active" => 1,
                                "menu_type" => "single",
                                "admin" => 1,
                                "seller" => 0,
                                "worker" => 1,
                                "system_designer" => 1
                            );
                        }
                    }

                }
            }


            //next 152
            $common->aasort($list,"menu_name");

            $top_menus = array(
//                array(
//                    "id" => 95,
//                    "menu_name" => "Invoice",
//                    "parent_id" => 0,
//                    "link" => "#",
//                    "icon" => "<i class='material-icons'>library_books</i>",
//                    "active" => 1,
//                    "menu_type" => "multiple",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "vendor_controller" => 1,
//                    "customer_controller" => 1,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 96,
                    "menu_name" => "Invoice",
                    "parent_id" => 0,
                    "link" => "invoice/courier",
                    "icon" => "<i class='material-icons'>library_books</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "worker" => 1,
                    "seller" => 1,
                    "vendor_controller" => 1,
                    "customer_controller" => 1,
                    "system_designer" => 1
                ),
                array(
                    "id" => 146,
                    "menu_name" => "Requests",
                    "parent_id" => 0,
                    "link" => "",
                    "icon" => "<i class='material-icons'>alarm_on</i>",
                    "active" => 1,
                    "menu_type" => "multiple",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "vendor_controller" => 1,
                    "system_designer" => 1
                ),
                array(
                    "id" => 145,
                    "menu_name" => "Receipt",
                    "parent_id" => 0,
                    "link" => "receipt",
                    "icon" => "<i class='material-icons'>receipt</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 0
                ),


//                array(
//                    "id" => 97,
//                    "menu_name" => "Delivery challan",
//                    "parent_id" => 95,
//                    "link" => "invoice/delivery_challan",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 119,
//                    "menu_name" => "Undelivered sales",
//                    "parent_id" => 95,
//                    "link" => "invoice/undelivered_cash_sale",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 126,
//                    "menu_name" => "Undelivered cancel",
//                    "parent_id" => 95,
//                    "link" => "invoice/undelivered_cancel",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//
//                array(
//                    "id" => 98,
//                    "menu_name" => "Sales return",
//                    "parent_id" => 95,
//                    "link" => "invoice/sale_return",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//
//                array(
//                    "id" => 120,
//                    "menu_name" => "Changes memo",
//                    "parent_id" => 95,
//                    "link" => "invoice/delivery_change",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" =>0
//                ),
//
//
//                array(
//                    "id" => 42,
//                    "menu_name" => "Purchase",
//                    "parent_id" => 0,
//                    "link" => "#",
//                    "icon" => "<i class='material-icons'>account_balance_wallet</i>",
//                    "active" => 1,
//                    "menu_type" => "multiple",
//                    "admin" => 0,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 115,
//                    "menu_name" => "Purchase bill",
//                    "parent_id" => 42,
//                    "link" => "bill/cash_bill",
//                    "icon" => "<i class='material-icons'>queue_play_next</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 116,
//                    "menu_name" => "Purchase return",
//                    "parent_id" => 42,
//                    "link" => "bill/bill_return",
//                    "icon" => "<i class='material-icons'>queue_play_next</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//
//
//                array(
//                    "id" => 93,
//                    "menu_name" => "Requisition",
//                    "parent_id" => 0,
//                    "link" => "#",
//                    "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                    "active" => 1,
//                    "menu_type" => "multiple",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 110,
//                    "menu_name" => "Requisition voucher",
//                    "parent_id" => 93,
//                    "link" => "recognition/sale_recognition",
//                    "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 111,
//                    "menu_name" => "Stock in voucher",
//                    "parent_id" => 93,
//                    "link" => "recognition/stock_recognition",
//                    "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 112,
//                    "menu_name" => "Stock out voucher",
//                    "parent_id" => 93,
//                    "link" => "recognition/stock_out_recognition",
//                    "icon" => "<i class='material-icons'>playlist_add_check</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//
//
//
//                array(
//                    "id" => 99,
//                    "menu_name" => "Transfer",
//                    "parent_id" => 0,
//                    "link" => "#",
//                    "icon" => "<i class='material-icons'>sync_alt</i>",
//                    "active" => 1,
//                    "menu_type" => "multiple",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 101,
//                    "menu_name" => "Transfer voucher",
//                    "parent_id" => 99,
//                    "link" => "bill/transfer_bill",
//                    "icon" => "<i class='material-icons'>arrow_forward</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 117,
//                    "menu_name" => "Received voucher",
//                    "parent_id" => 99,
//                    "link" => "bill/transferred_bill",
//                    "icon" => "<i class='material-icons'>arrow_forward</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 102,
//                    "menu_name" => "Damage out memo",
//                    "parent_id" => 99,
//                    "link" => "bill/damage_out",
//                    "icon" => "<i class='material-icons'>arrow_forward</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 150,
//                    "menu_name" => "Doctors",
//                    "parent_id" => 0,
//                    "link" => "doctors",
//                    "icon" => "<i class='material-icons'>perm_contact_calendar</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 0,
//                    "customer_controller" => 1,
//                ),

//                array(
//                    "id" => 148,
//                    "menu_name" => "Rx",
//                    "parent_id" => 0,
//                    "link" => "service/prescription",
//                    "icon" => "<i class='material-icons'>local_pharmacy</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "customer_controller" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 149,
//                    "menu_name" => "Appointments",
//                    "parent_id" => 0,
//                    "link" => "appointments",
//                    "icon" => "<i class='material-icons'>event_note</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 1,
//                    "worker" => 0,
//                    "system_designer" => 0,
//                    "customer_controller" => 1,
//                ),

                array(
                    "id" => 100,
                    "menu_name" => "Add",
                    "parent_id" => 0,
                    "link" => "#",
                    "icon" => "<i class='material-icons'>control_point</i>",
                    "active" => 1,
                    "menu_type" => "multiple",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 1,
                    "system_designer" => 1
                ),
                array(
                    "id" => 7,
                    "menu_name" => "Admin",
                    "parent_id" => 100,
                    "link" => "handlers/admin",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 10,
                    "menu_name" => "Rider",
                    "parent_id" => 100,
                    "link" => "handlers/worker",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 36,
                    "menu_name" => "Branch",
                    "parent_id" => 100,
                    "link" => "branches",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 103,
                    "menu_name" => "Invoice status",
                    "parent_id" => 100,
                    "link" => "invoice-status-change",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 38,
                    "menu_name" => "Customer",
                    "parent_id" => 100,
                    "link" => "customers",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 147,
//                    "menu_name" => "Drug",
//                    "parent_id" => 100,
//                    "link" => "drugs",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),



                array(
                    "id" => 23,
                    "menu_name" => "Merchant",
                    "parent_id" => 100,
                    "link" => "vendors",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 13,
//                    "menu_name" => "Item",
//                    "parent_id" => 100,
//                    "link" => "items",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 144,
//                    "menu_name" => "Withdrawal reconciliations",
//                    "parent_id" => 146,
//                    "link" => "store-withdrawal-reconciliations",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 151,
                    "menu_name" => "Invoice",
                    "parent_id" => 146,
                    "link" => "invoice/courier_request",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 144,
                    "menu_name" => "Withdrawal",
                    "parent_id" => 146,
                    "link" => "withdrawal-reconciliations",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),



//                array(
//                    "id" => 140,
//                    "menu_name" => "Courier",
//                    "parent_id" => 100,
//                    "link" => "couriers",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 141,
                    "menu_name" => "Pricing rule",
                    "parent_id" => 100,
                    "link" => "courier-pricing-rules",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 142,
                    "menu_name" => "Sections",
                    "parent_id" => 100,
                    "link" => "product-sections",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
                array(
                    "id" => 143,
                    "menu_name" => "Slider",
                    "parent_id" => 100,
                    "link" => "sliders",
                    "icon" => "",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),

//                array(
//                    "id" => 40,
//                    "menu_name" => "Item enroll to DC",
//                    "parent_id" => 1,
//                    "link" => "branch-items",
//                    "icon" => "",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 105,
                    "menu_name" => "Reports",
                    "parent_id" => 0,
                    "link" => "#",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "multiple",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 1,
                    "system_designer" => 1
                ),
//
                array(
                    "id" => 107,
                    "menu_name" => "Rider task",
                    "parent_id" => 105,
                    "link" => "rider-task-report",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 113,
//                    "menu_name" => "Undelivered",
//                    "parent_id" => 105,
//                    "link" => "undelivered-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 130,
//                    "menu_name" => "Sale requisition",
//                    "parent_id" => 105,
//                    "link" => "sale-recognition-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 114,
//                    "menu_name" => "Stock in",
//                    "parent_id" => 105,
//                    "link" => "stock-in-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//
//
//                array(
//                    "id" => 121,
//                    "menu_name" => "Stock out",
//                    "parent_id" => 105,
//                    "link" => "stock-out-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 0
//                ),
//                array(
//                    "id" => 118,
//                    "menu_name" => "Purchase",
//                    "parent_id" => 105,
//                    "link" => "local-purchase-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//
//                array(
//                    "id" => 122,
//                    "menu_name" => "Delivered",
//                    "parent_id" => 105,
//                    "link" => "delivered-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 132,
//                    "menu_name" => "Promotion delivered",
//                    "parent_id" => 105,
//                    "link" => "promotion-delivered-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 133,
//                    "menu_name" => "Active promotion",
//                    "parent_id" => 105,
//                    "link" => "promotion-item-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//
                array(
                    "id" => 106,
                    "menu_name" => "Sales",
                    "parent_id" => 105,
                    "link" => "sales-report",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 1,
                    "seller" => 1,
                    "worker" => 1,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 125,
//                    "menu_name" => "Sales return",
//                    "parent_id" => 105,
//                    "link" => "sale-return-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 127,
//                    "menu_name" => "Transfer",
//                    "parent_id" => 105,
//                    "link" => "transfer-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 128,
//                    "menu_name" => "Receive",
//                    "parent_id" => 105,
//                    "link" => "receive-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 129,
//                    "menu_name" => "Damage out",
//                    "parent_id" => 105,
//                    "link" => "damage-out-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 134,
//                    "menu_name" => "Customers",
//                    "parent_id" => 105,
//                    "link" => "customer-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 135,
//                    "menu_name" => "Vendors",
//                    "parent_id" => 105,
//                    "link" => "vendor-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 136,
//                    "menu_name" => "Items",
//                    "parent_id" => 105,
//                    "link" => "item-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 1,
//                    "seller" => 1,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//
//
//
//                array(
//                    "id" => 123,
//                    "menu_name" => "Delete",
//                    "parent_id" => 105,
//                    "link" => "delete-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
//                array(
//                    "id" => 124,
//                    "menu_name" => "Route",
//                    "parent_id" => 105,
//                    "link" => "route-history-report",
//                    "icon" => "<i class='material-icons'>timeline</i>",
//                    "active" => 1,
//                    "menu_type" => "single",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 1,
//                    "system_designer" => 1
//                ),
                array(
                    "id" => 131,
                    "menu_name" => "Activities",
                    "parent_id" => 105,
                    "link" => "activities",
                    "icon" => "<i class='material-icons'>timeline</i>",
                    "active" => 1,
                    "menu_type" => "single",
                    "admin" => 0,
                    "seller" => 0,
                    "worker" => 0,
                    "system_designer" => 1
                ),
//                array(
//                    "id" => 138,
//                    "menu_name" => "Orders",
//                    "parent_id" => 0,
//                    "link" => "order/customer_order",
//                    "icon" => "<i class='material-icons'>library_books</i>",
//                    "active" => 1,
//                    "menu_type" => "multiple",
//                    "admin" => 0,
//                    "seller" => 0,
//                    "worker" => 0,
//                    "customer_controller" => 1,
//                    "system_designer" => 0
//                ),


                array(
                    "id" => 1,
                    "menu_name" => "System",
                    "parent_id" => 0,
                    "link" => "",
                    "icon" => "<i class='material-icons'>settings_applications</i>",
                    "active" => 1,
                    "menu_type" => "multiple",
                    "system_designer" => 1,
                    "system_admin" => 1,
                    "admin" => 1,
                    "teacher" => 1,
                    "student" => 1,

                )

            );

            $list = array_merge($top_menus,$list);
            $remove_list = array();
            // only required documents menus are available
            $required_documents = $software_info['required_documents'];

            // remove special item facility when switch off
            $invoice_bill_options = $software_info['invoice_bill_options'];
            $pos_switch = $software_info['pos'];
            if (!$pos_switch){
                $remove_list[] = "pos";
            }
            if (!$invoice_bill_options['special_item']){
                $remove_list[] = "special-items";
                $remove_list[] = "add-special-item";
            }
            if (!$invoice_bill_options['transport']){
                $remove_list[] = "transports";
                $remove_list[] = "add-transport";
            }


            if ($required_documents){
                if (!$required_documents['cash_sale']){
                    $remove_list[] = "invoice";
                }
                if (!$required_documents['cash_bill']){
                    $remove_list[] = "bill";
                }
                if (!$required_documents['receipt']){
                    $remove_list[] = "receipt";
                }
                if (!$required_documents['service']){
                    $remove_list[] = "service";
                }


                foreach ($remove_list as $link){
                    $index = $common->index_number_in_array($list,"link",$link);
                    if (strlen($index)){
                        array_splice($list,$index,1);
                    }

                }
            }
            return $list;
        }
        function admin_permission_parts(){
            /// next id 69
            $data = array(
                array(
                    "name" => "Dashboard",
                    "id" => 52,
                    "parent_id" => 0,
                    "label" => "dashboard"
                ),
                array(
                    "name" => "Reset device information",
                    "id" => 53,
                    "parent_id" => 0,
                    "label" => "reset_device_information"
                ),


                //// Service
               array(
                   "name" => "Invoice",
                   "id" => 60,
                   "parent_id" => 0,//first stage
                   "label" => "invoice"
               ),

                //sales invoice
                array(
                    "name" => "Invoice",
                    "id" => 61, // second stage
                    "parent_id" => 60,
                    "label" => "courier"
                ),

                array(
                    "name" => "Add",
                    "id" => 62,
                    "parent_id" => 61,
                    "label" => "courier_add"
                ),
                array(
                    "name" => "Edit",
                    "id" => 63,
                    "parent_id" => 61,
                    "label" => "courier_edit"
                ),
                array(
                    "name" => "Delete",
                    "id" => 64,
                    "parent_id" => 61,
                    "label" => "courier_delete"
                ),
                //invoice request
                array(
                    "name" => "Invoice request",
                    "id" => 65, // second stage
                    "parent_id" => 60,
                    "label" => "courier_request"
                ),

                array(
                    "name" => "Add",
                    "id" => 66,
                    "parent_id" => 65,
                    "label" => "courier_request_add"
                ),
                array(
                    "name" => "Edit",
                    "id" => 67,
                    "parent_id" => 65,
                    "label" => "courier_request_edit"
                ),
                array(
                    "name" => "Delete",
                    "id" => 68,
                    "parent_id" => 65,
                    "label" => "courier_request_delete"
                ),



            );
            return $data;
        }

        function document_types($type=""){
            $data = array(
                array(
                    "name" => "Invoice",
                    "label" => "invoice",
                    "options" => array(
//                        array(
//                            "name" => "Sales invoice",
//                            "label" => "cash_sale"
//                        ),
                        array(
                            "name" => "Invoice",
                            "label" => "courier"
                        ),
                        array(
                            "name" => "Request",
                            "label" => "courier_request"
                        ),


                        array(
                            "name" => "Cash memo",
                            "label" => "cash_memo"
                        ),
//                        array(
//                            "name" => "Sales return",
//                            "label" => "sale_return"
//                        ),
//                        array(
//                            "name" => "Sale delete",
//                            "label" => "sale_delete"
//                        ),
//                        array(
//                            "name" => "Delivery challan",
//                            "label" => "delivery_challan"
//                        ),
//                        array(
//                            "name" => "Changes memo",
//                            "label" => "delivery_change"
//                        ),
//
//                        array(
//                            "name" => "Undelivered sales",
//                            "label" => "undelivered_cash_sale"
//                        ),
//                        array(
//                            "name" => "Undelivered cancel",
//                            "label" => "undelivered_cancel"
//                        ),



                    )
                ),
                array(
                    "name" => "Requisition",
                    "label" => "recognition",
                    "options" => array(
                        array(
                            "name" => "Requisition voucher",
                            "label" => "sale_recognition"
                        ),
                        array(
                            "name" => "Stock in voucher",
                            "label" => "stock_recognition"
                        ),
                        array(
                            "name" => "Stock out voucher",
                            "label" => "stock_out_recognition"
                        ),


                    )
                ),
                array(
                    "name" => "Withdrawal",
                    "label" => "withdrawal",
                    "options" => array(
                        array(
                            "name" => "Merchant",
                            "label" => "merchant"
                        ),
                        array(
                            "name" => "Rider",
                            "label" => "rider"
                        ),
                    )
                ),

                array(
                    "name" => "R",
                    "label" => "recognition",
                    "options" => array(
                        array(
                            "name" => "Requisition voucher",
                            "label" => "sale_recognition"
                        ),
                        array(
                            "name" => "Stock in voucher",
                            "label" => "stock_recognition"
                        ),
                        array(
                            "name" => "Stock out voucher",
                            "label" => "stock_out_recognition"
                        ),


                    )
                ),


                array(
                    "name" => "Bill",
                    "label" => "bill",
                    "options" => array(
                        array(
                            "name" => "Purchase bill",
                            "label" => "cash_bill"
                        ),
                        array(
                            "name" => "Bill memo",
                            "label" => "bill_memo"
                        ),
                        array(
                            "name" => "Purchase return",
                            "label" => "bill_return"
                        ),
                        //distribution
                        array(
                            "name" => "Distribution bill",
                            "label" => "distribution_bill"
                        ),
                        array(
                            "name" => "Distributed bill",
                            "label" => "distributed_bill"
                        ),
                        array(
                            "name" => "Distributed bill memo",
                            "label" => "distributed_bill_memo"
                        ),
                        // transfer
                        array(
                            "name" => "Transfer voucher",
                            "label" => "transfer_bill"
                        ),
                        array(
                            "name" => "Received voucher",
                            "label" => "transferred_bill"
                        ),
                        array(
                            "name" => "Transferred bill memo",
                            "label" => "transferred_bill_memo"
                        ),
                        array(
                            "name" => "Return bill delete",
                            "label" => "return_bill_delete"
                        ),
                        // damage out
                        array(
                            "name" => "Damage out memo",
                            "label" => "damage_out"
                        ),


                    )
                ),
                array(
                    "name" => "Manufacture",
                    "label" => "manufacture",
                    "options" => array(
                        array(
                            "name" => "Finished goods",
                            "label" => "materials_and_finished_goods"
                        ),
                    )
                ),
                array(
                    "name" => "Order",
                    "label" => "order",
                    "options" => array(
                        array(
                            "name" => "Order",
                            "label" => "customer_order"
                        ),
                    )
                ),
                array(
                    "name" => "Receipt",
                    "label" => "receipt",
                    "options" => array(
                        array(
                            "name" => "Collection",
                            "label" => "collection"
                        ),
                        array(
                            "name" => "Payment",
                            "label" => "payment"
                        ),
                        array(
                            "name" => "Tax payment",
                            "label" => "tax_payment"
                        ),

                        array(
                            "name" => "Receipt memo",
                            "label" => "receipt_memo"
                        ),


                    )
                ),
                array(
                    "name" => "Service",
                    "label" => "service",
                    "options" => array(
                        array(
                            "name" => "One time service",
                            "label" => "one_time_service"
                        ),
                        array(
                            "name" => "Recurring service",
                            "label" => "recurring_service"
                        ),
                        array(
                            "name" => "Service memo",
                            "label" => "service_memo"
                        ),
                        array(
                            "name" => "Prescription",
                            "label" => "prescription"
                        ),


                    )
                ),
                array(
                    "name" => "SMS",
                    "label" => "sms",
                    "options" => array(
                        array(
                            "name" => "Recharge",
                            "label" => "sms_recharge"
                        ),
                        array(
                            "name" => "Send sms",
                            "label" => "send_sms"
                        ),

                        array(
                            "name" => "SMS memo",
                            "label" => "sms_memo"
                        ),


                    )
                ),
                array(
                    "name" => "Wallet",
                    "label" => "wallet",
                    "options" => array(
                        array(
                            "name" => "Recharge",
                            "label" => "wallet_recharge"
                        ),
                        array(
                            "name" => "Send sms",
                            "label" => "send_sms"
                        ),

                        array(
                            "name" => "Wallet memo",
                            "label" => "wallet_memo"
                        ),


                    )
                ),



                array(
                    "name" => "Branch item",
                    "label" => "branch_item",
                    "options" => array(
                        array(
                            "name" => "Stock increment",
                            "label" => "stock_increment"
                        ),

                    )
                ),
                array(
                    "name" => "Customer vendor item",
                    "label" => "customer_vendor_item",
                    "options" => array(
                        array(
                            "name" => "Stock increment",
                            "label" => "customer_vendor_stock_increment"
                        ),

                    )
                ),

                array(
                    "name" => "Bank cash",
                    "label" => "bank_cash",
                    "options" => array(
                        array(
                            "name" => "Initial balance",
                            "label" => "initial_balance"
                        ),
                    )
                ),



            );

            // settings wise document type option
            $retriever = new retrieve($this->connection);
            $common = new common($this->connection);
            $software_info = $retriever->software_info();
            $required_documents = $software_info['required_documents'];
            /// search in invoice and remove optional document type option
            $remove_list = array("sale_return");
            $root_index = $common->index_number_in_array($data,"label","invoice");
            if (strlen($root_index)){
                foreach ($remove_list as $key){
                    if (!$required_documents[$key]){
                        $options = $data[$root_index]['options'];
                        $option_index = $common->index_number_in_array($options,"label",$key);
                        if (strlen($option_index)){
                            array_splice($data[$root_index]['options'],$option_index,1);
                        }
                    }

                }
            }
            /// search in bill and remove optional document type option
            $remove_list = array("bill_return");
            $root_index = $common->index_number_in_array($data,"label","bill");
            if (strlen($root_index)){
                foreach ($remove_list as $key){
                    if (!$required_documents[$key]){
                        $options = $data[$root_index]['options'];
                        $option_index = $common->index_number_in_array($options,"label",$key);
                        if (strlen($option_index)){
                            array_splice($data[$root_index]['options'],$option_index,1);
                        }
                    }

                }
            }

            $remove_list = array();
            if (!$required_documents['distribution_bill']){
                $remove_list = array_merge($remove_list,array(
                    "distribution_bill",
                    "distributed_bill",
                    "distributed_bill_memo",
                ));
            }
            if (!$required_documents['transfer_bill']){
                $remove_list = array_merge($remove_list,array(
                    "transfer_bill",
                    "transferred_bill",
                    "transferred_bill_memo",
                ));
            }

            $root_index = $common->index_number_in_array($data,"label","bill");
            if (strlen($root_index)){
                foreach ($remove_list as $key){
                    $options = $data[$root_index]['options'];
                    $option_index = $common->index_number_in_array($options,"label",$key);
                    if (strlen($option_index)){
                        array_splice($data[$root_index]['options'],$option_index,1);
                    }

                }
            }


            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }
        }
        function cron_types($type=""){
            $data = array(
                array(
                    "name" => "Recurring service",
                    "label" => "recurring_service",
                    "icon" => "<i class='material-icons'>assignment</i>",
                ),
                array(
                    "name" => "Service notification",
                    "label" => "service_notification",
                    "icon" => "<i class='material-icons'>warning</i>",
                ),
                array(
                    "name" => "Due notification",
                    "label" => "due_notification",
                    "icon" => "<i class='material-icons'>notification_important</i>",
                ),
            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }
        }
        function invoice_status($type="",$all_data=false){
            $data = array(
                array(
                    "name" => "Pickup requested",
                    "label" => "pickup_requested",
                    "next" => "",
                    "icon" => "add_task"
                ),
                array(
                    "name" => "Picked",
                    "label" => "picked",
                    "next" => "received",
                    "icon" => "pin_drop"
                ),
                array(
                    "name" => "Received",
                    "label" => "received",
                    "next" => "shipped",
                    "icon" => "add_task"
                ),
                array(
                    "name" => "Shipped",
                    "label" => "shipped",
                    "next" => "",
                    "icon" => "local_shipping"
                ),
                array(
                    "name" => "Delivered",
                    "label" => "delivered",
                    "next" => "",
                    "icon" => "assignment_turned_in"
                ),
                array(
                    "name" => "Payment",
                    "label" => "payment",
                    "next" => "",
                    "icon" => "payment"
                ),

                array(
                    "name" => "Return",
                    "label" => "return",
                    "next" => "",
                    "icon" => "keyboard_return"
                ),


            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                if ($all_data){
                    return $data;
                }
                else{
                    return array();
                }

            }
        }


        function document_type_option_name($document_type,$type_option){
            $result = "";
            $document_type_info = $this->document_types($document_type);
            if ($document_type_info){
                $options = $document_type_info['options'];
                $keys = array(
                    "label"=> $type_option
                );
                $option_info = $this->filter_in_array($options,$keys,false);
                if ($option_info){
                    $result = $option_info['name'];
                }
            }
            return $result;
        }
        function document_type_name($document_type){
            $result = "";
            $document_type_info = $this->document_types($document_type);
            if ($document_type_info){
                $name = $document_type_info['name'];
                $result = $name;
            }
            return $result;
        }

        function document_source_name($document_type,$source_label){
            $result = "";
            $document_type_info = $this->document_source($document_type);
            if ($document_type_info){
                $options = $document_type_info['options'];
                $keys = array(
                    "label"=> $source_label
                );
                $option_info = $this->filter_in_array($options,$keys,false);
                if ($option_info){
                    $result = $option_info['name'];
                }
            }
            return $result;
        }

        // for mapping
        function document_source($type=""){
            $data = array(
                array(
                    "name" => "Invoice",
                    "label" => "invoice",
                    "options" => array(
                        array(
                            "name" => "CS net payable amount",
                            "label" => "cs_net_payable_amount"
                        ),
                        array(
                            "name" => "CS labor cost",
                            "label" => "cs_labor_cost"
                        ),

                        array(
                            "name" => "CS transport cost",
                            "label" => "cs_transport_cost"
                        ),
                        array(
                            "name" => "CS commission",
                            "label" => "cs_commission"
                        ),
                        array(
                            "name" => "Vendor commission",
                            "label" => "market_commission"
                        ),
                        array(
                            "name" => "Worker commission",
                            "label" => "worker_commission"
                        ),


                        array(
                            "name" => "CS discount",
                            "label" => "cs_discount"
                        ),
                        array(
                            "name" => "CS vat",
                            "label" => "cs_vat"
                        ),
                        array(
                            "name" => "CS vat collection",
                            "label" => "cs_vat_collection"
                        ),

                        array(
                            "name" => "CS item",
                            "label" => "cs_item"
                        ),
                        array(
                            "name" => "Courier item charge",
                            "label" => "courier_item_charge"
                        ),
                        array(
                            "name" => "Vendor courier item charge",
                            "label" => "vendor_courier_item_charge"
                        ),
                        array(
                            "name" => "Courier item rate",
                            "label" => "courier_item_rate"
                        ),
                        array(
                            "name" => "Vendor courier item rate",
                            "label" => "vendor_courier_item_rate"
                        ),
                        array(
                            "name" => "Courier return charge",
                            "label" => "courier_return_charge"
                        ),
                        array(
                            "name" => "Vendor courier return charge",
                            "label" => "vendor_courier_return_charge"
                        ),






                        array(
                            "name" => "CS cash back",
                            "label" => "cs_cash_back"
                        ),

                        array(
                            "name" => "CS stock item",
                            "label" => "cs_stock_item"
                        ),
                        array(
                            "name" => "CS reserve stock item",
                            "label" => "cs_reserve_stock_item"
                        ),
                        array(
                            "name" => "CS reserve open stock item",
                            "label" => "cs_reserve_open_stock_item"
                        ),



                        array(
                            "name" => "CS actual total amount",
                            "label" => "cs_actual_total_amount"
                        ),
                        array(
                            "name" => "CS total purchase price",
                            "label" => "cs_total_purchase_price"
                        ),
                        array(
                            "name" => "Collection",   ///// with bank cash
                            "label" => "collection"
                        ),
                        array(
                            "name" => "Vendor collection",
                            "label" => "vendor_collection"
                        ),

                        array(
                            "name" => "Self account collection",/// with bank cash
                            "label" => "self_account_collection"
                        ),
                        array(
                            "name" => "Cash on delivery collection",
                            "label" => "cash_on_delivery_collection" ///// with back cash
                        ),
                        array(
                            "name" => "Cash on delivery vendor collection",
                            "label" => "cash_on_delivery_vendor_collection"
                        ),




                        array(
                            "name" => "Return net payable amount",
                            "label" => "return_net_payable_amount"
                        ),
                        array(
                            "name" => "Return item",
                            "label" => "return_item"
                        ),
                        array(
                            "name" => "Return stock item",
                            "label" => "return_stock_item"
                        ),

                        array(
                            "name" => "Return fine",
                            "label" => "return_fine"
                        ),

                        array(
                            "name" => "Return payment",
                            "label" => "return_payment"
                        ),
                        array(
                            "name" => "Return actual total amount",
                            "label" => "return_actual_total_amount"
                        ),
                        array(
                            "name" => "Return round amount",
                            "label" => "return_round_amount"
                        ),

                        array(
                            "name" => "CS round amount",
                            "label" => "cs_round_amount"
                        ),
                        array(
                            "name" => "Delivery change balance",
                            "label" => "delivery_change_balance"
                        ),
                        array(
                            "name" => "Delivery change item",
                            "label" => "delivery_change_item"
                        ),
                        array(
                            "name" => "Delivery change new item",
                            "label" => "delivery_change_new_item"
                        ),
                        array(
                            "name" => "Delivery change stock item",
                            "label" => "delivery_change_stock_item"
                        ),
                        array(
                            "name" => "Delivery change stock new item",
                            "label" => "delivery_change_stock_new_item"
                        ),


                        array(
                            "name" => "Undelivered cancel net payable amount",
                            "label" => "cancel_net_payable_amount"
                        ),
                        array(
                            "name" => "Undelivered round amount",
                            "label" => "cancel_round_amount"
                        ),


                        array(
                            "name" => "Undelivered cancel item",
                            "label" => "undelivered_cancel_item"
                        ),




                    )
                ),

                array(
                    "name" => "Bill",
                    "label" => "bill",
                    "options" => array(
                        array(
                            "name" => "CB net payable amount",
                            "label" => "cb_net_payable_amount"
                        ),
                        array(
                            "name" => "CB labor cost",
                            "label" => "cb_labor_cost"
                        ),
                        array(
                            "name" => "CB transport cost",
                            "label" => "cb_transport_cost"
                        ),
                        array(
                            "name" => "CB commission",
                            "label" => "cb_commission"
                        ),
                        array(
                            "name" => "CB discount",
                            "label" => "cb_discount"
                        ),
                        array(
                            "name" => "CB vat",
                            "label" => "cb_vat"
                        ),
                        array(
                            "name" => "CB vat payment",
                            "label" => "cb_vat_collection"
                        ),
                        array(
                            "name" => "CB item",
                            "label" => "cb_item"
                        ),
                        array(
                            "name" => "CB stock item",
                            "label" => "cb_stock_item"
                        ),

                        array(
                            "name" => "CB actual total amount",
                            "label" => "cb_actual_total_amount"
                        ),

                        array(
                            "name" => "Payment",
                            "label" => "payment" /// with bank cash
                        ),
                        array(
                            "name" => "Self account payment",
                            "label" => "self_account_payment" /// with bank cash
                        ),

                        array(
                            "name" => "Return net payable amount",
                            "label" => "return_net_payable_amount"
                        ),

                        array(
                            "name" => "Return item",
                            "label" => "return_item"
                        ),
                        array(
                            "name" => "Return stock item",
                            "label" => "return_stock_item"
                        ),
                        array(
                            "name" => "Return fine",
                            "label" => "return_fine"
                        ),

                        array(
                            "name" => "Return collection",
                            "label" => "return_collection"
                        ),
                        array(
                            "name" => "Return actual total amount",
                            "label" => "return_actual_total_amount"
                        ),
                        array(
                            "name" => "Return round amount",
                            "label" => "return_round_amount"
                        ),
                        array(
                            "name" => "CB round amount",
                            "label" => "cb_round_amount"
                        ),

                        ///// distribution bill which means from
                        array(
                            "name" => "DN net payable amount",
                            "label" => "dn_net_payable_amount"
                        ),
                        array(
                            "name" => "DN round amount",
                            "label" => "dn_round_amount"
                        ),
                        array(
                            "name" => "DN purchase rate net payable amount",
                            "label" => "dn_purchase_rate_net_payable_amount"
                        ),
                        array(
                            "name" => "DN purchase rate round amount",
                            "label" => "dn_purchase_rate_round_amount"
                        ),
                        array(
                            "name" => "DN item",
                            "label" => "dn_item"
                        ),
                        array(
                            "name" => "DN stock item",
                            "label" => "dn_stock_item"
                        ),

                        ///// distributed bill which means to
                        array(
                            "name" => "DT net payable amount",
                            "label" => "dt_net_payable_amount"
                        ),
                        array(
                            "name" => "DT round amount",
                            "label" => "dt_round_amount"
                        ),
                        array(
                            "name" => "DT purchase rate net payable amount",
                            "label" => "dt_purchase_rate_net_payable_amount"
                        ),
                        array(
                            "name" => "DT purchase rate round amount",
                            "label" => "dt_purchase_rate_round_amount"
                        ),

                        array(
                            "name" => "DT item",
                            "label" => "dt_item"
                        ),
                        array(
                            "name" => "DT stock item",
                            "label" => "dt_stock_item"
                        ),

                        array(
                            "name" => "Distributed bill payment",
                            "label" => "distributed_bill_payment"
                        ),
                        array(
                            "name" => "Distribution bill payment",
                            "label" => "distribution_bill_payment"
                        ),

                        ///// transfer bill which means from
                        array(
                            "name" => "TB net payable amount",
                            "label" => "tb_net_payable_amount"
                        ),
                        array(
                            "name" => "TB round amount",
                            "label" => "tb_round_amount"
                        ),

                        array(
                            "name" => "TB item",
                            "label" => "tb_item"
                        ),
                        array(
                            "name" => "TB stock item",
                            "label" => "tb_stock_item"
                        ),
                        array(
                            "name" => "TB transport cost",
                            "label" => "tb_transport_cost"
                        ),


                        ///// transferred bill which means to
                        array(
                            "name" => "TDB net payable amount",
                            "label" => "tdb_net_payable_amount"
                        ),
                        array(
                            "name" => "TDB round amount",
                            "label" => "tdb_round_amount"
                        ),

                        array(
                            "name" => "TDB item",
                            "label" => "tdb_item"
                        ),
                        array(
                            "name" => "TDB stock item",
                            "label" => "tdb_stock_item"
                        ),
                        array(
                            "name" => "TDB transport cost",
                            "label" => "tdb_transport_cost"
                        ),



                        array(
                            "name" => "Transferred bill payment",
                            "label" => "transferred_bill_payment"
                        ),
                        array(
                            "name" => "Transfer bill payment",
                            "label" => "transfer_bill_payment"
                        ),

                        array(
                            "name" => "Damage stock",
                            "label" => "damage_stock"
                        ),

                    )
                ),
                array(
                    "name" => "Manufacture",
                    "label" => "manufacture",
                    "options" => array(
                        array(
                            "name" => "Raw materials stock",
                            "label" => "raw_materials_stock"
                        ),
                        array(
                            "name" => "Raw materials",
                            "label" => "raw_materials"
                        ),

                        array(
                            "name" => "Finished goods stock",
                            "label" => "finished_goods_stock"
                        ),
                        array(
                            "name" => "Finished goods",
                            "label" => "finished_goods"
                        ),

                    )
                ),
                array(
                    "name" => "Branch item",
                    "label" => "branch_item",
                    "options" => array(
                        array(
                            "name" => "Stock increment",
                            "label" => "stock_increment"
                        ),
                        array(
                            "name" => "Amount",
                            "label" => "amount"
                        ),


                    )
                ),
                array(
                    "name" => "Customer vendor item",
                    "label" => "customer_vendor_item",
                    "options" => array(
                        array(
                            "name" => "Stock increment",
                            "label" => "stock_increment"
                        ),
                        array(
                            "name" => "Amount",
                            "label" => "amount"
                        ),


                    )
                ),
                array(
                    "name" => "Recognition",
                    "label" => "recognition",
                    "options" => array(
                        array(
                            "name" => "Recognition quantity",
                            "label" => "recognition_quantity"
                        ),
                        array(
                            "name" => "Stock recognition quantity", /// for stock in
                            "label" => "stock_recognition_quantity"
                        ),
                        array(
                            "name" => "Stock out recognition quantity", /// for stock out
                            "label" => "stock_out_recognition_quantity"
                        ),


                        array(
                            "name" => "Recognition extra quantity",
                            "label" => "recognition_extra_quantity"
                        ),

                        array(
                            "name" => "Amount",
                            "label" => "amount"
                        ),


                    )
                ),


                array(
                    "name" => "Bank cash",
                    "label" => "bank_cash",
                    "options" => array(
                        array(
                            "name" => "Amount",
                            "label" => "amount"
                        ),
                    )
                ),
                array(
                    "name" => "Receipt",
                    "label" => "receipt",
                    "options" => array(
                        array(
                            "name" => "Collection",
                            "label" => "collection", /// with bank cash
                            "type" => "in",
                            "category_name" => "Payment/collection"
                        ),
                        array(
                            "name" => "Payment",
                            "label" => "payment", //// with bank cash
                            "type" => "out",
                            "category_name" => "Payment/collection"
                        ),
                        array(
                            "name" => "Tax payment",
                            "label" => "tax_payment",
                            "type" => "out",
                            "category_name" => "Payment/collection"
                        ),
                        array(
                            "name" => "Customer withdrawal",
                            "label" => "customer_withdrawal",
                            "type" => "out",
                            "category_name" => "Withdrawal"
                        ),
                        array(
                            "name" => "Vendor withdrawal",
                            "label" => "vendor_withdrawal",
                            "type" => "in",
                            "category_name" => "Withdrawal"
                        ),

                    )

                ),
                array(
                    "name" => "Service",
                    "label" => "service",
                    "options" => array(
                        array(
                            "name" => "Collection",
                            "label" => "collection"
                        ),
                        array(
                            "name" => "1 Referral bonus",
                            "label" => "1_referral_bonus"
                        ),
                        array(
                            "name" => "2 Referral bonus",
                            "label" => "2_referral_bonus"
                        ),
                        array(
                            "name" => "3 Referral bonus",
                            "label" => "3_referral_bonus"
                        ),

                    )

                ),
                array(
                    "name" => "SMS",
                    "label" => "sms",
                    "options" => array(
                        array(
                            "name" => "Recharge amount",
                            "label" => "recharge_amount"
                        ),
                        array(
                            "name" => "Collection",
                            "label" => "collection"
                        ),
                    )

                ),


            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                // if document type receipt . then find out all account source types from db as document sources
                if (($type == "receipt" or $type == "service") and $filter){
                    $common = new common($this->connection);
                    $filter_options = $filter['options'];
                    $option_names = array();
                    foreach ($filter_options as $option){
                        $option_names[] = $option['name'];
                    }
                    $join_option_names = $common->sql_in_maker($option_names);

                    $sql = "as child  
                    left join map_sources as parent on child.parent_id = parent.id  
                    where child.transaction_type = :transaction_type and 
                    child.active = :active and child.source_type = :source_type and parent.name = :parent_name and 
                    child.name not in($join_option_names) 
                    ";
                    $sql_columns = "child.name,child.id,child.advance_type as type";
                    $sql_data = array(
                        ":transaction_type" => "",
                        ":parent_name" => $filter['name'],
                        ":active" => 1,
                        ":source_type" => "document",
                    );
                    $map_sources = $common->retriever("map_sources",$sql_columns,$sql,$sql_data,true);
                    foreach ($map_sources as $source){
                        $source['label'] = $source['name'];
                        $source['category_name'] = "Dynamic";
                        $filter['options'][] = $source;
                    }
                }
                return $filter;
            }
            else{
                return $data;
            }

        }

        function account_source($type=""){

            $data = array(
                array(
                    "name" => "Customer vendor",
                    "label" => "customer_vendor",
                    "options" => array(
                        array(
                            "name" => "Total transaction",
                            "label" => "total_transaction"
                        ),
                        array(
                            "name" => "Total paid amount",
                            "label" => "total_paid_amount"
                        ),
                        array(
                            "name" => "Net payable amount",
                            "label" => "net_payable_amount"
                        ),
                        array(
                            "name" => "Discount",
                            "label" => "discount"
                        ),
                        array(
                            "name" => "Vat",
                            "label" => "vat"
                        ),

                        array(
                            "name" => "Items",
                            "label" => "items"
                        ),
                        //// for distribution information,etc or credits
                        array(
                            "name" => "Total reverse transaction",
                            "label" => "total_reverse_transaction"
                        ),
                        array(
                            "name" => "Total reverse paid amount",
                            "label" => "total_reverse_paid_amount"
                        ),
                        array(
                            "name" => "Net reverse payable amount",
                            "label" => "reverse_net_payable_amount"
                        ),

                        array(
                            "name" => "Reverse items",
                            "label" => "reverse_items"
                        ),
                    )
                ),
                array(
                    "name" => "Worker",
                    "label" => "worker",
                    "options" => array(
                        array(
                            "name" => "Total transaction",
                            "label" => "total_transaction"
                        ),
                        array(
                            "name" => "Total paid amount",
                            "label" => "total_paid_amount"
                        ),
                        array(
                            "name" => "Net payable amount",
                            "label" => "net_payable_amount"
                        ),
                        array(
                            "name" => "General discount",
                            "label" => "general_discount"
                        ),
                        array(
                            "name" => "Special discount",
                            "label" => "special_discount"
                        ),

                        array(
                            "name" => "Items",
                            "label" => "items"
                        ),
                    )
                ),
                array(
                    "name" => "Admin",
                    "label" => "admin",
                    "options" => array(
                        array(
                            "name" => "Total transaction",
                            "label" => "total_transaction"
                        ),
                    )
                ),
                array(
                    "name" => "System designer",
                    "label" => "system_designer",
                    "options" => array(
                        array(
                            "name" => "Total transaction",
                            "label" => "total_transaction"
                        ),
                    )
                ),

            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }
        }
        function price_calculation_requirement(){
            $list = array(
                array(
                    "label" => "branch",
                    "name" => "Business Address (branch)",
                    "range" => array(
                        "min" => 1,
                        "max" => 50,
                        "from" => 1,
                    ),
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 2,
                    "charge_from" => 2 /// its mean 1 quantity free then charge by rate
                ),
                array(
                    "label" => "admin",
                    "name" => "Admin User",
                    "range" => array(
                        "min" => 1,
                        "max" => 50,
                        "from" => 1,
                    ),
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 1,
                    "charge_from" => 2,
                ),
                array(
                    "label" => "accounting_and_inventory",
                    "name" => "Accounting + Inventory",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 2
                ),
                array(
                    "label" => "invoice_per_month",
                    "name" => "Invoice Per / Month",
                    "range" => array(
                        "min" => 1,
                        "max" => 500,
                        "from" => 50,
                    ),
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 1,
                    "charge_from" => 2
                ),
                array(
                    "label" => "pos",
                    "name" => "POS",
                    "range" => array(
                        "min" => 1,
                        "max" => 50,
                        "from" => 1,
                    ),
                    "default_amount" => 1,
                    "required" => 0,
                    "rate" => 1,
                    "charge_from" => 2
                ),
                array(
                    "label" => "push_pull_notification",
                    "name" => "Push pull notification by system",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 2
                ),
                array(
                    "label" => "reports",
                    "name" => "Reports",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 2
                ),
                array(
                    "label" => "customer_support",
                    "name" => "24/7 Customer support { live - phone/chat + Video tutorial }",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 2
                ),
                array(
                    "label" => "web_app_and_mobile_app",
                    "name" => "Web Apps + Mobile Apps - PWA",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 1
                ),
                array(
                    "label" => "any_time_backup",
                    "name" => "Any time data backup",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 1
                ),
                array(
                    "label" => "google_review",
                    "name" => "1 Google review must",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 1
                ),
                array(
                    "label" => "share_must",
                    "name" => "Share must within per (7+1) working days",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 1,
                    "rate" => 0,
                    "charge_from" => 1
                ),
                array(
                    "label" => "manufacturing",
                    "name" => "Manufacturing",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 0,
                    "rate" => 15,
                    "charge_from" => 1
                ),
                array(
                    "label" => "payroll_and_hr_and_crm",
                    "name" => "Payroll + HR + CRM",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 0,
                    "rate" => 4,
                    "charge_from" => 1
                ),
                array(
                    "label" => "custom_domain",
                    "name" => "Custom Domain",
                    "range" => 0,
                    "default_amount" => 1,
                    "required" => 0,
                    "rate" => 1,
                    "charge_from" => 1
                ),
                array(
                    "label" => "bulk_push_pull_notification",
                    "name" => "1K ~ Push pull notification by promotion",
                    "range" => array(
                        "min" => 1000,
                        "max" => 50000,
                        "from" => 1000,
                    ),
                    "default_amount" => 1,
                    "required" => 0,
                    "rate" => 1,
                    "charge_from" => 1
                ),

            );

            $common = new common($this->connection);
            $finds = $common->retriever("price_plans","*","",array(),true);
            foreach ($list as $index => $item){
                $label = $item['label'];
                $filter = $this->filter_in_array($finds,array(
                    "label" => $label
                ),false);
                if ($filter){
                    $new_update = array(
                        "name" => $filter['name'],
                        "rate" => $common->number($filter['rate']),
                        "required" => $common->number($filter['required']),
                        "default_amount" => $common->number($filter['default_amount']),
                        "charge_from" => $common->number($filter['charge_from']),
                        "range" => 0,
                    );
                    if ($filter['range_option']){
                        $new_update['range'] = array(
                            "min" => $filter['min'],
                            "max" => $filter['max'],
                            "from" => $filter['start_from'],
                        );
                    }
                    $list[$index] = array_merge($item,$new_update);
                }
            }
            return $list;
        }

        function bank_cash_types($type=""){
            $data = array(
                array(
                    "name" => "Bank",
                    "label" => "bank",
                ),
                array(
                    "name" => "Mobile bank",
                    "label" => "mobile_bank",
                ),
                array(
                    "name" => "Cash",
                    "label" => "cash",
                ),
                array(
                    "name" => "Wallet",
                    "label" => "self",
                ),
                array(
                    "name" => "Cash on delivery",
                    "label" => "cash_on_delivery",
                ),


            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }
        }
        function payment_modes($type=""){
            $data = array(
                array(
                    "name" => "Cash",
                    "label" => "cash",
                ),
                array(
                    "name" => "Cash on delivery",
                    "label" => "cash_on_delivery",
                ),
                array(
                    "name" => "Mobile bank",
                    "label" => "mobile_bank",
                ),
                array(
                    "name" => "Bank",
                    "label" => "bank",
                ),
                array(
                    "name" => "Auto payment",
                    "label" => "auto_payment",
                ),
                array(
                    "name" => "Wallet",
                    "label" => "self",
                ),




            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }
        }


        function type_of_activities($type=""){
            $data = array(
                array(
                    "name" => "Sales invoice add",
                    "label" => "sale",
                    "icon" => "payment",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Purchase add",
                    "label" => "purchase",
                    "icon" => "payment",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Pickup",
                    "label" => "pickup",
                    "icon" => "hail",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Shipped",
                    "label" => "shipped",
                    "icon" => "hail",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Delivery",
                    "label" => "delivery",
                    "icon" => "hail",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Received",
                    "label" => "received",
                    "icon" => "hail",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),




                array(
                    "name" => "Manufacture",
                    "label" => "manufacture",
                    "icon" => "swap_horizontal_circle",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Receipt",
                    "label" => "receipt",
                    "icon" => "receipt",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Service",
                    "label" => "service",
                    "icon" => "assignment_turned_in",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "SMS recharge",
                    "label" => "sms_recharge",
                    "icon" => "assignment_turned_in",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),




//                array(
//                    "name" => "Add chemist",
//                    "label" => "add_chemist",
//                    "icon" => "add_circle_outline",
//                ),
//                array(
//                    "name" => "Edit chemist",
//                    "label" => "edit_chemist",
//                    "icon" => "create",
//                ),
                array(
                    "name" => "Promotion adjustment",
                    "label" => "item_promotion_adjustment",
                    "icon" => "create",
                    "table" => "items",
                    "column" => "id,item_id",
                ),

                array(
                    "name" => "Edit sales invoice",
                    "label" => "edit_cash_sale",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit undelivered cancel",
                    "label" => "edit_undelivered_cancel",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Edit sales return",
                    "label" => "edit_sale_return",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit purchase return",
                    "label" => "edit_bill_return",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Edit stock in",
                    "label" => "edit_stock_recognition",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit stock out",
                    "label" => "edit_stock_out_recognition",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit sale recognition",
                    "label" => "edit_sale_recognition",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Edit transfer voucher",
                    "label" => "edit_transfer_bill",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit damage out",
                    "label" => "edit_damage_out",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Edit delivery change",
                    "label" => "edit_delivery_change",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),






                array(
                    "name" => "Edit purchase ",
                    "label" => "edit_cash_bill",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Add admin",
                    "label" => "add_admin",
                    "icon" => "add_circle_outline",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Edit admin",
                    "label" => "edit_admin",
                    "icon" => "create",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Add seller",
                    "label" => "add_seller",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Edit seller",
                    "label" => "edit_seller",
                    "icon" => "create",
                ),


                array(
                    "name" => "Add system designer",
                    "label" => "add_system_designer",
                    "icon" => "add_circle_outline",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Edit system designer",
                    "label" => "edit_system_designer",
                    "icon" => "create",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),


                array(
                    "name" => "Add staff",
                    "label" => "add_worker",
                    "icon" => "add_circle_outline",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Edit staff",
                    "label" => "edit_worker",
                    "icon" => "create",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Add item",
                    "label" => "add_item",
                    "icon" => "add_circle_outline",
                    "table" => "items",
                    "column" => "id,item_id",
                ),
                array(
                    "name" => "Add ",
                    "label" => "add_drug",
                    "icon" => "add_circle_outline",
                    "table" => "items",
                    "column" => "id,item_id",
                ),

                array(
                    "name" => "Edit item",
                    "label" => "edit_item",
                    "icon" => "create",
                    "table" => "items",
                    "column" => "id,item_id",
                ),
                array(
                    "name" => "Add vendor",
                    "label" => "add_vendor",
                    "icon" => "add_circle_outline",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Edit vendor",
                    "label" => "edit_vendor",
                    "icon" => "create",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Add customer",
                    "label" => "add_customer",
                    "icon" => "add_circle_outline",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Edit customer",
                    "label" => "edit_customer",
                    "icon" => "create",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Add business category",
                    "label" => "add_business_category",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add accounts map",
                    "label" => "add_accounts_map",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add accounts category",
                    "label" => "add_accounts_category",
                    "icon" => "add_circle_outline",
                ),

                array(
                    "name" => "Add accounts type",
                    "label" => "add_accounts_type",
                    "icon" => "add_circle_outline",
                ),

                array(
                    "name" => "Edit business category",
                    "label" => "edit_business_category",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit account map",
                    "label" => "edit_accounts_map",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit account category",
                    "label" => "edit_accounts_category",
                    "icon" => "create",
                ),
                array(
                    "name" => "Domain adjustment",
                    "label" => "domain_adjustment",
                    "icon" => "create",
                ),



                array(
                    "name" => "Change software title",
                    "label" => "change_software_title",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software accounts map",
                    "label" => "change_software_business_type_id",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software about page custom price logo",
                    "label" => "change_software_about_page_custom_price_logo",
                    "icon" => "create",
                ),


                array(
                    "name" => "Change software currency",
                    "label" => "change_software_currency",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software time zone",
                    "label" => "change_software_time_zone",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software time format",
                    "label" => "change_software_time_format",
                    "icon" => "create",
                ),

                array(
                    "name" => "Change software logo",
                    "label" => "change_software_logo",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software favicon",
                    "label" => "change_software_favicon",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change construction mode",
                    "label" => "change_software_construction_mode",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software email",
                    "label" => "change_software_email",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software company name",
                    "label" => "change_software_company_name",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software HTTPS mode",
                    "label" => "change_software_https",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software host manager",
                    "label" => "change_software_host_manager",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software production mode",
                    "label" => "change_software_production_mode",
                    "icon" => "create",
                ),


                array(
                    "name" => "Change software login banner",
                    "label" => "change_software_login_banner",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software share description",
                    "label" => "change_software_share_description",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software share image",
                    "label" => "change_software_share_image",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software company db prefix",
                    "label" => "change_software_company_db_prefix",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software recurring service switch",
                    "label" => "change_software_recurring_service",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software service notification switch",
                    "label" => "change_software_service_notification",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software due notification switch",
                    "label" => "change_software_due_notification",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software service notification template",
                    "label" => "change_software_service_notification_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software due notification template",
                    "label" => "change_software_due_notification_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software document create template",
                    "label" => "change_software_document_created_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software due alert template",
                    "label" => "change_software_due_alert_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software payment confirmation template",
                    "label" => "change_software_payment_confirmation_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software service sms template",
                    "label" => "change_software_service_sms_template",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software invoice sms template",
                    "label" => "change_software_invoice_sms_template",
                    "icon" => "create",
                ),

                array(
                    "name" => "Change referral bonus values",
                    "label" => "change_software_referral_bonus",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software sms settings",
                    "label" => "change_software_sms",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software multiple branch ",
                    "label" => "change_software_multiple_branch",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software invoice bill options ",
                    "label" => "change_software_invoice_bill_options",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software service ",
                    "label" => "change_software_service",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change required documents ",
                    "label" => "change_software_required_documents",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change document authorization ",
                    "label" => "change_software_document_authorization",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change POS switch ",
                    "label" => "change_software_pos",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change POS print width ",
                    "label" => "change_software_pos_print_width",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change POS print notes ",
                    "label" => "change_software_pos_print_notes",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change POS print logo ",
                    "label" => "change_software_pos_print_logo",
                    "icon" => "create",
                ),


                array(
                    "name" => "Change about page seo content ",
                    "label" => "change_software_about_page_seo",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page rsc content ",
                    "label" => "change_software_about_page_rsc",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page attention ",
                    "label" => "change_software_about_page_attention",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page form heading ",
                    "label" => "change_software_about_page_form_heading",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page price plan heading ",
                    "label" => "change_software_about_page_price_plan_heading",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page default price plan ",
                    "label" => "change_software_about_page_default_price_plan",
                    "icon" => "create",
                ),




                array(
                    "name" => "Change about page banner background ",
                    "label" => "change_software_about_page_banner_bg",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page faq image ",
                    "label" => "change_software_about_page_faq_image",
                    "icon" => "create",
                ),

                array(
                    "name" => "Change about page socials ",
                    "label" => "change_software_about_page_socials",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page footer links ",
                    "label" => "change_software_about_page_footer_links",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page script ",
                    "label" => "change_software_about_page_script",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change about page script ",
                    "label" => "change_software_about_page_script",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software offline setting ",
                    "label" => "change_software_offline",
                    "icon" => "create",
                ),
                array(
                    "name" => "Change software cash equivalent accounts heads ",
                    "label" => "change_software_cash_equivalent_accounts_heads",
                    "icon" => "create",
                ),




                array(
                    "name" => "Add account source",
                    "label" => "add_account_source",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Edit document source",
                    "label" => "edit_document_source",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit account source",
                    "label" => "edit_account_source",
                    "icon" => "create",
                ),
                array(
                    "name" => "Transaction method adjustment",
                    "label" => "transaction_method_adjustment",
                    "icon" => "create",
                ),


                array(
                    "name" => "Delete account source",
                    "label" => "delete_account_source",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Add document source",
                    "label" => "add_document_source",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Delete document source",
                    "label" => "delete_document_source",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Account mapping",
                    "label" => "accounts_mapping",
                    "icon" => "pin_drop",
                ),
                array(
                    "name" => "Add batch",
                    "label" => "add_batch",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Batch quantity increment",
                    "label" => "batch_increment",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add new feature",
                    "label" => "add_new_feature",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add new qna",
                    "label" => "add_new_qna",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add new video",
                    "label" => "add_new_video",
                    "icon" => "add_circle_outline",
                ),

                array(
                    "name" => "Add new price plan",
                    "label" => "add_new_price_plan",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add dynamic page",
                    "label" => "add_dynamic_page",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add video",
                    "label" => "add_video",
                    "icon" => "add_circle_outline",
                ),





                array(
                    "name" => "Edit feature",
                    "label" => "edit_feature",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit dynamic page",
                    "label" => "edit_dynamic_page",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit video",
                    "label" => "edit_video",
                    "icon" => "create",
                ),


                array(
                    "name" => "Edit price plan",
                    "label" => "edit_price_plan",
                    "icon" => "create",
                ),

                array(
                    "name" => "Edit qna",
                    "label" => "edit_qna",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit about page video",
                    "label" => "edit_about_page_video",
                    "icon" => "create",
                ),



                array(
                    "name" => "Add new team member",
                    "label" => "add_new_team_member",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Edit team member",
                    "label" => "edit_team_member",
                    "icon" => "create",
                ),




                array(
                    "name" => "Position manage",
                    "label" => "position_manage",
                    "icon" => "folder_shared",
                ),
                array(
                    "name" => "Position manage with clear",
                    "label" => "position_manage_clear",
                    "icon" => "folder_shared",
                ),

                array(
                    "name" => "Delete an admin",
                    "label" => "delete_admin",
                    "icon" => "delete_forever",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Delete a system designer",
                    "label" => "delete_system_designer",
                    "icon" => "delete_forever",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Delete a staff",
                    "label" => "delete_worker",
                    "icon" => "delete_forever",
                    "table" => "controllers",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Delete a item",
                    "label" => "delete_item",
                    "icon" => "delete_forever",
                    "table" => "items",
                    "column" => "id,item_id",
                ),
                array(
                    "name" => "Delete a raw item",
                    "label" => "delete_raw_item",
                    "icon" => "delete_forever",
                ),

                array(
                    "name" => "Delete a chemist",
                    "label" => "delete_chemist",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Delete a vendor",
                    "label" => "delete_vendor",
                    "icon" => "delete_forever",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),
                array(
                    "name" => "Delete a customer",
                    "label" => "delete_customer",
                    "icon" => "delete_forever",
                    "table" => "customer_vendors",
                    "column" => "id,user_id",
                ),

                array(
                    "name" => "Delete a batch",
                    "label" => "delete_batch",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Delete a cash sale document",
                    "label" => "delete_cash_sale",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete a courier document",
                    "label" => "delete_courier",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Delete a prescription",
                    "label" => "delete_prescription",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Delete a cash bill document",
                    "label" => "delete_cash_bill",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete delivery change document",
                    "label" => "delete_delivery_change",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Delete a gdn document",
                    "label" => "delete_gdn",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete receipt collection",
                    "label" => "delete_collection",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete receipt payment",
                    "label" => "delete_payment",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete one time service",
                    "label" => "delete_one_time_service",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete recurring service",
                    "label" => "delete_recurring_service",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete bill return",
                    "label" => "delete_bill_return",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete sale return",
                    "label" => "delete_sale_return",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete delivery challan",
                    "label" => "delete_delivery_challan",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete damage out",
                    "label" => "delete_damage_out",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete stock recognition",
                    "label" => "delete_stock_recognition",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delete stock out recognition",
                    "label" => "delete_stock_out_recognition",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),

                array(
                    "name" => "Delete sale recognition",
                    "label" => "delete_sale_recognition",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),




                array(
                    "name" => "Delete sms recharge",
                    "label" => "delete_sms_recharge",
                    "icon" => "delete_forever",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),





                array(
                    "name" => "Invoice payment",
                    "label" => "invoice_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Sale return payment",
                    "label" => "sale_return_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Bill return payment",
                    "label" => "bill_return_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Distributed bill payment",
                    "label" => "distributed_bill_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Transferred bill payment",
                    "label" => "transferred_bill_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Payment",
                    "label" => "payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Collection",
                    "label" => "collection",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Service payment",
                    "label" => "service_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Sms recharge payment",
                    "label" => "sms_recharge_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Tax payment",
                    "label" => "tax_payment",
                    "icon" => "credit_card",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),



                array(
                    "name" => "Cancel bank reconciliation",
                    "label" => "cancel_bank_reconciliation",
                    "icon" => "cancel_presentation",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),
                array(
                    "name" => "Accept bank reconciliation",
                    "label" => "accept_bank_reconciliation",
                    "icon" => "done",
                    "table" => "payment_requests",
                    "column" => "id,document_row_id",
                ),

                array(
                    "name" => "Cancel appointment",
                    "label" => "cancel_appointment",
                    "icon" => "cancel_presentation",
                ),
                array(
                    "name" => "Done appointment",
                    "label" => "done_appointment",
                    "icon" => "done",
                ),
                array(
                    "name" => "Cancel requisition",
                    "label" => "cancel_recognition",
                    "icon" => "cancel_presentation",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Done requisition",
                    "label" => "done_recognition",
                    "icon" => "done",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Invoice authorize",
                    "label" => "invoice_authorize",
                    "icon" => "gavel",
                ),
                array(
                    "name" => "Document authorize",
                    "label" => "document_authorize",
                    "icon" => "gavel",
                ),
                array(
                    "name" => "Document check",
                    "label" => "document_check",
                    "icon" => "gavel",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Document check update",
                    "label" => "document_check_update",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),



                array(
                    "name" => "Add bank cash",
                    "label" => "add_bank_cash",
                    "icon" => "add_circle_outline",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Edit bank cash",
                    "label" => "edit_bank_cash",
                    "icon" => "create",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Bank cash initial balance",
                    "label" => "bank_cash_initial_balance",
                    "icon" => "how_to_vote",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Sale return",
                    "label" => "sale_return",
                    "icon" => "undo",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Delete bank cash",
                    "label" => "delete_bank_cash",
                    "icon" => "delete_forever",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Delete accounts map",
                    "label" => "delete_accounts_map",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Delete accounts category",
                    "label" => "delete_accounts_category",
                    "icon" => "delete_forever",
                ),

                array(
                    "name" => "Add branch",
                    "label" => "add_branch",
                    "icon" => "add_circle_outline",
                    "table" => "branches",
                    "column" => "id,branch_id",
                ),
                array(
                    "name" => "Add showroom",
                    "label" => "add_show_room",
                    "icon" => "add_circle_outline",
                    "table" => "show_rooms",
                    "column" => "id,show_room_id",
                ),

                array(
                    "name" => "Edit branch",
                    "label" => "edit_branch",
                    "icon" => "create",
                    "table" => "branches",
                    "column" => "id,branch_id",
                ),
                array(
                    "name" => "Edit showroom",
                    "label" => "edit_show_room",
                    "icon" => "create",
                    "table" => "show_rooms",
                    "column" => "id,show_room_id",
                ),

                array(
                    "name" => "Delete branch",
                    "label" => "delete_branch",
                    "icon" => "delete_forever",
                    "table" => "branches",
                    "column" => "id,branch_id",
                ),
                array(
                    "name" => "Delete showroom",
                    "label" => "delete_show_room",
                    "icon" => "delete_forever",
                    "table" => "show_rooms",
                    "column" => "id,show_room_id",
                ),


                array(
                    "name" => "Add transport",
                    "label" => "add_transport",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add courier",
                    "label" => "add_courier",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add product section",
                    "label" => "add_product_section",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add slider",
                    "label" => "add_slider",
                    "icon" => "add_circle_outline",
                ),

                array(
                    "name" => "Add product section block",
                    "label" => "add_product_section_block",
                    "icon" => "add_circle_outline",
                ),


                array(
                    "name" => "Add courier pricing rule",
                    "label" => "add_courier_pricing_rule",
                    "icon" => "add_circle_outline",
                ),


                array(
                    "name" => "Edit transport",
                    "label" => "edit_transport",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit slider",
                    "label" => "edit_slider",
                    "icon" => "create",
                ),

                array(
                    "name" => "Edit courier",
                    "label" => "edit_courier",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit product section",
                    "label" => "edit_product_section",
                    "icon" => "create",
                ),
                array(
                    "name" => "Edit product section block",
                    "label" => "edit_product_section_block",
                    "icon" => "create",
                ),




                array(
                    "name" => "Edit courier pricing rule",
                    "label" => "edit_courier_pricing_rule",
                    "icon" => "create",
                ),

                array(
                    "name" => "Delete transport",
                    "label" => "delete_transport",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Add special item",
                    "label" => "add_special_item",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Add requisition",
                    "label" => "add_recognition",
                    "icon" => "add_circle_outline",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Add delivery change",
                    "label" => "add_delivery_change",
                    "icon" => "add_circle_outline",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Cancel undelivered",
                    "label" => "cancel_undelivered",
                    "icon" => "clear",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),



                array(
                    "name" => "Edit special item",
                    "label" => "edit_special_item",
                    "icon" => "create",

                ),
                array(
                    "name" => "Sale adjustment",
                    "label" => "invoice_adjustment",
                    "icon" => "create",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),
                array(
                    "name" => "Delivery challan",
                    "label" => "delivery_challan",
                    "icon" => "local_shipping",
                    "table" => "documents",
                    "column" => "id,document_id",
                ),


                array(
                    "name" => "Delete special item",
                    "label" => "delete_special_item",
                    "icon" => "delete_forever",

                ),
                array(
                    "name" => "Add dynamic report",
                    "label" => "add_dynamic_report",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Generate report",
                    "label" => "generate_report",
                    "icon" => "add_circle_outline",
                ),
                array(
                    "name" => "Edit dynamic report",
                    "label" => "edit_dynamic_report",
                    "icon" => "create",
                ),
                array(
                    "name" => "Bank cash permission off",
                    "label" => "bank_cash_permission_off",
                    "icon" => "check_box_outline_blank",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Bank cash permission on",
                    "label" => "bank_cash_permission_on",
                    "icon" => "check_box",
                    "table" => "bank_cashes",
                    "column" => "id,bank_id",
                ),
                array(
                    "name" => "Cron error solve",
                    "label" => "cron_error_solve",
                    "icon" => "check_box",
                ),
                array(
                    "name" => "Read notification",
                    "label" => "read_notification",
                    "icon" => "explore",
                ),


                array(
                    "name" => "Referral link share",
                    "label" => "referral_link_share",
                    "icon" => "share",
                ),
                array(
                    "name" => "Document mail send",
                    "label" => "document_mail_send",
                    "icon" => "email",
                ),








            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }

        }
        function types_of_delete($type=""){
            $data = array(
                array(
                    "name" => "Item",
                    "label" => "item_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Customer",
                    "label" => "customer_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Vendor",
                    "label" => "vendor_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Admin",
                    "label" => "admin_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Delivery center",
                    "label" => "branch_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Showroom",
                    "label" => "show_room_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Sales invoice",
                    "label" => "cash_sale_delete",
                    "icon" => "delete_forever",
                ),

                array(
                    "name" => "Delivery challan",
                    "label" => "delivery_challan_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Change memo",
                    "label" => "delivery_change_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Requisition voucher",
                    "label" => "sale_recognition_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Stock in voucher",
                    "label" => "stock_recognition_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Stock out voucher",
                    "label" => "stock_out_recognition_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Purchase bill",
                    "label" => "cash_bill_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Purchase return",
                    "label" => "bill_return_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Transfer voucher",
                    "label" => "transfer_bill_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Damage out memo",
                    "label" => "damage_out_delete",
                    "icon" => "delete_forever",
                ),
                array(
                    "name" => "Prescription",
                    "label" => "prescription_delete",
                    "icon" => "delete_forever",
                ),


            );
            if ($type){
                $keys = array(
                    "label" => $type
                );
                $filter = $this->filter_in_array($data,$keys,false);
                return $filter;
            }
            else{
                return $data;
            }

        }

        function estimate_worker_types($type=""){
            $data = array(
                "ROOT" => "ZSM",
                "ZSM" => "ASM",
                "ASM" => "RSM",
                "RSM" => "AM",
                "AM" => "MPO"
            );
            if (!$type){
                return $data;
            }
            if (isset($data[$type])){
                return $data[$type];
            }
            else{
                return false;
            }


        }

        function filter_in_array($list,$filter_keys,$list_data=true,$negative=false,$original_index=false,$lower_string = false){
            $get_data = array_filter($list,function ($item) use($filter_keys,$list_data,$negative,$original_index,$lower_string){
                $key_count = count(array_keys($filter_keys));
                $true_count = 0;
                foreach ($filter_keys as $key => $value){
                    if ($negative){
                        if (isset($item[$key])){
                            if ($lower_string){
                                if (gettype($item[$key]) == 'string'){
                                    if (strtolower($item[$key]) != strtolower($value)){
                                        $true_count++;
                                    }
                                }
                                else{
                                    if ($item[$key] != $value){
                                        $true_count++;
                                    }
                                }
                            }
                            else{
                                if ($item[$key] != $value){
                                    $true_count++;
                                }
                            }


                        }
                        else{
                            $true_count++;
                        }

                    }
                    else{
                        if (isset($item[$key])){
                            if ($lower_string){
                                if (gettype($item[$key]) == 'string'){
                                    if (strtolower($item[$key]) == strtolower($value)){
                                        $true_count++;
                                    }
                                }
                                else{
                                    if ($item[$key] == $value){
                                        $true_count++;
                                    }
                                }
                            }
                            else{
                                if ($item[$key] == $value){
                                    $true_count++;
                                }
                            }


                        }

                    }

                }
                if ($key_count == $true_count){
                    return true;
                }
                else{
                    return false;
                }
            });

            if (!$list_data){
                foreach ($get_data as $item){
                    return $item;
                }
            }

            if ($original_index){
                $list = $get_data;
            }
            else{
                $list = array();
                foreach($get_data as $item){
                    $list[] = $item;
                }
            }
            return $list;
        }
        function estimated_access_menus($type){
            $menus = $this->menus();
            $search_array = array(
                $type => 1,
                "active" => 1
            );
            $filter = $this->filter_in_array($menus,$search_array);
            if ($filter){
                $filter = $this->filter_in_array($filter,array(
                    "id" => 1
                ),true,true);
                return $filter;
            }
            else{
                return array();
            }
        }
        function estimated_menus($type){
            $menus = $this->menus();
            $search_array = array(
                $type => 1,
                "active" => 1
            );
            $filter = $this->filter_in_array($menus,$search_array);
            if ($filter){
                return $filter;
            }
            else{
                return array();
            }
        }

        function permission_part_id($part_name){
            $data = $this->admin_permission_parts();
            $keys = array(
                "label" => $part_name
            );
            $filter = $this->filter_in_array($data,$keys,false);
            if ($filter){
                return $filter['id'];
            }
            else{
                return false;
            }
        }

        function report_templates($type=""){
            $list = array(
                array(
                    "value" => "sale_report",
                    "report_type" => "sale",
                    "name" => "Sale report",
                    "branch_switch" => 1,
                    "date_rage_switch" => 1,
                    "source_switch" => 1,
                    "source_tooltip" => "Customer",
                ),
                array(
                    "value" => "bill_report",
                    "report_type" => "bill",
                    "name" => "Purchase report",
                    "branch_switch" => 1,
                    "date_rage_switch" => 1,
                    "source_switch" => 1,
                    "source_tooltip" => "Vendor",
                ),
                array(
                    "value" => "payment_report",
                    "report_type" => "payment",
                    "name" => "Payment report",
                    "branch_switch" => 1,
                    "date_rage_switch" => 1,
                    "source_switch" => 0,
                    "source_tooltip" => "Payment type",
                ),
                array(
                    "value" => "collection_report",
                    "report_type" => "collection",
                    "name" => "Collection report",
                    "branch_switch" => 1,
                    "date_rage_switch" => 1,
                    "source_switch" => 0,
                    "source_tooltip" => "Collection type",
                ),
                array(
                    "value" => "trail_balance",
                    "report_type" => "trail_balance",
                    "name" => "Trial balance",
                    "branch_switch" => 1,
                    "date_rage_switch" => 1,
                    "source_switch" => 0,
                    "source_tooltip" => "",
                ),
            );
            if ($type){
                $keys = array(
                    "report_type" => $type
                );
                $filter = $this->filter_in_array($list,$keys,false);
                return $filter;
            }
            else{
                return $list;
            }
        }
        function pos_printer_types($type=""){
            $list = array(
                array(
                    "name" => "Cups",
                    "value" => "cups",
                    "description" => "",
                    "placeholder" => "Enter print server",
                ),
                array(
                    "name" => "Mobile bluetooth",
                    "value" => "mobile_bluetooth",
                    "description" => "",
                    "placeholder" => "",
                ),

                array(
                    "name" => "Network",
                    "value" => "network",
                    "description" => "",
                    "placeholder" => "Enter printer ip",
                ),
                array(
                    "name" => "Linux usb",
                    "value" => "linux_usb",
                    "description" => "",
                    "placeholder" => "Enter file name",
                ),
                array(
                    "name" => "Windows usb",
                    "value" => "windows_usb",
                    "description" => "",
                    "placeholder" => "Enter share name of receipt printer",
                ),
                array(
                    "name" => "Windows lpt",
                    "value" => "windows_lpt",
                    "description" => "",
                    "placeholder" => "Enter lpt",
                ),
                array(
                    "name" => "SMB",
                    "value" => "smb",
                    "description" => "",
                    "placeholder" => "Enter smb path",
                ),

            );
            if ($type){
                $keys = array(
                    "value" => $type
                );
                $filter = $this->filter_in_array($list,$keys,false);
                return $filter;
            }
            else{
                return $list;
            }
        }
    }



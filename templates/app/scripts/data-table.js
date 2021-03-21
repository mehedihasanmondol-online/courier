// data tables
app.register.controller("data_table",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.data_table_script_load(function () {
        $timeout(function () {
            Models.get_basic_info($http,$rootScope,function (basic_info) {
                let branch_id = basic_info.logged_branch_id;
                $scope.columnDefs = [];
                $scope.order = [];
                if (Models.offline_switch && Number(offline_switch)) {
                    $(window).bind('online', function () {
                        /// auto data sync when navigator is online
                        let offline_settings = Models.user_setting_by_key("offline", $rootScope);
                        if (offline_settings) {
                            if (Models.logged_user_id($rootScope) && Number(offline_settings.active)) {
                                $route.reload();
                            }
                        }
                    });
                }

                let page_name = Models.page_name($location);
                if (page_name === "items"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Items";
                    $scope.collection_name = "items";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".item-action").html();
                                let logged_user_type = Models.logged_user_type($rootScope);
                                data.logged_user_type = logged_user_type;
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Item name"
                        },
                        {
                            label:"brand_name",
                            name:"Brand name"
                        },
                        {
                            label:"model_number",
                            name:"Model number"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "drugs"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Drugs";
                    $scope.collection_name = "drugs";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".drug-action").html();
                                let logged_user_type = Models.logged_user_type($rootScope);
                                data.logged_user_type = logged_user_type;
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:2,
                            render:function (data) {
                                let result = "";
                                if (Number(data)){
                                    result = "<span class='uk-badge uk-badge-success'>Yes</span>";
                                }

                                return result;
                            },
                            orderable:false
                        },
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Drug name"
                        },
                        {
                            label:"genetic_name",
                            name:"Genetic name"
                        },
                        {
                            label:"global",
                            name:"Global"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }

                else if (page_name === "vendors"){

                    $scope.query_data = {
                        "sql":"where  customer_vendors.user_id like :user_type",
                        "sql_data": {
                            ":user_type": Models.id_type("vendor",$rootScope)+"%"
                        },
                    };
                    $scope.page_title = "Merchants";
                    $scope.collection_name = "customer_vendors";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let id_type = Models.id_type_name(data.user_id,$rootScope);
                                data.user_type = id_type;
                                let html = $(".customer-vendor-action").html();
                                let logged_user_type = Models.logged_user_type($rootScope);
                                data.logged_user_type = logged_user_type;
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"company_name",
                            name:"Company name"
                        },
                        {
                            label:"name",
                            name:"Contact person"
                        },
                        {
                            label:"member_id",
                            name:"Member id"
                        },
                        {
                            label:"mobile",
                            name:"Mobile"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }

                else if (page_name === "customers"){

                    $scope.query_data = {
                        "sql":"where customer_vendors.user_id like :user_type",
                        "sql_data": {
                            ":user_type": Models.id_type("customer",$rootScope)+"%"
                        },
                    };
                    $scope.page_title = "Customers";
                    $scope.collection_name = "customer_vendors";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let id_type = Models.id_type_name(data.user_id,$rootScope);
                                data.user_type = id_type;
                                let html = $(".customer-vendor-action").html();
                                let logged_user_type = Models.logged_user_type($rootScope);
                                data.logged_user_type = logged_user_type;
                                let template = Handlebars.compile(html)(data);
                                if (Number(data.global_patient) && logged_user_type === "seller"){
                                    template = "Global patient";
                                }
                                return template;
                            },
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"company_name",
                            name:"Company name"
                        },
                        {
                            label:"name",
                            name:"Contact person"
                        },

                        {
                            label:"member_id",
                            name:"Member id"
                        },
                        {
                            label:"mobile",
                            name:"Mobile"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "companies"){

                    $scope.query_data = {
                        "sql":"where customer_vendors.user_id like :user_type",
                        "sql_data": {
                            ":user_type": Models.id_type("customer",$rootScope)+"%"
                        },
                        "companies": true
                    };
                    $scope.page_title = "Companies";
                    $scope.collection_name = "customer_vendors";
                    $scope.columnDefs = [
                        {
                            targets:4,
                            render:function (data) {
                                let html = $(".db-update-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                        },
                        {
                            targets:5,
                            render:function (data) {
                                let html = $(".company-activity").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                        },

                        {
                            targets:3,
                            render:function (data,type,row) {
                                let link_type = null;
                                if (row.referrer_member_id){
                                    let user_type = Models.id_type_name(row.referrer_user_id,$rootScope);
                                    if (user_type === "customer"){
                                        link_type = "company";
                                    }
                                    else{
                                        link_type = "profile";
                                    }
                                }
                                row.link_type = link_type;
                                let html = $(".referrer-link").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let main_domain = Models.main_domain($rootScope);
                                let site_protocol = Models.site_protocol($rootScope);
                                let company_link = site_protocol + "://" + row.sub_domain + "." + main_domain;
                                row.company_link = company_link;
                                let html = $(".company-link").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                        },
                        {
                            targets:-1,
                            render:function (data) {
                                let id_type = Models.id_type_name(data.user_id,$rootScope);
                                data.user_type = id_type;
                                let html = $(".company-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        }


                    ];
                    if (!Models.connection){
                        $scope.columnDefs.push({
                            targets:2,
                            orderable:false
                        });
                        $scope.columnDefs.push({
                            targets:6,
                            orderable:false
                        });

                    }
                    $scope.table_columns_format = [
                        {
                            label:"company_name",
                            name:"Company name"
                        },
                        {
                            label:"mobile",
                            name:"Phone"
                        },
                        {
                            label:"date_of_registration",
                            name:"Date of reg"
                        },
                        {
                            label:"referrer_mobile",
                            name:"Ref phone"
                        },
                        {
                            label:"database_update",
                            name:"DB update"
                        },


                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"business_category_name",
                            name:"Business category"
                        },

                        {
                            label:null,
                            name:"Action"
                        },


                    ];
                }
                else if (page_name === "raw-items"){
                    $scope.query_data = {};
                    $scope.page_title = "Raw items";
                    $scope.collection_name = "raw_items";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".raw-item-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"item_name",
                            name:"Item name"
                        },
                        {
                            label:"item_code",
                            name:"Item code"
                        },
                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "invoice-status-change"){
                    $scope.query_data = {
                        invoice_status:true
                    };
                    $scope.page_title = "Current status";
                    $scope.collection_name = "invoice_status";
                    $scope.columnDefs = [
                        {
                            targets:0,
                            render:function (data,type,row_data) {
                                let html = $(".document-link").html();
                                let template = Handlebars.compile(html)(row_data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:-1,
                            render:function (data,type,row_data) {
                                let html = $(".invoice-status-action").html();
                                let template = Handlebars.compile(html)(row_data);
                                if (row_data.status === 'received' || row_data.status === 'payment') {
                                    template = "";
                                }
                                return template;
                            },
                            orderable:false
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"invoice_id",
                            name:"Invoice id"
                        },
                        {
                            label:"status",
                            name:"Status"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },



                    ];
                }



                else if (page_name === "bank-reconciliations"){
                    $scope.query_data = {
                        bank_reconciliation:true
                    };
                    $scope.page_title = "Bank reconciliations";
                    $scope.collection_name = "payment_requests";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".payment-request-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:-3,
                            render:function (data) {
                                let status = Number(data);
                                let result = "Pending";
                                if (status === 1){
                                    result = "Honored";
                                }
                                if (status === 3){
                                    result = "Canceled";
                                }
                                return data = result;

                            },
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".payment-request-sender").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            }
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"sender_name",
                            name:"To"
                        },
                        {
                            label:"bank_name",
                            name:"Bank name"
                        },
                        {
                            label:"amount",
                            name:"Amount."
                        },

                        {
                            label:"check_date",
                            name:"Check date"
                        },
                        {
                            label:"transaction_number",
                            name:"Transaction number"
                        },
                        {
                            label:"note",
                            name:"Note"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "mobile-bank-reconciliations"){
                    $scope.query_data = {
                        mobile_bank_reconciliation:true
                    };
                    $scope.page_title = "Mobile bank reconciliations";
                    $scope.collection_name = "payment_requests";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".payment-request-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:-3,
                            render:function (data) {
                                let status = Number(data);
                                let result = "Pending";
                                if (status === 1){
                                    result = "Honored";
                                }
                                if (status === 3){
                                    result = "Canceled";
                                }
                                return data = result;

                            },
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".payment-request-sender").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"sender_name",
                            name:"To"
                        },
                        {
                            label:"bank_name",
                            name:"Bank name"
                        },
                        {
                            label:"amount",
                            name:"Amount."
                        },
                        {
                            label:"transaction_number",
                            name:"Transaction number"
                        },
                        {
                            label:"note",
                            name:"Note"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "withdrawal-reconciliations"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Withdrawal reconciliations";
                    $scope.collection_name = "withdrawals";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".withdrawal-request-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:-3,
                            render:function (data) {
                                let status = Number(data);
                                let result = "Pending";
                                if (status === 1){
                                    result = "Honored";
                                }
                                if (status === 3){
                                    result = "Canceled";
                                }
                                return data = result;

                            },
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".payment-request-sender").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"sender_name",
                            name:"To"
                        },
                        {
                            label:"amount",
                            name:"Amount."
                        },
                        {
                            label:"description",
                            name:"Description"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }

                else if (page_name === "recognition-slips"){
                    $scope.query_data = {
                        // mobile_bank_reconciliation:true
                    };
                    $scope.page_title = "Stock recognitions";
                    $scope.collection_name = "recognition_slips";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".stock-recognition-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:-3,
                            render:function (data) {
                                let status = Number(data);
                                let result = "Pending";
                                if (status === 1){
                                    result = "Honored";
                                }
                                if (status === 3){
                                    result = "Canceled";
                                }
                                return data = result;

                            },
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".payment-request-sender").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"sender_name",
                            name:"To"
                        },
                        {
                            label:"warehouse_name",
                            name:"Warehouse name"
                        },
                        {
                            label:"member_id",
                            name:"Recognition id"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }

                else if (page_name === "bank-cashes"){
                    $scope.query_data = {

                    };
                    $scope.page_title = "Bank cashes";
                    $scope.collection_name = "bank_cashes";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".bank-cash-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"balance",
                            name:"Balance"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "transports"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Transports";
                    $scope.collection_name = "transports";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".transport-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Vichle title"
                        },

                        {
                            label:"model",
                            name:"Model"
                        },
                        {
                            label:"number",
                            name:"Number"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "branch-items"){
                    $scope.query_data = {
                        add_to_branch:true
                    };
                    $scope.page_title = "Delivery center items";
                    $scope.collection_name = "items";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".item-add-action-template").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },
                        {
                            targets:3,
                            render:function (data,type,row) {
                                let html = $(".item-price-template").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                            orderable:false
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".item-view-link").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                        },

                        {
                            targets:4,
                            render:function (data,type,row) {
                                let html = $(".item-amount-template").html();
                                return html;
                            },
                            orderable:false
                        },

                        {
                            targets:5,
                            render:function (data,type,row) {
                                let html = $(".item-unit-template").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                            orderable:false
                        },

                        {
                            targets:6,
                            render:function (data,type,row) {
                                let date = moment().format("YYYY-MM-DD");
                                let html = $(".item-date-template").html();
                                let template = Models.compiler(html,{date:date});
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:7,
                            render:function (data,type,row) {
                                if (row.stock){
                                    return "Added";
                                }

                            },
                            orderable:false
                        },
                        {
                            targets:8,
                            render:function (data,type,row) {
                                if (row.stock){
                                    let stock = row.stock;
                                    let unit_name = row.unit_name;
                                    let bangla_switch = Models.bangla_switch();
                                    if (bangla_switch){
                                        stock = Models.number_conversion(stock,"e2b");
                                    }
                                    return stock +" "+ unit_name;
                                }
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Item name"
                        },
                        {
                            label:"brand_name",
                            name:"Brand"
                        },
                        {
                            label:"model_number",
                            name:"Model number"
                        },


                        {
                            label:null,
                            name:"price"
                        },
                        {
                            label:null,
                            name:"Quantity"
                        },
                        {
                            label:null,
                            name:"Unit"
                        },
                        {
                            label:null,
                            name:"Date"
                        },
                        {
                            label:null,
                            name:"Status"
                        },
                        {
                            label:null,
                            name:"Stock"
                        },

                        {
                            label:null,
                            name:""
                        },

                    ];
                }
                else if (page_name === "warehouse-items"){

                    $scope.query_data = {
                        add_to_ware_house:true
                    };

                    if ($routeParams.ware_house_id !== undefined){
                        $scope.query_data.ware_house_id = $routeParams.ware_house_id;
                    }

                    $scope.page_title = "Warehouse items";
                    $scope.collection_name = "items";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".item-add-action-template").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },
                        {
                            targets:1,
                            render:function (data,type,row) {
                                let html = $(".item-price-template").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                            orderable:false
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".item-view-link").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                        },

                        {
                            targets:2,
                            render:function (data,type,row) {
                                let html = $(".item-amount-template").html();
                                return html;
                            },
                            orderable:false
                        },

                        {
                            targets:3,
                            render:function (data,type,row) {
                                let html = $(".item-unit-template").html();
                                html = Models.compiler(html,row);
                                return html;
                            },
                            orderable:false
                        },

                        {
                            targets:4,
                            render:function (data,type,row) {
                                let date = moment().format("YYYY-MM-DD");
                                let html = $(".item-date-template").html();
                                let template = Models.compiler(html,{date:date});
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:5,
                            render:function (data,type,row) {
                                if (row.stock){
                                    return "Added";
                                }

                            },
                            orderable:false
                        },
                        {
                            targets:6,
                            render:function (data,type,row) {
                                if (row.stock){
                                    let stock = row.stock;
                                    let unit_name = row.unit_name;
                                    let bangla_switch = Models.bangla_switch();
                                    if (bangla_switch){
                                        stock = Models.number_conversion(stock,"e2b");
                                    }
                                    return stock +" "+ unit_name;
                                }
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Item name"
                        },

                        {
                            label:null,
                            name:"price"
                        },
                        {
                            label:null,
                            name:"Amount"
                        },
                        {
                            label:null,
                            name:"Unit"
                        },
                        {
                            label:null,
                            name:"Date"
                        },
                        {
                            label:null,
                            name:"Status"
                        },
                        {
                            label:null,
                            name:"Stock"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:""
                        },

                    ];
                }

                else if (page_name === "branch-bank-cashes"){
                    $scope.query_data = {
                        branch_permission:true
                    };
                    $scope.page_title = "Branch bank cashes";
                    $scope.collection_name = "bank_cashes";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                // console.log(data);
                                let html = $(".bank-cash-permission").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Bank name"
                        },
                        {
                            label:"account_number",
                            name:"Account number"
                        },


                        {
                            label:"balance",
                            name:"Balance"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:""
                        },

                    ];
                }
                else if (page_name === "special-items"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Special items";
                    $scope.collection_name = "special_items";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".special-item-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },




                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "courier-pricing-rules"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Courier pricing rules";
                    $scope.collection_name = "courier_pricing_rules";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".courier-pricing-rule-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },




                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "couriers"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Couriers";
                    $scope.collection_name = "couriers";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".courier-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },
                        {
                            targets:1,
                            render:function (data) {
                                let result = "";
                                if (Number(data)){
                                    result = "<span class='uk-badge uk-badge-success'>Yes</span>";
                                }
                                return result;
                            },
                            orderable:false
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },
                        {
                            label:"default_courier",
                            name:"Default"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "product-sections"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Product sections";
                    $scope.collection_name = "product_sections";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".product-section-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },
                        {
                            label:"active",
                            name:"Active"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "sliders"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "sliders";
                    $scope.collection_name = "sliders";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".slider-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },
                        {
                            label:"active",
                            name:"Active"
                        },
                        {
                            label:"location",
                            name:"Location"
                        },



                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }

                else if (page_name === "product-section-blocks"){
                    $scope.query_data = {
                        "sql":"where product_section_blocks.section_id = :section_id",
                        "sql_data": {
                            ":section_id": $routeParams.section_id
                        },
                    };
                    $scope.page_title = "Product section blocks";
                    $scope.collection_name = "product_section_blocks";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".section-block-action").html();
                                html = Models.compiler(html,data);
                                return html;
                            },
                            orderable:false
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },
                        {
                            label:"active",
                            name:"Active"
                        },


                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }



                else if (page_name === "reports"){
                    $scope.query_data = {};
                    $scope.page_title = "Reports";
                    $scope.collection_name = "reports";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".report-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },


                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        // {
                        //     label:"source_name",
                        //     name:"Source name"
                        // },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "sms-logs"){
                    $scope.query_data = {};
                    $scope.page_title = "SMS logs";
                    $scope.collection_name = "sms_reports";
                    $scope.columnDefs = [
                        {
                            targets:4,
                            render:function (data) {
                                let html = $(".status-template").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                        },
                        {
                            targets:3,
                            render:function (data,type,row) {
                                let html = $(".read-more").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                        },

                        {
                            targets:1,
                            render:function (data) {
                                return Models.readable_text(data);
                            },
                        },

                    ];
                    $scope.table_columns_format = [
                        {
                            label:"user_name",
                            name:"Customer"
                        },
                        {
                            label:"type",
                            name:"Type"
                        },
                        {
                            label:"amount",
                            name:"Amount"
                        },
                        {
                            label:"message",
                            name:"Message"
                        },

                        {
                            label:"status",
                            name:"Status"
                        },




                        {
                            label:"time",
                            name:"Time"
                        },

                    ];
                }
                else if (page_name === "dynamic-report-templates"){
                    $scope.query_data = {};
                    $scope.page_title = "Dynamic report templates";
                    $scope.collection_name = "dynamic_report_templates";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".dynamic-report-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "business-categories"){
                    $scope.query_data = {};
                    $scope.page_title = "Business categories";
                    $scope.collection_name = "business_categories";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".business-category-action-template").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];

                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "accounts-maps"){
                    $scope.query_data = {};
                    $scope.page_title = "Accounts maps";
                    $scope.collection_name = "accounts_maps";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".accounts-map-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];

                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "accounts-categories"){
                    $scope.query_data = {};
                    $scope.page_title = "Accounts categories";
                    $scope.collection_name = "accounts_categories";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".accounts-category-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];

                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "home" || page_name === "dashboard" || page_name === "" ){

                    $scope.query_data = {
                    };
                    $scope.page_title = "Documents flow";
                    $scope.collection_name = "documents";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let date_string = moment(data).format('h:mm:ss a');
                                return date_string;
                            },
                        },
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let html = $(".document-link").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                        },
                        {
                            targets:3,
                            render:function (data) {
                                let result = "";
                                if (data === 'delivered'){
                                    result = "<span class='uk-badge uk-badge-success delivery-status'>Delivered</span>";
                                }
                                else{
                                    result = "<span class='uk-badge uk-badge-danger delivery-status'>Delivered</span>";
                                }

                                return result;
                            },
                        },



                    ];
                    $scope.table_columns_format = [
                        {
                            label:"member_id",
                            name:"Document id"
                        },
                        {
                            label:"receiver_name",
                            name:"Customer"
                        },
                        {
                            label:"sender_name",
                            name:"Vendor"
                        },
                        {
                            label:"delivery_status",
                            name:"Status"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },

                    ];
                }
                else if (page_name === "item-details"){

                    $scope.query_data = {
                        branch_item_id:$routeParams.item_id
                    };
                    $scope.page_title = "Customer reviews";
                    $scope.collection_name = "item_reviews";
                    $scope.columnDefs = [
                        {
                            targets:1,
                            render:function (data,type,row) {
                                let html = $(".review-template").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            // orderable:false
                        },
                        {
                            targets:0,
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"customer_name",
                            name:"Customer"
                        },
                        {
                            label:"rating",
                            name:"Review"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },


                    ];
                }

                else if (page_name === "domain-adjustment"){
                    $scope.query_data = {
                    };
                    $scope.page_title = "Sub domains";
                    $scope.collection_name = "sub_domains";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".sub-domain-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        }
                    ];
                    $scope.table_columns_format = [
                        {
                            label:"sub_domain",
                            name:"Sub domain"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },

                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "appointments"){
                    $scope.query_data = {};
                    $scope.page_title = "Appointments";
                    $scope.collection_name = "appointments";
                    $scope.columnDefs = [

                        {
                            targets:2,
                            render:function (data) {
                                let status = Number(data);
                                let result = "Pending";
                                if (status === 1){
                                    result = "Done";
                                }
                                if (status === 3){
                                    result = "Canceled";
                                }
                                return data = result;

                            },
                        },
                        {
                            targets:0,
                            render:function (data) {
                                return moment(data).format("HH:mm A MMM Do ");

                            },
                        }

                    ];


                    $scope.table_columns_format = [

                    ];
                    let doctor_fields = [
                        {
                            label:"start_time",
                            name:"Time"
                        },
                        {
                            label:"patient_name",
                            name:"Patient"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"patient_address",
                            name:"patient Address"
                        },
                        {
                            label:"patient_contact_number",
                            name:"patient Contact number"
                        },
                        {
                            label:null,
                            name:"Action"
                        },
                    ];
                    let patient_fields = [
                        {
                            label:"start_time",
                            name:"Time"
                        },
                        {
                            label:"doctor_name",
                            name:"Doctor"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:"chamber_name",
                            name:"Chamber"
                        },
                        {
                            label:"chamber_address",
                            name:"chamber Address"
                        },
                        {
                            label:"chamber_contact_number",
                            name:"chamber Contact number"
                        },

                    ];

                    if (Models.logged_user_type($rootScope) === "seller"){
                        $scope.table_columns_format = doctor_fields;
                        $scope.columnDefs.push({
                            targets:-1,
                            render:function (data) {
                                let html = $(".appointment-request-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        });
                    }
                    else if (Models.logged_user_type($rootScope) === "customer_controller"){
                        $scope.table_columns_format = patient_fields;
                    }

                }
                else if (page_name === "registration-requests"){
                    $scope.query_data = {};
                    $scope.page_title = "Registration requests";
                    $scope.collection_name = "otp_tokens";
                    $scope.columnDefs = [
                        {
                            targets:0,
                            render:function (data,type,row) {
                                let result = data;
                                if (data.length === 10){
                                    result = "0"+result;
                                }
                                return result;

                            },
                        },
                        {
                            targets:-1,
                            render:function (data) {
                                let main_domain = Models.main_domain($rootScope);
                                let site_protocol = Models.site_protocol($rootScope);
                                let share_link = site_protocol + "://" + main_domain + "/about/registration/"+data.token;
                                let html = $(".registration-link-copy").html();
                                let template = Handlebars.compile(html)(share_link);
                                return template;
                            },
                            orderable:false
                        },
                        {
                            targets:2,
                            render:function (data,type,row) {
                                let status = Number(data);
                                let result = "Expired";
                                if (status === 1){
                                    result = "In progress";
                                }
                                else if (row.user_id){
                                    result = "Complete";
                                }
                                return result;

                            },
                        },
                        {
                            targets:3,
                            render:function (data,type,row) {
                                let status = Number(row.active);
                                let result = "Expired";
                                if (status === 1){
                                    result = "In progress";
                                }
                                else if (row.user_id){
                                    result = "Complete";
                                }
                                row.status = result;

                                let html = $(".registration-progress").html();
                                let template = Handlebars.compile(html)(row);
                                return template;
                            },
                            orderable:false
                        }

                    ];

                    $scope.table_columns_format = [
                        {
                            label:"mobile",
                            name:"Mobile"
                        },
                        {
                            label:"expire",
                            name:"Expire"
                        },
                        {
                            label:"active",
                            name:"Status"
                        },
                        {
                            label:null,
                            name:"Progress"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "dynamic-page-manager"){
                    $scope.query_data = {};
                    $scope.page_title = "Dynamic page manager";
                    $scope.collection_name = "dynamic_pages";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".dynamic-page-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },

                        {
                            targets:-3,
                            render:function (data,type,row) {
                                let html = $(".about-dynamic-page-status").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                        }

                    ];

                    $scope.table_columns_format = [
                        {
                            label:"name",
                            name:"Name"
                        },
                        {
                            label:"label",
                            name:"Label"
                        },
                        {
                            label:"title",
                            name:"title"
                        },
                        {
                            label:"description",
                            name:"description"
                        },

                        {
                            label:"active",
                            name:"Status"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }
                else if (page_name === "video-manager"){
                    $scope.query_data = {};
                    $scope.page_title = "Video manager";
                    $scope.collection_name = "page_videos";
                    $scope.columnDefs = [
                        {
                            targets:-1,
                            render:function (data) {
                                let html = $(".page-video-action").html();
                                let template = Handlebars.compile(html)(data);
                                return template;
                            },
                            orderable:false
                        },
                    ];

                    $scope.table_columns_format = [
                        {
                            label:"title",
                            name:"Title"
                        },
                        {
                            label:"page_name",
                            name:"Page"
                        },
                        {
                            label:"category",
                            name:"Category"
                        },
                        {
                            label:"source_key",
                            name:"Source key"
                        },

                        {
                            label:"time",
                            name:"Time"
                        },
                        {
                            label:null,
                            name:"Action"
                        },

                    ];
                }


                // make table required format
                $scope.column_format = [];
                let i = 0;
                for(let item of $scope.table_columns_format){
                    let ob = {
                        data:item.label
                    };
                    if (item.label === null){
                        ob.defaultContent = "";
                    }
                    // if label is time sortable by time assign
                    if (Models.connection) {
                        if (item.label === "time" || item.label === "date_of_registration" || item.label === "start_time") {
                            $scope.order = [[i, 'desc']]
                        }
                    }
                    if (!Models.connection){
                        if (item.label === "time"){
                            $scope.order = [[i,'desc']]
                        }
                    }

                    $scope.column_format.push(ob);
                    i++;
                }
                let data = {
                    "columns": "*",
                    "sql":"",
                    "sql_data": {},
                    "table_name":$scope.collection_name,
                    "data_table":true
                };

                Object.assign(data,$scope.query_data);
                let data_object = Models.retrive_request_object("request_data_list()");
                data_object['query_data']=JSON.stringify(data);
                // console.log(data_object);
                // let form_data = Models.form_data_maker("",data_object);
                $timeout(function () {
                    let options = {
                        "processing": true,
                        "serverSide": true,
                        "ajax":{
                            url:"request",
                            data:data_object,
                        },
                        "columns":$scope.column_format,
                        "columnDefs":$scope.columnDefs,
                        "order":$scope.order,
                        pressExport:function (e, dt, node, config) {
                            let params = dt.ajax.params();
                            let options = {
                                table_name:$scope.collection_name,
                                limit:0,
                                skip:params.start,
                                data:{
                                    title:$scope.page_title,
                                },
                            };
                            // if (params.order){
                            //     let order_column = params.order[0];
                            //     let order_column_name = params.columns[order_column.column].data;
                            //     let order_dir = order_column.dir;
                            //     options.data.order_column = order_column_name;
                            //     options.data.order_dir = order_dir;
                            // }

                            Models.export_data_from_data_table($http,options);
                        },
                        onTableInit:function (table) {

                            let button_template = $(".add-button").html();
                            let button_list = Models.list_of_add_buttons();
                            let button_data = Models.filter_in_array(button_list,{label:page_name});
                            if (button_template !== undefined && button_data){
                                if (page_name === "product-section-blocks"){
                                    button_data.link += "/"+$routeParams.section_id;
                                }
                                let button_html = Models.compiler(button_template,button_data);
                                $(".dt_colVis_buttons .btn-group").append(button_html);
                            }
                            if (page_name === "product-sections"){
                                button_template = $(".sorting-link").html();
                                if (button_template !== undefined) {
                                    let button_html = Models.compiler(button_template,{
                                        link:"section-sorting",
                                        name:"Sorting",
                                    });
                                    $(".dt_colVis_buttons .btn-group").append(button_html);
                                }

                            }
                            if (page_name === "item-details"){
                                $(".dt_colVis_buttons,#dt_tableHeeshab_filter,.documents-flow-table .heading_a,.documents-flow-table tfoot").addClass("uk-hidden");
                            }
                            $timeout(function () {
                                $(".dataTables_filter [type='search']").attr("placeholder", "Search...");
                            },500);

                            if (page_name === 'warehouse-items'){
                                let template = $(".ware-house-template").html();
                                if (template !== undefined){
                                    $(".dt_colVis_buttons").append(template);
                                    Models.custom_selectize(".ware-house-selectize",{
                                        onInitialize:function () {
                                            let instance = this;
                                            Models.request_sender($http,"get","ware_houses",function (response) {
                                                if (response.find_data !== undefined){
                                                    let i = 0;
                                                    for(let item of response.find_data){
                                                        instance.addOption({
                                                            label:item.name,
                                                            value:item.user_id
                                                        });

                                                        if ($routeParams.ware_house_id === undefined){
                                                            if(!i){
                                                                instance.setValue(item.user_id,"silent");
                                                            }
                                                        }
                                                        else{
                                                            instance.setValue($routeParams.ware_house_id,"silent");
                                                        }

                                                        i++;
                                                    }
                                                }
                                            })
                                        },
                                        onChange:function (value) {
                                            if (value !== ''){
                                                $scope.$apply(function () {
                                                    $location.path("/warehouse-items/"+value);
                                                });

                                            }
                                        }
                                    });
                                }
                            }
                            else if(page_name === 'branch-items'){
                                let button_template = $(".branch-item-display-template").html();
                                $(".dt_colVis_buttons .btn-group").append(button_template);

                                let columns_numbers = [3,4,5,6,9];
                                function columns_visible(){
                                    for(let column_number of columns_numbers){
                                        table.column(column_number).visible(true);
                                    }
                                }
                                function columns_disable(){
                                    for(let column_number of columns_numbers){
                                        table.column(column_number).visible(false);
                                    }
                                }
                                columns_disable();
                                $("#page_content").on("click",".view-mode",function () {
                                    columns_disable();
                                });
                                $("#page_content").on("click",".input-mode",function () {
                                    columns_visible();
                                });




                            }
                            else if(page_name === 'home' || page_name === 'dashboard' || page_name === '' ){
                                let button_template = $(".full-screen-action").html();
                                $(".dt_colVis_buttons").append(button_template);
                                altair_helpers.full_screen("#table_full_screen_toggle",".documents-flow-table #page_content_inner");
                                let table_load_interval;
                                function table_load_on() {
                                    table_load_interval = setInterval(function () {
                                        table.draw();
                                    },10000);
                                    Models.intervals.push({
                                        key:"dashboard_documents_table",
                                        id:table_load_interval
                                    });
                                }
                                function table_load_off(){
                                    clearInterval(table_load_interval);
                                }
                                table_load_on();
                                $("#page_content").on("mouseover",".documents-flow-table #page_content_inner",function () {

                                    table_load_off();
                                });
                                $("#page_content").on("mouseout",".documents-flow-table #page_content_inner",function () {
                                    table_load_on();
                                });



                            }


                        }
                    };
                    if (!Models.connection){
                        options.ajax = function(data,callback,settings){
                            let skip = data.start;
                            let limit = data.length;
                            let keyword = data.search.value;
                            let order = data.order;
                            let columns = data.columns;
                            Models.set_offline_connection($rootScope,function (offline_connection) {
                                if (page_name === "items"){
                                    let query = {
                                        from:"items",
                                        limit:limit,
                                        skip:skip,
                                        where:{
                                            active:{
                                                "<": 2
                                            }
                                        }
                                    };
                                    let count_query = {
                                        from:"items",
                                        where:{
                                            active:{
                                                "<": 2
                                            }
                                        }
                                    };

                                    if (keyword !== ""){
                                        query.where.name = {
                                            like:"%"+keyword+"%"
                                        };

                                        count_query.where.name = {
                                            like:"%"+keyword+"%"
                                        };
                                    }
                                    if (order.length){
                                        let order_data = order[0];
                                        let column_detail = columns[order_data.column];
                                        if (column_detail !== undefined){
                                            query.order = {
                                                by:column_detail.data,
                                                type:order_data.dir
                                            }
                                        }
                                        else{
                                            Models.notify("Column detail undefined");
                                        }
                                    }

                                    offline_connection.count(count_query).then(function (total) {
                                        offline_connection.select(query).then(function (result) {
                                            let data_object = {
                                                draw:data.draw,
                                                recordsTotal:total,
                                                recordsFiltered:total,
                                                data:result
                                            };
                                            callback(data_object);
                                        }).catch(function (error) {
                                            Models.notify(error.message);
                                        });
                                    }).catch(function (error) {
                                        Models.notify(error.message);
                                    });

                                }
                                else if (page_name === "customers" || page_name === "companies"){
                                    let query = {
                                        from:"customer_vendors",
                                        limit:limit,
                                        skip:skip,
                                        where:{
                                            active:{
                                                "<": 2
                                            }
                                        }
                                    };
                                    let count_query = {
                                        from:"customer_vendors",
                                        where:{
                                            active:{
                                                "<": 2
                                            }
                                        }
                                    };

                                    if (keyword !== ""){
                                        query.where.name = {
                                            like:"%"+keyword+"%"
                                        };

                                        count_query.where.name = {
                                            like:"%"+keyword+"%"
                                        };
                                    }
                                    if (order.length){
                                        let order_data = order[0];
                                        let column_detail = columns[order_data.column];
                                        if (column_detail !== undefined){
                                            query.order = {
                                                by:column_detail.data,
                                                type:order_data.dir
                                            }
                                        }
                                        else{
                                            Models.notify("Column detail undefined");
                                        }
                                    }

                                    offline_connection.count(count_query).then(function (total) {
                                        offline_connection.select(query).then(function (result) {
                                            let new_results = [];
                                            for (let item of result){
                                                item.date_of_registration = moment(item.time).format("YYYY-MM-DD");
                                                item.referrer_mobile = "offline";
                                                item.referrer_user_id = "offline";
                                                item.referrer_member_id = "offline";
                                                item.business_category_name = "offline";
                                                new_results.push(item);
                                            }
                                            let data_object = {
                                                draw:data.draw,
                                                recordsTotal:total,
                                                recordsFiltered:total,
                                                data:new_results
                                            };
                                            callback(data_object);
                                        }).catch(function (error) {
                                            Models.notify(error.message);
                                        });
                                    }).catch(function (error) {
                                        Models.notify(error.message);
                                    });

                                }

                                else if (page_name === "branch-items"){

                                    let table_1_query = {
                                        table:"items",
                                        column:'item_id',
                                        where:{
                                            active:{
                                                "<": 2
                                            }
                                        }
                                    };
                                    if (keyword !== ""){
                                        table_1_query.where.name = {
                                            like:"%"+keyword+"%"
                                        }
                                    }

                                    let join_login_1 = {
                                        table1:table_1_query,
                                        join:'inner',
                                        table2:{
                                            table:'branch_items',
                                            column:'item_id'
                                        },
                                        nextJoin: {
                                            table: "items",
                                            column: "default_unit_id"
                                        }
                                    };

                                    let join_logic_2 = {
                                        table1: join_login_1,
                                        join: 'left',
                                        table2: {
                                            table: "item_units",
                                            column: "id"
                                        }
                                    };
                                    let query = {
                                        from:join_logic_2,
                                        limit: limit,
                                        skip:skip
                                    };
                                    let count_query = {
                                        from:join_logic_2,
                                    };


                                    offline_connection.count(count_query).then(function (total) {
                                        offline_connection.select(query).then(function (result) {

                                            let results = [];
                                            let item_ids = [];
                                            for (let item_data of result){
                                                let new_result = item_data.branch_items || {};
                                                let item_info = item_data.items;
                                                let unit_info = item_data.item_units;
                                                new_result.name = item_info.name;
                                                new_result.time = item_info.time;
                                                new_result.time = item_info.time;
                                                new_result.unit_name = unit_info.unit_name;
                                                new_result.default_unit_id = item_info.default_unit_id;
                                                new_result.default_unit_id = item_info.default_unit_id;
                                                new_result.item_id = item_info.item_id;
                                                new_result.purchase_price = item_info.purchase_price;
                                                if (!item_data.branch_items){
                                                    new_result.average_rate = item_info.purchase_price;
                                                }
                                                results.push(new_result);
                                                item_ids.push(new_result.item_id);
                                            }

                                            /// get units and merge
                                            offline_connection.select({
                                                from:"item_units",
                                                where:{
                                                    item_id:{
                                                        in:item_ids
                                                    }
                                                }
                                            }).then(function (units) {
                                                if (units.length){
                                                    let i = 0;
                                                    for (let item_id of item_ids){
                                                        let filter_units = Models.filter_in_array(units,{item_id:item_id},true);
                                                        results[i].units = filter_units;
                                                        i++;
                                                    }
                                                }
                                                let data_object = {
                                                    draw:data.draw,
                                                    recordsTotal:total,
                                                    recordsFiltered:total,
                                                    data:results
                                                };
                                                callback(data_object);

                                            }).catch(function (error) {
                                                Models.notify(error.message);
                                            });


                                        }).catch(function (error) {
                                            Models.notify(error.message);
                                        });

                                    }).catch(function (error) {
                                        Models.notify(error.message);
                                    });

                                }

                            })
                        };
                    }



                    let table = altair_datatables.dt_tableHeeshab(options);
                    if (table !== undefined){
                        let container = table.table_container;
                        table.on("draw",function (e,dt) {
                            // console.log(dt.json);
                            // let params = table.ajax.params();

                            if ($(".item-unit:visible").length){
                                Models.custom_selectize(".item-unit");
                                altair_md.checkbox_radio();
                            }
                            else if ($(".bank-cash-permission-checkbox:visible").length){
                                Models.init_requirement();
                            }

                            if (page_name === "branch-items" || page_name === "warehouse-items" ){
                                let action_column = container.find("thead tr:first th:last");
                                let mark_template = $(".mark-action-template").html();
                                let footer_action_column = container.find("tfoot tr:first th:last");
                                action_column.html(mark_template);
                                footer_action_column.html(mark_template);
                                let mark_save_button = $(".mark-save-button").html();
                                footer_action_column.append(mark_save_button);
                            }
                            else if (page_name === 'sms-logs'){
                                $timeout(function () {
                                    Models.script_load("static/app/assets/js/plugins/Lightweight-jQuery-Read-More-Link-Plugin-Readmore-js/readmore.js",function () {
                                        $('.more_content').readmore({
                                            speed: 100,
                                            collapsedHeight: 40,
                                            heightMargin: 16,
                                            moreLink: '<a href="#">Read More</a>',
                                            lessLink: '<a href="#">Close</a>',
                                            embedCSS: true,
                                            blockCSS: 'display: block; width: 100%;',
                                            startOpen: false,
                                            blockProcessed: function() {},
                                            beforeToggle: function(){},
                                            afterToggle: function(){}
                                        });
                                    });

                                });

                            }

                            if (page_name === "registration-requests"){
                                Models.script_load("static/app/assets/js/plugins/clipboard.js-master/dist/clipboard.min.js",function () {
                                    let clipboard = new ClipboardJS('.copy-btn');
                                    clipboard.on('success', function(e) {
                                        Models.notify("Copied");
                                        e.clearSelection();
                                    });
                                })


                            }

                            if (Models.is_offline_permission($rootScope) && !Models.connection){
                                setConnected(0);
                            }
                            if (page_name === "item-details"){
                                let rating_instance = Models.rating_plugin();
                                rating_instance.init({
                                    enabled: false,
                                    starHeight: 16,
                                    step: true,
                                    element:".rating"
                                });
                                $(".total-review").text(dt.json.recordsTotal);
                            }
                        });
                        container.on("click",".delete",function () {
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            let id = data.id;
                            let table_name = $scope.collection_name;
                            let logged_user_type = Models.logged_user_type($rootScope);
                            if (logged_user_type !== "system_designer"){
                                Models.delete_confirm(function () {
                                    let form_content = $(".modal-with-delete-reason");
                                    let password = form_content.find("[name='password']").val();
                                    let reason = form_content.find("[name='reason']").val();
                                    let password_confirm_data = {
                                        data:{
                                            password:password,
                                            reason:reason,
                                        }
                                    };
                                    Models.request_sender($http,"get","password_checker",function (response) {
                                        if (response.status){
                                            Models.request_sender($http,"other","deleter",function (data) {
                                                if (data.status){
                                                    let delete_type = "";

                                                    if ($scope.collection_name === "items"){
                                                        delete_type = "item_delete";
                                                    }
                                                    else if (page_name === "customers"){
                                                        delete_type = "customer_delete";
                                                    }
                                                    else if (page_name === "vendors"){
                                                        delete_type = "vendor_delete";
                                                    }

                                                    password_confirm_data.data.table_name = table_name;
                                                    password_confirm_data.data.affected_id = id;
                                                    password_confirm_data.data.delete_type = delete_type;
                                                    Models.request_sender($http,"post","add_delete_reason",function (reason_response) {
                                                        if(reason_response.status){

                                                        }
                                                    },[],password_confirm_data);


                                                    row.remove().draw(false);
                                                    Models.set_offline_connection($rootScope,function (connection) {
                                                        connection.remove({
                                                            from:table_name,
                                                            where:{
                                                                id:Number(id)
                                                            }
                                                        }).then(function (row_deleted) {

                                                        }).catch(function (error) {
                                                            Models.notify(error.message)
                                                        });
                                                    });
                                                }
                                            },["'"+table_name+"'",id]);
                                        }
                                    },[],password_confirm_data);

                                },function () {

                                },{onModalShow:function (modal) {
                                        $(".modal-with-delete-reason").css({"font-size":"14px"});
                                        Models.init_requirement();
                                    }});
                            }
                            else{
                                Models.confirm(function () {
                                    Models.request_sender($http,"other","deleter",function (data) {
                                        if (data.status){
                                            row.remove().draw(false);
                                            Models.set_offline_connection($rootScope,function (connection) {
                                                connection.remove({
                                                    from:table_name,
                                                    where:{
                                                        id:Number(id)
                                                    }
                                                }).then(function (row_deleted) {

                                                }).catch(function (error) {
                                                    Models.notify(error.message)
                                                });
                                            });
                                        }
                                    },["'"+table_name+"'",id]);
                                });

                            }


                        });
                        container.on("click",".default-courier",function () {
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            let id = data.id;
                            Models.confirm(function () {
                                Models.request_sender($http,"update","default_courier",function (data) {
                                    if (data.status){
                                        row.draw(false);
                                    }
                                },["'"+id+"'"]);
                            });


                        });

                        container.on("click",".mark-all",function () {
                            container.find("tbody .add-item-to-branch").addClass("uk-hidden");
                            container.find("tbody .mark-checkbox").removeClass("uk-hidden");
                            container.find("tbody .mark-checkbox").each(function() {
                                let check_box = $(this).find("input");
                                check_box.iCheck('check');
                            });
                            container.find(".save-marked").removeClass("uk-hidden");
                            container.find(".unmark-all").removeClass("uk-hidden");

                        });
                        container.on("click",".unmark-all",function () {
                            container.find("tbody .add-item-to-branch").removeClass("uk-hidden");
                            container.find("tbody .mark-checkbox").addClass("uk-hidden");
                            container.find("tbody .mark-checkbox").each(function() {
                                let check_box = $(this).find("input");
                                check_box.iCheck('uncheck');
                            });
                            container.find(".save-marked").addClass("uk-hidden");
                            container.find(".unmark-all").addClass("uk-hidden");

                        });
                        container.on("click",".save-marked",function () {
                            let form_data = [];
                            container.find("tbody tr").each(function () {
                                let this_row = $(this);
                                let checkbox = this_row.find(".mark-checkbox input").prop("checked");
                                if (checkbox){
                                    let price = this_row.find("[name='price']").val();
                                    let quantity = this_row.find("[name='quantity']").val();
                                    let date = this_row.find("[name='date']").val();
                                    let unit = this_row.find(".item-unit").val();
                                    let row_data = table.row( this_row ).data();
                                    let item_id = row_data.item_id;
                                    let branch_item_id = row_data.branch_item_id;
                                    let default_unit_id = row_data.default_unit_id;
                                    let assign = 0;
                                    if (row_data.stock){
                                        assign = 1;
                                    }
                                    form_data = form_data.concat([
                                        {
                                            name:"price[]",
                                            value: price
                                        },
                                        {
                                            name:"quantity[]",
                                            value: quantity
                                        },
                                        {
                                            name:"date[]",
                                            value: date
                                        },
                                        {
                                            name:"unit[]",
                                            value: unit
                                        },
                                        {
                                            name:"item_id[]",
                                            value: item_id
                                        },
                                        {
                                            name:"assign[]",
                                            value: assign
                                        },
                                        {
                                            name:"default_unit_id[]",
                                            value: default_unit_id
                                        },
                                        {
                                            name:"branch_item_id[]",
                                            value: branch_item_id
                                        },



                                    ])
                                }

                            });
                            let other_options = {
                                data_list:form_data
                            }

                            if (!form_data.length){
                                Models.notify("At least 1 item required");
                                return;
                            }
                            Models.confirm(function () {
                                Models.request_sender($http,"post","add_item_to_branch_multiple",function (response) {
                                    if (response.status){
                                        Models.notify("Add to store done.");
                                        table.draw(false);
                                        if (Models.is_offline_permission($rootScope)){
                                            // save the new data into offline database
                                            Models.set_offline_connection($rootScope,function (connection) {
                                                let branch_items = response.offline_branch_items_info;
                                                Models.insert_multiple_offline_data(connection,"branch_items",branch_items,function (status,error) {
                                                    if (!status){
                                                        Models.notify(error);
                                                    }

                                                });


                                            });
                                        }
                                    }
                                    else{
                                        Models.notify("Data initiate failed");
                                    }
                                },[],other_options);
                            })
                        });

                        container.on("click",".add-item-to-branch",function () {
                            let this_tr =$(this).closest("tr");
                            let row = table.row( this_tr );
                            Models.confirm(function () {
                                let data = row.data();
                                let item_id = data.item_id;
                                let branch_item_id = data.branch_item_id;
                                let user_item_id = data.user_item_id;
                                let quantity = this_tr.find("[name='quantity']").val();
                                let item_unit = this_tr.find("[name='item_unit']").val();
                                let date = this_tr.find("[name='date']").val();
                                let price = this_tr.find("[name='price']").val();
                                let assign = 0;
                                if (data.stock){
                                    assign = 1;
                                }

                                let other_option= {
                                    data:{
                                        item_id:item_id,
                                        quantity:quantity,
                                        item_unit:item_unit,
                                        date:date,
                                        assign:assign,
                                        price:price,
                                        branch_item_id:branch_item_id
                                    }
                                };
                                let request_name = "add_item_to_branch";
                                if (page_name === 'warehouse-items'){
                                    request_name = "add_item_to_ware_house";
                                    let ware_house_id = $(".ware-house-selectize").val();
                                    if (ware_house_id !== ''){
                                        other_option.data.ware_house_id = ware_house_id;
                                        other_option.data.user_item_id = user_item_id;
                                    }
                                    else{
                                        Models.notify("Select a warehouse");
                                        return false;
                                    }
                                }
                                Models.request_sender($http,"post",request_name,function (data) {
                                    if (data.status){
                                        Models.notify("Add to delivery center done.");
                                        table.draw(false);
                                        if (Models.is_offline_permission($rootScope)){
                                            // save the new data into offline database
                                            Models.set_offline_connection($rootScope,function (connection) {
                                                let prepare_data = {
                                                    branch_items: data.offline_branch_item_info,
                                                };

                                                Models.insert_offline_data(connection,prepare_data,function (status,error) {
                                                    if (!status){
                                                        Models.notify(error);
                                                    }

                                                });

                                            });
                                        }
                                    }
                                },[],other_option);
                            });

                        });
                        container.on("ifChanged",".bank-cash-permission-checkbox input",function () {
                            let check_box = $(this);
                            let status = check_box.prop("checked");
                            let this_tr =$(this).closest("tr");
                            let row = table.row( this_tr );
                            let data = row.data();
                            if (status){
                                status = 1;
                            }
                            else{
                                status = 0;
                            }
                            let bank_id = data.bank_id;
                            let assign = 0;
                            if (data.branch_id){
                                assign = 1;
                            }
                            let other_option= {
                                data:{
                                    bank_id:bank_id,
                                    status:status,
                                    assign:assign
                                }
                            };

                            Models.request_sender($http,"post","bank_cash_permission",function (data) {
                                if (data.status){
                                    Models.notify("Done.");
                                    if (Models.is_offline_permission($rootScope)){
                                        // save the new data into offline database
                                        Models.set_offline_connection($rootScope,function (connection) {
                                            let prepare_data = {
                                                bank_cashes: data.offline_bank_info,
                                            };

                                            Models.insert_offline_data(connection,prepare_data,function (status,error) {
                                                if (!status){
                                                    Models.notify(error);
                                                }

                                            });

                                        });
                                    }
                                    // table.draw();
                                }
                            },[],other_option);

                        });

                        container.on("click",".request-honor,.request-cancel",function () {
                            let activity_type = 1;
                            if ($(this).hasClass("request-cancel")){
                                activity_type = 3;
                            }
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            Models.confirm(function () {
                                let tb_row = $(this).closest("tr");

                                let request_id = data.id;
                                let other = {
                                    data:{
                                        request_id:request_id,
                                        activity:activity_type
                                    }
                                };
                                Models.request_sender($http,"update","change_payment_request_status",function (data) {
                                    if (data.status){
                                        table.draw(false);
                                        Models.insert_invoice_bill_data_by_response_in_offline(data,$rootScope);
                                    }

                                },[],other);
                            });



                        });
                        container.on("click",".withdrawal-request-honor,.withdrawal-request-cancel",function () {

                            let activity_type = 1;
                            if ($(this).hasClass("withdrawal-request-cancel")){
                                activity_type = 3;
                            }

                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();

                            let honor_template = $(".withdrawal-honor-template").html();
                            if (honor_template !== undefined && activity_type === 1){
                                data.currency = $rootScope.currency;
                                let output = Models.compiler(honor_template,data);
                                Models.confirm_positive(output,function (modal) {
                                    let dialog = modal.dialog;
                                    let request_id = data.id;
                                    let other = {
                                        data:{
                                            withdrawal_id:request_id,
                                        }
                                    };

                                    let payment_selector = $(dialog).find(".payment-method-selectize");
                                    let payment_instance = Models.get_selectize_instance(payment_selector);
                                    if (payment_instance){
                                        let options = Models.get_list_from_selectize(payment_instance);
                                        let bank_id = payment_instance.getValue();
                                        other.data.bank_id = bank_id;
                                        // get this bank info
                                        let bank_info = Models.custom_filter(options,"value",bank_id);
                                        if (bank_info !== undefined){
                                            let type_name = bank_info.type;
                                            other.data.bank_type = type_name;
                                            other.data.payment_mode = type_name;
                                        }
                                        else{
                                            Models.notify("Bank type undefined");
                                            return ;
                                        }

                                        Models.request_sender($http,"update","withdrawal_honor",function (data) {
                                            if (data.status){
                                                table.draw(false);
                                            }

                                        },[],other);
                                    }


                                },function () {

                                },{
                                    onModalShow:function (modal) {
                                        let dialog = modal.dialog;
                                        let payment_selector = $(dialog).find(".payment-method-selectize");
                                        let payment_instance = Models.get_selectize_instance(payment_selector);
                                        if (!payment_instance){
                                            Models.payment_method_initiate({
                                                element:payment_selector,
                                                http:$http,
                                                rootScope:$rootScope,
                                                self_payment:false,
                                                onBankCashSet:function () {

                                                },
                                                onChangeDone:function () {
                                                    Models.init_requirement()
                                                }
                                            });

                                        }

                                    },
                                    labels:{Ok:"Honor",Cancel:"Later"}
                                });
                            }
                            else{
                                let request_id = data.id;
                                let other = {
                                    data:{
                                        withdrawal_id:request_id,
                                    }
                                };

                                Models.request_sender($http,"update","withdrawal_cancel",function (data) {
                                    if (data.status){
                                        table.draw(false);
                                    }

                                },[],other);
                            }
                        });

                        container.on("click",".appointment-request-honor,.appointment-request-cancel",function () {
                            let activity_type = 1;
                            if ($(this).hasClass("appointment-request-cancel")){
                                activity_type = 3;
                            }
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            Models.confirm(function () {
                                let tb_row = $(this).closest("tr");

                                let request_id = data.id;
                                let other = {
                                    data:{
                                        request_id:request_id,
                                        activity:activity_type
                                    }
                                };
                                Models.request_sender($http,"update","change_appointment_request_status",function (data) {
                                    if (data.status){
                                        table.draw(false);
                                    }

                                },[],other);
                            });



                        });

                        container.on("click",".db-update",function () {
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            Models.confirm(function () {
                                let tb_row = $(this).closest("tr");

                                let user_id = data.user_id;
                                Models.request_sender($http,"other","sub_domain_database_update",function (data) {
                                    if (data.status){
                                        table.draw(false);
                                    }

                                },["'"+user_id+"'"]);
                            });



                        });
                        container.on("click",".switch-site",function () {
                            let row = table.row( $(this).closest("tr") );
                            let data = row.data();
                            let sub_domain = data.sub_domain;
                            Models.request_sender($http,"other","authorize_token_generate",function (response) {
                                if (response.status){
                                    let new_window = window.open(data.company_link+"/switch-site/"+response.token,"_blank");
                                    new_window.focus();
                                }
                            },["'"+sub_domain+"'"]);
                        });



                    }

                });
            });
        });

    })


}]);

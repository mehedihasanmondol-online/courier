let base_path = '';
let template_dir = base_path+"templates/app/pages/";
let template_script_dir = base_path+"templates/app/scripts/";
let static_dir = "static/app/assets/";
let app = angular.module("heeshab",["ngRoute","ngSanitize"]);
/// url key for find location / keyword like /home and page is html file for which is content of this page
let urls = {
    home:{"url":"//:preview?","page":"home","controllers":["home","data-table","handlers"]},
    test:{"url":"/test","page":"test"},
    home2:{"url":"/home/:preview?","page":"home","controllers":["home","data-table","handlers"]},
    home3:{"url":"/index/:preview?","page":"home","controllers":["home","data-table","handlers"]},
    logout:{"url":"/logout","page":"logout"},
    not_found:{"url":"/404","page":"404"},
    undefined_branch:{"url":"/branch-error","page":"branch-error"},
    login:{"url":"/login","page":"login"},
    initiate:{"url":"/initiate","page":"initiate"},
    import_items:{"url":"/import-items","page":"import-items"},
    import_customers:{"url":"/import-customers","page":"import-customers"},
    add_controller:{"url":"/add-controller/:controller_type","page":"add-controller"},
    controller_as_customer:{"url":"/customer-registration","page":"add-customer-controller","controllers":["add-controller"]},
    controller_as_merchant:{"url":"/merchant-registration","page":"add-controller","controllers":["add-controller"]},
    profile:{"url":"/profile/:member_id","page":"profile","controllers":["profile","vendor-wallet-logs","worker-wallet-logs"]},
    rider:{"url":"/rider/:member_id","page":"rider"},
    // recognition_slip:{"url":"/recognition-slip/:member_id","page":"recognition-slip"},
    edit_profile:{"url":"/edit-profile/:user_id","page":"edit-profile"},
    login_info_helper:{"url":"/login-info-helper","page":"login-info-helper"},
    controllers:{"url":"/handlers/:controller_type?","page":"handlers"},
    riders:{"url":"/riders","page":"riders","controllers":["handlers"]},
    invoice_status_change:{"url":"/invoice-status-change","page":"invoice-status-change","controllers":["data-table","invoice-status-change"]},
    add_item:{"url":"/add-item","page":"add-item"},
    add_drug:{"url":"/add-drug","page":"add-drug"},
    item:{"url":"/item/:item_id","page":"item"},
    drug:{"url":"/drug/:drug_id","page":"drug"},
    item_public_view:{"url":"/item-details/:item_id","page":"item-details","controllers":["item","data-table"]},
    edit_item:{"url":"/edit-item/:item_id","page":"edit-item"},
    edit_drug:{"url":"/edit-drug/:drug_id","page":"edit-drug"},
    settings:{"url":"/settings","page":"settings"},
    items:{"url":"/items","page":"data-table"},
    drugs:{"url":"/drugs","page":"data-table"},
    vendors:{"url":"/vendors","page":"data-table"},
    customers:{"url":"/customers","page":"data-table"},
    companies:{"url":"/companies","page":"data-table"},
    transports:{"url":"/transports","page":"data-table"},
    bank_cashes:{"url":"/bank-cashes","page":"data-table"},
    branch_items:{"url":"/branch-items","page":"data-table"},
    sliders:{"url":"/sliders","page":"data-table"},
    ware_house_items:{"url":"/warehouse-items/:ware_house_id?","page":"data-table"},
    recognition_slips:{"url":"/recognition-slips","page":"data-table"},
    special_items:{"url":"/special-items","page":"data-table"},
    courier_pricing_rules:{"url":"/courier-pricing-rules","page":"data-table"},
    couriers:{"url":"/couriers","page":"data-table"},
    product_sections:{"url":"/product-sections","page":"data-table"},
    product_section_blocks:{"url":"/product-section-blocks/:section_id","page":"data-table"},
    branch_bank_cashes:{"url":"/branch-bank-cashes","page":"data-table"},
    appointments:{"url":"/appointments","page":"data-table"},
    registration_requests:{"url":"/registration-requests","page":"data-table"},
    dynamic_report_templates:{"url":"/dynamic-report-templates","page":"data-table"},
    bank_reconciliations:{"url":"/bank-reconciliations","page":"data-table"},
    mobile_bank_reconciliations:{"url":"/mobile-bank-reconciliations","page":"data-table"},
    vendor_withdrawal_reconciliations:{"url":"/withdrawal-reconciliations","page":"data-table"},
    business_categories:{"url":"/business-categories","page":"data-table"},
    accounts_maps:{"url":"/accounts-maps","page":"data-table"},
    accounts_categories:{"url":"/accounts-categories","page":"data-table"},
    dynamic_page_manager:{"url":"/dynamic-page-manager","page":"data-table"},
    video_manager:{"url":"/video-manager","page":"data-table"},
    sms_logs:{"url":"/sms-logs","page":"sms-logs"},
    wallet_logs:{"url":"/wallet-logs","page":"wallet-logs"},
    store_wallet_logs:{"url":"/store-wallet-logs","page":"store-wallet-logs"},
    batch_maker:{"url":"/batch-maker","page":"data-table"},
    forgot_password:{"url":"/forgot-password","page":"forgot-password"},
    construction_mode:{"url":"/construction-mode","page":"construction-mode"},
    account_source:{"url":"/account-source/:id?","page":"account-source"},
    document_source:{"url":"/document-source","page":"document-source"},
    mapping:{"url":"/mapping/:id?","page":"mapping"},
    invoice:{"url":"/invoice/:document_sub_type?/:document_id?/:public_view?/:from_main_db?/:receiver_id?","page":"document"},
    withdrawal:{"url":"/withdrawal/:document_sub_type?/:document_id?/:public_view?/:from_main_db?/:receiver_id?","page":"document"},
    withdrawal_payment:{"url":"/payment/:document_sub_type?/:document_id?/:public_view?/:from_main_db?/:receiver_id?","page":"document"},
    order:{"url":"/order/:document_sub_type?/:document_id?/:public_view?/:from_main_db?/:receiver_id?","page":"document"},
    bill:{"url":"/bill/:document_sub_type?/:document_id?/:public_view?/:from_main_db?","page":"document"},
    receipt:{"url":"/receipt/:document_sub_type?/:document_id?/:public_view?/:from_main_db?","page":"document"},
    service:{"url":"/service/:document_sub_type?/:document_id?/:public_view?/:from_main_db?/:receiver_id?","page":"document"},
    sms:{"url":"/sms/:document_sub_type?/:document_id?/:public_view?/:from_main_db?","page":"document"},
    manufacture:{"url":"/manufacture/:document_sub_type?/:document_id?/:public_view?/:from_main_db?","page":"document"},
    recognition:{"url":"/recognition/:document_sub_type?/:document_id?/:public_view?/:from_main_db?","page":"document"},
    add_vendor:{"url":"/add-vendor/:registration?","page":"add-customer-vendor"},
    registration_success:{"url":"/registration-success","page":"registration-success"},
    add_customer:{"url":"/add-customer","page":"add-customer-vendor"},
    add_company:{"url":"/add-company/:referral_token?","page":"add-customer-vendor"},
    customer_registration:{"url":"/registration/:referral_token?","page":"add-customer-vendor"},
    vendor:{"url":"/vendor/:member_id","page":"customer-vendor"},
    customer:{"url":"/customer/:member_id","page":"customer-vendor"},
    customer_controller:{"url":"/customer-info/:member_id","page":"customer-info","controllers":["customer-vendor","wallet-logs"]},
    company:{"url":"/company/:member_id","page":"customer-vendor"},
    edit_vendor:{"url":"/edit-vendor/:user_id","page":"edit-customer-vendor"},
    edit_customer:{"url":"/edit-customer/:user_id","page":"edit-customer-vendor"},
    edit_customer_controller:{"url":"/edit-customer-controller/:user_id","page":"edit-customer-controller","controllers":["edit-customer-vendor"]},
    edit_company:{"url":"/edit-company/:user_id","page":"edit-customer-vendor"},
    tree:{"url":"/network/:user_id?","page":"tree"},
    activities:{"url":"/activities","page":"activities"},
    edit_bank_cash:{"url":"/edit-bank-cash/:bank_cash_id","page":"edit-bank-cash"},
    bank_cash:{"url":"/bank-cash/:bank_cash_id","page":"bank-cash"},
    report_generate:{"url":"/report-generate","page":"report-generate"},
    add_branch:{"url":"/add-branch","page":"add-branch"},
    add_show_room:{"url":"/add-show-room","page":"add-show-room"},
    edit_branch:{"url":"/edit-branch/:branch_id","page":"edit-branch"},
    edit_show_room:{"url":"/edit-show-room/:show_room_id","page":"edit-show-room"},
    edit_my_company:{"url":"/edit-my-company/:branch_id","page":"edit-branch"},
    branch:{"url":"/branch/:member_id","page":"branch","controllers":["branch","store-wallet-logs"]},
    show_room:{"url":"/show-room/:member_id","page":"show-room"},
    branches:{"url":"/branches","page":"branches"},
    show_rooms:{"url":"/show-rooms","page":"show-rooms"},
    add_transport:{"url":"/add-transport","page":"add-transport"},
    add_courier:{"url":"/add-courier","page":"add-courier"},
    add_slider:{"url":"/add-slider","page":"add-slider"},
    add_product_section:{"url":"/add-product-section","page":"add-product-section"},
    add_product_section_block:{"url":"/add-product-section-block/:section_id","page":"add-product-section-block"},
    edit_transport:{"url":"/edit-transport/:transport_id","page":"edit-transport"},
    transport:{"url":"/transport/:member_id","page":"transport"},
    courier:{"url":"/courier/:id","page":"courier"},
    slider:{"url":"/slider/:id","page":"slider"},
    product_section:{"url":"/product-section/:id","page":"product-section"},
    product_section_block:{"url":"/product-section-block/:id","page":"product-section-block"},
    add_special_item:{"url":"/add-special-item","page":"add-special-item"},
    add_courier_pricing_rule:{"url":"/add-courier-pricing-rule","page":"add-courier-pricing-rule"},
    edit_special_item:{"url":"/edit-special-item/:special_item_id","page":"edit-special-item"},
    edit_courier_pricing_rule:{"url":"/edit-courier-pricing-rule/:id","page":"edit-courier-pricing-rule"},
    edit_courier:{"url":"/edit-courier/:id","page":"edit-courier"},
    edit_slider:{"url":"/edit-slider/:id","page":"edit-slider"},
    slider_sorting:{"url":"/slider-sorting/:id","page":"slider-sorting"},
    section_sorting:{"url":"/section-sorting","page":"section-sorting"},
    section_block_sorting:{"url":"/section-block-sorting/:id","page":"section-block-sorting"},
    edit_product_section:{"url":"/edit-product-section/:id","page":"edit-product-section"},
    edit_product_section_block:{"url":"/edit-product-section-block/:id","page":"edit-product-section-block"},
    special_item:{"url":"/special-item/:member_id","page":"special-item"},
    courier_pricing_rule:{"url":"/courier-pricing-rule/:id","page":"courier-pricing-rule"},
    dynamic_report_maker:{"url":"/dynamic-report-maker/","page":"dynamic-report-maker"},
    report:{"url":"/report/:report_id","page":"report"},
    payment_reducer:{"url":"/payment-reducer","page":"payment-reducer"},
    notification_templates:{"url":"/notification-templates","page":"notification-templates"},
    mail_templates:{"url":"/mail-templates","page":"mail-templates"},
    sms_templates:{"url":"/sms-templates","page":"sms-templates"},
    edit_dynamic_report_template:{"url":"/edit-dynamic-report-template/:report_id","page":"edit-dynamic-report-template"},
    switch_site:{"url":"/switch-site/:token","page":"switch-site"},
    db_settings:{"url":"/db-settings/:company_id","page":"db-settings"},
    payments:{"url":"/payments/:document_sub_type?/:document_id?","page":"document"},
    corns:{"url":"/crons/:cron_type?","page":"crons"},
    self_corns:{"url":"/crons/:company_id?/:cron_type?","page":"crons"},
    notifications:{"url":"/notifications/:type?","page":"notifications"},
    pos:{"url":"/pos/:layout?","page":"pos"},
    customer_dashboard:{"url":"/products/:layout?/:category_id?","page":"pos"},
    flash_sale:{"url":"/flash-sale/:start_time/:end_time","page":"flash-sale"},
    pos_print:{"url":"/pos-print/:order_id","page":"pos-print"},
    about_page_settings:{"url":"/about-page-settings","page":"about-page-settings"},
    add_business_category:{"url":"/add-business-category","page":"add-business-category"},
    edit_business_category:{"url":"/edit-business-category/:id","page":"edit-business-category"},
    my_company:{"url":"/my-company/:member_id?","page":"my-company"},
    user_settings:{"url":"/user-settings","page":"user-settings"},
    add_accounts_map:{"url":"/add-accounts-map","page":"add-accounts-map"},
    edit_accounts_map:{"url":"/edit-accounts-map/:id","page":"edit-accounts-map"},
    add_accounts_category:{"url":"/add-accounts-category","page":"add-accounts-category"},
    edit_accounts_category:{"url":"/edit-accounts-category/:id","page":"edit-accounts-category"},

    reports:{"url":"/reports","page":"reports"},
    balance_sheet:{"url":"/balance-sheet-report","page":"balance-sheet-report"},
    income_by_customer_report:{"url":"/income-by-customer-report","page":"income-by-customer-report"},
    expense_by_vendor_report:{"url":"/expense-by-vendor-report","page":"income-by-customer-report"},
    trial_balance_report:{"url":"/trial-balance-report","page":"trial-balance-report"},
    chart_of_accounts:{"url":"/chart-of-accounts/:id?","page":"chart-of-accounts"},
    domain_adjustment:{"url":"/domain-adjustment","page":"domain-adjustment"},
    balance_sheet_template_adjustment:{"url":"/balance-sheet-template-adjustment","page":"balance-sheet-template-adjustment"},
    cash_flow_template_adjustment:{"url":"/cash-flow-template-adjustment","page":"cash-flow-template-adjustment"},
    store_account_template_adjustment:{"url":"/store-account-template-adjustment","page":"store-account-template-adjustment"},
    account_balances_report:{"url":"/account-balances-report","page":"account-balances-report"},
    add_new_dynamic_page:{"url":"/add-new-dynamic-page","page":"add-new-dynamic-page"},
    edit_dynamic_page:{"url":"/edit-dynamic-page/:id","page":"edit-dynamic-page"},
    add_new_video:{"url":"/add-new-video","page":"add-new-video"},
    edit_video:{"url":"/edit-video/:id","page":"edit-video"},
    customer_report:{"url":"/customer-report","page":"customer-report"},
    vendor_report:{"url":"/vendor-report","page":"vendor-report"},
    transfer_report:{"url":"/transfer-report","page":"transfer-report"},
    receive_report:{"url":"/receive-report","page":"receive-report"},
    damage_out_report:{"url":"/damage-out-report","page":"damage-out-report"},
    sale_return_report:{"url":"/sale-return-report","page":"sale-return-report"},
    undelivered_report:{"url":"/undelivered-report","page":"undelivered-report"},
    delete_report:{"url":"/delete-report","page":"delete-report"},
    route_history_report:{"url":"/route-history-report","page":"route-history-report"},
    delivered_report:{"url":"/delivered-report","page":"delivered-report"},
    promotion_delivered_report:{"url":"/promotion-delivered-report","page":"promotion-delivered-report"},
    promotion_item_report:{"url":"/promotion-item-report","page":"promotion-item-report"},
    stock_in_report:{"url":"/stock-in-report","page":"stock-in-report"},
    stock_out_report:{"url":"/stock-out-report","page":"stock-out-report"},
    sale_recognition_report:{"url":"/sale-recognition-report","page":"sale-recognition-report"},
    rider_task_report:{"url":"/rider-task-report","page":"rider-task-report"},
    item_report:{"url":"/item-report","page":"item-report"},
    local_purchase_report:{"url":"/local-purchase-report","page":"local-purchase-report"},
    store_registration:{"url":"/doctor-registration","page":"store-registration"},
    store:{"url":"/store/:member_id","page":"store"},
    accounts_mask:{"url":"/accounts-mask/:business_type_id","page":"accounts-mask"},
    voucher_accounts_mask:{"url":"/voucher-accounts-mask/:business_type_id","page":"voucher-accounts-mask"},
    document_elements_in_accounts:{"url":"/document-elements-in-accounts/:business_type_id","page":"document-elements-in-accounts"},

    cash_book_report:{"url":"/cash-book-report","page":"cash-book-report"},
    sale_report:{"url":"/sales-report","page":"transactions-report"},
    customer_balance_report:{"url":"/customer-balance-report","page":"customer-balance-report"},
    supplier_balance_report:{"url":"/supplier-balance-report","page":"supplier-balance-report"},
    transactions_report:{"url":"/transactions-report/:transactions_type?/:user_id?/:start_date?/:end_date?/:account_id?/:branch_id?","page":"transactions-report"},
    sales_taxes_report:{"url":"/sales-tax-report/:transactions_type?/:user_id?/:start_date?/:end_date?/:account_id?/:branch_id?","page":"sales-tax-report","controllers":['sales-tax-report','transactions-report']},
    cash_flow_report:{"url":"/cash-flow-report","page":"cash-flow-report"},
    profit_and_loss_report:{"url":"/profit-and-loss-report/:transactions_type?/:start_date?/:end_date?/:branch_id?","page":"profit-and-loss-report"},
    import_chart_of_accounts:{"url":"/import-chart-of-accounts","page":"import-chart-of-accounts"},
    rider_assign:{"url":"/rider-assign/:department","page":"rider-assign"},
    status_assign:{"url":"/status-assign/:status","page":"status-assign"},
};


app.config(['$interpolateProvider','$routeProvider','$locationProvider','$httpProvider','$controllerProvider',function($interpolateProvider,$routeProvider,$locationProvider,$httpProvider,$controllerProvider) {
    $interpolateProvider.startSymbol('((');
    $interpolateProvider.endSymbol('))');

    $locationProvider.html5Mode(true);
    //provider for csft token security reason
    $httpProvider.defaults.xsrfCookieName = 'csrftoken';
    $httpProvider.defaults.xsrfHeaderName = 'X-CSRFToken';

    app.register =
        {
            controller: $controllerProvider.register,
        };
    //single page development
    for (let url_info in urls){
        let url = urls[url_info].url;
        let page = urls[url_info].page;

        $routeProvider
        .when(url, {
            templateUrl : template_dir+page+".html",
            resolve:{
                script_load:function () {
                    return new Promise(function (resolve,reject) {
                        let list_of_script = [template_script_dir+page+".js"];
                        if (urls[url_info].controllers !== undefined){
                            list_of_script = [];
                            for (let controller_name of urls[url_info].controllers){
                                list_of_script.push(template_script_dir+controller_name+".js")
                            }
                        }

                        Models.multiple_script_loader(list_of_script,function () {
                            resolve();
                        });
                    })
                }
            }
        })
    }
    $routeProvider
    .otherwise(urls.not_found.url,{
        redirect: urls.not_found.page
    });
}]);

app.run(['$rootScope','$location','$http','service','$timeout',function ($rootScope,$location,$http,service,$timeout) {
   $rootScope.currency = "৳";
   $rootScope.cart_switch = 0;
   $rootScope.search_bar_loaded = 0;
   $rootScope.products_page = true;
   $rootScope.site_logo = "/base/media/default/om-bazar-logo.png";
   $rootScope.rows = [];
   $rootScope.cart = [];
   $rootScope.require = function(){

   };
   $rootScope.error_page = function(){
        let url = "/404";
        $location.path(url);
    };




   $rootScope.registration_complete = 0;
   $rootScope.rows_load = function(){};
   $rootScope.stores = [];
   $rootScope.basic_info = undefined;
   $rootScope.main_menus = undefined;
   $rootScope.preview_item = undefined;
   $rootScope.previous_page = function () {
        window.history.back();
   };
   $rootScope.menu_called = 0;
   $rootScope.page_access = 1;
   $rootScope.logged = 1;
   $rootScope.denied_page_switch = 0;
   $rootScope.notification_switch = 0;
   $rootScope.total_notification = 0;
   $rootScope.notification_signal = 1;
   $rootScope.layout_type = "grid";
   $rootScope.notification_informer = function ($http) {
       if (Models.logged_user_id($rootScope)){
           // total notification
           // Models.request_sender($http,"get","total_unread_notification",function (total_info) {
           //     let total_notification = total_info.total;
           //     if (total_notification !== undefined){
           //         if (total_notification > 9){
           //             total_notification = notification + "+";
           //         }
           //         $rootScope.notification_switch = 1;
           //         $rootScope.total_notification = total_notification;
           //         if (!total_notification){
           //             $rootScope.notification_signal = 0;
           //         }
           //         $(".notification-bar button[data-type='self'] span").text(total_info.self ? total_info.self : '');
           //         $(".notification-bar button[data-type='other'] span").text(total_info.other ? total_info.other : '');
           //     }
           // });
       }

   };
   $rootScope.branch_undo_switch = 0;
   $rootScope.registration_success = false;

   $rootScope.login = function ($scope,page_content,elements,body,other_data=false,call_back = function () {},redirect=true) {
       let others = {
           form_name: ".login-form"
       };
       if (other_data){
           others = other_data;
       }

       Models.request_sender($http,"get","login",function (data) {
            // console.log(data);
            if (data.status){

                $(".login_page").removeClass("middle-padding");

                if (data.redirect_url !== undefined){
                    window.location = data.redirect_url;
                    return true;
                }
                $rootScope.basic_info = data.basic_info;
                $rootScope.main_menus = undefined;

                let logged_user = $rootScope.basic_info.logged_user;
                let member_id = logged_user.member_id;

                $scope.main_menu_switch = 0;
                $rootScope.logged_user_type = Models.logged_user_type($rootScope);
                service.main_menu_reload();



                let branch_selectize = $(".branch-selectize").get(0).selectize;
                let available_branches = $rootScope.basic_info.branches;
                branch_selectize.clear("silent");
                branch_selectize.clearOptions();

                for (let branch of available_branches){
                    branch.label = branch.name;
                    branch.value = branch.branch_id;
                    branch_selectize.addOption(branch);
                }
                let last_active_branch = $rootScope.basic_info.last_activate_branch;
                branch_selectize.setValue(last_active_branch);
                $(".sidebar_actions").removeClass("uk-hidden");

                elements.removeClass("uk-hidden");
                page_content.attr("id","page_content");
                body.removeClass("login_page login_page_v2");

                call_back();
                let redirect_page = "/";
                if ($rootScope.logged_user_type === "customer_controller"){
                    $(".sidebar_actions").addClass("uk-hidden");
                }

                if($rootScope.logged_user_type === "admin" || $rootScope.logged_user_type === "system_designer"){
                    if (data.last_routed_page){
                        redirect_page = data.last_routed_page;
                    }
                }

                if (redirect){
                    $location.path(redirect_page);
                }



                altair_main_sidebar.init();
                $timeout(function () {
                    let offline_settings = Models.user_setting_by_key("offline",$rootScope);
                    if (offline_settings && Models.connection && Models.offline_switch){
                        ///if logged user available then preparing offline notice on
                        if (Models.logged_user_id($rootScope) && Number(offline_settings.active)){
                            Models.main_header_status(1, "Preparing for offline mode...");
                        }
                    }
                });


            }

        },[],others);
    }

   // basic info scopes
    // ***************************
    //**
    //**
    //**
    // ***************************
   // $rootScope.table_pagination_path = '/base/OmbazarBackEnd/templates/OmbazarBackEnd/resource/parts/table-pagination.html';

}]);

app.filter('range', [function() {
  return function(input, total) {
    total = parseInt(total);

    for (let i=0; i<total; i++) {
        if (i>0){
            input.push(i);
        }

    }

    return input;
  };
}]);

app.filter('if', [function() {
  return function(input, result, comparism='',else_result) {
      if (comparism !== ""){
          if (input==comparism) {
              return result;
          }
          else{
              return else_result;
          }
      }
      else{
          if(input){
              return result;
          }
          else{
              return else_result;
          }
      }
  };
}]);

app.filter('time', [function() {
  return function(input) {
      return moment(input).format("MMMM Do YYYY, h:mm:ss a");
  };
}]);
app.filter('dom_item_data_set', [function() {
  return function(input) {
      if (input !== undefined && input.item_id !== undefined){
          $(".new-cart-button-area [data-id='"+input.item_id+"']").data("item_data",input);
      }

      return true;
  };
}]);

app.filter('image_type_by_block', [function() {
  return function(input) {
      return Models.image_type_by_block(input);
  };
}]);



app.filter('activity_icon', ['$rootScope',function($rootScope) {
  return function(input) {
      let type_of_activities = $rootScope.type_of_activities;
      if (type_of_activities !== undefined){
          let filter = Models.custom_filter(type_of_activities,"label",input);
          if(filter !== undefined){
              return filter.icon;
          }
      }
  };
}]);

app.filter('activity_template', ['$rootScope',function($rootScope) {
  return function(input) {
        return Models.activity_template(input,$rootScope);
  };
}]);

app.filter('controller_type_name', ['$rootScope',function($rootScope) {
  return function(input) {
        let id_type_name = Models.id_type_name(input,$rootScope);
        let text = Models.readable_text(id_type_name);
        return text;
  };
}]);

app.filter('activate_worker', ['$rootScope',function($rootScope) {
  return function(input, result="",else_result="") {
      let activate_worker_id = Models.activate_worker_id($rootScope);
      if (activate_worker_id === input){
          return result;
      }
      else{
          return else_result;
      }
  };
}]);

app.filter('default', [function() {
  return function(input, result) {
      if (input === undefined){
          return result
      }
  };
}]);
app.filter('line_total', function() {
    return function(input, objects,key_name) {
        let item = Models.custom_filter(objects,key_name,input);
        if(item !== undefined){
            let price = Models.amount(item.selling_price * item.quantity);
            return price;
        }
        else{
            return 0;
        }

    };
});
app.filter('line_quantity', function() {
    return function(input, objects,key_name) {
        let item = Models.custom_filter(objects,key_name,input);
        if(item !== undefined){
            return item.quantity;
        }
        else{
            return 0;
        }

    };
});

app.filter('net_stock', function() {
    return function(item_id,stock, cart) {
        let item_info = Models.filter_in_array(cart,{item_id:item_id});
        if (item_info){
            let reserve = item_info.quantity;
            let net_quantity = stock - reserve;
            return net_quantity;
        }
        else{
            return stock;
        }

    };
});

app.filter('object_line_total', [function() {
  return function(input) {
      let item = input;
      let price = item.price;
      let sale = item.sale;
      let vat = item.vat;
      let quantity = item.quantity;

      //for gather rice grand total
      let line_total = 0;
      if (item.sale){
          line_total = item.sale*item.quantity;
      }
      else{
          line_total = item.price*item.quantity;
      }
      let line_vat = line_total*(vat/100);
      let line_total_with_vat = line_total+line_vat;
      return line_total_with_vat;

  };
}]);
app.filter('object_exist', function() {
    return function(input, objects,key_name, result = 0,else_result='not found') {
        let filter_item = Models.custom_filter(objects,key_name,input);
        // console.log("loop");
        if (filter_item !== undefined){
            if (result){
                return result;
            }
            else{
                return '';
            }
        }
        else{
            return else_result;
        }

    };
});

app.filter('point', ['$rootScope',function($rootScope) {
  return function(input,quantity=0) {
      return  Models.point_maker($rootScope,input,quantity);
  };
}]);

app.filter('user_tooltip', function() {
    return function(input) {
        let html = $(".user-tooltip").html();
        let compile = Handlebars.compile(html)(input);
        return compile;
    };
});
app.filter('readable_text', function() {
    return function(input) {
        return Models.readable_text(input);
    };
});



app.directive("stalks",function () {
    let template  = ""+
        "<ul ng-if=\"stalk.stalk.length>0\">\n" +
        '<li data-info="((stalk))" ng-repeat="stalk in stalk.stalk">'+
        '<div class="tree-user">'+
        '<a class="" href="network/((stalk.user_id))" data-uk-tooltip="{pos:\'right\'}" title="((stalk | user_tooltip))">'+
        '<img src="((stalk.image))">'+
        '<span>((stalk.name))</span>'+
        '</a>'+
        '</div>'+
        '<!-- directive: stalks -->'+
        '</li>'+
        "</ul>\n";
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});
app.service('service',['$rootScope',function ($rootScope) {
    this.basic_info = {};
    this.set_basic_info = function () {
        $rootScope.$emit("set_basic_info");
        this.basic_info = $rootScope.basic_info;
    };
    this.get_basic_info = function () {
        return this.basic_info;
    };

    this.main_menu_reload = function () {
        $rootScope.$emit("main_menu_reload");
    };



}]);


app.directive("subMenus",function () {
    let template  = ''+
        '<ul ng-if="menu.menus.length>0">\n' +
        '<li title="((menu.menu_name))" ng-repeat="menu in menu.menus " >\n' +
        '<a href="((menu.link))">\n' +
        '<span class="menu_title">((menu.menu_name))</span>\n' +
        '</a>\n' +
        '\n' +
        '<!-- directive: sub-menus -->' +
        '</li>\n' +
        '</ul>\n';
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});

app.directive("subProductCategories",function () {
    let template  = ''+
        '<ul class="category-menu" ng-if="menu.children.length>0">\n' +
        '<li title="((menu.name))" ng-repeat="menu in menu.children " >\n' +
        '<a href="products/((layout_type))/((menu.id))">\n' +
        '<span class="menu_title">((menu.name))</span>\n' +
        '</a>\n' +
        '\n' +
        '<!-- directive: sub-product-categories -->' +
        '</li>\n' +
        '</ul>\n';
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});


app.directive("subTree",function () {
    let template  = ''+
        '<ul ng-if="item.tree.length>0">\n' +
        '<li id="((item.id))" ng-repeat="item in item.tree " >\n' +
        '((item.menu_name))\n' +
        '<!-- directive: sub-tree -->' +
        '</li>\n' +
        '</ul>\n';
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});
app.directive("subPartsTree",function () {
    let template  = ''+
        '<ul ng-if="item.tree.length>0">\n' +
        '<li id="((item.id))" ng-repeat="item in item.tree " >\n' +
        '((item.name))\n' +
        '<!-- directive: sub-parts-tree -->' +
        '</li>\n' +
        '</ul>\n';
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});

app.directive("subCategories",function () {
    let template  = ''+
        '<ul ng-if="category.categories.length>0">\n' +
        '<li id="((category.id))" ng-repeat="category in category.categories " >\n' +
        '((category.name))\n' +
        '<!-- directive: sub-categories -->' +
        '</li>\n' +
        '</ul>\n';
    return {
        restrict : "M",
        replace : true,
        template : template
    };
});
/// sub document source
app.directive("subDocumentSource",function () {
    let template = '<ul class="md-list md-list-addon" data-uk-sortable="{group:\'connected-group\'}">\n' +
        '                        <li id="((source.id))" ng-repeat="source in source.children">\n' +
        '                            <div class="md-list-addon-element sortable-handler" ng-bind-html="source.icon">\n' +
        '\n' +
        '                            </div>\n' +
        '                            <div class="md-list-content">\n' +
        '                                <span class="md-list-heading">((source.name))</span>\n' +
        '                                <span class="uk-text-small uk-text-muted">((source.description))</span>\n' +
        '                            </div>\n' +
        '<!-- directive: sub-document-source -->' +
        '                        </li>\n' +
        '                    </ul>';

    return {
        restrict : "M",
        replace : true,
        template : template
    };
});

//sub account source
app.directive("subAccountSource",function () {
    let template = '<ul class="md-list md-list-addon uk-sortable" data-uk-sortable="{group:\'connected-group\'}">\n' +
        '                        <li id="((source.id))" ng-repeat="source in source.children">\n' +
        '                            <div class="md-list-addon-element sortable-handler" ng-bind-html="source.icon">\n' +
        '\n' +
        '                            </div>\n' +
        '                            <div class="md-list-content">\n' +
        '                                <span class="md-list-heading">((source.name))</span>\n' +
        '                                <span class="uk-text-small uk-text-muted">((source.description))</span>\n' +
        '                            </div>\n' +
        '<!-- directive: sub-account-source -->' +
        '                        </li>\n' +
        '                    </ul>';

    return {
        restrict : "M",
        replace : true,
        template : template
    };
});

/// install or import collections
app.controller("install",['$scope','$http','$rootScope','service','$timeout',function ($scope,$http,$rootScope,service,$timeout) {
    let function_name = "installed_collections()";
    let extra_data = Models.retrive_request_object(function_name);
    let form_data = Models.form_data_maker("",extra_data);
    $scope.collections = [
    ];
    Models.$http($http,form_data,function (response,status) {
        let find_data = response.find_data;
        for(let collection in find_data){
            $scope.collections.push(find_data[collection]);

        }
    });

    ///upload new collection
    let  token = Models.csrftoken;
    let params = {
        request_type: "post",
        request_name: "upload_collection(request)",
        csrfmiddlewaretoken: token
    };
    Models.drug_drop_upload(params,function (response) {
        let new_data = response.new_collection;
        let collection_name = new_data.collection_name;
        let available = Models.find_index($scope.collections,"collection_name",collection_name);
        $scope.$apply(function () {
            if (available === -1) {
                $scope.collections.push(new_data);
            }else{
                $scope.collections[available] = new_data;
            }
        })
    });



}]);

// Page header to footer basic controller
app.controller("basic",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    let non_requirement_pages = [
        'profile',
        'index',
        'home',
        '',
        'login',
        'logout',
        "add-controller/system_designer",
        "add-controller/seller/registration",
        "forgot-password",
        "login-info-helper",
        "branch-error",
    ];

    let public_pages = [
        "index",
        "",
        "home",
        "registration",
        "doctor-registration",
        "customer-registration",
        "merchant-registration",
        "customer",
        "company",
        "store",
        "branch",
        "switch-site",
        "customer-info",
        "products",
        "item",
        "item-details",
        "flash-sale",
        // "invoice",
        // "bill",
        // "receipt",
        "service",
        "appointments",
        "riders",
        "rider",
        "vendor",
        "add-vendor",
        "registration-success",
    ];
    public_pages = public_pages.concat(non_requirement_pages);
    let branch_less_pages = [
        "index",
        "",
        "home",
        "branch",
        "add-branch",
        "add-controller/admin",
        "add-controller/worker",
        "add-customer",
        "edit-customer",
        "edit-vendor",
        "edit-company",
        "add-company",
        "company",
        "add-vendor",
        "add-transport",
        "edit-branch",
        "edit-profile",
        "branches",
        "branch-error",
        "add-special-item",
        "edit-special-item",
        "special-items",
        "special-item",
        "add-item",
        "edit-item",
        "items",
        "item",
        "registration",
        "customer",
        "vendor",
        "customers",
        "transports",
        "bank-reconciliations",
        "bank-cashes",
        "vendors",
        "handlers/worker",
        "handlers/admin",
        "reports",
        "initiate",
        "companies",
        "payment-reducer",
        "switch-site",
        "db-settings",
        "payments",
        "company_crons",
        "notification-templates",
        "mail-templates",
        "sms-templates",
        "sms-logs",
        "account-source",
        "document-source",
        "mapping",
        "products",
        "customer-info",
        "order",
        "edit-customer-controller",
        "wallet-logs",
        "invoice/courier",
    ];
    let initial_pages = [
        "add-controller/system_designer",
        "settings",
        "account-source",
        "document-source",
        "mapping",
        "handlers/system_designer",
        "activities",
        "profile",
    ];
    initial_pages = initial_pages.concat(branch_less_pages);



    $scope.non_requirement_pages = non_requirement_pages;
    $scope.public_pages = public_pages;
    $scope.initial_pages = initial_pages;
    $scope.branch_less_pages = branch_less_pages;

    $rootScope.document_switch = 0;
    $rootScope.shortcut_important_list_switch = 0;
    $scope.nav_switch = 1;
    $scope.main_header_switch = 0;
    $scope.main_menu_switch = 0;
    $scope.rootScope = $rootScope;
    // When nav template data loaded
    $scope.nav_init = function(){
        $scope.main_header_switch = 1;
    };
    // When main header / logo and branch selector template data loaded
    $scope.main_header_init = function(){
        $scope.main_menu_switch = 1;
    };
    // When main menu template data loaded
    $scope.main_menu_init = function(){
        // altair_main_header.init();
        altair_helpers.full_screen();
        $scope.basic_info_init();

        // console.log('menu init all ok')
    };
    $scope.login_init = function(){
        $location.path("/login");
    };

    $scope.basic_info_init = function(){
        $("#sidebar_main,#header_main,.message-box").removeClass("uk-hidden-small");
        $("#page_content").removeClass("left-margin-remove-small");
        /// When default information available asynchronously
        // Models.estimate_storage(function (space) {
        //     Models.smart_informer(1,"Net storage is "+space+" MB");
        // });
        // console.log(result);

        Models.get_basic_info($http,$rootScope,function (data) {
            // console.log(data);
            let offline_settings = Models.user_setting_by_key("offline",$rootScope);

            let basic_info = data;
            let logged_user_id = basic_info.logged_user_id;
            if (logged_user_id !== undefined){
                $(".sidebar_actions").removeClass("uk-hidden");
            }
            // branch selectize for switch branch for admin/system designer/employee
            $scope.deactive_branch = function(instance){
                $rootScope.basic_info.logged_branch_id = undefined;
                $rootScope.basic_info.logged_branch = undefined;
                let software_info = basic_info.software_info;
                $(".sidebar_logo img").attr("src",software_info.logo);
                instance.setValue("","silent");
                $route.reload();
            };

            // if multiple branch switch off . the branch selectize hidden
            let multiple_branch_setting = Models.software_setting_by_key("multiple_branch",$rootScope);
            if (!multiple_branch_setting){
                $(".branch-selectize").addClass("uk-hidden");
                $rootScope.branch_undo_switch = 0;
            }
            else{
                $rootScope.branch_undo_switch = 1;
            }
            $rootScope.logged_user_type = Models.logged_user_type($rootScope);
            if ($rootScope.logged_user_type !== "customer_controller"){
                Models.custom_selectize(".branch-selectize",{
                    onInitialize:function () {

                        let instance = this;
                        let branches = data.branches;
                        for (let branch of branches){
                            branch.label = branch.name;
                            branch.value = branch.branch_id;
                            instance.addOption(branch);
                        }
                        if ($rootScope.logged_user_type == "seller"){
                            if (branches.length === 1){
                                $(instance.$control).addClass("single-option-selectize");
                            }
                            else{
                                $(instance.$control).removeClass("single-option-selectize");
                            }
                        }

                        $(document).on("click",".return-normal",function () {
                            Models.request_sender($http,"other","deactivate_branch",function (response) {
                                if (response.status){
                                    $scope.deactive_branch(instance);
                                }
                            })
                        });


                        let logged_branch_id = basic_info.logged_branch_id;
                        if (logged_branch_id !== undefined){
                            instance.setValue(logged_branch_id,"silent");
                            $timeout(function () {
                                if ($rootScope.basic_info !== undefined && $rootScope.basic_info.logged_branch !== undefined){
                                    $(".sidebar_logo img").attr("src",$rootScope.basic_info.logged_branch.logo);
                                }

                            });
                            if (offline_settings){
                                if (Models.logged_user_id($rootScope) && Number(offline_settings.active)){
                                    Models.offline_init(function () {
                                        offline_instance.init($scope,$http);
                                    });
                                }
                            }

                        }
                        else{
                            let last_activate_branch = basic_info.last_activate_branch;
                            instance.setValue(last_activate_branch);
                        }

                    },
                    onChange:function (value) {
                        let instance = this;
                        if (value !== ""){
                            Models.request_sender($http,"other","activate_branch",function (response) {
                                if (response.status){
                                    if (response.basic_info !== undefined){
                                        $rootScope.basic_info = response.basic_info;
                                        if (offline_settings){
                                            if (Models.logged_user_id($rootScope) && Number(offline_settings.active)){
                                                Models.offline_init(function () {
                                                    offline_instance.init($scope,$http,true);
                                                });
                                            }
                                        }



                                    }
                                    else{
                                        Models.notify("Basic info not found when activate branch");
                                    }

                                    if ($rootScope.basic_info !== undefined && $rootScope.basic_info.logged_branch !== undefined){
                                        $(".sidebar_logo img").attr("src",$rootScope.basic_info.logged_branch.logo);
                                    }
                                    let page_name = Models.page_name($location);
                                    if (page_name === "branch-error") {
                                        $rootScope.previous_page();
                                    }
                                    else{
                                        $route.reload();
                                    }

                                    /// empty before branch wise data
                                    $rootScope.document_save_items = [];
                                    $rootScope.bank_cashes = undefined;

                                }
                                else{
                                    Models.notify("Activate failed");
                                }
                            },["'"+value+"'"]);
                        }
                        else{
                            $scope.$applyAsync(function () {
                                $scope.deactive_branch(instance);
                            });

                        }

                        let options = Models.get_list_from_selectize(instance);
                        if (options.length === 1){
                            $(instance.$control).addClass("single-option-selectize");
                        }
                        else{
                            $(instance.$control).removeClass("single-option-selectize");
                        }


                    }
                });
            }
            else{
                $(".branch-selectize").addClass("uk-hidden");
            }



            // Get main menus data and initiate main menu
            $scope.menu_init = function(){
                if ($rootScope.basic_info!== undefined){
                    Models.user_menu_init($http,$rootScope,function (menu_list) {
                        $scope.menus = menu_list;
                        $scope.product_categories = [];
                        $("#sidebar_main").removeClass("accordion_mode");
                        $timeout(function () {
                            Models.active_menu($location);
                            altair_main_sidebar.init();
                        });

                    });

                }
                else{
                    $scope.menus = [];
                }

            };
            $scope.menu_init();


            if ($rootScope.basic_info !== undefined) {
                if ($rootScope.basic_info.software_info !== undefined){
                    let software_info = $rootScope.basic_info.software_info;
                    $(".sidebar_logo img").attr('src',software_info.logo);
                    $rootScope.currency = software_info.currency;
                }
            }
            $rootScope.$on("main_menu_reload",function () {
                $scope.menu_init();
            });

            $scope.login_check();

            // get unread notifications
            $rootScope.notification_informer($http);

            if (offline_settings){
                ///if logged user available then preparing offline notice on
                if (Models.logged_user_id($rootScope) && Number(offline_settings.active)){
                    if (Models.connection && Models.offline_switch){
                        Models.main_header_status(1, "Preparing for offline mode...");
                    }

                }
            }
            if (Models.offline_switch && Number(offline_switch)) {
                Models.offline_init(function () {
                    $(window).bind('online', function () {
                        /// auto data sync when navigator is online
                        offline_settings = Models.user_setting_by_key("offline", $rootScope);
                        if (offline_settings) {
                            if (Models.logged_user_id($rootScope) && Number(offline_settings.active)) {
                                offline_instance.init($scope, $http, true);
                            }
                        }
                    });
                });
            }



        });

    };

    $scope.login_check = function(){
        ///public page
        let page_name = Models.page_name($location,[2]);
        let root_page_name = Models.page_name($location);

        for (let p of public_pages){
            if (page_name === p || p === root_page_name){
                $rootScope.logged = 1;
                return true;
            }
        }

        if(!$rootScope.basic_info.logged_user_id){
            // $location.path("/login");
            $rootScope.logged = 0;
            return false;
        }
        else{
            $rootScope.logged = 1;
            return true;
        }
    };
    $scope.page_controller = function(){
        Models.get_basic_info($http,$rootScope,function (basic_data) {
            // if(!$rootScope.basic_info.logged_user_id){
            //     $location.path("/login");
            // }

            let page = Models.page_name($location);
            let page_name = Models.page_name($location,[2]);
            let controller_type = Models.logged_user_type($rootScope);

            $scope.denied_page = function () {
                $rootScope.page_access = 0;
                $rootScope.denied_page_switch = 1;
                $rootScope.document_switch = 0;
                $rootScope.logged = 1;
                return false;
            };


            $scope.access_open = function () {
                $rootScope.page_access = 1;
                $rootScope.logged = 1;
                $rootScope.denied_page_switch = 0;
            };
            $scope.payment_check = function(){
                // check company balance is available if the site is sub domain
                if (Number(basic_data.company_balance) < 0 && !basic_data.is_main_domain){
                    $scope.non_requirement_pages.push("payments");
                    let optional_page = $scope.non_requirement_pages.indexOf(page_name);
                    let root_optional_page = $scope.non_requirement_pages.indexOf(page);
                    if (optional_page === -1 || root_optional_page === -1 ){
                        Models.request_sender($http,"get","sub_domain_balance",function (balance_info) {
                            if (Number(balance_info.company_balance < 0)){
                                $location.path("/payments");
                            }
                            else{
                                $rootScope.basic_info.company_balance = balance_info.company_balance;
                            }
                        });
                    }
                }
            };

            let logged_user_id = $rootScope.basic_info.logged_user_id;

            let public_page = $scope.public_pages.indexOf(page_name);
            let root_public_page = $scope.public_pages.indexOf(page);

            if (public_page !== -1){
                $scope.access_open();
                $scope.payment_check();
                return false;
            }
            else if (root_public_page !== -1 ){
                $scope.access_open();
                $scope.payment_check();
                return false;
            }
            else{
                $scope.payment_check();
                basic_data = $rootScope.basic_info;
                if (controller_type === "system_designer"){
                    let root_initial_page = $scope.initial_pages.indexOf(page_name);
                    let initial_page = $scope.initial_pages.indexOf(page);
                    if ((initial_page === -1) && (root_initial_page === -1)){
                        /// if branch not selected
                        let logged_branch_id = basic_data.logged_branch_id;
                        if (logged_branch_id === undefined){
                            if ($scope.login_check()) {
                                $location.path("/branch-error");
                            }

                        }
                    }
                }
                else{
                    /// if branch not selected
                    let root_initial_page = $scope.branch_less_pages.indexOf(page_name);
                    let initial_page = $scope.branch_less_pages.indexOf(page);
                    if ((initial_page === -1) && (root_initial_page === -1)){
                        /// if branch not selected
                        let logged_branch_id = basic_data.logged_branch_id;
                        if (logged_branch_id === undefined){
                            if ($scope.login_check()) {
                                $location.path("/branch-error");
                            }

                        }
                    }

                }
            }

            if (controller_type === "system_designer"){
                return ;
            }
            else{
                let software_info = basic_data.software_info;
                if (software_info !== undefined){
                    let construction_mode = software_info.construction_mode;
                    if (construction_mode !== undefined){
                        let status = construction_mode.active;
                        if (status){
                            $rootScope.construction_time = construction_mode.date +" "+ construction_mode.time;
                            // console.log($rootScope.construction_time);
                            if (Date.parse($rootScope.construction_time) > Date.now()) {
                                $location.path('/construction-mode');
                                let logged_user = $rootScope.basic_info.logged_user;
                                if (logged_user!==undefined){
                                    let access_menus = logged_user.access_menus;
                                    if (access_menus !== undefined){
                                        $rootScope.basic_info.logged_user.access_menus = [];
                                        service.main_menu_reload();
                                    }
                                }
                            }

                        }
                        else{
                            $rootScope.construction_time = null;
                        }
                    }
                }
            }
            if (page === "profile"){
                $rootScope.logged = 1;
                return ;
            }
            let user_access_menus = Models.user_access_menus($rootScope);
            let get_access_keys = [];

            if ($rootScope.basic_info !== undefined && user_access_menus !== undefined){
                for (let x of user_access_menus){
                    get_access_keys.push(Number(x.value));
                }
                Models.get_main_menus($http,$rootScope,function (main_menus) {
                    let menu_info = Models.custom_filter(main_menus,"link",page_name);
                    if (menu_info !== undefined){
                        let menu_id = menu_info.id;
                        let exist = get_access_keys.indexOf(menu_id);
                        if (exist === -1){
                            $scope.denied_page();

                        }
                        else{
                            $scope.access_open();
                        }
                    }
                    // else if (menu_info === undefined) {
                    //     $scope.denied_page();
                    // }
                    else{
                        $scope.access_open();
                    }
                })
            }
            else if(user_access_menus === undefined){
                $scope.denied_page();
            }
        });


    };
    $scope.sidebar_manage = function(){
        let window_width = $(window).width();
        if (window_width <= 1220){
            altair_main_sidebar.hide_sidebar();
        }
    };

    $scope.$on('$routeChangeStart', function($event, next, current) {
        $scope.page_controller();
        $scope.sidebar_manage();
        Models.page_title_generator($location,$scope,$rootScope);
        /// destroy the before initiate data table for error handle of invoice/document page
        if ($( '#dt_tableHeeshab' ).length){
            let table = $( '#dt_tableHeeshab' ).dataTable().api();
            if (table.context.length){
                table.destroy();
            }
        }

        if (Models.intervals.length){
            for (let item of Models.intervals){
                clearInterval(item.id);
            }
        }
        if (Models.scanners.length){
            for (let item of Models.scanners){
                item.stop();
            }
        }




    });
    $scope.$on('$routeChangeSuccess', function($event, next, current) {
        $("body").click();
        $timeout(function () {
            Models.active_menu($location,true);
        });
        $("#page_content").removeClass("left-margin-remove-small");
        $(".stickyHeaderBag,.menu_section").removeClass("uk-hidden");
        $rootScope.search_switch = false;
        $rootScope.preview_item = undefined;
        $rootScope.shortcut_important_list_switch = 0;
        $rootScope.document_switch = 0;
        $rootScope.rows = [];
        if (!Models.connection && Models.offline_switch){
            setConnected(false);
        }
        if (Models.connection){
            let page_name = Models.page_name($location,[2]);
            let other = {
                data:{
                    page:page_name
                }
            };
            Models.request_sender($http,"post","add_routed_history",function (response) {

            },[],other);
        }

        let root_page_name = Models.page_name($location);
        if (root_page_name !== "login"){
            let elements = $("#header_main,#sidebar_main");
            let body = $("body");
            let page_content = $("#page_content");
            elements.removeClass("uk-hidden");
            page_content.attr("id","page_content");
            body.removeClass("login_page login_page_v2");
        }
        if (!$("body").hasClass("sidebar_main_active")  && $window.width() >= 1220){
            altair_main_sidebar.show_sidebar();
        }

    });

}]);


// Shortcut important list like items,customer,invoices in secondary sidebar
app.controller("shortcut_important_list",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $scope.shortcut_list_on = function () {
        altair_secondary_sidebar.init();
        // console.log("side initiage");
    }
}]);



// Help
app.controller("help",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $timeout(function () {
        altair_md.video_player();
    });
}]);



//add bank cash
app.controller("add_bank_cash",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        /// let's work here for add information
        $timeout(function () {
            Models.init_requirement();
            Models.custom_selectize(".bank-cash-selectize",{
                onInitialize:function () {
                    let that = this;
                    Models.get_bank_cash_types($http,$rootScope,function (data) {
                        for(let item of data){
                            let new_object = {
                                label: item.name,
                                value:item.label
                            };
                            that.addOption(new_object);
                        }
                    })
                }
            })
        });
        $scope.submit = function () {
            let other_data = {
                form_name:".add-bank-cash"
            };
            Models.request_sender($http,'post',"add_bank_cash",function (data) {
                // console.log(data);
                if (data.status){
                    let url = "/bank-cash/"+data.bank_id;
                    Models.add_action(data,$location,url);
                }

            },[],other_data)
        };
        $scope.initial_balance = 0;
        $scope.initial_description_switch = function () {
            let desc_element = $(".initial-description");
            let amount = Number($scope.initial_balance);
            if (amount){
                desc_element.removeClass("uk-hidden");
            }
            else{
                desc_element.addClass("uk-hidden");
            }
        }
    });

}]);


// wallet transactions report
app.controller("wallet_flow",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let user_id = $routeParams.user_id;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let account_id = $routeParams.account_id;
    let branch_id = $routeParams.branch_id;

    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(call_back = function () {},default_data = {}){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            let required_data = {};
            Object.assign(required_data,default_data);
            other.data = required_data;
            Models.request_sender($http,"get","transactions_report",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.report_data = response.report_data;
                    let template = $(".report-template").html();
                    if (template !== undefined){
                        let data = {
                            currency:$rootScope.currency,
                            items:response.report_data
                        };
                        let output = Models.compiler(template,data);
                        $(".report-view-table tbody").html(output);
                    }
                }
                $scope.report_switch = 1;
                $timeout(function () {
                    let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                    $("."+report_view_type).removeClass("uk-hidden");
                });
                call_back();
            },[],other);
        };
        Models.init_requirement();

        Models.custom_selectize(".accounts-type-selectize",{
            optgroupField:"grand_parent_name",
            searchField:["label","grand_parent_name"],
            options:[
                {
                    label:"All accounts",
                    value:"all",
                    grand_parent_name:"All accounts"
                }
            ],
            onInitialize:function () {
                let that = this;
                Models.request_sender($http,"get","accounts_types_data",function (response) {
                    if (response.find_data !== undefined){
                        let groups = ["All accounts"];
                        for (let item_info of response.find_data){
                            let new_option = {
                                label:item_info.name,
                                value:item_info.id,
                                grand_parent_name:item_info.grand_parent_name,

                            };
                            that.addOption(new_option);
                            groups.push(item_info.grand_parent_name);

                        }
                        groups = Models.unique_array(groups);
                        for (let group_name of groups){
                            that.addOptionGroup(group_name,{
                                value:group_name,
                                label:group_name,
                            });
                        }
                        that.setValue("all");
                        if (account_id !== undefined){
                            that.setValue(account_id);
                        }
                    }
                });
            }
        });

        Models.custom_selectize(".report-type-selectize",{
            options:[
                {
                    label:"Accural (Paid and unpaid)",
                    value:"accural_paid_unpaid"
                },
                {
                    label:"Cash and cash equivalents",
                    value:"cash_equivalent"
                },
                {
                    label:"Cash only",
                    value:"cash_only"
                },


            ],
            onInitialize:function () {
                this.setValue("accural_paid_unpaid");
                if (report_type !== undefined){
                    this.setValue(report_type);
                }
            }
        });
        Models.custom_selectize(".user-selectize",{
            optgroupField:"user_type",
            optgroups: [
                {
                    label:"Customer",
                    value:"Customer",
                },
                {
                    label:"Vendor",
                    value:"Vendor",
                },
                {
                    label:"All contacts",
                    value:"all",
                },


            ],
            searchField:["label","member_id","name","mobile","company_name"],
            onInitialize:function () {
                let that = this;
                that.addOption({
                    label:"All contacts",
                    value:"all"
                });
                that.setValue("all");
                Models.request_sender($http,"get","user_search",function (data) {
                    // console.log(data);
                    if (data.find_data !== undefined){
                        for (let user_info of data.find_data){
                            user_info.label = user_info.name;
                            user_info.value = user_info.user_id;
                            that.addOption(user_info);
                        }
                    }
                    if (user_id !== undefined){
                        that.setValue(user_id);
                    }

                },["''"]);

            },
            onType:function (value) {
                let that = this;
                if (!that.currentResults.total){
                    Models.request_sender($http,"get","user_search",function (data) {
                        // console.log(data);
                        if (data.find_data !== undefined){
                            for (let user_info of data.find_data){
                                user_info.label = user_info.name;
                                user_info.value = user_info.user_id;
                                that.addOption(user_info);
                            }
                            that.refreshOptions();
                        }

                    },["'"+value+"'"]);
                }

            },
        });
        Models.custom_selectize(".report-branch-selectize",{
            onInitialize:function () {
                let instance = this;
                instance.addOption({
                    label:"All branch",
                    value:"all"
                });
                Models.get_branches($http,$rootScope,function (branches) {
                    for(let branch of branches){
                        instance.addOption({
                            value:branch.branch_id,
                            label:branch.name
                        });
                    }
                    let logged_branch = Models.logged_branch_id($rootScope);
                    instance.setValue(logged_branch);
                    if (branch_id !== undefined){
                        instance.setValue(branch_id);
                    }
                });

            }
        });


        Models.date_shortcut_of_report(function () {
            let required_data = {};
            let user_selectize = $(".user-selectize").get(0).selectize;
            let report_type_selectize = $(".report-type-selectize").get(0).selectize;
            let date_shortcut_selectize = $(".date-shortcut-selectize").get(0).selectize;
            let accounts_type_selectize = $(".accounts-type-selectize").get(0).selectize;
            let branch_selectize = $(".report-branch-selectize").get(0).selectize;
            let date_shortcut_options = Models.get_list_from_selectize(date_shortcut_selectize);
            if (user_id !== undefined){
                user_selectize.setValue(user_id);
                required_data.user_id = user_id;
            }
            if (report_type !== undefined){
                report_type_selectize.setValue(report_type);
                required_data.report_type = report_type;
            }
            if (start_date !== undefined){
                $("[name='start_date']").val(start_date);
                required_data.start_date = start_date;
            }
            if (end_date !== undefined){
                $("[name='end_date']").val(end_date);
                required_data.end_date = end_date;
            }
            let shortcut_option = Models.filter_in_array(date_shortcut_options,{
                start_date:start_date,
                end_date:end_date,
            });
            if (shortcut_option){
                date_shortcut_selectize.setValue(shortcut_option.value,"silent");
            }
            else if(start_date !== undefined || end_date !== undefined){
                date_shortcut_selectize.setValue("Custom","silent");
            }
            if (account_id !== undefined){
                accounts_type_selectize.setValue(account_id);
                required_data.accounts_type = account_id;
            }
            if (branch_id !== undefined){
                branch_selectize.setValue(branch_id);
                required_data.branch_id = branch_id;
            }


            Models.request_sender($http,"get","wallet_flow_requirement_data",function (response) {

                user_selectize.setValue(response.customer_id);
                accounts_type_selectize.setValue(response.account_id);
                branch_selectize.setValue("all");
                $scope.update_report(function () {

                },required_data);
            });

        });

    });
}]);

// store wallet transactions report
app.controller("store_wallet_flow",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let user_id = $routeParams.user_id;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let account_id = $routeParams.account_id;
    let branch_id = $routeParams.branch_id;

    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(call_back = function () {},default_data = {}){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            let required_data = {};
            Object.assign(required_data,default_data);
            other.data = required_data;
            Models.request_sender($http,"get","transactions_report",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.report_data = response.report_data;
                    let template = $(".report-template").html();
                    if (template !== undefined){
                        let data = {
                            currency:$rootScope.currency,
                            items:response.report_data
                        };
                        let output = Models.compiler(template,data);
                        $(".report-view-table tbody").html(output);
                    }
                }
                $scope.report_switch = 1;
                $timeout(function () {
                    let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                    $("."+report_view_type).removeClass("uk-hidden");
                });
                call_back();
            },[],other);
        };
        Models.init_requirement();

        Models.custom_selectize(".accounts-type-selectize",{
            optgroupField:"grand_parent_name",
            searchField:["label","grand_parent_name"],
            options:[
                {
                    label:"All accounts",
                    value:"all",
                    grand_parent_name:"All accounts"
                }
            ],
            onInitialize:function () {
                let that = this;
                Models.request_sender($http,"get","accounts_types_data",function (response) {
                    if (response.find_data !== undefined){
                        let groups = ["All accounts"];
                        for (let item_info of response.find_data){
                            let new_option = {
                                label:item_info.name,
                                value:item_info.id,
                                grand_parent_name:item_info.grand_parent_name,

                            };
                            that.addOption(new_option);
                            groups.push(item_info.grand_parent_name);

                        }
                        groups = Models.unique_array(groups);
                        for (let group_name of groups){
                            that.addOptionGroup(group_name,{
                                value:group_name,
                                label:group_name,
                            });
                        }
                        that.setValue("all");
                        if (account_id !== undefined){
                            that.setValue(account_id);
                        }
                    }
                });
            }
        });

        Models.custom_selectize(".report-type-selectize",{
            options:[
                {
                    label:"Accural (Paid and unpaid)",
                    value:"accural_paid_unpaid"
                },
                {
                    label:"Cash and cash equivalents",
                    value:"cash_equivalent"
                },
                {
                    label:"Cash only",
                    value:"cash_only"
                },


            ],
            onInitialize:function () {
                this.setValue("accural_paid_unpaid");
                if (report_type !== undefined){
                    this.setValue(report_type);
                }
            }
        });
        Models.custom_selectize(".user-selectize",{
            optgroupField:"user_type",
            optgroups: [
                {
                    label:"Customer",
                    value:"Customer",
                },
                {
                    label:"Vendor",
                    value:"Vendor",
                },
                {
                    label:"All contacts",
                    value:"all",
                },


            ],
            searchField:["label","member_id","name","mobile","company_name"],
            onInitialize:function () {
                let that = this;
                that.addOption({
                    label:"All contacts",
                    value:"all"
                });
                that.setValue("all");
                Models.request_sender($http,"get","user_search",function (data) {
                    // console.log(data);
                    if (data.find_data !== undefined){
                        for (let user_info of data.find_data){
                            user_info.label = user_info.name;
                            user_info.value = user_info.user_id;
                            that.addOption(user_info);
                        }
                    }
                    if (user_id !== undefined){
                        that.setValue(user_id);
                    }

                },["''"]);

            },
            onType:function (value) {
                let that = this;
                if (!that.currentResults.total){
                    Models.request_sender($http,"get","user_search",function (data) {
                        // console.log(data);
                        if (data.find_data !== undefined){
                            for (let user_info of data.find_data){
                                user_info.label = user_info.name;
                                user_info.value = user_info.user_id;
                                that.addOption(user_info);
                            }
                            that.refreshOptions();
                        }

                    },["'"+value+"'"]);
                }

            },
        });
        Models.custom_selectize(".report-branch-selectize",{
            onInitialize:function () {
                let instance = this;
                instance.addOption({
                    label:"All branch",
                    value:"all"
                });
                Models.get_branches($http,$rootScope,function (branches) {
                    for(let branch of branches){
                        instance.addOption({
                            value:branch.branch_id,
                            label:branch.name
                        });
                    }
                    let logged_branch = Models.logged_branch_id($rootScope);
                    instance.setValue(logged_branch);
                    if (branch_id !== undefined){
                        instance.setValue(branch_id);
                    }
                });

            }
        });


        Models.date_shortcut_of_report(function () {
            let required_data = {};
            let user_selectize = $(".user-selectize").get(0).selectize;
            let report_type_selectize = $(".report-type-selectize").get(0).selectize;
            let date_shortcut_selectize = $(".date-shortcut-selectize").get(0).selectize;
            let accounts_type_selectize = $(".accounts-type-selectize").get(0).selectize;
            let branch_selectize = $(".report-branch-selectize").get(0).selectize;
            let date_shortcut_options = Models.get_list_from_selectize(date_shortcut_selectize);
            if (user_id !== undefined){
                user_selectize.setValue(user_id);
                required_data.user_id = user_id;
            }
            if (report_type !== undefined){
                report_type_selectize.setValue(report_type);
                required_data.report_type = report_type;
            }
            if (start_date !== undefined){
                $("[name='start_date']").val(start_date);
                required_data.start_date = start_date;
            }
            if (end_date !== undefined){
                $("[name='end_date']").val(end_date);
                required_data.end_date = end_date;
            }
            let shortcut_option = Models.filter_in_array(date_shortcut_options,{
                start_date:start_date,
                end_date:end_date,
            });
            if (shortcut_option){
                date_shortcut_selectize.setValue(shortcut_option.value,"silent");
            }
            else if(start_date !== undefined || end_date !== undefined){
                date_shortcut_selectize.setValue("Custom","silent");
            }
            if (account_id !== undefined){
                accounts_type_selectize.setValue(account_id);
                required_data.accounts_type = account_id;
            }
            if (branch_id !== undefined){
                branch_selectize.setValue(branch_id);
                required_data.branch_id = branch_id;
            }


            Models.request_sender($http,"get","store_wallet_flow_requirement_data",function (response) {
                for (let account_id of response.account_ids) {
                    accounts_type_selectize.addItem(account_id);
                }

                user_selectize.setValue('all');
                branch_selectize.setValue(response.branch_id);
                $scope.update_report(function () {

                },required_data);
            });

        });

    });
}]);

// Cart
app.controller("cart",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.multiple_script_loader([
        "static/app/assets/js/plugins/js-cookie-master/src/js.cookie.js",
        "static/app/assets/js/plugins/jquery-pos-master/jquery.pos.js",
    ],function () {
        Models.get_basic_info($http,$rootScope,function (data) {
            $scope.software_info = Models.software_info($rootScope);
            $scope.load_cart =  function(){

                // for cart
                $rootScope.cart_switch = 1;
                $rootScope.cart = [];
                $rootScope.timeout = $timeout;
                $scope.products_switch = 1;
                let before_item = [];
                let cookies = Cookies.getJSON();
                // console.log(cookies);
                for (let x in cookies){
                    if(x !== 'PHPSESSID' && x !== 'holds' && x !== 'logged_user_id'){
                        before_item.push(x);
                    }
                }
                Models.request_sender($http,"get","cart_items",function (response) {
                    let finds = response.find_data;
                    // console.log(finds);
                    for (let item of finds){
                        let branch_item_id = item.branch_item_id;
                        let cart_ob = cookies[branch_item_id];
                        item.quantity = cart_ob.quantity;
                        if (item.stock <= 0 && Number(item.stock_trace)){

                        }
                        else{
                            $rootScope.cart.push(item);
                        }


                    }
                    $scope.calculate();

                    $timeout(function () {
                        // $scope.items_load();
                        if (Models.page_name($location) !== "login"){
                            $(".stickyHeaderBag,.menu_section").removeClass("uk-hidden");
                        }

                    });

                },["'"+before_item+"'"]);

                $rootScope.bag_switch = function(){
                    $(".cart").toggleClass("cart-hidden");
                    if (!$(".cart").hasClass("cart-hidden")){
                        $timeout(function () {
                            Models.cart_size($rootScope);
                        });
                        $scope.calculate();
                    }
                };
                $rootScope.bag_open = function(){
                    $(".cart").removeClass("cart-hidden");
                    $scope.calculate();
                    $timeout(function () {
                        Models.cart_size($rootScope);
                    });
                };
                $rootScope.bag_close = function(){
                    $(".cart").addClass("cart-hidden");
                };
                $rootScope.add_to_cart = function(branch_item_id,$event=0,from_preview=false){
                    if ($event){
                        $event.stopImmediatePropagation();
                    }
                    let item_info = null;
                    if (from_preview){
                        item_info = $rootScope.preview_item;
                    }


                    Models.add_to_cart($rootScope,$scope, branch_item_id,1,false,item_info);

                    $scope.message = false;

                };
                $rootScope.delete_cart_item = function($index,branch_item_id){
                    $rootScope.cart.splice($index, 1);
                    Cookies.remove(branch_item_id);
                    $timeout(function () {
                        $scope.calculate();
                    });

                };
                $rootScope.left_to_cart = function(branch_item_id,$event){
                    $event.stopImmediatePropagation();
                    let index = Models.index_number($rootScope.cart,"branch_item_id",branch_item_id);
                    let item = $rootScope.cart[index];
                    let before_quantity = item.quantity;
                    let net_quantity = Number(before_quantity)-1;
                    if(net_quantity > 0 ){
                        Models.add_to_cart($rootScope,$scope, branch_item_id,net_quantity,true);
                    }
                    else{
                        $scope.delete_cart_item(index,branch_item_id);
                    }

                };
                $rootScope.change_quantity = function(branch_item_id,quantity){
                    quantity = Number(quantity);
                    let index = Models.index_number($rootScope.cart,"branch_item_id",branch_item_id);
                    if(quantity > 0 ){
                        Models.add_to_cart($rootScope,$scope, branch_item_id,quantity,true);
                    }
                    else{
                        $scope.delete_cart_item(index,branch_item_id);
                    }
                };


                $scope.total_amount = 0;
                $scope.total_item = 0;
                $scope.calculate = function(){
                    $scope.doc_type = "invoice";
                    let cart_items = $rootScope.cart;
                    let calculation = Models.invoice_bill_calculation($scope,true,cart_items,true);
                    let calculate_data = calculation.calculation();
                    for (let item of calculate_data.items_for_offline){
                        let filter = Models.filter_in_array(cart_items,{branch_id:item.branch_id,item_id:item.item_id},true);
                        filter.forEach(function (cart_item,index) {
                            $rootScope.cart[index]['bonus_quantity'] = item.bonus_quantity;
                            $rootScope.cart[index]['line_total'] = item.line_total;
                            
                            if(cart_item.stock < cart_item.quantity + item.bonus_quantity) {
                                $rootScope.change_quantity(cart_item.branch_item_id,cart_item.quantity - 1);
                                let add_button = $("[data-item-id='"+cart_item.branch_item_id+"']").find(".cart-item-add");
                                let add_button2 = $(".cart-item-add[data-item-id='"+cart_item.branch_item_id+"']");
                                add_button.addClass("disabled");
                                add_button2.addClass("disabled");
                            }
                            else if(cart_item.stock == cart_item.quantity + item.bonus_quantity) {
                                let add_button = $("[data-item-id='"+cart_item.branch_item_id+"']").find(".cart-item-add");
                                let add_button2 = $(".cart-item-add[data-item-id='"+cart_item.branch_item_id+"']");
                                add_button.addClass("disabled");
                                add_button2.addClass("disabled");
                            }

                            else{
                                let add_button = $("[data-item-id='"+cart_item.branch_item_id+"']").find(".cart-item-add");
                                let add_button2 = $(".cart-item-add[data-item-id='"+cart_item.branch_item_id+"']");
                                add_button.removeClass("disabled");
                                add_button2.removeClass("disabled");
                            }


                        });
                    }
                    $scope.grand_total = calculate_data.grand_total;
                    $scope.actual_total_price = calculate_data.actual_total_price;
                    $scope.total_item = cart_items.length;
                    $scope.net_payable_amount = calculate_data.net_payable_amount;
                    $scope.round_amount = calculate_data.round_amount;
                    $scope.total_vat = calculate_data.total_vat;
                    $scope.discount = calculate_data.discount;
                    $scope.offer_discount = calculate_data.offer_discount;
                    $scope.total_bonus_amount = calculate_data.total_bonus_amount;
                    $scope.total_cash_back = calculate_data.total_cash_back;
                    $scope.total_transport_cost = calculate_data.total_transport_cost;
                    // $('.odometer').html($scope.total_amount);
                    $(".modal-calculation .item-total span").text($scope.actual_total_price+" "+$rootScope.currency);
                    $(".modal-calculation .net-payable-amount span").text($scope.net_payable_amount+" "+$rootScope.currency);

                    $(".modal-calculation .vat,.modal-calculation .discount,.modal-calculation .offer-discount,.modal-calculation .bonus,.modal-calculation .cash-back,.modal-calculation .transport-cost").addClass("uk-hidden");
                    if ($scope.total_vat > 0){
                        $(".modal-calculation .vat").removeClass("uk-hidden").find("span").text($scope.total_vat+" "+$rootScope.currency);
                    }
                    if ($scope.discount > 0){
                        $(".modal-calculation .discount").removeClass("uk-hidden").find("span").text($scope.discount+" "+$rootScope.currency);
                    }
                    if ($scope.offer_discount > 0){
                        $(".modal-calculation .offer-discount").removeClass("uk-hidden").find("span").text($scope.offer_discount+" "+$rootScope.currency);
                    }
                    if ($scope.total_bonus_amount > 0){
                        $(".modal-calculation .bonus").removeClass("uk-hidden").find("span").text($scope.total_bonus_amount+" "+$rootScope.currency);
                    }
                    if ($scope.total_cash_back > 0){
                        $(".modal-calculation .cash-back").removeClass("uk-hidden").find("span").text($scope.total_cash_back+" "+$rootScope.currency);
                    }
                    if ($scope.total_transport_cost > 0){
                        $(".modal-calculation .transport-cost").removeClass("uk-hidden").find("span").text($scope.total_transport_cost+" "+$rootScope.currency);
                    }

                    Models.init_requirement();
                    if ($rootScope.cart.length === 1 ||$rootScope.cart.length === 0){
                        $timeout(function () {
                            Models.cart_size($rootScope);
                        });
                    }

                };
                $scope.clear_cart = function(){
                    for (let item of $rootScope.cart){
                        Cookies.remove(item.branch_item_id);
                    }
                    $rootScope.cart = [];
                    $("[name='discount']").val("");
                    $scope.calculate();
                    Models.init_requirement();
                    $timeout(function () {
                        Models.cart_size($rootScope);
                    });
                };
                $rootScope.clear_cart = function(){
                    $scope.clear_cart();
                };


                $("body").on("blur",".quantity",function () {
                    let quantity = Number($(this).val());
                    if (quantity === ""){
                        quantity = 0;
                    }
                    let branch_item_id = $(this).closest("tr").attr("data-id");
                    $scope.$apply(function () {
                        $rootScope.change_quantity(branch_item_id,quantity);

                    });
                });
                $("#page_content").on("click",".cart .discount-type button",function (e) {
                    $scope.$apply(function () {
                        $scope.calculate();
                    });
                });
                $("#page_content").on("keyup",".cart [name='discount']",function () {
                    $scope.$apply(function () {
                        $scope.calculate();
                    });
                });
                $scope.add_self_payment = function(){
                    let user_balance = 0;
                    let user_instance = Models.get_selectize_instance(".cart-user-search");
                    if (user_instance){
                        let user_info = $(user_instance.$input).data("user_info");
                        if (user_info){
                            user_balance = user_info.balance;
                        }
                    }

                    if (Number(user_balance) >= $scope.net_payable_amount){
                        Models.add_self_payment_method($http,$rootScope,true);
                    }
                    else{
                        Models.remove_self_payment_method();

                    }
                };
                $scope.submit = function($event){
                    let logged_user_type = Models.logged_user_type($rootScope);
                    if (!Models.logged_user_id($rootScope)){
                        let template = $(".modal-login").html();
                        if (template !== undefined){
                            Models.confirm_positive(template,function (modal) {
                                let dialog = $(modal.dialog);
                                let tab_name = "Login";
                                let active_tab = dialog.find('#order_login li.uk-active:visible').children("a");
                                if (active_tab.length){
                                    tab_name = active_tab.text();
                                }
                                if (tab_name.toLowerCase() === 'login'){
                                    let elements = $("#header_main,#sidebar_main");
                                    let body = $("body");
                                    let page_content = $("#page_content");
                                    $rootScope.login($scope,page_content,elements,body,{
                                        form_name:dialog.find(".modal-login-form")
                                    },function () {
                                        Models.notify("You are now successfully logged in.");
                                        $scope.submit();
                                        $rootScope.bag_open();
                                        modal.hide();
                                    });
                                }
                                else{
                                    Models.request_sender($http,"get","controller_enrol_basic_info",function (data) {
                                        // console.log(data);
                                        if (data.status){
                                            let member_id = data.member_id;
                                            let others = {
                                                form_name:dialog.find(".modal-add-controller"),
                                                data:{
                                                    member_id:member_id
                                                }
                                            };
                                            others.data.login_schedule_switch = 0;
                                            others.data.login_schedule = "";

                                            Models.request_sender($http,'post',"customer_registration",function (data) {
                                                // console.log(data);
                                                if (data.status){
                                                    /// auto login
                                                    let elements = $("#header_main,#sidebar_main");
                                                    let body = $("body");
                                                    let page_content = $("#page_content");
                                                    Models.notify("Registration success");
                                                    $rootScope.login($scope,page_content,elements,body,others,function () {
                                                        $scope.submit();
                                                        $rootScope.bag_open();
                                                        modal.hide();
                                                    });

                                                }

                                            },["'customer_controller'"],others)



                                        }

                                    },["'customer_controller'"],{
                                        data:{
                                            registration:true
                                        }
                                    });
                                }

                            },function () {

                            },{
                                labels:{Ok:"Ok",Cancel:"Cancel"},
                                font_size:"normal",
                                onModalShow:function (modal) {
                                    let dialog = $(modal.dialog);
                                    Models.init_requirement();
                                    $rootScope.bag_close();
                                    let options = {
                                        type:"courier_area",
                                        class_name:".area-chooser",
                                        editable:false
                                    };
                                    Models.tag_chooser($http,$scope,function (element) {

                                    },options);

                                    dialog.find("#order_login").on("change.uk.tab",function (event,active) {
                                        let tab_name = active.find("a").text();
                                    });


                                }
                            },true);
                        }

                        return;
                    }

                    let template = $(".payment-form").html();
                    if (template !== undefined){
                        Models.confirm_positive(template,function (modal) {

                            let other = {
                                form_name:".payment-info",
                                data:{
                                    type_option:"cash_sale",
                                    document_sub_type:"cash_sale",
                                    document_type:"invoice",
                                }
                            };
                            let bank_id_selectize = $(".payment-method-selectize").get(0).selectize;
                            let options = Models.get_list_from_selectize(bank_id_selectize);
                            let bank_id = bank_id_selectize.getValue();
                            if (bank_id === ""){
                                Models.notify("Select payment method");
                                return;
                            }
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

                            let user_selector,user_selectize;
                            let user_id = "";
                            user_selector = $(".cart-user-search");
                            if (user_selector.length){
                                user_selectize = user_selector.get(0).selectize;
                                user_id = user_selectize.getValue();
                                other.data.receiver_id = user_id;
                            }
                            let data_list = [];
                            for (let item of $rootScope.cart){
                                let rate = item.selling_price;
                                if (item.offer_price > 0){
                                    rate = item.offer_price;
                                }
                                data_list = data_list.concat([
                                    {
                                        name:"item_id[]",
                                        value: item.item_id
                                    },
                                    {
                                        name:"branch_id[]",
                                        value: item.branch_id
                                    },

                                    {
                                        name:"rate[]",
                                        value: rate
                                    },
                                    {
                                        name:"quantity[]",
                                        value: item.quantity
                                    },
                                    {
                                        name:"item_unit[]",
                                        value: item.default_unit_id
                                    },
                                    {
                                        name:"commission[]",
                                        value: 0
                                    },

                                ]);

                            }
                            other.data_list = data_list;
                            let discount = 0;
                            let discount_type = "flat";
                            if ($(".calculation").find("[name='discount']").length){
                                discount = $(".calculation").find("[name='discount']").val();
                                discount_type = $(".discount-type .uk-active").attr("data-type");
                            }

                            other.data.discount = discount;
                            other.data.discount_type = discount_type;
                            $(".pos-payment-button").text("Loading...");
                            $scope.rootScope = $rootScope;
                            other.data.courier_id = "0";
                            other.data.courier = true;
                            let courier_instance = Models.get_selectize_instance(".courier-selectize");
                            if (courier_instance){
                                other.data.courier_id = courier_instance.getValue();
                            }
                            Models.request_sender($http,"post","order",function (response) {
                                if(response.status){
                                    modal.hide();
                                    $(".pos-payment-button").text("Order");
                                    $scope.clear_cart();
                                    let net_item_stocks = response.stock_updates;
                                    for (let item of net_item_stocks){
                                        let index = Models.index_number($scope.rows,"branch_item_id",item.branch_item_id);
                                        if (index !== -1){
                                            if (Number(item.stock)){
                                                $scope.rows[index].stock = item.stock;
                                            }
                                            else{
                                                $scope.rows.splice(index,1);
                                            }

                                        }
                                    }


                                    $location.path('order/customer_order');
                                    $scope.message = "Your last order <a target='_blank' href='order/customer_order/"+response.document_id+"/1/1/"+logged_user_id+"'>Preview</a>";
                                    $rootScope.bag_close();
                                }
                                else{
                                    $(".pos-payment-button").text("Failed");
                                }
                            },[],other,$scope);

                        },function () {
                            $scope.calculate();
                        },{
                            labels:{Ok:"Payment",Cancel:"Close"},
                            font_size:"normal",
                            onModalShow:function (modal) {
                                let dialog = $(modal.dialog);
                                Models.request_sender($http,"get","get_customer_by_controller",function (customer_info) {
                                    if (customer_info.id !== undefined){
                                        let template = $(".user-info-template").html();
                                        if (template !== undefined){
                                            customer_info.currency = $rootScope.currency;
                                            let output = Models.compiler(template,customer_info);
                                            modal.find(".modal-user-info").html(output);
                                            $("[name='shipping_address']").val(customer_info.address_line_1);
                                            $scope.cart_user_search(function () {
                                                Models.custom_selectize(".location-selectize",{
                                                    onChange:function (value) {
                                                        let selectize = this;
                                                        let instance = Models.get_selectize_instance(".uk-modal-content .courier-selectize");
                                                        if (value !== "" && value !== undefined){
                                                            let area = value;
                                                            let couriers = Models.get_list_from_selectize(instance);
                                                            let current_courier = Models.filter_in_array(couriers,{id:instance.getValue()});
                                                            if (current_courier){
                                                                let current_courier_areas = current_courier.areas;
                                                                let area_rule = Models.filter_in_array(current_courier_areas,{
                                                                    area:area
                                                                });
                                                                if (area_rule){
                                                                    Models.get_courier_pricing_rules($http,$rootScope,function (rules) {
                                                                        let rule_info = Models.filter_in_array(rules,{id:area_rule.rule});
                                                                        $(instance.$input).data("rules",rule_info.rule_items);
                                                                        $scope.calculate();
                                                                        $timeout(function () {
                                                                            $scope.add_self_payment();
                                                                        });


                                                                    });
                                                                }
                                                                else{
                                                                    $(instance.$input).data("rules",[]);
                                                                    $scope.calculate();
                                                                    $timeout(function () {
                                                                        $scope.add_self_payment();
                                                                    });
                                                                }

                                                            }

                                                        }
                                                        else{
                                                            $(instance.$input).data("rules",[]);
                                                            $scope.calculate();
                                                            $timeout(function () {
                                                                $scope.add_self_payment();
                                                            });
                                                        }
                                                    }
                                                });

                                                $scope.courier_init(function () {

                                                });
                                                $scope.payment_method_init();
                                            });

                                            Models.init_requirement();
                                            altair_uikit.reinitialize_grid_margin();
                                        }
                                    }

                                },["'"+Models.logged_user_id($rootScope)+"'"]);


                            }
                        });
                    }


                };
                $scope.payment_method_init = function (call_back = function () {}) {
                    Models.payment_method_initiate({
                        customer_payments:$scope.customer_payments,
                        public_view:1,
                        products_page:$rootScope.products_page,
                        http:$http,
                        rootScope:$rootScope,
                        self_payment:false,
                        cash_on_delivery:true,
                        onBankCashSet:function (selectize) {
                            let options = Models.get_list_from_selectize(selectize);
                            let filter = Models.filter_in_array(options,{type:"cash_on_delivery"});
                            if (filter){
                                selectize.setValue(filter.value);
                                $scope.calculate();
                            }
                            call_back();
                        },
                        onChangeDone:function () {
                            Models.init_requirement();
                            altair_uikit.reinitialize_grid_margin();
                        }
                    });
                };
                $scope.courier_init = function (call_back=function () {}) {
                    /// payment method
                    if ($(".courier-selectize").length){
                        Models.custom_selectize(".courier-selectize",{
                            onInitialize: function () {
                                // console.log("courier initiaze");
                                let selectize = this;
                                // if (!Models.logged_user_id($rootScope)){
                                //     $(".courier-selectize").addClass("uk-hidden");
                                // }
                                // else{
                                //     $(".courier-selectize").removeClass("uk-hidden");
                                // }
                                Models.get_couriers($http,$rootScope,function (data) {
                                    let default_found = false;
                                    let default_courier = 0;
                                    for (let item of data){
                                        item.label = item.name;
                                        item.value = item.id;
                                        selectize.addOption(item);
                                        if (Number(item.default_courier)){
                                            default_found = true;
                                            default_courier = item.id;
                                        }
                                    }
                                    if (!default_found && data.length){
                                        default_courier = data[0].id;
                                    }

                                    let storage_courier = localStorage.getItem('default_courier');
                                    if (storage_courier !== undefined && storage_courier !== 'undefined' && storage_courier){
                                        let check = Models.filter_in_array(data,{id:storage_courier});
                                        if (check){
                                            default_courier = storage_courier;
                                        }

                                    }
                                    else{
                                        localStorage.setItem('default_courier',default_courier);

                                    }

                                    selectize.setValue(default_courier);
                                    call_back();

                                });


                            },
                            onChange:function (value) {
                                let instance = this;
                                let location_selectize = Models.get_selectize_instance(".location-selectize");
                                location_selectize.clearOptions();
                                if (value !== "" && location_selectize){
                                    localStorage.setItem('default_courier',value);
                                    let couriers = Models.get_list_from_selectize(this);
                                    let current_courier = Models.filter_in_array(couriers,{id:value});
                                    if (current_courier) {
                                        let current_courier_areas = current_courier.areas;
                                        Models.get_tags($http,$rootScope,"courier_area",function (data) {
                                            for (let area of data){
                                                let filter = Models.filter_in_array(current_courier_areas,{
                                                    area:area.id
                                                });
                                                if (filter){
                                                    area.label = area.tag;
                                                    area.value = area.id;
                                                    location_selectize.addOption(area);
                                                }
                                            }
                                            let user_instance = Models.get_selectize_instance(".uk-modal-content .cart-user-search");
                                            if (user_instance){
                                                let user_data = $(user_instance.$input).data("user_info");
                                                location_selectize.setValue(user_data.area);

                                            }
                                        })
                                    }
                                }


                            },

                        });
                    }
                };

                $timeout(function () {
                    Models.cart_size($rootScope);
                    Models.cart_items_columns_manage();
                    if ($rootScope.products_page){
                        $(".discount-area").addClass("uk-hidden");
                    }
                },1000);

                $(".cart .uk-overflow-container").resize(function () {
                    Models.cart_items_columns_manage();
                });
                let logged_user_id = Models.logged_user_id($rootScope);
                let logged_user_type = Models.logged_user_type($rootScope);
                $rootScope.user_chooser = true;
                $scope.cart_user_search = function(call_back=function () {}){
                    $timeout(function () {
                        Models.custom_selectize(".cart-user-search",{
                            searchField: ['label','value','member_id','company_name'],
                            create:function(input) {
                                return {
                                    value: input,
                                    label: input,
                                    name: input,
                                    mobile: $(".new-user-form #mobile").val(),
                                }
                            },
                            onInitialize:function () {
                                let that = this;
                                let instance = this;

                                if ($rootScope.products_page){
                                    $(".add-cart-user").addClass("uk-hidden");
                                    Models.request_sender($http,"get","customer_by_controller",function (user_info) {
                                        if (user_info.id !== undefined){
                                            user_info.label = user_info.name;
                                            user_info.value = user_info.user_id;
                                            that.addOption(user_info);
                                            that.setValue(user_info.user_id);
                                        }
                                        call_back();

                                    },["'"+Models.logged_user_id($rootScope)+"'"]);
                                }
                                else{
                                    Models.get_document_save_customers($rootScope,function (data) {
                                        let users = data;

                                        for (let user_info of users){
                                            user_info.label = user_info.name;
                                            user_info.value = user_info.user_id;
                                            that.addOption(user_info);
                                        }
                                        if (!users.length){
                                            let user_type = "customer";
                                            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                                // console.log(data);
                                                let other_user_selectize = null;
                                                let other_user_select = $("select.cart-user-search").not(instance.$input);

                                                if (other_user_select.length) {
                                                    other_user_selectize = other_user_select.get(0).selectize;
                                                }

                                                if (data.find_data !== undefined){
                                                    for (let user_info of data.find_data){
                                                        $rootScope.document_save_customers.push(user_info);
                                                        user_info.label = user_info.name;
                                                        user_info.value = user_info.user_id;
                                                        that.addOption(user_info);
                                                        if (other_user_selectize){
                                                            other_user_selectize.addOption(user_info);
                                                        }

                                                    }
                                                    // that.refreshOptions();
                                                }

                                            },["'"+user_type+"'","''"]);
                                        }
                                    });

                                }
                            },
                            onType:function (value) {
                                let that = this;
                                let instance = this;
                                let user_id = "";
                                if (!$rootScope.products_page){
                                    if (!that.currentResults.total){
                                        let user_type = "customer";
                                        Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                            // console.log(data);
                                            let other_user_selectize = null;
                                            let other_user_select = $("select.cart-user-search").not(instance.$input);

                                            if (other_user_select.length) {
                                                other_user_selectize = other_user_select.get(0).selectize;
                                            }

                                            if (data.find_data !== undefined){
                                                for (let user_info of data.find_data){
                                                    $rootScope.document_save_customers.push(user_info);
                                                    user_info.label = user_info.name;
                                                    user_info.value = user_info.user_id;
                                                    that.addOption(user_info);
                                                    if (other_user_selectize){
                                                        other_user_selectize.addOption(user_info);
                                                    }

                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+user_type+"'","'"+value+"'"]);
                                    }
                                }


                            },
                            render: {
                                option: function(data, escape) {
                                    return  '<div class="option">' +
                                        '' + escape(data.name) +
                                        '<span class="uk-display-block mobile-number">' + escape(data.mobile) + '</span>' +
                                        '</div>';
                                },
                                item: function(data, escape) {
                                    return '<div class="item">' +
                                        '' + escape(data.name) +
                                        '<span class="uk-display-block mobile-number">' + escape(data.mobile) + '</span>' +
                                        '</div>';
                                }
                            },
                            onChange:function (value) {
                                let instance = this;
                                let options = Models.get_list_from_selectize(this);
                                let icon_content = '<i class="material-icons">person_add</i>';
                                let filter = Models.filter_in_array(options,{user_id:value});
                                $(instance.$input).data("user_info",filter);

                                let other_user_select = $("select.cart-user-search").not(instance.$input);
                                let cart_action_parent = $(instance.$input).closest(".cart-actions");
                                if (other_user_select.length){
                                    let other_user_selectize = other_user_select.get(0).selectize;
                                    if (filter){
                                        other_user_selectize.addOption(filter);
                                    }
                                    other_user_selectize.setValue(value,"silent");
                                }


                                if (value !== ''){
                                    let dropdown_element = cart_action_parent.find(".add-cart-user[data-uk-dropdown]");
                                    UIkit.dropdown(dropdown_element,{pos:'top-right',mode:'click'}).show();

                                }

                            }
                        });

                    });

                };


            };
            $scope.load_cart();
        });
    })

}]);










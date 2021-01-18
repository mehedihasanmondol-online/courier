// Invoice bill reciept
app.register.controller("document",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.timeout = $timeout;
    $rootScope.document_switch = 1;
    Models.multiple_script_loader([
        "static/app/assets/js/plugins/Simple-Inline-Autocomplete-Autosuggest-Plugin-suggest-js/src/jquery.suggest.js",
        "static/app/assets/js/js_jquery.scrollTo-min.js",
        "static/app/assets/js/pages/page_documents.js",
        "static/app/bower_components/jquery.inputmask/dist/jquery.inputmask.bundle.js",
    ],function () {
        Models.get_basic_info($http,$rootScope,function () {
            Models.get_main_menus($http,$rootScope,function () {
                $scope.software_info = Models.software_info($rootScope);
                $timeout(function () {
                    let logged_user_type = Models.logged_user_type($rootScope);
                    $scope.root = $rootScope;
                    $scope.rootScope = $rootScope;
                    // $rootScope.document_save_items = [];
                    $scope.route_params = $routeParams;
                    $scope.doc_type = 'invoice';
                    let current_date = moment().format("YYYY-MM-DD");
                    $scope.current_date = current_date;

                    // console.log(current_date);
                    let page_name = Models.page_name($location);
                    if (page_name !== ""){
                        $scope.doc_type = page_name;
                    }

                    /// for customer payment
                    $scope.customer_payments = 0;
                    $scope.public_view = false;
                    $scope.from_main_db = false;
                    if (page_name === "payments"){
                        $scope.doc_type = "service";
                        $scope.customer_payments = 1;
                    }
                    else if (page_name === "sms" && !$rootScope.basic_info.is_main_domain){
                        $scope.from_main_db = 1;
                    }

                    if ($routeParams.public_view !== undefined){
                        if (Number($routeParams.public_view)){
                            $scope.public_view = true;
                        }

                    }
                    if ($routeParams.from_main_db !== undefined){
                        if (Number($routeParams.from_main_db)){
                            $scope.from_main_db = true;
                        }

                    }

                    let logged_user_id = Models.logged_user_id($rootScope);
                    if (!logged_user_id){
                        $scope.public_view = true;
                    }

                    ///model for  documents
                    $scope.document_manager = {
                        cash_sale:0,
                        cash_bill:0,
                        gdn:0,
                        due_sale:0,
                        cash_memo:0,
                        bill_memo:0,
                        sale_return:0,
                        bill_return:0,
                        sale_delete:0,
                        bill_delete:0,
                        return_cash_memo:0,
                        return_bill_memo:0,
                        distribution_bill:0,
                        distributed_bill:0,
                        distribution_bill_memo:0,
                        transfer_bill:0,
                        transferred_bill:0,
                        transferred_bill_memo:0,
                        collection:0,
                        payment:0,
                        receipt_memo:0,
                        one_time_service:0,
                        recurring_service:0,
                        service_memo:0,
                        sms_recharge:0,
                        sms_memo:0,
                        tax_payment:0,
                        materials_and_finished_goods:0,
                        sale_recognition:0,
                        delivery_challan:0,
                        stock_recognition:0,
                        stock_out_recognition:0,
                        damage_out:0,
                        undelivered_cash_sale:0,
                        delivery_change:0,
                        undelivered_cancel:0,
                        customer_order:0,
                        prescription:0,
                    };
                    $scope.document_add_permission = 0;
                    if (logged_user_type === "system_designer"){
                        $scope.default_document_sub_type = "cash_sale";
                        if ($scope.doc_type === "bill"){
                            $scope.default_document_sub_type = "cash_bill";
                        }
                        else if ($scope.doc_type === "receipt"){
                            $scope.default_document_sub_type = "payment";
                        }
                        else if ($scope.doc_type === "service"){
                            $scope.default_document_sub_type = "prescription";
                        }
                        else if ($scope.doc_type === "sms"){
                            $scope.default_document_sub_type = "sms_recharge";
                        }
                        else if ($scope.doc_type === "manufacture"){
                            $scope.default_document_sub_type = "materials_and_finished_goods";
                        }
                        else if ($scope.doc_type === "recognition"){
                            // $scope.default_document_sub_type = "sale_recognition";
                            $scope.default_document_sub_type = "stock_out_recognition";
                        }
                        else if ($scope.doc_type === "order"){
                            $scope.default_document_sub_type = "customer_order";
                        }



                    }


                    if ($scope.customer_payments){
                        $scope.default_document_sub_type = "one_time_service";
                    }
                    let url_document_sub_type = $routeParams.document_sub_type;
                    if (url_document_sub_type !== undefined){
                        if (logged_user_type !== "system_designer"){

                            if (Models.menu_permission($scope.doc_type+"/"+url_document_sub_type,$rootScope)){
                                $scope.default_document_sub_type = url_document_sub_type;
                            }
                            else{
                                Models.notify("Your are not permitted this page");
                            }
                        }
                        else{
                            $scope.default_document_sub_type = url_document_sub_type;
                        }

                    }
                    else{

                        let main_menus = $rootScope.main_menus;
                        for(let menu of main_menus){
                            let link = menu.link;
                            if (Models.menu_permission(link,$rootScope)){
                                let split = link.split("/");
                                if (split.length >= 2){
                                    if ($scope.doc_type === split[0]){
                                        $scope.default_document_sub_type = split[1];
                                        break;
                                    }

                                }
                            }


                        }
                    }

                    $scope.document_switch_on = function(type){
                        for (let x in $scope.document_manager){
                            $scope.document_manager[x] = 0;
                        }
                        $scope.document_manager[type] = 1;
                    };
                    let without_add = [
                        "cash_memo",
                        "distributed_bill",
                        "return_cash_memo",
                        "bill_memo",
                        "return_bill_memo",
                        "transferred_bill",
                        "transferred_bill_memo",
                        "receipt_memo",
                        "sms_recharge",
                        "sms_memo",
                        "delivery_challan",
                        "sale_return",
                        "bill_return",
                        "sale_recognition",
                        "undelivered_cash_sale",
                        "delivery_change",
                        "undelivered_cancel",
                    ];
                    $scope.document_add_permission_checker = function(document_sub_type){
                        let index = without_add.indexOf(document_sub_type);
                        if (index === -1){
                            let permission = Models.permission_of_part(document_sub_type+"_add",$rootScope);

                            if (permission){
                                $scope.document_add_permission = 1;
                            }

                        }
                        else{
                            $scope.document_add_permission = 0;
                        }

                    };
                    $scope.document_add_permission_checker($scope.default_document_sub_type);
                    if ($scope.default_document_sub_type === "cash_bill"){
                        $scope.document_add_permission = 1;
                    }
                    let sub_type_selector = $(".document-sub-types");
                    let md_list = $(".md-list");
                    if ($scope.customer_payments){
                        $scope.document_add_permission = 0;
                        sub_type_selector.closest("li").addClass("uk-hidden");
                    }
                    if ($scope.public_view){
                        if ($routeParams.document_id !== undefined && $routeParams.document_id != 0){
                            md_list.addClass("uk-hidden");
                        }
                        $scope.document_add_permission = false;

                    }
                    else{
                        if (md_list.hasClass("uk-hidden")){
                            md_list.removeClass("uk-hidden");
                            $scope.document_add_permission_checker($scope.default_document_sub_type);
                        }


                    }
                    $scope.document_type_selector = function (mini_sidebar=null) {
                        // $scope.document_type_option_name = Models.document_type_option_name($scope.doc_type,$scope.default_document_sub_type,$rootScope);
                        let basic_info = $rootScope.basic_info;
                        Models.custom_selectize(".document-sub-types",{
                            onInitialize:function () {
                                if (basic_info !== undefined){
                                    let document_types = basic_info.document_types;
                                    if (document_types !== undefined){
                                        let doc_type_info = Models.custom_filter(document_types,"label",$scope.doc_type);
                                        if (doc_type_info !== undefined){
                                            let doc_type_options = doc_type_info.options;
                                            if (doc_type_options !== undefined){
                                                let i = 0;
                                                for (let x of doc_type_options){

                                                    let select_object = {
                                                        label:x.name,
                                                        value:x.label
                                                    };
                                                    if (Models.logged_user_type($rootScope) !== 'system_designer'){
                                                        let type_link = doc_type_info.label+"/"+x.label;
                                                        if (Models.menu_permission(type_link,$rootScope)){
                                                            this.addOption(select_object);
                                                        }
                                                    }
                                                    else{
                                                        this.addOption(select_object);
                                                    }

                                                    let default_value = $scope.default_document_sub_type;
                                                    if (mini_sidebar){
                                                        default_value = mini_sidebar;
                                                    }
                                                    if (x.label === default_value){
                                                        this.setValue(x.label,"silent");
                                                        $scope.document_sub_type = x.label;
                                                        $scope.document_type_option_name = x.name;
                                                        $(".md-list-outside-search").each(function () {
                                                            $(this).find("#invoice-filtering").attr("placeholder","Search...");
                                                        });
                                                    }
                                                    i++;
                                                }
                                                this.removeOption("sale_delete");
                                                this.removeOption("cash_memo");
                                                this.removeOption("bill_memo");
                                                this.removeOption("distribution_bill");
                                                this.removeOption("distributed_bill");
                                                this.removeOption("distributed_bill_memo");
                                                this.removeOption("transferred_bill_memo");
                                                this.removeOption("bill_delete");
                                                this.removeOption("return_bill_delete");
                                                this.removeOption("collection");
                                                this.removeOption("tax_payment");
                                                this.removeOption("receipt_memo");
                                                this.removeOption("one_time_service");
                                                this.removeOption("recurring_service");
                                            }
                                            else{
                                                Models.notify("Document type options undefined");
                                            }
                                        }
                                        // else{
                                        //     Models.notify("Document type undefined");
                                        // }
                                    }
                                }
                            },
                            onChange:function (value) {
                                if ($routeParams.document_sub_type !== undefined){
                                    let page_name = "/"+Models.page_name($location)+"/"+value;
                                    $scope.$apply(function () {
                                        $location.path(page_name);
                                    });

                                    return;
                                }
                                $scope.$apply(function () {
                                    $scope.document_sub_type = value;
                                });

                                let options = Models.get_list_from_selectize(this);
                                let filter = Models.custom_filter(options,"value",value);

                                if (filter !== undefined){
                                    $scope.$apply(function () {
                                        $scope.document_switch_on(value);
                                        $scope.document_add_permission_checker(value);
                                        $scope.document_type_option_name = filter.label;
                                        $(".md-list-outside-search").each(function () {
                                            $(this).find("#invoice-filtering").attr("placeholder","Search...");
                                        });

                                    });
                                }
                                altair_secondary_sidebar.hide_sidebar();
                            }
                        });

                    };
                    $scope.clone_side_bar = function(){
                        $timeout(function () {
                            let clone = $("#documents_list .documents_list").html();
                            $("#documents_list_sidebar .documents_list").html(clone);
                        });
                    };

                    /// new line maker by ctrl+enter button
                    $("#page_content").on("keyup","#document_form [name='row_number']",function (e) {
                        if ($("#document_form").hasClass("disabled")){
                            return;
                        }

                        e.stopImmediatePropagation();
                        let keyCode = e.keyCode || e.which;
                        if (e.type === "keyup"){
                            if (keyCode === 13) {
                                e.preventDefault();
                                $("#faster_switch").next(".switchery").click();
                                return false;
                            }
                        }
                    });

                    $("#page_content").on("keyup keydown","#document_form .service-item input",function (e) {
                        if ($("#document_form").hasClass("disabled")){
                            return;
                        }

                        let that = this;
                        let keyCode = e.keyCode || e.which;
                        /// new service add by ctrl+enter
                        if(e.type === "keydown") {
                            if (e.ctrlKey && keyCode === 13) {
                                e.stopImmediatePropagation();
                                e.preventDefault();
                                $("#document_form_append_service_btn").click();
                                return false;

                            }
                            else if (e.ctrlKey && keyCode === 83) {
                                e.stopImmediatePropagation();
                                e.preventDefault();
                                // Ctrl-s pressed
                                $("#document_form [data-button-name='save']").eq(1).click();
                                return false;
                            }
                        }

                    });

                    $(document).on("keyup keydown","body",function (e) {
                        if ($("#document_form").hasClass("disabled")){
                            return;
                        }
                        e.stopImmediatePropagation();
                        let keyCode = e.keyCode || e.which;
                        if (e.type === "keydown"){
                            if (e.ctrlKey && keyCode === 83) {
                                e.preventDefault();
                                // Ctrl-s pressed
                                $("#document_form [data-button-name='save']").eq(1).click();
                                return false;
                            }
                            else if (e.altKey && e.ctrlKey && keyCode === 78) {
                                e.preventDefault();
                                // Ctrl+Shift+n pressed
                                $("#document_add").click();
                                return false;
                            }
                            else if (e.shiftKey && e.ctrlKey && keyCode === 67) {
                                e.preventDefault();
                                // Ctrl+Shift+c pressed
                                $(".calculate-button").click();
                                return false;
                            }


                            else if (e.ctrlKey && keyCode === 13) {
                                e.preventDefault();
                                if (e.target.nodeName.toLowerCase() !== 'input') {
                                    // Ctrl-enter pressed
                                    $("#document_form_append_service_btn").click();
                                    return false;
                                }

                            }

                        }
                    });




                    //requirement for document list
                    $scope.other = {
                        data:{}
                    };
                    $scope.function_name = "documents";
                    $scope.limit = 50;
                    $scope.skip = 0;
                    $scope.rows = [];
                    $scope.total = 0;
                    $scope.initial_current_date = moment().format("YYYY-MM-DD");

                    // initiate common function
                    $scope.load_data = function(call_back=function () {},finish_call_back=function () {},search_by_date=true){

                        let keyword_input = $("#invoice-filtering");
                        if(keyword_input.length){
                            $scope.other.data.keyword = keyword_input.val();

                            if ($scope.other.data.keyword.length){
                                search_by_date = false;
                            }
                        }


                        Models.load_data_with_limit($http,$scope,$timeout,function (data) {
                            call_back(data);
                            if (search_by_date){
                                $scope.left_date_data_load();
                            }

                        },function () {
                            finish_call_back();
                        });

                    };
                    $scope.left_date_data_load = function(by_scroll=false){

                        let keyword_available = false;
                        let keyword_input = $("#invoice-filtering");
                        if(keyword_input.length){
                            if (keyword_input.val().length){
                                keyword_available = true;
                            }

                        }

                        if (!by_scroll && !keyword_available){
                            if ((!$scope.total && $scope.rows.length < 50) || ($scope.skip === $scope.total && $scope.rows.length < 50)){
                                let current_search_date = $scope.other.data.current_search_date;
                                // $scope.other.data.current_search_date = moment(current_search_date, "YYYY-MM-DD").subtract('days', 1).format("YYYY-MM-DD");
                                Models.request_sender($http,"get","documents",function (data) {
                                    if (data.next_query_date !== undefined){
                                        $scope.other.data.current_search_date = data.next_query_date;
                                        $scope.document_list_maker(function () {

                                        });

                                    }

                                },[0,0,false,true],{
                                    data:{
                                        document_type:$scope.doc_type,
                                        check_next_query_date:true,
                                        current_search_date:current_search_date,
                                        type_option:$scope.document_sub_type
                                    }
                                });


                            }
                        }
                        else{
                            if($scope.rows.length > 50 && $scope.skip === $scope.total){
                                let current_search_date = $scope.other.data.current_search_date;
                                // $scope.other.data.current_search_date = moment(current_search_date, "YYYY-MM-DD").subtract('days', 1).format("YYYY-MM-DD");
                                Models.request_sender($http,"get","documents",function (data) {
                                    if (data.next_query_date !== undefined){
                                        $scope.other.data.current_search_date = data.next_query_date;
                                        $scope.document_list_maker(function () {

                                        });

                                    }

                                },[0,0,false,true],{
                                    data:{
                                        document_type:$scope.doc_type,
                                        check_next_query_date:true,
                                        current_search_date:current_search_date,
                                        type_option:$scope.document_sub_type
                                    }
                                });
                            }
                        }




                    };
                    $scope.document_list_maker = function(call_back,empty_call_back=function () {},search_by_date=true){
                        let keyword_input = $("#invoice-filtering");
                        if(keyword_input.length){
                            $scope.other.data.keyword = keyword_input.val();
                        }
                        $scope.total = 0;
                        $scope.skip = 0;
                        Models.load_data_with_limit_total_counter($http,$scope,function (data) {
                            let total = data.total;
                            $scope.total = total;
                            if (total){
                                $scope.load_data(function (data) {
                                    call_back(data);
                                },function () {

                                },search_by_date)
                            }
                            else{
                                if (search_by_date){
                                    $scope.left_date_data_load();
                                }

                                empty_call_back();
                            }


                        });


                    };

                    $scope.default_actions = function(){
                        $scope.document_type_selector();
                        altair_md.card_single();
                        altair_md.list_outside(function () {
                            if ($scope.rows.length){
                                $scope.load_data(function (data) {

                                },function () {
                                    $scope.left_date_data_load(true);
                                });
                            }

                        });
                        altair_secondary_sidebar.init();
                        $sidebar_secondary_toggle.attr("sidebar-active",true);

                        $scope.document_switch_on($scope.default_document_sub_type);
                        $scope.document_sub_type = $scope.default_document_sub_type;

                    };
                    $timeout(function () {
                        $scope.default_actions();
                        let labels = [
                            {
                                label:"Contact person",
                                value:"receiver_name"
                            },
                            {
                                label:"Company name",
                                value:"company_name"
                            },
                            {
                                label:"Bangla company name",
                                value:"bangla_company_name"
                            },
                            {
                                label:"Sales person name",
                                value:"sales_person_name"
                            },
                            {
                                label:"Delivery id",
                                value:"delivery_member_id"
                            },
                            {
                                label:"Return id",
                                value:"return_member_id"
                            },
                            {
                                label:"Change id",
                                value:"change_member_id"
                            },
                            {
                                label:"Requisition id",
                                value:"recognition_member_id"
                            },
                            {
                                label:"Cancel id",
                                value:"cancel_member_id"
                            },
                            {
                                label:"Memo number",
                                value:"memo_number"
                            },
                            {
                                label:"Date",
                                value:"date_search"
                            },
                            {
                                label:"Document id",
                                value:"document_member_id"
                            },

                        ];

                        Models.tags_maker(".search-label",{
                            options:labels,
                            create: false,
                            placeholder: "Search key",
                            plugins: {
                                'remove_button': {
                                    label: ''
                                }
                            },
                            onChange:function () {
                                Models.selectize_height_reinitialized(this);
                                let other_input = $("input.search-label").not(this.$input);
                                let other_selectize = Models.get_selectize_instance(other_input);
                                let select_values = this.getValue().split(",");
                                if (other_selectize){
                                    other_selectize.clear("silent");
                                    for (let value of select_values){
                                        other_selectize.addItem(value,"silent");
                                    }
                                }
                            },
                            onInitialize:function () {
                                let instance = this;
                                instance.addItem("document_member_id","silent");
                                instance.addItem("memo_number","silent");
                                instance.addItem("company_name","silent");

                                $(instance.$input).closest(".uk-button-dropdown").on("show.uk.dropdown",function (e) {
                                    Models.selectize_height_reinitialized(instance);

                                });
                            }
                        });

                        $("input.search-label").next(".selectize-control").find(".items").on("click", "a", function (e) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                        });
                    });

                    let document_sub_type = null;
                    $scope.keyword = "";
                    $scope.search = function(){
                    };

                    let search_field = Models.search_field_init(".invoice-filtering");
                    search_field.init({
                        onAfter:function (element) {
                            let val = $(element).val();
                            let input = $(element);
                            if (document_sub_type){
                                $scope.$apply(function () {
                                    $scope.rows = [];
                                    $scope.skip = 0;
                                    $scope.total = 1;
                                    $scope.other.data.keyword = val;
                                    $scope.other.data.current_search_date = $scope.initial_current_date;
                                    let search_labels = $(".search-label").eq(0).val();
                                    $scope.other.data.keyword_labels = search_labels;
                                });

                                input.attr("readonly","");
                                // $scope.load_data(function () {
                                //     input.removeAttr("readonly");
                                // });
                                $scope.document_list_maker(function () {
                                    input.removeAttr("readonly");
                                },function () {
                                    input.removeAttr("readonly");
                                });
                            }

                        },
                        delay:700
                    });

                    $scope.autorization_flag = 0;
                    let document_save_process = 0;
                    $scope.templates_init = function () {
                        document_save_process = 0;
                        $timeout(function () {
                            if ($routeParams.document_id === undefined){
                                if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                                    $(".search-label-helper").removeClass("uk-hidden");
                                }
                                else{
                                    $(".search-label-helper").addClass("uk-hidden");
                                }
                                let customer_id = $routeParams.customer_id;
                                if (logged_user_type === "customer_controller"){
                                    let logged_user = Models.logged_user($rootScope);
                                    if (logged_user){
                                        customer_id = logged_user.customer_id;
                                    }
                                }
                                let other_data_object = {
                                    document_type:$scope.doc_type,
                                    type_option:$scope.document_sub_type
                                };
                                if (customer_id !== undefined){
                                    other_data_object.receiver_id = customer_id;
                                }
                                Models.request_sender($http,"get","documents",function (data) {
                                    if (data.first_date !== undefined && data.last_date !== undefined){

                                        document_sub_type = $scope.document_sub_type;
                                        let authorization_settings = Models.software_setting_by_key("document_authorization",$rootScope);
                                        if (authorization_settings){
                                            let authorize_switch = authorization_settings[document_sub_type];
                                            if (authorize_switch !== undefined && authorize_switch == 1){
                                                $scope.autorization_flag = 1;
                                            }
                                            else{
                                                $scope.autorization_flag = 0;
                                            }
                                        }
                                        $scope.rows = [];
                                        $scope.total = 0;
                                        $scope.skip = 0;
                                        $scope.other.data = other_data_object;
                                        if ($scope.customer_payments){
                                            $scope.other.data.customer_payments = true;
                                        }
                                        if ($scope.from_main_db){
                                            $scope.other.data.from_main_db = true;
                                        }

                                        $scope.other.data.last_search_date = data.first_date;
                                        $scope.other.data.current_search_date = data.last_date;

                                        $scope.initial_current_date = data.last_date;

                                        $scope.document_list_maker(function (data) {
                                            // console.log(data);
                                            //if data available
                                            $timeout(function () {
                                                altair_documents.init($http,$scope);
                                            });

                                        },function () {
                                            // if data not available
                                            $timeout(function () {
                                                altair_documents.init($http,$scope);
                                            });
                                        });
                                    }
                                    else{
                                        $timeout(function () {
                                            altair_documents.init($http,$scope);
                                        });
                                    }


                                },[0,0,false,true],{
                                    data:other_data_object
                                });
                            }
                            else{
                                altair_documents.init($http,$scope);
                                $(".md-list-outside-search,#document_add").addClass("uk-hidden");
                                $("#documents_list .document-sub-types").addClass("disabled");
                            }



                        });

                    };

                    //// save the invoice in server
                    $("#page_content").on("click","#document_form [data-button-name]",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let button_name = $(this).attr("data-button-name");
                        // console.log($scope.document_sub_type);

                        if ($scope.document_sub_type){
                            /// add cash sale invoice
                            if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                                let logged_user_type = Models.logged_user_type($rootScope);
                                let worker_id = null;
                                /// check then new customer / vendor data saved
                                let user_selectize = $(".user-selector").get(0).selectize;
                                let selected_value = user_selectize.getValue();
                                if (selected_value !== ""){
                                    let user_options = Models.get_list_from_selectize(user_selectize);
                                    let user_filter_keys = {
                                        value: selected_value
                                    };
                                    let filter_user = Models.filter_in_array(user_options,user_filter_keys);
                                    if (filter_user){
                                        let user_label = filter_user.label;
                                        if (user_label === selected_value){
                                            Models.notify("Save new user data first");
                                            return ;
                                        }
                                    }
                                }

                                let discount_type = "flat";
                                if ($(".discount-type").length){
                                    let discount_attr = $(".discount-type button.uk-active").attr('data-type');
                                    if (discount_attr === "percent"){
                                        discount_type = "percent";
                                    }
                                }


                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        discount_type:discount_type,
                                        document_type:$scope.doc_type
                                    }
                                };
                                let special_items_form_data = Models.special_items_form_data($scope);

                                if (!$("[name='discount']").length){
                                    other.data.discount = 0;
                                }

                                if (special_items_form_data.length){
                                    other.data_list = special_items_form_data;
                                }
                                $scope.rootScope = $rootScope;
                                if (!document_save_process) {
                                    document_save_process = 1;
                                    Models.request_sender($http,"post","add_invoice_bill",function (data) {
                                        document_save_process = 0;
                                        if (data.status){
                                            $scope.initial_current_date = moment().format("YYYY-MM-DD");
                                            let new_document_data = data.data;
                                            $scope.rows.unshift(new_document_data);
                                            $timeout(function () {
                                                if (button_name === "save"){
                                                    altair_documents.open_document($http,$scope);
                                                }
                                                else{
                                                    $("#document_add").click();
                                                }

                                            });
                                            if ($scope.document_sub_type === "cash_bill"){
                                                /// update stock by last stock updates from response data
                                                let items = $rootScope.document_save_items;
                                                let stock_updates = data.stock_updates;
                                                if (stock_updates === undefined){
                                                    Models.notify("Stock updates data undefined");
                                                }
                                                if (items !== undefined){
                                                    if (stock_updates !== undefined){
                                                        for (let stock of stock_updates){
                                                            let item_id = stock.item_id;
                                                            let update_amount = stock.stock;
                                                            let item_index = Models.find_index(items,"item_id",item_id);
                                                            if (item_index !== -1){
                                                                let item_info = items[item_index];
                                                                if (Number(update_amount)){
                                                                    items[item_index].stock = update_amount;
                                                                }
                                                                else{
                                                                    items.splice(item_index,1);
                                                                }
                                                            }
                                                            else{
                                                                Models.notify("Item  not found of ");
                                                            }
                                                        }
                                                    }


                                                }
                                            }

                                            if (Models.connection){
                                                // update user wise data
                                                let user_wise_data = data.user_wise_data;
                                                if (user_wise_data !== undefined){
                                                    let receiver_id = data.receiver_id;
                                                    if (receiver_id !== undefined){
                                                        Models.update_user_wise_data($rootScope,receiver_id,user_wise_data,function () {
                                                            Models.get_document_save_users($scope.root,function (users) {
                                                                // console.log(users);
                                                            })
                                                        })
                                                    }
                                                    else{
                                                        Models.notify("Receiver id undefined");
                                                    }

                                                }
                                                else{
                                                    Models.notify("User wise data undefined");
                                                }
                                            }

                                            Models.insert_invoice_bill_data_by_response_in_offline(data,$rootScope);

                                        }
                                        // console.log(data);

                                    },[],other,$scope);
                                }


                            }
                            /// end cash sale condition

                            /// add recognition
                            else if ($scope.document_sub_type === "stock_recognition" || $scope.document_sub_type === "stock_out_recognition"){
                                let logged_user_type = Models.logged_user_type($rootScope);
                                let worker_id = null;
                                /// check then new customer / vendor data saved
                                let user_selectize = $(".user-selector").get(0).selectize;
                                let selected_value = user_selectize.getValue();
                                if (selected_value !== ""){
                                    let user_options = Models.get_list_from_selectize(user_selectize);
                                    let user_filter_keys = {
                                        value: selected_value
                                    };
                                    let filter_user = Models.filter_in_array(user_options,user_filter_keys);
                                    if (filter_user){
                                        let user_label = filter_user.label;
                                        if (user_label === selected_value){
                                            Models.notify("Save new user data first");
                                            return ;
                                        }
                                    }
                                }

                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                if (!document_save_process) {
                                    document_save_process = 1;
                                    Models.request_sender($http, "post", "add_stock_recognition", function (data) {
                                        document_save_process = 0;
                                        if (data.status) {
                                            $scope.initial_current_date = moment().format("YYYY-MM-DD");
                                            let new_document_data = data.data;
                                            $scope.rows.unshift(new_document_data);
                                            $timeout(function () {
                                                if (button_name === "save") {
                                                    altair_documents.open_document($http, $scope);
                                                }
                                                else {
                                                    $("#document_add").click();
                                                }

                                            });

                                        }
                                        // console.log(data);

                                    }, [], other, $scope);
                                }
                            }
                            /// end recognition condition

                            /// add damage out
                            else if ($scope.document_sub_type === "damage_out"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                if (!document_save_process) {
                                    document_save_process = 1;
                                    Models.request_sender($http,"post","add_damage_out",function (data) {
                                        document_save_process = 0;
                                        if (data.status){
                                            $scope.initial_current_date = moment().format("YYYY-MM-DD");

                                            let new_document_data = data.data;
                                            $scope.rows.unshift(new_document_data);
                                            $timeout(function () {
                                                if (button_name === "save"){
                                                    altair_documents.open_document($http,$scope);
                                                }
                                                else{
                                                    $("#document_add").click();
                                                }

                                            });
                                            /// update stock by last stock updates from response data
                                            let items = $rootScope.document_save_items;
                                            let stock_updates = data.stock_updates;
                                            if (stock_updates === undefined){
                                                Models.notify("Stock updates data undefined");
                                            }
                                            if (items !== undefined){
                                                if (stock_updates !== undefined){
                                                    for (let stock of stock_updates){
                                                        let item_id = stock.item_id;
                                                        let update_amount = stock.stock;
                                                        let item_index = Models.find_index(items,"item_id",item_id);
                                                        if (item_index !== -1){
                                                            let item_info = items[item_index];
                                                            items[item_index].stock = update_amount;
                                                        }
                                                        // else{
                                                        //     Models.notify("Item  not found of ");
                                                        // }
                                                    }
                                                }


                                            }

                                        }
                                        // console.log(data);

                                    },[],other,$scope);

                                }

                            }
                            /// end recognition condition

                            /// add manufacture
                            else if ($scope.document_sub_type === "materials_and_finished_goods"){
                                let logged_user_type = Models.logged_user_type($rootScope);

                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                if (!document_save_process) {
                                    document_save_process = 1;
                                    Models.request_sender($http,"post","add_manufacture",function (data) {
                                        document_save_process = 0;
                                        if (data.status){
                                            $scope.initial_current_date = moment().format("YYYY-MM-DD");

                                            let new_document_data = data.data;
                                            $scope.rows.unshift(new_document_data);
                                            $timeout(function () {
                                                if (button_name === "save"){
                                                    altair_documents.open_document($http,$scope);
                                                }
                                                else{
                                                    $("#document_add").click();
                                                }

                                            });
                                            /// update stock by last stock updates from response data
                                            let items = $rootScope.document_save_items;
                                            let stock_updates = data.stock_updates;
                                            if (stock_updates === undefined){
                                                Models.notify("Stock updates data undefined");
                                            }
                                            if (items !== undefined){
                                                if (stock_updates !== undefined){
                                                    for (let stock of stock_updates){
                                                        let item_id = stock.item_id;
                                                        let update_amount = stock.stock;
                                                        let item_index = Models.find_index(items,"item_id",item_id);
                                                        if (item_index !== -1){
                                                            let item_info = items[item_index];
                                                            items[item_index].stock = update_amount;
                                                        }
                                                        // else{
                                                        //     Models.notify("Item  not found of ");
                                                        // }
                                                    }
                                                }


                                            }
                                        }
                                        // console.log(data);

                                    },[],other,$scope);

                                }

                            }
                            /// end manufacture condition

                            // add sale return
                            else if($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                };
                                Models.request_sender($http,"post","add_invoice_bill_return",function (data) {
                                    if (data.status) {
                                        let new_document_data = data.data;
                                        $scope.rows.unshift(new_document_data);
                                        $timeout(function () {
                                            altair_documents.open_document($http, $scope);
                                        });
                                    }
                                },[],other);

                            }
                            // add prescription
                            else if($scope.document_sub_type === "prescription"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                };
                                Models.request_sender($http,"post","add_prescription",function (data) {
                                    if (data.status) {
                                        let new_document_data = data.data;
                                        $scope.rows.unshift(new_document_data);
                                        $timeout(function () {
                                            altair_documents.open_document($http, $scope);
                                        });
                                        if (data.new_found !== undefined){
                                            for (let key in data.new_found){
                                                for(let item of data.new_found[key]){
                                                    $rootScope["document_"+key].items.push(item);
                                                }


                                            }
                                        }

                                        let items = data.drugs;
                                        for (let item of items){
                                            let drug_id = item.drug_id;
                                            let item_index = Models.find_index($rootScope['document_drug'].items,"drug_id",drug_id);
                                            if (item_index !== -1){
                                                $rootScope['document_drug'].items.splice(item_index,1);
                                            }
                                        }
                                        $rootScope['document_drug'].items = $rootScope['document_drug'].items.concat(items);

                                    }
                                },[],other);

                            }


                            // end sale return condition
                            else if($scope.document_sub_type === "distribution_bill"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                };
                                Models.request_sender($http,"post","add_distribution_bill",function (data) {
                                    if (data.status){
                                        let new_document_data = data.data;
                                        $scope.rows.unshift(new_document_data);
                                        $timeout(function () {
                                            if (button_name === "save"){
                                                altair_documents.open_document($http,$scope);
                                            }
                                            else{
                                                $("#document_add").click();
                                            }

                                        });
                                    }

                                },[],other);
                            }
                            // end transfer bill condition
                            else if($scope.document_sub_type === "transfer_bill"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                };
                                if (!document_save_process) {
                                    document_save_process = 1;
                                    Models.request_sender($http,"post","add_transfer_bill",function (data) {
                                        document_save_process = 0;
                                        if (data.status){
                                            $scope.initial_current_date = moment().format("YYYY-MM-DD");

                                            let new_document_data = data.data;
                                            $scope.rows.unshift(new_document_data);
                                            $timeout(function () {
                                                if (button_name === "save"){
                                                    altair_documents.open_document($http,$scope);
                                                }
                                                else{
                                                    $("#document_add").click();
                                                }

                                            });
                                            /// update stock by last stock updates from response data
                                            let items = $rootScope.document_save_items;
                                            let stock_updates = data.stock_updates;
                                            if (stock_updates === undefined){
                                                Models.notify("Stock updates data undefined");
                                            }
                                            if (items !== undefined){
                                                if (stock_updates !== undefined){
                                                    for (let stock of stock_updates){
                                                        let item_id = stock.item_id;
                                                        let update_amount = stock.stock;
                                                        let item_index = Models.find_index(items,"item_id",item_id);
                                                        if (item_index !== -1){
                                                            let item_info = items[item_index];
                                                            items[item_index].stock = update_amount;
                                                        }
                                                        // else{
                                                        //     Models.notify("Item  not found of ");
                                                        // }
                                                    }
                                                }


                                            }
                                        }

                                    },[],other);

                                }

                            }
                            // end transfer bill condition

                            else if($scope.doc_type === "receipt"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        document_sub_type:$scope.document_sub_type,
                                        document_type:$scope.doc_type
                                    }
                                };
                                Models.request_sender($http,"post","add_receipt",function (data) {
                                    if (data.status){
                                        let new_document_data = data.data;
                                        $scope.rows.unshift(new_document_data);
                                        $timeout(function () {
                                            if (button_name === "save"){
                                                altair_documents.open_document($http,$scope);
                                            }
                                            else{
                                                $("#document_add").click();
                                            }

                                        });
                                    }

                                },[],other);
                            }
                            // end receipt condition
                            else if($scope.doc_type === "service"){
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        document_sub_type:$scope.document_sub_type,
                                        document_type:$scope.doc_type
                                    }
                                };
                                Models.request_sender($http,"post","add_service",function (data) {
                                    if (data.status){
                                        let new_document_data = data.data;
                                        $scope.rows.unshift(new_document_data);
                                        $timeout(function () {
                                            if (button_name === "save"){
                                                altair_documents.open_document($http,$scope);
                                            }
                                            else{
                                                $("#document_add").click();
                                            }

                                        });
                                    }

                                },[],other);
                            }
                            // end receipt condition


                        }
                        else{
                            Models.notify("Document sub type undefined");
                        }
                    });

                    ///update document data
                    $("#page_content").on("click","#document_edit_form [data-button-name]",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let button_name = $(this).attr("data-button-name");

                        if ($scope.document_sub_type){
                            if($scope.document_sub_type === "cash_sale" && button_name === 'undelivered_cancel'){
                                let edit_data = $('#document_edit_form').data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:edit_data.document_row_id,
                                    }
                                };
                                Models.request_sender($http,"post","add_undelivered_cancel",function (data) {
                                    if (data.status){
                                        let document_id = edit_data.document_id;
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_id);
                                            let delivery_status = data.delivery_status;
                                            let color_class = Models.delivery_status_class(delivery_status);
                                            let status_name = Models.delivery_status_name(delivery_status);
                                            let status_element = $("[data-document-id="+document_id+"]").find(".delivery-status");
                                            Models.remove_badge_class(status_element);
                                            status_element.addClass(color_class).text(status_name);
                                        });


                                    }

                                },[],other);
                            }
                            /// edit cash sale invoice
                            else if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_invoice_bill",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end cash sale condition
                            /// edit prescription
                            else if ($scope.document_sub_type === "prescription"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };


                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_prescription",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end prescription

                            /// edit undelivered cancel
                            else if ($scope.document_sub_type === "undelivered_cancel"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_undelivered_cancel",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });


                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end undelivered cancel condition

                            /// edit return
                            else if ($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_invoice_bill_return",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end cash sale condition


                            /// edit recognition
                            else if ($scope.document_sub_type === "sale_recognition" || $scope.document_sub_type === "stock_recognition" || $scope.document_sub_type === "stock_out_recognition"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_recognition",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end cash sale condition

                            /// edit transfer
                            else if ($scope.document_sub_type === "transfer_bill"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_transfer",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end transfer condition

                            /// edit damage out
                            else if ($scope.document_sub_type === "damage_out"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_damage_out",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end damage out condition

                            /// edit delivery change
                            else if ($scope.document_sub_type === "delivery_change"){
                                let document_info = $("#document_edit_form").data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:document_info.document_row_id,
                                    }
                                };

                                $scope.rootScope = $rootScope;
                                Models.request_sender($http,"update","edit_delivery_change",function (data) {
                                    if (data.status){
                                        $timeout(function () {
                                            altair_documents.open_document($http,$scope,document_info.document_id);
                                        });

                                    }
                                    // console.log(data);

                                },[],other,$scope);

                            }
                            /// end delivery change condition


                            // delivery change add condition
                            else if($scope.document_sub_type === "delivery_challan" && button_name === 'change'){
                                let edit_data = $('#document_edit_form').data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:edit_data.document_row_id,
                                    }
                                };
                                Models.request_sender($http,"post","add_delivery_change",function (data) {
                                    if (data.status){
                                        $timeout(function () {

                                            altair_documents.open_document($http,$scope,edit_data.document_id);
                                        });
                                        /// update stock by last stock updates from response data
                                        let items = $rootScope.document_save_items;
                                        let stock_updates = data.stock_updates;
                                        if (stock_updates === undefined){
                                            Models.notify("Stock updates data undefined");
                                        }
                                        if (items !== undefined){
                                            if (stock_updates !== undefined){
                                                for (let stock of stock_updates){
                                                    let item_id = stock.item_id;
                                                    let update_amount = stock.stock;
                                                    let item_index = Models.find_index(items,"item_id",item_id);
                                                    if (item_index !== -1){
                                                        let item_info = items[item_index];
                                                        items[item_index].stock = update_amount;
                                                    }
                                                    // else{
                                                    //     Models.notify("Item  not found of ");
                                                    // }
                                                }
                                            }


                                        }
                                    }

                                },[],other);
                            }
                            // end delivery change condition

                            // delivery return add condition
                            else if($scope.document_sub_type === "delivery_challan" && button_name === 'return'){
                                let edit_data = $('#document_edit_form').data();
                                let other = {
                                    form_name:$(this).closest("form"),
                                    data:{
                                        type_option:$scope.document_sub_type,
                                        document_type:$scope.doc_type,
                                        document_row_id:edit_data.document_row_id,
                                    }
                                };
                                Models.request_sender($http,"post","add_delivery_return",function (data) {
                                    if (data.status){
                                        $timeout(function () {

                                            altair_documents.open_document($http,$scope,edit_data.document_id);
                                        });
                                        /// update stock by last stock updates from response data
                                        let items = $rootScope.document_save_items;
                                        let stock_updates = data.stock_updates;
                                        if (stock_updates === undefined){
                                            Models.notify("Stock updates data undefined");
                                        }
                                        if (items !== undefined){
                                            if (stock_updates !== undefined){
                                                for (let stock of stock_updates){
                                                    let item_id = stock.item_id;
                                                    let update_amount = stock.stock;
                                                    let item_index = Models.find_index(items,"item_id",item_id);
                                                    if (item_index !== -1){
                                                        let item_info = items[item_index];
                                                        items[item_index].stock = update_amount;
                                                    }
                                                    // else{
                                                    //     Models.notify("Item  not found of ");
                                                    // }
                                                }
                                            }


                                        }
                                    }

                                },[],other);
                            }
                            // end delivery return condition


                        }
                        else{
                            Models.notify("Document sub type undefined");
                        }
                    });

                    /// document delete
                    $("#page_content").on("click",".document-delete",function () {
                        let document_id = $(this).attr("data-id");
                        let other = {};
                        let document_data = $("#document_preview").data();
                        if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                            if (document_data.sale_return){
                                Models.notify("Delete not possible. Because return is available");
                                return false;
                            }

                        }
                        else if ($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"){
                            // if (document_data.support_document_id !== ""){
                            //     Models.notify("Delete not possible. Withdrawal receipt is available");
                            //     return false;
                            // }

                        }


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
                                    if (response.status) {
                                        Models.request_sender($http, "other", "document_deleter", function (data) {
                                            if (data.status) {
                                                let delete_type = $scope.document_sub_type+"_delete";

                                                password_confirm_data.data.table_name = "documents";
                                                password_confirm_data.data.affected_id = data.document_row_id;
                                                password_confirm_data.data.delete_type = delete_type;
                                                Models.request_sender($http, "post", "add_delete_reason", function (reason_response) {
                                                    if (reason_response.status) {

                                                    }
                                                }, [], password_confirm_data);

                                                let index = Models.index_number($scope.rows, "document_id", document_id);
                                                if (index !== -1) {
                                                    $scope.rows.splice(index, 1);
                                                    $timeout(function () {
                                                        altair_documents.open_document($http, $scope);
                                                    });
                                                }
                                                else {
                                                    Models.notify("Delete row item not found");
                                                }
                                                Models.document_delete_in_offline_by_response(Number(data.document_row_id), $rootScope);
                                            }
                                        }, ["'" + document_id + "'", "'" + $scope.document_sub_type + "'"]);
                                    }

                                },[],password_confirm_data);

                            },function () {

                            },{onModalShow:function (modal) {
                                    $(".modal-with-delete-reason").css({"font-size":"14px"});
                                    Models.init_requirement()
                                }});
                        }
                        else{
                            Models.confirm(function () {
                                Models.request_sender($http, "other", "document_deleter", function (data) {
                                    if (data.status) {

                                        let index = Models.index_number($scope.rows, "document_id", document_id);
                                        if (index !== -1) {
                                            $scope.rows.splice(index, 1);
                                            $timeout(function () {
                                                altair_documents.open_document($http, $scope);
                                            });
                                        }
                                        else {
                                            Models.notify("Delete row item not found");
                                        }
                                        Models.document_delete_in_offline_by_response(Number(data.document_row_id), $rootScope);
                                    }
                                }, ["'" + document_id + "'", "'" + $scope.document_sub_type + "'"]);
                            });

                        }
                    });

                    /// edit cancel
                    $("#page_content").on("click",".edit-cancel-button,.delivery-challan-cancel-button,.undelivered-cancel-cancel-button",function () {
                        let document_id = $(this).attr("data-cancel-id");
                        altair_documents.open_document($http,$scope,document_id);
                    });


                    ///support document delete
                    $("#page_content").on("click",".support-document-deleter",function () {
                        let target_element = $(this);
                        let id = $(this).attr("data-id");
                        Models.confirm(function () {
                            Models.request_sender($http,"other","support_document_deleter",function (data) {
                                if (data.status){
                                    target_element.closest(".support-document-item").remove();
                                    if (!$(".support-document-item").length){
                                        $(".support-document-heading").after('<div class="uk-badge uk-badge-warning  uk-margin-bottom">Empty</div>');
                                    }
                                }
                            },["'"+id+"'"]);
                        });

                    });

                    /// document authorized
                    $("#page_content").on("click",".document-authorize",function () {
                        let document_row_id = $(this).attr("data-id");
                        let preview_element = $("#document_preview");
                        let document_id = preview_element.data().document_id;
                        let other = {
                            data:{
                                logged_user_id:logged_user_id
                            }
                        };
                        Models.confirm(function () {
                            Models.request_sender($http,"post","document_authorize",function (data) {
                                if (data.status){
                                    altair_documents.open_document($http,$scope,document_id);
                                    let document_element = $("#documents_list").find("[data-document-row-id='"+document_row_id+"']");
                                    document_element.find(".authorize-status").addClass("uk-badge-success").removeClass("uk-badge-danger").text("Authorized");
                                }
                            },["'"+document_row_id+"'"]);
                        });

                    });

                    /// document checked
                    $("#page_content").on("click",".document-check",function () {
                        let document_row_id = $(this).attr("data-id");
                        let preview_element = $("#document_preview");
                        let document_id = preview_element.data().document_id;
                        let other = {
                            data:{
                                logged_user_id:logged_user_id
                            },
                            form_name:".document-check-form"
                        };
                        let template = $("#check_template").html();
                        if (template !== undefined){
                            Models.confirm_positive(template,function () {
                                Models.request_sender($http,"post","document_check",function (data) {
                                    if (data.status){
                                        altair_documents.open_document($http,$scope,document_id);
                                        let document_element = $("#documents_list").find("[data-document-row-id='"+document_row_id+"']");
                                        let status_class = "uk-badge-danger";
                                        if (data.check_digit === 1){
                                            status_class = "uk-badge-info";
                                        }
                                        else if (data.check_digit === 3){
                                            status_class = "uk-badge-warning";
                                        }

                                        document_element.find(".check-status").removeClass("uk-badge-danger uk-badge-warning uk-badge-info").addClass(status_class).text(data.check_text);
                                    }
                                },["'"+document_row_id+"'"],other);
                            },function () {
                                /// on cancel action
                            },{
                                onModalShow:function (modal) {
                                    let elem = $(modal.dialog);
                                    elem.addClass("content-modal");
                                    Models.init_requirement();

                                    $(".check-radios [type='radio']").on('ifChecked', function(event){
                                        let target = $(this);
                                        let id = target.attr("id");
                                        if (id === "check_type_3"){
                                            $(".other-status-field").removeClass("uk-hidden");
                                        }
                                        else{
                                            $(".other-status-field").addClass("uk-hidden");
                                        }
                                    });
                                }
                            });
                        }


                    });

                    /// document pos print
                    $("#page_content").on("click",".pos-print",function () {
                        let document_id = $(this).attr("data-id");
                        let pos_print_active = Models.software_setting_by_key("pos",$rootScope);
                        if (pos_print_active){
                            let form_data = Models.form_data_maker("",{document_id:document_id});
                            Models.$http($http,form_data,function (data) {
                                let print_setting = Models.user_setting_by_key("pos_print",$rootScope);
                                if (typeof data == "object"){
                                    Models.informer(data);
                                }
                                else{
                                    if(print_setting){
                                        if (print_setting.printer_type === "mobile_bluetooth"){
                                            window.location.href = data;
                                        }
                                        else{
                                            Models.server_response(data);
                                        }

                                    }
                                    else{
                                        Models.notify("Pos print setting not found");
                                    }
                                }
                            },true,"pos-print",false);
                        }

                    });

                    /// document payment details
                    $("#page_content").on("click",".payment-button,.payment-form-cancel",function (e) {
                        e.stopPropagation();
                        let form_parent = $(".payment-form");
                        if (form_parent.hasClass("uk-hidden")){
                            form_parent.removeClass("uk-hidden");

                            let preview_element = $("#document_preview");
                            let data = preview_element.data();
                            let payment_amount = data.payment_amount;
                            // $(".payment-form [name='amount']").val(payment_amount);
                            altair_uikit.reinitialize_grid_margin();
                            Models.init_requirement();
                            altair_md.checkbox_radio();

                            if (!Number(data.bank_reconciliation)){
                                if (Models.connection){
                                    $(".reconciliation-box").removeClass("hidden");
                                }
                                else{
                                    $(".reconciliation-box").addClass("hidden");
                                }

                                let selectize = $(".payment-method-selectize").get(0).selectize;
                                if (selectize === undefined){
                                    Models.custom_selectize(".payment-method-selectize",{
                                        onInitialize: function () {
                                            selectize = this;
                                            let branch_id = null;
                                            let customer_payments = false;
                                            if ($scope.customer_payments){
                                                let document_data = $("#document_preview").data();
                                                branch_id = document_data.branch_id;
                                                $(".bank-details p,.mobile-bank-details p").addClass("uk-hidden");
                                                customer_payments = true;
                                            }
                                            if ($scope.public_view){
                                                let document_data = $("#document_preview").data();
                                                branch_id = document_data.branch_id;
                                                $(".bank-details p,.mobile-bank-details p").addClass("uk-hidden");
                                            }
                                            if ($scope.from_main_db){
                                                customer_payments = true;
                                            }

                                            Models.get_bank_cashes($http,$rootScope,function (data) {

                                                for (let item of data){
                                                    let new_object = new Object();
                                                    Object.assign(new_object,item);
                                                    if (!item.account_number){
                                                        item.account_number = '';
                                                    }
                                                    if (item.type === "cash"){
                                                        new_object.account_number = "";
                                                    }
                                                    else{
                                                        new_object.account_number = "Ac: "+item.account_number;
                                                    }

                                                    new_object.label = item.name;
                                                    new_object.value = item.bank_id;

                                                    if (Models.logged_user_type($rootScope) === "seller"){
                                                        if (new_object.type === "cash_on_delivery"){
                                                            selectize.addOption(new_object);
                                                        }
                                                    }
                                                    else{
                                                        if (item.type !== "self"){
                                                            if ($scope.customer_payments){
                                                                if (new_object.type !== "cash"){
                                                                    selectize.addOption(new_object);
                                                                }
                                                            }
                                                            else{
                                                                selectize.addOption(new_object);
                                                            }
                                                        }
                                                    }


                                                }
                                            },branch_id,customer_payments);

                                        },
                                        onChange:function (value) {
                                            let bank_reconciliation_checkbox = $("#bank_reconciliation");
                                            let mobile_bank_reconciliation_checkbox = $("#mobile_bank_reconciliation");
                                            mobile_bank_reconciliation_checkbox.iCheck("uncheck");
                                            bank_reconciliation_checkbox.iCheck("uncheck");
                                            let reconciliation_required = false;
                                            if ($scope.customer_payments){
                                                reconciliation_required = true;
                                            }
                                            else if ($scope.public_view){
                                                reconciliation_required = true;
                                            }

                                            let bank_id_selectize = this;
                                            let options = Models.get_list_from_selectize(bank_id_selectize);
                                            let bank_id = bank_id_selectize.getValue();
                                            // get this bank info
                                            let bank_info = Models.custom_filter(options,"value",bank_id);
                                            if (bank_info !== undefined){
                                                let type_name = bank_info.type;
                                                Models.payment_details_switch(type_name,reconciliation_required);
                                            }
                                            else{
                                                // Models.notify("Bank type undefined");
                                            }

                                        },
                                        render: {
                                            option: function(data, escape) {
                                                return  '<div class="option">' +
                                                    '' + escape(data.name) +
                                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                                    '</div>';
                                            },
                                            item: function(data, escape) {
                                                return '<div class="item">' +
                                                    '' + escape(data.name) +
                                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                                    '</div>';
                                            }
                                        },
                                    });
                                }

                                if($scope.document_sub_type === "distributed_bill" || $scope.document_sub_type === "transferred_bill"){
                                    Models.custom_selectize(".to-payment-method-selectize",{
                                        onInitialize:function () {
                                            let that = this;
                                            Models.request_sender($http,"get","bank_cashes",function (response) {
                                                if (response.find_data !== undefined){
                                                    for (let item of response.find_data){
                                                        let new_object = new Object();
                                                        Object.assign(new_object,item);
                                                        if (!item.account_number){
                                                            item.account_number = '';
                                                        }
                                                        if (item.type === "cash"){
                                                            new_object.account_number = "";
                                                        }
                                                        else{
                                                            new_object.account_number = "Ac: "+item.account_number;
                                                        }

                                                        new_object.label = item.name;
                                                        new_object.value = item.bank_id;
                                                        if (item.type !== "self"){
                                                            if ($scope.customer_payments){
                                                                if (new_object.type !== "cash"){
                                                                    that.addOption(new_object);
                                                                }
                                                            }
                                                            else{
                                                                that.addOption(new_object);
                                                            }
                                                        }


                                                    }
                                                }
                                            },["'"+data.distribution_branch_id+"'"]);
                                        },
                                        render: {
                                            option: function(data, escape) {
                                                return  '<div class="option">' +
                                                    '' + escape(data.name) +
                                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                                    '</div>';
                                            },
                                            item: function(data, escape) {
                                                return '<div class="item">' +
                                                    '' + escape(data.name) +
                                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                                    '</div>';
                                            }
                                        },
                                    });
                                }

                            }
                        }
                        else{
                            form_parent.addClass("uk-hidden");
                        }

                    });

                    $("#page_content").on("submit",".payment-form form",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let this_form = this;
                        let preview_element = $("#document_preview");
                        let document_row_id = preview_element.data().document_row_id;
                        let document_id = preview_element.data().document_id;
                        let payment_amount = preview_element.data().payment_amount;
                        payment_amount = Number(payment_amount);
                        let input_amount = $(".payment-form [name='amount']").val();
                        input_amount = Number(input_amount);
                        if (input_amount > payment_amount){
                            Models.notify("Amount not more than "+ payment_amount);
                            return;
                        }
                        else if(input_amount <= 0){
                            Models.notify("Amount not less than 0");
                            return;
                        }

                        Models.confirm(function () {
                            let other = {
                                form_name: this_form,
                                data: {
                                    document_row_id: document_row_id,
                                    document_type:$scope.doc_type,
                                    document_sub_type: $scope.document_sub_type
                                }
                            };
                            if ($scope.customer_payments){
                                other.data.customer_payments = true;
                            }
                            if ($scope.from_main_db){
                                other.data.from_main_db = true;
                            }
                            if ($scope.public_view){
                                other.data.public_view = true;
                            }
                            let bank_id_selectize = $(".payment-method-selectize").get(0).selectize;
                            let options = Models.get_list_from_selectize(bank_id_selectize);
                            let bank_id = bank_id_selectize.getValue();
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
                            $scope.rootScope = $rootScope;
                            Models.request_sender($http,"post","payment",function (data) {
                                if (data.status){
                                    if ($scope.public_view){
                                        altair_documents.open_document($http,$scope,document_id);
                                    }
                                    else{
                                        $("[data-document-id="+document_id+"]").eq(0).trigger("click");
                                    }


                                    Models.notify("Done");
                                    if (data.payment_status !== undefined){
                                        let payment_status = data.payment_status;
                                        let color_class = Models.payment_status_class(payment_status);
                                        let status_name = Models.payment_status_name(payment_status);
                                        let status_element = $("[data-document-id="+document_id+"]").find(".payment-status");
                                        Models.remove_badge_class(status_element);
                                        status_element.addClass(color_class).text(status_name);

                                    }
                                    Models.insert_invoice_bill_data_by_response_in_offline(data,$rootScope);
                                }
                                else{
                                    Models.notify("Payment failed");
                                }

                            },[],other,$scope);
                        })
                    });

                    $("#page_content").on("click",".user-save",function (e) {
                        let user_type = "customer";
                        if ($scope.doc_type === "bill"){
                            user_type = "vendor";
                        }
                        e.stopImmediatePropagation();
                        let user_form = $(".new-user-form");
                        let name_field = user_form.find("[name='name']");
                        let mobile_field = user_form.find("[name='mobile']");
                        let address_line_1_field = user_form.find("[name='address_line_1']");
                        let birth_date_field = user_form.find("[name='birth_date']");
                        let gender_field = user_form.find("[name='gender']");
                        let name = name_field.val();
                        let mobile = mobile_field.val();
                        let address_line_1 = address_line_1_field.val();
                        let birth_date = birth_date_field.val();
                        let gender = gender_field.val();
                        let other = {
                            data:{
                                name:name,
                                gender:gender,
                                birth_date:birth_date,
                                mobile:mobile,
                                address_line_1:address_line_1,
                                active:1,
                                from_document:1
                            }
                        };
                        $scope.rootScope = $rootScope;
                        Models.request_sender($http,"post","add_customer_vendor",function (data) {
                            if (data.status){
                                Models.request_sender($http,"get","customer_vendor_info",function (data) {
                                    if (data.user_id !== undefined) {
                                        let user_selectize = $(".user-selector").get(0).selectize;
                                        let user_name = data.company_name;
                                        data.label = user_name;
                                        data.value = data.user_id;
                                        user_selectize.removeOption(user_name);
                                        user_selectize.addOption(data);
                                        user_selectize.setValue(data.user_id,"silent");
                                        name_field.val("");
                                        mobile_field.val("");
                                        address_line_1_field.val("");
                                        birth_date_field.val("");
                                        user_form.addClass("uk-hidden");

                                        let template = $(".user-template").html();
                                        let compile = Handlebars.compile(template)(data);
                                        $(".user-info").html(compile);
                                        Models.scroll_by_document_service(".prescription-blocks");
                                        let first_complain = $(".complain-item:nth-of-type(1)");
                                        first_complain.find("[name='complain[]']").eq(0).focus();
                                        $(".age").text(data.age);
                                        $(".gender").text(data.gender);
                                    }
                                    else{
                                        Models.notify("user info not found");
                                    }
                                },["'"+data.member_id+"'",true]);
                            }

                            // console.log(data);
                        },["'"+user_type+"'"],other,$scope);
                    });
                    $("#page_content").on("click",".user-cancel",function () {
                        let user_form = $(".new-user-form");
                        let user_selectize = $(".user-selector").get(0).selectize;
                        let options = Models.get_list_from_selectize(user_selectize);
                        user_selectize.setValue("","silent");
                        $(".user-info").html("");
                        for (let item of options){
                            let user_id = item.user_id;
                            let value = item.value;
                            if (user_id === undefined){
                                user_selectize.removeOption(value);
                            }
                        }

                        user_form.addClass("uk-hidden");
                    });
                    $("#page_content").on("click",".mail-sender",function (e) {
                        let ckeditor;
                        let element = $(e.target);
                        let template_type = element.attr("data-type");
                        let template = $("#mailer_sender_template").html();
                        let document_data = $("#document_preview").data();
                        if (template !== undefined){
                            Models.request_sender($http,"get","software_info",function (data) {
                                let template_content = data[template_type];
                                let context = {
                                    title: Models.readable_text("Send "+template_type),
                                    email: document_data.receiver_email,
                                    document_id: document_data.document_id,
                                    template: template_content
                                };
                                template = Models.compiler(template,context);
                                Models.confirm(function () {
                                    //on confirm
                                    let other = {
                                        form_name:".mail-sender-form",
                                        data:{
                                            email: context.email,
                                            document_type_option: $scope.document_sub_type,
                                            document_type:$scope.doc_type,
                                            document_id:context.document_id,
                                            template_type:template_type
                                        }
                                    };
                                    Models.request_sender($http,"post","document_mail_send",function (response) {
                                        if (response.status){
                                            Models.notify("Mail send done");
                                        }
                                        else{
                                            Models.notify("Mail send failed!");
                                        }
                                    },[],other);
                                },template,function () {
                                    //on cancel
                                },{
                                    onModalShow:function (modal) {
                                        setTimeout(function() {
                                            // reinitialize uikit margin
                                            altair_uikit.reinitialize_grid_margin();
                                        },290);
                                        Models.init_requirement();

                                        let element = $(modal.dialog);
                                        let editor = Models.ck_editor_init();
                                        let template_params = Models.template_params();
                                        editor.init({
                                            onInit:function (instance) {
                                                ckeditor = instance;
                                            },
                                            template_params_option:true,
                                            template_params:template_params,
                                        });
                                    },
                                    labels:{Ok:"Send"}
                                })
                            });
                        }



                    });
                });
            });



        });
    })

}]);
let $document_card,
    $document_preview,
    $document_form,
    $document_edit_form,
    $documents_list_main,
    document_list_class, // main/sidebar list
    $invoice_add_btn,
    $invoice_edit_btn,
    $rootScope;
altair_documents  = {
    init: function($http,$scope,copy_list_side_bar=function () {}) {
        $rootScope = $scope.root;
        $document_card = $('#document'),
        $document_preview = $('#document_preview'),
        $document_form = $('#document_form'),
        $document_edit_form = $('#document_edit_form'),
        $documents_list_main = $('#documents_list'),
        document_list_class = '.documents_list', // main/sidebar list
        $invoice_add_btn = $('#document_add');
        // add new document
        altair_documents.add_new($http,$scope);
        /// edit document
        altair_documents.edit($http,$scope);
        altair_documents.cancel($http,$scope);

        // open document
        let document_id = false;
        let url_document_id = $scope.route_params.document_id;
        if (url_document_id !== undefined){
            document_id = url_document_id;

        }


        if (document_id == 0){
            altair_documents.open_document($http,$scope,false);
        }
        else if (document_id){
            let index_into_list = Models.index_number($scope.rows,"document_id",document_id);
            if (index_into_list === -1){
                altair_documents.get_document_item($http,$scope,document_id,function (items) {
                    for (let item of items){
                        $scope.rows.unshift(item);
                    }
                    $scope.timeout(function () {
                        altair_documents.open_document($http,$scope,document_id);
                    });
                })
            }
            else{
                altair_documents.open_document($http,$scope,document_id);
            }

        }
        else{
            altair_documents.open_document($http,$scope,document_id);
        }


        // print invoice btn
        altair_documents.print_document($scope);
        // search invoices
        // altair_documents.search_invoices();
    },
    get_document_item:function($http,$scope,document_id,call_back){
        $rootScope = $scope.root;
        let other = {
            data:{
                document_type:$scope.doc_type,
                type_option:$scope.document_sub_type,
                document_id:document_id,
            }
        };
        Models.request_sender($http,"get","documents",function (response) {
            if (response.find_data !== undefined){
                call_back(response.find_data);
            }
            else{
                call_back([]);
            }
        },[1,0,false],other);
    },
    document_disable:function(){
        $("#document_form,#document_add").addClass("disabled");
    },
    document_enable:function(){
        $("#document_form,#document_add").removeClass("disabled");
    },
    prescription_form_requirement:function($http,$scope,edit=false){
        // user selector
        let selectize_create = false;
        if (true){
            // if (!Models.is_main_domain($scope.root)){
            selectize_create = function(input) {
                return {
                    value: input,
                    label: input,
                    mobile:""
                }
            }
        }

        function search_user(instance,value,limit=100) {
            let that = instance;
            let user_type = "customer";

            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                // console.log(data);
                if (data.find_data !== undefined){
                    let users = data.find_data;
                    for (let user_info of users){
                        $scope.root.document_save_users.push(user_info);
                        user_info.label = user_info.company_name;
                        user_info.value = user_info.user_id;
                        that.addOption(user_info);
                    }
                    that.refreshOptions();
                }

            },["'"+user_type+"'","'"+value+"'",limit]);

        }

        Models.custom_selectize(".user-selector",{
            searchField: ['label','name','birth_date','mobile'],
            defaultSearchField:['name','mobile'],
            advanceSearchOption:true,
            create:selectize_create,
            onInitialize:function () {
                let that = this;
                let user_type = "customer";

                let default_id = $(that.$input).attr("data-default-value");

                Models.get_document_save_users($scope.root,function (data) {
                    let users = data;
                    let available = false;
                    for (let user_info of users){
                        user_info.label = user_info.company_name;
                        user_info.value = user_info.user_id;
                        that.addOption(user_info);
                        if (edit){
                            if (user_info.user_id === default_id){
                                that.setValue(default_id);
                                available = true;
                            }
                        }

                    }
                    if (!users.length){
                        if(edit && !available){
                            let user_type = "customer";
                            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                // console.log(data);
                                if (data.find_data !== undefined){
                                    let users = data.find_data;

                                    for (let user_info of users){
                                        $scope.root.document_save_users.push(user_info);
                                        user_info.label = user_info.company_name;
                                        user_info.value = user_info.user_id;
                                        that.addOption(user_info);

                                    }
                                    that.setValue(default_id);
                                    Models.scroll_by_document_service(".user-block");
                                    setTimeout(function () {
                                        that.focus();
                                    },1000)

                                }

                            },["'"+user_type+"'","''"],{
                                data:{
                                    user_id:default_id
                                }
                            });
                        }
                        else{
                            let user_type = "customer";
                            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                // console.log(data);
                                if (data.find_data !== undefined){
                                    let users = data.find_data;

                                    for (let user_info of users){
                                        $scope.root.document_save_users.push(user_info);
                                        user_info.label = user_info.company_name;
                                        user_info.value = user_info.user_id;
                                        that.addOption(user_info);
                                    }
                                    Models.scroll_by_document_service(".user-block");
                                    setTimeout(function () {
                                        that.focus();
                                    },1000)

                                }

                            },["'"+user_type+"'","''"]);
                        }

                    }
                    else{
                        setTimeout(function () {
                            that.focus();
                        },1000)
                    }
                });


                $(that.$wrapper).on("keyup","input",function (e) {
                    let keyCode = e.keyCode || e.which;
                    if ($(this).val() !== ''){
                        if (e.altKey && e.ctrlKey && keyCode === 65) {
                            e.preventDefault();
                            search_user(that,$(this).val(),1000);
                            // Ctrl+Alt+a pressed
                            return false;
                        }
                    }

                });
            },
            onType:function (value) {
                let that = this;
                if (!that.currentResults.total){
                    search_user(that,value);
                }
            },
            onChange:function (value) {
                $(".age").val("");
                $(".gender").val("");
                $(".suggest-before-documents").addClass("uk-hidden");
                let list = Models.get_list_from_selectize(this);
                let user_info = Models.custom_filter(list,"user_id",value);
                if (user_info !== undefined){
                    let template = $(".user-template").html();
                    let compile = Handlebars.compile(template)(user_info);
                    $(".user-info").html(compile);
                    $(".age").text(user_info.age);
                    $(".gender").text(user_info.gender);
                    if (value === ""){
                        $(".user-info").html("");
                        $(".add-new-vendor-button").removeClass("uk-hidden");
                    }
                    else{
                        Models.scroll_by_document_service(".prescription-blocks");
                        let first_complain = $(".complain-item:nth-of-type(1)");
                        first_complain.find("[name='complain[]']").eq(0).focus();

                        Models.request_sender($http,"get","get_user_documents",function (response) {
                            console.log(response);
                            if (response.find_data !== undefined){
                                if (response.find_data.length){
                                    $(".number-of-suggest").text(response.find_data.length);
                                    let suggest_elem = $(".suggest-before-documents");
                                    suggest_elem.removeClass("uk-hidden");
                                    let list_template = $(".suggest-document-items-template").html();
                                    if (list_template !== undefined){
                                        list_template = Models.compiler(list_template,response.find_data);
                                        suggest_elem.find("ul").html(list_template);
                                    }
                                }
                                else{
                                    $(".add-new-vendor-button").removeClass("uk-hidden");
                                }


                            }
                            else{
                                $(".add-new-vendor-button").removeClass("uk-hidden");
                            }
                        },["'"+value+"'"]);

                    }
                }
                else{
                    if (value !== ""){
                        let user_form = $(".new-user-form");
                        user_form.removeClass("uk-hidden");
                        let name_field = user_form.find("[name='name']");
                        name_field.val(value);
                        Models.scroll_by_document_service(user_form);
                        altair_uikit.reinitialize_grid_margin();
                        Models.update_inputs();
                        name_field.focus();
                        Models.custom_selectize(".gender-selectize",{
                            options:[
                                {
                                    label:"Male",
                                    value:"male"
                                },
                                {
                                    label:"Female",
                                    value:"female"
                                },
                                {
                                    label:"Other",
                                    value:"other"
                                },

                            ],
                            onInitialize:function () {
                                let that = this;
                            },

                        })
                        $(".user-info").html("");
                    }

                }
                if (value === ""){
                    $(".user-info").html("");
                    $(".add-new-vendor-button").removeClass("uk-hidden");
                }
                else{
                    $(".add-new-vendor-button").addClass("uk-hidden");
                }

            },
            render: {
                option: function(data, escape) {
                    return  '<div class="option">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-extra">' + escape(data.mobile)  +'</span>' +
                        '</div>';

                },
                item: function(data, escape) {
                    return '<div class="item">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-extra">' + escape(data.mobile) + '</span>' +
                        '</div>';

                }
            },
        });
        Models.dropify({
            messages: {
                'default': 'Support document image',
            }
        });
        let $rootScope = $scope.root;

        let default_drug_loaded = false;
        // append services to invoice form
        function load_drug_selectize(){
            Models.drug_finder($http,$rootScope,{
                key_name:"document_drug",
                onChange:function (value,instance) {
                    let service_item_elem = $(instance.$input).closest(".service-item");
                    let options = Models.get_list_from_selectize(instance);
                    let filter = Models.filter_in_array(options,{value:value});
                    if (filter){
                        let strengths = [];
                        for (let item of filter.strengths){
                            item.label = item.strength;
                            item.value = item.strength;
                            strengths.push(item);
                        }

                        let drug_type_sources = [];
                        for (let item of filter.drug_types){
                            item.label = item.drug_type;
                            item.value = item.drug_type;
                            drug_type_sources.push(item);
                        }

                        service_item_elem.find("[name='drug_name[]']").val(filter.name);
                        UIkit.autocomplete(service_item_elem.find("[name='drug_type[]']").closest("div").addClass("uk-autocomplete"),{
                            source:drug_type_sources,
                            minLength:1,
                            delay:1
                        });
                        UIkit.autocomplete(service_item_elem.find("[name='strength[]']").closest("div").addClass("uk-autocomplete"),{
                            source:strengths,
                            minLength:1,
                            delay:1
                        });
                        UIkit.autocomplete(service_item_elem.find("[name='serving_type[]']").closest("div").addClass("uk-autocomplete"),{
                            source:[
                                {
                                    value:"Day",
                                },
                                {
                                    value:"Month",
                                },
                                {
                                    value:"To be continue",
                                },

                            ],
                            minLength:1,
                            delay:1
                        });

                        let filed_names = [
                            "strength","drug_type","frequency","serving","serving_type","note"
                        ];
                        for (let key of filed_names){
                            service_item_elem.find("[name='"+key+"[]']").val(filter.last_update[key]);
                        }
                        Models.init_requirement();
                        service_item_elem.find("[name='strength[]']").focus();

                    }
                    Models.selectize_height_reinitialized(instance);
                }
            });
        }

        let append_service = function(line_add=true) {
            let $invoice_services = $document_form.find('#form_document_services');
            if (edit){
                $invoice_services = $document_edit_form.find('#form_document_services');
            }
            let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
            // $scope.$apply(function () {
            //     $scope.invoice_service_id = service_id;
            // });
            let context = {
                software_info:Models.software_info($scope.root),
                service_id:service_id,
            };
            let services = $invoice_services;
            if (line_add){
                let $document_form_template_services = $('#document_form_template_services');
                let template = $document_form_template_services.html();
                template = Handlebars.compile(template)(context);
                services = $invoice_services.append(template);
            }

            // invoice md inputs
            if (!Models.fast_sale_mode()){
                altair_md.inputs();
                // invoice textarea autosize
                altair_forms.textarea_autosize();
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            }



            if (!line_add){
                let drug_ids = [];
                $(".service-item").each(function () {
                    let drug_id = $(this).find("[name='drug_id[]']").attr("data-default-id");
                    drug_ids.push(drug_id);
                });
                let other = {
                    data:{
                        drug_ids:drug_ids
                    }
                };
                Models.request_sender($http,"get","estimate_drugs",function (response) {
                    if (response.find_data !== undefined){
                        $rootScope.document_drug = {
                            items:response.find_data,
                            skip:[]
                        };
                        load_drug_selectize();
                        default_drug_loaded = true;

                    }
                    else{
                        load_drug_selectize();
                        default_drug_loaded = true;
                    }
                },["''",0],other);

            }
            else{
                load_drug_selectize();
            }




            altair_forms.masked_inputs();


            return services;
        };

        let append_complain_service = function(line_add=true) {
            let $invoice_services = $document_form.find('#form_complain_services');
            if (edit){
                $invoice_services = $document_edit_form.find('#form_complain_services');
            }
            let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;

            let context = {
                service_id:service_id,
            };
            if (line_add){
                let $document_form_template_services = $('#document_form_complain_services');
                let template = $document_form_template_services.html();
                template = Handlebars.compile(template)(context);
                let services = $invoice_services.append(template);
            }


            // invoice md inputs
            altair_md.inputs();
            // reinitialize uikit margin
            altair_uikit.reinitialize_grid_margin();
            Models.tag_finder($http,$scope.root,{
                key_name: "document_complain",
                element:".complain-selectize",
                type:"complain"
            });
            Models.tag_finder($http,$scope.root,{
                key_name: "document_suffer_from",
                element:".suffer-from-selectize",
                type:"suffer_from"
            });

            let last_item = $invoice_services.find(".complain-item:nth-last-of-type(1)");
            return last_item;


        };

        let append_investigation_service = function(line_add=true) {

            let $invoice_services = $document_form.find('#form_investigation_services');
            if (edit){
                $invoice_services = $document_edit_form.find('#form_investigation_services');
            }
            let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;

            let context = {
                service_id:service_id,
            };
            if (line_add){
                let $document_form_template_services = $('#document_form_investigation_services');
                let template = $document_form_template_services.html();
                template = Handlebars.compile(template)(context);
                let services = $invoice_services.append(template);
            }


            // invoice md inputs
            altair_md.inputs();
            // reinitialize uikit margin
            altair_uikit.reinitialize_grid_margin();
            Models.tag_finder($http,$scope.root,{
                key_name: "document_investigation",
                element:".investigation-selectize",
                type:"investigation"
            });
            Models.tag_finder($http,$scope.root,{
                key_name: "document_referred",
                element:".referred-selectize",
                type:"referred"
            });

            let last_item = $invoice_services.find(".investigation-item:nth-last-of-type(1)");
            return last_item;

        };
        let append_advice_service = function(line_add = true) {

            let $invoice_services = $document_form.find('#form_advice_services');
            if (edit){
                $invoice_services = $document_edit_form.find('#form_advice_services');
            }
            let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;

            let context = {
                service_id:service_id,
            };
            if (line_add){
                let $document_form_template_services = $('#document_form_advice_services');
                let template = $document_form_template_services.html();
                template = Handlebars.compile(template)(context);
                let services = $invoice_services.append(template);
            }


            // invoice md inputs
            altair_md.inputs();
            // reinitialize uikit margin
            altair_uikit.reinitialize_grid_margin();
            Models.tag_finder($http,$scope.root,{
                key_name: "document_advice",
                element:".advice-selectize",
                type:"advice"
            });

            let last_item = $invoice_services.find(".advice-item:nth-last-of-type(1)");
            return last_item;

        };

        // append first service to invoice form on init
        if (edit){
            if ($(".service-item").length){
                append_service(false);
            }
            else{
                append_service();
            }
            if ($(".complain-item").length){
                append_complain_service(false);
            }
            else{
                append_complain_service();
            }
            if ($(".investigation-item").length){
                append_investigation_service(false);
            }
            else{
                append_investigation_service();
            }
            if ($(".advice-item").length){
                append_advice_service(false);
            }
            else{
                append_advice_service();
            }

        }
        else{
            append_service();
            append_investigation_service();
            append_complain_service();
            append_advice_service();
        }


        $('#document_form_append_service_btn').on('click', function (e) {
            e.stopImmediatePropagation();
            e.preventDefault();
            // append service to invoice form
            let service = append_service();
        });

        $('#document_form_append_advice_btn').on('click', function (e) {
            e.stopImmediatePropagation();
            e.preventDefault();
            // append service to invoice form
            let service = append_advice_service();
            service.find("input").eq(0).focus();
            let previous_service = Models.get_previous_element(service,".line-item","#invoice-form-content");
            if (previous_service){
                service = previous_service;
            }
            Models.scroll_by_document_service(service);


        });


        $('#document_form_append_complain_btn').on('click', function (e) {
            e.stopImmediatePropagation();
            e.preventDefault();
            // append service to invoice form
            let service = append_complain_service();
            service.find("input").eq(0).focus();
            let previous_service = Models.get_previous_element(service,".line-item","#invoice-form-content");
            if (previous_service){
                service = previous_service;
            }
            Models.scroll_by_document_service(service);

        });
        $('#document_form_append_investigation_btn').on('click', function (e) {
            e.stopImmediatePropagation();
            e.preventDefault();
            // append service to invoice form
            let service = append_investigation_service();
            service.find("input").eq(0).focus();
            let previous_service = Models.get_previous_element(service,".line-item","#invoice-form-content");
            if (previous_service){
                service = previous_service;
            }

            Models.scroll_by_document_service(service);

        });
    },
    add_new: function($http,$scope) {
        $rootScope = $scope.root;
        let invoice_calculation = null;
        if($invoice_add_btn) {

            let insert_form = function() {

                let $document_form_template = $('#document_form_template'),
                    card_height = $document_card.height(),
                    content_height = $document_card.find('.md-card-content').innerHeight(),
                    document_form_template_content = $document_form_template.html();
                    let context = {};
                    let user_type = "customer";
                    if ($scope.doc_type === "bill"){
                        user_type = "vendor";
                    }
                    let default_due_day = 0;
                    if (Models.bangla_switch()){
                        default_due_day = Models.number_conversion(default_due_day);
                    }
                    if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill" ){

                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            document_type: $scope.doc_type,
                            user_type: user_type,
                            default_due_day: default_due_day,
                            logged_user_type:$scope.root.logged_user_type,
                            software_info:Models.software_info($scope.root),
                            discount_permission:Models.permission_of_part("invoice_discount",$scope.root),
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                            // last_note:Models.last_invoice_value($scope.root,"note"),
                            // last_remarks:Models.last_invoice_value($scope.root,"remarks"),

                        };
                    }
                    else if ($scope.document_sub_type === "stock_recognition" || $scope.document_sub_type === "stock_out_recognition"){

                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            document_type_option:$scope.document_sub_type,
                            document_type: $scope.doc_type,
                            user_type: "Warehouse",
                            default_due_day: default_due_day,
                            logged_user_type:$scope.root.logged_user_type,
                            software_info:Models.software_info($scope.root),
                            discount_permission:Models.permission_of_part("invoice_discount",$scope.root),
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                            // last_note:Models.last_invoice_value($scope.root,"note"),
                            // last_remarks:Models.last_invoice_value($scope.root,"remarks"),

                        };
                    }
                    else if ($scope.document_sub_type === "damage_out"){
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            document_type: $scope.doc_type,
                            user_type: user_type,
                            default_due_day: default_due_day,
                            logged_user_type:$scope.root.logged_user_type,
                            software_info:Models.software_info($scope.root),
                            discount_permission:Models.permission_of_part("invoice_discount",$scope.root),
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                            // last_note:Models.last_invoice_value($scope.root,"note"),
                            // last_remarks:Models.last_invoice_value($scope.root,"remarks"),

                        };
                    }

                    else if($scope.document_sub_type === "gdn"){
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                        };
                    }
                    else if($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"){
                        let document_type_name = "Invoice";
                        if ($scope.doc_type === "bill"){
                            document_type_name = "Bill";
                        }
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }
                    else if($scope.document_sub_type === "distribution_bill"){
                        let document_type_name = "Bill";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }
                    else if($scope.document_sub_type === "transfer_bill"){
                        let document_type_name = "Bill";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }
                    else if($scope.document_sub_type === "materials_and_finished_goods"){
                        let document_type_name = "Manufacture";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }
                    else if($scope.document_sub_type === "customer_order"){
                        let document_type_name = "Order";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }

                    else if($scope.doc_type === "receipt"){
                        let document_type_name = "Receipt";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                        };

                    }
                    else if($scope.doc_type === "service"){
                        let document_type_name = "Service";
                        context = {
                            currency:$scope.root.currency,
                            current_date:$scope.current_date,
                            document_type_option_name:$scope.document_type_option_name,
                            logged_user_type:$scope.root.logged_user_type,
                            document_type_name:document_type_name,
                            document_name:document_type_name,
                            document_sub_type:$scope.document_sub_type,
                        };

                    }
                    // console.log(context);



                    document_form_template_content = Handlebars.compile(document_form_template_content)(context);
                // remove "uk-active" class form invoices list
                $(document_list_class).find('.md-list-item-active').removeClass('md-list-item-active');
                // set height for card-single
                $document_card.height(card_height);

                $document_form
                    .hide()
                    // add form to card
                    .html(document_form_template_content)
                    // set height for card content
                    .find('.md-card-content').innerHeight(content_height);
                if ($scope.document_sub_type === "cash_sale" ||$scope.document_sub_type === "cash_bill" || $scope.document_sub_type === "stock_recognition" || $scope.document_sub_type === "stock_out_recognition"){
                    // user selector
                    let selectize_create = false;
                    if (true){
                        // if (!Models.is_main_domain($scope.root)){
                        selectize_create = function(input) {
                            return {
                                value: input,
                                label: input,
                            }
                        }
                    }

                    let stock_recognition = 0;
                    let stock_out_recognition = 0;
                    if ($scope.document_sub_type === 'stock_recognition' || $scope.document_sub_type === 'stock_out_recognition'){
                        selectize_create = false;
                    }

                    if ($scope.document_sub_type === 'stock_recognition'){
                        stock_recognition = 1;
                    }
                    if ($scope.document_sub_type === 'stock_out_recognition'){
                        stock_out_recognition = 1;
                    }


                    if ($scope.doc_type === "bill"){
                        selectize_create = false;
                    }
                    function search_user(instance,value,limit=100) {
                        let that = instance;
                        let user_type = "customer";
                        if ($scope.doc_type === "bill"){
                            user_type = "vendor";
                        }
                        if (stock_recognition || stock_out_recognition){
                            user_type = "ware_house";
                        }
                        Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                            // console.log(data);
                            if (data.find_data !== undefined){
                                let users = data.find_data;
                                // if ($scope.doc_type === "bill") {
                                //     users = Models.filter_in_array(users, {ware_house_type:"local purchase"}, true,false,true);
                                // }
                                // else if(stock_recognition || stock_out_recognition){
                                //     users = Models.filter_in_array(users,{ware_house_type:"local purchase"},true,true,true);
                                // }

                                for (let user_info of users){
                                    $scope.root.document_save_users.push(user_info);
                                    user_info.label = user_info.company_name;
                                    user_info.value = user_info.user_id;
                                    that.addOption(user_info);
                                }
                                that.refreshOptions();
                            }

                        },["'"+user_type+"'","'"+value+"'",limit]);

                    }

                    Models.custom_selectize(".user-selector",{
                        searchField: ['label','alternate_name','english_address','name','sales_person_name','area_name','member_id','bangla_company_name'],
                        defaultSearchField:['label','alternate_name'],
                        advanceSearchOption:true,
                        create:selectize_create,
                        onInitialize:function () {
                            let that = this;
                            let user_type = "customer";
                            if ($scope.doc_type === "bill"){
                                user_type = "vendor";
                            }
                            Models.get_document_save_users($scope.root,function (data) {
                                let users = data;
                                // if (stock_recognition || stock_out_recognition){
                                //     /// filter by user type
                                //     users = Models.filter_in_array(users,{ware_house_type:""},true,true);
                                //     users = Models.filter_in_array(users,{user_type:"vendor"},true);
                                //     users = Models.filter_in_array(users,{ware_house_type:"local purchase"},true,true,true);
                                //
                                // }
                                // else{
                                //     /// filter by user type
                                //     users = Models.filter_in_array(users,{user_type:user_type},true);
                                //     // if ($scope.doc_type === "bill") {
                                //     //     users = Models.filter_in_array(users, {ware_house_type:"local purchase"}, true,false,true);
                                //     // }
                                //
                                // }

                                for (let user_info of users){
                                    user_info.label = user_info.company_name;
                                    user_info.value = user_info.user_id;
                                    that.addOption(user_info);
                                }
                                if (!users.length){
                                    let user_type = "customer";
                                    if ($scope.doc_type === "bill"){
                                        user_type = "vendor";
                                    }
                                    if (stock_recognition || stock_out_recognition){
                                        user_type = "ware_house";
                                    }
                                    Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            let users = data.find_data;
                                            // if ($scope.doc_type === "bill") {
                                            //     users = Models.filter_in_array(users, {ware_house_type:"local purchase"}, true,false,true);
                                            // }
                                            // else if(stock_recognition || stock_out_recognition){
                                            //     users = Models.filter_in_array(users,{ware_house_type:"local purchase"},true,true,true);
                                            // }

                                            for (let user_info of users){
                                                $scope.root.document_save_users.push(user_info);
                                                user_info.label = user_info.company_name;
                                                user_info.value = user_info.user_id;
                                                that.addOption(user_info);
                                            }
                                            that.refreshOptions();
                                        }

                                    },["'"+user_type+"'","''"]);
                                }
                            });


                            /// for new user add
                            let options = {
                                type:"customer_vendor_area",
                            };
                            Models.tag_chooser($http,$scope,function (instance) {
                                let chemist_form = $(".new-user-form");
                                instance.on("change",function (value) {
                                    if (value !== ""){
                                        chemist_form.find("[name='mobile']").focus();
                                    }
                                });
                            },options);

                            $(that.$wrapper).on("keyup","input",function (e) {
                                let keyCode = e.keyCode || e.which;
                                if ($(this).val() !== ''){
                                    if (e.altKey && e.ctrlKey && keyCode === 65) {
                                        e.preventDefault();
                                        search_user(that,$(this).val(),1000);
                                        // Ctrl+Alt+a pressed
                                        return false;
                                    }
                                }

                            });
                        },
                        onType:function (value) {
                            let that = this;
                            if (!that.currentResults.total){
                                search_user(that,value);
                            }

                        },
                        onChange:function (value) {
                            $(".suggest-before-documents").addClass("uk-hidden");
                            let list = Models.get_list_from_selectize(this);
                            let user_info = Models.custom_filter(list,"user_id",value);
                            if (user_info !== undefined){
                                let template = $(".user-template").html();
                                let compile = Handlebars.compile(template)(user_info);
                                $(".user-info").html(compile);
                                if (value === ""){
                                    $(".user-info").html("");
                                    $(".add-new-vendor-button").removeClass("uk-hidden");
                                }
                                else{
                                    /// item selectize

                                    if ($(".document-service-name").length){
                                        let item_selectize = $(".document-service-name").get(0).selectize;
                                        Models.scroll_by_document_service(".user-info");
                                        // console.log(item_selectize);
                                        item_selectize.focus();
                                    }
                                    Models.request_sender($http,"get","get_user_documents",function (response) {
                                        // console.log(response);
                                        if (response.find_data !== undefined){
                                            if (response.find_data.length){
                                                $(".number-of-suggest").text(response.find_data.length);
                                                let suggest_elem = $(".suggest-before-documents");
                                                suggest_elem.removeClass("uk-hidden");
                                                let list_template = $(".suggest-document-items-template").html();
                                                if (list_template !== undefined){
                                                    list_template = Models.compiler(list_template,response.find_data);
                                                    suggest_elem.find("ul").html(list_template);
                                                }
                                            }
                                            else{
                                                $(".add-new-vendor-button").removeClass("uk-hidden");
                                            }


                                        }
                                        else{
                                            $(".add-new-vendor-button").removeClass("uk-hidden");
                                        }
                                    },["'"+value+"'"]);

                                }
                            }
                            else{
                                if (value !== ""){
                                    let user_form = $(".new-user-form");
                                    user_form.removeClass("uk-hidden");
                                    let name_field = user_form.find("[name='company_name']");
                                    name_field.val(value);
                                    Models.scroll_by_document_service(user_form);
                                    altair_uikit.reinitialize_grid_margin();
                                    Models.update_inputs();
                                    name_field.focus();
                                    $(".user-info").html("");
                                }

                            }
                            if (value === ""){
                                $(".user-info").html("");
                                $(".add-new-vendor-button").removeClass("uk-hidden");
                            }
                            else{
                                $(".add-new-vendor-button").addClass("uk-hidden");
                            }

                        },
                        render: {
                            option: function(data, escape) {
                                if (data.user_type === 'vendor'){
                                    return  '<div class="option">' +
                                        '' + escape(data.label) +
                                        '<span class="uk-display-block select-option-extra">' + escape(data.address_line_1) + '</span>' +
                                        '</div>';
                                }
                                else{
                                    return  '<div class="option">' +
                                        '' + escape(data.label) +
                                        '<span class="uk-display-block select-option-extra">' + escape(data.english_address) + ' - ' + escape(data.sales_person_name) +'</span>' +
                                        '</div>';
                                }

                            },
                            item: function(data, escape) {
                                if (data.user_type === 'vendor'){
                                    return '<div class="item">' +
                                        '' + escape(data.label) +
                                        '<span class="uk-display-block select-option-extra">' + escape(data.address_line_1) + '</span>' +
                                        '</div>';
                                }
                                else{
                                    return '<div class="item">' +
                                        '' + escape(data.label) +
                                        '<span class="uk-display-block select-option-extra">' + escape(data.english_address) + ' - ' + escape(data.sales_person_name) + '</span>' +
                                        '</div>';
                                }

                            }
                        },
                    });
                    Models.dropify({
                        messages: {
                            'default': 'Support document image',
                        }
                    });
                    let $rootScope = $scope.root;
                    Models.custom_selectize(".sales-person-selectize",{
                        plugins: {
                            'remove_button': {
                                label: ''
                            }
                        },
                        onInitialize:function () {
                            let that = this;
                            Models.get_save_admins($rootScope,function (data) {
                                let items = data;
                                for (let item_info of items){
                                    item_info.label = item_info.name;
                                    item_info.value = item_info.user_id;
                                    that.addOption(item_info);
                                }
                                if (!items.length){

                                    Models.request_sender($http,"get","estimate_admins",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            let items = data.find_data;

                                            for (let item_info of items){
                                                $rootScope.save_admins.push(item_info);
                                                item_info.label = item_info.name;
                                                item_info.value = item_info.user_id;
                                                that.addOption(item_info);
                                            }

                                        }

                                    },["''"]);
                                }
                            });
                        },
                        onType:function (value) {
                            let that = this;
                            if (!that.currentResults.total){
                                Models.request_sender($http,"get","estimate_admins",function (data) {
                                    // console.log(data);
                                    if (data.find_data !== undefined){
                                        let items = data.find_data;

                                        for (let item_info of items){
                                            $rootScope.save_admins.push(item_info);
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.item_id;
                                            that.addOption(item_info);
                                        }
                                        that.refreshOptions();


                                    }

                                },["'"+value+"'"]);
                            }

                        },
                        render: {
                            option: function(data, escape) {
                                return  '<div class="option">' +
                                    '' + escape(data.name) +
                                    '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                    '</div>';
                            },
                            item: function(data, escape) {
                                return '<div class="item">' +
                                    '' + escape(data.name) +
                                    '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                    '</div>';
                            }
                        },
                        onChange:function () {
                            Models.selectize_height_reinitialized(this);
                        }
                    })


                    // append services to invoice form
                    let append_service = function() {
                        let $invoice_services = $document_form.find('#form_document_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
                        // $scope.$apply(function () {
                        //     $scope.invoice_service_id = service_id;
                        // });
                        let context = {
                            software_info:Models.software_info($scope.root),
                            service_id:service_id,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        if (!Models.fast_sale_mode()){
                            altair_md.inputs();
                            // invoice textarea autosize
                            altair_forms.textarea_autosize();
                            // reinitialize uikit margin
                            altair_uikit.reinitialize_grid_margin();
                        }


                        if ($scope.doc_type === 'invoice' || $scope.doc_type === 'bill'  || $scope.doc_type === 'recognition' ){
                            let dropDownAnimation = true;
                            if (Models.fast_sale_mode()){
                                dropDownAnimation = false;
                            }
                            // console.log($("#form_document_services .document-service-name"));
                            Models.custom_selectize("#form_document_services .document-service-unit",{
                                dropDownAnimation:dropDownAnimation,
                                onChange:function (value) {
                                    /// item rate convert by unit
                                    let service_item = $(this.$input).closest(".service-item");
                                    let item_info = service_item.data();
                                    let rate = service_item.find("[name='rate[]']").val();
                                    rate = Models.number_conversion(rate,"b2e");
                                    let unit_id = value;
                                    if (unit_id !== ""){
                                        let input_unit = Models.filter_in_array(item_info.units,{id:unit_id});
                                        let item_name = item_info.name;
                                        if (input_unit){
                                            rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                                        }
                                        else{
                                            Models.notify("Input unit info not found of "+item_name);
                                        }
                                    }
                                    service_item.find("[name='rate[]']").val(Models.number_conversion(rate,"e2b"));
                                    if (unit_id !== ""){
                                        invoice_calculation.calculation();
                                    }


                                }
                            });



                            Models.custom_selectize("#form_document_services .document-service-name",{
                                searchField: ['label','alternate_name','item_code','brand_name','group_name','bangla_item_name','category_name'],
                                defaultSearchField:['label','alternate_name','group_name','category_name'],
                                dropDownAnimation:dropDownAnimation,
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_document_save_items($scope.root,function (data) {
                                        let items = data;
                                        if (stock_out_recognition){
                                            items = Models.filter_in_array(items,{stock:"0"},true,true);
                                        }

                                        if (items.length >= 500){
                                            for (let item_info of items){
                                                item_info.label = item_info.name;
                                                item_info.value = item_info.item_id;
                                                that.addOption(item_info);
                                            }
                                        }

                                        if (items.length < 500){
                                            $scope.root.document_save_items = [];
                                            let user_selectize = $(".user-selector").get(0).selectize;
                                            let user_id = user_selectize.getValue();
                                            let other_option = {
                                                data:{
                                                    document_type:$scope.doc_type,
                                                    document_type_option:$scope.document_sub_type,
                                                    user_id: user_id
                                                }
                                            };
                                            altair_documents.document_disable();
                                            Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;
                                                    if (stock_out_recognition){
                                                        items = Models.filter_in_array(items,{stock:"0"},true,true);
                                                    }

                                                    for (let item_info of items){
                                                        $scope.root.document_save_items.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.item_id;
                                                        that.addOption(item_info);
                                                    }
                                                    // that.refreshOptions();
                                                    if (Models.connection){
                                                        let user_wise_data = data.user_wise_data;
                                                        if (user_wise_data.length){
                                                            Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                                                // Models.get_document_save_users($scope.root,function (users) {
                                                                //     // console.log(users);
                                                                // })
                                                            });

                                                        }
                                                    }

                                                }
                                                altair_documents.document_enable();
                                            },["''","''",4000],other_option);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    let user_selectize = $(".user-selector").get(0).selectize;
                                    let user_id = user_selectize.getValue();
                                    if (!that.currentResults.total){
                                        let other_option = {
                                            data:{
                                                document_type:$scope.doc_type,
                                                document_type_option:$scope.document_sub_type,
                                                user_id: user_id
                                            }
                                        };
                                        Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;
                                                if (stock_out_recognition){
                                                    items = Models.filter_in_array(items,{stock:"0"},true,true);
                                                }

                                                for (let item_info of items){
                                                    $scope.root.document_save_items.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();
                                                if (Models.connection){
                                                    let user_wise_data = data.user_wise_data;
                                                    if (user_wise_data.length){
                                                        Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                                            // Models.get_document_save_users($scope.root,function (users) {
                                                            //     // console.log(users);
                                                            // })
                                                        });

                                                    }
                                                }

                                            }
                                        },["'"+value+"'"],other_option);
                                    }

                                },
                                onChange:function (value) {
                                    let instance = this;
                                    let list = Models.get_list_from_selectize(this);
                                    // filter this item info
                                    let item_info = Models.custom_filter(list,"item_id",value);
                                    let this_service = $(this.$input).closest(".service-item");
                                    let unit_element = this_service.find(".document-service-unit");
                                    let this_unit_selecter = unit_element.get(0).selectize;
                                    this_unit_selecter.clearOptions();
                                    if (item_info !== undefined){
                                        let units = item_info.units;
                                        if (units !== undefined){
                                            let i=0;
                                            for (let item of units){
                                                item.label = item.unit_name;
                                                item.value = item.id;
                                                this_unit_selecter.addOption(item);
                                                if (i===0){
                                                    this_unit_selecter.setValue(item.id,"silent");
                                                }
                                                i++;
                                            }

                                        }
                                    }

                                    // put basic info
                                    if (item_info === undefined){
                                        item_info = Models.demo_item();
                                    }
                                    $scope.http = $http;
                                    Models.put_data_in_service($scope,item_info,this_service,function () {
                                        setTimeout(function () {
                                            if (value !== ""){
                                                this_service.find("[name='quantity[]']").focus().select();
                                            }

                                            if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                                                if (true){
                                                    setTimeout(function () {
                                                        invoice_calculation.calculation();
                                                    },500);
                                                }

                                            }

                                        },50);




                                    });

                                    Models.selectize_height_reinitialized(instance);


                                },
                                render: {
                                    option: function(data, escape) {
                                        let model_number_string = "";
                                        if (data.model_number !== ""){
                                            model_number_string = " - ("+escape(data.model_number)+")";
                                        }
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        let model_number_string = "";
                                        if (data.model_number !== ""){
                                            model_number_string = " - ("+escape(data.model_number)+")";
                                        }
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                            '</div>';
                                    }
                                },
                            });
                        }
                        return services;
                    };

                    let append_special_service = function() {
                        let $invoice_services = $document_form.find('#form_document_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
                        // $scope.$apply(function () {
                        //     $scope.invoice_service_id = service_id;
                        // });
                        let context = {
                            software_info:Models.software_info($scope.root),
                            service_id:service_id,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_special_item_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        altair_md.inputs();
                        // invoice textarea autosize
                        altair_forms.textarea_autosize();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();
                        if ($scope.doc_type === 'invoice' || $scope.doc_type === 'bill' ){
                            // console.log($("#form_document_services .document-service-name"));
                            Models.custom_selectize("#form_document_services .document-special-service-unit",{
                                onChange:function (value) {
                                    invoice_calculation.calculation();
                                    if (value !== ""){
                                        let error = 0;
                                        let unit_name = value;
                                        let this_input = $(this.$input);
                                        let service = this_input.closest(".special-service-item");
                                        let special_data = service.data();
                                        let service_item_name = special_data.name;
                                        let special_items = special_data.items;
                                        for(let item of special_items){
                                            let item_units = item.units;
                                            let item_name = item.name;
                                            if (item_units){
                                                let filter = Models.filter_in_array(item_units,{unit_name:unit_name});
                                                if (filter){

                                                }
                                                else{
                                                    error++;
                                                    Models.notify("Unit "+unit_name+ " not found in "+ item_name + " of "+ service_item_name);
                                                }
                                            }
                                            else{
                                                error++;
                                                Models.notify(item_name + " item units undefined of "+service_item_name);
                                            }
                                        }
                                        if (error){
                                            /// unselect
                                            let selectize = service.find(".document-special-service-name").get(0).selectize;
                                            selectize.setValue("");
                                        }
                                    }

                                }
                            });
                            Models.custom_selectize("#form_document_services .document-special-service-name",{
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_document_save_special_items($scope.root,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.item_id;
                                            that.addOption(item_info);
                                        }
                                        if (!items.length){
                                            let user_selectize = $(".user-selector").get(0).selectize;
                                            let user_id = user_selectize.getValue();
                                            let other_option = {
                                                data:{
                                                    document_type:$scope.doc_type,
                                                    document_type_option:$scope.document_sub_type,
                                                    user_id:user_id
                                                }
                                            };
                                            Models.request_sender($http,"get","estimate_special_items",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    for (let item_info of data.find_data){
                                                        $scope.root.document_save_special_items.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.item_id;
                                                        that.addOption(item_info);
                                                    }
                                                    that.refreshOptions();

                                                    let user_wise_data = data.user_wise_data;
                                                    if (user_wise_data.length){
                                                        Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                                            // Models.get_document_save_users($scope.root,function (users) {
                                                            //     // console.log(users);
                                                            // })
                                                        });

                                                    }

                                                }

                                            },["''"],other_option);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    let user_selectize = $(".user-selector").get(0).selectize;
                                    let user_id = user_selectize.getValue();
                                    if (!that.currentResults.total){
                                        let other_option = {
                                            data:{
                                                document_type:$scope.doc_type,
                                                document_type_option:$scope.document_sub_type,
                                                user_id:user_id
                                            }
                                        };
                                        Models.request_sender($http,"get","estimate_special_items",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let item_info of data.find_data){
                                                    $scope.root.document_save_special_items.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();

                                                let user_wise_data = data.user_wise_data;
                                                if (user_wise_data.length){
                                                    Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                                        // Models.get_document_save_users($scope.root,function (users) {
                                                        //     // console.log(users);
                                                        // })
                                                    });

                                                }

                                            }

                                        },["'"+value+"'"],other_option);
                                    }

                                },
                                onChange:function (value) {
                                    let list = Models.get_list_from_selectize(this);
                                    // filter this item info
                                    let item_info = Models.custom_filter(list,"item_id",value);
                                    let this_service = $(this.$input).closest(".special-service-item");
                                    if (item_info !== undefined){

                                    }
                                    else{
                                        item_info = Models.demo_special_item();
                                    }
                                    $scope.http = $http;
                                    Models.put_data_in_special_service($scope,item_info,this_service,function () {
                                        setTimeout(function () {
                                            // if (value !== ""){
                                            //     this_service.find("[name='quantity[]']").focus();
                                            // }

                                        },50);

                                        // invoice_calculation.calculation();

                                    });

                                }
                            });
                        }
                        return services;

                    };

                    let append_transport_service = function() {

                        let $invoice_services = $document_form.find('#form_transport_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-transport-number')) + 1;

                        let context = {
                            transport_service_id:service_id,
                        };
                        let $document_form_template_services = $('#document_form_transport_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);

                        // invoice md inputs
                        altair_md.inputs();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();
                        Models.custom_selectize("#form_transport_services .transport-selectize",{
                            onInitialize:function () {
                                let that = this;
                                Models.get_document_save_transports($scope.root,function (data) {
                                    let transports = data;
                                    if (transports.length){
                                        for (let transport_info of transports){
                                            transport_info.label = transport_info.name;
                                            transport_info.value = transport_info.transport_id;
                                            that.addOption(transport_info);
                                        }
                                    }
                                    else{
                                        let value = "";
                                        Models.request_sender($http,"get","estimate_transports",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let transport_info of data.find_data){
                                                    $scope.root.document_save_transports.push(transport_info);
                                                    transport_info.label = transport_info.name;
                                                    transport_info.value = transport_info.transport_id;
                                                    that.addOption(transport_info);
                                                }
                                                // that.refreshOptions();
                                            }

                                        },["'"+value+"'"]);
                                    }
                                    
                                });
                            },
                            onType:function (value) {
                                let that = this;
                                if (!that.currentResults.total){
                                    Models.request_sender($http,"get","estimate_transports",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            for (let transport_info of data.find_data){
                                                $scope.root.document_save_transports.push(transport_info);
                                                transport_info.label = transport_info.name;
                                                transport_info.value = transport_info.transport_id;
                                                that.addOption(transport_info);
                                            }
                                            that.refreshOptions();
                                        }

                                    },["'"+value+"'"]);
                                }

                            },

                        });
                        /// for new user add
                        let options = {
                            type:"transport_cost_type",
                            class_name: ".cost-type-tag-chooser"
                        };
                        Models.tag_chooser($http,$scope,function (instance) {
                            let chemist_form = $(".new-user-form");
                            instance.on("change",function (value) {
                                if (value !== ""){
                                    chemist_form.find("[name='mobile']").focus();
                                }
                            });
                        },options);

                        return services;

                    };
                    // append first service to invoice form on init
                    append_service();
                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_service();
                        let new_service = service.find(".service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            let previous_service_item = Models.previous_service_item_elem(new_service);
                            if (previous_service_item){
                                Models.scroll_by_document_service(previous_service_item);
                            }
                            else{
                                Models.scroll_by_document_service(item_selectize);
                            }
                        }

                    });
                    $('.calculate-button').on('click', function (e) {
                        e.stopImmediatePropagation();
                        invoice_calculation.calculation(true);
                    });


                    $("#faster_switch").on("change",function (e) {
                        e.stopImmediatePropagation();
                        $("#form_document_services").empty();
                        let status = $(this).prop("checked");
                        if (status){
                            let row_number = $("[name='row_number']").val();
                            for (let i = 1; i <= row_number; i++){
                                append_service();
                            }

                            $(".calculate-button").removeClass("uk-hidden");
                        }
                        else{
                            append_service();
                            $(".calculate-button").addClass("uk-hidden");
                        }
                    });

                    $('#document_form_append_special_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_special_service();
                        let new_service = service.find(".special-service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-special-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            item_selectize.focus();
                        }

                    });


                    $('#document_form_append_transport_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        append_transport_service();

                    });

                }
                if ($scope.document_sub_type === "prescription"){
                    altair_documents.prescription_form_requirement($http,$scope);


                }

                else if ($scope.document_sub_type === "damage_out"){

                    // append services to invoice form
                    // append first service to invoice form on init
                    altair_documents.append_required_stock_service($http,$scope);

                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form


                    });
                }

                else if ($scope.doc_type === "service"){
                    let append_service = function() {

                        let $invoice_services = $document_form.find('#form_document_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;

                        let context = {
                            service_id:service_id,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        altair_md.inputs();
                        // invoice textarea autosize
                        altair_forms.textarea_autosize();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();

                        Models.custom_selectize("#form_document_services .document-service-name",{
                            // optgroupField:"category_name",
                            // searchField:["label","category_name"],
                            // optgroups: [
                            //
                            // ],
                            onInitialize:function () {
                                let that = this;
                                let advance_type = "in";
                                Models.get_document_save_receipt_items($http,$scope.root,function (data_list) {
                                    let groups = [];
                                    let list_of_data = Models.filter_in_array(data_list,{
                                        advance_type:advance_type
                                    },true);

                                    let new_list_of_data = [];
                                    for (let item of list_of_data){
                                        if (item.parent_name.toLowerCase() === 'service income' && item.grand_parent_name.toLowerCase() === 'income'){
                                            new_list_of_data.push(item);
                                        }
                                    }
                                    list_of_data = new_list_of_data;

                                    for (let item_info of list_of_data){
                                        let new_option = {
                                            label:item_info.name,
                                            value:item_info.id,
                                            category_name:item_info.parent_name,

                                        };
                                        that.addOption(new_option);

                                    }
                                });
                            },

                            onChange:function (value) {
                                let instance = this;
                                let category_name = "";
                                let service = $(instance.$input).closest(".service-item");
                                if (value !== ""){

                                    let options = Models.get_list_from_selectize(instance);
                                    if (options){
                                        let account_info = Models.filter_in_array(options,{value:value});
                                        if (account_info){
                                            category_name = account_info.category_name;
                                        }
                                    }
                                }
                                service.find("[name='category_name[]']").val(category_name);

                            }
                        });
                        return services;

                    };
                    append_service();
                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_service();
                        let new_service = service.find(".service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            // Models.scroll_by_document_service(item_selectize);
                            item_selectize.focus();
                        }

                    });
                }
                else if ($scope.doc_type === "receipt"){
                    let append_service = function() {

                        let $invoice_services = $document_form.find('#form_document_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
                        // $scope.$apply(function () {
                        //     $scope.invoice_service_id = service_id;
                        // });
                        let context = {
                            service_id:service_id,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        altair_md.inputs();
                        // invoice textarea autosize
                        altair_forms.textarea_autosize();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();

                        Models.custom_selectize("#form_document_services .document-service-name",{
                            optgroupField:"category_name",
                            searchField:["label","category_name"],
                            optgroups: [

                            ],
                            onInitialize:function () {
                                let that = this;
                                let advance_type = "in";
                                if ($scope.document_sub_type === "payment"){
                                    advance_type = "out";
                                }
                                else if ($scope.document_sub_type === "tax_payment"){
                                    advance_type = "out";
                                }

                                Models.get_document_save_receipt_items($http,$scope.root,function (data_list) {
                                    let groups = [];
                                    let list_of_data = Models.filter_in_array(data_list,{
                                        advance_type:advance_type
                                    },true);

                                    if ($scope.document_sub_type === "tax_payment"){
                                        let new_list_of_data = [];
                                        for (let item of list_of_data){
                                            if (item.parent_name.toLowerCase() === 'sales taxes' && item.grand_parent_name.toLowerCase() === 'liabilities'){
                                                new_list_of_data.push(item);
                                            }
                                        }
                                        list_of_data = new_list_of_data;
                                    }
                                    else{
                                        let new_list_of_data = [];
                                        for (let item of list_of_data){
                                            let possibility = 1;
                                            if (item.parent_name.toLowerCase() === 'sales taxes' && item.grand_parent_name.toLowerCase() === 'liabilities'){
                                                possibility = 0;
                                            }
                                            else if (item.parent_name.toLowerCase() === 'service income' && item.grand_parent_name.toLowerCase() === 'income'){
                                                possibility = 0;
                                            }
                                            if (possibility){
                                                new_list_of_data.push(item);
                                            }

                                        }
                                        list_of_data = new_list_of_data;
                                    }
                                    for (let item_info of list_of_data){
                                        let new_option = {
                                            label:item_info.name,
                                            value:item_info.id,
                                            category_name:item_info.parent_name,

                                        };
                                        that.addOption(new_option);
                                        groups.push(item_info.parent_name);

                                    }
                                    groups = Models.unique_array(groups);
                                    for (let group_name of groups){
                                        that.addOptionGroup(group_name,{
                                            value:group_name,
                                            label:group_name,
                                        });
                                    }
                                });
                            },

                            onChange:function (value) {
                                let instance = this;
                                let category_name = "";
                                let service = $(instance.$input).closest(".service-item");
                                if (value !== ""){

                                    let options = Models.get_list_from_selectize(instance);
                                    if (options){
                                        let account_info = Models.filter_in_array(options,{value:value});
                                        if (account_info){
                                            category_name = account_info.category_name;
                                        }
                                    }
                                }
                                service.find("[name='category_name[]']").val(category_name);

                            }
                        });
                        return services;

                    };
                    append_service();
                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_service();
                        let new_service = service.find(".service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            // Models.scroll_by_document_service(item_selectize);
                            item_selectize.focus();
                        }

                    });
                }
                else if ($scope.document_sub_type === "transfer_bill"){
                    let append_service = function() {

                        let $invoice_services = $document_form.find('#form_document_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
                        // $scope.$apply(function () {
                        //     $scope.invoice_service_id = service_id;
                        // });
                        let context = {
                            service_id:service_id,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        altair_md.inputs();
                        // invoice textarea autosize
                        altair_forms.textarea_autosize();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();
                        if ($scope.doc_type === 'invoice' || $scope.doc_type === 'bill' ){
                            // console.log($("#form_document_services .document-service-name"));
                            Models.custom_selectize("#form_document_services .document-service-unit",{
                                onChange:function (value) {
                                    /// item rate convert by unit
                                    let service_item = $(this.$input).closest(".service-item");
                                    let item_info = service_item.data();
                                    // console.log(item_info);
                                    let rate = service_item.find("[name='rate[]']").val();
                                    rate = Models.number_conversion(rate,"b2e");
                                    let unit_id = value;
                                    if (unit_id !== ""){
                                        let input_unit = Models.filter_in_array(item_info.units,{id:unit_id});
                                        let item_name = item_info.name;
                                        if (input_unit){
                                            rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                                        }
                                        else{
                                            Models.notify("Input unit info not found of "+item_name);
                                        }
                                    }
                                    service_item.find("[name='rate[]']").val(Models.number_conversion(rate,"e2b"));

                                }

                            });


                            Models.custom_selectize("#form_document_services .document-service-name",{
                                searchField: ['label','alternate_name','item_code','brand_name','group_name','bangla_item_name','category_name'],
                                defaultSearchField:['label','alternate_name','group_name','category_name'],
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_document_save_items($scope.root,function (data) {
                                        let items = data;
                                            items = Models.filter_in_array(items,{stock:"0"},true,true);

                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.item_id;
                                            that.addOption(item_info);
                                        }
                                        if (!items.length){
                                            let other_option = {
                                                data:{
                                                    document_type:$scope.doc_type,
                                                    document_type_option:$scope.document_sub_type,
                                                    user_id: ""
                                                }
                                            };
                                            Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;
                                                    items = Models.filter_in_array(items,{stock:"0"},true,true);

                                                    for (let item_info of items){
                                                        $scope.root.document_save_items.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.item_id;
                                                        that.addOption(item_info);
                                                    }
                                                }

                                            },["''"],other_option);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    let user_id = "";
                                    if (!that.currentResults.total){
                                        let other_option = {
                                            data:{
                                                document_type:$scope.doc_type,
                                                document_type_option:$scope.document_sub_type,
                                                user_id: user_id
                                            }
                                        };
                                        Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;
                                                items = Models.filter_in_array(items,{stock:"0"},true,true);

                                                for (let item_info of items){
                                                    $scope.root.document_save_items.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+value+"'"],other_option);
                                    }

                                },
                                onChange:function (value) {
                                    let instance = this;
                                    let list = Models.get_list_from_selectize(this);
                                    // filter this item info
                                    let item_info = Models.custom_filter(list,"item_id",value);
                                    let this_service = $(this.$input).closest(".service-item");
                                    let unit_element = this_service.find(".document-service-unit");
                                    let this_unit_selecter = unit_element.get(0).selectize;
                                    this_unit_selecter.clearOptions();
                                    if (item_info !== undefined){
                                        let units = item_info.units;
                                        if (units !== undefined){
                                            let i=0;
                                            for (let item of units){
                                                item.label = item.unit_name;
                                                item.value = item.id;
                                                this_unit_selecter.addOption(item);
                                                if (i===0){
                                                    this_unit_selecter.setValue(item.id,"silent");
                                                }
                                                i++;
                                            }

                                        }
                                    }

                                    // put basic info
                                    if (item_info === undefined){
                                        item_info = Models.demo_item();
                                    }
                                    let rate = item_info.average_rate;
                                    if (Models.bangla_switch()){
                                        rate = Models.number_conversion(rate);
                                    }
                                    this_service.find("[name='rate[]']").val(rate);
                                    this_service.data(item_info);
                                    Models.init_requirement();
                                    Models.selectize_height_reinitialized(instance);



                                },
                                render: {
                                    option: function(data, escape) {
                                        let model_number_string = "";
                                        if (data.model_number !== ""){
                                            model_number_string = " - ("+escape(data.model_number)+")";
                                        }
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        let model_number_string = "";
                                        if (data.model_number !== ""){
                                            model_number_string = " - ("+escape(data.model_number)+")";
                                        }
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                            '</div>';
                                    }
                                },
                            });
                        }
                        return services;

                    };
                    let append_transport_service = function() {

                        let $invoice_services = $document_form.find('#form_transport_services');
                        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-transport-number')) + 1;

                        let context = {
                            transport_service_id:service_id,
                        };
                        let $document_form_template_services = $('#document_form_transport_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);

                        // invoice md inputs
                        altair_md.inputs();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();
                        Models.custom_selectize("#form_transport_services .transport-selectize",{
                            onInitialize:function () {
                                let that = this;
                                Models.get_document_save_transports($scope.root,function (data) {
                                    let transports = data;
                                    if (transports.length){
                                        for (let transport_info of transports){
                                            transport_info.label = transport_info.name;
                                            transport_info.value = transport_info.transport_id;
                                            that.addOption(transport_info);
                                        }
                                    }
                                    else{
                                        let value = "";
                                        Models.request_sender($http,"get","estimate_transports",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let transport_info of data.find_data){
                                                    $scope.root.document_save_transports.push(transport_info);
                                                    transport_info.label = transport_info.name;
                                                    transport_info.value = transport_info.transport_id;
                                                    that.addOption(transport_info);
                                                }
                                                // that.refreshOptions();
                                            }

                                        },["'"+value+"'"]);
                                    }

                                });
                            },
                            onType:function (value) {
                                let that = this;
                                if (!that.currentResults.total){
                                    Models.request_sender($http,"get","estimate_transports",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            for (let transport_info of data.find_data){
                                                $scope.root.document_save_transports.push(transport_info);
                                                transport_info.label = transport_info.name;
                                                transport_info.value = transport_info.transport_id;
                                                that.addOption(transport_info);
                                            }
                                            that.refreshOptions();
                                        }

                                    },["'"+value+"'"]);
                                }

                            },

                        });

                        /// for new user add
                        let options = {
                            type:"transport_cost_type",
                            class_name: ".cost-type-tag-chooser"
                        };
                        Models.tag_chooser($http,$scope,function (instance) {
                            let chemist_form = $(".new-user-form");
                            instance.on("change",function (value) {
                                if (value !== ""){
                                    chemist_form.find("[name='mobile']").focus();
                                }
                            });
                        },options);

                        return services;

                    };
                    append_service();
                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_service();
                        let new_service = service.find(".service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            // Models.scroll_by_document_service(item_selectize);
                            item_selectize.focus();
                        }

                    });
                    $('#document_form_append_transport_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        append_transport_service();

                    });
                }
                else if ($scope.document_sub_type === "materials_and_finished_goods"){
                    let append_service = function(service_form = null) {
                        let item_type = "raw_materials";
                        if (service_form){
                            $(".finish-goods-heading").removeClass("uk-hidden");
                            item_type = "finished_goods";
                        }

                        let form_name = '#form_document_services';
                        if (service_form){
                            form_name = service_form;
                        }
                        let $invoice_services = $document_form.find(form_name);
                        let service_id = (!$invoice_services.children(".service-item").length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
                        // $scope.$apply(function () {
                        //     $scope.invoice_service_id = service_id;
                        // });
                        let context = {
                            service_id:service_id,
                            type:item_type,
                            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
                        };
                        let $document_form_template_services = $('#document_form_template_services');
                        let template = $document_form_template_services.html();
                        template = Handlebars.compile(template)(context);
                        let services = $invoice_services.append(template);
                        // invoice md inputs
                        altair_md.inputs();
                        // invoice textarea autosize
                        altair_forms.textarea_autosize();
                        // reinitialize uikit margin
                        altair_uikit.reinitialize_grid_margin();
                        Models.custom_selectize("#form_document_services .document-service-unit,#form_goods_services .document-service-unit",{
                            onChange:function (value) {
                                /// item rate convert by unit
                                let service_item = $(this.$input).closest(".service-item");
                                let item_info = service_item.data();
                                // console.log(item_info);
                                let rate = service_item.find("[name='rate[]']").val();
                                rate = Models.number_conversion(rate,"b2e");
                                let unit_id = value;
                                if (unit_id !== ""){
                                    let input_unit = Models.filter_in_array(item_info.units,{id:unit_id});
                                    let item_name = item_info.name;
                                    if (input_unit){
                                        rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                                    }
                                    else{
                                        Models.notify("Input unit info not found of "+item_name);
                                    }
                                }
                                service_item.find("[name='rate[]']").val(Models.number_conversion(rate,"e2b"));

                            }

                        });


                        Models.custom_selectize("#form_document_services .document-service-name,#form_goods_services .document-service-name",{
                            searchField: ['label','alternate_name','item_code','brand_name','group_name','bangla_item_name','category_name'],
                            defaultSearchField:['label','alternate_name','group_name','category_name'],
                            onInitialize:function () {
                                let that = this;
                                Models.get_document_save_items($scope.root,function (data) {
                                    let items = data;
                                    if (!service_form) {
                                        items = Models.filter_in_array(items, {stock: "0"}, true, true);
                                    }
                                    for (let item_info of items){
                                        item_info.label = item_info.name;
                                        item_info.value = item_info.item_id;
                                        that.addOption(item_info);
                                    }
                                    if (!items.length){
                                        let other_option = {
                                            data:{
                                                document_type:$scope.doc_type,
                                                document_type_option:$scope.document_sub_type,
                                                user_id: ""
                                            }
                                        };
                                        Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;
                                                if (!service_form) {
                                                    items = Models.filter_in_array(items, {stock: "0"}, true, true);
                                                }
                                                for (let item_info of items){
                                                    $scope.root.document_save_items.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                            }

                                        },["''"],other_option);
                                    }
                                });
                            },
                            onType:function (value) {
                                let that = this;
                                let user_id = "";
                                if (!that.currentResults.total){
                                    let other_option = {
                                        data:{
                                            document_type:$scope.doc_type,
                                            document_type_option:$scope.document_sub_type,
                                            user_id: user_id
                                        }
                                    };
                                    Models.request_sender($http,"get","estimate_branch_items",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            let items = data.find_data;
                                            if (!service_form) {
                                                items = Models.filter_in_array(items, {stock: "0"}, true, true);
                                            }
                                            for (let item_info of items){
                                                $scope.root.document_save_items.push(item_info);
                                                item_info.label = item_info.name;
                                                item_info.value = item_info.item_id;
                                                that.addOption(item_info);
                                            }
                                            that.refreshOptions();
                                        }

                                    },["'"+value+"'"],other_option);
                                }

                            },
                            onChange:function (value) {
                                let list = Models.get_list_from_selectize(this);
                                // filter this item info
                                let item_info = Models.custom_filter(list,"item_id",value);
                                let this_service = $(this.$input).closest(".service-item");
                                let unit_element = this_service.find(".document-service-unit");
                                let this_unit_selecter = unit_element.get(0).selectize;
                                this_unit_selecter.clearOptions();
                                if (item_info !== undefined){
                                    let units = item_info.units;
                                    if (units !== undefined){
                                        let i=0;
                                        for (let item of units){
                                            item.label = item.unit_name;
                                            item.value = item.id;
                                            this_unit_selecter.addOption(item);
                                            if (i===0){
                                                this_unit_selecter.setValue(item.id,"silent");
                                            }
                                            i++;
                                        }

                                    }
                                }

                                // put basic info
                                if (item_info === undefined){
                                    item_info = Models.demo_item();
                                }
                                let rate = item_info.average_rate;
                                if (Models.bangla_switch()){
                                    rate = Models.number_conversion(rate);
                                }
                                this_service.find("[name='rate[]']").val(rate);
                                this_service.data(item_info);
                                Models.init_requirement();

                            },
                            render: {
                                option: function(data, escape) {
                                    let model_number_string = "";
                                    if (data.model_number !== ""){
                                        model_number_string = " - ("+escape(data.model_number)+")";
                                    }
                                    return  '<div class="option">' +
                                        '' + escape(data.name) +
                                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                        '</div>';
                                },
                                item: function(data, escape) {
                                    let model_number_string = "";
                                    if (data.model_number !== ""){
                                        model_number_string = " - ("+escape(data.model_number)+")";
                                    }
                                    return '<div class="item">' +
                                        '' + escape(data.name) +
                                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                                        '</div>';
                                }
                            },

                        });
                        return services;

                    };

                    append_service();
                    $('#document_form_append_service_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        let service = append_service();
                        let new_service = service.find(".service-item:nth-last-of-type(1)");
                        let item_element = new_service.find(".document-service-name");
                        if (item_element.length){
                            /// item selectize
                            let item_selectize = item_element.get(0).selectize;
                            // Models.scroll_by_document_service(item_selectize);
                            item_selectize.focus();
                        }

                    });
                    $('#document_form_append_goods_btn').on('click', function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        // append service to invoice form
                        append_service("#form_goods_services");

                    });
                }


                // invoice due-date radio boxes
                altair_md.checkbox_radio();

            };

            // show invoice form on animation complete
            let show_form = function(call_back=function () {}) {
                $document_card.css({
                    'height': ''
                });
                $document_form.show();
                $document_preview.html('');
                $document_edit_form.html('');
                setTimeout(function() {
                    // reinitialize uikit margin
                    altair_uikit.reinitialize_grid_margin();
                    call_back();
                },560); //2 x animation duration
            };

            // show invoice form on fab click event
            $invoice_add_btn.on('click', function (e) {
                e.stopImmediatePropagation();
                e.preventDefault();
                altair_md.card_show_hide($document_card,insert_form,function () {
                    show_form(function () {
                        if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){

                            $("#invoice-form-content").on("scroll",function () {
                                let scrollTop=$(this).scrollTop();
                                if (scrollTop > 150){
                                    $(".document-fixed-total-amount").removeClass("uk-hidden");
                                }
                                else{
                                    $(".document-fixed-total-amount").addClass("uk-hidden");
                                }
                            });
                            Models.multiple_image_uploader().init();
                            $("[name='row_number']").focus().select();



                        }
                        else if($scope.document_sub_type === "gdn"){
                            // worker selector
                            Models.custom_selectize(".worker-selectize",{
                                onInitialize: function () {
                                    let that = this;
                                    Models.get_mpo_list($http, $scope.root, function (data) {
                                        for (let worker of data){
                                            let option = {
                                                label: worker.name,
                                                value: worker.user_id,
                                                member_id: worker.member_id
                                            };
                                            that.addOption(option);
                                        }
                                    })
                                },
                                onChange:function () {
                                    let invoices_instance = $(".invoice-chooser").get(0).selectize;
                                    invoices_instance.clearOptions();
                                    invoices_instance.refreshOptions();
                                    invoices_instance.clear();
                                }
                            });

                            Models.custom_selectize(".invoice-chooser",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    let value = "";
                                    let worker = $(".worker-selectize").val();
                                    if (worker !== ""){
                                        Models.request_sender($http,"get","estimate_gdn_invoices",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let invoice of data.find_data){
                                                    let invoice_obj = {
                                                        label:invoice.member_id,
                                                        value:invoice.document_row_id
                                                    };
                                                    that.addOption(invoice_obj);
                                                }

                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                onType:function (value) {
                                    let worker = $(".worker-selectize").val();
                                    if (worker !== ""){
                                        let that = this;
                                        if (!that.hasOptions){
                                            Models.request_sender($http,"get","estimate_gdn_invoices",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    for (let invoice of data.find_data){
                                                        let invoice_obj = {
                                                            label:invoice.member_id,
                                                            value:invoice.document_row_id
                                                        };
                                                        that.addOption(invoice_obj);
                                                    }
                                                    that.refreshOptions();
                                                }

                                            },["'"+value+"'","'"+worker+"'"]);
                                        }
                                    }
                                    else{
                                        if (!$(".uk-notify:visible").length){
                                            Models.notify("Select MPO first");
                                        }
                                    }
                                }
                            });

                        }
                        else if($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return" ){
                            Models.custom_selectize(".invoice-chooser",{

                                onInitialize:function () {
                                    // calculation for return
                                    Models.sale_return_calculate();

                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.hasOptions){
                                        Models.request_sender($http,"get","estimate_return_invoice_bills",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let invoice of data.find_data){
                                                    let invoice_obj = {
                                                        label:invoice.member_id,
                                                        value:invoice.document_row_id
                                                    };
                                                    that.addOption(invoice_obj);
                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+value+"'","'"+$scope.doc_type+"'"]);
                                    }
                                },
                                onChange:function (value) {
                                    // first empty document services
                                    $("#form_document_services").empty();
                                    if (value !== ""){
                                        Models.request_sender($http,"get","invoice_bill_items",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = [];
                                                for(let item of data.find_data){
                                                    if (Number(item.quantity) > Number(item.return_quantity)){
                                                        item.rate = item.line_total / item.quantity;
                                                        item.quantity = Number(item.quantity) - Number(item.return_quantity);

                                                        items.push(item);
                                                    }
                                                }
                                                let context = {
                                                    items: items
                                                };
                                                altair_documents.append_service(context);
                                                Models.custom_selectize(".document-return-service-unit");
                                            }
                                            else{
                                                Models.notify("Document data not found");
                                            }
                                        },["'"+value+"'",true]);
                                    }

                                }
                            });

                        }
                        else if($scope.document_sub_type === "distribution_bill"){
                            Models.custom_selectize(".bill-chooser",{

                                onInitialize:function () {
                                    // calculation for distribution quantity
                                    Models.distribution_validation();

                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.hasOptions){
                                        Models.request_sender($http,"get","estimate_distribution_bills",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let bill of data.find_data){
                                                    let bill_obj = {
                                                        label:bill.member_id,
                                                        value:bill.document_row_id
                                                    };
                                                    that.addOption(bill_obj);
                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+value+"'"]);
                                    }
                                },
                                onChange:function (value) {
                                    // first empty document services
                                    $("#form_document_services").empty();
                                    if (value !== ""){
                                        Models.request_sender($http,"get","distributional_invoice_bill_items",function (data) {
                                            let context = {
                                                distributional_items: []
                                            };
                                            if (data.find_data !== undefined){

                                                let items = data.find_data;
                                                let i = 0;
                                                for (let item of items){
                                                    let distributional_quantity = item.distributional_quantity;
                                                    items[i].distributional_quantity = Models.number_conversion(distributional_quantity);
                                                    i++;
                                                }
                                                context = {
                                                    distributional_items: items
                                                };
                                                $("#document_form").data(context);
                                                altair_documents.append_distribution_service($http,$scope.root);
                                                $("#document_form_append_service_btn").removeClass("uk-hidden");

                                            }
                                            else{
                                                Models.notify("Document data not found");
                                            }
                                        },["'"+value+"'"]);
                                    }
                                    else{
                                        $("#document_form_append_service_btn").addClass("uk-hidden");
                                    }

                                }
                            });
                            $('#document_form_append_service_btn').on('click', function (e) {
                                e.stopImmediatePropagation();
                                e.preventDefault();
                                // append service to invoice form
                                let service = altair_documents.append_distribution_service($http,$scope.root);

                            });

                        }
                        else if($scope.document_sub_type === "transfer_bill"){
                            Models.custom_selectize(".branch-chooser",{
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_branches($http,$scope.root,function (data) {
                                        let logged_branch_id = Models.logged_branch_id($scope.root);
                                        for (let branch of data){
                                            if (branch.branch_id !== logged_branch_id){
                                                that.addOption({
                                                    label: branch.name,
                                                    value:branch.branch_id,
                                                    address:branch.address,
                                                });
                                            }
                                        }
                                    });
                                    let transfer_calculator = Models.transfer_bill_calculation($scope);
                                    transfer_calculator.calculation();
                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    }
                                },

                            });
                            Models.custom_selectize(".from-branch-chooser",{
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_branches($http,$scope.root,function (data) {
                                        let logged_branch_id = Models.logged_branch_id($scope.root);
                                        for (let branch of data){
                                            if (branch.branch_id === logged_branch_id){
                                                that.addOption({
                                                    label: branch.name,
                                                    value:branch.branch_id,
                                                    address:branch.address,
                                                });
                                                that.setValue(branch.branch_id);
                                            }
                                        }
                                    });
                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    }
                                },

                            });
                            let $rootScope = $scope.root;
                            Models.custom_selectize(".sales-person-selectize",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_save_admins($rootScope,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.user_id;
                                            that.addOption(item_info);
                                        }
                                        if (!items.length){

                                            Models.request_sender($http,"get","estimate_admins",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;

                                                    for (let item_info of items){
                                                        $rootScope.save_admins.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.user_id;
                                                        that.addOption(item_info);
                                                    }

                                                }

                                            },["''"]);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();


                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    }
                                },
                                onChange:function () {
                                    Models.selectize_height_reinitialized(this);
                                }
                            });

                            Models.multiple_image_uploader().init();
                            $('#document_form_append_service_btn').on('click', function (e) {
                                e.stopImmediatePropagation();
                                e.preventDefault();
                                // append service to invoice form
                                let service = altair_documents.append_distribution_service($http,$scope.root);

                            });


                        }
                        else if($scope.document_sub_type === "damage_out"){
                            let transfer_calculator = Models.transfer_bill_calculation($scope);
                            transfer_calculator.calculation();
                            $("#invoice-form-content").on("scroll",function () {
                                let scrollTop=$(this).scrollTop();
                                if (scrollTop > 10){
                                    $(".document-fixed-total-amount").removeClass("uk-hidden");
                                }
                                else{
                                    $(".document-fixed-total-amount").addClass("uk-hidden");
                                }
                            });
                            Models.custom_selectize(".from-branch-chooser",{
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_branches($http,$scope.root,function (data) {
                                        let logged_branch_id = Models.logged_branch_id($scope.root);
                                        for (let branch of data){
                                            if (branch.branch_id === logged_branch_id){
                                                that.addOption({
                                                    label: branch.name,
                                                    value:branch.branch_id,
                                                    address:branch.address,
                                                });
                                                that.setValue(branch.branch_id);
                                            }
                                        }
                                    });
                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    }
                                },

                            });
                            Models.multiple_image_uploader().init();let $rootScope = $scope.root;
                            Models.custom_selectize(".sales-person-selectize",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_save_admins($rootScope,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.user_id;
                                            that.addOption(item_info);
                                        }
                                        if (!items.length){

                                            Models.request_sender($http,"get","estimate_admins",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;

                                                    for (let item_info of items){
                                                        $rootScope.save_admins.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.user_id;
                                                        that.addOption(item_info);
                                                    }

                                                }

                                            },["''"]);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();


                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    }
                                },
                                onChange:function () {
                                    Models.selectize_height_reinitialized(this);
                                }
                            })

                        }
                        else if($scope.document_sub_type === "sale_recognition" || $scope.document_sub_type === "stock_recognition" || $scope.document_sub_type === "stock_out_recognition"){
                            Models.multiple_image_uploader().init();
                            Models.custom_selectize(".branch-chooser",{
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_branches($http,$scope.root,function (data) {
                                        let logged_branch_id = Models.logged_branch_id($scope.root);
                                        for (let branch of data){
                                            if (branch.branch_id === logged_branch_id){
                                                that.addOption({
                                                    label: branch.name,
                                                    value:branch.branch_id,
                                                    address:branch.address,
                                                });
                                                that.setValue(branch.branch_id);
                                            }
                                        }
                                    });
                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.label) +
                                            '<span class="uk-display-block select-option-extra">' + escape(data.address) + '</span>' +
                                            '</div>';
                                    }
                                },

                            });
                            Models.custom_selectize(".sales-person-selectize",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    Models.get_save_admins($rootScope,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.user_id;
                                            that.addOption(item_info);
                                        }
                                        if (!items.length){

                                            Models.request_sender($http,"get","estimate_admins",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;

                                                    for (let item_info of items){
                                                        $rootScope.save_admins.push(item_info);
                                                        item_info.label = item_info.name;
                                                        item_info.value = item_info.user_id;
                                                        that.addOption(item_info);
                                                    }

                                                }

                                            },["''"]);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.item_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();


                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    }
                                },
                                onChange:function () {
                                    Models.selectize_height_reinitialized(this);
                                }
                            })

                        }



                        else if($scope.doc_type === "receipt"){
                            Models.dropify({});
                            Models.receipt_calculation($scope);
                            Models.custom_selectize(".user-selector",{
                                searchField: ['label','alternate_name','english_address','name','sales_person_name','area_name','member_id','bangla_company_name'],
                                defaultSearchField:['label','alternate_name'],
                                advanceSearchOption:true,
                                onInitialize:function () {
                                    let that = this;
                                    let user_type = "customer";
                                    if ($scope.document_sub_type === "payment"){
                                        user_type = "vendor";
                                    }
                                    else if ($scope.document_sub_type === "tax_payment"){
                                        user_type = "vendor";
                                    }


                                    Models.get_document_save_users($scope.root,function (data) {
                                        let users = data;
                                        /// filter by user type
                                        users = Models.filter_in_array(users,{user_type:user_type},true);

                                        for (let user_info of users){
                                            user_info.label = user_info.name;
                                            user_info.value = user_info.user_id;
                                            that.addOption(user_info);
                                        }
                                        if (!users.length){
                                            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    for (let user_info of data.find_data){
                                                        $scope.root.document_save_users.push(user_info);
                                                        user_info.label = user_info.name;
                                                        user_info.value = user_info.user_id;
                                                        that.addOption(user_info);
                                                    }
                                                    that.refreshOptions();
                                                }

                                            },["'"+user_type+"'","''"]);
                                        }
                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        let user_type = "customer";
                                        if ($scope.document_sub_type === "payment"){
                                            user_type = "vendor";
                                        }
                                        Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let user_info of data.find_data){
                                                    $scope.root.document_save_users.push(user_info);
                                                    user_info.label = user_info.name;
                                                    user_info.value = user_info.user_id;
                                                    that.addOption(user_info);
                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+user_type+"'","'"+value+"'"]);
                                    }

                                },
                                onChange:function (value) {
                                    let list = Models.get_list_from_selectize(this);
                                    let user_info = Models.custom_filter(list,"user_id",value);
                                    if (user_info !== undefined){
                                        let template = $(".user-template").html();
                                        let compile = Handlebars.compile(template)(user_info);
                                        $(".user-info").html(compile);
                                        if (value === ""){
                                            $(".user-info").html("");
                                        }
                                        else{
                                            /// item selectize

                                            if ($(".document-service-name").length){
                                                let item_selectize = $(".document-service-name").get(0).selectize;
                                                Models.scroll_by_document_service(item_selectize);
                                                // console.log(item_selectize);
                                                item_selectize.focus();
                                            }

                                        }
                                    }

                                    if (value === ""){
                                        $(".user-info").html("");
                                    }

                                }
                            });

                        }
                        else if ($scope.doc_type === "service"){

                            // user selector
                            let selectize_create = false;
                            // if (!Models.is_main_domain($scope.root)){
                            if(true){
                                selectize_create = function(input) {
                                    return {
                                        value: input,
                                        label: input,
                                    }
                                }
                            }
                            Models.custom_selectize(".user-selector",{
                                searchField: ['label','alternate_name','english_address','name','sales_person_name','area_name','member_id','bangla_company_name'],
                                defaultSearchField:['label','alternate_name'],
                                advanceSearchOption:true,
                                create: selectize_create,
                                onInitialize:function () {
                                    let that = this;
                                    let user_type = "customer";
                                    Models.get_document_save_users($scope.root,function (data) {
                                        let users = data;
                                        /// filter by user type
                                        users = Models.filter_in_array(users,{user_type:user_type},true);

                                        for (let user_info of users){
                                            user_info.label = user_info.name;
                                            user_info.value = user_info.user_id;
                                            that.addOption(user_info);
                                        }
                                        if (!users.length){
                                            let user_type = "customer";

                                            Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    for (let user_info of data.find_data){
                                                        $scope.root.document_save_users.push(user_info);
                                                        user_info.label = user_info.name;
                                                        user_info.value = user_info.user_id;
                                                        that.addOption(user_info);
                                                    }
                                                }

                                            },["'"+user_type+"'","''"]);
                                        }
                                    });


                                    /// for new user add
                                    let options = {
                                        type:"customer_vendor_area",
                                    };
                                    Models.tag_chooser($http,$scope,function (instance) {
                                        let chemist_form = $(".new-user-form");
                                        instance.on("change",function (value) {
                                            if (value !== ""){
                                                chemist_form.find("[name='mobile']").focus();
                                            }
                                        });
                                    },options);

                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        let user_type = "customer";

                                        Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                for (let user_info of data.find_data){
                                                    $scope.root.document_save_users.push(user_info);
                                                    user_info.label = user_info.name;
                                                    user_info.value = user_info.user_id;
                                                    that.addOption(user_info);
                                                }
                                                that.refreshOptions();
                                            }

                                        },["'"+user_type+"'","'"+value+"'"]);
                                    }

                                },
                                onChange:function (value) {
                                    let list = Models.get_list_from_selectize(this);
                                    let user_info = Models.custom_filter(list,"user_id",value);
                                    if (user_info !== undefined){
                                        let template = $(".user-template").html();
                                        let compile = Handlebars.compile(template)(user_info);
                                        $(".user-info").html(compile);
                                        if (value === ""){
                                            $(".user-info").html("");
                                        }
                                        else{
                                            /// item selectize

                                            if ($(".document-service-name").length){
                                                let item_selectize = $(".document-service-name").get(0).selectize;
                                                Models.scroll_by_document_service(item_selectize);
                                                // console.log(item_selectize);
                                                item_selectize.focus();
                                            }

                                        }
                                    }
                                    else{
                                        if (value !== ""){
                                            let user_form = $(".new-user-form");
                                            user_form.removeClass("uk-hidden");
                                            let name_field = user_form.find("[name='name']");
                                            name_field.val(value);
                                            Models.scroll_by_document_service(user_form);
                                            altair_uikit.reinitialize_grid_margin();
                                            Models.update_inputs();
                                            name_field.focus();
                                            $(".user-info").html("");
                                        }

                                    }
                                    if (value === ""){
                                        $(".user-info").html("");
                                    }

                                }
                            });
                            Models.dropify({});
                            Models.receipt_calculation($scope);
                        }


                        /// note and other helper for by key press
                        //note
                        Models.document_helper_suggester("note","#document_form [name='note']",$scope,$http);
                        //
                        //remarks
                        Models.document_helper_suggester("remarks","#document_form [name='remarks']",$scope,$http);
                    });
                },undefined);

                if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill"){
                    /// invoice/bill calculation
                    invoice_calculation = Models.invoice_bill_calculation($scope);
                }
                $("[data-button-name='save_and_new']").addClass("uk-hidden");
                Models.init_requirement();

            });

        }
    },
    append_required_stock_service: function($http,$scope,edit=false) {
        $rootScope = $scope.root;
        let $invoice_services = $document_form.find('#form_document_services');
        if (edit){
            $invoice_services = $document_edit_form.find('#form_document_services');
        }
        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
        // $scope.$apply(function () {
        //     $scope.invoice_service_id = service_id;
        // });
        let context = {
            software_info:Models.software_info($scope.root),
            service_id:service_id,
            invoice_flat_rate:Models.permission_of_part("invoice_flat_rate",$scope.root),
        };
        let $document_form_template_services = $('#document_form_template_services');
        let template = $document_form_template_services.html();
        template = Handlebars.compile(template)(context);

        let services = $invoice_services.append(template);
        // invoice md inputs
        altair_md.inputs();
        // invoice textarea autosize
        altair_forms.textarea_autosize();
        // reinitialize uikit margin
        altair_uikit.reinitialize_grid_margin();
        // console.log($("#form_document_services .document-service-name"));
        Models.custom_selectize("#form_document_services .document-service-unit",{
            onChange:function (value) {
                /// item rate convert by unit
                let service_item = $(this.$input).closest(".service-item");
                let item_info = service_item.data();
                let rate = service_item.find("[name='rate[]']").val();
                rate = Models.number_conversion(rate,"b2e");
                let unit_id = value;
                if (unit_id !== ""){
                    let input_unit = Models.filter_in_array(item_info.units,{id:unit_id});
                    let item_name = item_info.name;
                    if (input_unit){
                        rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                    }
                    else{
                        Models.notify("Input unit info not found of "+item_name);
                    }
                }
                service_item.find("[name='rate[]']").val(Models.number_conversion(rate,"e2b"));
                if (unit_id !== ""){
                    invoice_calculation.calculation();
                }


            }
        });


        Models.custom_selectize("#form_document_services .document-service-name",{
            searchField: ['label','alternate_name','item_code','brand_name','group_name','bangla_item_name','category_name'],
            defaultSearchField:['label','alternate_name','group_name','category_name'],
            onInitialize:function () {
                let that = this;
                Models.get_document_save_items($scope.root,function (data) {
                    let items = data;
                    items = Models.filter_in_array(items,{stock:"0"},true,true);

                    for (let item_info of items){
                        item_info.label = item_info.name;
                        item_info.value = item_info.item_id;
                        that.addOption(item_info);
                    }
                    if (!items.length){
                        let user_id = "";
                        let other_option = {
                            data:{
                                document_type:$scope.doc_type,
                                document_type_option:$scope.document_sub_type,
                                user_id: user_id
                            }
                        };
                        Models.request_sender($http,"get","estimate_branch_items",function (data) {
                            // console.log(data);
                            if (data.find_data !== undefined){
                                let items = data.find_data;
                                items = Models.filter_in_array(items,{stock:"0"},true,true);

                                for (let item_info of items){
                                    $scope.root.document_save_items.push(item_info);
                                    item_info.label = item_info.name;
                                    item_info.value = item_info.item_id;
                                    that.addOption(item_info);
                                }
                                // that.refreshOptions();
                                if (Models.connection){
                                    let user_wise_data = data.user_wise_data;
                                    if (user_wise_data.length){
                                        Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                            // Models.get_document_save_users($scope.root,function (users) {
                                            //     // console.log(users);
                                            // })
                                        });

                                    }
                                }

                            }

                        },["''"],other_option);
                    }
                });
            },
            onType:function (value) {
                let that = this;
                let user_id = "";
                if (!that.currentResults.total){
                    let other_option = {
                        data:{
                            document_type:$scope.doc_type,
                            document_type_option:$scope.document_sub_type,
                            user_id: user_id
                        }
                    };
                    Models.request_sender($http,"get","estimate_branch_items",function (data) {
                        // console.log(data);
                        if (data.find_data !== undefined){
                            let items = data.find_data;
                            items = Models.filter_in_array(items,{stock:"0"},true,true);

                            for (let item_info of items){
                                $scope.root.document_save_items.push(item_info);
                                item_info.label = item_info.name;
                                item_info.value = item_info.item_id;
                                that.addOption(item_info);
                            }
                            that.refreshOptions();
                            if (Models.connection){
                                let user_wise_data = data.user_wise_data;
                                if (user_wise_data.length){
                                    Models.update_user_wise_data($scope.root,user_id,user_wise_data,function () {
                                        // Models.get_document_save_users($scope.root,function (users) {
                                        //     // console.log(users);
                                        // })
                                    });

                                }
                            }

                        }

                    },["'"+value+"'"],other_option);
                }

            },
            onChange:function (value) {
                let instance = this;
                let list = Models.get_list_from_selectize(this);
                // filter this item info
                let item_info = Models.custom_filter(list,"item_id",value);
                let this_service = $(this.$input).closest(".service-item");
                let unit_element = this_service.find(".document-service-unit");
                let this_unit_selecter = unit_element.get(0).selectize;
                this_unit_selecter.clearOptions();
                if (item_info !== undefined){
                    let units = item_info.units;
                    if (units !== undefined){
                        let i=0;
                        for (let item of units){
                            item.label = item.unit_name;
                            item.value = item.id;
                            this_unit_selecter.addOption(item);
                            if (i===0){
                                this_unit_selecter.setValue(item.id,"silent");
                            }
                            i++;
                        }

                    }
                }

                // put basic info
                if (item_info === undefined){
                    item_info = Models.demo_item();
                }
                $scope.http = $http;
                Models.put_data_in_service($scope,item_info,this_service,function () {
                    setTimeout(function () {
                        if (value !== ""){
                            this_service.find("[name='quantity[]']").focus();
                        }

                    },50);



                });
                Models.selectize_height_reinitialized(instance);


            },
            render: {
                option: function(data, escape) {
                    let model_number_string = "";
                    if (data.model_number !== ""){
                        model_number_string = " - ("+escape(data.model_number)+")";
                    }
                    return  '<div class="option">' +
                        '' + escape(data.name) +
                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                        '</div>';
                },
                item: function(data, escape) {
                    let model_number_string = "";
                    if (data.model_number !== ""){
                        model_number_string = " - ("+escape(data.model_number)+")";
                    }
                    return '<div class="item">' +
                        '' + escape(data.name) +
                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                        '</div>';
                }
            },
        });

        return services;

    },
    edit: function($http,$scope) {
        $rootScope = $scope.root;
        let invoice_calculation = null;
        let insert_form = function(document_data) {
            // console.log(document_data);

            if ($scope.document_sub_type === "delivery_challan") {
                /// line total customize
                let j = 0;
                if (document_data.items !== undefined && document_data.items.length) {
                    for (let item of document_data.items) {
                        document_data.items[j].line_total = item.rate * item.adjustable_quantity;
                        j++;
                    }
                }
            }

            document_data.total_transport_cost = Number(document_data.total_transport_cost);
            document_data.total_labor_cost = Number(document_data.total_labor_cost);
            let $document_form_template = $('#document_edit_form_template'),
                card_height = $document_card.height(),
                content_height = $document_card.find('.md-card-content').innerHeight(),
                document_form_template_content = $document_form_template.html();
            let context = document_data;


            document_form_template_content = Handlebars.compile(document_form_template_content)(context);
            // set height for card-single
            $document_card.height(card_height);

            $document_edit_form
                .hide()
                // add form to card
                .html(document_form_template_content)
                // set height for card content
                .find('.md-card-content').innerHeight(content_height);
            if ($scope.document_sub_type === "delivery_challan"){
                // append services to invoice form
                // append first service to change form on init
                altair_documents.append_required_stock_service($http,$scope,true);

                $('#document_form_append_service_btn').on('click', function (e) {
                    e.stopImmediatePropagation();
                    e.preventDefault();
                    // append service to invoice form
                    let service = altair_documents.append_required_stock_service($http,$scope,true);
                    let new_service = service.find(".service-item:nth-last-of-type(1)");
                    let item_element = new_service.find(".document-service-name");
                    if (item_element.length){
                        /// item selectize
                        let item_selectize = item_element.get(0).selectize;
                        Models.scroll_by_document_service(item_selectize);
                        item_selectize.focus();
                    }

                });
            }

            // invoice due-date radio boxes
            altair_md.checkbox_radio();
            $document_edit_form.data(document_data);


        };
        let insert_return_form = function(document_data) {
            /// line total customize
            let j = 0;
            if (document_data.items !== undefined && document_data.items.length){
                for(let item of document_data.items){
                    document_data.items[j].line_total = item.rate * item.adjustable_quantity;
                    j++;
                }
            }

            document_data.total_transport_cost = Number(document_data.total_transport_cost);
            document_data.total_labor_cost = Number(document_data.total_labor_cost);
            let $document_form_template = $('#document_return_form_template'),
                card_height = $document_card.height(),
                content_height = $document_card.find('.md-card-content').innerHeight(),
                document_form_template_content = $document_form_template.html();
            let context = document_data;


            document_form_template_content = Handlebars.compile(document_form_template_content)(context);
            // set height for card-single
            $document_card.height(card_height);

            $document_edit_form
                .hide()
                // add form to card
                .html(document_form_template_content)
                // set height for card content
                .find('.md-card-content').innerHeight(content_height);

            // invoice due-date radio boxes
            altair_md.checkbox_radio();
            $document_edit_form.data(document_data);

        };


        // show invoice form on animation complete
        let show_form = function(call_back=function () {}) {
            $document_card.css({
                'height': ''
            });
            $document_edit_form.show();
            $document_preview.html('');
            $document_form.html('');


            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
                call_back();
            },560); //2 x animation duration


        };

        // show invoice form on fab click event
        $("#page_content").on('click',".document-edit", function (e) {
            e.preventDefault();
            let document_id = $(this).attr('data-id');
            Models.get_document($http,$scope,document_id,function (document_data) {
                document_data.document_sub_type = $scope.document_sub_type;
                if ($scope.document_sub_type === "delivery_challan"){
                    document_data.coordinators = [];
                }
                altair_md.card_show_hide($document_card, insert_form, function () {
                    show_form(function () {
                        if ($scope.document_sub_type !== "transferred_bill"){
                            Models.multiple_image_uploader().init();
                            let $rootScope = $scope.root;
                            Models.custom_selectize(".sales-person-selectize",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    let coordinator_ids = [];

                                    for (let item of document_data.coordinators){
                                        coordinator_ids.push(item.coordinator);
                                    }
                                    function set_selected_user(){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.user_id;
                                                    that.addOption(item_info);
                                                }
                                                for (let item of document_data.coordinators){
                                                    that.addItem(item.coordinator);
                                                }

                                            }

                                        },["''","'"+coordinator_ids+"'"]);
                                    }

                                    Models.get_save_admins($rootScope,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.user_id;
                                            that.addOption(item_info);
                                        }
                                        set_selected_user();

                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.user_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();


                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    }
                                },
                                onChange:function () {
                                    Models.selectize_height_reinitialized(this);
                                }
                            });

                        }
                        //// dont joint above condition
                        if ($scope.document_sub_type === 'delivery_challan'){
                            let change_calculator = Models.change_calculation($scope);
                            $(".decision-row [type='checkbox']").on("ifChanged",function () {
                                let total_status = 0;
                                $(".decision-row [type='checkbox']").each(function () {
                                    let status = $(this).prop("checked");
                                    if (status){
                                        total_status++;
                                    }
                                });
                                if (total_status){
                                    $(".change-content").removeClass("uk-hidden");
                                }
                                else{
                                    $(".change-content").addClass("uk-hidden");
                                }
                                change_calculator.calculation();

                            });
                            $("#invoice-form-content").on("scroll",function () {
                                let scrollTop=$(this).scrollTop();
                                if (scrollTop > 1){
                                    $(".document-fixed-total-amount").removeClass("uk-hidden");
                                }
                                else{
                                    $(".document-fixed-total-amount").addClass("uk-hidden");
                                }
                            });

                            change_calculator.calculation();
                        }
                        else if($scope.document_sub_type === "prescription"){
                            altair_documents.prescription_form_requirement($http,$scope,true);
                        }
                        Models.init_requirement();
                        //note
                        Models.document_helper_suggester("note","#document_edit_form [name='note']",$scope,$http);


                    });
                }, document_data);

                $("[data-button-name='save_and_new']").addClass("uk-hidden");
            });



        });
        // show return form on fab click event
        $("#page_content").on('click',".document-return", function (e) {
            e.preventDefault();
            let document_id = $(this).attr('data-id');
            Models.get_document($http,$scope,document_id,function (document_data) {

                if ($scope.document_sub_type === "delivery_challan"){
                    document_data.coordinators = [];
                }
                altair_md.card_show_hide($document_card, insert_return_form, function () {
                    show_form(function () {
                        if ($scope.document_sub_type !== "transferred_bill"){
                            Models.multiple_image_uploader().init();
                            let $rootScope = $scope.root;
                            Models.custom_selectize(".sales-person-selectize",{
                                plugins: {
                                    'remove_button': {
                                        label: ''
                                    }
                                },
                                onInitialize:function () {
                                    let that = this;
                                    let coordinator_ids = [];

                                    for (let item of document_data.coordinators){
                                        coordinator_ids.push(item.coordinator);
                                    }
                                    function set_selected_user(){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.user_id;
                                                    that.addOption(item_info);
                                                }
                                                for (let item of document_data.coordinators){
                                                    that.addItem(item.coordinator);
                                                }

                                            }

                                        },["''","'"+coordinator_ids+"'"]);
                                    }

                                    Models.get_save_admins($rootScope,function (data) {
                                        let items = data;
                                        for (let item_info of items){
                                            item_info.label = item_info.name;
                                            item_info.value = item_info.user_id;
                                            that.addOption(item_info);
                                        }
                                        set_selected_user();

                                    });
                                },
                                onType:function (value) {
                                    let that = this;
                                    if (!that.currentResults.total){
                                        Models.request_sender($http,"get","estimate_admins",function (data) {
                                            // console.log(data);
                                            if (data.find_data !== undefined){
                                                let items = data.find_data;

                                                for (let item_info of items){
                                                    $rootScope.save_admins.push(item_info);
                                                    item_info.label = item_info.name;
                                                    item_info.value = item_info.user_id;
                                                    that.addOption(item_info);
                                                }
                                                that.refreshOptions();


                                            }

                                        },["'"+value+"'"]);
                                    }

                                },
                                render: {
                                    option: function(data, escape) {
                                        return  '<div class="option">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    },
                                    item: function(data, escape) {
                                        return '<div class="item">' +
                                            '' + escape(data.name) +
                                            '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                            '</div>';
                                    }
                                },
                                onChange:function () {
                                    Models.selectize_height_reinitialized(this);
                                }
                            });

                        }
                        if ($scope.document_sub_type === 'delivery_challan'){
                            let return_calculator = Models.return_calculation($scope);
                            $(".decision-row [type='checkbox']").on("ifChanged",function () {
                                let total_status = 0;
                                $(".decision-row [type='checkbox']").each(function () {
                                    let status = $(this).prop("checked");
                                    if (status){
                                        total_status++;
                                    }
                                });
                                if (total_status){
                                    $(".change-content").removeClass("uk-hidden");
                                }
                                else{
                                    $(".change-content").addClass("uk-hidden");
                                }
                                return_calculator.calculation();

                            });
                            $("#invoice-form-content").on("scroll",function () {
                                let scrollTop=$(this).scrollTop();
                                if (scrollTop > 1){
                                    $(".document-fixed-total-amount").removeClass("uk-hidden");
                                }
                                else{
                                    $(".document-fixed-total-amount").addClass("uk-hidden");
                                }
                            });

                            return_calculator.calculation();
                        }

                        Models.init_requirement();
                        //note
                        Models.document_helper_suggester("note","#document_edit_form [name='note']",$scope,$http);


                    });
                }, document_data);
                $("[data-button-name='save_and_new']").addClass("uk-hidden");
            });

        });

    },
    cancel: function($http,$scope) {
        $rootScope = $scope.root;
        let invoice_calculation = null;
        let insert_form = function(document_data) {
            // console.log(document_data);
            let $document_form_template = $('#document_undelivered_cancel_form_template'),
                card_height = $document_card.height(),
                content_height = $document_card.find('.md-card-content').innerHeight(),
                document_form_template_content = $document_form_template.html();
            let context = document_data;


            document_form_template_content = Handlebars.compile(document_form_template_content)(context);
            // set height for card-single
            $document_card.height(card_height);

            $document_edit_form
                .hide()
                // add form to card
                .html(document_form_template_content)
                // set height for card content
                .find('.md-card-content').innerHeight(content_height);

            // invoice due-date radio boxes
            altair_md.checkbox_radio();
            $document_edit_form.data(document_data);


        };

        // show invoice form on animation complete
        let show_form = function(call_back=function () {}) {
            $document_card.css({
                'height': ''
            });
            $document_edit_form.show();
            $document_preview.html('');
            $document_form.html('');


            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
                call_back();
            },560); //2 x animation duration


        };

        // show invoice form on fab click event
        $("#page_content").on('click',".document-undelivered-cancel", function (e) {
            e.preventDefault();
            let document_id = $(this).attr('data-id');
            Models.get_document($http,$scope,document_id,function (document_data) {
                /// line total customize
                let j = 0;
                if (document_data.items !== undefined && document_data.items.length){
                    for(let item of document_data.items){
                        document_data.items[j].line_total = item.rate * item.undelivered_quantity;
                        j++;
                    }
                }
                altair_md.card_show_hide($document_card, insert_form, function () {
                    show_form(function () {


                        if ($scope.document_sub_type === 'cash_sale'){
                            let calculator = Models.return_calculation($scope);
                            $(".decision-row [type='checkbox']").on("ifChanged",function () {
                                let total_status = 0;
                                $(".decision-row [type='checkbox']").each(function () {
                                    let status = $(this).prop("checked");
                                    if (status){
                                        total_status++;
                                    }
                                });
                                if (total_status){
                                    $(".change-content").removeClass("uk-hidden");
                                }
                                else{
                                    $(".change-content").addClass("uk-hidden");
                                }
                                calculator.calculation();

                            });
                            $("#invoice-form-content").on("scroll",function () {
                                let scrollTop=$(this).scrollTop();
                                if (scrollTop > 1){
                                    $(".document-fixed-total-amount").removeClass("uk-hidden");
                                }
                                else{
                                    $(".document-fixed-total-amount").addClass("uk-hidden");
                                }
                            });

                            calculator.calculation();
                        }

                        Models.init_requirement();
                        Models.multiple_image_uploader().init();
                        //note
                        Models.document_helper_suggester("note","#document_edit_form [name='note']",$scope,$http);


                    });
                }, document_data);

                $("[data-button-name='save_and_new']").addClass("uk-hidden");
            },{remove_bonus_item:true},"undelivered_cash_sale");



        });

    },

    append_service: function(context) {
        let $invoice_services = $document_form.find('#form_document_services');
        let $document_form_template_services = $('#document_form_template_services');
        let template = $document_form_template_services.html();
        template = Handlebars.compile(template)(context);
        let services = $invoice_services.append(template);
        // invoice md inputs
        altair_md.inputs();
        // invoice textarea autosize
        altair_forms.textarea_autosize();
        // reinitialize uikit margin
        altair_uikit.reinitialize_grid_margin();
    },
    append_distribution_service: function($http,$rootScope) {
        let $invoice_services = $document_form.find('#form_document_services');
        let service_id = (!$invoice_services.children().length) ? 1 : parseInt($invoice_services.children('.uk-grid:last').attr('data-service-number')) + 1;
        // $scope.$apply(function () {
        //     $scope.invoice_service_id = service_id;
        // });
        let data = $("#document_form").data();

        let context = {
            service_id:service_id,
            items:data.distributional_items
        };
        let $document_form_template_services = $('#document_form_template_services');
        let template = $document_form_template_services.html();
        template = Handlebars.compile(template)(context);
        let services = $invoice_services.append(template);
        // invoice md inputs
        altair_md.inputs();
        // invoice textarea autosize
        altair_forms.textarea_autosize();
        // reinitialize uikit margin
        altair_uikit.reinitialize_grid_margin();
        Models.custom_selectize(".document-distribution-service-unit");
        Models.distribution_branch_manager($http,$rootScope);
        return services;

    },
    open_document: function($http,$scope,document_id=false) {
        $rootScope = $scope.root;
        if ($scope.public_view && document_id){
            if (document_id != 0){
                let before_public_view_item = $(".md-list li.public-view");
                if (before_public_view_item.length){
                    before_public_view_item.remove();
                }
                let new_list_item = "<li><a href='#' class='md-list-content' data-document-id='"+document_id+"'>View document</a> </li>";
                $(".md-list").append(new_list_item);
            }

        }
        let show_document = function(element) {
            let $this = element;
            let invoice_id =$this.attr('data-document-id');
            let extra_data = {};
            if ($scope.customer_payments){
                extra_data.customer_payments = true;
            }
            if ($scope.from_main_db){
                extra_data.from_main_db = true;
            }

            Models.get_document($http,$scope,invoice_id,function (data) {
                let software_info = Models.software_info($scope.root);
                if (software_info){
                    data.software_info = software_info;
                }
                data.mail_sender = 0;
                // if ($scope.public_view){
                //     data.mail_sender = 0;
                // }
                // else if($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "one_time_service"){
                //     data.mail_sender = 1;
                // }


                data.logged_user_type = Models.logged_user_type($scope.root);
                data.edit = Models.permission_of_part($scope.document_sub_type+"_edit",$scope.root);
                data.delete = Models.permission_of_part($scope.document_sub_type+"_delete",$scope.root);
                data.undelivered_cancel = Models.permission_of_part($scope.document_sub_type+"_undelivered_cancel",$scope.root);
                // data.check = Models.permission_of_part($scope.document_sub_type+"_check",$scope.root);
                // data.change = Models.permission_of_part($scope.document_sub_type+"_change",$scope.root);
                data.return = Models.permission_of_part($scope.document_sub_type+"_return",$scope.root);

                if ($scope.document_sub_type === "distributed_bill"|| $scope.document_sub_type === "transferred_bill" ||
                    $scope.document_sub_type === "distribution_bill" || $scope.document_sub_type === "transfer_bill" || $scope.document_sub_type === "materials_and_finished_goods")
                {
                    data.delete = 0;
                }



                data.currency = $scope.root.currency;

                // is the document corner dropdown menu is visible
                let total_drop_down_list = 0;
                if (data.delete){
                    total_drop_down_list++;
                }
                if (data.edit){
                    total_drop_down_list++;
                }
                if (data.check){
                    total_drop_down_list++;
                }
                if (data.change){
                    total_drop_down_list++;
                }
                if (data.return){
                    total_drop_down_list++;
                }


                // if document sub type cash sale
                if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill" ||
                    $scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"  ||
                    $scope.document_sub_type === "distributed_bill"|| $scope.document_sub_type === "transferred_bill" ||
                    $scope.document_sub_type === "collection" || $scope.document_sub_type === "payment" ||
                    $scope.document_sub_type === "one_time_service" || $scope.document_sub_type === "sms_recharge"  ||
                    $scope.document_sub_type === "tax_payment" ){
                    data.authorized = Number(data.authorized);

                    let net_payable_amount = data.net_payable_amount;
                    let total_paid_amount = data.total_paid_amount;

                    let payment_amount = 0;
                    if ($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return"){
                        let en_paid_amount_of_root = Models.number_conversion(data.paid_amount_of_root,"b2e");
                        let en_total_policy_reduce = Models.number_conversion(data.total_policy_reduce,"b2e");
                        let total_amount = en_paid_amount_of_root + en_total_policy_reduce;

                        payment_amount = total_amount - Number(total_paid_amount);
                    }

                    else if($scope.document_sub_type === "distributed_bill" || $scope.document_sub_type === "transferred_bill" || $scope.doc_type === "receipt" || $scope.doc_type === "service" || $scope.doc_type === "sms"){
                        payment_amount = Models.number_conversion(net_payable_amount,"b2e") - Number(total_paid_amount) ;

                    }

                    else{

                        let en_total_return_amount = Models.number_conversion(data.total_return_amount,"b2e");
                        data.en_total_return_amount = en_total_return_amount;
                        payment_amount = Models.number_conversion(net_payable_amount,"b2e") - (Number(total_paid_amount) + en_total_return_amount);
                    }
                    data.payment_amount = payment_amount;
                    data.due = Models.number_conversion(payment_amount);

                }
                else if ($scope.document_sub_type === "cash_memo" || $scope.document_sub_type === "bill_memo"  ||
                    $scope.document_sub_type === "return_cash_memo"  || $scope.document_sub_type === "return_bill_memo" ||
                    $scope.document_sub_type === "distributed_bill_memo" || $scope.document_sub_type === "transferred_bill_memo" ||
                    $scope.document_sub_type === "receipt_memo" || $scope.document_sub_type === "service_memo"  || $scope.document_sub_type === "sms_memo" ){

                    let software_info = $scope.root.basic_info.software_info;
                    if (software_info !== undefined){
                        let logo = software_info.logo;
                        data.logo = logo;
                    }
                    if (data.payment_mode === "auto_payment"){
                        data.method_type = "Auto payment";
                    }
                    else{
                        data.method_type = Models.readable_text(data.bank_type);
                    }

                    data.bank_check_date = moment(data.check_date).format("DD.MM.YYYY");
                    data.amount_as_words = Models.readable_text(data.amount_as_words);

                }
                let document_payment = 1;
                let document_authorize = 0;
                let authorization_switches = Models.software_setting_by_key("document_authorization",$scope.root);
                let this_document_authorization = authorization_switches[$scope.document_sub_type];
                if(this_document_authorization !== undefined && this_document_authorization === 1){
                    if (!data.authorized){
                        document_payment = 0;
                        document_authorize = 1;
                    }
                    else{
                        document_payment = 1;
                    }
                }

                if (document_authorize){
                    total_drop_down_list++;
                    data.invoice_authorized = 1;
                }
                else{
                    // remove unauthorize text
                    data.authorized = 1;
                }
                if (document_payment){
                    data.invoice_payment = 1;
                }


                if ($scope.public_view){
                    total_drop_down_list = 0;
                    let before_invoice_payment = data.invoice_payment;
                    data.invoice_payment = false;
                    if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "one_time_service" ){
                        data.invoice_payment = before_invoice_payment;
                    }
                }
                if (software_info.pos && $scope.document_sub_type === "cash_sale"){
                    total_drop_down_list++;
                }


                data.total_drop_down_list = total_drop_down_list;
                let document_type = "Invoice";
                let adjustment_text = "Collection";
                if ($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "payment"){
                    adjustment_text = "Payment";
                }
                if ($scope.document_sub_type === "bill_return" || $scope.document_sub_type === "collection"){
                    adjustment_text = "Collection";
                }
                else if ($scope.doc_type === "bill"){
                    document_type = "Bill";
                    adjustment_text = "Payment";
                }

                if ($scope.customer_payments || $scope.public_view){
                    adjustment_text = "Payment";
                    data.delete = 0;
                    data.total_drop_down_list--;
                }

                if ($scope.document_sub_type === 'undelivered_cash_sale' || $scope.document_sub_type === 'delivery_challan'  || $scope.document_sub_type === 'undelivered_cancel' ){
                    data.delete = 0;
                    data.total_drop_down_list--;
                }

                if ($scope.document_sub_type === 'transfer_bill'){
                    data.total_drop_down_list++;

                }
                if ($scope.document_sub_type === 'sale_recognition'){
                    data.delete = 0;

                }

                if ($scope.document_sub_type === 'delivery_challan'){
                    if (data.customization){
                        data.total_drop_down_list++;
                    }
                    else{
                        data.total_drop_down_list = 0;
                    }

                }

                if($scope.document_sub_type === 'transferred_bill' || $scope.document_sub_type === 'undelivered_cash_sale'){
                    data.total_drop_down_list = 0;
                }

                data.adjustment_text = adjustment_text;
                data.document_name = document_type;
                data.current_document_type = $scope.doc_type;
                data.current_document_sub_type = $scope.document_sub_type;
                // console.log(data);
                let $invoice_template = $('#document_template');
                let template_ht = $invoice_template.html();

                template_ht = Handlebars.compile(template_ht)(data);
                $document_preview.html(template_ht);
                $document_form.html('');
                $document_edit_form.html('');

                /// check status template include
                let check_status_template = $("#check_status_template").html();
                let check_status_content_elem = $(".check-status-content");
                if (check_status_template !== undefined && check_status_content_elem.length){
                    let output = Models.compiler(check_status_template,{check_status:data.check_status,check_status_text:data.check_status_text});
                    check_status_content_elem.html(output);
                }

                $window.resize();

                setTimeout(function() {
                    // reinitialize uikit margin
                    altair_uikit.reinitialize_grid_margin();
                    if (!Models.connection && Models.offline_switch){
                        setConnected(false);
                    }

                },290);
                if ($scope.document_sub_type === "sale_return" || $scope.document_sub_type === "bill_return" ){
                    Models.init_requirement();
                }


                $document_preview.data(data);

                function info_helper_width(helper = ".invoice-info-helper"){
                    let helper_elem = $(helper);
                    let total_width = helper_elem.width();
                    let button_elem = helper_elem.find(".info-buttons");
                    let button_group_width = button_elem.find(".md-btn-group").outerWidth();


                    let net_width = (total_width - button_group_width) - 5;
                    let single_part_of_net_width = 0;
                    if (net_width){
                        single_part_of_net_width = (net_width / 2) - 50;
                    }


                    if ($(window).width() > 767){
                        button_elem.width(button_group_width +'px');
                        helper_elem.find(".hr-line:nth-of-type(1)").width(single_part_of_net_width +'px');
                        single_part_of_net_width -= 17;
                        helper_elem.find(".hr-line:nth-of-type(3)").width(single_part_of_net_width + "px");

                    }
                    else{
                        button_elem.removeAttr("style");
                        helper_elem.find(".hr-line:nth-of-type(1)").removeAttr("style");
                        single_part_of_net_width -= 17;
                        helper_elem.find(".hr-line:nth-of-type(3)").removeAttr("style");
                    }

                }

                if ($scope.document_sub_type === "cash_sale" || $scope.document_sub_type === "cash_bill" ){
                    $(window).resize(function () {
                        info_helper_width();
                    });

                    function customization_checker(){
                        let document_info = $document_preview.data();
                        let delivery_items = 0;
                        let recognition_items = 0;
                        $(".stock-out-row").each(function () {
                            let center_selector = $(this).find(".center-selectize");
                            if (center_selector.length && center_selector.get(0) !== undefined){
                                let center_elem = center_selector.get(0);
                                if (center_elem.selectize !== undefined){
                                    let instance = center_elem.selectize;
                                    let value = instance.getValue();

                                    if (value.indexOf("delivery_center") !== -1){
                                        delivery_items++;
                                        $(instance.$wrapper).closest(".details-view-line").removeClass("for-stock for-recognition").addClass("for-stock");
                                        let options = Models.get_list_from_selectize(instance);
                                        for (let option of options){
                                            if (option.value !== "delivery_center"){
                                                instance.removeOption(option.value);
                                            }
                                        }
                                    }
                                    else{
                                        recognition_items++;
                                        $(instance.$wrapper).closest(".details-view-line").removeClass("for-stock for-recognition").addClass("for-recognition");
                                    }


                                }

                            }


                        });

                        if (recognition_items){
                            $("button[data-type='recognition']").removeClass("uk-hidden");
                        }
                        else{
                            $("button[data-type='recognition']").addClass("uk-hidden");
                        }

                        if (!delivery_items && document_info.delivery_status === "undelivered"){
                            $(".report-view-type button[data-type='stock']").addClass("uk-hidden");
                        }
                        else if (!delivery_items){
                            $(".report-view-type button[data-type='stock']").addClass("uk-hidden");
                        }

                        else{
                            $(".report-view-type button[data-type='stock']").removeClass("uk-hidden");
                        }

                        info_helper_width();



                    }
                    function all_deselect(){
                        $(".details-view-line [type='checkbox']").iCheck('uncheck');
                    }
                    Models.tags_maker(".quantity-field",{
                        placeholder:"Enter quantity",
                        plugins: {
                            'remove_button': {
                                label: ''
                            }
                        },
                        delimiter: ',',
                        persist: false,
                        create: function(input) {
                            let instance = this;
                            let item_id = $(instance.$input).closest(".line-form").attr("data-item-id");
                            let document_data = $document_preview.data();
                            let items = document_data.items;
                            let sale_item = Models.filter_in_array(items,{item_id:item_id});
                            let flat_quantity = sale_item.flat_quantity;
                            let return_quantity = sale_item.return_quantity;
                            let bonus_quantity = sale_item.bonus_quantity;
                            flat_quantity = Number(flat_quantity) + Number(bonus_quantity);

                            let delivered_quantity = Number(sale_item.delivered_quantity) + Number(sale_item.canceled_quantity);
                            let adjustable_quantity = flat_quantity - (Number(delivered_quantity));
                            let instance_options = Models.get_list_from_selectize(instance);
                            let adjusted_quantity = 0;
                            for (let option of instance_options){
                                adjusted_quantity += Number(option.label);
                            }
                            if (adjusted_quantity + Number(input) > adjustable_quantity ){
                                let net_quantity = adjustable_quantity - adjusted_quantity;
                                Models.notify("Not more than "+net_quantity);
                                return false;
                            }
                            else{
                                return {
                                    value: input,
                                    label: input
                                }
                            }

                        },
                        onChange:function (values) {
                            if (values){
                                let form = $(this.$input).closest(".details-view-line").find(".line-form");
                                let quantity_selectize = form.find(".stock-out-row .quantity-field").get(0).selectize;
                                let center_selectize = form.find(".stock-out-row .center-selectize").get(0).selectize;
                                let quantities = Models.get_list_from_selectize(quantity_selectize);
                                let selected_centers = Models.get_selected_items_from_selectize(center_selectize);
                                let selected_quantities = Models.get_selected_items_from_selectize(quantity_selectize);

                                let index = 0;
                                for (let center_id of selected_centers){
                                    let quantity = selected_quantities[index];
                                    if (quantity !== undefined){
                                        let quantity_option = Models.filter_in_array(quantities,{value:quantity});
                                        quantity_option.center = center_id;
                                        quantity_selectize.updateOption(quantity_option.value,quantity_option);
                                    }
                                    index++;
                                }

                            }
                        }
                    });
                    Models.custom_selectize(".center-selectize",{
                        plugins: {
                            'remove_button': {
                                label: ''
                            }
                        },
                        onInitialize:function () {
                            let logged_branch_id = Models.logged_branch_id($scope.root);
                            let instance = this;
                            let that = instance;
                            let item_id = $(instance.$input).closest(".line-form").attr("data-item-id");

                            Models.get_branches($http,$scope.root,function (branches) {
                                let filter_branch = Models.filter_in_array(branches,{branch_id:logged_branch_id});
                                if (filter_branch){
                                    Models.get_document_save_items($scope.root,function (items) {
                                        items = Models.filter_in_array(items,{stock:"0"},true,true);
                                        let item_info = Models.filter_in_array(items,{item_id:item_id});
                                        if (item_info){
                                            let delivery_center_option = {
                                                label: "Delivery center",
                                                value:"delivery_center",
                                                stock:item_info.stock,
                                                address_line_1:filter_branch.address,
                                                address_line_2:"",
                                            };

                                            instance.addOption(delivery_center_option);
                                            instance.addItem("delivery_center");
                                            customization_checker();

                                        }
                                        else{
                                            let other_option = {
                                                data:{
                                                    document_type:$scope.doc_type,
                                                    document_type_option:$scope.document_sub_type,
                                                    user_id: ''
                                                }
                                            };
                                            Models.request_sender($http,"get","estimate_branch_items",function (data) {

                                                if (data.find_data !== undefined){
                                                    let items = data.find_data;
                                                    items = Models.filter_in_array(items,{stock:"0"},true,true);
                                                    let item_info = Models.filter_in_array(items,{item_id:item_id});

                                                    if (item_info){
                                                        $scope.root.document_save_items.push(item_info);

                                                        let delivery_center_option = {
                                                            label: "Delivery center",
                                                            value:"delivery_center",
                                                            stock:item_info.stock,
                                                            address_line_1:filter_branch.address,
                                                            address_line_2:"",
                                                        };
                                                        that.addOption(delivery_center_option);
                                                        instance.addItem("delivery_center");

                                                        customization_checker();
                                                    }
                                                    else{
                                                        customization_checker();
                                                    }
                                                }
                                                else{
                                                    customization_checker();
                                                }

                                            },["''","'"+item_id+"'"],other_option);


                                        }


                                    });

                                }
                                else{
                                    Models.notify("Delivery center info not found");
                                }
                            });
                            customization_checker();


                            Models.get_document_save_warehouses($scope.root,function (items) {
                                // items = Models.filter_in_array(items,{stock:"0"},true,true);
                                for (let item of items){
                                    instance.addOption({
                                        label:item.company_name,
                                        value:item.user_id,
                                        address_line_1:item.address_line_1,
                                        address_line_2:item.address_line_2,
                                    });
                                }

                                if (!items.length){
                                    let that = instance;
                                    let user_id = "";
                                    let other_option = {
                                        data:{
                                            document_type:$scope.doc_type,
                                            document_type_option:$scope.document_sub_type,
                                            user_id: user_id
                                        }
                                    };
                                    Models.request_sender($http,"get","ware_houses",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            let items = data.find_data;
                                            // items = Models.filter_in_array(items,{stock:"0"},true,true);
                                            for (let item_info of items){
                                                $scope.root.document_save_warehouses.push(item_info);
                                                that.addOption({
                                                    label:item_info.company_name,
                                                    value:item_info.user_id,
                                                    address_line_1:item_info.address_line_1,
                                                    address_line_2:item_info.address_line_2,
                                                });
                                            }
                                        }

                                    });

                                }

                            });
                        },
                        render: {
                            option: function(data, escape) {
                                let element = "";
                                element += '<div class="option">' + escape(data.label);
                                if (data.address_line_1 !== undefined){
                                    let address = data.address_line_1 + "\n" + data.address_line_2;
                                    element += '<span class="uk-display-block ware-house-address">' + escape(address) + '</span>';
                                }
                                element += '</div>';
                                return element;
                            },
                            item: function(data, escape) {
                                let element = "";
                                element += '<div class="option">' + escape(data.label);
                                if (data.address_line_1 !== undefined){
                                    let address = data.address_line_1 + "\n" + data.address_line_2;
                                    element += '<span class="uk-display-block ware-house-address">' + escape(address) + '</span>';
                                }
                                element += '</div>';
                                return element;
                            }
                        },

                        onChange:function (values) {
                            let instance = this;

                            let item_id = $(this.$input).closest(".line-form").attr("data-item-id");
                            let tag_maker = $(this.$input).closest(".line-form .stock-out-row").find(".quantity-field");
                            if (tag_maker.get(0) !== undefined){

                                let document_data = $document_preview.data();
                                let items = document_data.items;
                                let sale_item = Models.filter_in_array(items,{item_id:item_id});
                                let flat_quantity = sale_item.flat_quantity;
                                let bonus_quantity = sale_item.bonus_quantity;
                                flat_quantity = Number(flat_quantity) + Number(bonus_quantity);
                                let return_quantity = sale_item.return_quantity;
                                let delivered_quantity = Number(sale_item.delivered_quantity) + Number(sale_item.canceled_quantity);
                                let adjustable_quantity = flat_quantity - (Number(delivered_quantity));
                                tag_maker = tag_maker.get(0).selectize;
                                tag_maker.clearOptions();
                                let instance_options = Models.get_list_from_selectize(instance);
                                let net_adjustable_quantity = adjustable_quantity;
                                if (values){
                                    for (let value of values){
                                        if (net_adjustable_quantity){
                                            let option_info = Models.filter_in_array(instance_options,{value:value});
                                            if (option_info.value === 'delivery_center'){
                                                let line_adjust_quantity = 0;
                                                if (option_info.stock >= net_adjustable_quantity){
                                                    line_adjust_quantity = net_adjustable_quantity;
                                                    net_adjustable_quantity = 0;
                                                }
                                                else{
                                                    line_adjust_quantity = option_info.stock;
                                                    net_adjustable_quantity = net_adjustable_quantity - line_adjust_quantity;
                                                }

                                                let tag_option = {
                                                    label:line_adjust_quantity,
                                                    value:line_adjust_quantity,
                                                    center:value,
                                                };
                                                tag_maker.addOption(tag_option);
                                                tag_maker.addItem(line_adjust_quantity);
                                            }
                                            else{
                                                let line_adjust_quantity = net_adjustable_quantity;
                                                net_adjustable_quantity = 0;
                                                let tag_option = {
                                                    label:line_adjust_quantity,
                                                    value:line_adjust_quantity,
                                                    center:value,
                                                };
                                                tag_maker.addOption(tag_option);
                                                tag_maker.addItem(line_adjust_quantity);
                                            }

                                        }

                                    }
                                }


                            }

                            Models.selectize_height_reinitialized(instance);
                        },

                    });

                    $(".changed-view-type button").click(function (e) {
                        function all_close() {
                            $(".delivered-items-table,.returned-items-table,.changed-items-table,.undelivered-items-table,.undelivered-cancel-items-table").addClass("uk-hidden");
                        }
                        let type = $(this).attr("data-type");
                        if (type === 'delivered'){
                            all_close();
                            $(".delivered-items-table").removeClass("uk-hidden");
                        }
                        else if (type === 'returned'){
                            all_close();
                            $(".returned-items-table").removeClass("uk-hidden");
                        }
                        else if (type === 'changed'){
                            all_close();
                            $(".changed-items-table").removeClass("uk-hidden");
                        }
                        else if (type === 'undelivered'){
                            all_close();
                            $(".undelivered-items-table").removeClass("uk-hidden");
                        }
                        else if (type === 'undelivered_cancel'){
                            all_close();
                            $(".undelivered-cancel-items-table").removeClass("uk-hidden");
                        }


                    });
                    info_helper_width(".invoice-changed-info-helper");
                    $(".changed-view-type button:nth-of-type(1)").click();


                    $(".report-view-type button").click(function (e) {
                        let type = $(this).attr("data-type");
                        function all_close() {
                            $(".item-row,.details-view-line,.stock-adjustment-helper-style,.all-save-buttons,.details-view,.stock-adjust-view,.return-adjust-view,.for-recognition,.for-stock,.details-view-content").addClass("uk-hidden");
                        }
                        function common_show() {
                            $(".details-view").removeClass("uk-hidden");
                        }

                        function disabled_save_button() {
                            $(".all-save-buttons").removeClass("uk-hidden").addClass("disabled");
                        }

                        function form_common_show() {
                            $(".stock-adjustment-helper-style").removeClass("uk-hidden");
                            $(".for-recognition,.for-stock").addClass("uk-hidden");

                        }

                        all_close();
                        $('#select_all').iCheck("uncheck");

                        if (type === "stock"){
                            form_common_show();
                            disabled_save_button();
                            $(".stock-adjust-view,.for-stock").removeClass("uk-hidden");
                            $(this).closest("#document_preview").find(".stock-out-row select.center-selectize").each(function () {
                                let get_elem = $(this).get(0);
                                if (get_elem !== undefined){
                                    let center_instance = get_elem.selectize;
                                    Models.selectize_height_reinitialized(center_instance);
                                }
                            });
                            $(".stock-adjusted-row").each(function () {
                                $(this).closest(".details-view-line").removeClass("uk-hidden");
                            });
                            $(".for-stock").each(function () {
                                $(this).prev(".item-row").removeClass("uk-hidden");
                            });
                            $(".stock-adjusted-row").each(function () {
                                $(this).closest(".details-view-line").prev(".item-row").removeClass("uk-hidden");
                            });
                            if (!$(".for-stock").length){
                                $(".stock-adjust-view.all-save-buttons,.stock-adjustment-helper-style").addClass("uk-hidden");
                            }



                            Models.init_requirement();
                        }
                        else if (type === "recognition"){
                            form_common_show();
                            disabled_save_button();
                            $(".stock-adjust-view,.for-recognition").removeClass("uk-hidden");
                            $(this).closest("#document_preview").find(".stock-out-row select.center-selectize").each(function () {
                                let get_elem = $(this).get(0);
                                if (get_elem !== undefined){
                                    let center_instance = get_elem.selectize;
                                    Models.selectize_height_reinitialized(center_instance);
                                }
                            });
                            $(".for-recognition").each(function () {
                                $(this).prev(".item-row").removeClass("uk-hidden");
                            });

                            Models.init_requirement();
                        }

                        else if(type === 'return'){
                            form_common_show();
                            disabled_save_button();
                            $(".return-adjust-view").removeClass("uk-hidden");
                            $(".return-row").each(function () {
                                $(this).closest(".details-view-line").removeClass("uk-hidden");
                                $(this).closest(".details-view-line").prev(".item-row").removeClass("uk-hidden");
                            });

                            $(".stock-adjusted-row").each(function () {
                                $(this).closest(".details-view-line").removeClass("uk-hidden");
                            });
                            $(".return-adjusted-row").each(function () {
                                $(this).closest(".details-view-line").prev(".item-row").removeClass("uk-hidden");
                            });


                        }
                        else if(type === 'details'){
                            common_show();
                        }
                        if (type === "summary" || type === "details"){
                            $(".item-row").removeClass("uk-hidden");
                            $(".details-view-content").removeClass("uk-hidden");
                        }




                    });
                    Models.init_requirement();


                    $('#select_all').on('ifChecked', function(event){
                        all_deselect();
                        let active_tab = $(".report-view-type button.uk-active").attr("data-type");
                        if (active_tab === "stock"){
                            $(".for-stock").each(function () {
                                $(this).find("[type='checkbox']").iCheck('check');
                            });
                        }
                        else if (active_tab === "recognition"){
                            $(".for-recognition").each(function () {
                                $(this).find("[type='checkbox']").iCheck('check');
                            });
                        }
                        else if (active_tab === "return"){

                            $(".return-row").each(function () {
                                $(this).closest(".details-view-line").find(".return-checkbox[type='checkbox']").iCheck('check');
                            });
                        }

                    });

                    $('#select_all').on('ifUnchecked', function(event){
                        all_deselect();
                    });

                    /// save button show/hide by checkbox available
                    $(".save-all-form input[type='checkbox'],.return-adjust-view input[type='checkbox']").on('ifChanged', function(event){
                        let active_tab = $(".report-view-type button.uk-active").attr("data-type");
                        $(".stock-save-button,.return-save-button").addClass("disabled");
                        if (active_tab === "stock"){
                            let total_checked = 0;
                            $(".for-stock").each(function () {
                                let status = $(this).find("[type='checkbox']").prop("checked");
                                if (status){
                                    total_checked++;
                                }
                            });
                            if (total_checked){
                                $(".stock-save-button").removeClass("disabled");
                            }

                        }
                        else if (active_tab === "recognition"){
                            let total_checked = 0;
                            $(".for-recognition").each(function () {
                                let status = $(this).find("[type='checkbox']").prop("checked");
                                if (status){
                                    total_checked++;
                                }
                            });
                            if (total_checked){
                                $(".stock-save-button").removeClass("disabled");
                            }
                        }
                        else if (active_tab === "return"){
                            let total_checked = 0;
                            $(".return-adjust-view").each(function () {
                                let status = $(this).find("[type='checkbox']").prop("checked");
                                if (status){
                                    total_checked++;
                                }
                            });
                            if (total_checked){
                                $(".return-save-button").removeClass("disabled");
                            }
                        }


                    });



                    function stock_form_fix(){
                        $(".line-form").each(function () {
                            let form = $(this);
                            // let form = $(this).closest(".details-view-line").find(".line-form");
                            if (form.find(".stock-out-row .quantity-field").length){
                                let quantity_selectize = form.find(".stock-out-row .quantity-field").get(0).selectize;
                                let center_selectize = form.find(".stock-out-row .center-selectize").get(0).selectize;
                                let centers = Models.get_list_from_selectize(center_selectize);
                                let quantities = Models.get_list_from_selectize(quantity_selectize);
                                let selected_centers = Models.get_selected_items_from_selectize(center_selectize);
                                let selected_quantities = Models.get_selected_items_from_selectize(quantity_selectize);
                                let selected_quantities_data = [];
                                for(let quantity of selected_quantities){
                                    let filter = Models.filter_in_array(quantities,{value:quantity});
                                    selected_quantities_data.push(filter);
                                }
                                for (let center_id of selected_centers){
                                    let filter = Models.filter_in_array(selected_quantities_data,{center:center_id});
                                    if (!filter){
                                        center_selectize.removeItem(center_id,"silent");
                                    }
                                }
                            }

                        });

                    }

                    function customization(item_id=null){
                        stock_form_fix();
                        let document_info = $document_preview.data();
                        let document_row_id = document_info.document_row_id;
                        let other = {
                            form_name:'.save-all-form',
                            data:{
                                document_row_id:document_row_id
                            }
                        };
                        if (item_id){
                            other.data.target_item = item_id;
                        }
                        let target_elem = $(this).closest(".transparent-button");
                        if (item_id){
                            let view_line = $(".line-form[data-item-id='"+item_id+"']").closest(".details-view-line");
                            target_elem = view_line.find(".transparent-button");
                        }
                        Models.small_loading(target_elem);
                        Models.request_sender($http,"post","invoice_customization",function (response) {
                            // console.log(response);
                            if (response.status){
                                let document_id = document_info.document_id;
                                Models.small_loading(target_elem, 0, '<i class="material-icons md-icon line-form-save-button">save</i>');
                                altair_documents.open_document($http,$scope,document_info.document_id);

                                let delivery_status = response.delivery_status;
                                let color_class = Models.delivery_status_class(delivery_status);
                                let status_name = Models.delivery_status_name(delivery_status);
                                let status_element = $("[data-document-id="+document_id+"]").find(".payment-status");
                                Models.remove_badge_class(status_element);
                                status_element.addClass(color_class).text(status_name);

                                /// update stock by last stock updates from response data
                                let items = $scope.root.document_save_items;
                                let stock_updates = response.stock_updates;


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
                            else{
                                Models.small_loading(target_elem, 0, "Failed "+'<i class="material-icons md-icon line-form-save-button">save</i>');
                            }
                        },[],other)

                    }

                    $("#page_content").on("click",".line-form-save-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let form = $(this).closest(".details-view-line").find(".line-form");
                        let item_id = form.attr("data-item-id");
                        customization(item_id);
                    });
                    $("#page_content").on("click",".save-all-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        customization();
                    });

                    $("#page_content").on("click",".clear-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        $(".line-form").each(function () {
                            let form = $(this);
                            if (form.find(".stock-out-row .center-selectize").length){
                                let center_selectize = form.find(".stock-out-row .center-selectize").get(0).selectize;
                                center_selectize.clear();
                            }

                            form.find(".md-input").val("");
                            Models.init_requirement();
                        });
                    });

                }
                else if ($scope.document_sub_type === "sale_recognition" || $scope.document_sub_type === "stock_recognition"  || $scope.document_sub_type === "stock_out_recognition" ){
                    $(".report-view-type button").click(function (e) {
                        let type = $(this).attr("data-type");
                        if (type === "summary"){
                            $(".details-view-line,.stock-adjustment-helper-style,.all-save-buttons,.details-view").addClass("uk-hidden");
                        }
                        else{
                            $(".details-view-line,.stock-adjustment-helper-style,.all-save-buttons,.details-view").removeClass("uk-hidden");
                        }
                    });
                    Models.init_requirement();
                    Models.custom_selectize(".unit-selectize",{
                        onInitialize:function () {
                            let instance = this;
                            let item_id = $(instance.$input).attr('data-item-id');
                            let default_unit = $(instance.$input).attr('data-default-value');
                            let item = Models.filter_in_array(data.items,{item_id:item_id});
                            if (item){
                                let units = Models.filter_in_array(item.units,{item_id:item_id},true);
                                for (let item of units){
                                    instance.addOption({
                                        label:item.unit_name,
                                        value:item.id
                                    });
                                }
                                instance.setValue(default_unit);
                            }

                        }
                    });
                    $("#page_content").on("click",".recognition-cancel-button,.recognition-submit-button",function (e) {
                        e.stopImmediatePropagation();
                        let document_info = $document_preview.data();
                        let status = 0;
                        if ($(this).hasClass("recognition-submit-button")){
                            status = 1;
                        }
                        let other = {
                            form_name:".recognition-form",
                            data:{
                                status:status,
                                document_row_id:document_info.document_row_id,
                                document_id:document_info.document_id
                            }

                        };


                        Models.request_sender($http,"update","change_stock_recognition_status",function (response) {
                            // console.log(response);
                            if (response.status){
                                let document_id = document_info.document_id;
                                altair_documents.open_document($http,$scope,document_id);
                                if (response.recognition_status !== undefined){
                                    let payment_status = response.recognition_status;
                                    let color_class = Models.recognition_status_class(payment_status);
                                    let status_name = Models.recognition_status_name(payment_status);
                                    let status_element = $("[data-document-id="+document_id+"]").find(".payment-status");
                                    Models.remove_badge_class(status_element);
                                    status_element.addClass(color_class).text(status_name);


                                }
                                /// update stock by last stock updates from response data
                                let items = $scope.root.document_save_items;
                                let stock_updates = response.stock_updates;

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
                    })

                }
                else if ($scope.document_sub_type === "customer_order"){
                    let rating = Models.rating_plugin();

                    function all_deselect(){
                        $(".review-row [type='checkbox']").iCheck('uncheck');
                    }
                    $(".report-view-type button").click(function (e) {
                        let type = $(this).attr("data-type");
                        if (type === "summary"){
                            $(".details-view-line,.stock-adjustment-helper-style,.all-save-buttons,.details-view").addClass("uk-hidden");
                        }
                        else{
                            $(".details-view-line,.stock-adjustment-helper-style,.all-save-buttons,.details-view").removeClass("uk-hidden");
                            $(".rating").each(function () {

                                rating.init({
                                    element:this,
                                    starHeight: 13,
                                    onClick:function (score) {
                                        $(this).next("[name='rating[]']").val(score);
                                    }
                                },function () {
                                    altair_uikit.reinitialize_grid_margin();
                                });
                            });

                        }

                        $('#select_all').iCheck("uncheck");
                    });
                    $('#select_all').on('ifChecked', function(event){
                        all_deselect();
                        let active_tab = $(".report-view-type button.uk-active").attr("data-type");
                        $(".review-row").each(function () {
                            $(this).find("[type='checkbox']").iCheck('check');
                        });

                    });

                    $('#select_all').on('ifUnchecked', function(event){
                        all_deselect();
                    });
                    $(".review-row input[type='checkbox']").on('ifChanged', function(event){
                        let active_tab = $(".report-view-type button.uk-active").attr("data-type");
                        $(".review-save-button").addClass("disabled");
                        let total_checked = 0;
                        $(".review-row").each(function () {
                            let status = $(this).find("[type='checkbox']").prop("checked");
                            if (status){
                                total_checked++;
                            }
                        });
                        if (total_checked){
                            $(".review-save-button").removeClass("disabled");
                        }


                    });

                    Models.init_requirement();
                    altair_forms.textarea_autosize();

                    function save_review(){
                        let document_info = $document_preview.data();
                        let document_row_id = document_info.document_row_id;
                        let other = {
                            form_name:'.review-form',
                            data:{
                            }
                        };
                        let target_elem = $(this).closest(".transparent-button");
                        Models.small_loading(target_elem);
                        Models.request_sender($http,"post","save_review",function (response) {
                            // console.log(response);
                            if (response.status){
                                let document_id = document_info.document_id;
                                Models.small_loading(target_elem, 0, '<i class="material-icons md-icon line-form-save-button">save</i>');
                                altair_documents.open_document($http,$scope,document_info.document_id);

                            }
                            else{
                                Models.small_loading(target_elem, 0, "Failed "+'<i class="material-icons md-icon line-form-save-button">save</i>');
                            }
                        },[],other)

                    }


                    $("#page_content").on("click",".save-all-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        save_review();
                    });


                }

            },extra_data);

        };

        $(document_list_class)
            .on('click','a', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                // toggle card and show invoice
                altair_md.card_show_hide($document_card,undefined,show_document,$(this));
                // set active class
                $(this).closest('li').siblings('li').removeClass('md-list-item-active').end().addClass('md-list-item-active');
            });

        if($(document_list_class).find('a').length) {
            // open first invoice
            if (document_id){
                let doc_item_elem = $(document_list_class).find("a[data-document-id='"+document_id+"']").eq(0);
                if (doc_item_elem.length){
                    doc_item_elem.click();
                }
                else{
                    altair_documents.open_empty_document($http,$scope,"Not found. Your requested document!");
                }

            }
            else{
                $(document_list_class).find('a').eq(0).click();
            }

        } else {
            if ($invoice_add_btn.length){
                // open form
                $invoice_add_btn.trigger('click');
            }
            else{
                altair_documents.open_empty_document($http,$scope);
            }

        }

    },
    open_empty_document: function($http,$scope,message=null) {
        $rootScope = $scope.root;
        let show_document = function(element) {
            let $this = element;
            let invoice_id =$this.attr('data-document-id');
            let $invoice_template = $('#empty_document');
            let template_ht = $invoice_template.html();
            if (!message){
                message = "Empty";
            }

            template_ht = Handlebars.compile(template_ht)({message:message});
            $document_preview.html("");
            $document_edit_form.html("");
            $document_form.html(template_ht);

            $window.resize();

            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            },290);
        };

        // toggle card and show invoice
        altair_md.card_show_hide($document_card,undefined,show_document,$(this));
        // set active class
        $(this).closest('li').siblings('li').removeClass('md-list-item-active').end().addClass('md-list-item-active');


    },

    print_document: function($scope) {


        $body.on('click','#document_print',function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            if ($scope.document_sub_type === 'delivery_challan'){
                // hide sidebar
                altair_main_sidebar.hide_sidebar();
                // wait for dialog to fully hide
                setTimeout(function () {
                    window.print();
                }, 300);
            }
            else{
                Models.confirm(function () {
                    // hide sidebar
                    altair_main_sidebar.hide_sidebar();
                    // wait for dialog to fully hide
                    setTimeout(function () {
                        window.print();
                    }, 300)
                },"Do you want to print this?")
            }

        })
    },
    copy_list_sidebar: function($scope,call_back=function () {}) {
        let $sidebar_secondary = $('#sidebar_secondary'),
        $sidebar_secondary_toggle = $('#sidebar_secondary_toggle');
        // hide secondary sidebar toggle btn for large screens
        $sidebar_secondary_toggle.addClass('uk-hidden-large');

        let documents_list_sidebar = $documents_list_main.clone();

        documents_list_sidebar.attr('id','documents_list_sidebar');

        $sidebar_secondary
            .find('.sidebar_secondary_wrapper').html(documents_list_sidebar)
            .end();
        let secondary_selectize = $sidebar_secondary.find("select.document-sub-types");
        secondary_selectize.removeClass("selectized");
        let default_option = secondary_selectize.val();
        secondary_selectize.next(".selectize-control").remove();
        $scope.document_type_selector($scope.document_sub_type);
        // $scope.$apply(function () {
        //     $scope.document_type_selector();
        // });
        altair_secondary_sidebar.init();
        $sidebar_secondary_toggle.attr("sidebar-active",true);
        call_back();

    },
};
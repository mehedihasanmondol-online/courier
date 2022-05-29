// software settings
app.register.controller("settings",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.is_main_domain = false;
    $scope.is_sub_domain = false;
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        $scope.is_main_domain = Models.is_main_domain($rootScope);
        if (!$scope.is_main_domain){
            $scope.is_sub_domain = true;
        }
        Models.request_sender($http,"get","software_info",function (data) {
            $scope.software = data;
            // console.log(data);
            $timeout(function () {
                Models.init_requirement();
                let overlay = altair_md.card_overlay();
                Models.dropify({},".dropify-logo");
                Models.dropify({},".dropify-favicon");
                altair_forms.dynamic_fields_2(function () {
                    overlay.rearrange();
                },function () {
                    overlay.rearrange();
                });
                //login picture
                let upload_image_size = Models.get_upload_image_size("rectangular_plus");

                $(".login-banner")
                    .attr("data-min-width",upload_image_size.width)
                    .attr("data-max-width",upload_image_size.width)
                    .attr("data-min-height",upload_image_size.height)
                    .attr("data-max-height",upload_image_size.height);
                Models.dropify({},".login-banner");
                $(".login-banner-message .width").text(upload_image_size.width);
                $(".login-banner-message .height").text(upload_image_size.height);

                // if ($scope.is_main_domain){
                if (Models.logged_user_type($rootScope) === 'system_designer'){
                    // accounts_maps
                    Models.request_sender($http,"get","get_all_business_types",function (accounts_maps) {
                        Models.custom_selectize(".business_type_id_selectize",{
                            onInitialize:function () {
                                let instance = this;
                                if(accounts_maps.data !== undefined){
                                    for (let item of accounts_maps.data){
                                        item.label = item.name;
                                        item.value = item.id;
                                        instance.addOption(item);
                                    }
                                    instance.setValue(data.business_type_id);

                                }

                            },
                        });
                        Models.custom_selectize(".stock_business_type_id_selectize",{
                            onInitialize:function () {
                                let instance = this;
                                if(accounts_maps.data !== undefined){
                                    for (let item of accounts_maps.data){
                                        item.label = item.name;
                                        item.value = item.id;
                                        instance.addOption(item);
                                    }
                                    instance.setValue(data.stock_business_type_id);

                                }

                            },
                        });


                    });




                }
            });
        });
        /// update settings
        $scope.submit = function(event){
            let target_elem = $(event.target);
            let this_form = target_elem.closest("form");
            let form_type = this_form.attr("data-type");
            let function_name = "software_info_update";
            let other = {};
            Models.small_loading(target_elem);
            let common_types = ["title","currency","time_zone","time_format","email","company_name","company_db_prefix"];
            let common_index = common_types.indexOf(form_type);
            if(common_index === -1){
                let image_file_available = this_form.find("[name='image']").length;
                let checkbox_available = this_form.find("[type='checkbox']").length;
                if (form_type === 'pos_print_logo'){
                    other.form_name = this_form;
                    let logo_switch = 0;
                    let active = $("#pos_print_logo").prop("checked");
                    if (active){
                        logo_switch = 1;
                    }

                    let data = {
                        type: "software_"+form_type,
                        value: logo_switch,
                        before_image:$scope.software[form_type].image
                    };
                    other.data = data;
                }
                else if (form_type === 'business_type_id'){
                    other.form_name = this_form;
                    let accounts_maps_selectize = $(".business_type_id_selectize").get(0).selectize;
                    let selected_option = accounts_maps_selectize.getValue();

                    let data = {
                        type: "software_"+form_type,
                        value: selected_option
                    };
                    other.data = data;
                }
                else if (form_type === 'stock_business_type_id'){
                    other.form_name = this_form;
                    let accounts_maps_selectize = $(".stock_business_type_id_selectize").get(0).selectize;
                    let selected_option = accounts_maps_selectize.getValue();

                    let data = {
                        type: "software_"+form_type,
                        value: selected_option
                    };
                    other.data = data;
                }
                

                else if (image_file_available){
                    other.form_name = this_form;
                    let data = {
                        type: "software_"+form_type,
                        value: "",
                        before_file:$scope.software[form_type]
                    };
                    other.data = data;
                }
                else if (form_type === 'pos_print_notes'){
                    other.form_name = this_form;
                    let notes = [];
                    this_form.find("[name='notes[]']").each(function () {
                        notes.push($(this).val());
                    });
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(notes),
                    };
                    other.data = data;
                }

                else if (form_type === 'construction_mode'){
                    other.form_name = this_form;
                    let active = 0;
                    let status = this_form.find("[name='active']").prop("checked");
                    if (status){
                        active = 1;
                    }
                    let date = this_form.find("[name='date']").val();
                    let time = this_form.find("[name='time']").val();
                    let obj = {
                        date:date,
                        time:time,
                        active:active
                    };
                    let value = JSON.stringify(obj);
                    let data = {
                        type: "software_"+form_type,
                        value: value,
                    };
                    other.data = data;
                }
                else if (form_type === 'offline'){
                    other.form_name = this_form;
                    let active = 0;
                    let status = this_form.find("[name='active']").prop("checked");
                    if (status){
                        active = 1;
                    }
                    let customer_limit = this_form.find("[name='customer_limit']").val();
                    let invoice_limit = this_form.find("[name='invoice_limit']").val();
                    let obj = {
                        customer_limit:customer_limit,
                        invoice_limit:invoice_limit,
                        active:active
                    };
                    let value = JSON.stringify(obj);
                    let data = {
                        type: "software_"+form_type,
                        value: value,
                    };
                    other.data = data;
                }

                else if (form_type === 'referral_bonus'){
                    other.form_name = this_form;
                    let value_data = {};
                    this_form.find("input[name]").each(function () {
                        let input = $(this);
                        let name = input.attr("name");
                        let name_value = input.val();
                        value_data[name] = name_value;
                    });
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(value_data),
                    };
                    other.data = data;
                }
                else if (form_type === 'sms'){
                    other.form_name = this_form;
                    let rate = this_form.find("input[name='rate']").val();
                    let invoice_minimum_amount = this_form.find("input[name='invoice_minimum_amount']").val();
                    let service_minimum_amount = this_form.find("input[name='service_minimum_amount']").val();
                    let handler = 0;
                    let invoice = 0;
                    let service = 0;
                    if (this_form.find("input#handler").prop("checked")){
                        handler = 1;
                    }
                    if (this_form.find("input#invoice").prop("checked")){
                        invoice = 1;
                    }
                    if (this_form.find("input#service").prop("checked")){
                        service = 1;
                    }

                    let value_data = {
                        handler:handler,
                        rate:rate,
                        invoice:invoice,
                        service:service,
                        service_minimum_amount:service_minimum_amount,
                        invoice_minimum_amount:invoice_minimum_amount,
                    };
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(value_data),
                    };
                    other.data = data;
                }
                else if (form_type === 'host_manager'){
                    other.form_name = this_form;

                    let regular_width = this_form.find("input[name='regular']").val();
                    let custom_width = this_form.find("input[name='custom']").val();
                    let host_manager = "vesta";
                    let vesta = $("#vesta").prop("checked");
                    let cpanel = $("#cpanel").prop("checked");
                    if (cpanel){
                        host_manager = "cpanel";
                    }

                    let data = {
                        type: "software_"+form_type,
                        value: host_manager,
                    };
                    other.data = data;
                }

                else if (form_type === 'invoice_bill_options'){
                    other.form_name = this_form;
                    let vat = 0;
                    let commission = 0;
                    let labor_cost = 0;
                    let special_item = 0;
                    let transport = 0;

                    if (this_form.find("input#vat").prop("checked")){
                        vat = 1;
                    }
                    if (this_form.find("input#commission").prop("checked")){
                        commission = 1;
                    }
                    if (this_form.find("input#labor_cost").prop("checked")){
                        labor_cost = 1;
                    }
                    if (this_form.find("input#special_item").prop("checked")){
                        special_item = 1;
                    }
                    if (this_form.find("input#transport").prop("checked")){
                        transport = 1;
                    }


                    let value_data = {
                        vat:vat,
                        commission:commission,
                        labor_cost:labor_cost,
                        special_item:special_item,
                        transport:transport,
                    };
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(value_data),
                    };
                    other.data = data;
                }
                else if (form_type === 'required_documents'){
                    other.form_name = this_form;
                    let cash_sale = 0;
                    let sale_return = 0;
                    let cash_bill = 0;
                    let bill_return = 0;
                    let distribution_bill = 0;
                    let transfer_bill = 0;
                    let receipt = 0;
                    let service = 0;

                    if (this_form.find("input#cash_sale").prop("checked")){
                        cash_sale = 1;
                    }
                    if (this_form.find("input#sale_return").prop("checked")){
                        sale_return = 1;
                    }
                    if (this_form.find("input#cash_bill").prop("checked")){
                        cash_bill = 1;
                    }
                    if (this_form.find("input#bill_return").prop("checked")){
                        bill_return = 1;
                    }
                    if (this_form.find("input#distribution_bill").prop("checked")){
                        distribution_bill = 1;
                    }
                    if (this_form.find("input#transfer_bill").prop("checked")){
                        transfer_bill = 1;
                    }
                    if (this_form.find("input#receipt").prop("checked")){
                        receipt = 1;
                    }
                    if (this_form.find("input#service").prop("checked")){
                        service = 1;
                    }




                    let value_data = {
                        cash_sale:cash_sale,
                        sale_return:sale_return,
                        cash_bill:cash_bill,
                        bill_return:bill_return,
                        distribution_bill:distribution_bill,
                        transfer_bill:transfer_bill,
                        receipt:receipt,
                        service:service,
                    };
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(value_data),
                    };
                    other.data = data;
                }
                else if (form_type === 'document_authorization'){
                    other.form_name = this_form;
                    let cash_sale = 0;
                    let sale_return = 0;
                    let cash_bill = 0;
                    let bill_return = 0;
                    let distribution_bill = 0;
                    let transfer_bill = 0;
                    let receipt = 0;
                    let collection = 0;
                    let payment = 0;
                    let service = 0;

                    if (this_form.find("input#cash_sale").prop("checked")){
                        cash_sale = 1;
                    }
                    if (this_form.find("input#sale_return").prop("checked")){
                        sale_return = 1;
                    }
                    if (this_form.find("input#cash_bill").prop("checked")){
                        cash_bill = 1;
                    }
                    if (this_form.find("input#bill_return").prop("checked")){
                        bill_return = 1;
                    }
                    if (this_form.find("input#distribution_bill").prop("checked")){
                        distribution_bill = 1;
                    }
                    if (this_form.find("input#transfer_bill").prop("checked")){
                        transfer_bill = 1;
                    }
                    if (this_form.find("input#collection").prop("checked")){
                        collection = 1;
                    }
                    if (this_form.find("input#payment").prop("checked")){
                        payment = 1;
                    }

                    if (this_form.find("input#service").prop("checked")){
                        service = 1;
                    }




                    let value_data = {
                        cash_sale:cash_sale,
                        sale_return:sale_return,
                        cash_bill:cash_bill,
                        bill_return:bill_return,
                        distribution_bill:distribution_bill,
                        transfer_bill:transfer_bill,
                        collection:collection,
                        payment:payment,
                        service:service,
                    };
                    let data = {
                        type: "software_"+form_type,
                        value: JSON.stringify(value_data),
                    };
                    other.data = data;
                }

                else if (checkbox_available){
                    other.form_name = this_form;
                    let active = 0;
                    let status = this_form.find("[name='active']").prop("checked");
                    if (status){
                        active = 1;
                    }
                    let data = {
                        type: "software_"+form_type,
                        value: active,
                    };
                    other.data = data;
                }

            }
            else{
                let value = this_form.find("[name='"+form_type+"']").val();
                other.form_name = this_form;
                let data = {
                    type: "software_"+form_type,
                    value: value
                };
                other.data = data;
            }
            Models.request_sender($http,"update",function_name,function (data) {
                if (data.status){
                    Models.small_loading(target_elem,0,"Updated");
                    if (data.file !== undefined){
                        $scope.software[form_type] = data.file;
                    }
                }
                else{
                    Models.small_loading(target_elem, 0, "Failed");
                }
            },[],other);
        };
    });


}]);

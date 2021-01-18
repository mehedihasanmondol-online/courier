app.register.controller("user_settings",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function (basic_info) {

        Models.request_sender($http,"get","settings_by_controller",function (data) {
            $scope.settings = data;
            // console.log(data);
            $timeout(function () {
                Models.init_requirement();
                let overlay = altair_md.card_overlay();
                let printer_types = data.printer_types;
                // console.log(data);
                Models.custom_selectize(".printer-type-selector",{
                    onInitialize:function () {
                        for (let item of printer_types){
                            item.label = item.name;
                            this.addOption(item);
                        }
                        if (data.pos_print.printer_type !== ""){
                            this.setValue(data.pos_print.printer_type);
                            $("[name='printer_value']").val(data.pos_print.printer_value);
                        }
                    },
                    onChange:function (value) {
                        $("[name='printer_value']").val("");
                        let printer_info = Models.filter_in_array(printer_types,{value:value});
                        let printer_value_element = $(".printer-value");
                        if (printer_info){
                            printer_value_element.removeClass("uk-hidden");
                            printer_value_element.find("label").text(printer_info.placeholder);
                            if (printer_info.value === "mobile_bluetooth"){
                                printer_value_element.addClass("uk-hidden");
                            }
                            else if(printer_info.value === data.pos_print.printer_type){
                                $("[name='printer_value']").val(data.pos_print.printer_value);
                            }
                        }
                        else{
                            printer_value_element.addClass("uk-hidden");
                        }
                        setTimeout(function() {
                            // reinitialize uikit margin
                            altair_uikit.reinitialize_grid_margin();
                            Models.init_requirement();
                        },290);
                        overlay.rearrange();
                    }
                });
            });
        });
        /// update settings
        $scope.submit = function(event){
            let target_elem = $(event.target);
            let this_form = target_elem.closest("form");
            let form_type = this_form.attr("data-type");
            let function_name = "user_setting_update";
            let other = {};
            Models.small_loading(target_elem);
            let common_types = ["title","currency","time_zone","email","company_name","company_db_prefix"];
            let common_index = common_types.indexOf(form_type);
            let current_data;
            if(common_index === -1){
                let image_file_available = this_form.find("[name='image']").length;
                let checkbox_available = this_form.find("[type='checkbox']").length;
                if (form_type === 'pos_print'){
                    other.form_name = this_form;
                    let printer_type = $(".printer-type-selector").val();
                    let printer_value = this_form.find("[name='printer_value']").val();
                    let paper_size = this_form.find("[name='paper_size']").val();
                    let obj = {
                        printer_type:printer_type,
                        printer_value:printer_value,
                        paper_size:paper_size
                    };

                    let value = JSON.stringify(obj);
                    let data = {
                        type: form_type,
                        value: value,
                    };
                    other.data = data;
                    current_data = obj;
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
                        type: form_type,
                        value: value,
                    };
                    other.data = data;
                }



            }
            else{
                let value = this_form.find("[name='"+form_type+"']").val();
                other.form_name = this_form;
                let data = {
                    type: form_type,
                    value: value
                };
                other.data = data;
            }
            Models.request_sender($http,"update",function_name,function (data) {
                if (data.status){
                    Models.small_loading(target_elem,0,"Updated");
                    $rootScope.basic_info.user_settings[form_type] = current_data;

                }
                else{
                    Models.small_loading(target_elem, 0, "Failed");
                }
            },[],other);
        };
    });


}]);

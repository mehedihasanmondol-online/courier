//Chart of accounts
app.register.controller("chart_of_accounts",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let accounts_map_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        if (accounts_map_id === undefined){
            let default_accounts_map = Models.software_setting_by_key("accounts_map",$rootScope);
            if (default_accounts_map){
                $location.path("chart-of-accounts/"+default_accounts_map);
                return;
            }
        }
        /// get accounts source parents
        Models.request_sender($http,"get","accounts_map_info",function (accounts_map_info) {
            $scope.map_info = accounts_map_info;
            if (accounts_map_info.id !== undefined){
                Models.get_account_source_parents($http,$rootScope,accounts_map_id,function (parents_data) {
                    let template = $(".chart-of-account-template").html();
                    if (template !== undefined){
                        let output = Models.compiler(template,parents_data);
                        $(".chart-of-accounts-content").html(output);
                        $("#chart_of_accounts_tabs").on("change.uk.tab",function (event,active_item) {
                            let parent_id = $(active_item).attr("data-id");
                            Models.request_sender($http,"get","account_source_childes",function (response) {
                                if (response.find_data !== undefined){
                                    for (let item of response.find_data){
                                        item.add_new_option = 0;
                                        item.additional_field_switch = 0;
                                        if (item.parent_name.toLowerCase() === 'income' || item.parent_name.toLowerCase() === 'expenses'){
                                            item.add_new_option = 1;
                                            if (item.name.toLowerCase() === 'income' || item.name.toLowerCase() === 'cost of goods sold' || item.name.toLowerCase() === 'expense'){
                                                item.add_new_option = 0;
                                            }
                                        }
                                        else if(item.parent_name.toLowerCase() === 'assets' && item.name.toLowerCase() === 'bank and cash'){
                                            item.add_new_option = 1;
                                        }
                                        else if(item.parent_name.toLowerCase() === 'liabilities' && item.name.toLowerCase() === 'sales taxes'){
                                            item.add_new_option = 1;
                                            item.additional_field_switch = 1;
                                        }

                                    }

                                    let sub_category_template = $(".sub-category-template").html();
                                    if (sub_category_template !== undefined){
                                        let sub_category_output = Models.compiler(sub_category_template,response.find_data);
                                        $("#chart_of_accounts_content li[data-id='"+parent_id+"']").html(sub_category_output);
                                        /// if bank and cash

                                        for (let child of response.find_data){
                                            let parent_id = child.id;
                                            let extra_type = null;
                                            if (child.name === "Bank and cash"){
                                                extra_type = "Bank and cash";
                                            }
                                            Models.request_sender($http,"get","account_source_childes",function (response) {
                                                // console.log(response.find_data);
                                                if (response.find_data !== undefined){
                                                    let grand_child_template = $(".grand-child-template").html();
                                                    if (grand_child_template !== undefined){
                                                        let grand_child_output = Models.compiler(grand_child_template,response.find_data);
                                                        $("#chart_of_accounts_content .sub-category [data-id='"+parent_id+"']").html(grand_child_output);
                                                        for(let account of response.find_data){
                                                            let account_id = account.id;
                                                            let child_element = $("[data-grand-child-id='"+account_id+"']");
                                                            child_element.find(".account-info").data("account_info",account);
                                                        }

                                                    }
                                                }
                                            },["'"+parent_id+"'","'"+extra_type+"'"]);
                                        }

                                    }
                                }
                            },["'"+parent_id+"'"]);
                        });
                        $("#page_content").on("click",".add-new-account-button",function () {
                            $(this).addClass("uk-hidden");
                            let form = $(this).next(".new-account-source-form").removeClass("uk-hidden");
                            if (form.find(".bank-cash-selectize").length){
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
                                });
                            }
                            altair_uikit.reinitialize_grid_margin();
                            Models.init_requirement();

                        });
                        $("#page_content").on("click",".cancel-button",function () {
                            let form = $(this).closest(".new-account-source-form").addClass("uk-hidden");
                            $(form).prev(".add-new-account-button").removeClass("uk-hidden");
                        });



                        $("#page_content").on('submit',".new-account-source-form",function (e) {
                            e.preventDefault();
                            let parent_id = $(this).closest(".sub-category").attr("data-sub-category-id");
                            let other = {
                                form_name:this,
                                data:{
                                    parent_id: parent_id
                                }
                            };
                            Models.request_sender($http,"post","accounts_type_add_from_chart_of_account",function (response) {
                                // console.log(response);
                                if (response.status){
                                    Models.notify("New account saved");
                                    $(".cancel-button").click();

                                    let grand_child_template = $(".grand-child-template").html();
                                    if (grand_child_template !== undefined){
                                        let grand_child_output = Models.compiler(grand_child_template,[response.new_account_data]);
                                        let parent_container = $("#chart_of_accounts_content .sub-category [data-id='"+parent_id+"']");
                                        parent_container.append(grand_child_output);
                                        parent_container.find(".empty-message").remove();


                                    }

                                }
                            },["'"+accounts_map_id+"'"],other);
                        });

                        $("#page_content").on("click",".edit-c-account-source",function () {
                            $(".grand-child").removeClass("active");
                            let item_area = $(this).closest(".grand-child");
                            let parent_category_element = item_area.closest(".sub-category");
                            let sub_category_name = parent_category_element.find(".sub-category-name").text();

                            item_area.addClass("active");
                            let account_id = item_area.attr("data-grand-child-id");
                            Models.request_sender($http,"get","account_source_info",function (account_info) {
                                if (account_info.id !== undefined){
                                    if (account_info.parent_name.toLowerCase() === 'sales taxes' && account_info.grand_parent_name.toLowerCase() === 'liabilities'){
                                        account_info.additional_field_switch = 1;
                                    }
                                    item_area.data("account_info",account_info);
                                    let template = $(".account-type-edit-content").html();
                                    if (template !== undefined){
                                        let output = Models.compiler(template,account_info);
                                        item_area.find(".edit-content-area").html(output);

                                        if (item_area.find(".edit-content-area .bank-cash-selectize").length){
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
                                                        that.setValue(account_info.bank_type);
                                                    })
                                                }
                                            });
                                        }

                                        Models.init_requirement();
                                        altair_uikit.reinitialize_grid_margin();
                                    }
                                }
                                else{
                                    Models.notify("Account info not found");
                                }
                            },["'"+account_id+"'"]);

                        });
                        $("#page_content").on("click",".edit-cancel-button",function () {
                            let item_area = $(this).closest(".grand-child");
                            item_area.removeClass("active");
                            item_area.find(".edit-content-area").empty()
                        });
                        $("#page_content").on("submit",".edit-account-source-form",function (e) {
                            e.preventDefault();
                            let item_area = $(this).closest(".grand-child");
                            let before_data = item_area.data("account_info");
                            let id = before_data.id;
                            let other = {
                                form_name:$(this),
                                data:{
                                    id:id,
                                    source_type:"account",
                                    parent_id:before_data.parent_id,
                                    parent_name:before_data.parent_name,
                                    accounts_category:before_data.category_id,
                                    icon:before_data.source_icon,
                                }
                            };
                            Models.request_sender($http,"update","edit_map_source",function (response) {
                                if (response.status){
                                    item_area.find(".account-info .account-name").html(response.data.name);
                                    item_area.find(".account-info .account-comment").html(response.data.comment);
                                    Models.notify("Changed has been saved");
                                    $(".edit-account-source-form .edit-cancel-button").click();


                                }
                            },[],other);
                        });


                    }

                })
            }
        },["'"+accounts_map_id+"'"]);

    });

}]);

//Chart of accounts
app.register.controller("chart_of_accounts",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.business_type_id = $routeParams.id;
    $scope.settings_switch = 0;
    Models.handlebars_resource(function () {
        $scope.$applyAsync(function () {
            Models.get_basic_info($http,$rootScope,function () {
                if (Models.permission_of_part('chart_of_accounts_settings',$rootScope)){
                    $scope.settings_switch = 1;
                }

                $scope.selected_account_type_tab_load = function(){
                    $("#chart_of_accounts_tabs > li.uk-active:visible").click();
                };

                $scope.logged_user_type = Models.logged_user_type($rootScope);

                let delete_switch = 0;
                let add_switch = 0;
                if ($scope.logged_user_type === 'system_designer' || $scope.settings_switch){
                    delete_switch = 1;
                    add_switch = 1;
                }

                if ($scope.business_type_id !== undefined){
                    $("#page_content").on("click",".add-new-account-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        $(this).addClass("uk-hidden");
                        let form = $(this).next(".new-account-source-form").removeClass("uk-hidden");
                        altair_uikit.reinitialize_grid_margin();
                        Models.init_requirement();

                    });
                    $("#page_content").on("click",".cancel-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let form = $(this).closest(".new-account-source-form").addClass("uk-hidden");
                        $(form).prev(".add-new-account-button").removeClass("uk-hidden");
                    });



                    $("#page_content").on('submit',".new-account-source-form",function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        let parent_id = $(this).closest(".sub-category").attr("data-sub-category-id");
                        let other = {
                            form_name:this,
                            data:{
                                secondary_account_id: parent_id,
                                business_type_id: $scope.business_type_id,
                            }
                        };
                        Models.request_sender($http,"post","accounts_type_add_from_chart_of_account",function (response) {

                            if (response.status){
                                Models.notify("New account saved");
                                $(".cancel-button").click();

                                let grand_child_template = $(".grand-child-template").html();
                                if (grand_child_template !== undefined){
                                    response.data.add_switch = add_switch;
                                    response.data.delete_switch = delete_switch;
                                    let grand_child_output = Models.compiler(grand_child_template,[response.data]);
                                    let parent_container = $("#chart_of_accounts_content .sub-category [data-id='"+parent_id+"']");
                                    parent_container.append(grand_child_output);
                                    parent_container.find(".empty-message").remove();

                                    let child_element = $("[data-grand-child-id='"+response.data.id+"']");
                                    child_element.find(".account-info").data("account_info",response.data);


                                    altair_md.checkbox_radio();

                                }

                            }
                        },["'"+$scope.business_type_id+"'"],other);
                    });

                    $("#page_content").on("click",".edit",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        if ($(this).hasClass('group-action')){
                            let account_id = $(this).closest('.sub-category').attr('data-sub-category-id');

                            let parent_id = $("#chart_of_accounts_tabs > li.uk-active:visible").attr("data-id");
                            let parent_name = $("#chart_of_accounts_tabs > li.uk-active:visible > a").text();

                            Models.request_sender($http,"get",'secondary_account_info',function (response) {

                                if (response.id !== undefined){
                                    response.heading = 'Edit group of '+parent_name;
                                    let template = $(".add-type-form-template").html();
                                    if (template !== undefined){
                                        let output = Models.compiler(template,response);
                                        Models.confirm_positive(output,function (modal) {
                                            let other = {
                                                data:{
                                                    parent_id:parent_id,
                                                    id:account_id,
                                                    business_type_id:$scope.business_type_id,
                                                },
                                                form_name:$(modal.dialog).find("form")
                                            };

                                            Models.request_sender($http,"update","edit_map_source",function (data) {
                                                if (data.status){

                                                    Models.notify("Group updated");
                                                    let index = Models.index_number($scope.data.secondary_accounts,'id',account_id);
                                                    if (index !== -1){
                                                        $scope.data.secondary_accounts[index] = data.data;
                                                    }
                                                    $scope.selected_account_type_tab_load();

                                                }
                                            },["'account'"],other);
                                        },function () {

                                        },{
                                            onModalShow:function (modal) {
                                                $(modal.dialog).addClass('content-modal');
                                                Models.init_requirement();

                                            }
                                        });
                                    }
                                }
                            },[account_id]);

                        }
                        else{
                            $(".grand-child").removeClass("active").click();
                            $(".grand-child .edit-content-area").empty();
                            let item_area = $(this).closest(".grand-child");
                            item_area.addClass("active");
                            let account_id = item_area.attr("data-grand-child-id");

                            let account_info = item_area.find(".account-info").data("account_info");
                            let template = $(".account-type-edit-content").html();
                            if (template !== undefined){
                                let output = Models.compiler(template,account_info);
                                item_area.find(".edit-content-area").html(output);

                                $scope.bank_type_initiate();
                                Models.init_requirement();
                                altair_uikit.reinitialize_grid_margin();
                            }
                        }


                    });

                    $("#page_content").on("click",".delete",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        if ($(this).hasClass('group-action')){
                            let item_area = $(this).closest(".sub-category");
                            let account_id = item_area.attr("data-sub-category-id");

                            Models.deleter($http,$rootScope,"secondary_accounts",account_id,function (response) {
                                if (response.status){
                                    item_area.remove();
                                    Models.notify("Deleted");
                                    let index = Models.index_number($scope.data.secondary_accounts,'id',account_id);
                                    if (index !== -1){
                                        $scope.data.secondary_accounts.splice(index,1);
                                    }
                                    $scope.selected_account_type_tab_load();
                                }

                            });
                        }
                        else{
                            let item_area = $(this).closest(".grand-child");
                            let account_id = item_area.attr("data-grand-child-id");
                            Models.deleter($http,$rootScope,"accounts_heads",account_id,function (response) {
                                if (response.status){
                                    item_area.remove();
                                    Models.notify("Deleted");
                                }

                            });
                        }


                    });



                    $("#page_content").on("click",".edit-cancel-button",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let item_area = $(this).closest(".grand-child");
                        item_area.removeClass("active");
                        item_area.find(".edit-content-area").empty()
                    });
                    $("#page_content").on("click","#add_type",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let template = $(".add-type-form-template").html();
                        if (template !== undefined){
                            let output = Models.compiler(template,{
                                heading:"Add type"
                            });
                            Models.confirm_positive(output,function (modal) {
                                let other = {
                                    data:{
                                        parent_id:'start',
                                        business_type_id:$scope.business_type_id,
                                    },
                                    form_name:$(modal.dialog).find("form")
                                };

                                Models.request_sender($http,"post","add_map_source",function (data) {
                                    if (data.status){
                                        $scope.render_accounts();
                                        Models.notify("New type added");

                                    }
                                },["'account'"],other);
                            },function () {

                            },{
                                onModalShow:function (modal) {
                                    $(modal.dialog).addClass('content-modal');
                                    Models.init_requirement();

                                    // console.log($scope.business_type_id);
                                }
                            });
                        }
                    });

                    $("#page_content").on("click","#add_group",function (e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        let parent_id = $("#chart_of_accounts_tabs > li.uk-active:visible").attr("data-id");
                        let parent_name = $("#chart_of_accounts_tabs > li.uk-active:visible > a").text();

                        let template = $(".add-type-form-template").html();
                        if (template !== undefined){
                            let output = Models.compiler(template,{
                                heading: "Add group of "+ parent_name
                            });
                            Models.confirm_positive(output,function (modal) {
                                let other = {
                                    data:{
                                        parent_id:parent_id,
                                        business_type_id:$scope.business_type_id,
                                    },
                                    form_name:$(modal.dialog).find("form")
                                };

                                Models.request_sender($http,"post","add_map_source",function (data) {
                                    if (data.status){
                                        $scope.data.secondary_accounts.push(data.data);
                                        $scope.selected_account_type_tab_load();
                                        Models.notify("New group added");

                                    }
                                },["'account'"],other);
                            },function () {

                            },{
                                onModalShow:function (modal) {
                                    $(modal.dialog).addClass('content-modal');
                                    Models.init_requirement();

                                }
                            });
                        }
                    });


                    $("#page_content").on("submit",".edit-account-source-form",function (e) {
                        e.stopImmediatePropagation();
                        e.preventDefault();
                        let item_area = $(this).closest(".grand-child");

                        let before_data = item_area.find(".account-info").data("account_info");

                        let id = before_data.id;
                        let other = {
                            form_name:$(this),
                            data:{
                                id:id,
                                source_type:"account",
                                secondary_account_id:before_data.secondary_account_id,
                                business_type_id:$scope.business_type_id,
                                icon:before_data.source_icon,
                            }
                        };
                        Models.request_sender($http,"update","edit_map_source",function (response) {
                            if (response.status){
                                item_area.find(".account-info .account-name").html(response.data.name);
                                item_area.find(".account-info .account-comment").html(response.data.description);
                                item_area.find(".account-info").data("account_info",response.data);
                                // item_area.find(".account-info .account-comment").html(response.data.comment);
                                Models.notify("Changed has been saved");
                                $(".edit-account-source-form .edit-cancel-button").click();


                            }
                        },[],other);
                    });

                    $("#page_content").on("ifChecked ifUnchecked",".branch-bank-assign",function (e) {
                        e.stopImmediatePropagation();
                        let status = e.type === 'ifChecked' ? 1 : 0;

                        let item_area = $(this).closest(".grand-child");

                        let before_data = item_area.find(".account-info").data("account_info");

                        let id = item_area.attr('data-grand-child-id');
                        let other = {
                            data:{
                                id,
                                status
                            }
                        };
                        Models.request_sender($http,"update","branch_bank_assign",function (response) {
                            if (response.status){
                                Models.notify("Changed has been saved");
                            }
                        },[],other);
                    });

                    $scope.bank_type_initiate = function(){
                        Models.custom_selectize(".bank-type-selectize",{
                            onInitialize:function () {
                                let instance = this;
                                Models.get_bank_cash_types($http,$rootScope,function (types) {
                                    for (let item of types){
                                        instance.addOption({
                                            label:item.name,
                                            value:item.label
                                        });
                                    }
                                    if ($(instance.$input).attr("data-default-value") !== undefined){
                                        instance.setValue($(instance.$input).attr("data-default-value"));
                                    }
                                })
                            }
                        });
                    };

                    $scope.render_accounts = function(){

                        Models.request_sender($http,"get","settings_business_category",function (data) {
                            // console.log(data);
                            $scope.data = data;
                            if ($scope.data.primary_accounts.length){
                                let template = $(".chart-of-account-template").html();
                                if (template !== undefined){
                                    let i = 0;
                                    for (let item of $scope.data.primary_accounts) {
                                        $scope.data.primary_accounts[i].delete_switch = delete_switch;
                                        i++;
                                    }
                                    let output = Models.compiler(template,$scope.data.primary_accounts);
                                    $(".chart-of-accounts-content").html(output);

                                    if($scope.logged_user_type === 'system_designer' || $scope.settings_switch){
                                        $("#chart_of_accounts_tabs").prepend($(".initial-buttons-template").html() || '');

                                    }

                                    $("#chart_of_accounts_tabs li .uk-button-dropdown").click(function (e) {
                                        e.stopPropagation();
                                        e.preventDefault();
                                        let target = $(e.target).hasClass('type-action') ? $(e.target) : $(e.target).closest("a.type-action").length ? $(e.target).closest("a.type-action") : null;
                                        if (target && target.hasClass('edit')){
                                            let account_id = $(target).closest('li.type-tab').attr('data-id');

                                            Models.request_sender($http,"get",'primary_account_info',function (response) {

                                                if (response.id !== undefined){
                                                    response.heading = "Edit type";
                                                    let template = $(".add-type-form-template").html();
                                                    if (template !== undefined){
                                                        let output = Models.compiler(template,response);
                                                        Models.confirm_positive(output,function (modal) {
                                                            let other = {
                                                                data:{
                                                                    parent_id:0,
                                                                    id:account_id,
                                                                    business_type_id:$scope.business_type_id,
                                                                },
                                                                form_name:$(modal.dialog).find("form")
                                                            };

                                                            Models.request_sender($http,"update","edit_map_source",function (data) {
                                                                if (data.status){
                                                                    $scope.render_accounts();
                                                                    Models.notify("Type updated");

                                                                }
                                                            },["'account'"],other);
                                                        },function () {

                                                        },{
                                                            onModalShow:function (modal) {
                                                                $(modal.dialog).addClass('content-modal');
                                                                Models.init_requirement();

                                                            }
                                                        });
                                                    }
                                                }
                                            },[account_id]);

                                        }
                                        else if (target && target.hasClass('delete')){
                                            let account_id = $(target).closest('li.type-tab').attr('data-id');
                                            Models.deleter($http,$rootScope,'primary_accounts',account_id,function (response) {
                                                if (response.status){
                                                    Models.add_action(response);
                                                    if (target.hasClass('group-action')){
                                                        $scope.selected_account_type_tab_load();
                                                    }
                                                    if (target.hasClass('type-action')){
                                                        $scope.render_accounts();
                                                    }


                                                }
                                            })
                                        }

                                    });

                                    $("#chart_of_accounts_tabs").on("change.uk.tab",function (event,active_item) {
                                        let parent_id = $(active_item).attr("data-id");
                                        let document_type_option_id = $("#document_tabs > li.uk-active:visible").attr("data-document-type-id");

                                        let secondary_accounts = Models.filter_in_array($scope.data.secondary_accounts,{
                                            primary_account_id: parent_id
                                        },true);


                                        let i = 0;
                                        for (let item of secondary_accounts) {
                                            secondary_accounts[i].delete_switch = delete_switch;
                                            secondary_accounts[i].add_switch = Number(item.map_exist) || add_switch ? 1 : add_switch;
                                            i++;
                                        }

                                        let sub_category_template = $(".sub-category-template").html();
                                        if (sub_category_template !== undefined){
                                            let sub_category_output = Models.compiler(sub_category_template,secondary_accounts);
                                            $("#chart_of_accounts_content li[data-id='"+parent_id+"']").html(sub_category_output);


                                            for (let child of secondary_accounts){
                                                let parent_id = child.id;

                                                Models.request_sender($http,"get","account_source_childes",function (response) {

                                                    if (response.data !== undefined){

                                                        let grand_child_template = $(".grand-child-template").html();
                                                        if (grand_child_template !== undefined){

                                                            let i = 0;
                                                            for (let item of response.data) {
                                                                response.data[i].delete_switch = delete_switch;
                                                                i++;
                                                            }

                                                            let grand_child_output = Models.compiler(grand_child_template,response.data);
                                                            $("#chart_of_accounts_content .sub-category [data-id='"+parent_id+"']").html(grand_child_output);
                                                            for(let account of response.data){
                                                                let account_id = account.id;

                                                                let child_element = $("[data-grand-child-id='"+account_id+"']");
                                                                child_element.find(".account-info").data("account_info",account);

                                                            }
                                                            altair_md.checkbox_radio();

                                                        }




                                                    }
                                                    $scope.bank_type_initiate();
                                                },["'"+parent_id+"'"]);
                                            }

                                        }

                                        setTimeout(function () {
                                            if (!secondary_accounts.length){
                                                $("#chart_of_accounts_content > li.uk-active:visible").html(Models.compiler($(".empty-group-template").html(),{}));
                                            }
                                        },200)
                                    });


                                }
                            }
                            else{
                                $('.chart-of-accounts-content').html(Models.compiler($(".empty-type-template").html(),{id:$scope.data.id}));
                            }




                        },["'"+$scope.business_type_id+"'"]);

                    };
                    $scope.render_accounts();
                }
                else{
                    $location.path("chart-of-accounts/"+Models.software_setting_by_key("business_type_id",$rootScope));
                }

            });
        });
    });


}]);
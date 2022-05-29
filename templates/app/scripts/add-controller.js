app.register.controller("add_controller",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "";
    $scope.controller_type = undefined;
    $scope.access_menus_switch = 0;
    $scope.permission_parts_switch = 0;
    $scope.permission_parts_branches = 0;
    $scope.device_permission = 0;
    $scope.mpo_switch = 0;
    $scope.registration = 0;
    let page_name = Models.page_name($location);
    $scope.mpo_switch_on = function(){
        // assign territory selector
        let options = {
            type:"territory",
            class_name:".territory-chooser",
            multiple:true

        };
        Models.tag_chooser($http,$scope,function (element) {

        },options);
    };

    let controller_type = $routeParams.controller_type;

    if (controller_type === "admin"){
        $scope.page_title = "Add new admin";
    }
    else if(controller_type === "seller"){
        $scope.page_title = "Add new merchant";
    }
    else if(controller_type === "worker"){
        $scope.page_title = "Add new rider";
    }
    else if(controller_type === "system_designer"){
        $scope.page_title = "Add new system designer";
    }


    if(page_name === "customer-registration"){
        $scope.page_title = "Customer registration";
        $scope.controller_type = "customer_controller";
        controller_type = "customer_controller";
    }
    if(page_name === "merchant-registration"){
        $scope.page_title = "Merchant registration";
        $scope.controller_type = "seller";
        $scope.registration = 1;
        controller_type = "seller";
    }



    if ($scope.page_title !== ""){
        $scope.controller_type = controller_type;
    }

    Models.get_basic_info($http,$rootScope,function () {
        if ($scope.controller_type){

            if ($scope.controller_type === "admin"){
                $scope.access_menus_switch = 1;
                $scope.permission_parts_switch = 1;
                $scope.permission_branches_switch = 1;
                $scope.device_permission = 1;
            }
            else if ($scope.controller_type === "worker" || $scope.controller_type === "seller"){
                $scope.permission_branches_switch = 1;
            }


            if ($scope.registration){
                $scope.permission_branches_switch = 0;
            }


            // if multiple branch switch off . the branch selector hidden
            let multiple_branch_setting = Models.software_setting_by_key("multiple_branch",$rootScope);
            if (!multiple_branch_setting){
                $scope.permission_parts_switch = 0;
            }



            let enrole_other = {
                data:{

                }
            };
            if (page_name === 'customer-registration'){
                enrole_other.data.registration = true;
            }
            else if (page_name === 'merchant-registration'){
                enrole_other.data.registration = true;
            }

            Models.request_sender($http,"get","controller_enrol_basic_info",function (data) {
                // console.log(data);
                if (data.status){
                    let member_id = data.member_id;
                    $scope.member_id = member_id;
                    $scope.estimate_access_menus = Models.tree_maker(data.access_menus);
                    $scope.permission_parts = Models.tree_maker(data.permission_parts);
                    $scope.permission_branches = data.permission_branches;

                    if ($scope.controller_type === "admin"){
                        $timeout(function () {
                            Models.tree_script_loader(function () {
                                altair_tree.tree_a();
                                altair_tree.tree_a(".access-permission-parts");
                                altair_tree.tree_a(".access-permission-branches");
                            });

                        });
                    }
                    else if ($scope.controller_type === "worker" || $scope.controller_type === "seller"){
                        $timeout(function () {
                            if (!$scope.registration){
                                Models.tree_script_loader(function () {
                                    altair_tree.tree_a(".access-permission-branches");
                                });
                            }


                        });
                    }
                    Models.init_requirement();


                }

            },["'"+$scope.controller_type+"'"],enrole_other);

            /// let's work here for add information
            $timeout(function () {
                Models.init_requirement();
                Models.dropify();
                Models.dropify({
                    error: {
                        'minWidth': 'The image width is too small 50px min.',
                        'maxWidth': 'The image width is too big 50px max.',
                        'minHeight': 'The image height is too small 120px min).',
                        'maxHeight': 'The image height is too big 120px max.',
                    }
                },".signature-dropify");
                Models.dropify({
                    messages: {
                        'default': 'Upload',
                        'replace': '',
                        'remove':  'x',
                        'error':   'Ooops'
                    }
                },".profile-dropify");
                /// assign designation selector
                let options = {
                    type:"designation",
                    onChange:function (value,instance) {
                        let options = Models.get_list_from_selectize(instance);
                        let option_info = Models.custom_filter(options,"value",value);
                        if (option_info !== undefined){
                            let tag_name = option_info.label;
                            if (tag_name === "MPO"){
                                $scope.$applyAsync(function () {
                                    $scope.mpo_switch = 1;
                                });
                            }
                            else{
                                $scope.$applyAsync(function () {
                                    $scope.mpo_switch = 0;
                                });
                            }
                        }
                    }
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                // assign blood group selector
                options = {
                    type:"blood_group",
                    class_name:".blood-tag-chooser"

                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                let return_commission_field = function(instance,default_value){
                    let options = Models.get_list_from_selectize(instance);
                    for (let index in default_value){
                        let option = Models.filter_in_array(options,{
                            value:default_value[index]
                        });

                        if (option){
                            if (option.label === 'Delivery'){
                                $(".return-commission-field").removeClass("uk-hidden");
                                altair_uikit.reinitialize_grid_margin();
                                break;

                            }
                            else{
                                $(".return-commission-field").addClass("uk-hidden");
                                $("#return_commission").val(0);


                            }

                        }
                        else{
                            $(".return-commission-field").addClass("uk-hidden");
                            $("#return_commission").val(0);

                        }
                        Models.init_requirement();
                    }
                    if (!default_value.length){
                        $(".return-commission-field").addClass("uk-hidden");
                        $("#return_commission").val(0);
                    }



                };

                // assign department selector
                options = {
                    type:"department",
                    class_name:".department-tag-chooser",
                    multiple:true,
                    onChange:function (value,instance) {
                        return_commission_field(instance,value || []);

                    },
                    onInitialize:function (instance) {
                        return_commission_field(instance,[]);
                    },

                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                options = {
                    type:"courier_area",
                    class_name:".area-chooser",
                };
                if (controller_type === "customer_controller"){
                    options.editable = false;
                }
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                let weekly_calender = null;
                let weekly_calender_init = null;
                $(".login-schedule [data-switchery]").change(function () {
                    let status = $(this).prop("checked");
                    if (status){
                        if (!weekly_calender){
                            weekly_calender = Models.working_schedule_calendar_init();
                        }
                        if (!weekly_calender_init){
                            let calender_option = {};
                            weekly_calender_init = weekly_calender.init($(".scheduler").not(".jqs"),calender_option);
                        }

                        $(".schedule-container").removeClass("uk-hidden");
                    }
                    else{
                        $(".schedule-container").addClass("uk-hidden");
                    }

                });
                altair_uikit.reinitialize_grid_margin();


            });

            $scope.submit = function () {
                let others = {
                    form_name:".add-controller",
                    data:{}
                };
                others.data.login_schedule_switch = 0;
                others.data.login_schedule = "";
                if ($scope.registration){
                    others.data.registration = 1;
                }
                let login_schedule_switch = $(".login-schedule [data-switchery]").prop("checked");
                if (login_schedule_switch){
                    others.data.login_schedule_switch = 1;
                    if ($(".scheduler:visible").length){
                        let export_data = $(".scheduler").jqs('export');
                        let json_data = JSON.parse(export_data);
                        let readable_data = [];
                        for (let item of json_data){
                            let new_periods = [];
                            for (let period of item.periods){
                                let new_period = [period.start,period.end];
                                new_periods.push(new_period);
                            }
                            let new_schedule = {
                                day: item.day,
                                periods: new_periods
                            };
                            readable_data.push(new_schedule);
                        }

                        others.data.login_schedule = JSON.stringify(readable_data);
                    }

                }
                let tree = [];
                if ($scope.controller_type === "admin"){
                    tree = [
                        {
                            element_name:".tree-checkbox" ,
                            selected_name:"menu_ids[]" ,
                            active_name:"parent"
                        },
                        {
                            element_name: ".access-permission-parts",
                            selected_name: "permission_parts[]",
                            active_name: "parent"
                        },

                    ];
                }

                if ($scope.controller_type === "worker" || $scope.controller_type === "admin" || $scope.controller_type === "seller"){
                    // if multiple branch switch off . the branch selector hidden
                    if (!$scope.registration){
                        let multiple_branch_setting = Models.software_setting_by_key("multiple_branch",$rootScope);
                        if(multiple_branch_setting){
                            tree.push(
                                {
                                    element_name:".access-permission-branches" ,
                                    selected_name:"permission_branches[]" ,
                                    active_name:"parent"
                                }
                            );
                        }
                    }

                }
                others.fancy_tree = tree;


                let request_name = "add_controller";
                if ($scope.controller_type === "customer_controller"){
                    request_name = "customer_registration";
                }
                Models.request_sender($http,'post',request_name,function (data) {
                    // console.log(data);
                    if (data.status){

                        if ($scope.controller_type === "system_designer"){
                            $location.path("/login-info-helper");
                            Models.add_action(data,$location);
                        }
                        else if ($scope.registration){
                            $location.path("/registration-success");

                        }

                        else{
                            let url = "/handlers/"+$scope.controller_type;
                            Models.add_action(data,$location,url);
                        }

                    }

                },["'"+$scope.controller_type+"'"],others)
            };
        }
    })



}]);

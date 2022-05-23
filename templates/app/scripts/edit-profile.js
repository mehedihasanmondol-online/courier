// profile edit
app.register.controller("edit-profile",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Edit profile";
    $scope.designation_switch = 0;
    let ck_instance_1 = null;
    Models.get_basic_info($http,$rootScope,function () {
        let user_id = $routeParams.user_id;
        let member_id = "";
        let controller_type = Models.id_type_name(user_id,$rootScope);
        $scope.controller_type = controller_type;
        $scope.mpo_switch = 0;
        $scope.mpo_switch_on = function(){
            // assign territory selector
            options = {
                type:"territory",
                class_name:".territory-chooser",
                default_value:$scope.user.territory_ids,
                multiple:true

            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);
        };

        Models.request_sender($http,"get","controller_info",function (data) {

            $scope.user = data;
            $scope.user_type = Models.id_type_name($scope.user.user_id,$rootScope);
            if ($scope.user.login_schedule === ""){
                $scope.user.login_schedule = null;
            }
            $scope.name = data.name;
            $scope.member_id = data.member_id;
            member_id = data.member_id;
            // reformat joining date for date picker
            let joining_date = $scope.user.joining_date;
            let split = joining_date.split(" ");
            let date = split[0];
            $scope.user.joining_date = date;
            $timeout(function () {
                Models.init_requirement();
                $window.resize();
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
                    default_value:data.designation_id,
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                // assign blood group selector
                options = {
                    type:"blood_group",
                    class_name:".blood-tag-chooser",
                    default_value:data.blood_group_id

                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                // assign time per patient selector
                options = {
                    type:"time_per_patient",
                    class_name:".time-per-patient-chooser",
                    default_value:data.time_per_patient

                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);


                let return_commission_field = function(instance,default_value){
                    let options = Models.get_list_from_selectize(instance);
                    let option = Models.filter_in_array(options,{
                        value:default_value
                    });

                    if (option){
                        if (option.label === 'Delivery'){
                            $(".return-commission-field").removeClass("uk-hidden");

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


                };
                // assign department selector
                options = {
                    type:"department",
                    class_name:".department-tag-chooser",
                    default_value:data.department_id,
                    onChange:function (value,instance) {
                        return_commission_field(instance,value);

                    },
                    onInitialize:function (instance) {
                        return_commission_field(instance,data.department_id);
                    },


                };

                Models.tag_chooser($http,$scope,function (instance) {

                },options);

                if ($scope.user_type == "seller"){
                    let speciality_ids = [];
                    for(let item of $scope.user.specialities){
                        speciality_ids.push(item.speciality);
                    }
                    options = {
                        type:"speciality",
                        class_name:".speciality-chooser",
                        multiple:true,
                        default_value:speciality_ids
                    };
                    if (Models.logged_user_type($rootScope) === "seller"){
                        options.editable=false;
                    }

                    Models.tag_chooser($http,$scope,function (element) {

                    },options);
                }


                let weekly_calender = null;
                let weekly_calender_init = null;
                if (Number($scope.user.login_schedule_switch)){
                    $(".schedule-container").removeClass("uk-hidden");
                    weekly_calender = Models.working_schedule_calendar_init();
                    let schedule_data = $scope.user.login_schedule;
                    schedule_data = JSON.parse(schedule_data);
                    let calender_option = {};
                    if (schedule_data){
                        calender_option.data = schedule_data;
                    }
                    weekly_calender_init = weekly_calender.init($(".scheduler").not(".jqs"),calender_option);
                }
                $(".login-schedule [data-switchery]").change(function () {
                    let status = $(this).prop("checked");
                    if (status){
                        if (!weekly_calender){
                            weekly_calender = Models.working_schedule_calendar_init();
                        }
                        if (!weekly_calender_init){
                            let schedule_data = $scope.user.login_schedule;
                            schedule_data = JSON.parse(schedule_data);
                            let calender_option = {};
                            if (schedule_data){
                                calender_option.data = schedule_data;
                            }
                            weekly_calender_init = weekly_calender.init($(".scheduler").not(".jqs"),calender_option);
                        }

                        $(".schedule-container").removeClass("uk-hidden");
                    }
                    else{
                        $(".schedule-container").addClass("uk-hidden");
                    }

                });

                if ($("#description").length){
                    let editor = Models.ck_editor_init();
                    editor.init({
                        element:"description",
                        onInit:function (instance) {
                            ck_instance_1 = instance;
                        },
                    });
                }



            });
            if ($rootScope.basic_info.logged_user_id !== $scope.user.user_id){
                // access menu and permission parts switch on
                if ($scope.controller_type === "admin"){
                    $scope.access_menus_switch = 1;
                    $scope.permission_parts_switch = 1;
                    $scope.permission_branches_switch = 1;
                    $scope.designation_switch = 1;
                    if (Models.permission_of_part("reset_device_information",$rootScope)){
                        $scope.device_permission = 1;
                    }


                }
                else if ($scope.controller_type === "worker"){
                    $scope.permission_branches_switch = 1;
                    $scope.designation_switch = 1;
                }


                // if multiple branch switch off . the branch selector hidden
                let multiple_branch_setting = Models.software_setting_by_key("multiple_branch",$rootScope);
                if (!multiple_branch_setting){
                    $scope.permission_parts_switch = 0;
                }

                //get initial data for access menus and permission parts
                Models.request_sender($http,"get","controller_enrol_basic_info",function (data) {
                    if (data.status){
                        $scope.estimate_access_menus = Models.tree_maker(data.access_menus);
                        $scope.permission_parts = Models.tree_maker(data.permission_parts);
                        // console.log($scope.permission_parts);
                        $scope.permission_branches = data.permission_branches;
                        $timeout(function () {
                            Models.tree_script_loader(function () {
                                altair_tree.tree_a();
                                if ($scope.controller_type === "admin" || $scope.controller_type === "worker" || $scope.controller_type === "seller"){
                                    altair_tree.tree_a(".access-permission-branches");
                                    altair_tree.tree_a(".access-permission-parts");
                                    if ($scope.controller_type === "admin"){
                                        //// initial checked items for access menus
                                        let access_menus = $scope.user.access_menus;

                                        let tree = $(".tree-checkbox").fancytree("getTree");
                                        for (let x of access_menus) {
                                            let node = tree.getNodeByKey(x.value);
                                            if (node && !node.children){
                                                node.setSelected(true);
                                            }

                                        }

                                        //// initial checked items for permission parts
                                        let permission_parts = $scope.user.permission_parts;

                                        tree = $(".access-permission-parts").fancytree("getTree");
                                        for (let x of permission_parts) {
                                            let node = tree.getNodeByKey(x.value);
                                            if (node && !node.children){
                                                node.setSelected(true);
                                            }

                                        }

                                    }

                                    //// initial checked items for access menus
                                    let permission_branches = $scope.user.permission_branches;

                                    let tree = $(".access-permission-branches").fancytree("getTree");
                                    for (let x of permission_branches) {
                                        let node = tree.getNodeByKey(x.value);
                                        if (node && !node.children){
                                            node.setSelected(true);
                                        }

                                    }


                                }

                            });

                        });
                    }

                },["'"+$scope.controller_type+"'"]);
            }

        },["'"+user_id+"'"]);
        $scope.device_reset = function(user_id){
            Models.confirm(function () {
                Models.request_sender($http,"other","device_reset",function (response) {
                    if (response.status){
                        Models.notify("Device reset done");
                    }
                },["'"+user_id+"'"]);
            },"Are you sure? Reset device information.");

        };


        $scope.submit = function () {
            let others = {
                form_name:".edit-profile",
                data: {
                    user_id:user_id,
                    before_member_id: member_id,
                    before_password:$scope.user.password,
                    before_mobile:$scope.user.mobile,
                    before_image:$scope.user.image,
                    before_nid: $scope.user.nid,
                    before_signature: $scope.user.signature,
                    before_active: $scope.user.active,
                    before_designation: $scope.user.designation_id,
                    before_commission: $scope.user.commission,
                    before_login_schedule: "",
                    login_schedule: "",
                    edit:1,

                }
            };
            if ($scope.controller_type === "seller"){
                others.data.biography = ck_instance_1.getData()
            }
            if ($scope.user.login_schedule){
                others.data.login_schedule = $scope.user.login_schedule;
            }
            others.data.login_schedule_switch = 0;
            if ($rootScope.basic_info.logged_user_id !== $scope.user.user_id) {
                let tree = [];
                if ($scope.controller_type === "admin") {
                    tree = [
                        {
                            element_name: ".tree-checkbox",
                            selected_name: "menu_ids[]",
                            active_name: "parent"
                        },
                        {
                            element_name: ".access-permission-parts",
                            selected_name: "permission_parts[]",
                            active_name: "parent"
                        },

                    ];


                }
                else if ($scope.controller_type === "worker") {
                    tree = [

                    ];
                }

                // if ($scope.controller_type === "worker" || $scope.controller_type === "admin" || $scope.controller_type === "seller"){
                if ($scope.controller_type === "worker" || $scope.controller_type === "admin"){
                    // if multiple branch switch off . the branch selector hidden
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

                if (tree.length){
                    others.fancy_tree = tree;
                }


                others.data.login_schedule = "";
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
            }
            // console.log(others);
            // return;
            Models.request_sender($http,"update","edit_profile",function (data) {
                // console.log(data);
                if (data.status){
                    if (data.profile_info !== undefined){
                        $rootScope.basic_info.logged_user = data.profile_info;
                    }
                    let url = "/profile/"+data.member_id;
                    Models.add_action(data,$location,url);
                }
            },[],others);
        };
    });
}]);

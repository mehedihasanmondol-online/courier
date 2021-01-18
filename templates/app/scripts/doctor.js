// profile
app.register.controller("profile",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","controller_info",function (data) {
            $scope.user = data;
            // console.log(data);
            // reformat joining date for date picker
            let joining_date = $scope.user.joining_date;
            console.log(joining_date);
            let split = joining_date.split(" ");
            let date = split[0];
            $scope.user.joining_date = date;
            $scope.user_type = Models.id_type_name($scope.user.user_id,$rootScope);
            altair_uikit.reinitialize_grid_margin();
            Models.image_size_adjustment();
            $scope.book_appointment = function (e) {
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
                                    $scope.book_appointment(e);
                                    modal.hide();
                                },false);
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
                                                    $scope.book_appointment(e);
                                                    modal.hide();
                                                },false);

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
                                let options = {
                                    type:"courier_area",
                                    class_name:".area-chooser",
                                    editable:false
                                };
                                Models.tag_chooser($http,$scope,function (element) {

                                },options);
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

                                });

                                dialog.find("#order_login").on("change.uk.tab",function (event,active) {
                                    let tab_name = active.find("a").text();
                                });



                            }
                        },true);
                    }

                    return;
                }
                else{
                    let elem = $(e.target);
                    if (!elem.hasClass(".md-btn")){
                        elem = elem.closest(".md-btn");
                    }
                    let user_id = elem.attr("data-user-id");
                    let branch_id = elem.attr("data-branch-id");
                    let time_range = elem.attr("data-time-range");
                    let other = {
                        data:{
                            user_id:user_id,
                            branch_id:branch_id,
                            time_range:time_range
                        }
                    };
                    Models.request_sender($http,"get","get_appointment_frequencies",function (response) {
                        if (response.find_data !== undefined){

                            if (!response.find_data.length){
                                elem.addClass("disabled").text("Booked");
                            }
                            else{
                                let template = $(".appointment-template").html();
                                if (template !== undefined){
                                    let output = Models.compiler(template,{
                                        times:response.find_data
                                    });
                                    Models.confirm_positive(output,function (modal) {
                                        let dialog = $(modal.dialog);
                                        let active_button = dialog.find("button.uk-active");
                                        other.data.start_time = active_button.attr("data-start-time");
                                        other.data.end_time = active_button.attr("data-end-time");
                                        Models.request_sender($http,"post","set_appointment",function (response) {
                                            if (response.exist !== undefined){
                                                if (response.exist){
                                                    active_button.nextAll("button:not(.disabled):first").click();
                                                    active_button.addClass("disabled");
                                                }
                                            }
                                            if (response.status){
                                                Models.notify("We are successfully set your appointment");
                                                modal.hide();
                                                elem.addClass("disabled");
                                            }
                                        },[],other);
                                    },function () {

                                    },{},true);
                                }
                            }
                        }
                        else{
                            Models.notify("Times not found");
                        }

                    },[],other);
                }
            }

        },["'"+member_id+"'",true]);
    });
}]);

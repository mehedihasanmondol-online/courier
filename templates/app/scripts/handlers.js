// controller list
app.register.controller("controllers-contact-list",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.limit = '50';
    $scope.total = 0;
    $scope.skip = 0;
    $scope.query_data = {};
    $scope.collection_name = "controllers";
    $scope.rows = [];
    $scope.all_switch = 1;
    $scope.admin_switch = 0;
    $scope.seller_switch = 0;
    $scope.worker_switch = 0;
    $scope.customer_controller_switch = 0;
    $scope.system_designer_switch = 0;
    $scope.all_switch_off = function(){
        $scope.all_switch = 0;
        $scope.admin_switch = 0;
        $scope.seller_switch = 0;
        $scope.worker_switch = 0;
        $scope.system_designer_switch = 0;
        $scope.customer_controller_switch = 0;
    };

    let controller_type = $routeParams.controller_type;
    let speciality = $routeParams.speciality;
    $scope.controller_type = controller_type;
    $scope.speciality = speciality;
    $scope.more_link = 0;

    if (speciality === undefined){
        $scope.speciality = 0;
    }
    if (controller_type === undefined){
        $scope.all_switch_off();
        $scope.all_switch = 1;
    }

    else if(controller_type === "admin"){
        $scope.all_switch_off();
        $scope.admin_switch = 1;
    }
    else if(controller_type === "seller"){
        $scope.all_switch_off();
        $scope.seller_switch = 1;
    }
    else if(controller_type === "worker"){
        $scope.all_switch_off();
        $scope.worker_switch = 1;
    }
    else if(controller_type === "system_designer"){
        $scope.all_switch_off();
        $scope.system_designer_switch = 1;
    }
    else if(controller_type === "customer_controller"){
        $scope.all_switch_off();
        $scope.customer_controller_switch = 1;
    }

    let page_name = Models.page_name($location);
    if (page_name === "home" || page_name === "index" || page_name === "") {
        page_name = "home";
    }

    if (page_name === "doctors" || page_name === "home"){
        controller_type = "seller";
        $scope.controller_type = "seller";
        $scope.page_title = "Doctors";
        if (page_name === "home"){
            $scope.page_title = "Popular doctors";
            $scope.more_link = 1;
        }
    }


    $scope.top_specialities = [];
    $scope.specialities = [];
    Models.get_basic_info($http,$rootScope,function (data) {
        if (page_name !== "home"){
            Models.request_sender($http,"get","specialities",function (response) {
                if (response.find_data !== undefined){
                    let specialities = response.find_data.sort((a, b)=> a.total - b.total);
                    let i = 1;
                    for (let item of specialities){
                        $scope.top_specialities.push(item);
                        if (i > 10){
                            break;
                        }
                        i++;
                    }
                    for (let item of $scope.top_specialities){
                        let index = Models.index_number(specialities,"id",item.id);
                        if (index !== -1){
                            specialities.splice(index,1);
                        }
                    }
                    $scope.specialities = specialities;
                }
                $timeout(function () {
                    if (page_name === "doctors"){
                        if ($scope.speciality){
                            $("#contact_list_filter li").removeClass("uk-active");
                            $("#contact_list_filter li[data-id='"+$scope.speciality+"'").addClass("uk-active");
                        }
                    }
                });

            });
        }
        else{
            $(".doctors").addClass("uk-hidden")
        }


        $scope.query_data.sql = "";
        $scope.query_data.sql_data = {};
        $scope.query_data.speciality = $scope.speciality;
        $scope.query_data.controller_type = $scope.controller_type;
        if (page_name === "home"){
            $scope.limit = 10;
        }

        if (page_name === "doctors" || page_name === "home"){
            $scope.query_data.popular_doctors = true;
        }

        $scope.contact_list_init = function(){
            Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                $timeout(function () {
                    if (page_name !== "home"){
                        Models.scroll_finish(".handlers",function () {
                            $scope.$apply(function () {
                                $scope.contact_list_load(function () {
                                });
                            });
                        });
                    }


                });
            })
        };
        $scope.contact_list_load = function(call_back=function () {}){
            Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                call_back(data);
            })
        };
        Models.total_counter($http,$scope,function (data) {
            // console.log(data);
            $scope.total = data.total;
            $scope.contact_list_init();
        });

        $timeout(function () {
            Models.init_requirement();
        });

        $scope.search_value = "";
        let joining = 0;
        $scope.search = function () {
            $scope.query_data.keyword = $scope.search_value;
            $scope.rows = [];
            $scope.skip = 0;
            $scope.contact_list_load();

        };
        $scope.delete = function (id) {
            Models.deleter($http,$rootScope,$scope.collection_name,id,function (data) {
                if (data.status){
                    let index = Models.index_number($scope.rows,"id",id);
                    if (index !==-1){
                        $scope.rows.splice(index, 1);
                    }
                }
                // console.log(data);
            })

        };
        $scope.activate = function (user_id,$event) {
            let target = $event.target;
            let user_elem = $(target).closest(".md-card");
            Models.request_sender($http,"other","activate_as_worker",function (data) {
                if (data.status){
                    let activate_worker = data.activate_worker;
                    $rootScope.basic_info.activate_worker = activate_worker;
                    Models.notify("Activated.");
                    $("body").click();
                    /// deactivate before user
                    $(".active-worker").removeClass("active-worker");
                    user_elem.addClass("active-worker");
                }
            },["'"+user_id+"'"]);
        };

        $scope.export = function () {
            let prefix = $("#contact_list_filter li.uk-active a").text();
            let options = {
                table_name:"controllers",
                data:{},
                sql:$scope.query_data.sql,
                sql_data:$scope.query_data.sql_data,
                data:{
                    prefix: prefix
                }
            };

            Models.export_data_from_data_table($http,options);
        }
    });


}]);

// notifications
app.register.controller("notifications",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let notification_type = $routeParams.type;
    if (notification_type === undefined){
        notification_type = "self";
    }
    else if(notification_type !== "other"){
        notification_type = "self";
    }


    Models.get_basic_info($http,$rootScope,function () {
        $(".notification-bar [data-type='"+notification_type+"']").addClass("uk-active");
        $(".notification-bar .md-btn-group button").click(function () {
            let click_type = $(this).attr("data-type");
            let active_type = $(".notification-bar .md-btn-group button.uk-active").attr("data-type");
            if (active_type !== click_type){
                let url = "/notifications/"+click_type;
                $scope.$apply(function (){
                    $location.path(url);
                });
            }
        });
        let logged_user = Models.logged_user($rootScope);
        if (logged_user){
            // get unread notifications
            if (!Models.is_main_domain($rootScope)){
                $(".notification-bar .md-btn-group button").removeClass("uk-hidden");
                $rootScope.notification_informer($http);
            }

            let logged_user_id = logged_user.user_id;
            let designation = logged_user.designation;
            /// mailbox init
            let mailbox_instance = Models.mailbox_init();
            mailbox_instance.init({
                mailbox_2:false,
                onExpand:function (element) {
                    if (element.hasClass("unread")){
                        let notification_id = element.attr("data-id");
                        Models.request_sender($http,"update","read_notification",function (response) {
                            if (response.status){
                                element.removeClass("unread");

                                // get unread notifications
                                $rootScope.notification_informer($http);
                            }
                        },["'"+notification_id+"'",true]);
                    }

                }
            });
            //// mails
            $scope.limit = '50';
            $scope.total = 0;
            $scope.skip = 0;
            $scope.query_data = {

            };
            if(notification_type === "other"){
                $scope.query_data.from_main_db = true;
            }
            $scope.collection_name = "notifications";
            $scope.rows = [];
            $scope.contact_list_init = function(){
                Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                    $timeout(function () {
                        // altair_helpers.hierarchical_slide();
                        Models.init_requirement();
                        Models.scroll_finish(".notifications",function () {
                            $scope.$apply(function () {
                                $scope.contact_list_load(function () {
                                });
                            });
                        });

                    });
                })
            };
            $scope.contact_list_load = function(call_back=function () {}){
                Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                    call_back(data);
                    $timeout(function () {
                        Models.init_requirement();
                    });
                })
            };
            Models.total_counter($http,$scope,function (data) {
                $scope.total = data.total;
                $scope.contact_list_init();
            });

            $timeout(function () {
                Models.init_requirement();
            });

            $scope.search_value = "";
            let joining = 0;
            $scope.search = function () {
                if ($scope.search_value.length >= 0){
                    let search_sql = "";
                    let search_sql_data = {};
                    if (sql === ""){
                        if (!joining){
                            search_sql = "where name like :name";
                        }
                        search_sql_data[":name"] = "%"+$scope.search_value+"%";
                    }
                    else{
                        if (!joining){
                            search_sql = " and name like :name";
                        }
                        search_sql_data[":name"] = "%"+$scope.search_value+"%";
                    }
                    joining = 1;
                    sql = sql+search_sql;
                    Object.assign(sql_data,search_sql_data);
                    $scope.query_data.sql = sql;
                    $scope.query_data.sql_data = sql_data;
                    $scope.rows = [];
                    $scope.skip = 0;
                    $scope.contact_list_load();
                }

            };
            $scope.delete = function (id) {
                Models.confirm(function () {
                    Models.deleter($http,"notices",id,function (data) {
                        if (data.status){
                            let index = Models.index_number($scope.rows,"id",id);
                            if (index !==-1){
                                $scope.rows.splice(index, 1);
                            }
                        }
                        // console.log(data);
                    })
                });

            };
            $scope.delete_all = function () {
                let data_list = [];
                $(".md-card-list li").each(function () {
                    let element = $(this);
                    let prop = element.find("[name='mark']").prop("checked");
                    if (prop !== undefined){
                        if (prop){
                            let id = element.attr("data-id");
                            data_list.push({
                                name:"ids[]",
                                value:id
                            });
                        }

                    }


                });
                if (data_list.length){
                    Models.confirm(function () {
                        let other = {};
                        other.data_list = data_list;
                        Models.request_sender($http,"other","marked_notice_delete",function (response) {
                            if (response.status){
                                for(let item of data_list){
                                    let id = item.value;
                                    let index = Models.index_number($scope.rows,"id",id);
                                    if (index !==-1){
                                        $scope.rows.splice(index, 1);
                                    }
                                }
                                Models.notify("Delete done");
                            }
                            else{
                                Models.notify("Delete failed");
                            }
                        },[],other);
                    });
                }
                else{
                    Models.notify("At least one item required");
                }


            };
        }

    });

    $scope.submit = function () {
        let other_data = {
            form_name:".notice",
        };

        Models.request_sender($http,'post',"send_notice",function (data) {
            if (data.status){
                Models.notify("Done");
                if (data.data !== undefined){
                    for (let notice of data.data){
                        $scope.rows.unshift(notice);
                    }
                    $timeout(function () {
                        Models.init_requirement();
                    });
                }
                else{
                    Models.notify("New data retrieve failed");
                }

            }
            else{
                Models.notify("Failed");
            }
            $(".uk-modal-close").click();

        },[],other_data)
    };

}]);

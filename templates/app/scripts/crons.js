// crons
app.register.controller("crons",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        $scope.cron_types = Models.cron_types($rootScope);
        $scope.url_start = "/crons";
        $scope.active = "recurring_service";
        $scope.title = "";
        $scope.error = 0;
        if ($scope.cron_types){
            if ($routeParams.cron_type !== undefined){
                $scope.active = $routeParams.cron_type;
            }
            else{
                let page = Models.page_name($location,[2]);
                $location.path("/" + page + "/" + $scope.active);
                return;
            }
            let cron_info = Models.filter_in_array($scope.cron_types,{label:$scope.active});
            if (cron_info){
                $scope.title = cron_info.name;
            }
            $timeout(function () {
                $(".page_aside_inner [data-type='"+$scope.active+"']").addClass("uk-active");
                Models.cron_user($http,$routeParams.company_id,function (company_id,software_info) {
                    let cron_switch = 0;
                    if (company_id){
                        $scope.url_start = "crons/"+$routeParams.company_id;
                    }
                    let software_switch_value = software_info[$scope.active];
                    if (software_switch_value !== undefined){
                        cron_switch = software_switch_value;
                    }
                    let switch_element = $("#switch");
                    if (cron_switch){
                        switch_element.iCheck("check");
                    }

                    let mailbox_instance = Models.mailbox_init();
                    mailbox_instance.init({});
                    // mails
                    $scope.limit = '50';
                    $scope.total = 0;
                    $scope.skip = 0;
                    $scope.query_data = {};
                    $scope.collection_name = "cron_reports";
                    $scope.rows = [];
                    let sql = "" +
                        "where cron_reports.user_id = :user_id and cron_reports.cron_type = :cron_type ";
                    let sql_user_id = "";
                    if (company_id){
                        sql_user_id = company_id;
                    }
                    let sql_data = {
                        ":user_id": sql_user_id,
                        ":cron_type": $scope.active,
                    };
                    $scope.query_data.sql = sql;
                    $scope.query_data.sql_data = sql_data;
                    // $scope.query_data.columns = "notices.*,institutes.name as receiver_name,institutes.logo as receiver_image," +
                    //     "concat(extract(day from notices.time),' ',MONTHNAME(notices.time)) as time_string";
                    //
                    $scope.contact_list_init = function(){
                        Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                            // console.log(data);
                            $timeout(function () {
                                // altair_helpers.hierarchical_slide();
                                Models.init_requirement();
                                Models.scroll_finish(".uk-overflow-container",function () {
                                    $scope.$apply(function () {
                                        $scope.contact_list_load(function () {
                                        });
                                    });
                                },false);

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
                        /// total error count for crons with above condition
                        $scope.query_data.error_count = true;
                        Models.total_counter($http,$scope,function (error_data) {
                            $scope.error = Number(error_data.total);
                            delete $scope.query_data.error_count;

                            $scope.contact_list_init();
                        });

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
                    switch_element.on("ifChecked",function () {
                        let other = {
                            data:{
                                type: "software_"+$scope.active,
                                value: 1,
                            }
                        };
                        if (company_id){
                            other.data.customer_settings = true;
                            other.data.customer_id = company_id;
                        }
                        switch_element.iCheck("disable");
                        Models.request_sender($http,"update","software_info_update",function (data) {
                            if (data.status){
                                Models.notify("Switch on");

                            }
                            else{
                                Models.notify("Change failed");
                            }
                            switch_element.iCheck("enable");
                        },[],other);
                    });

                    switch_element.on("ifUnchecked",function () {
                        let other = {
                            data:{
                                type: "software_"+$scope.active,
                                value: 0,
                            }
                        };
                        if (company_id){
                            other.data.customer_settings = true;
                            other.data.customer_id = company_id;
                        }
                        switch_element.iCheck("disable");
                        Models.request_sender($http,"update","software_info_update",function (data) {
                            if (data.status){
                                Models.notify("Switch off");

                            }
                            else{
                                Models.notify("Change failed");
                            }
                            switch_element.iCheck("enable");
                        },[],other);
                    });
                    $scope.solve = function ($event,report_id) {
                        let target_elem = $(event.target);
                        Models.small_loading(target_elem);
                        Models.request_sender($http,"update","cron_error_solve",function (data) {
                            if (data.status){
                                Models.small_loading(target_elem, 0, "Done");
                                let row_index = Models.index_number($scope.rows,"id",report_id);
                                if (row_index !== -1){
                                    $scope.rows[row_index].status = 1;
                                    $scope.rows[row_index].fail_case = 1;
                                    $scope.rows[row_index].solutioner = data.solutioner;
                                }

                            }
                            else{
                                Models.small_loading(target_elem, 0, "Failed");
                            }
                        },["'"+report_id+"'"]);
                    }

                });
            });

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

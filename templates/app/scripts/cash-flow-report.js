//cash flow report
app.register.controller("cash_flow_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;

    Models.handlebars_resource(function () {
        Models.script_load("static/app/assets/js/ng-functions/account_report.js",function () {
            $scope.$applyAsync(function () {
                Models.get_basic_info($http,$rootScope,function () {
                    $scope.update_report = function(){
                        $scope.report_switch = 0;
                        let other = {
                            form_name:".report-form"
                        };
                        Models.request_sender($http,"get","cash_flow_report_data",function (response) {
                            // console.log(response);
                            if (response.status){
                                $scope.report_info = response.report_info;
                                $scope.print_time = response.print_time;
                                $scope.details = response.data;
                                $scope.equation = response.equation;
                                $scope.date_range_string = response.date_range_string;


                            }
                            $scope.report_switch = 1;
                            $timeout(function () {
                                /// cash inflow outflow template output
                                let summery_template = $(".summery-view-template.in-out-flow").html();
                                if (summery_template !== undefined){
                                    let summery_output = Models.compiler(summery_template,{
                                        summery:$scope.details,
                                        currency:$rootScope.currency,
                                        start_date:response.start_date,
                                        end_date:response.end_date,
                                    });
                                    $(".summary.in-out-flow table tbody").html(summery_output);
                                }

                                let details_template = $(".details-view-template.in-out-flow").html();
                                if (details_template !== undefined){
                                    let details_output = Models.compiler(details_template,{
                                        details:$scope.details,
                                        currency:$rootScope.currency,
                                        start_date:response.start_date,
                                        end_date:response.end_date,
                                        branch_id:response.branch_id,
                                        report_type:response.report_type,
                                    });
                                    $(".details.in-out-flow table tbody").html(details_output);
                                }
                                /// overview template output
                                let overview_summery_template = $(".summery-view-template.overview").html();
                                if (overview_summery_template !== undefined){
                                    let overview_summery_output = Models.compiler(overview_summery_template,{
                                        equation:$scope.equation,
                                        currency:$rootScope.currency,
                                        start_date:response.start_date,
                                        end_date:response.end_date,
                                    });
                                    $(".summary.overview table tbody").html(overview_summery_output);
                                }

                                let overview_details_template = $(".details-view-template.overview").html();
                                if (overview_details_template !== undefined){
                                    let overview_details_output = Models.compiler(overview_details_template,{
                                        equation:$scope.equation,
                                        currency:$rootScope.currency,
                                        start_date:response.start_date,
                                        end_date:response.end_date,
                                        branch_id:response.branch_id,
                                        report_type:response.report_type,
                                    });
                                    $(".details.overview table tbody").html(overview_details_output);
                                }



                                let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                                $("."+report_view_type).removeClass("uk-hidden");
                            });
                        },[],other);
                    };
                    $scope.export_as_excel = function(){
                        let other = {
                            form_name:".report-form"
                        };
                        Models.request_sender($http,"get","cash_flow_report_data",function (response) {
                            if (response.status){
                                Models.file_downloader($http,response,function () {

                                });
                            }
                        },[true],other);

                    };
                    $scope.start_date = moment().format("YYYY-MM-DD");
                    $scope.end_date = $scope.start_date;

                    Models.request_sender($http,"get","ending_balance_dates",function (response) {
                        if (response.status){
                            $scope.date_range_start_date = response.data.start_date;
                            $scope.date_range_end_date = response.data.end_date;
                        }
                        Models.transaction_method_selectize({});

                        Models.branch_finder($http,$rootScope,{
                            element:".report-branch-selectize",
                            onInitialize:function (instance) {
                                instance.addOption({
                                    label:"All branch",
                                    name:"All branch",
                                    address:"",
                                    value:"all",
                                });

                                // instance.setValue('all')
                                instance.setValue(Models.logged_branch_id($rootScope));
                            }
                        });

                        Models.date_shortcut_of_report(function () {
                            let required_data = {};
                            $scope.update_report(function () {

                            },required_data);
                        },{
                            start_date:response.data.start_date,
                            end_date:response.data.end_date,
                            default_value:'Today'
                        });
                        Models.init_requirement();
                    });



                    $("#page_content").on("click",".report-view-type button",function () {
                        let report_view_type = $(this).attr("data-type");
                        $(".summary,.details").addClass("uk-hidden");
                        $("."+report_view_type).removeClass("uk-hidden");

                    });

                });
            });
        });

    });

}]);
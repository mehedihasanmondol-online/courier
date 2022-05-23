// profit and loss report
app.register.controller("profit_and_loss_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let branch_id = $routeParams.branch_id;

    Models.script_load("static/app/assets/js/ng-functions/account_report.js",function () {
        $scope.$applyAsync(function () {
            Models.get_basic_info($http,$rootScope,function () {

                $scope.update_report = function(call_back = function () {},default_data = {}){
                    $scope.report_switch = 0;
                    let other = {
                        form_name:".report-form"
                    };
                    let required_data = {};
                    Object.assign(required_data,default_data);
                    other.data = required_data;
                    Models.request_sender($http,"get","profit_and_loss_report_data",function (response) {
                        // console.log(response);
                        if (response.status){
                            $scope.equation = response.data;
                            $scope.details = response.details;
                            $scope.date_range_string = response.date_range_string;
                            $scope.start_date = response.start_date;
                            $scope.end_date = response.end_date;
                            $scope.report_type = response.report_type;
                            $scope.branch_id = response.branch_id;
                            $scope.report_info = response.report_info;
                            $scope.print_time = response.print_time;
                        }
                        $scope.report_switch = 1;
                        $timeout(function () {
                            let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                            $("."+report_view_type).removeClass("uk-hidden");
                        });
                        call_back();
                    },[],other);
                };
                $scope.export_as_excel = function(){
                    let other = {
                        form_name:".report-form"
                    };
                    Models.request_sender($http,"get","profit_and_loss_report_data",function (response) {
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

}]);
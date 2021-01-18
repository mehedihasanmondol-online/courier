// income by customer report
app.register.controller("income_expense_by_user_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let page_name = Models.page_name($location);
    let report_type = "income";
    $scope.page_title = "Income by customer";
    if (page_name === "expense-by-vendor-report"){
        report_type = "expense";
        $scope.page_title = "Expense by vendor";
    }
    $scope.type = report_type;

    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","income_expense_by_user_report",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.rows = response.rows;
                    $scope.grand_total_income = response.grand_total_income;
                    $scope.grand_total_paid_income = response.grand_total_paid_income;
                    $scope.start_date = response.start_date;
                    $scope.end_date = response.end_date;
                }
                $scope.report_switch = 1;
            },["'"+report_type+"'"],other);
        };
        Models.init_requirement();
        Models.custom_selectize(".report-branch-selectize",{
            onInitialize:function () {
                let instance = this;
                Models.get_branches($http,$rootScope,function (branches) {
                    for(let branch of branches){
                        instance.addOption({
                            value:branch.branch_id,
                            label:branch.name
                        });
                    }
                    let logged_branch = Models.logged_branch_id($rootScope);
                    instance.setValue(logged_branch);
                });
                instance.addOption({
                    label:"All branch",
                    value:"all"
                });
            }
        });
        Models.date_shortcut_of_report(function () {
            $scope.update_report();
        });

    });
}]);

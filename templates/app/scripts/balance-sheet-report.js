//balance sheet report
app.register.controller("balance_sheet_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","balance_sheet_report_data",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.summery = response.summery;
                    $scope.details = response.details;
                    $scope.equation = response.equation;
                    $scope.date_range_string = response.date_range_string;


                }
                $scope.report_switch = 1;
                $timeout(function () {
                    let summery_template = $(".summery-view-template").html();
                    if (summery_template !== undefined){
                        let summery_output = Models.compiler(summery_template,{
                            summery:$scope.summery,
                            currency:$rootScope.currency
                        });
                        $(".summary table tbody").html(summery_output);
                    }

                    let details_template = $(".details-view-template").html();
                    if (details_template !== undefined){
                        let details_output = Models.compiler(details_template,{
                            details:$scope.summery,
                            currency:$rootScope.currency,
                            start_date:response.start_date,
                            end_date:response.end_date,
                            branch_id:response.branch_id,
                            report_type:response.report_type,
                        });
                        $(".details table tbody").html(details_output);
                    }


                    let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                    $("."+report_view_type).removeClass("uk-hidden");
                });
            },[],other);
        };
        Models.init_requirement();
        Models.custom_selectize(".report-type-selectize",{
            options:[
                {
                    label:"Accural (Paid and unpaid)",
                    value:"accural_paid_unpaid"
                },
                {
                    label:"Cash and cash equivalents",
                    value:"cash_equivalent"
                },
                {
                    label:"Cash only",
                    value:"cash_only"
                },


            ],
            onInitialize:function () {
                this.setValue("accural_paid_unpaid");
            }
        });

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
        },"This month");


        $("#page_content").on("click",".report-view-type button",function () {
            let report_view_type = $(this).attr("data-type");
            $(".summary,.details").addClass("uk-hidden");
            $("."+report_view_type).removeClass("uk-hidden");

        });

    });
}]);

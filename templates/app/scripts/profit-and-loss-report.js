// profit and loss report
app.register.controller("profit_and_loss_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let branch_id = $routeParams.branch_id;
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
                    $scope.equation = response.equation;
                    $scope.details = response.details;
                    $scope.date_range_string = response.date_range_string;
                    $scope.start_date = response.start_date;
                    $scope.end_date = response.end_date;
                    $scope.report_type = response.report_type;
                    $scope.branch_id = response.branch_id;
                }
                $scope.report_switch = 1;
                $timeout(function () {
                    let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                    $("."+report_view_type).removeClass("uk-hidden");
                });
                call_back();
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
            let required_data = {};
            let report_type_selectize = $(".report-type-selectize").get(0).selectize;
            let date_shortcut_selectize = $(".date-shortcut-selectize").get(0).selectize;
            let branch_selectize = $(".report-branch-selectize").get(0).selectize;
            let date_shortcut_options = Models.get_list_from_selectize(date_shortcut_selectize);

            if (report_type !== undefined){
                report_type_selectize.setValue(report_type);
                required_data.report_type = report_type;
            }
            if (start_date !== undefined){
                $("[name='start_date']").val(start_date);
                required_data.start_date = start_date;
            }
            if (end_date !== undefined){
                $("[name='end_date']").val(end_date);
                required_data.end_date = end_date;
            }
            let shortcut_option = Models.filter_in_array(date_shortcut_options,{
                start_date:start_date,
                end_date:end_date,
            });
            if (shortcut_option){
                date_shortcut_selectize.setValue(shortcut_option.value,"silent");
            }
            else if(start_date !== undefined || end_date !== undefined){
                date_shortcut_selectize.setValue("Custom","silent");
            }

            if (branch_id !== undefined){
                branch_selectize.setValue(branch_id);
                required_data.branch_id = branch_id;
            }


            $scope.update_report(function () {

            },required_data);
        },"This month");


        $("#page_content").on("click",".report-view-type button",function () {
            let report_view_type = $(this).attr("data-type");
            $(".summary,.details").addClass("uk-hidden");
            $("."+report_view_type).removeClass("uk-hidden");

        });

    });
}]);

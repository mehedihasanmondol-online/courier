// cash_book report
app.register.controller("cash_book_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let user_id = $routeParams.user_id;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let account_id = $routeParams.account_id;
    let branch_id = $routeParams.branch_id;

    Models.handlebars_resource(function () {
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
                        Models.request_sender($http,"get","cash_book_report",function (response) {
                            // console.log(response);
                            if (response.status){
                                $scope.report_data = response.data;
                                $scope.report_info = response.report_info;
                                $scope.print_time = response.print_time;
                                $scope.other_data = {
                                    start_date:response.start_date,
                                    end_date:response.end_date,

                                };
                                $scope.calculation = response.calculation;

                            }
                            $scope.report_switch = 1;

                            call_back();
                        },[],other);
                    };
                    $scope.export_as_excel = function(){
                        let other = {
                            form_name:".report-form"
                        };
                        Models.request_sender($http,"get","cash_book_report",function (response) {
                            // console.log(response)
                            if (response.status){
                                Models.file_downloader($http,response,function () {

                                });
                            }
                        },[true],other);

                    };
                    Models.request_sender($http,"get","ending_balance_dates",function (response) {
                        if (response.status) {
                            $scope.date_range_start_date = response.data.start_date;
                            $scope.date_range_end_date = response.data.end_date;
                        }

                        Models.request_sender($http,"get","accounts_types_data",function (accounts_types_response) {


                            Models.custom_selectize(".accounts-type-selectize",{
                                optgroupField:"grand_parent_name",
                                searchField:["label","grand_parent_name"],
                                options:[

                                ],

                            });


                            Models.custom_selectize(".bank-type-selectize",{
                                onInitialize:function () {
                                    let instance = this;
                                    Models.get_bank_cash_types($http,$rootScope,function (types) {
                                        for (let item of types){
                                            instance.addOption({
                                                label:item.name,
                                                value:item.label
                                            });
                                        }

                                        if ($(instance.$input).attr("data-default-value") !== undefined){
                                            instance.setValue($(instance.$input).attr("data-default-value"));
                                        }
                                    });
                                },
                                onChange:function (value) {
                                    let account_type_instance = Models.get_selectize_instance(".accounts-type-selectize");
                                    if (account_type_instance){
                                        account_type_instance.clearOptions();
                                        account_type_instance.clearOptions();
                                        if (accounts_types_response.data !== undefined){
                                            let groups = ["All accounts"];
                                            for (let item_info of accounts_types_response.data){
                                                if (item_info.bank_type === value){
                                                    let new_option = {
                                                        label:item_info.name,
                                                        value:item_info.id,
                                                        grand_parent_name:item_info.grand_parent_name,

                                                    };
                                                    account_type_instance.addOption(new_option);
                                                    groups.push(item_info.grand_parent_name);
                                                }


                                            }
                                            groups = Models.unique_array(groups);
                                            for (let group_name of groups){
                                                account_type_instance.addOptionGroup(group_name,{
                                                    value:group_name,
                                                    label:group_name,
                                                });
                                            }
                                            account_type_instance.setValue("all");

                                        }
                                    }

                                }

                            });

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
                                    if (branch_id !== undefined){
                                        instance.setValue(branch_id);
                                    }

                                }
                            });

                            Models.date_shortcut_of_report(function (instance) {
                                let required_data = {};
                                let date_shortcut_options = Models.get_list_from_selectize(instance);
                                if (user_id !== undefined){
                                    required_data.user_id = user_id;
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
                                    instance.setValue(shortcut_option.value,"silent");
                                }
                                else if(start_date !== undefined || end_date !== undefined){
                                    instance.setValue("Custom","silent");
                                }

                                if (account_id !== undefined){
                                    required_data.accounts_id = account_id;
                                }
                                if (branch_id !== undefined){
                                    required_data.branch_id = branch_id;
                                }

                                $scope.update_report(function () {

                                },required_data);
                            },{
                                start_date:response.data.start_date,
                                end_date:response.data.end_date,
                                default_value:'Today'
                            });
                            Models.init_requirement();


                        },
                            ["'"+Models.software_setting_by_key('business_type_id',$rootScope)+"'"]);
                    });
                });
            });
        });

    });

}]);
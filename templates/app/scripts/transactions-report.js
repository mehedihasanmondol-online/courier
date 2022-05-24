// transactions report
app.register.controller("transactions_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let user_id = $routeParams.user_id;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let account_id = $routeParams.account_id;
    let branch_id = $routeParams.branch_id;

    $scope.accounts_type = 1;
    $scope.transaction_method = 1;
    $scope.item = 0;
    $scope.report_tag = "";

    $scope.page_name = Models.page_name($location);
    if ($scope.page_name === 'sales-report'){
        $scope.transaction_method = 0;
        $scope.accounts_type = 0;
        $scope.item = 1;
        $scope.report_tag = "sale";
    }
    $scope.page_title = Models.readable_text(Models.page_name($location));

    Models.handlebars_resource(function () {
        Models.item_resource(function () {
            Models.script_load("static/app/assets/js/ng-functions/account_report.js",function () {
                $scope.$applyAsync(function () {
                    Models.get_basic_info($http,$rootScope,function () {
                        $scope.request_pending = 0;
                        $scope.item_additional_fields = Models.software_setting_by_key('item_additional_fields',$rootScope);
                        $scope.manufacture_switch = Models.is_manufacture_switch_on($rootScope);

                        $scope.update_report = function(call_back = function () {},default_data = {},render=true){
                            if (render){
                                $scope.report_switch = 0;
                                $(".report-view-table tbody").empty();
                            }
                            $scope.request_pending = 1;

                            let other = {
                                form_name:".report-form"
                            };
                            let required_data = {
                                new_request:1,
                                report_tag:$scope.report_tag
                            };


                            Object.assign(required_data,default_data);
                            other.data = required_data;
                            Models.request_sender($http,"get","transactions_report",function (response) {
                                // console.log(response);
                                $scope.request_pending = 0;
                                if (response.status){
                                    $scope.finished_account_index = response.finished_account_index;
                                    $scope.finish = response.finish;
                                    $scope.process_data = response.process_data;
                                    if (render){
                                        $scope.report_data = response.data;
                                        $scope.report_info = response.report_info;
                                        $scope.print_time = response.print_time;



                                    }

                                    let template = $(".report-template").html();
                                    if (template !== undefined && response.data.length){
                                        let data = {
                                            currency:$rootScope.currency,
                                            items:response.data
                                        };
                                        let output = Models.compiler(template,data);
                                        $(".report-view-table tbody").append(output);

                                    }


                                }
                                else {
                                    $scope.finish = 1;
                                }

                                if (render){
                                    $scope.report_switch = 1;
                                    $timeout(function () {
                                        let report_view_type = $(".report-view-type button.uk-active").attr("data-type");
                                        $("."+report_view_type).removeClass("uk-hidden");
                                    });
                                }

                                call_back();
                            },[],other);
                        };
                        $scope.export_as_excel = function(){
                            let other = {
                                form_name:".report-form",
                                data:{
                                    report_tag:$scope.report_tag
                                }
                            };
                            Models.request_sender($http,"get","transactions_report",function (response) {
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


                            Models.custom_selectize(".accounts-type-selectize",{
                                optgroupField:"grand_parent_name",
                                searchField:["label","grand_parent_name"],
                                options:[
                                    {
                                        label:"All accounts",
                                        value:"all",
                                        grand_parent_name:"All accounts"
                                    }
                                ],
                                onInitialize:function () {
                                    let that = this;

                                    Models.request_sender($http,"get","accounts_types_data",function (response) {
                                        if (response.data !== undefined){
                                            let groups = ["All accounts"];
                                            for (let item_info of response.data){
                                                let new_option = {
                                                    label:item_info.name,
                                                    value:item_info.id,
                                                    grand_parent_name:item_info.grand_parent_name,

                                                };
                                                that.addOption(new_option);
                                                groups.push(item_info.grand_parent_name);

                                            }
                                            groups = Models.unique_array(groups);
                                            for (let group_name of groups){
                                                that.addOptionGroup(group_name,{
                                                    value:group_name,
                                                    label:group_name,
                                                });
                                            }
                                            that.setValue("all");
                                            if (account_id !== undefined){
                                                that.setValue(account_id);
                                            }
                                        }
                                    },["'"+Models.software_setting_by_key('business_type_id',$rootScope)+"'"]);
                                }
                            });

                            Models.transaction_method_selectize({
                                default_value: report_type || null,
                            });

                            Models.controller_finder($http,$rootScope,{
                                element:".reference-selectize",
                                key_name:"reference",
                                sale_reference:true,
                                controller_type:"worker"
                            });

                            Models.customer_vendor_finder($http,$rootScope,{
                                key_name:"document_customer_vendor",
                                element:".end-user-finder",
                                onInitialize:function (instance) {
                                    instance.addOption({
                                        label:"All",
                                        value:"all",
                                        name:"All",
                                        address:"",
                                        user_type:"",
                                        mobile:""

                                    });

                                    instance.setValue('all');
                                    if (user_id !== undefined){
                                        instance.setValue(user_id);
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

                            Models.scroll_finish('.transaction-report',function () {
                                if (!$scope.request_pending && !$scope.finish && $scope.process_data !== undefined){
                                    $scope.update_report(function () {},{
                                        finished_account_index:$scope.finished_account_index,
                                        new_request:0,
                                        process_data:JSON.stringify($scope.process_data),

                                    },false)
                                }



                            });

                            Models.init_requirement();

                        });





                    });
                });
            });

        });

    });

}]);
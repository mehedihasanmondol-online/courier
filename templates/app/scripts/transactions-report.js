// transactions report
app.register.controller("transactions_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let report_type = $routeParams.transactions_type;
    let user_id = $routeParams.user_id;
    let start_date = $routeParams.start_date;
    let end_date = $routeParams.end_date;
    let account_id = $routeParams.account_id;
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
            Models.request_sender($http,"get","transactions_report",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.report_data = response.report_data;
                    let template = $(".report-template").html();
                    if (template !== undefined){
                        let data = {
                            currency:$rootScope.currency,
                            items:response.report_data
                        };
                        let output = Models.compiler(template,data);
                        $(".report-view-table tbody").html(output);
                    }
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
                    if (response.find_data !== undefined){
                        let groups = ["All accounts"];
                        for (let item_info of response.find_data){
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
                });
            }
        });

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
                if (report_type !== undefined){
                    this.setValue(report_type);
                }
            }
        });
        Models.custom_selectize(".user-selectize",{
            optgroupField:"user_type",
            optgroups: [
                {
                    label:"Customer",
                    value:"Customer",
                },
                {
                    label:"Vendor",
                    value:"Vendor",
                },
                {
                    label:"All contacts",
                    value:"all",
                },


            ],
            searchField:["label","member_id","name","mobile","company_name"],
            onInitialize:function () {
                let that = this;
                that.addOption({
                    label:"All contacts",
                    value:"all"
                });
                that.setValue("all");
                Models.request_sender($http,"get","user_search",function (data) {
                    // console.log(data);
                    if (data.find_data !== undefined){
                        for (let user_info of data.find_data){
                            user_info.label = user_info.name;
                            user_info.value = user_info.user_id;
                            that.addOption(user_info);
                        }
                    }
                    if (user_id !== undefined){
                        that.setValue(user_id);
                    }

                },["''"]);

            },
            onType:function (value) {
                let that = this;
                if (!that.currentResults.total){
                    Models.request_sender($http,"get","user_search",function (data) {
                        // console.log(data);
                        if (data.find_data !== undefined){
                            for (let user_info of data.find_data){
                                user_info.label = user_info.name;
                                user_info.value = user_info.user_id;
                                that.addOption(user_info);
                            }
                            that.refreshOptions();
                        }

                    },["'"+value+"'"]);
                }

            },
        });
        Models.custom_selectize(".report-branch-selectize",{
            onInitialize:function () {
                let instance = this;
                instance.addOption({
                    label:"All branch",
                    value:"all"
                });
                Models.get_branches($http,$rootScope,function (branches) {
                    for(let branch of branches){
                        instance.addOption({
                            value:branch.branch_id,
                            label:branch.name
                        });
                    }
                    let logged_branch = Models.logged_branch_id($rootScope);
                    instance.setValue(logged_branch);
                    if (branch_id !== undefined){
                        instance.setValue(branch_id);
                    }
                });

            }
        });


        Models.date_shortcut_of_report(function () {
            let required_data = {};
            let user_selectize = $(".user-selectize").get(0).selectize;
            let report_type_selectize = $(".report-type-selectize").get(0).selectize;
            let date_shortcut_selectize = $(".date-shortcut-selectize").get(0).selectize;
            let accounts_type_selectize = $(".accounts-type-selectize").get(0).selectize;
            let branch_selectize = $(".report-branch-selectize").get(0).selectize;
            let date_shortcut_options = Models.get_list_from_selectize(date_shortcut_selectize);
            if (user_id !== undefined){
                user_selectize.setValue(user_id);
                required_data.user_id = user_id;
            }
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
            if (account_id !== undefined){
                accounts_type_selectize.setValue(account_id);
                required_data.accounts_type = account_id;
            }
            if (branch_id !== undefined){
                branch_selectize.setValue(branch_id);
                required_data.branch_id = branch_id;
            }


            $scope.update_report(function () {

            },required_data);
        });

    });
}]);

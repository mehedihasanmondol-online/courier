// report generate
app.register.controller("report_generate",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {
        Models.init_requirement();
        Models.custom_selectize(".report-template",{
            onInitialize:function () {
                let instance = this;
                // dynamic report templates
                Models.get_dynamic_report_templates($http,$rootScope,function (data) {

                    for (let item of data){
                        item.label = item.name;
                        item.value = item.id;
                        item.report_type = "dynamic";
                        item.date_rage_switch = 1;
                        item.source_switch = 1;
                        item.branch_switch = 1;
                        instance.addOption(item);
                    }
                });
                // manual report templates
                Models.get_report_templates($http,$rootScope,function (data) {

                    for (let item of data){
                        item.label = item.name;
                        instance.addOption(item);
                    }
                });
                /// source selectize
                Models.custom_selectize(".source-selectize",{

                });
                // branch selectize
                Models.custom_selectize(".branch-selectize",{
                    onInitialize:function () {
                        let that = this;
                        Models.get_branches($http,$rootScope,function (data) {
                            for (let branch of data){
                                that.addOption({
                                    label: branch.name,
                                    value:branch.branch_id
                                });
                            }
                            let logged_branch_id = Models.logged_branch_id($rootScope);
                            that.setValue(logged_branch_id);
                        })
                    }
                });
            },
            onChange:function (value) {
                let report_type = "";
                $(".date-range").addClass("uk-hidden");
                $(".source").addClass("uk-hidden");
                $(".branch").addClass("uk-hidden");
                let source_instance = $(".source-selectize").get(0).selectize;
                source_instance.clearOptions();
                if (value !== ""){
                    let options = Models.get_list_from_selectize(this);
                    let filter = Models.filter_in_array(options,{value:value});
                    if (filter){
                        if (filter.date_rage_switch){
                            $(".date-range").removeClass("uk-hidden");
                        }
                        if (filter.source_switch){
                            $(".source").removeClass("uk-hidden");
                        }
                        if (filter.branch_switch){
                            $(".branch").removeClass("uk-hidden");
                        }
                        report_type = filter.report_type;

                        /// initialize source options
                        // source_instance.updatePlaceholder(filter.source_tooltip);
                        // source_instance.refreshOptions();
                        // source_instance.refreshItems();
                        if (report_type === "sale" || report_type == "bill"){
                            let user_type = "customer";
                            if (report_type === "bill"){
                                user_type = "vendor";
                            }
                            Models.get_document_save_users($rootScope,function (data) {
                                let users = data;
                                /// filter by user type
                                users = Models.filter_in_array(users,{user_type:user_type},true);

                                for (let user_info of users){
                                    user_info.label = user_info.name;
                                    user_info.value = user_info.user_id;
                                    source_instance.addOption(user_info);
                                }
                            });

                        }

                        source_instance.on("type",function (value) {
                            let that = this;
                            if (report_type === "sale" || report_type === "bill")
                                if (!that.currentResults.total){
                                    let user_type = "customer";
                                    if (report_type === "bill"){
                                        user_type = "vendor";
                                    }
                                    Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                                        // console.log(data);
                                        if (data.find_data !== undefined){
                                            for (let user_info of data.find_data){
                                                $rootScope.document_save_users.push(user_info);
                                                user_info.label = user_info.name;
                                                user_info.value = user_info.user_id;
                                                that.addOption(user_info);
                                            }
                                            that.refreshOptions();
                                        }

                                    },["'"+user_type+"'","'"+value+"'"]);
                                }
                        });
                    }
                    else{
                        Models.notify("Option not found");
                    }

                }

                $(".report-type").val(report_type);
            }
        });
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".report-generate",
        };
        Models.request_sender($http,'post',"report_generate",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/report/"+data.report_id;
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };

}]);

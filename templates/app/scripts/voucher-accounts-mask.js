// which accounts is accounts_receivable,accounts_payable,cost of goods sold,operating expenses etc
app.register.controller("voucher_accounts_mask",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.template = "voucher_accounts";
    Models.script_load("static/app/assets/js/ng-functions/account_report.js",function () {
        $scope.$applyAsync(function () {
            Models.get_basic_info($http,$rootScope,function () {
                $scope.business_type_id = Models.software_setting_by_key("business_type_id",$rootScope);

                // get settings model
                Models.request_sender($http,"get","get_accounts_report_template",function (response) {
                    if (response.status){
                        $scope.mask_list = response.data;
                    }
                    Models.request_sender($http,"get",'get_accounts_report_template_mask_list',function (response) {
                        Models.request_sender($http,"get",'settings_business_category',function (business_type_response) {
                            $timeout(function () {
                                if (response.status){
                                    for (let item of response.data){
                                        $("[data-element-id='"+item.mask+"']").find("select.account-head-selectize").attr("data-default-value",item.accounts_ids);
                                    }
                                }

                                $("select.account-head-selectize").each(function () {
                                    $(this).data('selected_items',[]);
                                });


                                Models.request_sender($http,"get","accounts_types_data",function (accounts_response) {

                                    Models.accounts_selectize({
                                        data:accounts_response.data,
                                        secondary_accounts:business_type_response.secondary_accounts,
                                        multiple:true,

                                    });




                                },[$scope.business_type_id]);
                            });
                        },[$scope.business_type_id]);
                    },["'"+$scope.template+"'"]);




                },["'"+$scope.template+"'"]);


                $timeout(function () {
                    Models.init_requirement();
                });

                $scope.submit = function () {
                    let other_data = {
                        form_name:".document-element-form"
                    };

                    Models.request_sender($http,'update',"save_accounts_report_template",function (data) {
                        // console.log(data);
                        if (data.status){
                            Models.notify("Changed has been saved");
                        }

                    },["'"+$scope.template+"'"],other_data);
                };

                $scope.user_accounts_submit = function () {
                    let other_data = {
                        form_name:".voucher-document-element-form"
                    };

                    Models.request_sender($http,'update',"save_accounts_report_template",function (data) {
                        // console.log(data);
                        if (data.status){
                            Models.notify("Changed has been saved");
                        }

                    },["'voucher_user_accounts'"],other_data);
                };

                $scope.other_accounts_submit = function () {
                    let other_data = {
                        form_name:".voucher-other-document-element-form"
                    };

                    Models.request_sender($http,'update',"save_accounts_report_template",function (data) {
                        // console.log(data);
                        if (data.status){
                            Models.notify("Changed has been saved");
                        }

                    },["'voucher_other_accounts'"],other_data);
                };


            });
        });
    });



}]);

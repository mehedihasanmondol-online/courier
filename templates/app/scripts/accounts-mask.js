// which accounts is accounts_receivable,accounts_payable,cost of goods sold,operating expenses etc
app.register.controller("accounts_mask",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.business_type_id = $routeParams.business_type_id;
    Models.get_basic_info($http,$rootScope,function () {

        // get settings model
        Models.request_sender($http,"get","get_accounts_mask_types",function (response) {
            if (response.status){
                $scope.mask_list = response.data;
            }
            Models.request_sender($http,"get",'get_accounts_mask_list',function (response) {
                Models.request_sender($http,"get",'settings_business_category',function (business_type_response) {
                    $timeout(function () {
                        if (response.status){
                            for (let item of response.data){
                                $("[data-element-id='"+item.mask+"']").find("select.account-head-selectize").attr("data-default-value",item.accounts_id);
                            }
                        }

                        Models.request_sender($http,"get","accounts_types_data",function (accounts_response) {
                            Models.accounts_selectize({
                                data:accounts_response.data,
                                secondary_accounts:business_type_response.secondary_accounts,
                            });
                        },[$scope.business_type_id]);

                    });
                },[$scope.business_type_id]);
            },[$scope.business_type_id]);




        },[$scope.business_type_id]);
        $timeout(function () {
            Models.init_requirement();
        });

        $scope.submit = function () {
            let other_data = {
                form_name:".document-element-form"
            };

            Models.request_sender($http,'update',"save_accounts_mask",function (data) {
                // console.log(data);
                if (data.status){
                    let url = "/chart-of-accounts/"+$scope.business_type_id;
                    Models.add_action(data,$location,url);
                }

            },[$scope.business_type_id],other_data);
        };
    });

}]);

// profile of customer / vendor
app.register.controller("customer_vendor",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Merchant profile";
    let page_name = Models.page_name($location);
    let user_type = "vendor";
    if (page_name === "customer"){
        $scope.page_title = "Customer profile";
        user_type = 'customer';
    }
    else if (page_name === "company"){
        $scope.page_title = "Company profile";
        user_type = 'company';
    }

    $scope.user_type = user_type;
    $scope.main_domain = false;
    $scope.business_category_switch = 0;
    if (page_name === "company"){
        $scope.business_category_switch = 1;
    }
    Models.get_basic_info($http,$rootScope,function () {
        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","customer_vendor_info",function (data) {
            console.log(data);
            if (user_type === "company"){
                if (Models.is_main_domain($rootScope)){
                    $scope.main_domain = true;
                    $timeout(function () {
                        let clipboard = Models.clipboard_init();
                        clipboard.init();
                    });
                }
            }

            data.gender = Models.readable_text(data.gender);
            // console.log(data);
            $scope.user = data;
            Models.init_requirement();
            altair_uikit.reinitialize_grid_margin();
        },["'"+member_id+"'",true]);
    });
}]);

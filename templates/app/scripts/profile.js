// profile
app.register.controller("profile",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.vendor_wallet = false;
    $scope.worker_wallet = false;
    Models.get_basic_info($http,$rootScope,function () {
        Models.get_profile_content($http,$rootScope,$routeParams,function (data) {
            $scope.user = data;
            // console.log(data);
            // reformat joining date for date picker
            let joining_date = $scope.user.joining_date;
            let split = joining_date.split(" ");
            let date = split[0];
            $scope.user.joining_date = date;
            $scope.user_type = Models.id_type_name($scope.user.user_id,$rootScope);
            altair_uikit.reinitialize_grid_margin();

            if (Models.logged_user_id($rootScope) === $scope.user.user_id) {
                if (Models.logged_user_type($rootScope) === "vendor_controller"){
                    $scope.wallet_switch = 1;
                    $scope.vendor_wallet = true;
                }
                if (Models.logged_user_type($rootScope) === "worker"){
                    $scope.wallet_switch = 1;
                    $scope.worker_wallet = true;
                }
            }

            $timeout(function () {

                $(".seller-verified").click(function () {
                    Models.request_sender($http,"update","merchant_verify",function (response) {
                        if (response.status){
                            $route.reload();
                            Models.notify("Verified");
                        }
                    },["'"+$scope.user.user_id+"'"]);
                });

            })

        },true);
    });
}]);

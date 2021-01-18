// branch
app.register.controller("branch",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Chamber info";
    $scope.edit_page_name = "edit-branch";
    $scope.wallet_switch = 0;
    Models.get_basic_info($http,$rootScope,function () {
        let page_name = Models.page_name($location);
        if (page_name === "my-company"){
            $scope.page_title = "Company info";
            $scope.edit_page_name = "edit-my-company";
        }

        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","branch_info",function (data) {
            $scope.branch = data;
            Models.image_size_adjustment();
            if (Models.logged_branch_id($rootScope) === data.branch_id){
                $scope.wallet_switch = 1;
            }
            $timeout(function () {
                altair_uikit.reinitialize_grid_margin();
            });
            // console.log(data);
        },["'"+member_id+"'",1]);
    })
}]);

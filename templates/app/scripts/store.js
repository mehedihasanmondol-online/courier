// store
app.register.controller("store",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Store info";
    $scope.edit_page_name = "edit-store";
    Models.get_basic_info($http,$rootScope,function () {
        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","store_info",function (data) {
            $scope.branch = data;
            // console.log(data);
        },["'"+member_id+"'",1]);
    })
}]);
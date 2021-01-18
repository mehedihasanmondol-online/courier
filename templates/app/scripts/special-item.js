// special item
app.register.controller("special_item",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","special_item_info",function (data) {
            $scope.item = data;
            // console.log(data);
        },["'"+member_id+"'",1]);
    })
}]);
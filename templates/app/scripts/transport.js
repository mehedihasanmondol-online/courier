// transport
app.register.controller("transport",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","transport_info",function (data) {
            $scope.transport = data;
            // console.log(data);
        },["'"+member_id+"'",1]);
    })
}]);

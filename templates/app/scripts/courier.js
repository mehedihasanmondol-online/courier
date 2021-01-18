// courier
app.register.controller("courier",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let id = $routeParams.id;
        Models.request_sender($http,"get","courier_info",function (data) {
            $scope.item = data;
            // console.log(data);
        },["'"+id+"'",1]);
    })
}]);
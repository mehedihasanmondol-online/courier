// slider
app.register.controller("slider",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let id = $routeParams.id;
        Models.request_sender($http,"get","slider_info",function (data) {
            $scope.item = data;
            // console.log(data);
        },["'"+id+"'",1]);
    })
}]);
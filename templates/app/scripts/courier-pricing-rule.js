// courier pricing rule
app.register.controller("courier_pricing_rule",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let id = $routeParams.id;
        Models.request_sender($http,"get","courier_pricing_rule_info",function (data) {
            $scope.item = data;
            $timeout(function () {
                Models.init_requirement();
            })
            // console.log(data);
        },["'"+id+"'"]);
    })
}]);

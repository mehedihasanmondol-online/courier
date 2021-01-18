// Bank cash info
app.register.controller("bank_cash",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let bank_id = $routeParams.bank_cash_id;
        Models.request_sender($http,"get","bank_cash_info",function (data) {
            // console.log(data);
            $scope.bank_cash = data;
        },["'"+bank_id+"'"]);
    });
}]);


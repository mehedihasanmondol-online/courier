// item view
app.register.controller("drug",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    let drug_id = $routeParams.drug_id;
    let function_params = ["'"+drug_id+"'"];
    let function_name = "drug_info";


    Models.get_basic_info($http,$rootScope,function () {

        Models.request_sender($http,"get",function_name,function (data) {
            console.log(data);
            $scope.ratings = [];
            $scope.average = 0;
            $scope.item = data;
            $scope.page_permission = true;
            $timeout(function () {
                altair_forms.switches();
            });


        },function_params);

    });

}]);

// my comapny
app.register.controller("my_company",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.message = "Requesting for company information...";
    $scope.company_info = 0;
    if ($routeParams.member_id === undefined){
        Models.request_sender($http,"get","first_branch_info",function (branch_info) {
            if (branch_info.id !== undefined){
                $location.path("/my-company/"+branch_info.member_id);

            }
            else{
                $scope.message = "Company info not found";
            }
        })
    }
    else{
        $scope.company_info = 1;
    }

}]);

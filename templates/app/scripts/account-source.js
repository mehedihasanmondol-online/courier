// account source manager
app.register.controller("account_source",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","accounts_category_info",function (category_info) {
            $scope.category_info = category_info;
            if (category_info.id !== undefined){
                $timeout(function () {
                    Models.init_requirement();
                    let option = {
                        source_type:"account",
                        tree_element:".account-source-tree",
                        section_element:".account-source-add-section",
                        accounts_category:id,
                    };
                    if (!Models.is_main_domain($rootScope)){
                        option.delete = false;
                    }
                    // console.log(option);
                    Models.map_source_manager($http,$rootScope,$scope,$timeout,option);
                });
            }
        },["'"+id+"'"]);

    });

}]);

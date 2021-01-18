//add account category
app.register.controller("add_accounts_category",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            Models.init_requirement();
        });
        $scope.submit = function () {
            let other_data = {
                form_name:".add-accounts-category"
            };

            Models.request_sender($http,'post',"add_accounts_category",function (data) {
                // console.log(data);
                if (data.status){
                    let url = "/edit-accounts-category/"+data.id;
                    Models.add_action(data,$location,url);
                }

            },[],other_data);
        };
    });

}]);

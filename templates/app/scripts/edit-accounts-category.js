//edit accounts category
app.register.controller("edit_accounts_category",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        /// get settings model
        Models.request_sender($http,"get","accounts_category_info",function (response) {
            $scope.category_info = response;
            $timeout(function () {
                Models.init_requirement();
            });

        },["'"+id+"'"]);

        $scope.submit = function () {
            let other_data = {
                form_name:".edit-accounts-category"
            };

            other_data.data = {
                edit:true,
                id:id
            };
            Models.request_sender($http,'update',"edit_accounts_category",function (data) {
                // console.log(data);
                if (data.status){
                    Models.notify("Change has been saved");
                }

            },[],other_data);
        };
    });

}]);

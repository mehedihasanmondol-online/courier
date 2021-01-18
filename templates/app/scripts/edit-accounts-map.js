//edit account map
app.register.controller("edit_accounts_map",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        /// get settings model
        Models.request_sender($http,"get","accounts_map_info",function (response) {
            $scope.map_info = response;
            $timeout(function () {
                Models.custom_selectize(".accounts-categories-selectize",{
                    onInitialize:function () {
                        let instance = this;
                        Models.request_sender($http,"get","accounts_categories",function (response) {
                            if (response.find_data !== undefined){
                                for(let item of response.find_data){
                                    item.label = item.name;
                                    item.value = item.id;
                                    instance.addOption(item);
                                }
                                instance.setValue($scope.map_info.accounts_category);
                            }
                        });
                    }
                });

                Models.init_requirement();
            });

        },["'"+id+"'"]);

        $scope.submit = function () {
            let other_data = {
                form_name:".edit-account-map"
            };

            other_data.data = {
                edit:true,
                id:id
            };
            Models.request_sender($http,'update',"edit_accounts_map",function (data) {
                // console.log(data);
                if (data.status){
                    Models.notify("Change has been saved");
                }

            },[],other_data);
        };
    });

}]);

//add account map
app.register.controller("add_accounts_map",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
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

                        }
                    });
                }
            });
            Models.init_requirement();
        });
        $scope.submit = function () {
            let other_data = {
                form_name:".add-account-map"
            };

            Models.request_sender($http,'post',"add_accounts_map",function (data) {
                // console.log(data);
                if (data.status){
                    let url = "/edit-accounts-map/"+data.id;
                    Models.add_action(data,$location,url);
                }

            },[],other_data);
        };
    });

}]);

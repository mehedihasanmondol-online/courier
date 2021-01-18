app.register.controller("add_special_item",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {
        Models.init_requirement();
        altair_forms.dynamic_fields_2(function () {
            Models.special_item_specification_manager($scope,$http,$rootScope);
        });

        Models.special_item_specification_manager($scope,$http,$rootScope);
        Models.tags_maker(".units-selectize",{
            plugins: {
                'remove_button': {
                    label: ''
                }
            },
        });
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-special-item",
        };
        Models.request_sender($http,'post',"add_special_item",function (data) {
            if (data.status){
                let url = "/special-item/"+data.member_id;
                Models.add_action(data,$location,url);

            }

        },[],other_data)
    };

}]);

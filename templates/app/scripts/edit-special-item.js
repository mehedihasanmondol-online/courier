// edit special item
app.register.controller("edit_special_item",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let special_item_id = $routeParams.special_item_id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","special_item_info",function (data) {
            $scope.item = data;
            $timeout(function () {
                Models.init_requirement();
                altair_forms.dynamic_fields_2(function () {
                    Models.special_item_specification_manager($scope,$http,$rootScope);
                });
                if (data.specifications.length) {
                    let i = 0;
                    // console.log(data.specifications);
                    $("select.item-selectize").each(function () {
                        let element = this;
                        let specification = data.specifications[i];
                        specification.label = specification.item_name;
                        specification.value = specification.item_id;

                        let manager_option = {
                            options: [specification],
                            default_value:specification.item_id,
                            element:element
                        }
                        // console.log(manager_option);
                        Models.special_item_specification_manager($scope,$http,$rootScope,manager_option);
                        i++;
                    });
                }
                else{
                    Models.special_item_specification_manager($scope,$http,$rootScope);
                }
                Models.tags_maker(".units-selectize",{
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                });


            });
            // console.log(data);
        },["'"+special_item_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-special-item",
                data: {
                    special_item_id:special_item_id,
                    member_id:$scope.item.member_id,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_special_item",function (data) {
                if (data.status){
                    let url = "/special-item/"+data.member_id;
                    Models.add_action(data,$location,url);
                }
                // console.log(data);
            },[],others);
        };
    })
}]);

// edit courier pricing rule
app.register.controller("edit_courier_pricing_rule",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let special_item_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","courier_pricing_rule_info",function (data) {
            $scope.item = data;
            $timeout(function () {
                Models.init_requirement();
                altair_forms.dynamic_fields_2(function () {
                });



            });
            // console.log(data);
        },["'"+special_item_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-special-item",
                data: {
                    rule_id:special_item_id,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_courier_pricing_rule",function (data) {
                if (data.status){
                    let url = "/courier-pricing-rule/"+data.rule_id;
                    Models.add_action(data,$location,url);
                }
                // console.log(data);
            },[],others);
        };
    })
}]);

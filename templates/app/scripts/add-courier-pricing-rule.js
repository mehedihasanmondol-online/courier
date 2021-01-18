// add courier pricing rule
app.register.controller("add_courier_pricing_rule",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {

        Models.init_requirement();
        altair_forms.dynamic_fields_2(function () {
        });


    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-special-item",
        };
        Models.request_sender($http,'post',"add_courier_pricing_rule",function (data) {
            if (data.status){
                let url = "/courier-pricing-rule/"+data.rule_id;
                Models.add_action(data,$location,url);

            }

        },[],other_data)
    };

}]);

// add courier
app.register.controller("add_courier",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {
        Models.init_requirement();
        Models.dropify({});
        let options = {
            type:"courier_area",
            class_name:".area-chooser",
            // editable:false
        };
        Models.tag_chooser($http,$scope,function (element) {

        },options);
        altair_forms.dynamic_fields_2(function (element) {
            element.find(".area-chooser").removeClass("active").find("select").css({
                display:"initial"
            });
            $scope.pricing_rule_selector();
            Models.tag_chooser($http,$scope,function (element) {
                element.settings.placeholder = 'Courier area';
                element.updatePlaceholder();
            },options);

        });


        $scope.pricing_rule_selector = function () {
            Models.custom_selectize(".courier-rule-selectize",{
                placeholder:"Pricing rule",
                onInitialize:function () {
                    let instance = this;
                    Models.get_courier_pricing_rules($http,$rootScope,function (rules) {
                        for(let item of rules){
                            item.label = item.name;
                            item.value = item.id;
                            instance.addOption(item);
                        }
                    });
                }
            });

        };


        $scope.pricing_rule_selector();
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-courier",
        };
        Models.request_sender($http,'post',"add_courier",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/courier/"+data.courier_id;
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };

}]);

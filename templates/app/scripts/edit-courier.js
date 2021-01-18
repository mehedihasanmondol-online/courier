// edit courier
app.register.controller("edit_courier",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let special_item_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","courier_info",function (data) {
            $scope.item = data;
            $timeout(function () {
                Models.init_requirement();
                let options = {
                    type:"courier_area",
                    class_name:".area-chooser",
                    // editable:false
                };
                Models.tag_chooser($http,$scope,function (element) {
                    let input = $(element.$input);
                    let default_value = input.attr("data-default-value");
                    element.setValue(default_value);
                },options);
                altair_forms.dynamic_fields_2(function (element) {
                    element.find(".area-chooser").removeClass("active").find("select").css({
                        display:"initial"
                    });
                    element.find("select.courier-rule-selectize").removeAttr("data-default-value");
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

                                let input = $(instance.$input);
                                let default_value = input.attr("data-default-value");
                                if (default_value !== undefined){
                                    instance.setValue(default_value);
                                }

                            });
                        }
                    });

                };


                $scope.pricing_rule_selector();



            });
            // console.log(data);
        },["'"+special_item_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-special-item",
                data: {
                    courier_id:special_item_id,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_courier",function (data) {
                if (data.status){
                    let url = "/courier/"+data.courier_id;
                    Models.add_action(data,$location,url);
                }
                // console.log(data);
            },[],others);
        };
    })
}]);

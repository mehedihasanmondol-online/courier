// sms templates
app.register.controller("sms_templates",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let ck_instances = {};
        Models.request_sender($http,"get","software_info",function (data) {
            $scope.software = data;

            $scope.templates = [
                {
                    label:'merchant_verification_done',
                    value:'merchant_verification_done',
                },
                {
                    label:'withdrawal',
                    value:'withdrawal',
                },
                {
                    label:'payment',
                    value:'payment',
                },
                {
                    label:'parcel_delivered',
                    value:'parcel_delivered',
                },
                {
                    label:'parcel_shipped',
                    value:'parcel_shipped',
                },
                {
                    label:'parcel_received',
                    value:'parcel_received',
                },
                {
                    label:'parcel_delivery_confirmation',
                    value:'parcel_delivery_confirmation',
                },
                {
                    label:'parcel_delivery_failed',
                    value:'parcel_delivery_failed',
                },
                {
                    label:'parcel_return',
                    value:'parcel_return',
                },
                {
                    label:'rider_add',
                    value:'rider_add',
                },


            ];

            $timeout(function () {
                let editor = Models.ck_editor_init();
                let template_params = Models.template_params();
                $scope.templates.forEach(function (item) {
                    editor.init({
                        element:item.value,
                        onInit:function (instance) {
                            ck_instances[item.value] = instance;
                        },
                        template_params_option:true,
                        template_params:template_params,
                    });
                });

                $(".template-clickable-tab li:first-child").click();




                Models.init_requirement();

            });

        });

        $scope.submit = function ($event) {
            let form = $($event.target).closest("form");
            let template_type = form.attr("data-type");
            let other_data = {
                form_name:form,
                data:{

                }
            };

            other_data.data.value = ck_instances[template_type].getData();

            Models.request_sender($http,'update',"software_info_update",function (data) {
                if (data.status){
                    Models.notify("Updated");
                }
                else{
                    Models.notify("Update failed");
                }

            },[],other_data)
        };

        $scope.reset = function ($event) {
            let form = $($event.target).closest("form");
            let template_type = form.attr("data-type");
            Models.request_sender($http,'get',"software_info",function (data) {
                ck_instances[template_type].setData(data[template_type]);

            },[true]);
        }


    });


}]);


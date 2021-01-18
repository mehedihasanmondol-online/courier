// mail templates
app.register.controller("mail_templates",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let ck_instance_1 = null;
        let ck_instance_2 = null;
        let ck_instance_3 = null;
        Models.request_sender($http,"get","software_info",function (data) {
            $scope.software = data;
            $timeout(function () {
                let editor = Models.ck_editor_init();
                let template_params = Models.template_params();
                editor.init({
                    element:"document_created",
                    onInit:function (instance) {
                        ck_instance_1 = instance;
                    },
                    template_params_option:true,
                    template_params:template_params,
                });

                editor.init({
                    element:"due_alert",
                    onInit:function (instance) {
                        ck_instance_2 = instance;
                    },
                    template_params_option:true,
                    template_params:template_params,
                });
                editor.init({
                    element:"payment_confirmation",
                    onInit:function (instance) {
                        ck_instance_3 = instance;
                    },
                    template_params_option:true,
                    template_params:template_params,
                });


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
            if (template_type === "document_created"){
                other_data.data.value = ck_instance_1.getData();
            }
            else if (template_type === "due_alert"){
                other_data.data.value = ck_instance_2.getData();
            }
            else if (template_type === "payment_confirmation"){
                other_data.data.value = ck_instance_3.getData();
            }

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
                if (data.title !== undefined){
                    if (template_type === "service_notification"){
                        ck_instance_1.setData(data.service_notification_template);
                    }
                    else if (template_type === "due_notification"){
                        ck_instance_2.setData(data.due_notification_template);
                    }
                }
                else{
                    Models.notify("Data not found");
                }

            },[true]);
        }


    });


}]);

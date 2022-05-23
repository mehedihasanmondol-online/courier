//edit business_category
app.register.controller("edit_business_category",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        /// get settings model
        Models.request_sender($http,"get","settings_business_category",function (response) {
            $scope.name = response.name;
            $scope.business_info = response;
            $timeout(function () {
                Models.init_requirement();
            });

        },["'"+id+"'"]);

        $scope.submit = function () {
            let other_data = {
                form_name:".edit-business-category"
            };

            let settings_data = {};
            $(".setting-model-block").each(function () {
                let block = $(this);
                let block_data = 0;
                let data_type = block.attr("data-type");
                let data_key = block.attr("data-key");
                if (data_type === "json"){
                    let setting_object = {};
                    block.find(".json-key-line").each(function () {
                        let key_line_elem = $(this).find(".uk-form-row");
                        let line_key = key_line_elem.find("input").attr("name");
                        let key_type = key_line_elem.attr("data-type");
                        let key_value = "";
                        if (key_type === "input"){
                            key_value = key_line_elem.find("input[type='text']").val();
                        }
                        else if(key_type === "switch"){
                            let checkbox = key_line_elem.find("input[type='checkbox']");
                            key_value = checkbox.prop("checked");
                            if (key_value){
                                key_value = 1;
                            }
                            else{
                                key_value = 0;
                            }
                        }
                        else if(key_type === "radios"){
                            let checkbox = key_line_elem.find("input[type='radio'][name='"+data_key+"']:checked");
                            key_value = checkbox.val();
                        }

                        if (key_type === "radios"){
                            setting_object.active = key_value;
                        }
                        else{
                            setting_object[line_key] = key_value;
                        }


                    });
                    block_data = setting_object;
                }
                else if(data_type === "switch"){
                    let checkbox_elem = block.find("input[type='checkbox']");
                    let value = checkbox_elem.prop("checked");
                    if (value){
                        value = 1;
                    }
                    else{
                        value = 0;
                    }
                    block_data = value;
                }
                settings_data[data_key] = block_data;


            });
            other_data.data = {
                settings:JSON.stringify(settings_data),
                edit:true,
                id:id
            };
            Models.request_sender($http,'update',"edit_business_category",function (data) {
                // console.log(data);
                if (data.status){
                    let url = "/business-categories";
                    Models.add_action(data,$location,url);
                }

            },[],other_data);
        };
    });

}]);

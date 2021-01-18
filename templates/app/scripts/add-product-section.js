// add product section
app.register.controller("add_product_section",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {
        Models.init_requirement();
        Models.custom_selectize(".layout-type-selectize",{
            options:[
                {
                    label:"Slider",
                    value:"slider",
                },
                {
                    label:"Image block",
                    value:"block",
                },

            ],
            onInitialize:function () {

            }
        });

    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-product-section",
        };
        Models.request_sender($http,'post',"add_product_section",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/product-sections";
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };

}]);

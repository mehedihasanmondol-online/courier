// customer vendor edit
app.register.controller("edit_customer_vendor",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let page_name = Models.page_name($location);
    $scope.is_main_domain = false;
    $scope.page_title = Models.readable_text(page_name);
    $scope.business_category_switch = 0;
    if (page_name === "edit-company"){
        $scope.business_category_switch = 1;
    }
    else if (page_name === "edit-customer"){
        $scope.page_title = "Edit customer";
    }
    if (page_name === "edit-vendor"){
        $scope.page_title = "Edit merchant";
    }

    $scope.rootScope = $rootScope;
    Models.get_basic_info($http,$rootScope,function () {
        let user_id = $routeParams.user_id;
        $scope.is_main_domain = Models.is_main_domain($rootScope);
        Models.request_sender($http,"get","customer_vendor_info",function (data) {
            $scope.user = data;
            $scope.user_type = Models.id_type_name(data.user_id,$rootScope);
            $scope.name = data.name;
            if (Models.connection){
                $scope.member_id = data.member_id;
            }



            $timeout(function () {
                Models.init_requirement();
                Models.dropify();
                Models.dropify({
                    messages: {
                        'default': 'Upload',
                        'replace': '',
                        'remove': 'x',
                        'error': 'Ooops'
                    }
                }, ".profile-dropify");
                let options = {
                    type:"courier_area",
                    default_value: $scope.user.area
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                options = {
                    type:"ware_house_type",
                    class_name:".ware-house-type",
                    default_value: $scope.user.ware_house_type
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);


                Models.custom_selectize(".gender-selectize",{
                    options:[
                        {
                            label:"Male",
                            value:"male"
                        },
                        {
                            label:"Female",
                            value:"female"
                        },
                        {
                            label:"Other",
                            value:"other"
                        },

                    ],
                    onInitialize:function () {
                        let that = this;
                        that.setValue($scope.user.gender.toLowerCase());
                    },

                })
                setTimeout(function() {
                    // reinitialize uikit margin
                    altair_uikit.reinitialize_grid_margin();
                },290);

            });
        },["'"+user_id+"'"]);
        $scope.submit = function () {
            let others = {
                form_name:".edit-vendor",
                data: {
                    user_id:user_id,
                    before_member_id: $scope.user.member_id,
                    before_image:$scope.user.image,
                    before_nid:$scope.user.nid,
                    before_trade_license:$scope.user.trade_license,
                    before_active: $scope.user.active,
                    edit:1
                }
            };

            if (!Models.connection){
                others.data.member_id = $scope.user.member_id;
            }

            Models.request_sender($http,"update","edit_customer_vendor",function (data) {
                if (data.status){
                    let user_type = Models.id_type_name(user_id,$rootScope);
                    if (page_name === "edit-company"){
                        user_type = "company";
                    }

                    if (data.customer_controller !== undefined){
                        let url = "/customer-info/"+data.member_id;
                        Models.add_action(data,$location,url);
                    }
                    else{
                        let url = "/"+user_type+"/"+data.member_id;
                        Models.add_action(data,$location,url);
                    }

                }
            },[],others,$scope);
        };
    });
}]);

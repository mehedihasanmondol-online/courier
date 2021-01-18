//add customer vendor
app.register.controller("add_customer_vendor",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.sub_domain_generator = false;
    $scope.main_domain = "";
    $scope.user_type = "vendor";
    $scope.registration = false;
    $scope.referrer_field = false;
    $scope.is_main_domain = false;
    $scope.page_title = "Add vendor";
    let page_name = Models.page_name($location);
    $scope.rootScope = $rootScope;
    Models.get_basic_info($http,$rootScope,function () {

        if (page_name === "add-customer"){
            $scope.page_title = "Add patient";
            $scope.user_type = 'customer';
        }
        else if (page_name === "add-company"){
            $scope.page_title = "Add company";
            $scope.user_type = 'customer';
        }

        else if (page_name === "registration"){
            $scope.page_title = "Registration";
            $scope.user_type = 'customer';
            $scope.registration = true;
            $scope.referrer_field = true;
            let referral_token_from_link = $routeParams.referral_token;
            if(referral_token_from_link !== undefined){
                $scope.referrer = referral_token_from_link;
            }
        }


        if (Models.is_main_domain($rootScope)){

        }
        else{
            if (page_name === "registration"){
                $location.path("/404");
            }
        }

        let vendor_other = {
            data:{}
        };

        if (Models.connection){
            Models.request_sender($http,"get","customer_vendor_enrol_basic_info",function (data) {
                if (data.status){
                    let member_id = data.member_id;
                    $scope.member_id = member_id;
                    $scope.estimate_access_menus = data.access_menus;
                    $scope.permission_parts = data.permission_parts;
                    $timeout(function () {
                        Models.init_requirement();
                        altair_uikit.reinitialize_grid_margin();
                    });

                }

            },["'"+$scope.user_type+"'"],vendor_other);
        }


        /// let's work here for add information
        $timeout(function () {
            Models.init_requirement();
            Models.dropify({
                messages: {
                    'default': 'Upload',
                    'replace': '',
                    'remove':  'x',
                    'error':   'Ooops'
                }
            },".profile-dropify");
            Models.dropify({});

            let options = {
                type:"courier_area",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);

            options = {
                type:"ware_house_type",
                class_name:".ware-house-type",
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
                },

            })


        });


    });

    $scope.submit = function () {
        let other_data = {
            form_name:".add-vendor",
            data:{
                member_id:$scope.member_id
            }
        };
        Models.request_sender($http,'post',"add_customer_vendor",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/"+$scope.user_type+"/"+data.member_id;
                Models.add_action(data,$location,url);
                Models.insert_customer_data_by_response_in_offline(data,$rootScope);
            }

        },["'"+$scope.user_type+"'"],other_data,$scope)

    };


}]);

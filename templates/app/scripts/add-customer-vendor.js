//add customer vendor
app.register.controller("add_customer_vendor",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.sub_domain_generator = false;
    $scope.main_domain = "";
    $scope.user_type = "vendor";
    $scope.referrer_field = false;
    $scope.is_main_domain = false;
    $scope.page_title = "Add merchant";
    let page_name = Models.page_name($location);
    $scope.rootScope = $rootScope;
    $scope.registration = false;
    if ($routeParams.registration !== undefined){
        $scope.registration = true;
    }
    if($scope.registration){
        $scope.page_title = "Merchant registration";
    }
    Models.get_basic_info($http,$rootScope,function () {
        $scope.logged_user_type = Models.logged_user_type($rootScope);
        if (page_name === "add-customer"){
            $scope.page_title = "Add patient";
            $scope.user_type = 'customer';
        }
        else if (page_name === "add-company"){
            $scope.page_title = "Add company";
            $scope.user_type = 'customer';
        }

        // else if (page_name === "registration"){
        //     $scope.page_title = "Registration";
        //     $scope.user_type = 'customer';
        //     $scope.registration = true;
        //     $scope.referrer_field = true;
        //     let referral_token_from_link = $routeParams.referral_token;
        //     if(referral_token_from_link !== undefined){
        //         $scope.referrer = referral_token_from_link;
        //     }
        // }

        let vendor_other = {
            data:{}
        };

        if ($scope.registration){
            vendor_other.data.registration = true;
        }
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

        });


    });

    $scope.submit = function () {
        let other_data = {
            form_name:".add-vendor",
            data:{
                member_id:$scope.member_id
            }
        };
        if ($scope.registration){
            other_data.data.registration = true;
        }

        Models.request_sender($http,'post',"customer_vendor_registration",function (data) {
            // console.log(data);
            if (data.status){
                if ($scope.registration){
                    Models.notify("Registration success");
                    /// auto login
                    let elements = $("#header_main,#sidebar_main");
                    let body = $("body");
                    let page_content = $("#page_content");
                    $rootScope.login($scope,page_content,elements,body,other_data);
                }
                else{
                    let url = "/"+$scope.user_type+"/"+data.member_id;
                    Models.add_action(data,$location,url);
                }
            }

        },["'"+$scope.user_type+"'"],other_data,$scope)

    };


}]);

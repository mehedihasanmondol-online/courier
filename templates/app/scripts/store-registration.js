// Add store
app.register.controller("store_registration",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Doctor registration";
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            Models.init_requirement();
            //banner
            let upload_image_size = Models.get_upload_image_size("over_long");

            $(".dropify")
                .attr("data-min-width",upload_image_size.width)
                .attr("data-max-width",upload_image_size.width)
                .attr("data-min-height",upload_image_size.height)
                .attr("data-max-height",upload_image_size.height);

            Models.dropify();
            $(".banner .image-messages .width").text(upload_image_size.width);
            $(".banner .image-messages .height").text(upload_image_size.height);

            //profile picture
            upload_image_size = Models.get_upload_image_size("square");

            $(".profile-dropify")
                .attr("data-min-width",upload_image_size.width)
                .attr("data-max-width",upload_image_size.width)
                .attr("data-min-height",upload_image_size.height)
                .attr("data-max-height",upload_image_size.height);
            Models.dropify({},".profile-dropify");
            $(".profile .image-messages .width").text(upload_image_size.width);
            $(".profile .image-messages .height").text(upload_image_size.height);
            let options = {
                type:"speciality",
                class_name:".speciality-chooser",
                multiple:true,
                editable:false,
            };
            if (Models.logged_user_type($rootScope) === "admin" || Models.logged_user_type($rootScope) === "system_designer" ){
                options.editable = true;
            }
            Models.tag_chooser($http,$scope,function (element) {

            },options);

        });

    });

    $scope.submit = function () {
        let other_data = {
            form_name:".add-branch",
        };

        Models.request_sender($http,'post',"add_store",function (data) {
            if (data.status){


                if (Models.logged_user_type($rootScope) === "system_designer" || Models.logged_user_type($rootScope) === "admin") {
                    Models.notify("Doctor added");
                    $location.path("/handlers/seller");
                }
                else{
                    Models.notify("Registration success");
                    /// auto login
                    let elements = $("#header_main,#sidebar_main");
                    let body = $("body");
                    let page_content = $("#page_content");
                    $rootScope.login($scope,page_content,elements,body,other_data);
                }

            }

        },[],other_data)
    };


}]);

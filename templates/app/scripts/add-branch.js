// Add branch
app.register.controller("add_branch",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Add new branch";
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
        upload_image_size = Models.get_upload_image_size("mini_rectangular");

        $(".profile-dropify")
            .attr("data-min-width",upload_image_size.width)
            .attr("data-max-width",upload_image_size.width)
            .attr("data-min-height",upload_image_size.height)
            .attr("data-max-height",upload_image_size.height);
        Models.dropify({},".profile-dropify");
        $(".profile .image-messages .width").text(upload_image_size.width);
        $(".profile .image-messages .height").text(upload_image_size.height);

        let tag_options = {
            class_name: ".country-tag-chooser",
            type: "country"
        };
        Models.tag_chooser($http,$scope,function () {

        },tag_options);
        Models.image_size_adjustment();
        altair_forms.dynamic_fields(null,true,false,function () {
            Models.init_requirement();

        });
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-branch",
        };
        Models.request_sender($http,'post',"add_branch",function (data) {
            if (data.status){
                let url = "/branches";
                Models.add_action(data,$location,url);
                Models.insert_branch_data_by_response_in_offline(data,$rootScope);
            }

        },[],other_data)
    };


}]);

app.register.controller("edit_video",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        Models.request_sender($http,"get","video_info",function (video_info) {
            $scope.video_info = video_info;
            $timeout(function () {
                Models.init_requirement();
                let options = {
                    type:"video_page",
                    default_value: $scope.video_info.page
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);
                $("[name='source_key']").change();
            });
        },["'"+id+"'"])

        $("#page_content").on("paste change","[name='source_key']",function () {
            let video_source = $(this).val();
            let iframe_embed = 'https://www.youtube.com/embed/' + video_source + '?rel=0';
            $("#video_player iframe").attr('src',iframe_embed);
        });

        $scope.submit = function () {
            let other_data = {
                form_name:".video-form",
                data:{
                    id:id,
                    edit:true
                }
            };

            Models.request_sender($http,'update',"edit_video",function (data) {
                if (data.status){
                    // $location.path("/edit-video/"+data.id);
                    Models.add_action(data,$location);
                }

            },[],other_data)
        };
    });


}]);

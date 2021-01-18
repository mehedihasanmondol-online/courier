
// Add video
app.register.controller("add_new_video",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function (basic_info) {

        $timeout(function () {
            Models.init_requirement();
            let options = {
                type:"video_page",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);
        });

        $("#page_content").on("paste change","[name='source_key']",function () {
            let video_source = $(this).val();
            let iframe_embed = 'https://www.youtube.com/embed/' + video_source + '?rel=0';
            $("#video_player iframe").attr('src',iframe_embed);
        });

        $scope.submit = function () {
            let other_data = {
                form_name:".video-form",
                data:{

                }
            };

            Models.request_sender($http,'post',"add_video",function (data) {
                if (data.status){
                    $location.path("/edit-video/"+data.id);
                    Models.add_action(data,$location);
                }

            },[],other_data)
        };
    });


}]);

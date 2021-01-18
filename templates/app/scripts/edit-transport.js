// transport
app.register.controller("edit_transport",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let transport_id = $routeParams.transport_id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","transport_info",function (data) {
            $scope.transport = data;
            $timeout(function () {
                Models.dropify({});
                Models.init_requirement();
            });
            // console.log(data);
        },["'"+transport_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-transport",
                data: {
                    transport_id:transport_id,
                    member_id:$scope.transport.member_id,
                    before_image:$scope.transport.image,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_transport",function (data) {
                if (data.status){
                    let url = "/transport/"+data.member_id;
                    Models.add_action(data,$location,url);
                }
            },[],others);
        };
    })
}]);

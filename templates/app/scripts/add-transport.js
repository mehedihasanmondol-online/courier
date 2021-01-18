// add transport
app.register.controller("add_transport",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $timeout(function () {
        Models.init_requirement();
        Models.dropify({});
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-transport",
        };
        Models.request_sender($http,'post',"add_transport",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/transport/"+data.member_id;
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };

}]);

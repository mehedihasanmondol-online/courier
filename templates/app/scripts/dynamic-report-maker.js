app.register.controller("add_dynamic_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.dynamic_report_manager($http,$rootScope,$timeout);
    $timeout(function () {
        Models.init_requirement();
    });
    $scope.submit = function () {
        let other_data = {
            form_name:".add-dynamic-report",
        };
        Models.request_sender($http,'post',"add_dynamic_report",function (data) {
            // console.log(data);
            // if (data.status){
            //     let url = "/dynamic-report/"+data.report_id;
            //     Models.add_action(data,$location,url);
            // }

        },[],other_data)
    };

}]);


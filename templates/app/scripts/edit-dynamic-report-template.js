app.register.controller("edit_dynamic_report_template",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let report_id = $routeParams.report_id;
    Models.request_sender($http,"get","dynamic_report_template_info",function (data) {
        let template_data = data.template;
        $scope.template = data;
        Models.dynamic_report_manager($http,$rootScope,$timeout,template_data);
    },["'"+report_id+"'"]);

    $scope.submit = function () {
        let other_data = {
            form_name:".edit-dynamic-report-template",
            data:{
                report_id:$scope.template.id,
                edit:true
            }
        };
        Models.request_sender($http,'update',"edit_dynamic_report",function (data) {
            // console.log(data);
            // if (data.status){
            //     let url = "/dynamic-report/"+data.report_id;
            //     Models.add_action(data,$location,url);
            // }

        },[],other_data)
    };

}]);

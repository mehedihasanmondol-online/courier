app.register.controller("db_settings",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let company_id = $routeParams.company_id;
    Models.request_sender($http,"get","sub_domain_info_by_customer",function (data) {
        // console.log(data);
        if (data.id !== undefined){
            $scope.database = data;
            $timeout(function () {
                Models.init_requirement();
                altair_md.card_overlay();
            });
        }

    },["'"+company_id+"'"]);

    // $scope.submit = function () {
    //     let other_data = {
    //         form_name:".database-info",
    //         data:{
    //             company_id:company_id,
    //         }
    //     };
    //     Models.request_sender($http,'update',"edit_dynamic_report",function (data) {
    //         console.log(data);
    //         // if (data.status){
    //         //     let url = "/dynamic-report/"+data.report_id;
    //         //     Models.add_action(data,$location,url);
    //         // }
    //
    //     },[],other_data)
    // };

}]);

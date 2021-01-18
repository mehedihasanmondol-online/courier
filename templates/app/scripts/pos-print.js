// item view
app.register.controller("pos_print",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let order_id = $routeParams.order_id;
    let width = 400;
    $scope.pos_width = "width:" + width + "px;margin:auto";
    Models.get_basic_info($http,$rootScope,function () {

        let print_setting = Models.software_setting_by_key("pos_print_width",$rootScope);
        if (print_setting){
            let active_width = print_setting.active;
            width = Number(print_setting[active_width]);
            if (width > 0){
                $scope.pos_width = "width:" + width + "px;margin:auto";
            }
        }
        $scope.doc_type = "invoice";
        $scope.document_sub_type = "cash_sale";
        $scope.software_info = Models.software_info($rootScope);
        Models.get_document($http,$scope,order_id,function (document) {
            $scope.document = document;
        });
    });


}]);

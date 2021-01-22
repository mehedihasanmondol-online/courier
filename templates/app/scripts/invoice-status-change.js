// add item
app.register.controller("invoice_status_change",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $scope.rootScope = $rootScope;
    $scope.data_table_load = false;
    $scope.keyword = "";
    $scope.button_name = "Search";
    $scope.message = "";
    $scope.status = '';
    $scope.document_row_id = 0;
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            $scope.data_table_load = true;
            Models.init_requirement();

        });
        let invoice_status_list = Models.invoice_status_list($rootScope);
        
        $scope.search = function(e){

            let keyCode = e.keyCode || e.which;
            if (keyCode !== 13){
                $scope.message = "Searching...";
                Models.request_sender($http,"get","invoice_last_status",function (data) {
                    $scope.message = "";
                    if (data.invoice_status !== undefined){
                        $scope.document_row_id = data.document_row_id;

                        $scope.message = "Available";
                        let filter_status = Models.filter_in_array(invoice_status_list,{label:data.invoice_status});
                        if (filter_status){
                            let next_status = filter_status.next[0];
                            $scope.button_name = Models.readable_text(next_status);
                            $scope.status = next_status;
                        }
                        else{
                            $scope.button_name = "Search";
                        }
                    }
                    else{
                        $scope.message = "Not available";
                        $scope.document_row_id = 0;
                        $scope.status = "";
                    }
                    // console.log(data);
                },["'"+$scope.keyword+"'"]);
            }

        };

        $scope.submit = function () {
            let other = {
                form_name:".invoice-status-change"
            };

            $scope.rootScope = $rootScope;
            Models.request_sender($http,"post","invoice_status_change",function (data) {
                if (data.assign){
                    if ($( '#dt_tableHeeshab' ).length){
                        let table = $( '#dt_tableHeeshab' ).dataTable().api();
                        table.draw();
                    }

                    $scope.keyword = "";
                    $scope.message = "Assigned";
                    $timeout(function () {
                        $scope.message = "";
                    },1000);

                    $scope.document_row_id = 0;
                    $scope.status = "";
                    $scope.button_name = "Search";

                    Models.init_requirement();

                }
                // console.log(data);
            },[],other,$scope);
        };
    });

}]);

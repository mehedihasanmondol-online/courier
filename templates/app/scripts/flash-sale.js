// flash sale
app.register.controller("flash_sale",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {

    let start_time = $routeParams.start_time;
    let end_time = $routeParams.end_time;

    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","check_flash_sale",function (data) {
            if (data.status){
                Models.countdown_plugin().init({
                    end_time:end_time,
                    onFinish:function () {
                        $route.reload();
                    }
                });
                //// items load
                $scope.limit = '20';
                $scope.total = 0;
                $scope.skip = 0;
                $scope.query_data = {
                    pos:true,
                    customer_end_sale:true,
                    flash_sale:true,
                    start_time:start_time,
                    end_time:end_time
                };
                $scope.collection_name = "branch_items";
                $rootScope.rows = [];

                let sql = "";
                let sql_data = {};
                $scope.query_data.sql = sql;
                $scope.query_data.sql_data = sql_data;
                $scope.query_data.products = true;
                $scope.query_data.branch_id = data.branch_id;
                $scope.contact_list_init = function(){
                    Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                        // console.log(data);
                        $timeout(function () {
                            $scope.first_load = true;
                            $scope.items_load_switch = 1;
                            $timeout(function () {
                                Models.image_size_adjustment();
                            });
                        });
                    },function () {
                        $scope.first_load = true;
                        $scope.items_load_switch = 1;
                    })
                };
                $scope.contact_list_load = function(call_back=function () {}){
                    Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                        // console.log(data);
                        call_back(data);
                        $timeout(function () {
                            Models.image_size_adjustment();
                        });
                    })
                };
                Models.total_counter($http,$scope,function (data) {
                    $scope.total = data.total;
                    $scope.contact_list_init();
                });
            }
            else{
                $scope.first_load = true;
                $scope.items_load_switch = 1;
            }


        },["'"+start_time+"'","'"+end_time+"'"]);


    });


}]);

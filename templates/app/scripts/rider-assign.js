// add item
app.register.controller("rider_assign",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.department = $routeParams.department;

    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            Models.controller_finder($http,$rootScope,{
                key_name:"reference",
                sale_reference:true,
                controller_type:"worker",
                department:$scope.department,
                onInitialize:function () {

                }
            });

            $scope.get_parcels = function () {
                let other = {
                    data:{
                        search_keyword:$("[name='search_keyword']").val()
                    }
                };
                Models.request_sender($http,"get","unassigned_parcels",function (response) {
                    if (response.status){
                        $(".parcel-container").html(Models.compiler($("#parcels").html(),{
                            data:response.data
                        }));
                        Models.init_requirement();
                        $('#mark_all').on('ifChecked', function(event){
                            $("[name='document_row_ids[]']").each(function () {
                                $(this).iCheck("check");
                            });

                        });

                        $('#mark_all').on('ifUnchecked', function(event){
                            $("[name='document_row_ids[]']").each(function () {
                                $(this).iCheck("uncheck");
                            });
                        });

                    }



                },["'"+$scope.department+"'"],other);
            };
            Models.init_requirement();
            $scope.get_parcels();
        });
    });
    $scope.submit = function () {
        let other = {
            form_name:".rider-assign",
            data:{
                department:$scope.department
            }
        };

        Models.request_sender($http,"update","assign_rider",function (data) {
            if (data.status){
                Models.notify("Assigned");
                $route.reload();

            }
            // console.log(data);
        },[],other,$scope);
    };
    $scope.search = function () {
        $scope.get_parcels();
    }
}]);

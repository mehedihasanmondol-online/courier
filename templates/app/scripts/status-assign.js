// add item
app.register.controller("status_assign",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.status = $routeParams.status;
    $scope.page_title = "";
    if ($scope.status == 'receivable'){
        $scope.page_title = "Receive status assign"
    }
    else if ($scope.status == 'shippable'){
        $scope.page_title = "Ship status assign"
    }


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
            Models.custom_selectize(".area-selector",{
                onInitialize:function () {
                    let that = this;
                    Models.get_courier_pricing_rules($http,$rootScope,function (pricing_rules) {
                        for(let item of pricing_rules){
                            that.addOption({
                                label:item.name,
                                value:item.id
                            });
                        }
                    })
                },
                onChange:function () {
                    $scope.search();
                }
            });

            $scope.get_parcels = function () {
                let other = {
                    data:{
                        location:$("[name='area']").val(),
                    }
                };

                Models.request_sender($http,"get","status_wise_parcels",function (response) {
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



                },["'"+$scope.status+"'"],other);
            };
            Models.init_requirement();
            $scope.get_parcels();
        });
    });

    $scope.submit = function () {
        let other = {
            form_name:".rider-assign",
            data:{
                status:$scope.status === 'shippable' ? 'shipped' : 'received'
            }
        };

        Models.request_sender($http,"update","assign_bulk_status",function (data) {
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

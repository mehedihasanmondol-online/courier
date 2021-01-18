// product section block sorting
app.register.controller("section_block_sorting",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let section_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","product_section_info",function (data) {
            $scope.item = data;
            // console.log(data);
        },["'"+section_id+"'",true]);

        $scope.submit = function () {
            let others = {
                data:{
                    table_name:"product_section_blocks"
                }
            };
            let data_list = [];
            if ($(".item").length){
                let i = 1;
                $(".item").each(function () {
                    let id = $(this).attr("data-id");
                    let sl  = i;
                    data_list.push({
                        name:"ids[]",
                        value:id
                    });
                    data_list.push({
                        name:"serials[]",
                        value:sl
                    });

                    i++;
                });
                others.data_list = data_list;
                Models.request_sender($http,"update","content_sorting",function (data) {
                    if (data.status){
                        Models.notify("Updated");
                    }
                    // console.log(data);
                },[],others);
            }
            else{
                Models.notify("items empty");
            }

        };
    })
}]);


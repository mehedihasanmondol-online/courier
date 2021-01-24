// vendor wallet logs
app.register.controller("vendor_wallet_logs",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","vendor_wallet_data",function (data) {
            $scope.account = data;
            $timeout(function () {
                Models.init_requirement();
                let overlay = altair_md.card_overlay();
                if (data.balance <= 0 ){
                    $(".recharge-overlay .md-card-overlay-content").addClass("disabled");
                }
            });


        });
    });

    $scope.submit = function () {
        let other_data = {
            form_name:".recharge-form",
            data:{
                document_type: "wallet",
                document_sub_type: "wallet_withdrawal"
            }
        };

        Models.request_sender($http,'post',"add_vendor_wallet_withdrawal",function (data) {
            // console.log(data);
            if (data.status){
                Models.notify("Done");
                Models.request_sender($http,"get","vendor_wallet_data",function (data) {
                    $scope.account = data;
                });
            }
            else{
                Models.notify("Failed");
            }
        },[true],other_data)
    };

}]);

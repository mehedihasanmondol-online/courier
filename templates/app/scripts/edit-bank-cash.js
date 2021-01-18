app.register.controller("edit_bank_cash",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        let bank_id = $routeParams.bank_cash_id;
        Models.request_sender($http,"get","bank_cash_info",function (data) {
            $scope.bank_cash = data;

            /// let's work here for add information
            $timeout(function () {
                Models.init_requirement();
                Models.custom_selectize(".bank-cash-selectize",{
                    onInitialize:function () {
                        let that = this;
                        Models.get_bank_cash_types($http,$rootScope,function (data) {
                            for(let item of data){
                                let new_object = {
                                    label: item.name,
                                    value:item.label
                                };
                                that.addOption(new_object);
                            }
                            that.setValue($scope.bank_cash.type);
                        })
                    }
                })
            });
            $scope.submit = function () {
                let other_data = {
                    form_name:".edit-bank-cash",
                    data: {
                        bank_id:$scope.bank_cash.bank_id,
                        edit:true
                    }
                };
                Models.request_sender($http,'update',"edit_bank_cash",function (data) {
                    // console.log(data);
                    if (data.status){
                        let url = "/bank-cash/"+$scope.bank_cash.bank_id;
                        Models.add_action(data,$location,url);
                    }

                },[],other_data)
            };
            $scope.initial_balance = 0;
            $scope.initial_description_switch = function () {
                let desc_element = $(".initial-description");
                let amount = Number($scope.initial_balance);
                if (amount){
                    desc_element.removeClass("uk-hidden");
                }
                else{
                    desc_element.addClass("uk-hidden");
                }
            }

        },["'"+bank_id+"'"]);

    });

}]);


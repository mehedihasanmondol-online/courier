// SMS logs
app.register.controller("sms_logs",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","sms_account_data",function (data) {
            $scope.account = data;
            // console.log(data);
            $timeout(function () {
                Models.init_requirement();
                let overlay = altair_md.card_overlay();

                let branch_id = "first_branch";
                let customer_payments = true;
                $scope.customer_payments = customer_payments;
                if ($(".payment-method-selectize").length){
                    Models.custom_selectize(".payment-method-selectize",{
                        onInitialize: function () {
                            let selectize = this;
                            Models.get_bank_cashes($http,$rootScope,function (data) {
                                // console.log(data);
                                for (let item of data){
                                    let new_object = new Object();
                                    Object.assign(new_object,item);
                                    if (!item.account_number){
                                        item.account_number = '';
                                    }
                                    if (item.type === "cash"){
                                        new_object.account_number = "";
                                    }
                                    else{
                                        new_object.account_number = "Ac: "+item.account_number;
                                    }

                                    new_object.label = item.name;
                                    new_object.value = item.bank_id;
                                    if (item.type !== "self"){
                                        if ($scope.customer_payments){
                                            if (new_object.type !== "cash"){
                                                selectize.addOption(new_object);
                                            }
                                        }
                                        else{
                                            selectize.addOption(new_object);
                                        }
                                    }


                                }
                            },branch_id,customer_payments);

                        },
                        onChange:function (value) {
                            let bank_reconciliation_checkbox = $("#bank_reconciliation");
                            let mobile_bank_reconciliation_checkbox = $("#mobile_bank_reconciliation");
                            mobile_bank_reconciliation_checkbox.iCheck("uncheck");
                            bank_reconciliation_checkbox.iCheck("uncheck");
                            let reconciliation_required = false;
                            if ($scope.customer_payments){
                                reconciliation_required = true;
                            }
                            else if ($scope.public_view){
                                reconciliation_required = true;
                            }

                            let bank_id_selectize = this;
                            let options = Models.get_list_from_selectize(bank_id_selectize);
                            let bank_id = bank_id_selectize.getValue();
                            // get this bank info
                            let bank_info = Models.custom_filter(options,"value",bank_id);
                            if (bank_info !== undefined){
                                let type_name = bank_info.type;
                                Models.payment_details_switch(type_name,reconciliation_required);
                            }
                            else{
                                // Models.notify("Bank type undefined");
                            }
                            overlay.rearrange();

                        },
                        render: {
                            option: function(data, escape) {
                                return  '<div class="option">' +
                                    '' + escape(data.name) +
                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                    '</div>';
                            },
                            item: function(data, escape) {
                                return '<div class="item">' +
                                    '' + escape(data.name) +
                                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                                    '</div>';
                            }
                        },
                    });
                }

            });


        });
    });

    $scope.submit = function () {
        let other_data = {
            form_name:".recharge-form",
            data:{
                document_type: "sms",
                document_sub_type: "sms_recharge"
            }
        };
        let bank_id_selectize = $(".payment-method-selectize").get(0).selectize;
        let options = Models.get_list_from_selectize(bank_id_selectize);
        let bank_id = bank_id_selectize.getValue();
        // get this bank info
        let bank_info = Models.custom_filter(options,"value",bank_id);
        if (bank_info !== undefined){
            let type_name = bank_info.type;
            other_data.data.bank_type = type_name;
            other_data.data.payment_mode = type_name;
        }
        else{
            Models.notify("Bank type undefined");
            return ;
        }

        Models.request_sender($http,'post',"add_sms_recharge",function (data) {
            if (data.status){
                Models.notify("Done");
                Models.request_sender($http,"get","sms_account_data",function (data) {
                    $scope.account = data;
                });
            }
            else{
                Models.notify("Failed");
            }
        },[true],other_data)
    };

}]);

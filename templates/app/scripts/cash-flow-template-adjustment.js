//cash flow template adjustment
app.register.controller("cash_flow_template_adjustment",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","cash_flow_template",function (data) {
            let template = data.cash_flow_template;
            let categories = [];
            let main_heads = ['operating_activities','investing_activities','financing_activities'];
            for (let head of main_heads){
                let filter = Models.filter_in_array(template,{parent:head},true);
                let readable_name_of_head = Models.readable_text(head);
                let category = {
                    head_name: readable_name_of_head,
                    head_label:head,
                    fields:[]
                };
                if (filter){
                    for (let filed of filter){
                        let keys_of_fields = Object.keys(filed);
                        let category_name = keys_of_fields[1];
                        category.fields.push({
                            name:Models.readable_text(category_name),
                            label:category_name,
                            flow_type:filed.flow_type,
                            account_ids:filed[category_name].join(",")
                        })
                    }
                }
                categories.push(category);
            }
            $scope.categories = categories;
            $timeout(function () {
                Models.init_requirement();
                Models.custom_selectize(".accounts-selectize",{
                    optgroupField:"category_name",
                    searchField:["label","category_name"],
                    options:[

                    ],
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                    onInitialize:function () {
                        let that = this;
                        Models.get_document_save_receipt_items($http,$rootScope,function (data_list) {
                            let groups = [''];
                            for (let item_info of data_list){
                                let new_option = {
                                    label:item_info.name,
                                    value:item_info.id,
                                    category_name:item_info.parent_name,

                                };
                                that.addOption(new_option);
                                groups.push(item_info.parent_name);

                            }
                            groups = Models.unique_array(groups);
                            for (let group_name of groups){
                                that.addOptionGroup(group_name,{
                                    value:group_name,
                                    label:group_name,
                                });
                            }
                            let default_values = $(that.$input).attr("data-value").split(",");
                            for (let value of default_values){
                                that.addItem(value);
                            }
                        });
                    },
                    onChange:function () {
                        Models.selectize_height_reinitialized(this);
                    }
                });
            });
        });
        $scope.submit = function () {
            let others = {
                form_name:".cash_flow_template_adjustment",
            };

            Models.request_sender($http,"update","cash_flow_template_adjustment",function (data) {
                if (data.status){
                    Models.notify("Done");
                    let id = data.id;
                    let index = Models.index_number($rootScope.save_sub_domains,"id",id);
                    if (index !== -1){
                        $rootScope.save_sub_domains[index].domain = data.domain;
                    }
                }
            },[],others);
        };
    });

}]);

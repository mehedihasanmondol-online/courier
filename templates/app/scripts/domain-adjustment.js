//domain adjustment
app.register.controller("domain_adjustment",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        Models.custom_selectize(".sub-domain-selectize",{
            searchField: ['label','value','company_name'],

            onInitialize:function () {
                let that = this;
                Models.get_save_sub_domains($rootScope,function (data) {
                    let sub_domains = data;
                    if (!sub_domains.length){
                        let value = "";
                        Models.request_sender($http,"get","estimate_sub_domains",function (data) {
                            if (data.find_data !== undefined){
                                for (let sub_domain_info of data.find_data){
                                    $rootScope.save_sub_domains.push(sub_domain_info);
                                    sub_domain_info.label = sub_domain_info.sub_domain;
                                    sub_domain_info.value = sub_domain_info.id;
                                    that.addOption(sub_domain_info);
                                }
                            }

                        },["'"+value+"'"]);
                    }
                    else{
                        for (let domain_info of sub_domains){
                            domain_info.label = domain_info.sub_domain;
                            domain_info.value = domain_info.id;
                            that.addOption(domain_info);
                        }
                    }

                });
            },
            onType:function (value) {
                let that = this;
                let instance = this;
                let user_id = "";
                if (!that.currentResults.total){
                    Models.request_sender($http,"get","estimate_sub_domains",function (data) {
                        if (data.find_data !== undefined){
                            for (let sub_domain_info of data.find_data){
                                $rootScope.save_sub_domains.push(sub_domain_info);
                                sub_domain_info.label = sub_domain_info.sub_domain;
                                sub_domain_info.value = sub_domain_info.id;
                                that.addOption(sub_domain_info);
                            }
                            that.refreshOptions();
                        }

                    },["'"+value+"'"]);
                }

            },
            render: {
                option: function(data, escape) {
                    return  '<div class="option">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-helper">' + escape(data.company_name) + '</span>' +
                        '</div>';
                },
                item: function(data, escape) {
                    return '<div class="item">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-helper">' + escape(data.company_name) + '</span>' +
                        '</div>';
                }
            },
            onChange:function (value) {
                let instance = this;
                let options = Models.get_list_from_selectize(this);
                let filter = Models.filter_in_array(options,{
                    value:value
                });
                let domain_field = $("[name='domain']");
                domain_field.val("");
                if (filter){
                    domain_field.val(filter.domain);
                }
                Models.init_requirement();

            }
        });
        Models.init_requirement();
        $scope.submit = function () {
            let others = {
                form_name:".domain-adjust",
            };

            Models.request_sender($http,"update","domain_adjustment",function (data) {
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

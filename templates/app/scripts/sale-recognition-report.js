// sale recognition report
app.register.controller("sale_recognition_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let page_name = Models.page_name($location);
    $scope.page_title = "Sale requisition report";
    let visible_columns = [];

    let loaded = 0;
    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(){
            $scope.report_switch = 0;
            $scope.total = 0;
            $scope.total_data = {};
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","stock_in_out_report",function (response) {
                // console.log(response);
                $scope.report_switch = 1;
                $timeout(function () {
                    $scope.total = response.total;
                    $scope.total_data = response.total_data;
                    $scope.start_date = response.start_date;
                    $scope.end_date = response.end_date;
                    $scope.report_info = response.report_info;
                    $scope.print_time = response.print_time;
                    Models.load_data_by_scroll(response.rows,$rootScope,function () {
                    });
                    let table = $(".uk-table").eq(0);
                    if (table.length){
                        let headings = [];
                        let i = 1;
                        $(table).find("th").each(
                            function () {
                                let ob = {
                                    name:$(this).text(),
                                    id:i
                                };
                                let check_status = 1;
                                if (visible_columns[i-1] !== undefined){
                                    check_status = visible_columns[i-1];
                                }
                                ob.status = check_status;
                                headings.push(ob);
                                i++;
                            }
                        );

                        let columns_template = $(".columns-template").html();
                        if (columns_template !== undefined){
                            let output = Models.compiler(columns_template,headings);
                            $(".column-selector-parent").html(output);
                            Models.init_requirement();
                            function column_arrange(visible_change=false){
                                let i = 0;
                                $(".column-selector-parent [type='checkbox']").each(function () {
                                    let status = $(this).prop("checked");
                                    let head = table.find("th").eq(i);
                                    table.find("tr").each(function () {
                                        let column = $(this).find("td").eq(i);
                                        if (status){
                                            column.removeClass("uk-hidden");
                                        }
                                        else{
                                            column.addClass("uk-hidden");
                                        }
                                    });

                                    if (status){
                                        head.removeClass("uk-hidden");
                                        if (visible_change){
                                            visible_columns[i] = 1;
                                        }

                                    }
                                    else{
                                        head.addClass("uk-hidden");
                                        if (visible_change){
                                            visible_columns[i] = 0;
                                        }

                                    }

                                    i++;
                                });
                            }
                            column_arrange();

                            $(".column-selector-parent [type='checkbox']").on("ifChanged",function () {
                                column_arrange(true);
                            });
                        }

                        if (!loaded){
                            table.find("th").each(function () {
                                visible_columns.push(1);
                            });
                            loaded = 1;
                        }
                    }

                });

            },["'sale'"],other);
        };
        $scope.export_as_excel = function(){
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","stock_in_out_report",function (response) {;
                if (response.status){
                    Models.file_downloader($http,response,function () {

                    })
                }
            },["'sale'",true],other);

        };
        Models.init_requirement();
        let options = {
            type:"ware_house_type",
            class_name:".ware-house-type",
            editable:false,
            onChange:function (value,instance) {
                let user_selector = $(".user-selector");
                if (user_selector.length && user_selector.get(0) !== undefined){
                    user_selector.get(0).selectize.clearOptions();
                    user_selector.get(0).selectize.trigger("initialize");
                }
            }
        };
        Models.tag_chooser($http,$scope,function (element) {
            let options = Models.get_list_from_selectize(element);
            let filter_local_purchase = Models.filter_in_array(options,{label:'local purchase'},false,false,true);
            if (filter_local_purchase){
                element.removeOption(filter_local_purchase.value);
            }
        },options);
        Models.custom_selectize(".report-branch-selectize",{
            onInitialize:function () {
                let instance = this;
                Models.get_branches($http,$rootScope,function (branches) {
                    for(let branch of branches){
                        instance.addOption({
                            value:branch.branch_id,
                            label:branch.name
                        });
                    }
                    let logged_branch = Models.logged_branch_id($rootScope);
                    instance.setValue(logged_branch);
                });
                instance.addOption({
                    label:"All delivery center",
                    value:"all"
                });
            }
        });
        Models.date_shortcut_of_report(function () {
            $scope.update_report();
        });

        Models.item_selectize($http,$rootScope).init();
        Models.custom_selectize(".user-selector",{
            searchField: ['label','value','member_id','company_name','bangla_company_name','name'],
            onInitialize:function () {
                let that = this;
                let user_type = "ware_house";
                let ware_house_type = "";
                let ware_house_selector = $(".ware-house-type select");
                if (ware_house_selector.length && ware_house_selector.get(0).selectize !== undefined){
                    ware_house_type = ware_house_selector.get(0).selectize.getValue();
                }

                Models.get_document_save_users($rootScope,function (data) {
                    let users = data;
                    users = Models.filter_in_array(users,{ware_house_type_id:ware_house_type},true);
                    for (let user_info of users){
                        user_info.label = user_info.company_name;
                        user_info.value = user_info.user_id;
                        that.addOption(user_info);
                    }
                    if (!users.length){
                        Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                            // console.log(data);
                            if (data.find_data !== undefined){
                                let users = data.find_data;
                                users = Models.filter_in_array(users,{ware_house_type_id:ware_house_type},true);

                                for (let user_info of users){
                                    $rootScope.document_save_users.push(user_info);
                                    user_info.label = user_info.company_name;
                                    user_info.value = user_info.user_id;
                                    that.addOption(user_info);
                                }
                            }

                        },["'"+user_type+"'","''"]);
                    }
                });

            },
            onType:function (value) {
                let that = this;
                if (!that.currentResults.total){
                    let user_type = "ware_house";
                    let ware_house_type = "";
                    let ware_house_selector = $(".ware-house-type .selectize-control");
                    if (ware_house_selector.length && ware_house_selector.get(0) !== undefined){
                        ware_house_type = ware_house_selector.get(0).selectize.getValue();
                    }

                    Models.request_sender($http,"get","estimate_customer_vendors",function (data) {
                        // console.log(data);
                        if (data.find_data !== undefined){
                            let users = data.find_data;
                            users = Models.filter_in_array(users,{ware_house_type_id:ware_house_type},true);

                            for (let user_info of users){
                                $rootScope.document_save_users.push(user_info);
                                user_info.label = user_info.company_name;
                                user_info.value = user_info.user_id;
                                that.addOption(user_info);
                            }
                            that.refreshOptions();
                        }

                    },["'"+user_type+"'","'"+value+"'"]);
                }

            },
            render: {
                option: function(data, escape) {
                    return  '<div class="option">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-extra">' + escape(data.address_line_1) +'</span>' +
                        '</div>';
                },
                item: function(data, escape) {
                    return '<div class="item">' +
                        '' + escape(data.label) +
                        '<span class="uk-display-block select-option-extra">' + escape(data.address_line_1) +'</span>' +
                        '</div>';
                }
            },
        });
        Models.report_content_copier();



    });
}]);

// stock report
app.register.controller("stock_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let page_name = Models.page_name($location);
    $scope.page_title = "Stock report";
    let visible_columns = [];

    let loaded = 0;

    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","stock_report",function (response) {
                // console.log(response);
                if (response.status){
                    $scope.rows = response.rows;
                    $scope.report_info = response.report_info;
                    $scope.print_time = response.print_time;
                }
                $scope.report_switch = 1;
                $timeout(function () {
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
            },[],other);
        };
        $scope.export_as_excel = function(){
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","stock_report",function (response) {;
                if (response.status){
                    Models.file_downloader($http,response,function () {

                    })
                }
            },[true],other);

        };
        Models.init_requirement();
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
                $scope.update_report();
            }
        });
        // Models.date_shortcut_of_report(function () {
        //     // $scope.update_report();
        // });

        let options = {
            type:"item_brand",
            editable:false,
            class_name:".brand-chooser"
        };
        Models.tag_chooser($http,$scope,function (element) {

        },options);
        options = {
            type:"item_group",
            editable:false,
            class_name:".group-chooser"
        };
        Models.tag_chooser($http,$scope,function (element) {

        },options);

        Models.item_selectize($http,$rootScope).init();
        Models.custom_selectize(".category-selectize",{
            onInitialize:function () {
                let that = this;
                that.addOption({
                    label:"Uncategorized",
                    value:0
                });
                Models.request_sender($http,"get","categories",function (response) {
                    if (response.find_data !== undefined){
                        for(let item of response.find_data){
                            item.label = item.name;
                            item.value = item.id;
                            that.addOption(item);
                        }
                    }
                });

            }
        });

        Models.report_content_copier();



    });
}]);

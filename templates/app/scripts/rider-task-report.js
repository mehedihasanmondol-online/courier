// rider task report
app.register.controller("rider_task_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let page_name = Models.page_name($location);
    $scope.page_title = "Rider task report";
    let visible_columns = [];

    let loaded = 0;

    Models.get_basic_info($http,$rootScope,function () {
        $scope.update_report = function(){
            $scope.report_switch = 0;
            let other = {
                form_name:".report-form"
            };
            Models.request_sender($http,"get","rider_task_report",function (response) {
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
            Models.request_sender($http,"get","rider_task_report",function (response) {;
                if (response.status){
                    Models.file_downloader($http,response,function () {

                    })
                }
            },[true],other);

        };
        Models.init_requirement();

        Models.request_sender($http,"get","courier_dates",function (response) {
            if (response.status) {
                $scope.date_range_start_date = response.data.start_date;
                $scope.date_range_end_date = response.data.end_date;
            }

            Models.controller_finder($http,$rootScope,{
                key_name:"reference",
                sale_reference:true,
                controller_type:"worker",
                set_first:true,
                onInitialize:function () {
                    Models.date_shortcut_of_report(function (instance) {
                        $scope.update_report(function () {

                        });
                    },{
                        start_date:response.data.start_date,
                        end_date:response.data.end_date,
                        default_value:'Today'
                    });

                }
            });

            Models.init_requirement();

        });

        Models.report_content_copier();



    });
}]);

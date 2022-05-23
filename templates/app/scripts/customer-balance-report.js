// sales report
app.register.controller("customer_balance_report",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.report_switch = 0;
    let page_name = Models.page_name($location);
    $scope.page_title = "To be received report";
    let visible_columns = [];

    let loaded = 0;

    Models.handlebars_resource(function () {
        $scope.$applyAsync(function () {
            Models.get_basic_info($http,$rootScope,function () {
                $scope.update_report = function(){
                    $scope.report_switch = 0;
                    let other = {
                        form_name:".report-form"
                    };
                    Models.request_sender($http,"get","customer_balance_report",function (response) {
                        // console.log(response);
                        $scope.report_switch = 1;
                        $timeout(function () {

                            $scope.equation = response.equation;
                            $scope.start_date = response.start_date;
                            $scope.end_date = response.end_date;
                            $scope.report_info = response.report_info;
                            $scope.print_time = response.print_time;
                            Models.load_data_by_scroll(response.data,$rootScope,function () {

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
                    },[],other);

                };

                $scope.export_as_excel = function(){
                    let other = {
                        form_name:".report-form"
                    };
                    Models.request_sender($http,"get","customer_balance_report",function (response) {
                        if (response.status){
                            Models.file_downloader($http,response,function () {

                            })
                        }
                    },[true],other);

                };

                Models.customer_vendor_finder($http,$rootScope,{
                    key_name:"document_customer_vendor",
                    element:".end-user-finder",
                    onInitialize:function (instance) {
                        // instance.addOption({
                        //     label:"All",
                        //     value:"all",
                        //     name:"All",
                        //     address:"",
                        //     user_type:"",
                        //     mobile:""
                        //
                        // });
                        //
                        // instance.setValue('all');
                        // if (user_id !== undefined){
                        //     instance.setValue(user_id);
                        // }
                    }

                });

                Models.custom_selectize(".amount-type-selectize",{
                    options:[
                        {
                            label:"Without zero balance",
                            value:'without_zero',
                        },
                        {
                            label:"Only zero balance",
                            value:'zero',
                        },
                        {
                            label:"All",
                            value:'all',
                        },

                    ],
                    onInitialize:function () {
                        this.setValue('without_zero');
                        Models.selectize_height_reinitialized(this);
                    },
                });

                Models.custom_selectize(".status-selectize",{
                    options:[
                        {
                            label:"Active",
                            value:1,
                        },
                        {
                            label:"Inactive",
                            value:0,
                        },
                        {
                            label:"All",
                            value:3,
                        },

                    ],
                    onInitialize:function () {
                        this.setValue(3);
                        $scope.update_report();
                    },
                });




                Models.init_requirement();
                Models.report_content_copier();


            });
        });
    });


}]);
// item view
app.register.controller("item",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    let item_id = $routeParams.item_id;
    let page_name = Models.page_name($location);
    let function_params = ["'"+item_id+"'",false,true,false,true,true];
    let function_name = "item_info";
    if (page_name === "item-details"){
        function_name = "item_info_by_branch_item_code";
        function_params = ["'"+item_id+"'",false,true,true,true];
    }

    $scope.main_content_height_set = function(){
        let image_content = $(".image-content");
        let item_content = $(".item-content");
        let image_height = image_content.height();
        let item_height = item_content.height();
        if (item_height > image_height){
            item_content.height(item_height);
            image_content.height(item_height);
        }
        else if(item_height < image_height){
            item_content.height(image_height);
            image_content.height(image_height);
        }
    };

    Models.get_basic_info($http,$rootScope,function () {
        let invoice_bill_options = Models.software_setting_by_key("invoice_bill_options",$rootScope);
        if (invoice_bill_options){
            if (invoice_bill_options.vat == 1){
                $scope.vat_switch = 1;
            }
            if (invoice_bill_options.commission == 1){
                $scope.commission_switch = 1;
            }
            if (invoice_bill_options.labor_cost == 1){
                $scope.labor_cost_switch = 1;
            }

        }


        Models.request_sender($http,"get",function_name,function (data) {
            $scope.ratings = [];
            $scope.average = 0;
            $scope.item = data;
            $rootScope.preview_item = data;
            $scope.page_permission = true;
            if (page_name === "item-details"){
                $timeout(function () {
                    $("#tabs_1").on("change.uk.tab",function (event,active) {
                        $(".documents-flow-table .md-card-content").css({
                            "padding-top": "0px"
                        });
                        let tab_name = active.find("a").text();
                        if (tab_name.toLowerCase() === "review"){
                            $(".documents-flow-table").removeClass("uk-hidden");
                            let rating_instance = Models.rating_plugin();
                            rating_instance.init({
                                enabled: false,
                                starHeight: 16,
                                step: true,
                                element:".rating"
                            });
                            rating_instance.init({
                                enabled: false,
                                starHeight: 16,
                                step: true,
                                element:"#rating2"
                            })
                        }
                        else{
                            $(".documents-flow-table").addClass("uk-hidden");
                        }

                    });
                    altair_md.checkbox_radio();
                    altair_forms.switches();
                    if (Number(data.promotion_status)){
                        Models.countdown_plugin().init({
                            end_time:data.end_time,
                            onFinish:function () {
                                $route.reload();
                            }
                        });
                    }
                    Models.image_zoom_plugin().init({},function (instance) {
                        altair_uikit.reinitialize_grid_margin();
                        if ($window.width() >= 768){
                            $scope.main_content_height_set();
                        }

                        $(".video-thumbnail").on("mouseenter",function () {
                            let video_preview = $(".video-preview");
                            let video_link = $(this).attr("data-video-link");
                            video_preview.removeClass("uk-hidden");
                            $(".xzoom").addClass("uk-hidden");
                            if ($(".video-preview").attr("src") === ""){
                                video_preview.attr("src",video_link);
                                $window.resize();
                            }
                            $(".xzoom-thumbs").find(".xzoom-gallery").removeClass("xactive");
                            $(this).addClass("xactive").css({
                                "border-color":"#4aaad2"
                            });
                        });
                        $(".video-thumbnail").trigger("mouseenter");

                        $(".xzoom-gallery").on("mouseenter",function () {
                            $(".video-preview").addClass("uk-hidden");
                            $(".xzoom").removeClass("uk-hidden");
                            $(".video-thumbnail").removeClass("xactive").css({
                                "border-color":"#cecece"
                            });
                        });


                    });
                    let rating_instance = Models.rating_plugin();
                    rating_instance.init({
                        enabled: false,
                        starHeight: 16,
                        step: true
                    });
                    rating_instance.init({
                        enabled: false,
                        starHeight: 16,
                        step: true,
                        element:"#rating2"
                    })
                });

                /// promotion rules info
                Models.request_sender($http,"get","store_info_by_branch_item_code",function (data) {
                    $scope.store = data;
                    if (data.branch_id !== undefined){
                        //// items load
                        $scope.limit = '20';
                        $scope.total = 0;
                        $scope.skip = 0;
                        $scope.query_data = {
                            pos:true,
                            customer_end_sale:true
                        };
                        $scope.collection_name = "branch_items";
                        $rootScope.rows = [];

                        let sql = "";
                        let sql_data = {};
                        $scope.query_data.sql = sql;
                        $scope.query_data.sql_data = sql_data;
                        $scope.query_data.products = true;
                        $scope.query_data.branch_id = data.branch_id;
                        $scope.query_data.exclude_branch_item_id = $scope.item.branch_item_id;
                        $scope.contact_list_init = function(){
                            Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                                // console.log(data);
                                $timeout(function () {
                                    $scope.first_load = true;
                                    $scope.items_load_switch = 1;
                                    $timeout(function () {
                                        Models.image_size_adjustment();
                                        $scope.store_banner_size();
                                    });
                                });
                            },function () {
                                $scope.first_load = true;
                                $scope.items_load_switch = 1;
                            })
                        };
                        $scope.contact_list_load = function(call_back=function () {}){
                            Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                                // console.log(data);
                                call_back(data);
                                $timeout(function () {
                                    Models.image_size_adjustment();
                                    $scope.store_banner_size();
                                });
                            })
                        };
                        Models.total_counter($http,$scope,function (data) {
                            $scope.total = data.total;
                            $scope.contact_list_init();
                        });
                    }
                },["'"+item_id+"'"]);
            }
            else{
                altair_forms.switches();
            }



        },function_params);

        $scope.store_banner_size = function(){
            let banner_height = $(".banner").outerHeight();
            $(".store-info,.company-profile").css("min-height",banner_height+"px");
        };



    });


}]);

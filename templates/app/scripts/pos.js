// POS
app.register.controller("pos",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {

    $scope.limit = '50';
    $scope.total = 0;
    $scope.skip = 0;
    $scope.query_data = {
        pos:true,
        customer_end_sale:true
    };
    $scope.collection_name = "branch_items";
    $rootScope.rows = [];
    $scope.rootScope = $rootScope;
    $scope.layout_type = "grid";
    $scope.category_id = 0;
    $scope.selected_category = 0;
    $scope.layout_found = 0;
    $scope.items_loaded = 0;

    if ($routeParams.layout !== undefined){
        $scope.layout_type = $routeParams.layout;
        $scope.layout_found = 1;
    }

    if ($routeParams.category_id !== undefined){
        $scope.category_id = $routeParams.category_id;
        $scope.selected_category = $routeParams.category_id;
    }

    $rootScope.search_switch = true;
    $rootScope.layout_type = $scope.layout_type;
    /// mobile pos

    let page_name = Models.page_name($location);
    if (page_name !== "products"){
        $rootScope.shortcut_important_list_switch = 1;
    }

    $rootScope.products_page = true;
    $scope.grid_margin_reinitialize = function () {
        $timeout(function () {
            altair_uikit.reinitialize_grid_margin();

        },500);

    };
    // if (page_name === "products"){
    //     $rootScope.products_page = true;
    // }
    let route = [
        {
            link:"products/",
            name:"Products",
            click_able:true
        },
    ];


    $scope.route_initialize = function () {
        if ($rootScope.products_page){
            let route_template = $(".route-template").html();
            if (route_template !== undefined){
                let output = Models.compiler(route_template,route);
                $("#breadcrumbs").html(output);
            }
        }
    };

    $scope.slider_init = function(){
        Models.request_sender($http,"get","get_slider",function (slider) {
            $scope.slider_loaded = true;

            if (slider.id !== undefined){
                $scope.main_slider = slider;
            }
            else{

            }
        },["'main'"]);

    };

    $scope.main_slider_uikit = function(){
        $timeout(function () {
            Models.image_size_adjustment();
            UIkit.slideshow(".main-slider",{autoplay:true,animation:'swipe'});
        });
    };
    $scope.section_slider_uikit = function(id){
        $timeout(function () {
            let slider = $("#slider_"+id).closest(".section-slider");
            Models.image_size_adjustment();
            UIkit.slider(slider,{infinite:false,autoplayInterval: '5000'});
        });
    };

    $scope.sections_init = function(){
        Models.request_sender($http,"get","product_sections",function (section_data) {
            $scope.sections_loaded = true;
            // console.log(section_data);
            if (section_data.find_data !== undefined){
                $scope.sections = section_data.find_data;
            }
        });
    };

    $scope.search_switch = 1;
    $rootScope.search_bar_init = function(){
        $scope.pos_switch = false;
        Models.get_basic_info($http,$rootScope,function (data) {
            $scope.software_info = Models.software_info($rootScope);
            Models.get_categories($http,$rootScope,function (categories) {
                let category_info = Models.filter_in_array(categories,{id:$scope.category_id});
                let parent_info = 0;
                let grand_parent_info = 0;
                if (category_info){
                    parent_info = Models.filter_in_array(categories,{id:category_info.parent_id});
                    if (parent_info){
                        grand_parent_info = Models.filter_in_array(categories,{id:parent_info.parent_id});
                    }
                }
                if (grand_parent_info){
                    route.push({
                        name:grand_parent_info.name,
                        link:"products/"+$scope.layout_type+"/"+grand_parent_info.id,
                        click_able:true,
                    });
                }
                if (parent_info){
                    route.push({
                        name:parent_info.name,
                        link:"products/"+$scope.layout_type+"/"+parent_info.id,
                        click_able:true,
                    });
                }
                if (category_info){
                    route.push({
                        name:category_info.name,
                        link:"products/"+$scope.layout_type+"/"+category_info.id,
                        click_able:false,
                    });
                }
                else{
                    route.push({
                        name:"All",
                        link:"products/"+$scope.layout_type,
                        click_able:false,
                    });
                }
                $scope.route_initialize();
                let category_ids = Models.get_category_ids($scope.category_id,categories);
                category_ids.push($scope.category_id);
                category_ids = category_ids.filter(function(item) {
                    return item != 0
                });

                $scope.category_id = category_ids;
                $scope.items_load = function(){
                    $rootScope.rows = [];
                    $scope.products_switch = 1;

                    $timeout(function () {
                        if ($rootScope.products_page){
                            $(".discount-area").addClass("uk-hidden");
                        }
                    },1000);

                    //// items load
                    let sql = "";
                    let sql_data = {};
                    $scope.query_data.sql = sql;
                    $scope.query_data.sql_data = sql_data;
                    $scope.query_data.products = true;
                    $scope.query_data.category_id = $scope.category_id;
                    $scope.contact_list_init = function(){
                        Models.request_data_load($http,$scope,$rootScope,$timeout,function (data) {
                            // console.log(data);
                            $timeout(function () {
                                $scope.first_load = true;
                                $scope.items_load_switch = 1;
                                $(".products-container").waypoint({
                                    handler: function() {
                                        if (!$scope.items_loaded){
                                            $scope.$apply(function () {
                                                $scope.items_loaded = 1;
                                                Models.scroll_finish(".products",function () {
                                                    $scope.$apply(function () {
                                                        $scope.contact_list_load(function () {
                                                        });
                                                    });
                                                });
                                            });

                                        }

                                    },
                                    offset: '100%'
                                });


                                $timeout(function () {
                                    Models.image_size_adjustment();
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
                            });

                        })
                    };
                    Models.total_counter($http,$scope,function (data) {
                        $scope.total = data.total;
                        $scope.contact_list_init();
                    });

                    let joining = 0;
                    $rootScope.product_search = function () {
                        let search_value = $(".header_main_search_input").val();
                        if (search_value.length){
                            $(".main-slider,.product-sections").addClass("uk-hidden");
                            $(".products-page-heading").html("Search result for: <span class='uk-text-muted uk-text-italic'>"+search_value+"</span>");
                        }
                        else{
                            // $(".main-slider,.product-sections").removeClass("uk-hidden");
                            $(".products-page-heading").text("Popular products");
                        }
                        let search_sql = "";
                        let search_sql_data = {};
                        if (sql === ""){
                            if (!joining){
                                search_sql = "where items.name like :name";
                            }
                            search_sql_data[":name"] = "%"+search_value+"%";
                        }
                        else{
                            if (!joining){
                                search_sql = " and items.name like :name";
                            }
                            search_sql_data[":name"] = "%"+search_value+"%";
                        }
                        joining = 1;
                        sql = sql+search_sql;
                        Object.assign(sql_data,search_sql_data);
                        $scope.query_data.sql = sql;
                        $scope.query_data.sql_data = sql_data;
                        $rootScope.rows = [];
                        $scope.skip = 0;
                        $scope.contact_list_load();

                    };


                };
                $scope.items_load();
                $timeout(function () {
                    altair_main_header.init(function () {
                        $(".header_main_search_input").val("");
                        $rootScope.product_search();
                    });
                    Models.init_requirement();
                });


                Models.request_sender($http,"get","settings_by_controller",function (user_settings) {
                    if ($scope.layout_type === undefined){
                        $scope.layout_type = user_settings.pos_layout;
                    }

                    else{
                        let update_other = {
                            data:{
                                "type": "pos_layout",
                                "value": $scope.layout_type
                            }
                        };
                        Models.request_sender($http,"update","user_setting_update",function (response) {

                        },[],update_other);
                    }

                    $timeout(function () {
                        if ($scope.layout_type === "list"){
                            $scope.edit_item = function($event){
                                let form = $($event.target);
                                let item_id = form.attr("data-id");
                                let other = {
                                    form_name:form,
                                    data:{
                                        item_id:item_id
                                    }
                                };

                                Models.request_sender($http,"update","edit_item_from_pos",function (response) {
                                    if (response.status){
                                        let index_in_rows = Models.index_number($scope.rows,"item_id",item_id);
                                        if (index_in_rows !== -1){
                                            if (response.data !== undefined){
                                                let merge = Object.assign($scope.rows[index_in_rows],response.data);

                                            }
                                        }
                                        Models.notify("Changed has been saved");
                                    }
                                },[],other);
                            };
                            $scope.pos_switch = true;
                        }
                        else{
                            $scope.pos_switch = true;

                        }

                    });
                });



            });


        });
    };
    $rootScope.search_bar_init();




}]);

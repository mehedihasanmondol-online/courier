// Home page
app.register.controller("home",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.loading = true;
    $scope.load_status = 0;
    $scope.page_permission = 1;
    $scope.dashboard = 0;
    $scope.dashboard_switch = 0;
    $scope.preview = 0;
    if ($routeParams.preview !== undefined){
        $scope.preview = true;
    }

    Models.get_basic_info($http,$rootScope,function () {
        $scope.logged_user_type = Models.logged_user_type($rootScope);
        if ($scope.logged_user_type === "admin" || $scope.logged_user_type === "system_designer" || $scope.logged_user_type === "seller") {
            if (!$scope.preview){
                $scope.dashboard = 1;
            }

        }

        if($scope.dashboard){
            let page_permission = true;
            if ($scope.logged_user_type === "admin") {
                let page_permission = Models.permission_of_part("dashboard",$rootScope);
            }

            if (page_permission){
                Models.request_sender($http,"get","dashboard_data",function (respopnse) {
                    $scope.loading = false;
                    if (respopnse.status){
                        $scope.load_status = 1;
                        $timeout(function () {
                            let target_events = [
                                {
                                    name: "Total parcel",
                                    total: respopnse.total_courier.total,
                                    data: respopnse.total_courier.data,
                                    link: "#",
                                    card_type: "peity_visitors",
                                },
                                {
                                    name: "Delivered",
                                    total: respopnse.total_delivered.total,
                                    data: respopnse.total_delivered.data,
                                    link: "#",
                                    card_type: "peity_visitors",
                                },
                                {
                                    name: "Pending",
                                    total: respopnse.total_undelivered.total,
                                    data: respopnse.total_undelivered.data,
                                    link: "#",
                                    card_type: "peity_visitors",
                                },
                                {
                                    name: "Return",
                                    total: respopnse.total_return.total,
                                    data: respopnse.total_return.data,
                                    link: "#",
                                    card_type: "peity_visitors",
                                },






                            ];
                            if (Models.logged_user_type($rootScope) === 'seller'){
                                target_events.push(
                                    {
                                        name: "Delivery charge",
                                        total: respopnse.total_estimate_earning.total,
                                        data: respopnse.total_estimate_earning.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );
                                target_events.push(
                                    {
                                        name: "Cash paid",
                                        total: respopnse.total_cash_in.total,
                                        data: respopnse.total_cash_in.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );
                                target_events.push(
                                    {
                                        name: "Cash received",
                                        total: respopnse.total_cash_out.total,
                                        data: respopnse.total_cash_out.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );
                            }
                            else{
                                target_events.push(
                                    {
                                        name: "Earning",
                                        total: respopnse.total_estimate_earning.total,
                                        data: respopnse.total_estimate_earning.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );
                                target_events.push(
                                    {
                                        name: "Cash in",
                                        total: respopnse.total_cash_in.total,
                                        data: respopnse.total_cash_in.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );
                                target_events.push(
                                    {
                                        name: "Cash out",
                                        total: respopnse.total_cash_out.total,
                                        data: respopnse.total_cash_out.data,
                                        link: "#",
                                        card_type: "peity_visitors",
                                    }
                                );


                            }


                            let peity_chart = Models.peity_charts_init();
                            let card_template = $(".info-card").html();

                            if (card_template !== undefined){
                                let template_output = Models.compiler(card_template,target_events);
                                $(".top-cards").html(template_output);
                                altair_helpers.hierarchical_show();
                                peity_chart.init();
                            }


                        });

                    }
                    else{
                        $scope.load_status = 2;
                    }
                })

            }
            else{
                $scope.loading = 0;
                $scope.load_status = 1;
                $scope.page_permission = 0;
            }
        }
        else{

            if ($scope.logged_user_type === "vendor_controller") {
                $location.path("/invoice/courier_request");
            }
            else if ($scope.logged_user_type === "worker") {
                $location.path("/invoice/courier");
            }

            else{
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
                $scope.dashboard_switch = 1;
            }


        }
    });

}]);

let base_path = '';
let template_dir = base_path+"templates/app/pages/";
let static_dir = "static/app/assets/";
let app = angular.module("other",[]);
Models.connection = 1;
// HOme page
app.controller("home",['$scope','$http','$rootScope','$timeout',function ($scope,$http,$rootScope,$timeout) {
    $scope.user_type = "customer";
    $scope.registration = true;
    $scope.sub_domain_generator = true;
    $scope.main_domain = "";
    let customer_other = {
        data:{
            registration:true
        }
    };
    $(".try-free").click(function () {
        $("[href='#sect-overview']").click();
        $("#user_name").focus();
    });
    $scope.form_switch = function($event){
        let str = $($event.target).val();
        if (str !== ""){
            $(".registration-more-content").removeClass("uk-hidden");
            $("[data-uk-grid-margin]").each(function() {
                var element = $(this);
                if (!element.data("gridMargin")) {
                    $.UIkit.gridMargin(element, $.UIkit.Utils.options(element.attr("data-uk-grid-margin")));
                }
            });
            $window.resize();
        }
        else{
            $(".registration-more-content").addClass("uk-hidden");
        }
    };

    $scope.remain_timer = 0;
    let next_otp_retry_time = null;
    Models.request_sender($http,"get","check_otp_send_exist",function (response) {
        if (response.status){
            if (response.otp){
                next_otp_retry_time = response.next_otp_retry_time;
                $(".otp-form").addClass("uk-hidden");
                $(".otp-send-message").removeClass("uk-hidden");
                $(".retry-button").addClass("disabled");
                $scope.check_retry_time();
            }
        }
    })
    $scope.open_otp_form = function(){
        if (!next_otp_retry_time){
            $(".otp-form").removeClass("uk-hidden");
            $(".otp-send-message").addClass("uk-hidden");
            $(".retry-button").addClass("disabled");
        }

    };
    $scope.check_retry_time = function(){
        if (next_otp_retry_time){
            $scope.remain_timer = 1;
            // Update the count down every 1 second
            let x = setInterval(function() {

                // Get today's date and time
                let now = new Date().getTime();
                let countDownDate = new Date(next_otp_retry_time).getTime();

                // Find the distance between now and the count down date
                let distance = countDownDate - now;

                // Time calculations for days, hours, minutes and seconds
                let days = Math.floor(distance / (1000 * 60 * 60 * 24));
                let hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                let minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                let seconds = Math.floor((distance % (1000 * 60)) / 1000);

                minutes = Models.number_conversion(minutes);
                seconds = Models.number_conversion(seconds);
                // Display the result in the element with id="demo"
                $scope.$apply(function () {
                    $scope.remain_time = minutes + ":" + seconds;
                });

                // If the count down is finished, write some text
                if (distance < 0) {
                    clearInterval(x);
                    $(".retry-button").removeClass("disabled");
                    $scope.$apply(function () {
                        $scope.remain_timer = 0;
                    });
                    next_otp_retry_time = null;

                }
            }, 1000);
        }

    };
    $scope.check_retry_time();
    $scope.send_otp = function(){
        let mobile_number = $("[name='mobile']").val();
        let other = {
            form_name: ".otp-form"
        };
        Models.request_sender($http,"post","send_registration_otp",function (response) {
            if (response.status){
                $(".otp-form").addClass("uk-hidden");
                $(".otp-send-message").removeClass("uk-hidden");
                $(".retry-button").addClass("disabled");
                next_otp_retry_time = response.next_otp_retry_time;
                $scope.check_retry_time();
            }
        },[],other);
    };
    $scope.focus_otp = function(){
        $(".otp-form [name='mobile']").focus();
    };
    $scope.appointment_form_reset = function(){
        $("[name='mobile']").val("");
        $("[name='company_name']").val("");
        $("[name='address']").val("");
        $("[name='name']").val("");
        Models.init_requirement();
    };
    $scope.recaptcha_switch = 0;
    $scope.site_key = "";
    Models.request_sender($http,"get","recaptcha_info",function (recaptcha_info) {
        if (recaptcha_info.recaptcha_switch){
            Models.script_load("https://www.google.com/recaptcha/api.js",function () {
                $scope.$apply(function (){
                    $scope.site_key = recaptcha_info.site_key;
                    $scope.recaptcha_switch = 1;
                });
            });
        }
    })
    $scope.appointment_request = function(query_data = {}){
        let schedule_1 = $("#schedule_1").prop("checked");
        let schedule_2 = $("#schedule_2").prop("checked");
        let to_time = "10:00";
        let from_time = "12:00";
        if (schedule_2){
            to_time = "15:00";
            from_time = "17:00";
        }
        let other_data = {
            form_name:".appointment-form",
            data:{
                to_time:to_time,
                from_time:from_time,
            }
        };
        Object.assign(other_data,query_data);
        Models.request_sender($http,'post',"add_custom_software_appointment",function (data) {
            if (data.status){
                $(".appointment-alert").removeClass("uk-hidden");
                Models.notify($(".appointment-alert").text());
                $scope.appointment_form_reset();
                $scope.recaptcha_switch = 0;
            }
            else{
                $scope.recaptcha_switch = 0;
                let recaptcha_info = data.recaptcha_info;
                // Models.notify("Failed");
                if (data.recaptcha_switch){
                    Models.script_load("https://www.google.com/recaptcha/api.js",function () {
                        $scope.$applyAsync(function (){
                            $scope.site_key = recaptcha_info.site_key;
                            $scope.recaptcha_switch = 1;
                            $timeout(function () {
                                grecaptcha.render('recaptcha_element', {
                                    'sitekey' : recaptcha_info.site_key
                                });
                            });


                        });
                    })

                }

            }


        },["'"+$scope.user_type+"'"],other_data)

    };

    $scope.submit_appointment = function(){
        if ($scope.recaptcha_switch){
            $scope.appointment_request();
        }
        else{
            $scope.appointment_request();
        }
    };
    $("#page_content").on("change keyup",".appointment-form input",function () {
        $(".appointment-alert").addClass("uk-hidden");
    })
    Models.request_sender($http,"get","customer_vendor_enrol_basic_info",function (data) {
        if (data.status){
            let member_id = data.member_id;
            $scope.member_id = member_id;
            $scope.main_domain = data.main_domain;

            if ($scope.sub_domain_generator){
                $("body").on("change keyup blur input","[name='company_name']",function () {
                    let this_value = $(this).val();
                    this_value = this_value.toLowerCase();
                    this_value = this_value.replace(/[^\w\s-]+/gi, '');
                    this_value = this_value.replace(/[\s]+/gi,"-");
                    let sub_domain_field = $("#sub_domain");
                    sub_domain_field.val(this_value).keyup();
                    altair_md.update_input(sub_domain_field);
                });
                $("body").on("change keyup blur input","#sub_domain",function () {
                    let value = $(this).val();
                    Models.domain_validation(value);
                });
                $scope.domain_check = function (callback=function () {}) {
                    let value = $("#sub_domain").val();
                    let status = Models.domain_validation(value);
                    if (status){
                        Models.sub_domain_exist($http,value,function (status) {
                            if (status){
                                callback(false);
                            }
                            else{
                                callback(true);
                            }
                        });
                    }
                    else{
                        callback(false);
                    }
                };
            }
            $scope.wizard_initiate();

            $scope.registration_request = function(){
                let warning_html = "<h3>Waring!</h3>";
                warning_html += "<p>";
                warning_html += "Please wait and don't close the browser, while your request is processing.";
                warning_html += "</p>";
                Models.smart_informer(1,warning_html);
                let other_data = {
                    form_name:".new-registration-form",
                    data:{
                        registration:$scope.registration,
                        member_id:$scope.member_id,
                        area:"",
                        address_line_2:"",
                        active:0,
                        mobile:0,

                    }
                };
                Models.request_sender($http,'post',"add_customer_vendor",function (data) {
                    console.log(data);
                    if (data.status){
                        window.location = "registration-success";
                    }
                    else{
                        Models.notify("Failed");

                    }


                },["'"+$scope.user_type+"'"],other_data)

            };
            $scope.submit = function () {
                if ($scope.sub_domain_generator){
                    let value = $("#sub_domain").val();
                    if (value !== ""){
                        if (Models.domain_validation(value)){
                            $scope.registration_request();
                        }
                        else{
                            $("#wizard_advanced-t-1").click();
                        }
                    }
                    else{
                        $scope.registration_request();
                    }
                }

            };

        }

    },["'"+$scope.user_type+"'"],customer_other);


    // video player
    Models.video_player();
    $scope.calculate_amount = 0;
    $scope.currency = "$";
    $scope.price_calculator = function(){
        let total_cost = 0;
        $(".pricing-table tr").each(function () {
            let row_elem = $(this);
            let label = row_elem.attr("data-label");
            let calculate_data = Models.filter_in_array($scope.price_calculation_data,{label:label});
            if (calculate_data){
                let default_amount = calculate_data.default_amount;
                let rate = calculate_data.rate;
                let charge_from = calculate_data.charge_from;
                let item_active = row_elem.find("#"+label).prop("checked");
                if (item_active){
                    let amount = 0;
                    if (calculate_data.range){
                        let range_data = row_elem.find("input.ion-slider").data("ionRangeSlider");
                        if (range_data !== undefined){
                            amount = range_data.result.from;
                        }

                    }
                    else{
                        amount = default_amount;
                    }

                    if (amount >= charge_from){
                        let net_charge_amount = amount - (charge_from - 1);
                        total_cost += net_charge_amount * rate;
                    }



                }
            }
        });
        $(".pricing_table_price").removeClass("warning-bg danger-bg");
        if (total_cost == 0){
            $(".pricing_table_price").addClass("warning-bg");
        }
        else if (total_cost > 0){
            $(".pricing_table_price").addClass("danger-bg");
        }

        $scope.calculate_amount = Models.number_conversion(total_cost);
        return total_cost;
    };
    $scope.custom_price_area_adjustment = function(){
        let pricing_table = $(".pricing-table");
        let sticky_height = $(".sticky-element").outerHeight();
        let custom_pricing_table = $(".custom-pricing-table");
        let custom_second_row = custom_pricing_table.find("tr:nth-of-type(1)");
        let last_row = pricing_table.find("tr:nth-last-of-type(1)");
        let pricing_table_height = pricing_table.outerHeight();
        let last_row_height = last_row.outerHeight();
        let middle_content_height = pricing_table_height - (last_row_height);
        middle_content_height += sticky_height + 17;
        custom_second_row.height(middle_content_height+"px");
        // $(".custom-requirement-area").height(sticky_height+"px");

    };
    $scope.sticky_off_element_sl = 1;
    Models.request_sender($http,"get","price_calculation_data",function (data) {
        // console.log(data);
        $scope.currency = data.currency;
        if (data.find_data !== undefined){
            $scope.price_calculation_data = data.find_data;
            $timeout(function () {
                altair_md.checkbox_radio(".label-checkbox");
                $("#page_content").on("ifChanged",".label-checkbox",function () {
                    $scope.$apply(function () {
                        $scope.price_calculator();
                        $scope.range_switch();
                        $scope.custom_price_area_adjustment();
                    });
                });
                $("#page_content").on("ifClicked",".label-checkbox",function (e) {
                    // console.log(this);
                    let data_required_value = $(this).attr("data-required-value");
                    let checked_value = $(this).prop("checked");
                    if (checked_value && Number(data_required_value)){

                    }
                });



                Models.rangeSlider({
                    onChange: function (data) {
                        // Called every time handle position is changed
                        let parent_elem = $(data.input).closest(".uk-grid");
                        let input_elem = parent_elem.find(".range-input");
                        input_elem.val(data.from);
                        $scope.$apply(function () {
                            $scope.price_calculator();
                        });

                    },
                    onStart:function (data) {
                        // Called every time handle position is changed
                        let parent_elem = $(data.input).closest(".uk-grid");
                        let input_elem = parent_elem.find(".range-input");
                        input_elem.val(data.from);
                        $scope.$apply(function () {
                            $scope.price_calculator();
                        });
                    }
                });
                $("#page_content").on("keyup",".range-input",function () {
                    let parent_elem = $(this).closest(".uk-grid");
                    let slider_input_elem = parent_elem.find("input.ion-slider");
                    let instance = slider_input_elem.data("ionRangeSlider");
                    let val = $(this).val();
                    let min = $(this).attr("data-min");
                    let max = $(this).attr("data-max");

                    // validate
                    if (val < min) {
                        val = min;
                    } else if (val > max) {
                        val = max;
                    }

                    instance.update({
                        from: val
                    });
                    $scope.$apply(function () {
                        $scope.price_calculator();
                    })

                });
                $scope.range_switch = function(){
                    $(".pricing-table tr").each(function () {
                        let row = $(this);
                        let checkbox = row.find("input[type='checkbox']");
                        if (checkbox.length){
                            let status = checkbox.prop("checked");
                            if (status){
                                row.find(".range-slider-area,.range-input-area").removeClass("uk-hidden");
                            }
                            else{
                                row.find(".range-slider-area,.range-input-area").addClass("uk-hidden");
                            }
                        }


                    })
                };
                setTimeout(function() {
                    // reinitialize uikit margin
                    altair_uikit.reinitialize_grid_margin();
                    $scope.range_switch();
                    $scope.custom_price_area_adjustment();
                    Models.init_requirement();

                },290);

                //// sticky initialize
                let length_of_data = $scope.price_calculation_data.length;
                if (length_of_data > 5){
                    $scope.sticky_off_element_sl = length_of_data - 5;
                }
                let calculation_data_by_sticky_off_sl = $scope.price_calculation_data[$scope.sticky_off_element_sl];
                if (calculation_data_by_sticky_off_sl !== undefined){
                    let label = calculation_data_by_sticky_off_sl.label;
                    $("[data-label='"+label+"']").addClass("sticky_off_element");
                }

                UIkit.sticky(".sticky-element",{ top: 64, media: 300,boundary: '.sticky_off_element' });
            });


        }

    });

    $timeout(function () {
        let registration_content_height = $(".registration-form").outerHeight();
        let rsc_height = $(".rsc").outerHeight();
        let extra_height_of_rsc = rsc_height - registration_content_height;
        if (extra_height_of_rsc > 0){
            extra_height_of_rsc += 18;
            $(".registration-form").css({
                "margin-top": extra_height_of_rsc+"px"
            });

        }

        //// for registration page

        $scope.wizard_initiate = function () {
            if ($(".registration-page").length){
                altair_wizard.advanced_wizard(function () {
                    $(".main-domain-name").text($scope.main_domain);
                    $("[name='member_id']").val($scope.member_id);
                    $(".domain-check").click(function () {
                        $scope.$apply(function () {
                            $scope.domain_check();
                        })
                    })
                    Models.custom_selectize(".business_category",{
                        onInitialize:function () {
                            let instance = this;
                            Models.request_sender($http,"get","business_categories",function (data) {
                                // console.log(data);
                                if(data.find_data !== undefined){
                                    for (let item of data.find_data){
                                        item.label = item.name;
                                        item.value = item.id;
                                        instance.addOption(item);
                                    }
                                }
                            });
                        },
                        onDropdownOpen:function () {

                        },
                        onDropdownClose:function () {

                        }
                    });
                },function (form_elem) {
                    $scope.$apply(function () {
                        $scope.submit();
                    });
                });

            }
        };


    });

}]);







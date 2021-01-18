// about page settings
app.register.controller("about_page_settings",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.set_iframe = function(){
        $("#tab_rsc iframe").attr("src",$scope.software.about_page_rsc.video_link);
    };
    $scope.features = [];
    $scope.price_plans = [];
    $scope.price_calculation_data = [];
    $scope.teams = [];
    $scope.qna = [];
    $scope.about_page_videos = [];
    $scope.edit_content = {};
    $scope.edit_switch = 0;
    // let gallery_2_ready = Models.gallery_2($scope);
    // let gallery_2_instance = gallery_2_ready.init();
    //
    // let gallery_team_2_ready = Models.gallery_team_2($scope);
    // let gallery_team_2_instance = gallery_team_2_ready.init();


    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","about_page_data",function (data) {
            // console.log(data);
            $scope.software = data.software_info;
            $scope.teams = data.teams;
            $scope.features = data.features;
            $scope.qna = data.qna;
            $scope.about_page_videos = data.about_page_videos;
            $scope.price_calculation_data = data.price_calculation_data;
            $timeout(function () {
                Models.init_requirement();
                Models.dropify({});
                Models.tags_maker(".seo-form [name='keywords']",{
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                    placeholder:"Add keywords. Separated by comma(,)",
                    onInitialize:function () {
                        let instance = this;
                        let options = $scope.software.about_page_seo.keywords.split(",");
                        for(let item of options){
                            if (item !== ""){
                                instance.addOption({
                                    label:item,
                                    value:item
                                });
                                instance.addItem(item);
                            }

                        }
                    }
                });
                $scope.set_iframe();

                Models.video_player();
                let options = {
                    type:"team_member_designation",
                    class_name:".designation-tag-chooser",
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);
                altair_forms.dynamic_fields_2();

                $(".default-price-plan input#"+$scope.software.about_page_default_price_plan).iCheck("check");
                $("#page_content").on('ifChecked',".default-price-plan input", function(event){
                    let value = $(event.target).val();
                    let other = {
                        data:{
                            value:value,
                            type:"software_about_page_default_price_plan"
                        }
                    };
                    Models.request_sender($http,"update","software_info_update",function (response) {
                        if (response.status){
                            Models.notify("Default price plan changed");
                            $scope.software.about_page_default_price_plan = value;
                        }
                    },[],other);
                });
            });

        });
    });

    let feature_condition = false;
    let teams_condition = false;
    let banner_bg_condition = false;
    let qna_condition = false;
    let about_page_videos_condition = false;
    let price_plan_condition = false;

    // seo
    $scope.seo_submit = function () {
        let other_data = {
            form_name:".seo-form",
            data:{
                before_image:$scope.software.about_page_seo.image
            }
        };
        Models.request_sender($http,'update',"update_about_seo",function (data) {
            if (data.status){
                $scope.software.about_page_seo = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.seo_edit = function () {
        $scope.edit_switch = 1;
        $(".seo-form [name='image']").attr("data-default-file",$scope.software.about_page_seo.image);
        $(".seo-form [name='title']").val($scope.software.about_page_seo.title);
        $(".seo-form [name='content']").val($scope.software.about_page_seo.content);
        $(".seo-form [name='keywords']").val($scope.software.about_page_seo.keywords);
        let keyword_selectize = $(".seo-form [name='keywords']").get(0).selectize;
        let options = $scope.software.about_page_seo.keywords.split(",");
        for(let item of options){
            if (item !== ""){
                keyword_selectize.addOption({
                    label:item,
                    value:item
                });
                keyword_selectize.addItem(item);
            }

        }
        let dropify_input = $(".seo .image");
        let main_input = dropify_input.find("input[name='image']");
        dropify_input.empty();
        dropify_input.html(main_input);
        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };

    /// rsc
    $scope.preview_video = function (event) {
        let element_val = $(event.target).val();
        $(".preview_video iframe").attr("src",element_val);
    };
    $scope.rsc_submit = function () {
        let other_data = {
            form_name:".rsc-form",
        };
        Models.request_sender($http,'update',"update_about_rsc",function (data) {
            if (data.status){
                $scope.software.about_page_rsc = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.rsc_edit = function () {
        $scope.edit_switch = 1;
        $(".rsc-form [name='first_line']").val($scope.software.about_page_rsc.first_line);
        $(".rsc-form [name='second_line']").val($scope.software.about_page_rsc.second_line);
        $(".rsc-form [name='third_line']").val($scope.software.about_page_rsc.third_line);
        $(".rsc-form [name='third_line_icon']").val($scope.software.about_page_rsc.third_line_icon);
        $(".rsc-form [name='third_line_icon_title']").val($scope.software.about_page_rsc.third_line_icon_title);
        $(".rsc-form [name='fourth_line']").val($scope.software.about_page_rsc.fourth_line);
        $(".rsc-form [name='video_link']").val($scope.software.about_page_rsc.video_link);
        $(".rsc-form [name='video_title']").val($scope.software.about_page_rsc.video_title);
        $(".rsc-form .preview_video iframe").attr("src",$scope.software.about_page_rsc.video_link);

        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };
    /// banner bg
    $scope.banner_bg_submit = function () {
        let other_data = {
            form_name:".banner-bg-form",
            data:{
                before_image:$scope.software.about_page_banner_bg
            }
        };
        Models.request_sender($http,'update',"update_about_banner_bg",function (data) {
            if (data.status){
                $scope.software.about_page_banner_bg = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    /// Custom price logo
    $scope.banner_bg_submit = function () {
        let other_data = {
            form_name:".custom-price-logo-form",
            data:{
                before_image:$scope.software.about_page_custom_price_logo
            }
        };
        Models.request_sender($http,'update',"update_about_custom_price_logo",function (data) {
            if (data.status){
                $scope.software.about_page_custom_price_logo = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };

    // faq image
    $scope.faq_image_submit = function () {
        let other_data = {
            form_name:".faq-image-form",
            data:{
                before_image:$scope.software.about_page_faq_image
            }
        };
        Models.request_sender($http,'update',"update_about_faq_image",function (data) {
            if (data.status){
                $scope.software.about_page_faq_image = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.faq_image_edit = function () {
        $scope.edit_switch = 1;
        $(".banner-bg-form [name='image']").attr("data-default-file",$scope.software.about_page_faq_image);
        let dropify_input = $(".faq-image-form .image");
        let main_input = dropify_input.find("input[name='image']");
        dropify_input.empty();
        dropify_input.html(main_input);
        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };
    // attention
    $scope.attention_submit = function () {
        let other_data = {
            form_name:".attention-form",
        };
        Models.request_sender($http,'update',"update_about_attention",function (data) {
            if (data.status){
                $scope.software.about_page_attention = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.attention_edit = function () {
        $scope.edit_switch = 1;
        $(".attention-form [name='big_size']").val($scope.software.about_page_attention.big_size);
        $(".attention-form [name='small_size']").val($scope.software.about_page_attention.small_size);

        $timeout(function () {
            Models.init_requirement();
        });
    };
    // form heading
    $scope.form_heading_submit = function () {
        let other_data = {
            form_name:".form-heading-form",
        };
        Models.request_sender($http,'update',"update_about_form_heading",function (data) {
            if (data.status){
                $scope.software.about_page_form_heading = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.form_heading_edit = function () {
        $scope.edit_switch = 1;
        $(".form-heading-form [name='heading']").val($scope.software.about_page_form_heading);

        $timeout(function () {
            Models.init_requirement();
        });
    };
    ///price plan heading
    $scope.price_plan_heading_submit = function () {
        let other_data = {
            form_name:".form-price-plan-heading",
        };
        Models.request_sender($http,'update',"update_about_price_plan_heading",function (data) {
            if (data.status){
                $scope.software.about_page_price_plan_heading = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.price_plan_heading_edit = function () {
        $scope.edit_switch = 1;
        $(".form-price-plan-heading [name='heading']").val($scope.software.about_page_price_plan_heading);

        $timeout(function () {
            Models.init_requirement();
        });
    };
    // price plan
    $scope.new_price_plan_submit = function () {
        let other_data = {
            form_name:".price-plan-add-form",
        };
        Models.request_sender($http,'post',"add_price_plan",function (data) {
            if (data.status){
                $scope.price_plans.push(data.data);
                Models.notify("New price plan added");
                $("[type='reset']").click();
                $timeout(function () {
                    Models.init_requirement();
                });

            }


        },[],other_data)
    };
    $scope.price_plan_edit = function ($event) {
        let label = $($event.target).closest(".price-item").attr("data-label");
        let filter_content = Models.filter_in_array($scope.price_calculation_data,{label:label});
        if (filter_content){
            $scope.edit_content = filter_content;
        }
        $scope.price_plan_edit_show();
    };
    $scope.price_plan_edit_show = function(){
        // console.log($scope.edit_content);
        $("#price_plan_taber .edit").removeClass("uk-disabled").click();
        $scope.edit_switch = 1;
        $(".price-plan-edit-form [name='name']").val($scope.edit_content.name);
        $(".price-plan-edit-form [name='rate']").val($scope.edit_content.rate);
        $(".price-plan-edit-form [name='default_amount']").val($scope.edit_content.default_amount);
        $(".price-plan-edit-form [name='charge_from']").val($scope.edit_content.charge_from);
        if ($scope.edit_content.range){
            $(".price-plan-edit-form [name='min']").val($scope.edit_content.range.min);
            $(".price-plan-edit-form [name='max']").val($scope.edit_content.range.max);
            $(".price-plan-edit-form [name='from']").val($scope.edit_content.range.from);
        }

        $timeout(function () {
            Models.init_requirement();
            if ($scope.edit_content.required && !$('#price_required').prop("checked")){
                let elem = $('#price_required').data("ObjSwitchery");
                elem.bindClick();
            }

            let elem = $('#range');
            let elem_data = elem.data("ObjSwitchery");

            if ($scope.edit_content.range){
                if ($scope.edit_content.range && !$('#range').prop("checked")){
                    elem_data.bindClick();
                    $(".range-details").removeClass("uk-hidden");
                }
            }
            elem.change(function () {
                let status = $(this).prop("checked");
                if (status){
                    $(".range-details").removeClass("uk-hidden");
                }
                else{
                    $(".range-details").addClass("uk-hidden");
                }

            });


        });

    };
    $scope.price_plan_delete = function ($event) {
        let id = $($event.target).closest(".gallery_grid_item").find("[data-image-id]").attr("data-image-id");
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (response) {
                if (response.status){
                    let index = Models.index_number($scope.price_plans,"id",id);
                    if (index !== -1){
                        $scope.price_plans.splice(index,1);
                    }

                    $timeout(function () {
                        $(window).resize();
                    });

                }
            },["'price_plans'","'"+id+"'"]);
        })

    };
    $scope.price_plan_edit_hide = function(){
        $("#price_plan_taber .edit").addClass("uk-disabled");
        $scope.edit_switch = 0;
    };
    $scope.price_plan_edit_cancel = function(){
        $scope.price_plan_edit_hide();
        $("#price_plan_taber .view").click();

    };
    $scope.edit_price_plan_submit = function () {
        let other_data = {
            form_name:".price-plan-edit-form",
            data:{
                label:$scope.edit_content.label,
                edit:true,
            }
        };

        Models.request_sender($http,'update',"edit_price_plan",function (data) {
            if (data.status){
                Models.notify("Price plan updated");
                if (data.data !== undefined){
                    let index = Models.index_number($scope.price_calculation_data,"label",data.data.label);
                    if (index !== -1){
                        $scope.price_calculation_data[index] = data.data;
                    }
                    else{
                        Models.notify("Price plan info not exist in list");
                    }
                    $timeout(function () {
                        Models.init_requirement();
                    });
                }

            }


        },[],other_data)
    };
    // social
    $scope.socials_submit = function () {
        let other_data = {
            form_name:".socials-form",
        };
        Models.request_sender($http,'update',"update_about_socials",function (data) {
            if (data.status){
                $scope.software.about_page_socials = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.socials_edit = function () {
        $scope.edit_switch = 1;
        $(".socials-form [name='facebook']").val($scope.software.about_page_socials.facebook);
        $(".socials-form [name='twitter']").val($scope.software.about_page_socials.twitter);
        $(".socials-form [name='linkedin']").val($scope.software.about_page_socials.linkedin);
        $(".socials-form [name='youtube']").val($scope.software.about_page_socials.youtube);

        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };
    // footer links
    $scope.footer_links_submit = function () {
        let other_data = {
            form_name:".footer-links-form",
        };
        Models.request_sender($http,'update',"update_about_footer_links",function (data) {
            if (data.status){
                $scope.software.about_page_footer_links = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.footer_links_edit = function () {
        $scope.edit_switch = 1;
        $(".footer-links-form [name='link_1_name']").val($scope.software.about_page_footer_links.link_1.name);
        $(".footer-links-form [name='link_1_link']").val($scope.software.about_page_footer_links.link_1.link);

        $(".footer-links-form [name='link_2_name']").val($scope.software.about_page_footer_links.link_2.name);
        $(".footer-links-form [name='link_2_link']").val($scope.software.about_page_footer_links.link_2.link);

        $(".footer-links-form [name='link_3_name']").val($scope.software.about_page_footer_links.link_3.name);
        $(".footer-links-form [name='link_3_link']").val($scope.software.about_page_footer_links.link_3.link);

        $(".footer-links-form [name='link_4_name']").val($scope.software.about_page_footer_links.link_4.name);
        $(".footer-links-form [name='link_4_link']").val($scope.software.about_page_footer_links.link_4.link);


        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };
    //script
    $scope.script_submit = function () {
        let other_data = {
            form_name:".script-form",
        };
        Models.request_sender($http,'update',"update_about_script",function (data) {
            if (data.status){
                $scope.software.about_page_script = data.data;
                Models.notify("Update done");
            }
            else{
                Models.notify("Update failed");
            }

        },[],other_data)
    };
    $scope.script_edit = function () {
        $scope.edit_switch = 1;
        $(".script-form [name='script']").val($scope.software.about_page_script);

        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });
    };
    // feature
    $scope.new_feature_submit = function () {
        let other_data = {
            form_name:".feature-add-form",
        };
        Models.request_sender($http,'post',"add_feature",function (data) {
            if (data.status){
                $scope.features.push(data.data);
                Models.notify("New feature added");
                $("[type='reset']").click();
            }


        },[],other_data)
    };
    $scope.feature_delete = function ($event) {
        let id = $($event.target).closest(".gallery_grid_item").find("[data-image-id]").attr("data-image-id");
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (response) {
                if (response.status){
                    let index = Models.index_number($scope.features,"id",id);
                    if (index !== -1){
                        $scope.features.splice(index,1);
                    }

                    $timeout(function () {
                        $(window).resize();
                    });

                }
            },["'features'","'"+id+"'"]);
        })

    };
    $scope.feature_edit_show = function(){
        $("#feature_taber .edit").removeClass("uk-disabled").click();
        $scope.edit_switch = 1;
        $(".feature-edit-form [name='heading']").val($scope.edit_content.heading);
        $(".feature-edit-form [name='description']").val($scope.edit_content.description);
        $(".feature-edit-form [name='image']").attr("data-default-file",$scope.edit_content.image);
        let dropify_input = $(".feature-edit-form .image");
        let main_input = dropify_input.find("input[name='image']");
        dropify_input.empty();
        dropify_input.html(main_input);
        $timeout(function () {
            Models.init_requirement();
            Models.dropify();
        });

    };
    $scope.feature_edit_hide = function(){
        $("#feature_taber .edit").addClass("uk-disabled");
        $scope.edit_switch = 0;
    };
    // qna
    $scope.new_qna_submit = function () {
        let other_data = {
            form_name:".qna-add-form",
        };
        Models.request_sender($http,'post',"add_qna",function (data) {
            if (data.status){
                $scope.qna.push(data.data);
                Models.notify("New qna added");
                $("[type='reset']").click();
            }


        },[],other_data)
    };
    $scope.qna_delete = function ($event) {
        let id = $($event.target).closest(".qna-item" +
            "").attr("data-image-id");
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (response) {
                if (response.status){
                    let index = Models.index_number($scope.qna,"id",id);
                    if (index !== -1){
                        $scope.qna.splice(index,1);
                    }

                    $timeout(function () {
                        $(window).resize();
                    });

                }
            },["'qna'","'"+id+"'"]);
        })

    };
    $scope.qna_edit_show = function(){
        $("#qna_taber .edit").removeClass("uk-disabled").click();
        $scope.edit_switch = 1;
        $(".qna-edit-form [name='question']").val($scope.edit_content.question);
        $(".qna-edit-form [name='answer']").val($scope.edit_content.answer);
        $timeout(function () {
            Models.init_requirement();
        });


    };
    $scope.qna_edit_hide = function(){
        $("#qna_taber .edit").addClass("uk-disabled");
        $scope.edit_switch = 0;
    };
    $scope.qna_edit = function ($event) {
        let id = $($event.target).closest(".qna-item").attr("data-image-id");
        let filter_content = Models.filter_in_array($scope.qna,{id:id});
        if (filter_content){
            $scope.edit_content = filter_content;
        }
        $scope.qna_edit_show();
    };
    $scope.edit_qna_submit = function () {
        let other_data = {
            form_name:".qna-edit-form",
            data:{
                id:$scope.edit_content.id,
                edit:true,
            }
        };
        Models.request_sender($http,'update',"edit_qna",function (data) {
            if (data.status){
                Models.notify("QNA updated");
                let index = Models.index_number($scope.qna,"id",data.id);
                if (index !== -1){
                    $scope.qna[index]['question'] = data.data.question;
                    $scope.qna[index]['answer'] = data.data.answer;
                }
                else{
                    Models.notify("Qna info not exist in list");
                }
            }


        },[],other_data)
    };
    $scope.qna_edit_cancel = function(){
        $scope.qna_edit_hide();
        $("#qna_taber .view").click();

    };
    // about_page_videos
    $scope.new_about_page_videos_submit = function () {
        let other_data = {
            form_name:".about_page_videos-add-form",
        };
        Models.request_sender($http,'post',"add_about_page_videos",function (data) {
            if (data.status){
                $scope.about_page_videos.push(data.data);
                Models.notify("New video added");
                $("[type='reset']").click();
                Models.video_player();
            }


        },[],other_data)
    };
    $scope.about_page_videos_delete = function ($event) {
        $event.preventDefault();
        $event.stopImmediatePropagation();
        let id = $($event.target).closest(".video-item").attr("data-id");
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (response) {
                if (response.status){
                    let index = Models.index_number($scope.about_page_videos,"id",id);
                    if (index !== -1){
                        $scope.about_page_videos.splice(index,1);
                    }

                    $timeout(function () {
                        $(window).resize();
                    });

                }
            },["'about_page_videos'","'"+id+"'"]);
        })

    };
    $scope.about_page_videos_edit_show = function(){
        $("#about_page_videos_taber .edit").removeClass("uk-disabled").click();
        $scope.edit_switch = 1;
        $(".about_page_videos-edit-form [name='title']").val($scope.edit_content.title);
        $(".about_page_videos-edit-form [name='category']").val($scope.edit_content.category);
        $(".about_page_videos-edit-form [name='source_key']").val($scope.edit_content.source_key).change();
        $timeout(function () {
            Models.init_requirement();
        });


    };
    $scope.about_page_videos_edit_hide = function(){
        $("#about_page_videos_taber .edit").addClass("uk-disabled");
        $scope.edit_switch = 0;
    };
    $scope.about_page_videos_edit = function ($event) {
        $event.preventDefault();
        $event.stopImmediatePropagation();
        let id = $($event.target).closest(".video-item").attr("data-id");
        let filter_content = Models.filter_in_array($scope.about_page_videos,{id:id});
        if (filter_content){
            $scope.edit_content = filter_content;
        }
        $scope.about_page_videos_edit_show();
    };
    $scope.edit_about_page_videos_submit = function () {
        let other_data = {
            form_name:".about_page_videos-edit-form",
            data:{
                id:$scope.edit_content.id,
                edit:true,
            }
        };
        Models.request_sender($http,'update',"edit_about_page_videos",function (data) {
            if (data.status){
                Models.notify("video updated");
                let index = Models.index_number($scope.about_page_videos,"id",data.id);
                if (index !== -1){
                    $scope.about_page_videos[index]['title'] = data.data.title;
                    $scope.about_page_videos[index]['category'] = data.data.category;
                    $scope.about_page_videos[index]['source_key'] = data.data.source_key;
                }
                else{
                    Models.notify("about_page_videos info not exist in list");
                }
            }


        },[],other_data)
    };
    $scope.about_page_videos_edit_cancel = function(){
        $scope.about_page_videos_edit_hide();
        $("#about_page_videos_taber .view").click();

    };
    $("#page_content").on("paste change",".video-source-key",function () {
        let video_source = $(this).val();
        let iframe_embed = 'https://www.youtube.com/embed/' + video_source + '?rel=0';
        $("#preview_video_player iframe").attr('src',iframe_embed);
    });
    // feature
    $scope.feature_edit_cancel = function(){
        $scope.feature_edit_hide();
        $("#feature_taber .view").click();

    };
    $scope.feature_edit = function ($event) {
        let id = $($event.target).closest(".gallery_grid_item").find("[data-image-id]").attr("data-image-id");
        let filter_content = Models.filter_in_array($scope.features,{id:id});
        if (filter_content){
            $scope.edit_content = filter_content;
        }
        $scope.feature_edit_show();
    };
    $scope.edit_feature_submit = function () {
        let other_data = {
            form_name:".feature-edit-form",
            data:{
                id:$scope.edit_content.id,
                before_image:$scope.edit_content.image,
                edit:true,
            }
        };
        Models.request_sender($http,'update',"edit_feature",function (data) {
            if (data.status){
                Models.notify("Feature updated");
                let index = Models.index_number($scope.features,"id",data.id);
                if (index !== -1){
                    $scope.features[index]['heading'] = data.data.heading;
                    $scope.features[index]['description'] = data.data.description;
                    $scope.features[index]['image'] = data.data.image;
                }
                else{
                    Models.notify("Feature info not exist in list");
                }
            }


        },[],other_data)
    };
    /// teams
    $scope.new_team_submit = function () {
        let other_data = {
            form_name:".team-add-form",
        };
        Models.request_sender($http,'post',"add_team",function (data) {
            if (data.status){
                $scope.teams.push(data.data);
                Models.notify("New team member added");
                $("[type='reset']").click();
            }
        },[],other_data)
    };
    $scope.team_delete = function ($event) {
        let id = $($event.target).closest(".team-item").attr("data-id");
        Models.confirm(function () {
            Models.request_sender($http,"other","deleter",function (response) {
                if (response.status){
                    let index = Models.index_number($scope.teams,"id",id);
                    if (index !== -1){
                        $scope.teams.splice(index,1);
                    }
                    $timeout(function () {
                        $(window).resize();
                    });

                }
            },["'teams'","'"+id+"'"]);
        })

    };
    $scope.team_edit_show = function(){
        $("#team_taber .edit").removeClass("uk-disabled").click();
        $scope.edit_switch = 1;
        $(".team-edit-form [name='name']").val($scope.edit_content.name);
        $(".team-edit-form [name='description']").val($scope.edit_content.description);
        $(".team-edit-form [name='image']").attr("data-default-file",$scope.edit_content.image);
        $(".team-edit-form [name='email']").val($scope.edit_content.email);
        $(".team-edit-form [name='mobile']").val($scope.edit_content.mobile);
        let display_field = $scope.edit_content.display_field;
        $(".team-edit-form .display-fields [value='"+display_field+"']").iCheck("check");
        let dropify_input = $(".team-edit-form .image");
        let main_input = dropify_input.find("input[name='image']");
        dropify_input.empty();
        dropify_input.html(main_input);

        $timeout(function () {
            let designation_selector = $(".edit-designation-tag-chooser select").get(0);
            if (designation_selector.selectize !== undefined){
                designation_selector.selectize.destroy();
                $(".edit-designation-tag-chooser").removeClass("active");
            }

            Models.init_requirement();
            Models.dropify();
            let options = {
                type:"team_member_designation",
                class_name:".edit-designation-tag-chooser",
                default_value:$scope.edit_content.designation
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);
            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            },290);
        });

    };
    $scope.team_edit_hide = function(){
        $("#team_taber .edit").addClass("uk-disabled");
        $scope.edit_switch = 0;
    };
    $scope.team_edit_cancel = function(){
        $scope.team_edit_hide();
        $("#team_taber .view").click();

    };
    $scope.team_edit = function ($event) {
        let id = $($event.target).closest(".team-item").attr("data-id");
        let filter_content = Models.filter_in_array($scope.teams,{id:id});
        if (filter_content){
            $scope.edit_content = filter_content;
        }
        $scope.team_edit_show();
    };
    $scope.edit_team_submit = function () {
        let other_data = {
            form_name:".team-edit-form",
            data:{
                id:$scope.edit_content.id,
                before_image:$scope.edit_content.image,
                edit:true,
            }
        };
        Models.request_sender($http,'update',"edit_team",function (data) {
            if (data.status){
                Models.notify("Team member updated");
                let index = Models.index_number($scope.teams,"id",data.id);
                if (index !== -1){
                    $scope.teams[index] = data.data;
                }
                else{
                    Models.notify("team info not exist in list");
                }
            }


        },[],other_data)
    };


    $("#tabs_1").on("change.uk.tab",function (event,active) {
        let tab_name = active.find("a").text();

        if (tab_name === "Features"){
            if (!feature_condition){
                $("#feature_taber").on("change.uk.tab",function (event,active) {
                    let sub_tab_name = active.find("a").text();
                    if (sub_tab_name !== "Edit"){
                        $scope.feature_edit_hide();

                    }
                });
                feature_condition = true;
            }
        }

        else if (tab_name === "Teams"){
            if (!teams_condition){
                $("#team_taber").on("change.uk.tab",function (event,active) {
                    let sub_tab_name = active.find("a").text();
                    if (sub_tab_name !== "Edit"){
                        $scope.team_edit_hide();

                    }
                });
                teams_condition = true;
            }
        }
        else if (tab_name === "QNA"){
            if (!qna_condition){
                $("#qna_taber").on("change.uk.tab",function (event,active) {
                    let sub_tab_name = active.find("a").text();
                    if (sub_tab_name !== "Edit"){
                        $scope.qna_edit_hide();

                    }
                });
                qna_condition = true;
            }
        }
        else if (tab_name === "Videos"){
            if (!about_page_videos_condition){
                $("#about_page_videos_taber").on("change.uk.tab",function (event,active) {
                    let sub_tab_name = active.find("a").text();
                    if (sub_tab_name !== "Edit"){
                        $scope.about_page_videos_edit_hide();

                    }
                });
                about_page_videos_condition = true;
            }

        }

        else if (tab_name === "Price plans"){
            if (!price_plan_condition){
                $("#price_plan_taber").on("change.uk.tab",function (event,active) {
                    let sub_tab_name = active.find("a").text();
                    if (sub_tab_name !== "Edit"){
                        $scope.price_plan_edit_hide();

                    }
                });
                price_plan_condition = true;
            }
        }



    });


}]);

// edit item
app.register.controller("edit_item",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    $scope.rootScope = $rootScope;
    let ck_instance_1 = null;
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

        let item_id = $routeParams.item_id;
        Models.request_sender($http,"get","item_info",function (data) {
            data.promotion_status = Number(data.promotion_status);
            $scope.item = data;
            $scope.youtube_video_url = data.video;
            let current_date = moment().format("YYYY-MM-DD");
            if (data.start_date === "0000-00-00"){
                $scope.item.start_date = current_date;
            }
            if (data.end_date === "0000-00-00"){
                $scope.item.end_date = current_date;
            }

            $scope.permission_branches = data.permission_branches;
            $timeout(function () {
                if ($scope.youtube_video_url !== ""){
                    $(".item-video").attr("src","https://www.youtube.com/embed/"+$scope.youtube_video_url);
                }
                Models.init_requirement();
                altair_forms.textarea_autosize();
                let upload_image_size = Models.get_upload_image_size("square");

                $(".dropify")
                    .attr("data-min-width",upload_image_size.width)
                    .attr("data-max-width",upload_image_size.width)
                    .attr("data-min-height",upload_image_size.height)
                    .attr("data-max-height",upload_image_size.height);
                $(".image-messages .width").text(upload_image_size.width);
                $(".image-messages .height").text(upload_image_size.height);

                Models.image_size_adjustment();
                Models.dropify();
                Models.multiple_image_uploader().init({
                    minHeight:upload_image_size.height,
                    maxHeight:upload_image_size.height,
                    minWidth:upload_image_size.width,
                    maxWidth:upload_image_size.width,
                });

                let editor = Models.ck_editor_init();
                editor.init({
                    element:"description",
                    onInit:function (instance) {
                        ck_instance_1 = instance;
                    },
                });
                $("#page_content").on("keyup",".item-video-field",function () {
                    let url = "https://www.youtube.com/embed/"+$(this).val();
                    $(".item-video").attr("src",url);
                });

                $("#page_content").on("click",".support-document-deleter",function () {
                    let target_element = $(this);
                    let id = $(this).attr("data-id");
                    Models.confirm(function () {
                        Models.request_sender($http,"other","support_document_deleter",function (data) {
                            if (data.status){
                                target_element.closest(".support-document-item").remove();
                                if (!$(".support-document-item").length){
                                    $(".support-document-heading").after('<div class="uk-badge uk-badge-warning  uk-margin-bottom">Empty</div>');
                                }
                            }
                        },["'"+id+"'"]);
                    });

                });

                altair_forms.dynamic_fields_2(function () {

                });
                Models.custom_selectize(".unit-selectize",{
                    onInitialize:function () {
                        let instance = this;
                        for(let unit of $scope.item.item_units){
                            instance.addOption({
                                label:unit.unit_name,
                                value:unit.id
                            });
                        }
                        instance.setValue($scope.item.default_unit_id);
                    }
                });

                Models.tree_script_loader(function () {
                    altair_tree.tree_a(".access-permission-branches",{
                        select: function(event, data) {
                            // Display list of selected nodes
                            let selected_nodes = data.tree.getSelectedNodes();
                            let stock_customization_elem = $(".stock-customization");
                            let child_nodes = [];
                            for (let item of selected_nodes){
                                if (!item.children){
                                    child_nodes.push(item);
                                }
                            }
                            if (child_nodes.length === 1){
                                let tree_info = child_nodes[0];
                                let branch_id = tree_info.key;

                                Models.request_sender($http,"get","stock_info",function (response) {
                                    let stock_info = {
                                        average_rate: 0,
                                        item_id: item_id,
                                        branch_id: branch_id,
                                        stock: 0,
                                        assign: 0,
                                        branch_item_id: "",
                                        increment_string: "",
                                    };

                                    if (response.item_id !== undefined){
                                        response.assign = 1;
                                        Object.assign(stock_info,response);
                                    }
                                    $(".stock-customization [name='rate']").val(stock_info.average_rate);
                                    $(".stock-customization [name='quantity']").val(0);
                                    $(".stock-customization [name='item_id']").val(stock_info.item_id);
                                    $(".stock-customization [name='branch_id']").val(stock_info.branch_id);
                                    $(".stock-customization [name='assign']").val(stock_info.assign);
                                    $(".stock-customization [name='branch_item_id']").val(stock_info.branch_item_id);
                                    $(".stock-customization .stock").text(stock_info.stock+" "+$scope.item.default_unit_name);
                                    $(".stock-customization .increment-string").html(stock_info.increment_string);
                                    Models.init_requirement();
                                    setTimeout(function() {
                                        // reinitialize uikit margin
                                        altair_uikit.reinitialize_grid_margin();
                                    },290);

                                },["'"+item_id+"'","'"+branch_id+"'"]);
                                stock_customization_elem.removeClass("uk-hidden");
                            }
                            else{
                                stock_customization_elem.addClass("uk-hidden");
                            }


                        }
                    });
                })

                $(".update-stock-button").click(function () {
                    Models.confirm(function () {
                        let branch_id = $(".stock-customization [name='branch_id']").val();
                        let item_id = $(".stock-customization [name='item_id']").val();
                        let rate = $(".stock-customization [name='rate']").val();
                        let quantity = $(".stock-customization [name='quantity']").val();
                        let assign = $(".stock-customization [name='assign']").val();
                        let branch_item_id = $(".stock-customization [name='branch_item_id']").val();
                        let unit_id = $(".unit-selectize").val();
                        let date = moment().format("YYYY-MM-DD");
                        let other_option= {
                            data:{
                                item_id:item_id,
                                quantity:quantity,
                                item_unit:unit_id,
                                date:date,
                                assign:assign,
                                price:rate,
                                branch_id:branch_id,
                                branch_item_id:branch_item_id
                            }
                        };

                        let request_name = "add_item_to_branch";
                        Models.request_sender($http,"post",request_name,function (data) {
                            if (data.status){
                                Models.tree_script_loader(function () {
                                    let tree = $(".access-permission-branches").fancytree("getTree");
                                    tree._triggerTreeEvent("select");

                                    Models.notify("Add to delivery center done.");
                                    if (Models.is_offline_permission($rootScope)){
                                        // save the new data into offline database
                                        Models.set_offline_connection($rootScope,function (connection) {
                                            let prepare_data = {
                                                branch_items: data.offline_branch_item_info,
                                            };

                                            Models.insert_offline_data(connection,prepare_data,function (status,error) {
                                                if (!status){
                                                    Models.notify(error);
                                                }

                                            });

                                        });
                                    }
                                })

                            }
                        },[],other_option);

                    })
                });


                $(".promotion-update-button").click(function () {
                    Models.confirm(function () {
                        let start_date = $(".promotion [name='start_date']").val();
                        let end_date = $(".promotion [name='end_date']").val();
                        let start_time = $(".promotion [name='start_time']").val();
                        let end_time = $(".promotion [name='end_time']").val();
                        let promotion_status = 0;
                        if ($("#promotion_active").prop("checked")){
                            promotion_status = 1;
                        }
                        let item_id = $(".promotion [name='item_id']").val();
                        let active_tab = "ratio";
                        let active_tab_elem = $("#promotion_form li.uk-active");
                        if (active_tab_elem.length){
                            active_tab = active_tab_elem.attr("data-name");
                        }


                        let date = moment().format("YYYY-MM-DD");
                        let other_option= {
                            data:{
                                item_id:item_id,
                                start_date:start_date,
                                start_time:start_time,
                                end_date:end_date,
                                end_time:end_time,
                                promotion_status:promotion_status,
                                promotion_category:active_tab,
                            }
                        };

                        let bonus_rules = [];
                        if (active_tab === "ratio"){
                            let sale_quantity = active_tab_elem.find("[name='sale_quantity']").val();
                            let bonus_category = "ratio";
                            let bonus_type = "quantity";
                            let amount = 0;
                            if (active_tab_elem.find("#bonus_type2").prop("checked")){
                                bonus_type = "amount";
                                amount = active_tab_elem.find("[name='promotion_discount']").val();
                            }
                            else{
                                amount = active_tab_elem.find("[name='bonus_quantity']").val();
                            }
                            bonus_rules.push({
                                bonus_category:bonus_category,
                                bonus_type:bonus_type,
                                sale_quantity:sale_quantity,
                                amount:amount,
                            });
                        }
                        else{
                            $(".form_section").each(function () {
                                let line_elem = $(this);
                                let sale_quantity = line_elem.find("[name='minimum_sale_quantity']").val();
                                let bonus_category = "manual";
                                let bonus_type = "quantity";
                                let amount = 0;
                                if (line_elem.find("#bonus_type2").prop("checked")){
                                    bonus_type = "amount";
                                    amount = line_elem.find("[name='promotion_discount']").val();
                                }
                                else{
                                    amount = line_elem.find("[name='bonus_quantity']").val();
                                }

                                bonus_rules.push({
                                    bonus_category:bonus_category,
                                    bonus_type:bonus_type,
                                    sale_quantity:sale_quantity,
                                    amount:amount,
                                });
                            })
                        }
                        let multiple_data_list = [];
                        for (let item of bonus_rules){
                            for(let key in item){
                                multiple_data_list.push({
                                    name:key+"[]",
                                    value:item[key]
                                });
                            }
                        }
                        other_option.data_list = multiple_data_list;

                        console.log(bonus_rules);
                        console.log(multiple_data_list);
                        let request_name = "item_promotion_adjustment";

                        Models.request_sender($http,"post",request_name,function (data) {
                            if (data.status){
                                Models.notify("Updated");
                            }
                        },[],other_option,);

                    })
                });
                $("#promotion_active").on("change",function () {
                    let status = $(this).prop("checked");
                    if (status){
                        $(".promotion .md-card").removeClass("uk-hidden");
                    }
                    else{
                        let item_id = $(".promotion [name='item_id']").val();
                        let other = {
                            data:{
                                item_id:item_id,
                                promotion_status:0,
                            }

                        };
                        Models.request_sender($http,"post","item_promotion_adjustment",function (data) {
                            if (data.status){
                                Models.notify("Promotion off");
                                $(".promotion .md-card").addClass("uk-hidden");
                            }
                        },[],other);
                    }
                });

                let before_rules = $scope.item.promotion_rules;
                $scope.last_manual_id = 1;
                $('[data-name="manual"]').attr("data-last-id",$scope.last_manual_id);
                $scope.manual_rules_initiate = function(){
                    if (before_rules.length){

                        let template = $(".bonus-rules-template").html();
                        if (template !== undefined){
                            let output = Models.compiler(template,before_rules);
                            $(".promotion #promotion_form li:nth-of-type(2)").html(output);
                            Models.init_requirement();
                            altair_uikit.reinitialize_grid_margin();
                            altair_forms.dynamic_fields_2(function (last_item) {
                                let next_id = $scope.last_manual_id + 1;
                                $scope.$apply(function () {
                                    $scope.last_manual_id = next_id;
                                });
                                let single_rule_template = $(".single-rule-template").html();
                                if (single_rule_template !== undefined){
                                    let output = Models.compiler(single_rule_template,{id:next_id});
                                    last_item.html(output);
                                    Models.init_requirement();
                                }

                            });
                        }
                    }

                };
                $("#promotion_tabs").on("change.uk.tab",function (event,active) {
                    let default_check_id = "bonus_type";

                    let tab_name = active.find("a").attr("data-name");
                    if (tab_name === "ratio" && $scope.item.promotion_category === "ratio"){
                        let ratio_tab = $("li[data-name='ratio']");
                        if (before_rules.length){
                            let bonus_type = before_rules[0].bonus_type;
                            if (bonus_type === "amount"){
                                default_check_id = "bonus_type2";
                            }
                        }
                        ratio_tab.find("#"+default_check_id).iCheck("check");

                    }
                    else if(tab_name === "manual" && $scope.item.promotion_category === "manual"){
                        $scope.manual_rules_initiate();
                    }
                });


                if (Number($scope.item.promotion_status)){
                    $(".promotion .md-card").removeClass("uk-hidden");
                }

                if (Number($scope.item.promotion_category === "manual")){
                    $(".promotion #promotion_tabs li:nth-of-type(2)").click();
                    $scope.manual_rules_initiate();
                }
                else{
                    if (before_rules.length){
                        let ratio_elem = $("#promotion_form [data-name='ratio']");
                        ratio_elem.find("[name='sale_quantity']").val(before_rules[0].sale_quantity);
                        let bonus_type = before_rules[0].bonus_type;
                        if (bonus_type === "quantity"){
                            ratio_elem.find('#bonus_type').iCheck('check');
                            ratio_elem.find("[name='bonus_quantity']").val(before_rules[0].amount);
                        }
                        else{
                            ratio_elem.find('#bonus_type2').iCheck('check');
                            ratio_elem.find("[name='promotion_discount']").val(before_rules[0].amount);
                        }
                        Models.init_requirement();
                    }
                }

                Models.tree_script_loader(function () {
                    let tree = $(".access-permission-branches").fancytree("getTree");
                    for (let x of $scope.item.assign_data) {
                        if (Number(x.active)){
                            let node = tree.getNodeByKey(x.branch_id);
                            if (node && !node.children){
                                node.setSelected(true);
                            }
                        }
                    }
                })

                let category_options = {
                    default_key:data.category
                };
                Models.category_manager($http,$rootScope,$scope,$timeout,category_options);

                Models.item_unit_manager($http,$scope,{
                    item_id:$scope.item.item_id
                });

                let options = {
                    type:"item_brand",
                    class_name:".brand-chooser",
                    default_value: $scope.item.brand
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                options = {
                    type:"item_group",
                    class_name:".group-chooser",
                    default_value: $scope.item.group_id
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);

                setTimeout(function() {
                    // reinitialize uikit margin
                    altair_uikit.reinitialize_grid_margin();
                },290);
                $(".notification-switch").on('ifChecked', function(event){
                    $(".notification-amount-field").removeClass("uk-hidden");
                });
                $(".notification-switch").on('ifUnchecked', function(event){
                    $(".notification-amount-field").addClass("uk-hidden");
                });

                $(document).pos({
                    scan_dependencies: ".add-item"
                });
                $(document).on('scan.pos.barcode', function(event){
                    $("[name='barcode']").val(event.code);
                    Models.init_requirement();
                });
                $timeout(function () {
                    $("[name='barcode']").focus();
                },500);

                if (data.first_in_first_out == 0){
                    $(".average-price-day").removeClass("uk-hidden");
                }
                $("#first_in_first_out").on('change', function(event){
                    let status = $(this).prop("checked");
                    if (!status){
                        $(".average-price-day").removeClass("uk-hidden");
                    }
                    else{
                        $(".average-price-day").addClass("uk-hidden");
                    }
                });
                Models.item_vat_adjustment($http,$rootScope,data.tax_account_id);

            });

        },["'"+item_id+"'",false,true]);
        $scope.delete = function(id){
            Models.request_sender($http,"other","deleter",function (data) {
                if (!data.status){
                    Models.notify("Delete failed!");
                }
            },["'item_bonus_quantities'",id]);
        }


    });
    $scope.submit = function () {
        let other = {
            form_name:".add-item",
        };
        let tree = [
            {
                element_name: ".tree-radio",
                selected_name: "category",
                active_name: "parent"
            },
            {
                element_name:".access-permission-branches" ,
                selected_name:"permission_branches[]" ,
                active_name:"parent"
            }

        ];

        other.fancy_tree = tree;
        let vat_type = "flat";
        let type = $(".vat-type .uk-active").attr("data-type");
        if (type){
            if (type === "percent"){
                vat_type = "percent";
            }
        }

        other.data = {
            vat_type:vat_type,
            item_id:$scope.item.item_id,
            before_image:$scope.item.image,
            default_unit_id:$scope.item.default_unit_id,
            edit:true,
            description:ck_instance_1.getData()
        };

        if (!$scope.vat_switch){
            other.data.vat_amount = 0;
        }
        if (!$scope.commission_switch){
            other.data.sale_commission_amount = 0;
            other.data.purchase_commission_amount = 0;
        }
        if (!$scope.labor_cost_switch){
            other.data.sale_labor_cost_amount = 0;
            other.data.purchase_labor_cost_amount = 0;
        }

        // sale labor cost type
        let sale_labor_cost_type = "flat";
        let sale_labor_cost_data_type = $(".sale-labor-cost-type .uk-active").attr("data-type");
        if (sale_labor_cost_data_type){
            if (sale_labor_cost_data_type === "percent"){
                sale_labor_cost_type = "percent";
            }
        }

        other.data.sale_labor_cost_type = sale_labor_cost_type;

        // purchase labor cost type
        let purchase_labor_cost_type = "flat";
        let purchase_labor_cost_data_type = $(".purchase-labor-cost-type .uk-active").attr("data-type");
        if (purchase_labor_cost_data_type){
            if (purchase_labor_cost_data_type === "percent"){
                purchase_labor_cost_type = "percent";
            }
        }

        other.data.purchase_labor_cost_type = purchase_labor_cost_type;

        // sale commission type
        let sale_commission_type = "flat";
        let sale_commission_data_type = $(".sale-commission-type .uk-active").attr("data-type");
        if (sale_commission_data_type){
            if (sale_commission_data_type === "percent"){
                sale_commission_type = "percent";
            }
        }

        other.data.sale_commission_type = sale_commission_type;

        // purchase commission type
        let purchase_commission_type = "flat";
        let purchase_commission_data_type = $(".purchase-commission-type .uk-active").attr("data-type");
        if (purchase_commission_data_type){
            if (purchase_commission_data_type === "percent"){
                purchase_commission_type = "percent";
            }
        }

        other.data.purchase_commission_type = purchase_commission_type;

        $scope.rootScope = $rootScope;
        Models.request_sender($http,"update","edit_item",function (data) {
            if (data.status){
                let url = "/item/"+data.item_id;
                Models.add_action(data,$location,url);
                Models.insert_item_data_by_response_in_offline(data,$rootScope);
            }
            // console.log(data);
        },[],other,$scope);
    };
}]);


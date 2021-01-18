// add item
app.register.controller("add_item",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    $scope.rootScope = $rootScope;
    let ck_instance_1 = null;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","branches",function (response) {
            if (response.find_data !== undefined){
                $scope.permission_branches = response.find_data;
                $timeout(function () {
                    Models.tree_script_loader(function () {
                        altair_tree.tree_a(".access-permission-branches");

                        let tree = $(".access-permission-branches").fancytree("getTree");
                        let node = tree.getNodeByKey(Models.logged_branch_id($rootScope));
                        if (node && !node.children){
                            node.setSelected(true);
                        }
                    });

                });
            }
        });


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
        $timeout(function () {
            $("#page_content").on("keyup",".item-video-field",function () {
                let url = "https://www.youtube.com/embed/"+$(this).val();
                $(".item-video").attr("src",url);
            });

            Models.init_requirement();
            altair_forms.textarea_autosize();
            let upload_image_size = Models.get_upload_image_size("square");
            Models.image_size_adjustment();
            $(".dropify")
                .attr("data-min-width",upload_image_size.width)
                .attr("data-max-width",upload_image_size.width)
                .attr("data-min-height",upload_image_size.height)
                .attr("data-max-height",upload_image_size.height);
            $(".image-messages .width").text(upload_image_size.width);
            $(".image-messages .height").text(upload_image_size.height);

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

            Models.category_manager($http,$rootScope,$scope,$timeout);
            altair_forms.dynamic_fields_2();

            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            },290);
            let options = {
                type:"item_brand",
                class_name:".brand-chooser",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);

            options = {
                type:"item_group",
                class_name:".group-chooser",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);

            $(".notification-switch").on('ifChecked', function(event){
                $(".notification-amount-field").removeClass("uk-hidden");
            });
            $(".notification-switch").on('ifUnchecked', function(event){
                $(".notification-amount-field").addClass("uk-hidden");
            });
            $("#first_in_first_out").on('change', function(event){
                let status = $(this).prop("checked");
                if (!status){
                    $(".average-price-day").removeClass("uk-hidden");
                }
                else{
                    $(".average-price-day").addClass("uk-hidden");
                }
            });
            Models.item_vat_adjustment($http,$rootScope);

        });
    });
    $scope.submit = function () {
        let other = {
            form_name:".add-item"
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
        let vat_data_type = $(".vat-type .uk-active").attr("data-type");
        if (vat_data_type){
            if (vat_data_type === "percent"){
                vat_type = "percent";
            }
        }


        other.data = {
            vat_type:vat_type,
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
        Models.request_sender($http,"post","add_item",function (data) {
            if (data.status){
                let url = "/items";
                Models.add_action(data,$location,url);
                Models.insert_item_data_by_response_in_offline(data,$rootScope);

            }
            // console.log(data);
        },[],other,$scope);
    };
}]);

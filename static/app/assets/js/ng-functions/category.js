//for add item category an spcifications manage

Models.get_categories = function ($http,$rootScope,call_back) {
    if($rootScope.basic_info.categories !== undefined){
        let categories = $rootScope.basic_info.categories;
        call_back(categories);
    }
    else{
        Models.request_sender($http,"get","categories",function (data) {
            if (data.status){
                let categories = data.find_data;
                call_back(categories);
            }
        })
    }
};
Models.category_maker = function (parent_id,main_categories){
    let category_list = [];
    let categories = Models.custom_filter(main_categories,"parent_id",parent_id,true);
    for (let x in categories){
        let item = categories[x];
        let category_id = item.id;
        item['title'] = item.name + ' <i class="material-icons delete" data-id="'+category_id+'" data-uk-tooltip="" title="Delete">delete_forever</i>';
        item['key'] = item.id;
        item['children'] = Models.category_maker(category_id,main_categories);
        category_list.push(item);
    }
    return category_list;
};
//this for add category parent category choser
Models.category_tree_init = function ($http, $rootScope,call_back) {
    Models.get_basic_info($http,$rootScope,function () {
        Models.get_categories($http,$rootScope,function (categories) {
            let parent_categories = Models.custom_filter(categories,"parent_id",'0',true);
            let category_list = [];
            for (let x in parent_categories){
                let item = parent_categories[x];
                let category_id = item.id;
                item['title'] = item.name + ' <i class="material-icons delete" data-id="'+category_id+'" data-uk-tooltip="" title="Delete">delete_forever</i>';
                item['key'] = item.id;
                let new_categories = Models.category_maker(category_id,categories);
                // if(new_categories.length){
                item['children'] = new_categories;
                category_list.push(item);
                // }
            }
            call_back(category_list);
        });
    });

};

Models.category_manager = function($http,$rootScope,$scope,$timeout,options={}){
    let default_options = {
        default_key:0
    };
    Object.assign(default_options,options);

    Models.category_tree_init($http,$rootScope,function (categories) {
        categories.push({title: "Uncategoriezed", key: "0",active:true,selected:true});
        $timeout(function () {
            altair_tree.tree_a(".tree-radio",{
                source:categories,
                selectMode:1,
                select:function (event,data) {
                    let node = data.node;
                    if (node.selected){
                        node.setActive();
                    }
                },
                init:function (event,tree_data) {
                    if (default_options.default_key){
                        let tree = tree_data.tree;
                        let new_node = tree.getNodeByKey(default_options.default_key);
                        if (new_node){
                            let active_node = tree.getActiveNode();
                            active_node.setActive(false);
                            active_node.setSelected(false);

                            new_node.setActive(true);
                            new_node.setSelected(true);
                        }

                    }
                    $("#page_content").on("click",".category-tree .delete",function () {
                        let id = $(this).attr('data-id');
                        Models.confirm(function () {
                            if (id){
                                Models.request_sender($http,"other","deleter",function (data) {
                                    if (data.status){
                                        let tree = tree_data.tree;
                                        let node = tree.getNodeByKey(id);
                                        if (node){
                                            node.remove();
                                            // set default node
                                            let default_node = tree.getNodeByKey("0");
                                            default_node.setActive();
                                            default_node.setSelected();
                                        }
                                    }
                                },["'categories'",id]);
                            }
                        });

                    });
                }
            });
        });
    });

    /// category add
    let parent = $(".category-add-section");
    $scope.add_category = function () {
        $scope.category_form_open();
    };
    $scope.category_form_dismiss = function () {
        parent.find(".add-category").removeClass("uk-hidden");
        parent.find(".category-add-form").addClass("uk-hidden");
        parent.find(".close").addClass("uk-hidden");
    };
    $scope.category_form_open = function () {
        parent.find(".add-category").addClass("uk-hidden");
        parent.find(".category-add-form").removeClass("uk-hidden");
        parent.find(".close").removeClass("uk-hidden");
    };
    $scope.save_category = function () {
        let name_field = parent.find("input[name='name']");
        let category_name = name_field.val();
        if (category_name){
            let tree_element = $(".tree-radio");
            let tree = tree_element.fancytree("getTree");
            let node = tree.getActiveNode();
            if (node){
                let key = node.key;
                if (key ===""){
                    Models.notify("Select a category first");
                }
                else{
                    let other = {
                        data:{
                            parent_id:key,
                            name:category_name
                        }
                    };
                    Models.request_sender($http,"post","add_category",function (data) {
                        if (data.status){
                            let parent_id = Number(key);
                            if (!parent_id){
                                let rootNode = tree_element.fancytree("getRootNode");
                                node = rootNode;
                            }
                            let node_data = data.data;
                            node.addChildren(node_data);
                            node.setExpanded();
                            $scope.category_form_dismiss();
                            name_field.val("");
                        }
                    },[],other);
                }
            }
            else{
                console.log("Node null");
            }
            // console.log(tree);

        }
    };
};


Models.item_category_init = function($http,call_back=function () {}, sp = true){
    Models.get_categories($http,function (categories) {

        Models.categories = categories;
        if (sp){
            Models.sp_selectize_init();
        }

        Models.custom_selectize(".category-selector",{
            onInitialize: function () {
                for (let x in categories){
                    let item = categories[x];
                    let label = item.category_name;
                    let value = item.category_id;
                    let opt_ob = {label: label, value: value};
                    this.addOption(opt_ob)
                }
                call_back(this);
            },
            onChange: function (item) {
                if (sp){
                    let sp_selectize = $(".specification_selectize").get(0).selectize;
                    sp_selectize.clearOptions();
                    $(".btnSectionRemove").closest("#d_form_row").remove();
                    let specifications = Models.custom_filter(categories,"category_id",item).specifications;
                    let list = [];
                    for (let sp in specifications){
                        let ob = {
                            label:sp,
                            value:sp
                        };
                        sp_selectize.addOption(ob);
                        list.push(ob);
                    }
                    Models.sp_list = Models.get_specifications(item);
                }

            }
        });
        altair_forms.sp_dynamic_fields();
    })
};
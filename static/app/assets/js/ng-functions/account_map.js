// map source manager for  mapping
Models.get_map_source = function ($http,$rootScope,source_type,call_back,exclude_map=false,accounts_category=null,include_advance_type=true) {
    Models.request_sender($http,"get","map_sources",function (data) {
        if (data.status){
            call_back(data);
        }
    },["'"+source_type+"'",exclude_map,accounts_category,include_advance_type]);
};
Models.map_source_maker = function (parent_id,main_sources,option={}){
    let default_option = {
        icon:false,
        delete:true,
        source_type:null,
        edit:true
    };
    Object.assign(default_option,option);
    if (!default_option.source_type){
        Models.notify("Source type undefined"+ " in map source maker");
        return false;
    }
    let source_list = [];
    let sources = Models.custom_filter(main_sources,"parent_id",parent_id,true);
    for (let item of sources){
        let source_id = item.id;
        item.unselectable = true;
        let delete_icon = "";
        if (default_option.delete){
            delete_icon = ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
        }
        if (default_option.edit){
            delete_icon += '<i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
        }
        item['title'] = item.name + delete_icon;
        item['key'] = item.id;
        if (default_option.icon){
            item['icon'] = item.source_icon;
        }
        item['children'] = Models.map_source_maker(source_id,main_sources,default_option);
        source_list.push(item);
    }
    return source_list;
};
Models.map_source_tree_init = function ($http, $rootScope,call_back,option={}) {
    let default_option = {
        icon:false,
        delete:true,
        source_type:null,
        map_exclude:false,
        edit:true,
        accounts_category:0,
        advance_type:true

    };
    Object.assign(default_option,option);
    if (!default_option.source_type){
        Models.notify("Source type undefined" +" in tree init");
        return false;
    }

    Models.get_basic_info($http,$rootScope,function () {
        Models.get_map_source($http,$rootScope,default_option.source_type,function (sources) {
            if (default_option.source_type==="document"){
                // console.log(sources);
            }

            let parent_sources = sources.primary_accounts;
            let source_list = [];
            for (let item of parent_sources){
                let source_id = item.id;
                let delete_icon = "";
                if (default_option.delete){
                    delete_icon = ' <i class="material-icons delete" data-id="'+source_id+'" data-uk-tooltip="" title="Delete">delete_forever</i> ';
                }
                if (default_option.edit){
                    delete_icon += '<i data-id="'+source_id+'" class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                }
                item['title'] = item.name + delete_icon;
                item['key'] = item.id;
                item['parent_id'] = "0";
                if (default_option.icon){
                    item['icon'] = item.source_icon;
                }

                let new_source = Models.map_source_maker(source_id,sources.secondary_accounts,default_option);
                // if(new_categories.length){
                item['children'] = new_source;
                source_list.push(item);
                // }
            }
            call_back(source_list);
        },default_option.map_exclude,default_option.accounts_category,default_option.advance_type);
    });

};

Models.map_source_manager = function($http,$rootScope,$scope,$timeout,options={}){
    let default_options = {
        default_key:0,
        source_type:null,
        tree_element:null,
        section_element:null,
        delete:true,
        edit:true,
        accounts_category:0,
        advance_type:true
    };
    Object.assign(default_options,options);
    if (!default_options.source_type){
        Models.notify("Source type undefined"+" in source manager");
        return false;
    }
    if (!default_options.tree_element){
        Models.notify("Tree element undefined");
        return false;
    }
    if (!default_options.section_element){
        Models.notify("Section element undefined");
        return false;
    }

    let option = {
        source_type:default_options.source_type,
        delete:default_options.delete,
        edit:default_options.edit,
        accounts_category:default_options.accounts_category,
        advance_type:default_options.advance_type
    };

    /// initiate tag chooser

    // Models.custom_selectize(".fixed-source");
    Models.map_source_tree_init($http,$rootScope,function (source_list) {

        source_list.push({title: "None", key: "start",active:true,selected:true});
        $timeout(function () {
            let tree = altair_tree.tree_a(default_options.tree_element,{
                source:source_list,
                selectMode:1,
                select:function (event,data) {
                    let node = data.node;
                    if (node.selected){
                        node.setActive();
                    }
                },
                init:function (event,tree_data) {
                    let tree = tree_data.tree;
                    if (default_options.default_key){
                        let new_node = tree.getNodeByKey(default_options.default_key);
                        if (new_node){
                            let active_node = tree.getActiveNode();
                            active_node.setActive(false);
                            active_node.setSelected(false);

                            new_node.setActive(true);
                            new_node.setSelected(true);
                        }

                    };
                    $("#page_content").on("click",".delete",function (event) {
                        let node = $.ui.fancytree.getNode(event);
                        let node_id = node.key;
                        let parent_id = node.parent_id || false;
                        let table_name = "secondary_accounts";
                        if (parent_id == 0){
                            table_name = "primary_accounts";
                        }
                        else if (!parent_id){
                            table_name = "primary_accounts";
                        }

                        if (node_id !== undefined){
                            Models.confirm(function () {
                                let id = Number(node_id);
                                if (id){
                                    Models.request_sender($http,"other","deleter",function (data) {
                                        if (data.status){
                                            let tree = tree_data.tree;
                                            let node = tree.getNodeByKey(id.toString());
                                            if (node){
                                                node.remove();
                                                // set default node
                                                let default_node = tree.getNodeByKey("start");
                                                default_node.setActive();
                                                default_node.setSelected();
                                            }
                                        }
                                    },["'"+table_name+"'",id]);
                                }
                            });
                        }


                    });
                    $("#page_content").on("click",".edit",function (event) {
                        let node = $.ui.fancytree.getNode(event);
                        let node_id = node.key;
                        if (node_id !== undefined){
                            let node_data = node.data;
                            $(".document-source-add-section,.account-source-add-section").addClass("uk-hidden");
                            let edit_section = $(".source-edit-section");
                            edit_section.data("map_info",node_data);
                            edit_section.removeClass("uk-hidden");
                            edit_section.find("[name='name']").val(node_data.name);
                            edit_section.find("[name='comment']").val(node_data.comment);
                            edit_section.find("[name='additional_name']").val(node_data.additional_name);
                            edit_section.find("[name='icon']").val(node_data.source_icon);
                            let source_type = node_data.source_type;

                            Models.init_requirement();
                            let id = Number(node_id);
                            edit_section.find(".source-edit-form").attr("data-id",id);

                        }


                    });

                },
            });
        });
    },option);

    /// category add
    let parent = $(default_options.section_element);
    $scope.add_source = function () {
        $scope.source_form_open();
        Models.update_inputs();
        // let selectize = parent.find("select").get(0).selectize;
        // selectize.setValue("","silent");
        let negative = parent.find("[name='negative']");
        let status = negative.prop("checked");
        if (status){
            negative.click();
        }
    };
    $scope.source_form_dismiss = function () {
        parent.find(".add-source").removeClass("uk-hidden");
        parent.find(".source-add-form").addClass("uk-hidden");
        parent.find(".close").addClass("uk-hidden");
    };
    $scope.update_form_dismiss = function () {
        $(".document-source-edit-section").addClass("uk-hidden");
        $(".document-source-add-section,.account-source-add-section").removeClass("uk-hidden");
    };

    $scope.source_form_open = function () {
        parent.find(".add-source").addClass("uk-hidden");
        parent.find(".source-add-form").removeClass("uk-hidden");
        parent.find(".close").removeClass("uk-hidden");
    };

    $scope.save_source = function () {
        let name_field = parent.find("input[name='name']");
        let source_name = name_field.val();
        let comment = parent.find("[name='comment']").val();
        let icon = parent.find("[name='icon']").val();
        let transaction_type = "";
        if (source_name){
            let tree_element = $(default_options.tree_element);
            let tree = tree_element.fancytree("getTree");
            let node = tree.getActiveNode();
            if (node && node.isSelected()){
                let key = node.key;
                if (key ===""){
                    Models.notify("Select a source first");
                }
                else{
                    let other = {
                        data:{
                            parent_id:key,
                            name:source_name,
                            comment:comment,
                            icon:icon,
                            transaction_type:transaction_type,
                            business_type_id:default_options.accounts_category,
                        }
                    };
                    Models.request_sender($http,"post","add_map_source",function (data) {
                        if (data.status){
                            let parent_id = Number(key);
                            if (!parent_id){
                                let rootNode = tree_element.fancytree("getRootNode");
                                node = rootNode;
                            }

                            let node_data = data.data;

                            node_data.unselectable = node_data.primary_account_id || false ;
                            let delete_icon = "";
                            if (default_options.delete){
                                delete_icon = ' <i class="material-icons delete" data-uk-tooltip="" title="Delete">delete_forever</i>';
                            }
                            if (default_options.edit){
                                delete_icon += '<i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                            }
                            node_data['title'] = node_data.name + delete_icon;
                            node_data['key'] = node_data.id;

                            node.addChildren(node_data);
                            node.setExpanded();
                            $scope.source_form_dismiss();
                            name_field.val("");
                        }
                    },["'"+option.source_type+"'"],other);
                }
            }
            else{
                Models.notify("Select properly");
            }
            // console.log(tree);

        }
    };
    $scope.edit_source = function () {

        let source_type = default_options.source_type;
        let edit_section = $(".source-edit-section");
        let map_info = edit_section.data("map_info");
        let id = Number(edit_section.find(".source-edit-form").attr("data-id"));
        let name_field = edit_section.find("input[name='name']");
        let source_name = name_field.val();
        let comment = edit_section.find("[name='comment']").val();
        let additional_name = null;
        if (edit_section.find("[name='additional_name']").length){
            additional_name = edit_section.find("[name='additional_name']").val();
        }
        let fixed = edit_section.find("[name='fixed']").val();
        let icon = edit_section.find("[name='icon']").val();
        let transaction_type = "";
        if (source_name){
            let tree_element = $(default_options.tree_element);
            let tree = tree_element.fancytree("getTree");
            let edit_node = tree.getNodeByKey(id.toString());


            if (edit_node){
                let other = {
                    data:{
                        name:source_name,
                        comment:comment,
                        icon:icon,
                        id:id,
                        source_type:source_type,
                        fixed:fixed,
                        business_type_id:default_options.accounts_category,
                        parent_id:map_info.parent_id,
                    }
                };
                if (additional_name){
                    other.data.additional_name = additional_name;
                }
                Models.request_sender($http,"update","edit_map_source",function (data) {
                    if (data.status){
                        let edited_title = source_name;
                        if (default_options.delete){
                            edited_title += '<i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i>';
                        }
                        edited_title += '<i class="material-icons edit uk-margin-right" data-uk-tooltip="" title="Edit">create</i>';
                        edit_node.setTitle(edited_title);
                        $scope.update_form_dismiss();
                        edit_node.data.name = source_name;
                        edit_node.data.comment = comment;
                        edit_node.data.icon = icon;
                        edit_node.data.additional_name = additional_name;
                    }
                },["'"+option.source_type+"'"],other);
            }
            else{
                Models.notify("Node not found");
            }


        }
    };

};

Models.map_helper = function (parent_id,drag_data,transaction_type,delete_option=true){
    let list = [];
    let tree = drag_data.tree;
    let node = tree.getNodeByKey(parent_id);
    // console.log(node);

    // if (node){
    //     let node_parent_id = Number(node.data.parent_id);
    //     let delete_icon = '  ';
    //     if (delete_option){
    //         delete_icon += '<i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i>';
    //     }
    //
    //     list.push(node.data.id);
    //     let get_list = Models.map_helper(node.data.parent_id,drag_data,transaction_type);
    //     list = list.concat(get_list);
    //
    // }

    return list;
};

Models.map_remover = function (node,tree){
    if (node){
        let parent = node.parent;
        parent.removeChild(node);
        // Models.map_remover(id,tree);
    }
};

Models.map_error_finder = function(node){
    // let tree = node.tree;
    // let node_data = node.data;
    // let parent_id = node_data.parent_id;
    // if (Number(parent_id)){
    //     let transaction_type = node_data.transaction_type;
    //     if (transaction_type === "debit" || transaction_type === "credit"){
    //         let parent = node.parent;
    //         Models.map_error_finder(parent);
    //     }
    //     else{
    //         let childes = node.children;
    //         let parent_node = node.parent;
    //         if (childes){
    //             if (childes.length < 2 || childes.length > 2){
    //                 Models.map_error_finder(parent_node);
    //             }
    //             else{
    //                 Models.map_error_remove_helper(node);
    //                 if (parent_node){
    //                     Models.map_error_finder(parent_node);
    //                 }
    //             }
    //         }
    //         else{
    //             Models.map_error_remove_helper(node);
    //             if (parent_node){
    //                 Models.map_error_finder(parent_node);
    //             }
    //         }
    //     }
    // }
    // else{
    //     let childes = node.children;
    //     if (childes){
    //         let error = 0;
    //         for (let child of childes){
    //             let this_childes = child.children;
    //             if (this_childes){
    //                 if (this_childes.length < 2 || this_childes.length > 2){
    //                     let parent_node = child.parent;
    //                     Models.map_error_add_helper(child);
    //                     error++;
    //                 }
    //             }
    //             else{
    //                 Models.map_error_remove_helper(child);
    //             }
    //
    //         }
    //         if (error){
    //             Models.map_error_add_helper(node);
    //         }
    //         else{
    //             Models.map_error_remove_helper(node);
    //         }
    //     }
    //     else{
    //         Models.map_error_remove_helper(node);
    //
    //     }
    // }
};
Models.map_error_add_helper = function(node){
    node.addClass("not-set-error");
};
Models.map_error_remove_helper = function(node){
    node.removeClass("not-set-error");
};
Models.get_account_source_parents = function ($http,$rootScope,accounts_map,call_back) {
    if ($rootScope.account_source_parents !== undefined){
        call_back($rootScope.account_source_parents);
    }
    else{
        Models.request_sender($http,"get","account_source_parents",function (data) {
            if (data.find_data !== undefined){
                let account_source_parents = data.find_data;
                call_back(account_source_parents);
                $rootScope.account_source_parents = account_source_parents;
            }

        },["'"+accounts_map+"'"]);
    }
};

Models.transaction_method_adjustment = function($http,accounts_map_id){
    let transactions_methods = Models.transaction_methods();
    Models.custom_selectize(".transaction-method-selectize",{
        plugins: {
            'remove_button': {
                label: ''
            }
        },
        options:[
            {
                label:"Accural paid unpaid",
                value:"accural_paid_unpaid"
            },
            {
                label:"Cash equivalent",
                value:"cash_equivalent"
            },
        ],
        onChange:function (transaction_method) {
            let that = this;
            if (transaction_method !== ""){
                let target = $(that.$input).closest(".transaction-method-dropdown");
                let title_element = $(target).closest(".fancytree-title");
                let document_li = title_element.closest(".fancytree-node").closest("li");
                let account_li = document_li.closest("ul").closest("li");
                let document_node = $.ui.fancytree.getNode(document_li);
                let account_node = $.ui.fancytree.getNode(account_li);
                if (document_node && account_node){
                    let account_id = account_node.data.id;
                    let document_id = document_node.data.id;
                    let other = {
                        data:{
                            account_source:account_id,
                            document_source:document_id,
                            accounts_map:accounts_map_id,
                            transaction_method:transaction_method,
                        }
                    };
                    Models.request_sender($http,"update","map_transaction_method_adjustment",function (response) {
                        if (!response.status){
                            Models.notify("Transaction method adjustment failed");
                        }
                        else{
                            let symbols = [];
                            for (let method of transaction_method){
                                symbols.push(transactions_methods[method]);
                            }
                            title_element.find(".transaction-method-symbol").text(symbols.join(","));
                        }
                    },[],other);
                }
                else{
                    Models.notify("Undefined nodes");
                }
            }

        },
        onInitialize:function () {
            let instance = this;
            let this_input = $(this.$input);
            let before_value = this_input.attr("data-value");
            for (let i of before_value.split(",")){
                instance.addItem(i,"silent");
            }
            let transaction_method = before_value.split(",");
            let target = $(instance.$input).closest(".transaction-method-dropdown");
            let title_element = $(target).closest(".fancytree-title");
            let symbols = [];
            for (let method of transaction_method){
                symbols.push(transactions_methods[method]);
            }
            title_element.find(".transaction-method-symbol").text(symbols.join(","));

        }
    });
};

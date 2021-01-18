// mapping
app.register.controller("mapping",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let accounts_map_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        /// let accounts map info
        Models.request_sender($http,"get","accounts_map_info",function (accounts_map_info) {
            if(accounts_map_info.id !== undefined){
                $timeout(function () {
                    let drag_options = {
                        autoExpandMS: 400,
                        draggable: { // modify default jQuery draggable options
                            zIndex: 1000,
                            scroll: false,
                            containment: "parent",
                            revert: "invalid"
                        },
                        preventRecursiveMoves: false, // Prevent dropping nodes on own descendants
                        preventVoidMoves: false, // Prevent dropping nodes 'before self', etc.

                        dragStart: function (node, data) {
                            let node_data = node.data;
                            let tree = data.tree;
                            if (node_data.transaction_type === "debit" || node_data.transaction_type === "credit"){
                                // get parent id
                                let parent_id = node_data.parent_id;
                                let parent_node = tree.getNodeByKey(parent_id);
                                if (parent_node){
                                    // parent_node.setActive(true);
                                    parent_node.setSelected(true);
                                }

                                return true;
                            }
                            else{
                                Models.notify("Only (positive) or (negative) allow");
                                return false;
                            }
                        },
                        dragEnter: function (node, data) {
                            return true;
                        },
                        dragExpand: function (node, data) {
                            // return false to prevent auto-expanding data.node on hover
                        },
                        dragOver: function (node, data) {
                        },
                        dragLeave: function (node, data) {
                        },
                        dragStop: function (node, data) {
                        },
                        dragDrop: function (node, data) {
                            // console.log(data);
                            let container = data.tree.$div;
                            let left_node = data.otherNode;
                            let left_tree = left_node.tree;
                            let right_tree = data.tree;
                            let node_data = node.data;
                            let drag_element_data = left_node.data;

                            /// check its account tree . else drop false
                            if (node_data.source_type === "document"){
                                Models.notify("Leave on account source");
                                return false;
                            }
                            else{
                                let node_parent_id = node_data.parent_id;
                                if (Number(node_parent_id)){
                                    if (node.children){
                                        if (node.children.length >= 1){
                                            Models.notify("Already assigned");
                                            return false;
                                        }
                                    }

                                    let node_id = node.data.id;
                                    let list = Models.map_helper(node_data.parent_id,data,node_data.transaction_type);

                                    // move
                                    let delete_icon = ' <i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i> ';
                                    /// add transaction method
                                    let transaction_method_template = $(".transaction-method-template").html();
                                    if (transaction_method_template !== undefined){
                                        transaction_method_template = Models.compiler(transaction_method_template,{
                                            transaction_method:"accural_paid_unpaid"
                                        });
                                        delete_icon += transaction_method_template;
                                    }
                                    else{
                                        Models.notify("Transaction method template not found");
                                    }

                                    data.otherNode.copyTo(node,"over",function (n) {
                                        n.title = n.title+" "+delete_icon+" <span class='transaction-method-symbol'>"+0+"</span>";;
                                    });

                                    node.setExpanded();
                                    node.setFocus();
                                    list.push(node_id);
                                    Models.transaction_method_adjustment($http,accounts_map_id);
                                    let document_source_id = drag_element_data.id;
                                    let account_source_ids = Models.unique_array(list);
                                    // console.log(list);
                                    // send data this map
                                    let other = {
                                        data:{
                                            document_source_id:document_source_id,
                                            account_source_ids:JSON.stringify(account_source_ids),
                                            accounts_map:accounts_map_id
                                        }
                                    };
                                    Models.request_sender($http,"post","mapping",function (response) {
                                        if (response.status){
                                            /// check debit and credit adjust

                                            let left_node_parent_id = drag_element_data.parent_id;
                                            let parent_node = left_tree.getNodeByKey(left_node_parent_id);
                                            if (parent_node){
                                                Models.map_error_finder(parent_node);
                                                // console.log(parent_node)
                                            }
                                            else{
                                                // console.log(left_node_parent_id);
                                            }
                                        }
                                    },[],other);
                                }
                                else{
                                    Models.notify("Only child allow");
                                }
                            }


                        }
                    };
                    let option = {
                        delete:false,
                        source_type: "document",
                        map_exclude:false,
                        edit:false,
                        advance_type:false
                    };
                    Models.map_source_tree_init($http,$rootScope,function (data) {
                        // console.log(data);
                        Models.tree_script_loader(function () {
                            altair_tree.tree_a(".document-source-tree",{
                                source:data,
                                selectMode:1,
                                checkbox:false,
                                dnd: drag_options,
                                click:function (event,data) {
                                    let node = data.node;
                                    // node.setActive();
                                    // node.setSelected();

                                    // load account source
                                    let node_data = node.data;
                                    let node_parent_id = node_data.parent_id;
                                    let node_id = node_data.id;
                                    let transaction_type = node_data.transaction_type;
                                    if (Number(node_parent_id) && (transaction_type !== "debit" && transaction_type!=="credit")) {
                                        $scope.load_account_source(Number(node_id),true);
                                    }
                                    else{
                                        $scope.load_account_source(0,true);
                                    }
                                },
                                init:function (event,tree_data) {

                                },
                                renderNode:function (e,data) {
                                    let node = data.node;
                                    let node_data = node.data;
                                    let transaction_type = node_data.transaction_type;
                                    if (transaction_type === "debit"){
                                        node.addClass("debit");
                                    }
                                    else if (transaction_type === "credit"){
                                        node.addClass("credit");
                                    }
                                    Models.map_error_finder(node);

                                },
                                // select:function (event,data) {
                                //     let node = data.node;
                                //     if (!node.isSelected()){
                                //         node.setSelected();
                                //     }
                                //
                                // }
                            });
                        });

                    },option);
                    let account_tree = null;
                    $scope.load_account_source = function(document_source_id = 0,reload = 0){
                        let option = {
                            delete:false,
                            edit:false,
                            source_type: "account",
                            accounts_category: accounts_map_info.accounts_category,
                            advance_type:false
                        };

                        Models.map_source_tree_init($http,$rootScope,function (data) {
                            if (!reload){
                                Models.tree_script_loader(function () {
                                    account_tree = altair_tree.tree_a(".account-source-tree",{
                                        source:data,
                                        selectMode:1,
                                        checkbox:false,
                                        dnd: drag_options,
                                        select:function (event,data) {
                                            let node = data.node;
                                            if (node.selected){
                                                node.setActive();
                                            }
                                        },
                                        init:function (event,tree_data) {
                                            $(document).on("click",".remove",function (event) {
                                                event.stopImmediatePropagation();
                                                let node = $.ui.fancytree.getNode(event);
                                                let node_id = node.key;
                                                if (node_id !== undefined){
                                                    let parent_id = node.parent.key;
                                                    if (parent_id === undefined){
                                                        Models.notify("Node parent undefined");
                                                    }
                                                    Models.confirm(function () {
                                                        Models.map_remover(node,tree_data.tree);
                                                        let document_tree = $(".document-source-tree").fancytree("getTree");
                                                        let delete_node_data = node.data;
                                                        let delete_node_parent_id = delete_node_data.parent_id;
                                                        let parent_node = document_tree.getNodeByKey(delete_node_parent_id);
                                                        // return this node before position
                                                        if (parent_node){
                                                            // node.data['key'] = node.data.id;
                                                            // node.data['title'] = node.data.name;
                                                            // parent_node.addChildren(node.data);
                                                            // parent_node.setExpanded();
                                                            // parent_node.setFocus();
                                                            Models.request_sender($http,"other","map_remover",function (data) {
                                                                if (data.status){
                                                                    Models.map_error_finder(parent_node);
                                                                }

                                                            },["'"+node_id+"'","'"+parent_id+"'","'"+accounts_map_id+"'"]);
                                                        }

                                                    });
                                                }


                                            });

                                        },
                                        renderNode:function (e,data) {
                                            let node = data.node;
                                            let node_data = node.data;
                                            let transaction_type = node_data.transaction_type;
                                            if (transaction_type === "debit"){
                                                node.addClass("debit");
                                            }
                                            else if (transaction_type === "credit"){
                                                node.addClass("credit");
                                            }

                                        }
                                    });
                                })

                            }
                            else{
                                account_tree.reload().done(function () {
                                    if (document_source_id) {
                                        let tree = account_tree;
                                        // set before adjustable map
                                        if (document_source_id){
                                            Models.request_sender($http,"get","before_map",function (data) {
                                                // console.log(data);
                                                if (data.find_data !== undefined){
                                                    let child_data = data.find_child;
                                                    let delete_icon = ' <i class="material-icons remove" data-uk-tooltip="" title="Remove">delete_forever</i> ';

                                                    let find_data = data.find_data;
                                                    let i = 0;
                                                    let total_data = find_data.length;
                                                    if (find_data.length){
                                                        // get debit and credit source info
                                                        let credit_source = Models.custom_filter(child_data,"transaction_type","credit");
                                                        let debit_source = Models.custom_filter(child_data,"transaction_type","debit");
                                                        let credit_id = 0;
                                                        let debit_id = 0;
                                                        if (credit_source !== undefined){
                                                            credit_id = credit_source.id;
                                                        }
                                                        if (debit_source !== undefined){
                                                            debit_id = debit_source.id;
                                                        }
                                                        // get debit and credit id document source id
                                                        let debit_account_source = Models.custom_filter(find_data,"document_source",debit_id,true);
                                                        let credit_account_source = Models.custom_filter(find_data,"document_source",credit_id,true);
                                                        let debit_sl = 0;
                                                        let credit_sl = 0;
                                                        // total amount by debit and credit
                                                        let total_debit_account_source = 0;
                                                        let total_credit_account_source = 0;
                                                        if (debit_account_source !== undefined){
                                                            total_debit_account_source = debit_account_source.length;
                                                            total_credit_account_source = credit_account_source.length;
                                                        }
                                                        // console.log(child_data);
                                                        // console.log(find_data);

                                                        // let get_document =
                                                        let transaction_methods = Models.transaction_methods();
                                                        for (let x of find_data){
                                                            let document_source_id = x.document_source;
                                                            let account_source_id = x.account_source;
                                                            let transaction_method = 0;
                                                            if (x.transaction_method){
                                                                transaction_method = transaction_methods[x.transaction_method];
                                                            }

                                                            // this loop last value , then delete button will be active
                                                            let icon = "";
                                                            //debit account source
                                                            if (document_source_id === debit_id){
                                                                if (total_debit_account_source){
                                                                    if (debit_sl !== total_debit_account_source-1){
                                                                        icon = delete_icon;
                                                                    }
                                                                    else{
                                                                        icon = delete_icon;
                                                                    }
                                                                }
                                                                debit_sl++;
                                                            }
                                                            else if(document_source_id === credit_id){
                                                                if (total_credit_account_source){
                                                                    if (credit_sl !== total_credit_account_source-1){
                                                                        icon = delete_icon;
                                                                    }
                                                                    else{
                                                                        icon = delete_icon;
                                                                    }
                                                                }
                                                                credit_sl++;
                                                            }

                                                            /// add transaction method
                                                            let transaction_method_template = $(".transaction-method-template").html();
                                                            if (transaction_method_template !== undefined){
                                                                transaction_method_template = Models.compiler(transaction_method_template,{
                                                                    transaction_method:x.transaction_method
                                                                });
                                                                icon += transaction_method_template+" <span class='transaction-method-symbol'>"+transaction_method+"</span>";
                                                            }
                                                            else{
                                                                Models.notify("Transaction method template not found");
                                                            }

                                                            // get account source node
                                                            let account_source_node = tree.getNodeByKey(account_source_id);

                                                            if (account_source_node){
                                                                let childrens = [];
                                                                if (account_source_node.children){
                                                                    for(let child of account_source_node.children){
                                                                        childrens.push(child.data);
                                                                    }
                                                                }
                                                                let child_available = Models.filter_in_array(childrens,{source_type:"account"});
                                                                let advance_option = false;
                                                                if (child_available && child_available.advance_type){
                                                                    advance_option = true;
                                                                }

                                                                if (!child_available || advance_option){
                                                                    let document_node_info = Models.custom_filter(child_data,"id",document_source_id);
                                                                    if (document_node_info !== undefined){
                                                                        document_node_info.title = document_node_info.name+" "+icon;
                                                                        document_node_info.key = document_node_info.id;
                                                                        account_source_node.addChildren(document_node_info);
                                                                        account_source_node.setExpanded();
                                                                        account_source_node.setFocus();

                                                                    }
                                                                }
                                                                Models.transaction_method_adjustment($http,accounts_map_id);


                                                            }

                                                        }
                                                    }

                                                }
                                            },[document_source_id,"'"+accounts_map_id+"'"]);
                                        }
                                    }

                                });
                            }

                        },option)
                    };
                    $scope.load_account_source();

                });
            }
        },["'"+accounts_map_id+"'"]);

    });
    $("#page_content").on("show.uk.dropdown",".transaction-method-dropdown",function (e,t) {
        let target = e.target;
        let title_element = $(target).closest(".fancytree-title");
        let document_li = title_element.closest(".fancytree-node").closest("li");
        let account_li = document_li.closest("ul").closest("li");
        let document_node = $.ui.fancytree.getNode(document_li);
        let account_node = $.ui.fancytree.getNode(account_li);
        let dropdown_title = "";
        if (document_node){
            dropdown_title += document_node.data.name;
        }
        if (account_node){
            dropdown_title += " & "+account_node.data.name + " join";
        }
        let dropdown_title_elem = $(target).find(".uk-dropdown p");
        if (!dropdown_title_elem.length){
            $(target).find(".uk-dropdown").prepend("<p>"+dropdown_title+"</p>");
        }

        title_element.addClass('high-z-index');
    });
    $("#page_content").on("hide.uk.dropdown",".transaction-method-dropdown",function (e,t) {
        let target = e.target;
        let title_element = $(target).closest(".fancytree-title").removeClass('high-z-index');
    });

}]);

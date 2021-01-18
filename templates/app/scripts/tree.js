/// tree
app.register.controller("tree",['$scope','$http','$routeParams','$rootScope','$location','$timeout',function ($scope,$http,$routeParams,$rootScope,$location,$timeout) {
    Models.get_basic_info($http,$rootScope,function () {
        $scope.tree_init = function(){
            $timeout(function(){
                Models.tree(".network",{
                    'class_name': 'network',
                    'exchange_option': $scope.exchange,
                    'drag_disabled': true,
                    init:function (tree) {
                        let this_tree = this;
                        $(".add_action").click(function (e) {
                            e.stopPropagation();
                            let parent_li = $(this).closest("li");
                            let template = $(".add-child-template").html();
                            let user_elem = parent_li.children(".tree-user");
                            user_elem.addClass("zindex");
                            user_elem.append(template);
                            let selectize = user_elem.children("form").find("select");
                            let user_info = parent_li.data();
                            let user_designation = user_info.designation;
                            let tree_id = user_info.tree_id;
                            let estimate_worker = Models.estimate_worker_type(user_designation,$rootScope);

                            Models.custom_selectize(selectize,{
                                onInitialize:function () {
                                    let that = this;
                                    let option = {
                                        exclude:tree_id
                                    };
                                    if (estimate_worker){
                                        Models.get_workers($http,estimate_worker,function (data) {
                                            // console.log(data);
                                            for (let user of data){
                                                let user_object = {
                                                    label:user.name,
                                                    value:user.user_id
                                                };
                                                that.addOption(user_object);
                                            }
                                        },option);
                                    }

                                }
                            });
                            // console.log(template)
                        });

                    }
                });


            });
        };
        let user_id = $routeParams.user_id;
        Models.user_tree(user_id,$http,function (data) {
            $scope.tree = data;
            $scope.tree_init();
            // console.log(data);
        });

        $("body").on("click",".tree-user form .close-button",function (e) {
            e.stopPropagation();
            let parent_form = $(this).closest("form");
            let user_div = $(this).closest(".tree-user");
            user_div.removeClass("zindex");
            parent_form.remove();
        });

        $("body").on("submit",".tree-user form",function (e) {
            e.stopPropagation();
            let form = $(this);
            let user_div = $(this).closest(".tree-user");
            let parent_li = $(this).closest("li");
            let user_data = parent_li.data();
            let tree_id = user_data.tree_id;
            let parent_id = user_data.user_id;
            let stalk = user_data.stalk;
            //// save this user as child
            let other = {
                form_name:form,
                data:{
                    "tree_id":tree_id,
                    "parent_id":parent_id
                }
            };
            Models.request_sender($http,"post","add_tree",function (data) {
                if (data.status){
                    let parent_index = Models.index_number($scope.tree,"user_id",parent_id);
                    if (parent_index !== -1){
                        $scope.tree[parent_index].tree_id= data.tree_id;
                        if (stalk === undefined){
                            $scope.tree[parent_index].stalk = [data.child];
                        }
                        else{
                            $scope.tree[parent_index].stalk.push(data.child);
                        }
                        $scope.tree_init();
                    }
                }
                // console.log(data);
            },[],other);
            user_div.removeClass("zindex");
            form.remove();
        });

    })

}]);

// showroom edit
app.register.controller("edit_show_room",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Edit showroom";
    let latitude = 0;
    let longitude = 0;
    Models.get_basic_info($http,$rootScope,function () {
        let page_name = Models.page_name($location);
        if (page_name === "edit-my-company"){
            $scope.page_title = "Edit my company";
        }

        let branch_id = $routeParams.show_room_id;
        let member_id = "";

        // Get profile information
        Models.request_sender($http,"get","show_room_info",function (data) {
            // console.log(data);
            $scope.branch = data;
            $scope.name = data.name;
            $scope.member_id = data.member_id;
            member_id = data.member_id;
            $timeout(function () {
                Models.init_requirement();
                Models.dropify({
                    messages: {
                        'default': 'Upload banner (1650 x 290)',
                    }
                });
                Models.dropify({
                    messages: {
                        'default': 'Upload',
                        'replace': '',
                        'remove':  'x',
                        'error':   'Ooops'
                    }
                },".profile-dropify");
                let tag_options = {
                    class_name: ".country-tag-chooser",
                    type: "country",
                    default_value: $scope.branch.country
                };
                Models.tag_chooser($http,$scope,function () {

                },tag_options);

                Models.custom_selectize(".sales-person-selectize",{
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                    onInitialize:function () {
                        let that = this;
                        Models.request_sender($http,"get","estimate_show_room_admins",function (data) {
                            // console.log(data);
                            if (data.find_data !== undefined){
                                let items = data.find_data;

                                for (let item_info of items){
                                    item_info.label = item_info.name;
                                    item_info.value = item_info.user_id;
                                    that.addOption(item_info);
                                }

                            }

                        },["''"]);

                        for(let user of $scope.branch.sales_persons){
                            user.label = user.name;
                            user.value = user.user_id;
                            that.addOption(user);
                            that.addItem(user.user_id);
                        }
                    },
                    onType:function (value) {
                        let that = this;
                        if (!that.currentResults.total){
                            Models.request_sender($http,"get","estimate_show_room_admins",function (data) {
                                // console.log(data);
                                if (data.find_data !== undefined){
                                    let items = data.find_data;

                                    for (let item_info of items){
                                        item_info.label = item_info.name;
                                        item_info.value = item_info.item_id;
                                        that.addOption(item_info);
                                    }
                                    that.refreshOptions();


                                }

                            },["'"+value+"'"]);
                        }

                    },
                    render: {
                        option: function(data, escape) {
                            return  '<div class="option">' +
                                '' + escape(data.name) +
                                '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                '</div>';
                        },
                        item: function(data, escape) {
                            return '<div class="item">' +
                                '' + escape(data.name) +
                                '<span class="uk-display-block admin-designation uk-text-italic">(' + escape(data.designation) + ')</span>' +
                                '</div>';
                        }
                    },
                    onChange:function () {
                        Models.selectize_height_reinitialized(this);
                    }
                })

            });

        },["'"+branch_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-branch",
                data: {
                    show_room_id:branch_id,
                    member_id:$scope.member_id,
                    before_banner:$scope.branch.banner,
                    before_logo:$scope.branch.logo,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_show_room",function (data) {
                if (data.status){
                    if (page_name === "edit-my-company"){
                        let url = "/my-company/"+data.member_id;
                        Models.add_action(data,$location,url);
                    }
                    else{
                        let url = "/show-room/"+data.member_id;
                        Models.add_action(data,$location,url);
                    }
                }
            },[],others);
        };
    });
}]);

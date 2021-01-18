// Add show room
app.register.controller("add_show_room",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Add new showroom";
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
            type: "country"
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
    $scope.submit = function () {
        let other_data = {
            form_name:".add-branch",
        };
        Models.request_sender($http,'post',"add_show_room",function (data) {
            if (data.status){
                let url = "/show-room/"+data.member_id;
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };


}]);

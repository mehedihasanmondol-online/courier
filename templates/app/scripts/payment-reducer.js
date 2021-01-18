// payment reducer
app.register.controller("payment_reducer",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let ck_instance_1 = null;
        let ck_instance_2 = null;
        Models.request_sender($http,"get","software_info",function (data) {
            $scope.software = data;
            $timeout(function () {
                let main_domain = Models.main_domain($rootScope);
                let site_protocol = Models.site_protocol($rootScope);
                let share_link = site_protocol + "://" + main_domain + "/registration/"+basic_info.referral_token;
                $scope.share_link = share_link;
                let editor = Models.ck_editor_init();
                editor.init({
                    referral_option: true,
                    referral_link: share_link,
                    onInit:function (instance) {
                        ck_instance_1 = instance;
                    },
                    anchor:false
                });

                editor.init({
                    referral_option: true,
                    referral_link: share_link,
                    element:"mail_ckeditor",
                    onInit:function (instance) {
                        ck_instance_2 = instance;
                    },
                });

                Models.dropify({
                    messages: {
                        'default': 'Upload share image',

                    }
                });
                Models.tags_maker(".email-field",{
                    plugins: {
                        'remove_button': {
                            label: ''
                        }
                    },
                    placeholder:"Enter email"
                });
                Models.init_requirement();

            });

        });

        $scope.submit = function () {
            let other_data = {
                form_name:".save-facebook",
                data:{
                    before_file: $scope.software.share_image,
                    description:ck_instance_1.getData()
                },
            };

            Models.request_sender($http,'update',"share_info_update",function (data) {
                if (data.status){
                    Models.notify("Updated");
                }
                else{
                    Models.notify("Update failed");
                }

            },[],other_data)
        };
        $scope.mail_submit = function () {
            let other_data = {
                form_name:".send-mail",
                data:{
                    referral_link:$scope.share_link,
                    before_file:$scope.software.share_image,
                    description:ck_instance_2.getData()
                }
            };
            Models.request_sender($http,'post',"referral_email",function (data) {
                if (data.status){
                    Models.notify("Done");
                }

            },[],other_data)
        };

        $("#page_content").on("click",".share-link",function (e) {
            e.preventDefault();
            let this_link = $(this).attr("href");
            window.open(this_link,"","width=800,height=300");
        });

    });


}]);

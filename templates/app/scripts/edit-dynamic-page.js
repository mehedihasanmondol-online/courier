// edit dynamic page
app.register.controller("edit_dynamic_page",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.id;

    Models.get_basic_info($http,$rootScope,function (basic_info) {
        let main_domain = Models.main_domain($rootScope);
        let site_protocol = Models.site_protocol($rootScope);
        let page_link = site_protocol + "://" + main_domain+"/about/page/";
        $scope.page_link = page_link;
        let ck_instance_1 = null;
        Models.request_sender($http,"get","dynamic_page_info",function (page_info) {
            if (page_info.id !== undefined){
                $scope.page_info = page_info;
                $timeout(function () {
                    let editor = Models.ck_editor_init("big");
                    editor.init({
                        element:"content_maker",
                        onInit:function (instance) {
                            ck_instance_1 = instance;
                        },
                    });
                    altair_md.card_fullscreen();

                    Models.init_requirement();

                });
            }
            else{
                Models.notify("Page info not found");
            }

        },["'"+id+"'"]);

        $("#page_content").on("change keyup blur input","[name='name']",function () {
            let this_value = $(this).val();
            this_value = this_value.toLowerCase();
            this_value = this_value.replace(/[^\w\s-]+/gi, '');
            this_value = this_value.replace(/[\s]+/gi,"-");
            let label_field = $("[name='label']");
            label_field.val(this_value);
            altair_md.update_input(label_field);
        });

        $scope.submit = function () {
            let other_data = {
                form_name:".dynamic-page-form",
                data:{
                    "id": id,
                    "edit": true
                }
            };
            other_data.data.content = ck_instance_1.getData();
            Models.request_sender($http,'update',"edit_dynamic_page",function (data) {
                if (data.status){
                    // $location.path("/edit-dynamic-page/"+data.id);
                    Models.add_action(data,$location);
                }

            },[],other_data)
        };
    });


}]);

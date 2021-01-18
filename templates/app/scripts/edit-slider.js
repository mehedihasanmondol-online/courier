// edit slider
app.register.controller("edit_slider",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let slider_id = $routeParams.id;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","slider_info",function (data) {
            $scope.item = data;
            $timeout(function () {
                let upload_image_size = Models.get_upload_image_size("long");


                $(".dropify")
                    .attr("data-min-width",upload_image_size.width)
                    .attr("data-max-width",upload_image_size.width)
                    .attr("data-min-height",upload_image_size.height)
                    .attr("data-max-height",upload_image_size.height);
                $(".image-messages .width").text(upload_image_size.width);
                $(".image-messages .height").text(upload_image_size.height);

                Models.dropify();
                Models.init_requirement();
                Models.custom_selectize(".location-selectize",{
                    options:[
                        {
                            label:"Main",
                            value:"main"
                        }
                    ],
                    onInitialize:function () {
                        let instance = this;
                        instance.setValue($scope.item.location);

                    }
                });

                let fields_on_load = false;
                if (data.images.length){
                    fields_on_load = true;
                }
                let instance = altair_forms.dynamic_fields(null,true,fields_on_load,function () {
                    $(".dropify")
                        .attr("data-min-width",upload_image_size.width)
                        .attr("data-max-width",upload_image_size.width)
                        .attr("data-min-height",upload_image_size.height)
                        .attr("data-max-height",upload_image_size.height);
                    $(".image-messages .width").text(upload_image_size.width);
                    $(".image-messages .height").text(upload_image_size.height);
                    Models.dropify();
                    Models.init_requirement();
                },function (element,delete_callback) {
                    let id = $(element).closest(".form_section").attr("data-id");
                    if (id !== undefined){
                        $scope.deleter(id,function () {
                            delete_callback();
                        })

                    }
                    else{
                        delete_callback();
                    }
                },true);

                if (data.images.length){
                    $("#dynamic_area").attr('dynamic-fields-counter',data.images.length-1)
                }

            });
            // console.log(data);
        },["'"+slider_id+"'"]);


        $scope.deleter = function(slider_id = null,call_back = function () {}){
            let id = $(this).closest(".form_section").attr("data-id");
            if (slider_id){
                id = slider_id;
            }
            Models.confirm(function () {
                Models.request_sender($http,"other","slider_image_deleter",function (data) {
                    if (data.status){
                        call_back();
                    }
                },["'"+id+"'"]);
            },"It will be permanently delete");
        };

        $scope.submit = function () {
            let others = {
                form_name:".edit-slider",
                data: {
                    slider_id:slider_id,
                    edit:1,
                }
            };

            Models.request_sender($http,"update","edit_slider",function (data) {
                if (data.status){
                    let url = "/slider/"+data.slider_id;
                    Models.add_action(data,$location,url);
                }
                // console.log(data);
            },[],others);
        };
    })
}]);

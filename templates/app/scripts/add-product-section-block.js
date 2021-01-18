// add product section block
app.register.controller("add_product_section_block",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let id = $routeParams.section_id;
    $scope.page_title = "Add section block ";
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","product_section_info",function (data) {
            $scope.item = data;
            $scope.page_title += " of ("+$scope.item.name+")";
            $timeout(function () {
                let upload_image_size = Models.image_size_by_block($scope.item.block_per_line);

                $(".dropify")
                    .attr("data-min-width",upload_image_size.width)
                    .attr("data-max-width",upload_image_size.width)
                    .attr("data-min-height",upload_image_size.height)
                    .attr("data-max-height",upload_image_size.height);
                $(".image-messages .width").text(upload_image_size.width);
                $(".image-messages .height").text(upload_image_size.height);

                Models.dropify();
                Models.init_requirement();
                Models.custom_selectize(".layout-type-selectize",{
                    options:[
                        {
                            label:"Image",
                            value:"image",
                        },
                        {
                            label:"Doctor",
                            value:"item",
                        },
                    ],
                    onInitialize:function(){
                        this.setValue('image');

                    },
                    onChange:function (value) {
                        if (value !== ""){
                            if (value === "item"){
                                $(".item-section,.description").removeClass("uk-hidden");
                                $(".image-section,.flash-sale-section").addClass("uk-hidden");
                                $("[name='link']").val("");
                                Models.init_requirement();
                            }
                            else if (value === "image"){
                                $(".item-section,.flash-sale-section").addClass("uk-hidden");
                                $(".image-section,.description").removeClass("uk-hidden");
                                $("[name='link']").val("");
                                Models.init_requirement();
                            }
                            else if (value === "flash_sale"){
                                $(".item-section,.description").addClass("uk-hidden");
                                $(".image-section,.flash-sale-section").removeClass("uk-hidden");
                                altair_uikit.reinitialize_grid_margin();
                            }


                        }
                    }
                });
                $("#page_content").on("keyup change","[name='start_date'],[name='start_time'],[name='end_date'],[name='end_time']",function () {
                    let flash_page_url = "flash-sale";
                    let start_date = $("[name='start_date']").val();
                    let start_time = $("[name='start_time']").val();
                    let end_date = $("[name='end_date']").val();
                    let end_time = $("[name='end_time']").val();
                    let full_url = flash_page_url+"/"+start_date+" "+start_time+":00/"+end_date+" "+end_time+":00";
                    $("[name='link']").val(full_url);
                    Models.init_requirement();
                });

                Models.controller_finder($http,$rootScope,{
                    key_name:"doctors",
                    controller_type:"seller"
                });

            });

            // console.log(data);
        },["'"+id+"'",1]);
    });

    $scope.submit = function () {
        let other_data = {
            form_name:".add-product-section-block",
            data:{
                section_id:id
            }
        };
        Models.request_sender($http,'post',"add_product_section_block",function (data) {
            // console.log(data);
            if (data.status){
                let url = "/product-section-block/"+data.block_id;
                Models.add_action(data,$location,url);
            }

        },[],other_data)
    };

}]);

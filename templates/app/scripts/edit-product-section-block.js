// edit product section block
app.register.controller("edit_product_section_block",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    let block_id = $routeParams.id;
    $scope.page_title = "Edit section block ";
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"get","product_section_block_info",function (data) {
            $scope.item = data;
            $scope.page_title += " of ("+$scope.item.name+")";
            $timeout(function () {
                let start_date_time = moment(data.start_time);
                let end_date_time = moment(data.end_time);
                $("[name='start_date']").val(start_date_time.format("YYYY-MM-DD"));
                $("[name='start_time']").val(start_date_time.format("HH:mm"));
                $("[name='end_date']").val(end_date_time.format("YYYY-MM-DD"));
                $("[name='end_time']").val(end_date_time.format("HH:mm"));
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
                        this.setValue($scope.item.block_type);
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
        },["'"+block_id+"'"]);

        $scope.submit = function () {
            let others = {
                form_name:".edit-product-section-block",
                data: {
                    block_id:block_id,
                    edit:1,
                    before_image:$scope.item.image,
                    section_id:$scope.item.section_id,
                }
            };

            Models.request_sender($http,"update","edit_product_section_block",function (data) {
                if (data.status){
                    let url = "/product-section-block/"+data.block_id;
                    Models.add_action(data,$location,url);
                }
                // console.log(data);
            },[],others);
        };
    })
}]);

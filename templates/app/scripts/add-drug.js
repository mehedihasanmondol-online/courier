// add item
app.register.controller("add_item",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    $scope.rootScope = $rootScope;
    let ck_instance_1 = null;
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {

            Models.init_requirement();
            let upload_image_size = Models.get_upload_image_size("square");
            Models.image_size_adjustment();
            $(".dropify")
                .attr("data-min-width",upload_image_size.width)
                .attr("data-max-width",upload_image_size.width)
                .attr("data-min-height",upload_image_size.height)
                .attr("data-max-height",upload_image_size.height);
            $(".image-messages .width").text(upload_image_size.width);
            $(".image-messages .height").text(upload_image_size.height);

            Models.dropify();

            Models.multiple_image_uploader().init({
                minHeight:upload_image_size.height,
                maxHeight:upload_image_size.height,
                minWidth:upload_image_size.width,
                maxWidth:upload_image_size.width,
            });

            setTimeout(function() {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            },290);

            let options = {
                type:"drug_type",
                class_name:".type-chooser",
                multiple:true
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);

            options = {
                type:"drug_strength",
                class_name:".strength-chooser",
                multiple:true
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);

            options = {
                type:"genetic_name",
                class_name:".genetic-name-chooser",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);
            options = {
                type:"drug_company",
                class_name:".company-chooser",
            };
            Models.tag_chooser($http,$scope,function (element) {

            },options);




        });
    });
    $scope.submit = function () {
        let other = {
            form_name:".add-drug"
        };

        $scope.rootScope = $rootScope;
        Models.request_sender($http,"post","add_drug",function (data) {
            if (data.status){
                let url = "/drugs";
                Models.add_action(data,$location,url);

            }
            // console.log(data);
        },[],other,$scope);
    };
}]);

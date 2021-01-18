// edit item
app.register.controller("edit_drug",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.vat_switch = 0;
    $scope.commission_switch = 0;
    $scope.labor_cost_switch = 0;
    $scope.rootScope = $rootScope;
    let ck_instance_1 = null;
    Models.get_basic_info($http,$rootScope,function () {
        let drug_id = $routeParams.drug_id;
        Models.request_sender($http,"get","drug_info",function (data) {
            $scope.item = data;
            $timeout(function () {

                Models.init_requirement();
                let upload_image_size = Models.get_upload_image_size("square");

                $(".dropify")
                    .attr("data-min-width",upload_image_size.width)
                    .attr("data-max-width",upload_image_size.width)
                    .attr("data-min-height",upload_image_size.height)
                    .attr("data-max-height",upload_image_size.height);
                $(".image-messages .width").text(upload_image_size.width);
                $(".image-messages .height").text(upload_image_size.height);

                Models.image_size_adjustment();
                Models.dropify();
                let type_ids = [];
                for(let item of $scope.item.drug_types){
                    type_ids.push(item.drug_type);
                }
                let options = {
                    type:"drug_type",
                    class_name:".type-chooser",
                    default_value:type_ids,
                    multiple:true
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);
                let strength_ids = [];
                for(let item of $scope.item.strengths){
                    strength_ids.push(item.strength);
                }
                options = {
                    type:"drug_strength",
                    class_name:".strength-chooser",
                    multiple:true,
                    default_value:strength_ids
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);


                options = {
                    type:"genetic_name",
                    class_name:".genetic-name-chooser",
                    default_value:$scope.item.genetic_name
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);
                options = {
                    type:"drug_company",
                    class_name:".company-chooser",
                    default_value:$scope.item.company_name
                };
                Models.tag_chooser($http,$scope,function (element) {

                },options);


            });

        },["'"+drug_id+"'",false,true]);


    });
    $scope.submit = function () {
        let other = {
            form_name:".edit-drug",
        };

        other.data = {
            drug_id:$scope.item.drug_id,
            before_image:$scope.item.image,
            edit:true,
        };

        $scope.rootScope = $rootScope;
        Models.request_sender($http,"update","edit_drug",function (data) {
            if (data.status){
                let url = "/drugs";
                Models.add_action(data,$location,url);
            }
            // console.log(data);
        },[],other,$scope);
    };
}]);


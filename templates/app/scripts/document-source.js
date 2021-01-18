// document source manager
app.register.controller("document_source",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            Models.init_requirement();
            let option = {
                source_type:"document",
                tree_element:".document-source-tree",
                section_element:".document-source-add-section",
                advance_type:true
            };
            if (!Models.is_main_domain($rootScope)){
                option.delete = false;
            }
            Models.map_source_manager($http,$rootScope,$scope,$timeout,option);
        });
    });
}]);

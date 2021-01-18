// site switch
app.register.controller("switch_site",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.loading = true;
    let token = $routeParams.token;
    Models.get_basic_info($http,$rootScope,function () {
        Models.request_sender($http,"other","site_authorization",function (data) {
            if (data.status == 1){
                $scope.redirect = function () {
                    $location.path("/");
                };
                let logged_user = Models.logged_user_id($rootScope);
                if (logged_user){
                    $scope.redirect();
                }
                else{
                    $rootScope.basic_info = undefined;
                    Models.get_basic_info($http,$rootScope,function () {
                        $rootScope.main_menus = undefined;
                        $timeout(function () {
                            $scope.main_menu_switch = 0;
                            service.main_menu_reload();
                            $rootScope.logged_user_type = Models.logged_user_type($rootScope);
                            let branch_selectize = $(".branch-selectize").get(0).selectize;
                            let available_branches = $rootScope.basic_info.branches;
                            branch_selectize.clear("silent");
                            branch_selectize.clearOptions();

                            for (let branch of available_branches){
                                branch.label = branch.name;
                                branch.value = branch.branch_id;
                                branch_selectize.addOption(branch);
                            }
                            let last_active_branch = $rootScope.basic_info.last_activate_branch;
                            branch_selectize.setValue(last_active_branch);
                            $(".sidebar_actions").removeClass("uk-hidden");
                            altair_main_sidebar.init();
                            $scope.redirect();
                        });

                    })
                }


            }
            else if (data.status == 2) {
                $scope.message = "Invalid/expire token";
            }
            $scope.loading = false;

        },["'"+token+"'"]);
    });

}]);

app.register.controller("test",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    Models.init_requirement();
    let elem = $('#price_required').data("ObjSwitchery");
    $('#price_required').change(function () {
        // console.los("dfd");
    })
    // console.log(elem);
}]);
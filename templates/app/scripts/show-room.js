// showroom
app.register.controller("show_room",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.page_title = "Showroom info";
    $scope.edit_page_name = "edit-show-room";
    Models.get_basic_info($http,$rootScope,function () {
        let page_name = Models.page_name($location);
        if (page_name === "my-company"){
            $scope.page_title = "Company info";
            $scope.edit_page_name = "edit-my-company";
        }

        let member_id = $routeParams.member_id;
        Models.request_sender($http,"get","show_room_info",function (data) {
            $scope.branch = data;
            $scope.sales_persons = "";
            let sales_persons = [];
            for(let item of data.sales_persons){
                sales_persons.push(item.name);
            }
            $scope.sales_persons = sales_persons.join(", ");
            // console.log(data);
        },["'"+member_id+"'",1]);
    })
}]);

// add item
app.register.controller("invoice_status_change",['$scope','$http','$rootScope','service','$location','$route','$timeout',function ($scope,$http,$rootScope,service,$location,$route,$timeout) {
    $scope.rootScope = $rootScope;
    $scope.data_table_load = false;
    $scope.keyword = "";
    $scope.button_name = "Search";
    $scope.message = "";
    $scope.camera_message = "Camera loading..";
    $scope.status = '';
    $scope.document_row_id = 0;
    $scope.cameras = [];
    $scope.active_camera = "";
    $scope.alternate_buttons = [];
    let current_scanner = null;
    Models.get_basic_info($http,$rootScope,function () {
        $timeout(function () {
            $scope.data_table_load = true;
            Models.init_requirement();

        });
        let invoice_status_list = Models.invoice_status_list($rootScope);
        
        $scope.search = function(e=null){
            let process = false;
            if (e){
                let keyCode = e.keyCode || e.which;
                if(keyCode !== 13){
                    process = true;
                }
            }
            else{
                process = true;
            }

            if (process){
                $scope.message = "Searching...";

                Models.request_sender($http,"get","invoice_last_status",function (data) {
                    $scope.message = "";
                    if (data.invoice_status !== undefined){
                        $scope.document_row_id = data.document_row_id;
                        $scope.message = "Invoice available";
                        let filter_status = Models.filter_in_array(invoice_status_list,{label:data.invoice_status});
                        if (filter_status){
                            let next_status = filter_status.next[0];
                            if (filter_status.next.length > 1){
                                $scope.alternate_buttons = [];
                                let i = 0;
                                console.log('fired')
                                for (let name of filter_status.next){
                                    if (i){
                                        $scope.alternate_buttons.push({
                                            value:name,
                                            name:Models.readable_text(name)
                                        });
                                    }
                                    i++;
                                }
                            }
                            $scope.button_name = Models.readable_text(next_status);
                            $scope.status = next_status;
                            $("[name='name']").focus();
                        }
                        else{
                            $scope.button_name = "Search";
                            $scope.message = "All status assigned";
                            $scope.document_row_id = 0;
                            $scope.status = "";
                        }
                    }
                    else{
                        $scope.message = "Not available";
                        $scope.document_row_id = 0;
                        $scope.status = "";
                    }
                    // console.log(data);
                },["'"+$scope.keyword+"'"]);
            }

        };

        $scope.camera_switch = function(camera_id){
            if (current_scanner){
                current_scanner.stop();
                if ($scope.cameras[camera_id] !== undefined){
                    current_scanner.start($scope.cameras[camera_id]);
                    $scope.active_camera = camera_id;
                    $scope.camera_list_setup();
                }

            }
        };
        $scope.camera_list_setup = function(){
            $(".camera-list a").removeClass("active");
            $(".camera-list a").eq($scope.active_camera).addClass("active");
        };

        Models.script_load("static/app/assets/js/plugins/instascan-master/dist/instascan.min.js",function () {
            $scope.$apply(function () {
                $scope.camera_message = "Scanner loading..";
            });

            let scanner = new Instascan.Scanner({ video: document.getElementById('preview'),refractoryPeriod: 500, });
            current_scanner = scanner;
            Models.scanners.push(scanner);
            scanner.addListener('scan', function (content) {
                $scope.$apply(function () {
                    $scope.keyword = content;
                    $scope.search();
                    Models.init_requirement();
                })
            });
            Instascan.Camera.getCameras().then(function (cameras) {
                let selected_camera = 0;
                $scope.$apply(function () {
                    $scope.cameras = cameras;
                });
                if (cameras.length > 0) {
                    scanner.start(cameras[selected_camera]);
                    $scope.$apply(function () {
                        $scope.camera_message = "";
                        $scope.active_camera = selected_camera;
                        $scope.camera_list_setup();
                    })
                } else {
                    $scope.$apply(function () {
                        $scope.camera_message = 'No cameras found.';
                    });
                    console.error('No cameras found.');
                }
            }).catch(function (e) {
                console.error(e);
            });

        });


        $scope.alternate_action = function(status){
            $scope.status = status;
            $timeout(function () {
                $scope.submit();
            });


        };
        $scope.submit = function () {
            let other = {
                form_name:".invoice-status-change"
            };

            $scope.rootScope = $rootScope;
            Models.request_sender($http,"post","invoice_status_change",function (data) {
                if (data.assign){
                    if ($( '#dt_tableHeeshab' ).length){
                        let table = $( '#dt_tableHeeshab' ).dataTable().api();
                        table.draw();
                    }

                    $scope.keyword = "";
                    $scope.message = "Assigned";
                    $timeout(function () {
                        $scope.message = "";
                    },1000);

                    $scope.document_row_id = 0;
                    $scope.status = "";
                    $scope.button_name = "Search";


                    Models.init_requirement();

                }
                $scope.alternate_buttons = [];
                // console.log(data);
            },[],other,$scope);
        };
    });

}]);

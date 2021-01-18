/// import customers
app.register.controller("import_customers",['$scope','$http','$rootScope','service','$timeout',function ($scope,$http,$rootScope,service,$timeout) {

    ///upload new collection
    let  token = Models.csrftoken;
    let params = {
        request_type: "post",
        request_name: "import_customers()",
    };
    Models.drug_drop_upload(params,function (response) {
        if (response.status){
            Models.notify("Import done");
        }
        else{
            Models.notify("Import failed");
        }
    },{allow : '*.(xlsx)',param:"file"});



}]);

//add business_category
app.register.controller("document_elements_in_accounts",['$scope','$http','$rootScope','service','$location','$route','$timeout','$routeParams',function ($scope,$http,$rootScope,service,$location,$route,$timeout,$routeParams) {
    $scope.business_type_id = $routeParams.business_type_id;
    Models.handlebars_resource(function () {
       $scope.$applyAsync(function () {
           Models.get_basic_info($http,$rootScope,function () {

               // get settings model
               Models.request_sender($http,"get","get_document_element_maps",function (maps) {
                   Models.request_sender($http,"get",'settings_business_category',function (business_type_response) {
                       Models.get_document_types($http,$rootScope,function (document_types) {
                           $scope.document_types = document_types;
                           $timeout(function () {
                               Models.request_sender($http,"get","accounts_types_data",function (accounts_response) {

                                   $scope.account_selectize_init = function(){
                                       Models.accounts_selectize({
                                           data:accounts_response.data,
                                           secondary_accounts:business_type_response.secondary_accounts,
                                       });
                                   };
                                   $scope.map_selectize_initiate = function(){
                                       $scope.account_selectize_init();

                                       Models.custom_selectize(".transaction-method-selectize",{
                                           options:Models.transaction_methods(),
                                           onInitialize:function () {
                                               this.removeOption('cash');
                                               this.setValue('accural');
                                               this.setValue($(this.$input).attr("data-default-value"));
                                           }
                                       });



                                       Models.custom_selectize(".transaction-type-selectize",{
                                           options:[
                                               {
                                                   label:"Credit",
                                                   value:"credit"
                                               },
                                               {
                                                   label:"Debit",
                                                   value:"debit"
                                               },

                                           ],
                                           onInitialize:function () {
                                               this.setValue($(this.$input).attr("data-default-value"));
                                           }
                                       });

                                   };
                                   $scope.change_title = {
                                       'accounts_head':'Get account groups',
                                       'secondary_account':'Get account heads',
                                   };
                                   $scope.selection_type_alternate = {
                                       'accounts_head':'secondary_account',
                                       'secondary_account':'accounts_head',
                                   };


                                   $timeout(function () {


                                       $(".element-item").each(function () {
                                           let element_id = $(this).attr('data-element-id');
                                           let wraper = $(this).find("[data-dynamic-fields]");
                                           let template = $("#field_template_"+element_id).html() || '';

                                           let i = 0;
                                           let map_items  =Models.filter_in_array(maps.data,{document_element_id:element_id},true);

                                           for (let item of map_items){
                                                let output = Models.compiler(template,{
                                                    element_id,
                                                    index:i,
                                                    delete_button:map_items.length - 1 !== i,
                                                    transaction_type:item.transaction_type,
                                                    transaction_method:item.transaction_method,
                                                    accounts_id:item.accounts_id,
                                                    account_selection_type:item.account_selection_type,
                                                });
                                                wraper.append(output);
                                                i++;
                                           }
                                           wraper.attr('dynamic-fields-counter',i);



                                           altair_forms.dynamic_fields_updated($(this),null,map_items.length,function (element) {
                                               let selection_type = $(element).closest('.element-item').attr('data-selection-type');
                                               let before_data_selection_type = $(element).find('select.account-head-selectize').attr('data-selection-type') || '';
                                               if (before_data_selection_type === ''){
                                                   $(element).find('select.account-head-selectize').attr('data-selection-type',selection_type);
                                                   $(element).find('.account-change-button').attr('title',$scope.change_title[selection_type]);
                                                   $(element).find('.account-selection-type').val(selection_type);

                                               }

                                               $scope.map_selectize_initiate();
                                           });

                                       });


                                   });

                                   $("#page_content").on("click",'.account-change-button',function (e) {
                                       e.preventDefault();
                                       e.stopImmediatePropagation();
                                       let form_section = $(this).closest('.form_section');
                                       let selectize_instance = Models.get_selectize_instance(form_section.find('select.account-head-selectize'));
                                       if (selectize_instance){
                                           let selection_type = $(selectize_instance.$input).attr('data-selection-type');
                                           $(selectize_instance.$input).attr('data-selection-type',$scope.selection_type_alternate[selection_type]);
                                           let change_element = $(form_section).find('.account-change-button');
                                           change_element.attr('title',$scope.change_title[selection_type]);
                                           UIkit.tooltip(change_element).show();
                                           UIkit.tooltip(change_element).hide();
                                           selectize_instance.destroy();
                                           $scope.account_selectize_init();
                                           $(form_section).find('.account-selection-type').val($scope.selection_type_alternate[selection_type]);
                                       }
                                   });



                               },[$scope.business_type_id]);

                           });

                       },$scope.business_type_id,true);
                   },[$scope.business_type_id]);



               },[$scope.business_type_id]);
               $timeout(function () {
                   Models.init_requirement();
               });

               $scope.submit = function () {
                   let other_data = {
                       form_name:".document-element-form"
                   };

                   Models.request_sender($http,'update',"save_document_element_in_accounts",function (data) {
                       // console.log(data);
                       if (data.status){
                           let url = "/chart-of-accounts/"+$scope.business_type_id;
                           Models.add_action(data,$location,url);
                       }

                   },[$scope.business_type_id],other_data);
               };
           });
       });
    });


}]);

Models.item_unit_manager = function ($http,$scope, options={}) {
    let $rootScope = $scope.rootScope;
    let default_options = {
        element: "[item-unit-manager]",
        item_id: null,
        container:function(){
            let manager_element = $(this.element);
            return manager_element.closest("div").next();
        },
        containerVisibility:function(){
            let result = true;
            let container = this.container();
            if (container.hasClass("uk-hidden")){
                result = false;
            }
            return result;
        },
        containerOff:function(){
            this.container().addClass("uk-hidden");
        },
        containerOn:function(){
            this.container().removeClass("uk-hidden");
        },
        actionsOff:function(){

        },
        previewUnitsOn:function(){
            this.container().find(".preview-unit-save-area").removeClass("uk-hidden");
        },
        previewUnitsOff:function(){
            this.container().find(".preview-unit-save-area").addClass("uk-hidden");
        },
        addNewOn:function(){
            this.container().find(".new-unit-form").removeClass("uk-hidden");
            this.editOff();
        },
        addNewOff:function(){
            this.container().find(".new-unit-form").addClass("uk-hidden");
        },
        editOn:function(unit_info){
            let form = this.container().find(".edit-unit-form");
            form.removeClass("uk-hidden");
            let name = unit_info.unit_name;
            let amount = unit_info.unit_amount;
            let unit_id = unit_info.id;
            form.find("[name='unit_amount']").val(amount);
            form.find("[name='unit_name']").val(name);
            form.find("[name='unit_id']").val(unit_id);
            Models.update_inputs();
            this.addNewOff();

        },
        editOff:function(){
            this.container().find(".edit-unit-form").addClass("uk-hidden");
        },

        init:function () {
            let that = this;
            if (this.item_id){
                let manager_element = $(this.element);
                if (manager_element.length){
                    let manager_container,units_selectize,preview_units_selectize = null;

                    manager_element.on("click",function () {
                        if (!manager_container){
                            let preview_unit_id = $scope.item.preview_unit_id;
                            let default_unit_id = $scope.item.default_unit_id;
                            let default_unit_name = $scope.item.default_unit_name;
                            let template = $(".unit-manager-template").html();
                            let compile = Models.compiler(template,{default_unit_name:default_unit_name});
                            manager_element.closest("div").after(compile);
                            manager_container = that.container();
                            that.containerOff();
                            Models.custom_selectize(".preview-units");
                            preview_units_selectize = $(".preview-units").get(0).selectize;
                            Models.custom_selectize(".units",{
                                onInitialize: function () {
                                    let instance = this;
                                    let i = 0;
                                    for (let unit of $scope.item.item_units){
                                        unit.label = unit.unit_name;
                                        unit.value = unit.id;

                                        preview_units_selectize.addOption(unit);

                                        if (unit.id !== default_unit_id){
                                            instance.addOption(unit);
                                            if (i === 0){
                                                instance.setValue(unit.id,"silent");
                                            }
                                            i++;
                                        }

                                    }
                                    preview_units_selectize.setValue(preview_unit_id,"silent");
                                },
                                onChange: function (value) {
                                    let options = Models.get_list_from_selectize(this);
                                    let unit_info = Models.filter_in_array(options,{value:value});
                                    if (unit_info) {
                                        that.editOn(unit_info);
                                    }
                                    else{
                                        Models.notify("Unit info not found");
                                    }
                                }
                            });
                            units_selectize = $(".units").get(0).selectize;

                            altair_md.checkbox_radio();
                            $(".default-preview-unit input").on("ifChecked",function () {
                                that.previewUnitsOn();
                            });

                            $(".default-preview-unit input").on("ifUnchecked",function () {
                                that.previewUnitsOff();
                            });
                            manager_container.find(".add-new-button").click(function () {
                                that.addNewOn();
                            });
                            manager_container.find(".new-unit-form .close-button").click(function () {
                                that.addNewOff();
                            });
                            manager_container.find(".edit-unit-form .close-button").click(function () {
                                that.editOff();
                            });

                            Models.init_requirement();
                            // save new unit
                            manager_container.find(".new-unit-form .save-button").click(function () {
                                let button = $(this);
                                Models.confirm(function () {
                                    let this_form = button.closest("form");
                                    let others = {
                                        "form_name": this_form,
                                        data:{
                                            item_id: that.item_id
                                        }

                                    };
                                    Models.request_sender($http,"post","add_item_unit",function (response) {
                                        if (response.status){
                                            let new_unit = response.data;
                                            new_unit.label = new_unit.unit_name;
                                            new_unit.value = new_unit.id;
                                            units_selectize.addOption(new_unit);
                                            preview_units_selectize.addOption(new_unit);
                                            this_form.find("[name='unit_name'],[name='unit_amount']").val("");
                                            Models.update_inputs();
                                            Models.notify("New unit saved");


                                        }

                                    },[],others);
                                })
                            });
                            // update exist unit
                            manager_container.find(".edit-unit-form .save-button").click(function () {
                                let button = $(this);
                                Models.confirm(function () {
                                    let this_form = button.closest("form");
                                    let others = {
                                        "form_name": this_form,
                                        data:{
                                            item_id: that.item_id,
                                            edit:true
                                        }

                                    };
                                    Models.request_sender($http,"update","edit_item_unit",function (response) {
                                        if (response.status){
                                            let new_unit = response.data;
                                            new_unit.label = new_unit.unit_name;
                                            new_unit.value = new_unit.id;
                                            units_selectize.updateOption(new_unit.id, new_unit);
                                            preview_units_selectize.updateOption(new_unit.id, new_unit);
                                            Models.notify("Unit updated");

                                            Models.insert_item_unit_data_by_response_in_offline(response,$rootScope);
                                        }

                                    },[],others);
                                })
                            });
                            /// save default preview unit
                            manager_container.find(".preview-unit-save-area button").click(function () {
                                let button = $(this);
                                Models.confirm(function () {
                                    let this_form = button.closest("form");
                                    let others = {
                                        "form_name": this_form,
                                        data:{
                                            item_id: that.item_id,
                                            edit:true
                                        }

                                    };
                                    Models.request_sender($http,"update","update_preview_unit",function (response) {
                                        if (response.status){
                                            Models.notify("Done");
                                            Models.insert_item_data_by_response_in_offline(response,$rootScope);
                                        }
                                        else{
                                            Models.notify("Failed");
                                        }

                                    },[],others);
                                })
                            })



                        }
                        if (that.containerVisibility()){
                            that.containerOff();
                        }
                        else{
                            that.containerOn();
                        }

                    });
                    $("#page_content").on("click",".container-close",function () {
                        that.containerOff();
                    });

                }
                else{
                    Models.notify("Unit manager element not found");
                }
            }
            else{
                Models.notify("Item id undefined");
            }
        },
        onInit:function () {

        }
    };
    Object.assign(default_options,options);
    default_options.init();

    return default_options;
};
Models.special_item_specification_manager = function ($scope,$http,$rootScope,options={}) {
    let default_options = {
        element:"select.item-selectize",
        options:[],
        default_value: null
    };
    Object.assign(default_options,options);
    let manager = {
        init:function () {
            $(default_options.element).not(".selectized").each(function () {
                let element = $(this);
                Models.custom_selectize(element,{
                    placeholder:"Select item",
                    options:default_options.options,
                    onInitialize:function () {
                        let that = this;
                        Models.get_specification_save_items($rootScope,function (data) {
                            let items = data;
                            for (let item_info of items){
                                item_info.label = item_info.name;
                                item_info.value = item_info.item_id;
                                that.addOption(item_info);
                            }
                        });
                        that.setValue(default_options.default_value,"silent");
                    },
                    onType:function (value) {
                        let that = this;
                        let item_selectize = element.get(0).selectize;
                        let item_id = item_selectize.getValue();
                        if (!that.currentResults.total){
                            let excludes = [];
                            $("select.item-selectize").each(function () {
                                let this_selectize = $(this).get(0).selectize;
                                let this_value = this_selectize.getValue();
                                if (this_value !== ""){
                                    excludes.push(this_value);
                                }

                            });
                            Models.request_sender($http,"get","estimated_item_specifications",function (data) {
                                // console.log(data);
                                if (data.find_data !== undefined){
                                    for (let item_info of data.find_data){
                                        $rootScope.specification_save_items.push(item_info);
                                        item_info.label = item_info.name;
                                        item_info.value = item_info.item_id;
                                        that.addOption(item_info);
                                    }
                                    that.refreshOptions();
                                }

                            },["'"+value+"'","'"+excludes+"'"]);
                        }

                    },
                    onChange:function (value) {
                        let that = this;
                        let this_input = that.$input;
                        if (value !== ""){
                            let save_items = $rootScope.specification_save_items;
                            let index_number = Models.index_number(save_items,"item_id",value);
                            if (index_number !== -1){
                                $scope.$apply(function () {
                                    save_items.splice(index_number,1);
                                });

                                $("select.item-selectize").not(this_input).each(function () {
                                    let this_selectize = $(this).get(0).selectize;
                                    this_selectize.removeOption(value);
                                });

                            }
                        }
                        else{
                            let input = that.$input;
                            let row_id = input.attr('data-id');
                            if (row_id !== undefined){
                                Models.request_sender($http,"update","remove_item_in_specification",function (data) {
                                    if (data.status){

                                    }
                                },["'"+row_id+"'"])
                            }
                        }
                    },
                })
            });
        }
    };
    manager.init();
    return manager;
};
Models.item_vat_adjustment = function($http,$rootScope,default_account_id = null){
    Models.custom_selectize(".vat-account-selectize",{
        onInitialize:function () {
            let that = this;
            Models.get_document_save_receipt_items($http,$rootScope,function (account_data) {
                let list_of_data = [];
                for(let item of account_data){
                    if (item.grand_parent_name.toLowerCase() === 'liabilities' && item.parent_name.toLowerCase() === 'sales taxes' ){
                        list_of_data.push(item);
                    }
                }
                for (let item_info of list_of_data){
                    let new_option = {
                        label:item_info.name,
                        value:item_info.id,
                        category_name:item_info.parent_name,
                        additional_name:item_info.additional_name,

                    };
                    that.addOption(new_option);
                }

                if (default_account_id){
                    that.setValue(default_account_id,"silent");
                }

            })
        },
        render: {
            option: function(data, escape) {
                return  '<div class="option">' +
                    '' + escape(data.label) +
                    '<span class="uk-display-block account-number">' + escape(data.additional_name) + '</span>' +
                    '</div>';
            },
            item: function(data, escape) {
                return '<div class="item">' +
                    '' + escape(data.label) +
                    '<span class="uk-display-block account-number">' + escape(data.additional_name) + '</span>' +
                    '</div>';
            }
        },
        onChange:function (value) {
            if (value !== ""){
                let options = Models.get_list_from_selectize(this);
                let option = Models.filter_in_array(options,{value:value});
                if (option){
                    let additional_name = option.additional_name;
                    let get_number = Models.get_number(additional_name);
                    let get_string = Models.get_string(additional_name);
                    $("[name='vat_amount']").val(get_number);
                    let vat_type = "flat";
                    if (get_string.length){
                        vat_type = "percent";
                    }

                    let vat_type_elem = $(".vat-type [data-type='"+vat_type+"']");
                    vat_type_elem.click();
                }

            }
        }
    });
    function change_save(){
        let account_selectize = $(".vat-account-selectize").get(0).selectize;
        let options = Models.get_list_from_selectize(account_selectize);
        let this_value = $("[name='vat_amount']").val();
        let vat_type = "flat";
        let type = $(".vat-type .uk-active").attr("data-type");
        if (type){
            vat_type = type;
        }
        if (vat_type === "percent"){
            this_value += "%";
        }
        let option = Models.filter_in_array(options,{additional_name:this_value});
        if (option){
            account_selectize.setValue(option.value,"silent");
        }
        else{
            account_selectize.setValue("");
        }
    }

    $("#page_content").on("keyup","[name='vat_amount']",function () {
        change_save();
    });
    $("#page_content").on("click",".vat-type button",function () {
        change_save();
    });
};

Models.item_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:null,
        parent_ids:[],
        element:".item-finder,.item-selectize",
        set_first:false,
        initial_load:true,
        shortcut_tooltip:true,
        inventory_type:null,
        searchField: ['label','item_code','brand_name','group_name','bangla_item_name','category_name','style','model_number'],
        defaultSearchField:['label','alternate_name','group_name','category_name','style','model_number'],
        onChange:function () {

        },
        onInitialize:function () {

        }
    };
    Object.assign(default_options,options);
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_item_id=null,refresh=true){
        let skip = 0;
        let key_data = $rootScope[default_options.key_name];
        let skip_data = key_data.skip;
        let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
        if (keyword_index !== -1){
            skip = skip_data[keyword_index].amount;
        }

        let other = {
            data:{}
        };
        if (default_item_id){
            other.data.item_ids = default_item_id;
        }

        if (default_options.inventory_type){
            other.data.inventory_type = default_options.inventory_type;
        }




        Models.request_sender($http,"get","estimate_items",function (response) {
            if (response.data !== undefined){
                let key_data = $rootScope[default_options.key_name];

                if (response.limit_action){
                    let skip_data = key_data.skip;
                    let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                    if (keyword_index !== -1){
                        skip_data[keyword_index].amount += response.data.length;
                    }
                    else{
                        skip_data.push({keyword:keyword,amount:response.data.length});
                    }
                }


                key_data.items = key_data.items.concat(response.data);

                for (let item of response.data){
                    item.label = item.name;
                    item.value = item.item_id;
                    that.addOption(item);
                }


                if (response.limit_action && keyword.length){
                    that.refreshOptions();
                }
                call_back(response.data);

            }
        },["'"+keyword+"'",skip],other);
    }

    let item_additional_fields = Models.software_setting_by_key("item_additional_fields",$rootScope);
    Models.custom_selectize(default_options.element,{
        searchField: default_options.searchField,
        defaultSearchField:default_options.defaultSearchField,
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;
            if (default_options.initial_load){
                if (default_value !== undefined){
                    let filter_default = Models.filter_in_array(items,{item_id:default_value});

                    if (filter_default){
                        filter_default.label = filter_default.name;
                        filter_default.value = filter_default.item_id;
                        that.addOption(filter_default);
                        that.setValue(default_value);

                        default_options.onInitialize();
                    }
                    else{
                        search(that,"",function () {
                            that.setValue(default_value);
                            default_options.onInitialize();
                        },default_value,false);
                    }
                }
                else{
                    if (!items.length){
                        search(that,"",function (items) {
                            if (default_options.set_first && items.length){
                                that.setValue(items[0].item_id);
                            }
                            default_options.onInitialize();
                        },null,false);

                    }
                    else{
                        for (let item of items){
                            item.label = item.name;
                            item.value = item.item_id;
                            that.addOption(item);
                        }
                        if (default_options.set_first && items.length){
                            that.setValue(items[0].item_id);
                        }
                        default_options.onInitialize();
                    }
                }


            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.ctrlKey && keyCode === 32) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+space pressed
                        return false;
                    }
                }

            });

            if (default_options.shortcut_tooltip){
                let title = "Press (Ctrl+space) for more";
                $(that.$wrapper).attr("data-uk-tooltip","").attr("title",title);
            }

        },
        onType:function (value) {
            let that = this;
            if (!that.currentResults.total){
                search(that,value);
            }

        },
        render: {
            option: function(data, escape) {
                let model_number_string = "";
                if (item_additional_fields.model_number){
                    if (data.model_number !== ""){
                        model_number_string = " - ("+escape(data.model_number)+")";
                    }
                }
                if (item_additional_fields.style){
                    if (data.style !== ""){
                        model_number_string = " - ("+escape(data.style)+")";
                    }
                }

                if (item_additional_fields.parts_number) {
                    if (data.parts_number !== "") {
                        model_number_string = " - (" + escape(data.parts_number) + ")";
                    }
                }
                return  '<div class="option">' +
                    '' + escape(data.name) +
                    '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                    '</div>';
            },
            item: function(data, escape) {
                let model_number_string = "";
                if (item_additional_fields.model_number){
                    if (data.model_number !== ""){
                        model_number_string = " - ("+escape(data.model_number)+")";
                    }
                }
                if (item_additional_fields.style){
                    if (data.style !== ""){
                        model_number_string = " - ("+escape(data.style)+")";
                    }
                }

                if (item_additional_fields.parts_number) {
                    if (data.parts_number !== "") {
                        model_number_string = " - (" + escape(data.parts_number) + ")";
                    }
                }
                return '<div class="item">' +
                    '' + escape(data.name) +
                    '<span class="uk-display-block item-brand-name">(' + escape(data.brand_name) + ')'+model_number_string+'</span>' +
                    '</div>';
            }
        },
    });
    return default_options;
};


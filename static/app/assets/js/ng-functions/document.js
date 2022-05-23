Models.branch_item_finder = function ($http,$rootScope,options = {},$scope=null) {
    let size_switch = Models.software_setting_by_key('item_additional_fields',$rootScope).size;
    let manufacture_switch = Models.is_manufacture_switch_on($rootScope);
    let default_options = {
        key_name:null,
        document_type:null,
        parent_ids:[],
        element:".branch-item-finder",
        set_first:false,
        find_user_id:true,
        stock_required:false,
        inventory_type:false,
        initial_load:true,
        dropDownAnimation:false,
        shortcut_tooltip:true,
        searchField: ['label','item_code','brand_name','group_name','bangla_item_name','category_name','model_number','style'],
        defaultSearchField:['label','group_name','category_name','model_number','style'],
        onChange:function () {

        },
        onInitialize:function () {

        },
        addOptions:function (instance,options) {

            for (let item of options){
                item.label = item.name;
                item.value = item.branch_item_id;
                if (default_options.stock_required){
                    if (item.stock > 0){
                        instance.addOption(item);
                    }
                }
                else{
                    instance.addOption(item);
                }

            }

        }
    };

    let inventory_type = null
    if (manufacture_switch){
        let selectize_element = $("select"+default_options.element).not(".selectized").eq(0);

        let default_value = selectize_element.attr('data-default-value') || null;
        if (!default_value){
            inventory_type = selectize_element.attr("data-type") || null;
        }
    }


    if (inventory_type){
        options.inventory_type = inventory_type;
    }

    Object.assign(default_options,options);

    if (default_options.inventory_type && manufacture_switch){
        default_options.key_name += default_options.inventory_type;
    }
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }
    let create = false;
    if (default_options.create){
        create = function(input) {
            let new_item = Models.demo_item();
            new_item.name = input;
            new_item.label = input;
            new_item.value = input;
            new_item.created = true;
            new_item.branch_item_id = input;
            return new_item;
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
            other.data.branch_item_ids = default_item_id;
        }
        if (default_options.document_type){
            other.data.document_type = default_options.document_type;
        }

        if (default_options.stock_required){
            other.data.stock_required = true;
        }

        if (default_options.inventory_type  && manufacture_switch){
            other.data.inventory_type = default_options.inventory_type;
        }


        let user_id = "";
        if (default_options.find_user_id){
            let user_selectize = Models.get_selectize_instance(".user-selector");
            if (user_selectize){
                other.data.user_id = user_selectize.getValue();
                user_id = user_selectize.getValue();
            }

        }


        Models.request_sender($http,"get","estimate_branch_items",function (response) {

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


                if (that){
                    default_options.addOptions(that,response.data);

                    if (response.limit_action && keyword.length){
                        that.refreshOptions();
                    }

                }


                call_back(response.data);

            }

            let user_wise_data = response.user_wise_data;
            if (user_wise_data !== undefined && user_wise_data.length){
                Models.update_user_wise_data($rootScope,user_id,user_wise_data,function () {
                });

            }

        },["'"+keyword+"'",skip],other);
    }
    let item_additional_fields = Models.software_setting_by_key("item_additional_fields",$rootScope);
    function ready(call_back){
        let elements = $(default_options.element).not(".selectized");
        if (elements.length > 1){
            let branch_item_ids = [];
            let items  = $rootScope[default_options.key_name].items;
            for (let element of elements){
                let branch_item_id = element.getAttribute("data-default-value");
                if (branch_item_id !== undefined && branch_item_id){
                    let filter_exist = Models.filter_in_array(items,{branch_item_id:branch_item_id});
                    if (!filter_exist){
                        branch_item_ids.push(branch_item_id);
                    }

                }
            }
            if (branch_item_ids.length){
                search(null,"",function () {
                    call_back();
                },branch_item_ids,false);
            }
            else{
                call_back();
            }

        }
        else{
            call_back();
        }
    }
    ready(function () {
        Models.custom_selectize(default_options.element,{
            searchField: default_options.searchField,
            defaultSearchField:default_options.defaultSearchField,
            dropDownAnimation:default_options.dropDownAnimation,
            create,
            onChange:function(value){
                if (value === ""){
                    if (Models.get_list_from_selectize(this).length <= 1){
                        let key_data = $rootScope[default_options.key_name];
                        default_options.addOptions(that,key_data.items);
                        this.refreshOptions();
                    }

                }
                default_options.onChange(value,this);
                let instance = this;

                Models.selectize_height_reinitialized(this);
            },
            onInitialize:function () {
                let that = this;
                let default_value = $(that.$input).attr("data-default-value");
                let items  = $rootScope[default_options.key_name].items;

                if (default_options.initial_load){
                    if (default_value !== undefined){
                        let filter_default = Models.filter_in_array(items,{branch_item_id:default_value});

                        if (filter_default){
                            filter_default.label = filter_default.name;
                            filter_default.value = filter_default.branch_item_id;
                            if (default_options.stock_required){
                                if (filter_default.stock > 0){
                                    that.addOption(filter_default);
                                }
                            }
                            else{
                                that.addOption(filter_default);
                            }

                            that.setValue(default_value);

                            default_options.onInitialize(that);
                        }
                        else{
                            search(that,"",function () {
                                that.setValue(default_value);
                                default_options.onInitialize(that);
                            },default_value,false);
                        }
                    }
                    else{
                        if (!items.length){
                            search(that,"",function (items) {
                                if (default_options.set_first && items.length){
                                    that.setValue(items[0].branch_item_id);
                                }
                                default_options.onInitialize(that);
                            },null,false);

                        }
                        else{
                            default_options.addOptions(that,items);

                            if (default_options.set_first && items.length){
                                that.setValue(items[0].branch_item_id);
                            }
                            default_options.onInitialize(that);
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
                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand) + ')'+model_number_string+'</span>' +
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
                        '<span class="uk-display-block item-brand-name">(' + escape(data.brand) + ')'+model_number_string+'</span>' +
                        '</div>';
                }
            },
        });
    });

    return default_options;
};
Models.item_units = function($http,item_info,call_back){
    if (item_info.units !== undefined){
        call_back(item_info.units);
    }
    else{
        Models.request_sender($http,"get","item_units",function (response) {
            if (response.data !== undefined){
                item_info.units = response.data;
                call_back(response.data);
            }
        },["'"+item_info.item_id+"'"]);
    }
};
Models.inventory_type_setter_above_item = function(inventory_type_instance){
    let service_item = $(inventory_type_instance.$input).closest(".service-item");
    let inventory_type_option = Models.filter_in_array(Models.get_list_from_selectize(inventory_type_instance),{
        value:inventory_type_instance.getValue()
    });
    service_item.find(".inventory-type-tooltip").remove();
    if (inventory_type_option){
        let text = inventory_type_option.label;
        let item_element = service_item.find("select.document-service-name");
        item_element.before("<span class='inventory-type-tooltip uk-text-muted uk-text-small'> "+text+"</span>");
    }


};
Models.recommended_additional_stock_default_set = function(additional_stocks,additional_instances,switches,item_instance,stock_required,recomended_inventory_types){
    let result = 0;
    let inventory_type_stocks = additional_stocks['inventory_type'];
    let size_stocks = additional_stocks['size'];

    if (switches['size'] && switches['inventory_type']){

        let i = 0;
        for (let size_stock of size_stocks) {
            for (let inventory_type_stock of inventory_type_stocks) {

                size_stock.label = size_stock.size;
                size_stock.value = size_stock.branch_item_size_id;
                
                inventory_type_stock.label = inventory_type_stock.inventory_type;
                inventory_type_stock.value = inventory_type_stock.branch_item_inventory_type_id;
                
                let combined_stock = Models.filter_in_array(additional_stocks['combined'],{
                    size_id:size_stock.item_size_id,
                    inventory_type_id:inventory_type_stock.item_inventory_type_id,
                });
                let net_stock = combined_stock.stock || 0;

                if (!stock_required){
                    net_stock = 1;
                }

                if (net_stock > 0){
                    additional_instances['size'].addOption(size_stock);
                    additional_instances['inventory_type'].addOption(inventory_type_stock);

                    result = 1;
                    i++;
                }

                if (i === 1 && net_stock > 0){
                    additional_instances['size'].setValue(size_stock.branch_item_size_id);
                    additional_instances['inventory_type'].setValue(inventory_type_stock.branch_item_inventory_type_id);
                }


            }
        }

        let default_size_id = $(additional_instances['size'].$input).attr("data-default-value");
        if (default_size_id !== undefined) {
            additional_instances['size'].setValue(default_size_id);
        }

        let default_inventory_type_id = $(additional_instances['inventory_type'].$input).attr("data-default-value");
        if (default_inventory_type_id !== undefined) {
            additional_instances['inventory_type'].setValue(default_inventory_type_id);
        }
        else{
            let data_type = $(item_instance.$input).attr('data-type');
            let default_inventory_type = data_type || 'finish_goods';

            let default_option = Models.filter_in_array(Models.get_list_from_selectize(additional_instances['inventory_type']),{
                inventory_type:recomended_inventory_types[default_inventory_type]
            });

            if (default_option){
                additional_instances['inventory_type'].setValue(default_option.branch_item_inventory_type_id);

            }
        }


    }
    else if (switches['size']){
        let i = 0;
        for (let size_stock of size_stocks) {
            size_stock.label = size_stock.size;
            size_stock.value = size_stock.branch_item_size_id;
            
            let net_stock = size_stock.stock || 0;

            if (!stock_required){
                net_stock = 1;
            }

            if (net_stock > 0){
                additional_instances['size'].addOption(size_stock);
                 result = 1;
                i++;
            }

            if (i === 1 && net_stock > 0){
                additional_instances['size'].setValue(size_stock.branch_item_size_id);

            }
        }

        let default_size_id = $(additional_instances['size'].$input).attr("data-default-value");
        if (default_size_id !== undefined) {
            additional_instances['size'].setValue(default_size_id);
        }
        
    }
    else if (switches['inventory_type']){
        let i = 0;

        for (let inventory_type_stock of inventory_type_stocks) {
            inventory_type_stock.label = inventory_type_stock.inventory_type;
            inventory_type_stock.value = inventory_type_stock.branch_item_inventory_type_id;
            
            let net_stock = inventory_type_stock.stock || 0;

            if (!stock_required){
                net_stock = 1;
            }

            if (net_stock > 0){
                additional_instances['inventory_type'].addOption(inventory_type_stock);
                 result = 1;
                i++;
            }

            if (i === 1 && net_stock > 0){
                additional_instances['inventory_type'].setValue(inventory_type_stock.branch_item_inventory_type_id);
            }
        }

        let default_inventory_type_id = $(additional_instances['inventory_type'].$input).attr("data-default-value");
        if (default_inventory_type_id !== undefined) {
            additional_instances['inventory_type'].setValue(default_inventory_type_id);
        }
        else{
            let data_type = $(item_instance.$input).attr('data-type');
            let default_inventory_type = data_type || 'finish_goods';
            let default_option = Models.filter_in_array(Models.get_list_from_selectize(additional_instances['inventory_type']),{
                inventory_type:recomended_inventory_types[default_inventory_type]
            });

            if (default_option){
                additional_instances['inventory_type'].setValue(default_option.branch_item_inventory_type_id);

            }
        }

    }
    
   

};

Models.item_sizes = function($http,item_info,call_back){
    if (item_info.sizes !== undefined){
        call_back(item_info.sizes);
    }
    else{
        call_back([]);
    }
};

Models.item_inventory_types = function($http,item_info,call_back){
    if (item_info.inventory_types !== undefined){
        call_back(item_info.inventory_types);
    }
    else{
        call_back([]);
    }
};
Models.manufacture_template_finder = function ($http,$rootScope,options = {}) {
    let current_instance;
    let default_options = {
        key_name:"manufacture_template",
        element:".manufacture-template-selectize",
        onChange:function () {

        },
        onInitialize:function () {

        },
        search:function(that,keyword,call_back=function () {},default_user_id=null) {
            search(that,keyword,call_back,default_user_id)
        },
        onSearch:function () {

        },
        get_instance:function () {
            return current_instance;
        },
        addOptions:function (instance,options) {
            for (let item of options){
                item.label = item.job_title;
                item.value = item.id;
                instance.addOption(item);

            }

        }
    };
    Object.assign(default_options,options);
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_user_id=null){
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

        Models.request_sender($http,"get","estimate_manufacture_templates",function (response) {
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

                default_options.addOptions(that,response.data);


                if (response.limit_action && keyword.length){
                    that.refreshOptions();
                }


                call_back(keyword,default_user_id,response.data);

            }
        },["'"+keyword+"'",skip],other);
    }

    Models.custom_selectize(default_options.element,{
        searchField:["label","job_title",'template_id'],
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            current_instance = that;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;

            if (!items.length){
                if (default_value !== undefined){
                    search(that,"",function () {
                        that.setValue(default_value);
                        default_options.onInitialize(that,default_options);
                    },default_value);
                }
                else{
                    search(that,"",function () {
                        default_options.onInitialize(that,default_options);
                    });
                }

            }
            else{
                default_options.addOptions(that,items);

                that.setValue(default_value);
                default_options.onInitialize(that,default_options);
            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.ctrlKey && keyCode === 32) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+Space pressed
                        return false;
                    }
                }

            });

        },
        onType:function (value) {
            let that = this;
            if (!that.currentResults.total){
                search(that,value,function (keyword,default_user_id) {
                    default_options.onSearch(keyword,default_user_id);
                });

            }

        },
        render: {
            option: function(data, escape) {
                let template = '<div class="option">';

                template += escape(data.label);
                template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.template_id) + ''+'</span>';
                template += '</div>';
                return template;

            },
            item: function(data, escape) {
                let template = '<div class="item">';
                template += escape(data.label);
                template += '<span class="uk-display-block uk-text-small uk-text-muted">' + escape(data.template_id) + ''+'</span>';
                template += '</div>';
                return template;
            }
        },
    });
    return default_options;
};

Models.receipt_item_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:"receipt",
        element:".receipt-item-finder",
        type:"collection",
        create:false,
        set_first:false,
        multiple:false,
        onChange:function () {

        },
        onInitialize:function () {

        },
        setDefaultValue:function (instance) {
            let default_value_string = $(instance.$input).attr("data-default-value") || '';
            let default_values = default_value_string.split(',').filter(function (item) {
                return item.length;
            });

            if (default_values.length > 1){
                for(let df_value of default_values){
                    instance.addItem(df_value);
                }
            }
            else{
                instance.setValue(default_value_string);
            }
        },
        addOptions:function (instance,options) {
            let user_selector_button_show = $('.user-selector-content.uk-hidden').length;
            let groups = [];
            for (let item_info of options){
                let group_name = item_info.grand_parent_name ;
                if (item_info.parent_name !== ""){
                    group_name += " -> "+item_info.parent_name
                }
                let new_option = {
                    label:item_info.name,
                    value:item_info.id,
                    id:item_info.id,
                    base_on:item_info.base_on,
                    grand_parent_name:group_name,
                    parent_name:"",
                    name:item_info.name

                };

                instance.addOption(new_option);
                groups.push(group_name);

            }

            groups = Models.unique_array(groups);
            for (let group_name of groups){
                instance.addOptionGroup(group_name,{
                    value:group_name,
                    label:group_name,
                });
            }
        }
    };

    Object.assign(default_options,options);
    default_options.key_name += '_'+default_options.type;
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_account_id=null){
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
        if (default_account_id){
            other.data.account_ids = default_account_id;
        }

        Models.request_sender($http,"get","estimate_receipt_items",function (response) {
            if (response.data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                let skip_data = key_data.skip;
                let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                if (keyword_index !== -1){
                    skip_data[keyword_index].amount += response.data.length;
                }
                else{
                    skip_data.push({keyword:keyword,amount:response.data.length});
                }

                key_data.items = key_data.items.concat(response.data);

                default_options.addOptions(that,response.data);
                call_back(response.data);

            }
        },["'"+keyword+"'",skip,"'"+default_options.type+"'"],other);
    }

    let create = false;
    let plugins = {};
    if (default_options.multiple){
        plugins = {
            'remove_button': {
                label: ''
            }
        };
    }


    Models.custom_selectize(default_options.element,{
        create: create,
        plugins,
        optgroupField:"grand_parent_name",
        searchField:["label","grand_parent_name"],
        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            this.custom_options = default_options;

            let that = this;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;

            items = Models.filter_in_array(items,{
                type:default_options.type
            },true);


            if (!items.length){

                if (default_value !== undefined){
                    search(that,"",function () {
                        default_options.setDefaultValue(that);

                        default_options.onInitialize(that);
                    },default_value);

                }
                else{
                    search(that,"",function (items) {

                        if (default_options.set_first){
                            that.setValue(items[0].id);
                        }
                        default_options.onInitialize(that);
                    });

                }


            }
            else{
                let account_ids = [];
                let default_values = (default_value || '').split(',').filter(function (item) {
                    return item.length;
                });

                for (let item of items){
                    account_ids.push(item.id);
                }
                default_options.addOptions(that,items);


                let default_item_available = account_ids.filter(function (value) {
                    let status = false;
                    if (default_values.indexOf(value) !== -1){
                        status = true;
                    }
                    return status;
                });

                if (default_item_available.length === default_values.length){
                    default_options.setDefaultValue(that);
                }
                else{
                    search(that,"",function () {
                        default_options.setDefaultValue(that);
                        default_options.onInitialize(that);
                    },default_value);
                }


                if (default_options.set_first){
                    that.setValue(items[0].id);
                }
                default_options.onInitialize(that);
            }

            $(that.$wrapper).on("keyup","input",function (e) {
                let keyCode = e.keyCode || e.which;
                if ($(this).val() !== ''){
                    if (e.ctrlKey && keyCode === 32) {
                        e.preventDefault();
                        search(that,$(this).val());
                        // Ctrl+Space pressed
                        return false;
                    }
                }

            });

        },
        onType:function (value) {
            let that = this;
            if (!that.currentResults.total){
                search(that,value);
            }

        },
        render: {
            option: function(data, escape) {
                let template = '<div class="option">';
                template += escape(data.name);
                template += '</div>';
                return template;

            },
            item: function(data, escape) {
                let template = '<div class="item">';
                template += "<span class='uk-display-block uk-text-small uk-text-muted'>"+escape(data.grand_parent_name)+"</span>";

                template += escape(data.name);

                template += '</div>';
                return template;
            }
        },
    });
};

Models.get_receipt_sources = function ($http,$rootScope,call_back) {
    if ($rootScope.receipt_sources !== undefined){
        call_back($rootScope.receipt_sources);
    }
    else{
        Models.request_sender($http,"get","get_receipt_sources",function (data) {
            if (data.find_data !== undefined){
                call_back(data.find_data);
                $rootScope.receipt_sources = data.find_data;
            }
        })
    }

};

Models.get_lc_last_update = function ($http,$rootScope,call_back) {
    if ($rootScope.get_lc_last_update !== undefined){
        call_back($rootScope.get_lc_last_update);
    }
    else{
        Models.request_sender($http,"get","get_lc_last_update",function (data) {
            if (data.status){
                call_back(data.data);
                // $rootScope.get_lc_last_update = data.data;
            }
        })
    }

};

Models.get_branch_item = function ($http,$rootScope,branch_item_id,call_back) {
    Models.get_stock_required_branch_items($rootScope,function (items) {
        let item_info = Models.filter_in_array(items, {branch_branch_item_id: branch_item_id});
        if (item_info) {
            call_back(item_info);
        }
        else{
            Models.request_sender($http,"get","estimate_branch_items",function (response) {
                if (response.data !== undefined){
                    call_back(response.data[0] || null);
                }
            },["''",0],{
                data:{
                    branch_item_ids: branch_item_id
                }
            });
        }
    });

};

Models.get_service_sources = function ($http,$rootScope,call_back) {
    if ($rootScope.service_sources !== undefined){
        call_back($rootScope.service_sources);
    }
    else{
        Models.request_sender($http,"get","get_service_sources",function (data) {
            if (data.find_data !== undefined){
                call_back(data.find_data);
                $rootScope.service_sources = data.find_data;
            }
        })
    }

};
Models.put_data_in_service = function ($scope,data,service,call_back=function () {}) {
    $(service).data(data);
    let item_instance = Models.get_selectize_instance($(service).find(".document-service-name"));
    if (item_instance){
        if ($(item_instance.$input).attr("data-default-value") !== undefined){
            call_back();
            return;
        }
    }
    let bangla_switch = Models.bangla_switch();
    let item_id = data.item_id;
    let rate = Number(data.selling_price);
    let commission = Number(data.sale_commission_amount);
    let vat = Number(data.vat_amount);

    if ($scope.doc_type === "bill" || $scope.document_sub_type === 'transfer' || $scope.document_sub_type === 'damage' || $scope.doc_type === 'manufacture'){
        rate = Number(data.purchase_price);
        commission = Number(data.purchase_commission_amount);
    }
    let offer_price = Number(data.offer_price);
    if (offer_price){
        rate = offer_price;
    }
    rate = Models.amount(rate);
    commission = Models.amount(commission);
    vat = Models.amount(vat);
    if (bangla_switch){
        rate = Models.number_conversion(rate);
        commission = Models.number_conversion(commission);
        vat = Models.number_conversion(vat);
    }
    let rate_input = $(service).find("[name='rate[]']");
    let quantity_input = $(service).find("[name='quantity[]']");
    let commission_input = $(service).find("[name='commission[]']");
    let vat_input = $(service).find("[name='vat[]']");

    let selected_user_id = $(".user-selector").val();
    // if(Models.connection){
    //     if (selected_user_id !== ""){
    //         Models.get_document_save_users($scope.root,function (users) {
    //             console.log('lsdkfjd');
    //             let selected_user = Models.filter_in_array(users,{user_id:selected_user_id});
    //             if (selected_user){
    //                 let user_wise_data = selected_user.user_wise_data;
    //                 let item = Models.filter_in_array(user_wise_data,{item_id:item_id});
    //                 if (item){
    //
    //                     let item_info = item.item_info;
    //                     let user_wise_rate = item_info.rate;
    //                     let user_wise_commission = item_info.commission;
    //                     let user_wise_quantity = item_info.quantity;
    //                     let user_wise_unit_id = item_info.unit_id;
    //                     if (bangla_switch){
    //                         user_wise_rate = Models.number_conversion(user_wise_rate,"e2b");
    //                         user_wise_quantity = Models.number_conversion(user_wise_quantity,"e2b");
    //                         user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
    //                     }
    //                     if (!offer_price){
    //                         rate = user_wise_rate;
    //                     }
    //                     commission = user_wise_commission;
    //
    //                     let unit_selectize = $(service).find(".document-service-unit").get(0).selectize;
    //                     unit_selectize.setValue(user_wise_unit_id);
    //                     rate_input.val(rate);
    //
    //                 }
    //                 else{
    //                     Models.request_sender($scope.http,"get","user_wise_item",function (response) {
    //
    //                         if (response.item_id !== undefined){
    //                             let item_info = response.item_info;
    //                             let user_wise_rate = item_info.rate;
    //                             let user_wise_commission = item_info.commission;
    //                             let user_wise_quantity = item_info.quantity;
    //                             let user_wise_unit_id = item_info.unit_id;
    //                             if (bangla_switch){
    //                                 user_wise_rate = Models.number_conversion(user_wise_rate,"e2b");
    //                                 user_wise_quantity = Models.number_conversion(user_wise_quantity,"e2b");
    //                                 user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
    //                             }
    //
    //                             if (!offer_price){
    //                                 rate = user_wise_rate;
    //                             }
    //
    //                             commission = user_wise_commission;
    //
    //                             let unit_selectize = $(service).find(".document-service-unit").get(0).selectize;
    //                             unit_selectize.setValue(user_wise_unit_id);
    //                             // quantity_input.val(user_wise_quantity);
    //
    //                             commission_input.val(user_wise_commission);
    //                             rate_input.val(rate);
    //
    //                             // append new item info
    //                             let index_of_user = Models.index_number(users,"user_id",selected_user_id);
    //                             if (index_of_user !== -1){
    //                                 $scope.root.document_save_users[index_of_user].user_wise_data.push(response);
    //
    //                             }
    //
    //                         }
    //                     },["'"+selected_user_id+"'","'"+item_id+"'","'"+$scope.doc_type+"'"]);
    //                 }
    //             }
    //         })
    //     }
    // }

    rate_input.val(rate);
    commission_input.val(commission);
    vat_input.val(vat);
    if (!Models.fast_sale_mode()){
        Models.update_inputs();
        altair_md.inputs();
    }

    call_back();

};

Models.put_data_in_special_service = function ($scope,data,service,call_back=function () {}) {
    let bangla_switch = Models.bangla_switch();
    $(service).data(data);
    let item_id = data.item_id;
    let specifications_data = {specifications:data.items};
    let specification_template = $("#item_specifications_template").html();

    let compile_template = Models.compiler(specification_template,specifications_data);
    service.find(".item-specifications").html(compile_template);

    let unit_element = service.find(".document-special-service-unit");
    let this_unit_selecter = unit_element.get(0).selectize;
    this_unit_selecter.clearOptions();
    let units = data.units;
    units = units.split(",");
    if (units !== undefined){
        let i=0;
        for (let name of units){
            this_unit_selecter.addOption({
                label:name,
                value:name
            });
            if (i===0){
                this_unit_selecter.setValue(name);
            }
            i++;
        }

    }

    let commission = 0;
    let selected_user_id = $(".user-selector").val();
    // let commission_input = $(service).find("[name='special_item_commission[]']");
    if (selected_user_id !== ""){
        Models.get_document_save_users($scope.root,function (users) {
            let selected_user = Models.filter_in_array(users,{user_id:selected_user_id});
            if (selected_user){
                let user_wise_data = selected_user.user_wise_data;
                let item = Models.filter_in_array(user_wise_data,{item_id:item_id});
                if (item){
                    let item_info = item.item_info;
                    // let user_wise_commission = item_info.commission;
                    // let user_wise_commission_type = item_info.commission_type;
                    let user_wise_unit_id = item_info.unit_id;
                    // if (bangla_switch){
                    //     user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
                    // }
                    let unit_selectize = $(service).find(".document-special-service-unit").get(0).selectize;
                    unit_selectize.setValue(user_wise_unit_id);

                    // let commission_type_selectize = $(service).find(".commission-type-selectize").get(0).selectize;
                    // commission_type_selectize.setValue(user_wise_commission_type);
                    // commission = user_wise_commission;
                }
                else{
                    Models.request_sender($scope.http,"get","user_wise_item",function (response) {
                        if (response.item_id !== undefined){

                            let item_info = response.item_info;
                            // let user_wise_commission = item_info.commission;
                            // let user_wise_commission_type = item_info.commission_type;
                            let user_wise_unit_id = item_info.unit_id;
                            // if (bangla_switch){
                            //     user_wise_commission = Models.number_conversion(user_wise_commission,"e2b");
                            // }
                            // commission = user_wise_commission;
                            let unit_selectize = $(service).find(".document-special-service-unit").get(0).selectize;
                            unit_selectize.setValue(user_wise_unit_id);

                            // let commission_type_selectize = $(service).find(".commission-type-selectize").get(0).selectize;
                            // commission_type_selectize.setValue(user_wise_commission_type);

                            // commission_input.val(commission);
                            // // append new item info
                            // let index_of_user = Models.index_number(users,"user_id",selected_user_id);
                            // if (index_of_user !== -1){
                            //     $scope.root.document_save_users[index_of_user].user_wise_data.push(response);
                            //
                            // }

                        }
                    },["'"+selected_user_id+"'","'"+item_id+"'","'"+$scope.doc_type+"'"]);
                }
            }
        })
    }
    // commission_input.val(commission);
    Models.update_inputs();
    altair_md.inputs();
    call_back();

};
Models.transport_cost_calculation = function(){
    let total = 0;
    // $(".transport-item").each(function () {
    //     let service_item = $(this);
    //     let rate = service_item.find("[name='amount[]']").val();
    //     rate = Models.number_conversion(rate,"b2e");
    //     total += rate;
    // });
    if ($("[name='transport_cost']").length){
        total = $("[name='transport_cost']").val();
    }

    total = Models.number_conversion(total,"b2e");

    let calculate_object = {
        total: total
    };
    return calculate_object;
};
Models.labor_cost_calculation = function(){
    let total = 0;
    if ($("[name='labor_cost']").length){
        total = $("[name='labor_cost']").val();
    }

    total = Models.number_conversion(total,"b2e");

    let calculate_object = {
        total: total
    };
    return calculate_object;
};
Models.item_unit_quantity = function(quantity,input_unit_id,item_info,output_unit_id="default",unit_name=false,bangla=false){
    let result = 0;
    let item_units = item_info.units;

    let default_unit_id = item_info.default_unit_id;
    let output_unit_name = "";
    let default_unit_amount,output_unit_amount,input_unit_amount = 0;
    let item_name = item_info.name;
    if (item_units === undefined){
        Models.notify("Item units undefined of "+item_name);
    }
    else if(!item_units.length){
        Models.notify("Item units empty of "+item_name);
    }

    if (!default_unit_id){
        Models.notify("Item default unit id undefined");
    }

    let default_unit_info = Models.filter_in_array(item_units,{id:default_unit_id});
    if (default_unit_info){
        default_unit_amount = default_unit_info['unit_amount'];
    }
    else{
        Models.notify("Default unit info not found");
    }

    if(output_unit_id==="default"){
        output_unit_id=default_unit_id;
    }
    if(input_unit_id==="default"){
        input_unit_id=default_unit_id;
    }

    let output_unit_info = Models.filter_in_array(item_units,{id:output_unit_id});
    if (output_unit_info){
        output_unit_amount = output_unit_info['unit_amount'];
        output_unit_name = output_unit_info['unit_name'];
    }
    else{
        Models.notify("Output unit info not found");
    }
    let input_unit_info = Models.filter_in_array(item_units,{id:input_unit_id});
    if (input_unit_info){
        input_unit_amount = input_unit_info['unit_amount'];
    }
    else{
        Models.notify("Input unit info not found");
    }

    let item_unit_qnt=(default_unit_amount/input_unit_amount)*quantity*output_unit_amount;
//            item_unit_qnt = this->amount(item_unit_qnt);
    if(unit_name){
//                if (bangla){
//                    item_unit_qnt = this->number_conversion(item_unit_qnt);
//                }
        item_unit_qnt=item_unit_qnt+" "+output_unit_name;
    }
    result = item_unit_qnt;
    return result;

};

Models.item_unit_price = function(price,input_unit_id,item_info,output_unit_id="default",unit_name=false,bangla=false){
    let result = false;
    let item_units = item_info.units;
    let default_unit_id = item_info.default_unit_id;
    let output_unit_name = "";
    let default_unit_amount,output_unit_amount,input_unit_amount = 0;
    let item_name = item_info.name;
    if (item_units === undefined){
        Models.notify("Item units undefined of "+item_name);
    }
    else if(!item_units.length){
        Models.notify("Item units empty of "+item_name);
    }

    if (!default_unit_id){
        Models.notify("Item default unit id undefined");
    }

    let default_unit_info = Models.filter_in_array(item_units,{id:default_unit_id});
    if (default_unit_info){
        default_unit_amount = default_unit_info['unit_amount'];
    }
    else{
        Models.notify("Default unit info not found");
    }

    if(output_unit_id==="default"){
        output_unit_id=default_unit_id;
    }
    if(input_unit_id==="default"){
        input_unit_id=default_unit_id;
    }

    let output_unit_info = Models.filter_in_array(item_units,{id:output_unit_id});
    if (output_unit_info){
        output_unit_amount = output_unit_info['unit_amount'];
        output_unit_name = output_unit_info['unit_name'];
    }
    else{
        Models.notify("Output unit info not found");
    }
    let input_unit_info = Models.filter_in_array(item_units,{id:input_unit_id});
    if (input_unit_info){
        input_unit_amount = input_unit_info['unit_amount'];
    }
    else{
        Models.notify("Input unit info not found");
    }

    let item_unit_qnt=(default_unit_amount/output_unit_amount)*price*input_unit_amount;
//            item_unit_qnt = this->amount(item_unit_qnt);
    if(unit_name){
//                if (bangla){
//                    item_unit_qnt = this->number_conversion(item_unit_qnt);
//                }
        item_unit_qnt=item_unit_qnt+" "+output_unit_name;
    }
    result = item_unit_qnt;
    return result;

};

Models.transfer_item_line_total_calculation = function(item_info,$scope=null,service_item=null){
    let return_object = {
        line_total: 0,
        rate: 0,
        quantity: 0,
        labor_cost: 0,
        name:"",
        item_id:"",
        unit_id:"",
        flat_quantity:0,

    };
    let data_item_id = item_info['item_id'];
    if (data_item_id === ""){
        return return_object;
    }
    return_object.item_id = data_item_id;

    if (data_item_id !== undefined){
        let quantity,rate,unit_id;
        if (service_item){
            quantity = service_item.find("[name='quantity[]']").val();
            quantity = Models.number_conversion(quantity,"b2e");

            unit_id = service_item.find("[name='item_unit[]']").val();
            return_object.unit_id = unit_id;

            return_object.flat_quantity = Models.amount(Models.item_unit_quantity(quantity,unit_id,item_info));
            rate = service_item.find("[name='rate[]']").val();
            rate = Models.number_conversion(rate,"b2e");
        }

        return_object.quantity = quantity;
        return_object.rate = rate;


        // actual total price
        let line_total = quantity*rate;
        line_total = Models.amount(line_total);
        if (service_item){
            service_item.find("[name='total[]']").val(Models.number_conversion(line_total,"e2b"));
        }
        return_object.line_total = line_total;

    }
    return return_object;
};

Models.fast_sale_mode = function(){
    let result = false;
    let faster_mode_elem = $("#faster_switch");
    if (faster_mode_elem.length && faster_mode_elem.prop("checked")){
        result = true;
    }
    return result;
};
Models.next_service_item_elem = function(this_service){
    let next_service = this_service.next(".service-item");
    let next_hr = this_service.next("hr");

    if (next_hr.length){
        next_service = next_hr.next(".service-item");
    }
    else if(next_service.length){
        next_service = next_hr.next(".service-item");
    }
    return next_service;
};
Models.previous_service_item_elem = function(this_service){
    let next_service = this_service.prev(".service-item");
    let next_hr = this_service.prev("hr");

    if (next_hr.length){
        next_service = next_hr.prev(".service-item");
    }
    else if(next_service.length){
        next_service = next_hr.prev(".service-item");
    }
    return next_service;
};
Models.item_line_total_calculation = function(item_info,$scope=null,service_item=null,with_offer_price=true){
    let return_object = {
        line_total: 0,
        rate: 0,
        quantity: 0,
        labor_cost: 0,
        labor_cost_amount: 0,
        labor_cost_type: 0,
        commission: 0,
        vat: 0,
        grand_total:0,
        discount:0,
        name:"",
        item_id:"",
        unit_id:"",
        flat_quantity:0,
        commission_amount: 0,
        commission_type: "flat",
        vat_amount: 0,
        vat_type:"flat",
        grand_line_total:0,
        rate_per_unit:0,
        distribution_amount: 0,
        return_quantity:0,
        bonus_quantity:0,
        bonus_amount:0,
        tax_account_id:item_info.tax_account_id,

    };
    let data_item_id = item_info['item_id'];
    if (data_item_id === ""){
        return return_object;
    }
    return_object.item_id = data_item_id;

    if (data_item_id !== undefined){
        // console.log(item_info);
        let quantity,rate,unit_id;
        if (service_item){
            quantity = service_item.find("[name='quantity[]']").val();
            quantity = Models.number_conversion(quantity,"b2e");

            unit_id = service_item.find("[name='item_unit[]']").val();
            return_object.unit_id = unit_id;
            return_object.flat_quantity = Models.amount(Models.item_unit_quantity(quantity,unit_id,item_info));
            rate = service_item.find("[name='rate[]']").val();
            rate = Models.number_conversion(rate,"b2e");
        }
        else{
            quantity = Number(item_info.quantity);
            rate = Number(item_info.selling_price);
            if (with_offer_price){
                if (Number(item_info.offer_price)){
                    rate = Number(item_info.offer_price);
                }
            }
            unit_id = item_info.default_unit_id;
            return_object.unit_id = unit_id;
            return_object.flat_quantity = Models.amount(Models.item_unit_quantity(quantity,unit_id,item_info));

        }
        return_object.quantity = quantity;
        return_object.rate = rate;


        // actual total price
        let line_total = quantity*rate;
        line_total = Models.amount(line_total);
        if (service_item){
            service_item.find("[name='total[]']").val(Models.number_conversion(line_total,"e2b"));
        }
        return_object.line_total = line_total;

        /// promotion bonus calculation

        if (Number(item_info.promotion_status)){
            let rule_of_bonus = null;
            let item_bonus_rules = item_info.bonus_rules || [];
            if (item_bonus_rules.length){
                if (item_info.promotion_category === "manual"){
                    for(let rule of item_bonus_rules){
                        if (rule.sale_quantity <= return_object.flat_quantity){
                            rule_of_bonus = rule;
                            break;
                        }
                    }
                }
                else{
                    rule_of_bonus = item_bonus_rules[0];
                }
            }
            let bonus_quantity = 0;
            let bonus_amount = 0;

            if (rule_of_bonus){
                if (rule_of_bonus['bonus_category'] === "ratio"){
                    let number_of_stage = 0;
                    let depend_on_amount = rule_of_bonus['sale_quantity'];
                    let bonus_type = rule_of_bonus['bonus_type'];
                    if(Models.is_divisional(return_object.flat_quantity, depend_on_amount)){
                        number_of_stage = Math.floor(return_object.flat_quantity / depend_on_amount);
                    }
                    if (bonus_type === "quantity"){
                        bonus_quantity = number_of_stage * rule_of_bonus['amount'];
                        bonus_amount = bonus_quantity * rate;
                    }
                    else{
                        bonus_amount = number_of_stage * rule_of_bonus['amount'];
                    }
                }
                else{
                    let bonus_type = rule_of_bonus['bonus_type'];

                    if (bonus_type === "quantity"){
                        bonus_quantity = rule_of_bonus['amount'];
                        bonus_amount = bonus_quantity * rate;
                    }
                    else{
                        bonus_amount = rule_of_bonus['amount'];
                    }
                }
            }

            bonus_amount = Number(bonus_amount);
            if ($scope.doc_type === "invoice"){
                if (bonus_quantity){
                    return_object.line_total += bonus_amount;
                }
                return_object.bonus_quantity = bonus_quantity;
                return_object.bonus_amount = bonus_amount;
            }

        }



        // vat
        let vat_amount = item_info.vat_amount;
        return_object.vat_amount = vat_amount;
        let vat_type = item_info.vat_type;

        let vat_settings = Models.software_setting_by_key('invoice_optional_inputs',$scope.root);
        if (vat_settings.vat == 1 && vat_settings.vat_type === 'item'){
            if (vat_type === "percent"){
                vat_amount = (line_total*vat_amount)/100;
            }

        }
        else{
            vat_amount = 0;
        }
        vat_amount = Models.amount(vat_amount);

        return_object.vat = vat_amount;
        return_object.vat_type = vat_type;



        if (service_item){
            service_item.find("[name='total_vat[]']").val(Models.number_conversion(vat_amount,"e2b"));
        }
        let grand_total = (line_total  + vat_amount) ;
        return_object.grand_total = grand_total;
        return_object.grand_line_total = grand_total;
        if (Models.is_divisional(grand_total,quantity)){
            return_object.rate_per_unit = grand_total / quantity;
        }


    }
    return return_object;
};

Models.stock_checker = function($rootScope,item_info,stock_ids,item_additional_fields=null,stock_types=[]){
    let current_stock = 0;
    if (Models.stock_additional_filed_switch($rootScope)){
        if (!stock_types.length){
            stock_types = Models.basic_info_by_key('stock_types',$rootScope);
        }
        if (!item_additional_fields){
            item_additional_fields = Models.software_setting_by_key('item_additional_fields',$rootScope);
        }
        if (item_additional_fields['size'] && Models.is_manufacture_switch_on($rootScope)){

            let size_info = Models.filter_in_array(item_info.sizes,{
                branch_item_size_id:stock_ids.branch_item_size_id
            });

            let inventory_type_info = Models.filter_in_array(item_info.inventory_types,{
                branch_item_inventory_type_id:stock_ids.branch_item_inventory_type_id
            });

            if (size_info && inventory_type_info){
                let combined_stock = Models.filter_in_array(item_info.combined_stocks,{
                    size_id:size_info.item_size_id || '',
                    inventory_type_id:inventory_type_info.item_inventory_type_id || '',
                });

                if (combined_stock && combined_stock.stock > 0){
                    current_stock = combined_stock.stock;
                }
            }


            
        }
        else{
            stock_types.forEach(function (item,index) {
                if (item_additional_fields[item['additional_field_key']]) {
                    let stocks = item_info[item['data_list_key']];

                    let filter_obj = {};
                    filter_obj[item['column_name']] = stock_ids[item['column_name']];
                    let expected_stock = Models.filter_in_array(stocks,filter_obj);
                    if (expected_stock && expected_stock.stock > 0){
                        current_stock = expected_stock.stock;
                    }

                }
            });
        }

    }
    else{
        if (item_info && item_info.stock > 0) {
            current_stock = item_info.stock;
        }
    }

    return Number(current_stock);

};

Models.invoice_bill_calculation = function ($scope,pos=false,items=[],full_data=false) {
    let return_object = {};
    return_object.calculation = function (calculate_force=false) {

        if (!calculate_force){
            if (Models.fast_sale_mode()){
                return false;
            }
        }


        let actual_total_price = 0;
        let total_labor_cost = 0;
        let total_transport_cost = 0;
        let total_commission = 0;
        let total_vat = 0;
        let discount = 0;
        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;
        let item_wise_discounts = [];
        let offer_discount = 0;
        let total_bonus_amount = 0;
        let items_for_offline = [];
        let discount_amount = 0;
        let discount_type = "flat";
        if(pos){
            for (let item_info of items){
                if (item_info.item_id !== "demo_item"){
                    let line_total_calculation = Models.item_line_total_calculation(item_info,$scope,null);
                    if (full_data){
                        items_for_offline.push(line_total_calculation);
                    }

                    actual_total_price += line_total_calculation.line_total;
                    total_vat += line_total_calculation.vat;
                    if (line_total_calculation.discount > 0){
                        offer_discount += line_total_calculation.discount;
                        item_wise_discounts.push({
                            name:line_total_calculation.name,
                            amount:line_total_calculation.discount
                        });
                    }

                    total_bonus_amount += line_total_calculation.bonus_amount;
                    item_info.bonus_amount = line_total_calculation.bonus_amount;
                    item_info.bonus_quantity = line_total_calculation.bonus_quantity;


                }


            }
        }
        else{
            $(".service-item").each(function () {
                let service_item = $(this);
                let item_info = service_item.data();
                if (item_info.item_id !== "demo_item"){

                    let line_total_calculation = Models.item_line_total_calculation(item_info,$scope,service_item);
                    if (full_data){
                        items_for_offline.push(line_total_calculation);
                    }
                    actual_total_price += line_total_calculation.line_total;
                    total_labor_cost += line_total_calculation.labor_cost;
                    // total_commission += line_total_calculation.commission;
                    total_vat += line_total_calculation.vat;
                    if (line_total_calculation.discount > 0){
                        offer_discount += line_total_calculation.discount;
                        item_wise_discounts.push({
                            name:line_total_calculation.name,
                            amount:line_total_calculation.discount
                        });
                    }
                    total_bonus_amount += line_total_calculation.bonus_amount;
                }


            });

            // total transport cost
            let transport_cost_calculation = Models.transport_cost_calculation();
            total_transport_cost = Number(transport_cost_calculation.total);

            let labor_cost_calculation = Models.labor_cost_calculation();
            total_labor_cost = Number(labor_cost_calculation.total);

        }

        
        let vat_settings = Models.software_setting_by_key('invoice_optional_inputs',$scope.root);
        if (vat_settings.vat == 1 && vat_settings.vat_type === 'invoice'){
            total_vat = $(".add-document").find("[name='vat']").val();
            total_vat = Number(total_vat);
            let vat_type = $(".vat-type .uk-active").attr("data-type");
            
            if (vat_type === "percent"){
                total_vat = (actual_total_price * total_vat) / 100;
            }


        }
        

        // grand total
        grand_total = (actual_total_price + total_labor_cost + total_transport_cost + total_vat) - total_commission - total_bonus_amount;
        grand_total = Models.amount(grand_total);

        // discount
        if (pos){
            discount = $(".calculation").find("[name='discount']").val();
            discount = Number(discount);
            discount_type = $(".discount-type .uk-active").attr("data-type");
        }
        else{
            discount = $("#document").find("[name='discount']").val();
            discount = Number(discount);
            discount_type = $(".discount-type .uk-active").attr("data-type");
        }
        discount_amount = discount;

        discount = Models.number_conversion(discount,"b2e");

        if (discount_type === "percent"){
            discount = (grand_total*discount)/100;
            discount = Models.amount(discount);
        }
        net_payable_amount = grand_total - discount;
        /// action for round figure of net payable amount
        let round_info = Models.round(net_payable_amount);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            grand_total:grand_total,
            actual_total_price:actual_total_price,
            total_labor_cost: total_labor_cost,
            total_transport_cost: total_transport_cost,
            total_commission: total_commission,
            discount:discount,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
            total_vat:total_vat,
            offer_discount:offer_discount,
            total_bonus_amount:total_bonus_amount,
            item_wise_discounts:item_wise_discounts,
            discount_amount:discount_amount,
            discount_type:discount_type,
            due_day:0,
            note:"",

        };
        if (full_data){
            calculate_object.items_for_offline = items_for_offline;
            // customer id
            if(!pos){
                calculate_object.receiver_id = $("[name='receiver_id']").val() || null;
                let due_day = $("[name='due_day']").val() || 0;
                calculate_object.due_day = Models.number_conversion(due_day,"b2e");
                calculate_object.note = $("[name='note']").val() || null;
            }
            else{
                calculate_object.receiver_id = $("[name='pos_user']").val() || null;

            }

        }
        if (!pos){
            $(".grand_total span").html(Models.number_conversion(calculate_object.grand_total,"e2b"));
            $(".actual_price span").html(Models.number_conversion(calculate_object.actual_total_price,"e2b"));
            $(".total_labor_cost span").html(Models.number_conversion(calculate_object.total_labor_cost,"e2b"));
            $(".total_transport_cost span").html(Models.number_conversion(calculate_object.total_transport_cost,"e2b"));
            $(".total_commission span").html(Models.number_conversion(calculate_object.total_commission,"e2b"));
            $(".total_discount span").html(Models.number_conversion(calculate_object.discount,"e2b"));
            $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
            $(".round_amount span").html(Models.number_conversion(calculate_object.round_amount,"e2b"));
            $(".total_vat span").html(Models.number_conversion(calculate_object.total_vat,"e2b"));

        }
        if (!Models.fast_sale_mode()){
            Models.update_inputs();
        }

        return calculate_object;
    };

    if (!pos){
        $("#page_content").on("keyup paste","#document_form input,#document_edit_form input",function (e) {
            let selectize_parent = $(this).closest(".selectize-control");
            if (!selectize_parent.length){
                return_object.calculation();
            }

        });

        $("#page_content").on("click","#document_form .discount-type button,#document_edit_form .discount-type button",function (e) {
            return_object.calculation();
        });
    }

    return return_object;
};

Models.transfer_bill_calculation = function ($scope,items=[],full_data=false) {
    let return_object = {};
    return_object.calculation = function () {
        let total_transport_cost = 0;
        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;
        let actual_total_price = 0;
        $(".service-item").each(function () {
            let service_item = $(this);
            let item_info = service_item.data();
            if (item_info.item_id !== "demo_item"){
                let line_total_calculation = Models.transfer_item_line_total_calculation(item_info,$scope,service_item);
                actual_total_price += line_total_calculation.line_total;
            }
        });

        // total transport cost
        let transport_cost_calculation = Models.transport_cost_calculation();
        total_transport_cost = transport_cost_calculation.total;

        // grand total
        grand_total = (actual_total_price + total_transport_cost);
        grand_total = Models.amount(grand_total);

        net_payable_amount = grand_total;
        /// action for round figure of net payable amount
        let round_info = Models.round(net_payable_amount);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            grand_total:grand_total,
            actual_total_price:actual_total_price,
            total_transport_cost: total_transport_cost,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
            due_day:0,
            note:"",
        };

        $(".grand_total span").html(Models.number_conversion(calculate_object.grand_total,"e2b"));
        $(".actual_price span").html(Models.number_conversion(calculate_object.actual_total_price,"e2b"));
        $(".total_transport_cost span").html(Models.number_conversion(calculate_object.total_transport_cost,"e2b"));
        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
        $(".round_amount span").html(Models.number_conversion(calculate_object.round_amount,"e2b"));

        Models.update_inputs();
        return calculate_object;
    };

    $("#page_content").on("keyup paste","#document_form input",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();

        }

    });

    return return_object;
};


Models.receipt_calculation = function ($scope) {
    let return_object = {};
    return_object.calculation = function () {
        let net_payable_amount = 0;
        $(".service-item").each(function () {
            let service_item = $(this);
            let item_info = service_item.data();
            let data_item_id = item_info['item_id'];
            let amount = service_item.find("[name='amount[]']").val();
            amount = Models.number_conversion(amount,"b2e");
            net_payable_amount += amount;
        });
        let calculate_object = {
            net_payable_amount:net_payable_amount,
        };
        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
        Models.update_inputs();
        return calculate_object;
    };
    // return_object.calculation();
    $("#page_content").on("keyup paste","#document_form input",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();
        }
    });

    return return_object;
};

Models.invoice_bill_special_items_calculation = function ($scope) {
    let actual_total_price = 0;
    let total_labor_cost = 0;
    let total_commission = 0;
    let total_vat = 0;
    let i = 0;
    $(".special-service-item").each(function () {
        let i_sl = i+1;
        let service_item = $(this);
        let special_item_info = service_item.data();
        let data_item_id = special_item_info['item_id'];
        if (data_item_id !== "demo_item"){
            let line_total_quantity = 0;
            let line_actual_total_price = 0;
            let line_total_vat = 0;
            let line_total_commission = 0;
            let line_total_labor_cost = 0;

            if (data_item_id !== undefined){
                let root_unit_selectize = service_item.find(".document-special-service-unit").get(0).selectize;

                let j = 0;
                service_item.find(".service-item-specification").each(function () {
                    let j_sl = j+1;
                    let specification_element = $(this);
                    let item_id = specification_element.attr("data-id");
                    if (item_id !== undefined){
                        let item_info = Models.filter_in_array(special_item_info.items,{item_id:item_id});
                        if(item_info){
                            let quantity = specification_element.find("[name='sp_item_quantity[]']").val();
                            quantity = Models.number_conversion(quantity,"b2e");
                            let flat_quantity = 0;
                            line_total_quantity += Models.amount(quantity);
                            let rate = item_info.selling_price;
                            if ($scope.doc_type === "bill"){
                                rate = item_info.purchase_price;
                            }
                            let offer_price = item_info.offer_price;
                            if (Number(offer_price)){
                                rate = offer_price;
                            }
                            /// item rate convert by unit
                            let units = item_info.units;
                            let unit_name = root_unit_selectize.getValue();
                            if (unit_name !== ""){
                                let input_unit = Models.filter_in_array(units,{unit_name:unit_name});
                                let item_name = item_info.name;
                                if (input_unit){
                                    rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                                    flat_quantity = Models.amount(Models.item_unit_quantity(quantity,input_unit.id,item_info));
                                }
                                else{
                                    Models.notify("Input unit info not found of "+item_name);
                                }
                            }

                            // actual total price
                            let line_total = quantity*rate;
                            line_total = Models.amount(line_total);
                            line_actual_total_price += line_total;
                            let tooltip_title = "Price: "+ Models.number_conversion(rate);
                            tooltip_title += " x Quantity: " + Models.number_conversion(quantity);
                            tooltip_title += " = Total: " + Models.number_conversion(line_total);
                            specification_element.attr("title",tooltip_title);
                            // labor cost
                            let labor_cost_amount = item_info.sale_labor_cost_amount;
                            let labor_cost_type = item_info.sale_labor_cost_type;
                            if ($scope.doc_type === "bill"){
                                labor_cost_amount = item_info.purchase_labor_cost_amount;
                                labor_cost_type = item_info.purchase_labor_cost_type;
                            }
                            if (labor_cost_type === "percent"){
                                labor_cost_amount = (line_total*labor_cost_amount)/100;
                            }
                            else{
                                labor_cost_amount = flat_quantity * labor_cost_amount;
                            }
                            labor_cost_amount = Models.amount(labor_cost_amount);
                            line_total_labor_cost += labor_cost_amount;

                            // commission
                            let commission_amount = item_info.sale_commission_amount;
                            let commission_type = item_info.sale_commission_type;
                            if ($scope.doc_type === "bill"){
                                commission_amount = item_info.purchase_commission_amount;
                                commission_type = item_info.purchase_commission_type;
                            }
                            if (commission_type === "percent"){
                                commission_amount = (line_total*commission_amount)/100;
                            }
                            else{
                                commission_amount = flat_quantity * commission_amount;
                            }
                            commission_amount = Models.amount(commission_amount);
                            line_total_commission += commission_amount;

                            // vat
                            let vat_amount = item_info.vat_amount;
                            let vat_type = item_info.vat_type;
                            if (vat_type === "percent"){
                                vat_amount = (line_total*vat_amount)/100;
                            }
                            vat_amount = Models.amount(vat_amount);
                            line_total_vat += vat_amount;
                        }
                        else{
                            Models.notify(j_sl+" no. item specification empty of "+i_sl+" no. row");
                        }
                    }
                    else{
                        Models.notify(j_sl+" no. item_id undefined of "+i_sl+" no. row");
                    }
                    j++;

                });

            }
            actual_total_price += line_actual_total_price;
            total_labor_cost += line_total_labor_cost;
            total_commission += line_total_commission;
            total_vat += line_total_vat;
            service_item.find("[name='special_item_vat[]']").val(Models.number_conversion(line_total_vat,"e2b"));
            service_item.find("[name='special_item_total[]']").val(Models.number_conversion(line_actual_total_price,"e2b"));
            service_item.find("[name='special_item_commission[]']").val(Models.number_conversion(line_total_commission,"e2b"));
            service_item.find("[name='special_item_total_quantity[]']").val(Models.number_conversion(line_total_quantity,"e2b"));
            i++;
        }


    });

    let calculate_object = {
        actual_total_price:actual_total_price,
        total_labor_cost: total_labor_cost,
        total_commission: total_commission,
        total_vat:total_vat,

    };
    return calculate_object;
};

Models.demo_item = function () {
    let item = {
        active: "1",
        barcode: "",
        branch_id: "",
        category: "0",
        code: "",
        default_unit_id: "0",
        id: "0",
        image: "static/app/assets/img/default/item.png",
        item_id: "demo_item",
        name: "",
        notification_amount: "0",
        notification_switch: "0",
        offer_price: "0",
        preview_unit_id: "0",
        purchase_commission_amount: "0",
        purchase_commission_type: "flat",
        purchase_labor_cost_amount: "0",
        purchase_labor_cost_type: "flat",
        purchase_price: "0",
        sale_commission_amount: "0",
        sale_commission_type: "flat",
        sale_labor_cost_amount: "0",
        sale_labor_cost_type: "flat",
        selling_price: "0",
        time: "",
        vat_amount: "0",
        average_rate: "0",
        vat_type: "flat",
        units:[],

    };
    return item;
};

Models.demo_special_item = function () {
    let item = {
        active: "1",
        id: "15",
        item_id:"",
        items:[],
        member_id: "",
        name:"",
        time: "",
        units:""
    };
    return item;
};

Models.estimate_bonus_quantity = function (bonus_quantities,amount) {
    /// get all number in array of bonus minimum quantities
    amount = Number(amount);
    let minimum_list = [];
    for (let minimum_info of bonus_quantities){
        minimum_list.push(Number(minimum_info.minimum));
    }
    let sort_minimum_list = minimum_list.sort(function (a,b) {
        return b-a;
    });
    let estimate_number = 0;
    for (let current_number of sort_minimum_list){
        if (current_number <= amount){
            estimate_number = current_number;
            break;
        }
    }
    if (estimate_number){
        /// find out the estimate number info
        let info = Models.custom_filter(bonus_quantities,"minimum",estimate_number.toString());
        if (info !== undefined){
            return Number(info.bonus);
        }
    }
    return 0;
};

Models.get_document = function ($http,$scope,document_id,call_back,extra_data={},document_type_option=null) {
    let other = {
        data:extra_data
    };
    if (!document_type_option){
        document_type_option = $scope.document_sub_type;
    }
    Models.request_sender($http,"get","get_document",function (data) {
        call_back(data);
    },["'"+document_id+"'","'"+document_type_option+"'","'"+$scope.doc_type+"'"],other);
};

Models.get_invoice_last_info = function ($http,$rootScope,call_back) {
    if ($rootScope.invoice_last_update !== undefined){
        call_back($rootScope.invoice_last_update);
    }
    else{
        Models.request_sender($http,"get","invoice_last_update",function (data) {
            $rootScope.invoice_last_update = data;
            call_back(data);
        });
    }
};
Models.last_invoice_value = function ($rootScope,type) {
    let result = "";
    if($rootScope.invoice_last_update !== undefined){
        result = $rootScope.invoice_last_update[type];
    }
    return result;
};
Models.scroll_by_document_service = function (element) {
    //first check this element is  object of selectize
    let selectize_wraper = element.$wrapper;
    let service_item_element = "";
    if (selectize_wraper !== undefined){
        service_item_element = selectize_wraper;
    }
    else{
        service_item_element = element;
    }
    let content_element = $(".header_double_height .md-card-single .md-card-content");
    //http://demos.flesler.com/jquery/scrollTo/
    //(where,animation duration,animation_object)
    content_element.scrollTo(service_item_element,150);
};
Models.empty_service_item = function () {
    let result = false;
    $(".service-item").each(function () {
        $(this).find("input,textarea").each(function () {
            let value = "";
            let selectize_parent = $(this).closest(".selectize-control");
            if (selectize_parent.length){
                let select_element = selectize_parent.prev("select,input");
                value = select_element.val();
                if (value === ""){
                    let instance = select_element.get(0).selectize;
                    instance.focus();
                    Models.scroll_by_document_service(instance);
                }
            }
            else{
                value = $(this).val();
                if (value === ""){
                    $(this).focus();
                    Models.scroll_by_document_service($(this).closest(".service-item"));
                }
            }
            if (value === ""){
                result = true;
            }

        });
    });
    return result;
};
Models.payment_details_switch = function (type_name,reconciliation_required=false) {
    let reconciliation_box = $(".reconciliation-box");
    let reconciliation = $(".reconciliation");
    let bank_details = $(".bank-details");
    let payment_switch = {
        init:function (type_name) {
            let that = this;
            let bank_reconciliation_checkbox = $(".bank_reconciliation,#bank_reconciliation");

            this.all_off();

            if (type_name !== "cash" && type_name !== "" ){
                this.bank_details_on();
                if (reconciliation_required){
                    that.reconciliation_on();
                    bank_reconciliation_checkbox.iCheck("check");
                }
            }

            /// for bank reconciliation
            bank_reconciliation_checkbox.on("ifChecked",function () {
                that.reconciliation_on();
            });
            bank_reconciliation_checkbox.on("ifUnchecked",function () {
                that.reconciliation_off();
            });


        },
        all_off:function () {
            this.reconciliation_box_off();
            this.reconciliation_off();
        },
        reconciliation_box_off:function () {
            reconciliation_box.addClass("uk-hidden");
            Models.dropdown_size_adjustment();
        },
        reconciliation_off:function () {
            reconciliation.addClass("uk-hidden");
            Models.dropdown_size_adjustment();
        },
        bank_details_off:function () {
            bank_details.addClass("uk-hidden");
            Models.dropdown_size_adjustment();
        },

        bank_details_on:function () {
            this.all_off();
            reconciliation_box.removeClass("uk-hidden");
            bank_details.removeClass("uk-hidden");
            Models.dropdown_size_adjustment();
        },

        reconciliation_on:function () {
            reconciliation.removeClass("uk-hidden");
            altair_uikit.reinitialize_grid_margin();
            Models.dropdown_size_adjustment();
        },

    };
    payment_switch.init(type_name);

};
Models.document_payment_status = function (info={}) {
    let status = "unpaid";
    let default_info = {
        net_payable_amount:0,
        total_paid_amount: 0
    };
    Object.assign(default_info,info);
    let net_payable_amount = Number(default_info.net_payable_amount);
    let total_paid_amount = Number(default_info.total_paid_amount);

    if (total_paid_amount < net_payable_amount && total_paid_amount !== 0){
        status = "partial_paid";
    }
    else if(total_paid_amount === net_payable_amount){
        status = "paid";
    }
    else if (total_paid_amount === 0){
        status = "unpaid";
    }

    return status;
};
Models.payment_status_name = function(status_label){
    let result = "Unpaid";
    if (status_label === "paid"){
        result = "Paid";
    }
    else if(status_label === "partial_paid"){
        result = "Partial paid";
    }
    return result;
};

Models.recognition_status_name = function(status_label){
    let result = "Pending";
    if (status_label === "done"){
        result = "Done";
    }
    else if(status_label === "canceled"){
        result = "Canceled";
    }
    return result;
};


Models.delivery_status_name = function(status_label){
    let result = "Undelivered";
    if (status_label === "delivered"){
        result = "Delivered";
    }
    else if(status_label === "partial_delivered"){
        result = "Partial delivered";
    }
    else if(status_label === "canceled"){
        result = "Canceled";
    }


    return result;
};


Models.payment_status_class = function(status_label){
    let result = "uk-badge-danger";
    if (status_label == "1"){
        result = "uk-badge-success";
    }
    else if(status_label == 2){
        result = "uk-badge-warning";
    }
    return result;
};
Models.requisition_status_class = function(status_label){
    let result = "uk-badge-danger";
    if (status_label == "1"){
        result = "uk-badge-success";
    }
    else if(status_label == 2){
        result = "uk-badge-warning";
    }
    return result;
};


Models.delivery_status_class = function(status_code){
    let result = "uk-badge-danger";
    if (status_code == 1){
        result = "uk-badge-success";
    }
    else if(status_code == 2){
        result = "uk-badge-warning";
    }
    else if(status_code == 3){
        result = "uk-badge-info";
    }

    return result;
};
Models.get_document_status_list = function ($rootScope) {
    let result = {};
    if ($rootScope.basic_info !== undefined){
        if ($rootScope.basic_info.document_status_list !== undefined){
            result = $rootScope.basic_info.document_status_list;
        }
    }
    return result;
};

Models.get_payment_status = function($rootScope,status_code){
    let list = Models.get_document_status_list($rootScope);
    list = list.payment || [];
    return list[status_code] || '';
};
Models.get_requisition_status = function($rootScope,status_code){
    let list = Models.get_document_status_list($rootScope);
    list = list.requisition || [];
    return list[status_code] || '';
};

Models.get_delivery_status = function($rootScope,status_code){
    let list = Models.get_document_status_list($rootScope);
    list = list.delivery || [];
    return list[status_code] || '';
};



Models.remove_badge_class = function(element){
    $(element).removeClass("uk-badge-danger uk-badge-warning uk-badge-success");
};
Models.sale_return_calculate = function () {
    let return_object = {};
    return_object.calculation = function () {
        let policy_reduce_field = $("[name='policy_reduce']");
        let policy_reduce = policy_reduce_field.val();
        policy_reduce = Models.number_conversion(policy_reduce,"b2e");

        let grand_total = 0;
        let total_policy_reduce = 0;
        let net_payable_amount = 0;
        let total_fine = 0;

        $(".service-item").each(function () {
            let this_service = $(this);
            let quantity_field = this_service.find(".return-quantity");
            let before_quantity_field = this_service.find("[name='before_quantity[]']");
            let rate_field = this_service.find("[name='rate[]']");
            let total_field = this_service.find("[name='total[]']");
            let quantity = quantity_field.val();
            quantity = Models.number_conversion(quantity,"b2e");
            let before_quantity = before_quantity_field.val();
            before_quantity = Models.number_conversion(before_quantity,"b2e");
            if (quantity > before_quantity){
                quantity_field.val(Models.number_conversion(before_quantity,"e2b"));
                quantity = before_quantity;
                Models.notify("Quantity not more that " + before_quantity);
            }
            let rate = rate_field.val();
            rate = Models.number_conversion(rate,"b2e");
            let line_total = quantity * rate;
            line_total = Models.amount(line_total);
            total_field.val(Models.number_conversion(line_total));
            grand_total += line_total;
        });
        total_policy_reduce = (grand_total * policy_reduce) / 100;
        total_policy_reduce = Models.amount(total_policy_reduce);
        net_payable_amount = grand_total - total_policy_reduce;
        let round_amount = Models.round(net_payable_amount);
        net_payable_amount = round_amount.amount;
        let total_object = {
            total_policy_reduce:total_policy_reduce,
            grand_total:grand_total,
            net_payable_amount:net_payable_amount
        };
        $(".grand_total span").html(Models.number_conversion(total_object.grand_total));
        $(".net_payable_amount span").html(Models.number_conversion(total_object.net_payable_amount));
        $(".total_policy_reduce span").html(Models.number_conversion(total_object.total_policy_reduce));
        return total_object;
    };

    $("#page_content").on("keyup",".return-quantity,[name='policy_reduce']",function () {
        let l = return_object.calculation();
        // console.log(l);
    });
    return return_object;

};
Models.cancel_calculation = function ($scope,items=[],full_data=false) {
    let return_object = {};
    let document_info = $('#document_edit_form').data();

    return_object.calculation = function () {
        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;
        let actual_total_price = 0;
        let total_policy_reduce = 0;
        let total_fine = 0;

        if (document_info.items !== undefined){
            let items = document_info.items;

            $(".decision-row").each(function () {
                let service_item = $(this);
                let checkbox = service_item.find("[type='checkbox']");
                let branch_item_id = checkbox.attr("data-item-id");
                let check_status = checkbox.prop("checked");
                let item_info = Models.filter_in_array(items,{branch_item_id:branch_item_id});
                if (item_info && check_status){
                    let next_change_row = service_item.next(".change-row");
                    let rate = item_info.rate;
                    let quantity = next_change_row.find("[name='quantity[]']").val();

                    let line_total = rate * quantity;
                    actual_total_price += line_total;
                    next_change_row.find("[name='total']").val(line_total);
                }
            });
        }
        else{
            Models.notify("Items data undefined in preview element");
        }

        let policy_reduce_field = $("[name='policy_reduce']");
        let policy_reduce = policy_reduce_field.val();
        policy_reduce = Models.number_conversion(policy_reduce,"b2e");


        // grand total
        grand_total = actual_total_price;
        grand_total = Models.amount(grand_total);

        total_policy_reduce = (grand_total * policy_reduce) / 100;
        total_policy_reduce = Models.amount(total_policy_reduce);
        grand_total = grand_total - total_policy_reduce;

        /// action for round figure of net payable amount
        let round_info = Models.round(grand_total);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            grand_total:grand_total,
            total_policy_reduce:total_policy_reduce,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
            due_day:0,
            note:"",
        };

        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
        $(".round_amount span").html(Models.number_conversion(calculate_object.round_amount,"e2b"));

        Models.update_inputs();
        return calculate_object;
    };

    $("#page_content").on("keyup paste","#document_edit_form input",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();
        }
    });

    $("#page_content").on("keyup paste","[name='quantity[]']",function () {

        if (document_info.items !== undefined) {
            let items = document_info.items;
            let row_elem = $(this).closest(".change-row");
            let prev_row= row_elem.prev("tr");
            let checkbox = prev_row.find("[type='checkbox']");
            let branch_item_id = checkbox.attr("data-item-id");
            let item_info = Models.filter_in_array(items,{branch_item_id:branch_item_id});

            if (item_info){
                let before_quantity = item_info.selected_unit_undelivered_quantity || item_info.selected_unit_returnable_quantity;
                let current_quantity = $(this).val();
                if (current_quantity > before_quantity){
                    Models.notify("Not more thant "+before_quantity +" of "+item_info.name);
                    $(this).val(before_quantity);
                }
                else if (current_quantity < 1 && current_quantity !== ''){
                    Models.notify("Minimum 1"+" of "+item_info.name);
                    $(this).val(1);
                }

            }
        }


    });

    return return_object;
};

Models.return_calculation = function ($scope,items=[],full_data=false) {
    let return_object = {};
    let document_info = $('#document_edit_form').data();

    return_object.calculation = function () {
        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;
        let actual_total_price = 0;
        let total_policy_reduce = 0;
        let total_fine = 0;

        $(".service-item").each(function () {
            let service_item = $(this);
            let challan_selectize = Models.get_selectize_instance(service_item.find(".challan-id-selectize"));
            if (challan_selectize){
                let options = Models.get_list_from_selectize(challan_selectize);
                let document = Models.filter_in_array(options,{document_id:challan_selectize.getValue()});
                if (document){
                    let rate = document.rate;
                    let quantity = Number(service_item.find("[name='quantity[]']").val());
                    if (quantity > document.selected_unit_adjustable_quantity){
                        Models.notify("Too more adjustment");
                        service_item.find("[name='quantity[]']").val(0);
                        service_item.find("[name='quantity[]']").keyup();
                        quantity = 0;

                    }

                    let line_total = rate * quantity;
                    actual_total_price += line_total;
                    service_item.find("[name='total[]']").val(line_total);
                }

            }

        });

        let policy_reduce_field = $("[name='policy_reduce']");
        let policy_reduce = policy_reduce_field.val();
        policy_reduce = Models.number_conversion(policy_reduce,"b2e");


        // grand total
        grand_total = actual_total_price;
        grand_total = Models.amount(grand_total);

        total_policy_reduce = (grand_total * policy_reduce) / 100;
        total_policy_reduce = Models.amount(total_policy_reduce);
        grand_total = grand_total - total_policy_reduce;

        /// action for round figure of net payable amount
        let round_info = Models.round(grand_total);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            grand_total:grand_total,
            total_policy_reduce:total_policy_reduce,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
            due_day:0,
            note:"",
        };

        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
        $(".round_amount span").html(Models.number_conversion(calculate_object.round_amount,"e2b"));

        Models.update_inputs();
        return calculate_object;
    };

    $("#page_content").on("keyup paste","#document_edit_form input",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();
        }
    });

    $("#page_content").on("keyup paste","[name='quantity[]']",function () {
        return_object.calculation();
    });

    return return_object;
};

Models.change_calculation = function ($scope,items=[],full_data=false) {
    let return_object = {};
    let document_info = $('#document_edit_form').data();

    return_object.calculation = function () {
        let grand_total = 0;
        let net_payable_amount = 0;
        let round_amount = 0;
        let change_in_actual_total_price = 0;
        let change_out_actual_total_price = 0;

        $(".service-item").each(function () {
            let service_item = $(this);
            let challan_selectize = Models.get_selectize_instance(service_item.find(".challan-id-selectize"));
            if (challan_selectize){
                let options = Models.get_list_from_selectize(challan_selectize);
                let document = Models.filter_in_array(options,{document_id:challan_selectize.getValue()});
                if (document){
                    let change_in_rate = document.rate;
                    let change_in_quantity = Number(service_item.find("[name='change_in_quantity[]']").val());
                    if (change_in_quantity > document.selected_unit_adjustable_quantity){
                        Models.notify("Too more adjustment");
                        service_item.find("[name='change_in_quantity[]']").val(0);
                        service_item.find("[name='change_in_quantity[]']").keyup();
                        change_in_quantity = 0;
                    }

                    let change_in_line_total = change_in_rate * change_in_quantity;

                    change_in_actual_total_price += change_in_line_total;
                    service_item.find("[name='change_in_total[]']").val(change_in_line_total);

                    let change_out_rate = service_item.find("[name='change_out_rate[]']").val();
                    let change_out_quantity = service_item.find("[name='change_out_quantity[]']").val();

                    let change_out_line_total = change_out_rate * change_out_quantity;
                    change_out_actual_total_price += change_out_line_total;
                    service_item.find("[name='change_out_total[]']").val(change_out_line_total);


                }

            }

        });


        // grand total
        grand_total = change_in_actual_total_price - change_out_actual_total_price;
        grand_total = Models.amount(grand_total);

        /// action for round figure of net payable amount
        let round_info = Models.round(grand_total);
        round_amount = round_info.round_amount;
        net_payable_amount = round_info.amount;
        let calculate_object = {
            change_in_total:change_in_actual_total_price,
            change_out_total:change_out_actual_total_price,
            grand_total:grand_total,
            net_payable_amount:net_payable_amount,
            round_amount:round_amount,
        };

        $(".net_payable_amount span").html(Models.number_conversion(calculate_object.net_payable_amount,"e2b"));
        $(".round_amount span").html(Models.number_conversion(calculate_object.round_amount,"e2b"));

        Models.update_inputs();
        return calculate_object;
    };

    $("#page_content").on("keyup paste","#document_edit_form input",function (e) {
        let selectize_parent = $(this).closest(".selectize-control");
        if (!selectize_parent.length){
            return_object.calculation();
        }
    });

    $("#page_content").on("keyup paste","[name='change_in_quantity[]'],[name='change_out_quantity[]'],[name='change_out_rate[]']",function () {
        return_object.calculation();
    });

    return return_object;
};

Models.update_user_wise_data = function ($rootScope,user_id,user_wise_data,call_back=function () {}) {
    Models.get_document_save_users($rootScope,function (users) {

        let index_of_user = Models.index_number(users,"user_id",user_id);
        if (index_of_user !== -1){
            let user_info = Models.filter_in_array(users,{user_id:user_id});
            if (user_info){
                let before_user_wise_data = user_info.user_wise_data;
                for (let item of user_wise_data){
                    let item_id = item.item_id;
                    let exist_item = Models.filter_in_array(before_user_wise_data,{item_id:item_id});
                    if (exist_item){
                        let index_of_exist_item = Models.index_number(before_user_wise_data,"item_id",item_id);
                        if (index_of_exist_item !== -1){
                            $rootScope.document_save_users[index_of_user].user_wise_data[index_of_exist_item] = item;
                        }
                    }
                    else{
                        $rootScope.document_save_users[index_of_user].user_wise_data.push(item);
                    }

                }
            }
        }
        call_back();
    });
};
Models.payment_selectize = function($http,$rootScope,options={}){
    let default_options = {
        onInitialize:function () {

        }
    };

    Object.assign(default_options,options);

    if (Models.connection){
        $(".reconciliation-box").removeClass("hidden");
    }
    else{
        $(".reconciliation-box").addClass("hidden");
    }

    Models.custom_selectize(".payment-method-selectize",{
        onInitialize: function () {
            let instance = this;
            Models.get_bank_cashes($http,$rootScope,function (bank_cashes) {
                for (let bank of bank_cashes){
                    bank.label = bank.name;
                    bank.value = bank.id;
                    bank.account_number = bank.description;
                    if (bank.bank_type === "cash"){
                        bank.account_number = "";
                    }
                    instance.addOption(bank);
                }

                altair_uikit.reinitialize_grid_margin();
                Models.init_requirement();
                altair_md.checkbox_radio();
                default_options.onInitialize(instance);
            })

        },
        onChange:function (value) {
            let payment_form = $(this).closest(".payment-form");
            let bank_reconciliation_checkbox = payment_form.find("#bank_reconciliation");
            bank_reconciliation_checkbox.iCheck("uncheck");
            let reconciliation_required = false;

            let bank_id_selectize = this;
            let options = Models.get_list_from_selectize(bank_id_selectize);
            let bank_id = bank_id_selectize.getValue();
            // get this bank info
            let bank_info = Models.custom_filter(options,"value",bank_id);
            let type_name = "";
            if (bank_info !== undefined){
                type_name = bank_info.bank_type;
            }

            Models.payment_details_switch(type_name,reconciliation_required);

        },
        render: {
            option: function(data, escape) {
                return  '<div class="option">' +
                    '' + escape(data.name) +
                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                    '</div>';
            },
            item: function(data, escape) {
                return '<div class="item">' +
                    '' + escape(data.name) +
                    '<span class="uk-display-block account-number">' + escape(data.account_number) + '</span>' +
                    '</div>';
            }
        },
    });
};
Models.payment_form = function (payment_form_element,$http,$scope) {
    let $rootScope = $scope.root;
    /// document payment details
    let form_parent = $(".payment-form").length ? $(".payment-form") : $(payment_form_element);

    $("#document_preview .payment-button").click(function (e) {
        e.stopPropagation();

        if (form_parent.hasClass("uk-hidden")){
            form_parent.removeClass("uk-hidden");

            let preview_element = $("#document_preview");
            let data = preview_element.data();
            let payment_amount = data.payment_amount;


            let payment_template = $("#payment_form_template").html();

            if (payment_template !== undefined){
                form_parent.html(Models.compiler(payment_template,{
                    payment_amount:data.payment_amount,
                    payment_switch:data.payment_switch,
                    bank_reconciliation:data.bank_reconciliation,
                    bank_reconciliation_type:data.bank_reconciliation_type,
                    document_type_option:data.document_type_option,
                    advance_payment_adjustment:data.document_type_option === '29' || data.document_type_option === '30',
                }));


            }

            if (!Number(data.bank_reconciliation)){
                Models.payment_selectize($http,$rootScope,{
                    onInitialize:function (instance) {
                        let user_bank = Models.user_setting_by_key('payment_method',$rootScope);
                        if (user_bank === ""){
                            let options = Models.get_list_from_selectize(instance);
                            if (options.length){
                                instance.setValue(options[0].value);
                            }
                        }
                        else{
                            instance.setValue(user_bank);
                        }
                    }
                });



            }
        }
        else{
            form_parent.addClass("uk-hidden");
        }

    });
    $("#document_preview").on("click",".payment-form-cancel",function (e) {
        e.stopPropagation();
        form_parent.addClass("uk-hidden");
    });

    $("#page_content").on("submit",".payment-form form",function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        let this_form = this;
        let preview_element = $("#document_preview");
        let document_id = preview_element.data().document_id;
        let payment_amount = preview_element.data().payment_amount;
        payment_amount = Number(payment_amount);
        let input_amount = $(".payment-form [name='amount']").val();
        input_amount = Number(input_amount);
        if (input_amount > payment_amount){
            Models.notify("Amount not more than "+ payment_amount);
            return;
        }
        else if(input_amount <= 0){
            Models.notify("Amount not less than 0");
            return;
        }

        Models.confirm(function () {
            let other = {
                form_name: this_form,
                data: {
                    document_id: document_id,
                    document_type:$scope.doc_type,
                    document_sub_type: $scope.document_sub_type
                }
            };
            if ($scope.customer_payments){
                other.data.customer_payments = true;
            }
            if ($scope.from_main_db){
                other.data.from_main_db = true;
            }
            if ($scope.public_view){
                other.data.public_view = true;
            }

            $scope.rootScope = $rootScope;
            Models.request_sender($http,"post","payment",function (data) {
                if (data.status){
                    $rootScope.basic_info.user_settings.payment_method = data.bank_id;
                    if ($scope.public_view){
                        altair_documents.open_document($http,$scope,document_id);
                    }
                    else{
                        $("[data-document-id="+document_id+"]").eq(0).trigger("click");
                    }


                    Models.notify("Done");
                    if (data.payment_status !== undefined){
                        let payment_status = data.payment_status;
                        let color_class = Models.payment_status_class(payment_status);
                        let status_name = Models.get_payment_status($scope.root,payment_status);
                        let status_element = $("[data-document-id="+document_id+"]").find(".payment-status");
                        Models.remove_badge_class(status_element);
                        status_element.addClass(color_class).text(status_name);

                    }

                }
                else{
                    Models.notify("Payment failed");
                }

            },[],other,$scope);
        })
    });
};
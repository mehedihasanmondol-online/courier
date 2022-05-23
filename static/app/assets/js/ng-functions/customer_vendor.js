Models.customer_vendor_finder = function ($http,$rootScope,options = {}) {
    let default_options = {
        key_name:null,
        parent_ids:[],
        element:".customer-vendor-finder,.user-selector",
        set_first:false,
        user_type:"customer",
        ware_house_types:null,
        sales_person:null,
        create:false,
        initial_load:true,
        shortcut_tooltip:true,
        onChange:function () {

        },
        onInitialize:function () {

        },
        search:function (keyword="",call_back=function () {}) {
            search(this.instance,keyword,function (items) {
                call_back();
            },null,true);
        },
        key_assign:function(key_name){
            if ($rootScope[key_name] === undefined){
                $rootScope[key_name] = {
                    items:[],
                    skip:[]
                };
            }
        },
        instance:null
    };
    Object.assign(default_options,options);
    if ($rootScope[default_options.key_name] === undefined){
        $rootScope[default_options.key_name] = {
            items:[],
            skip:[]
        };
    }

    function search(that,keyword,call_back=function () {},default_user_id=null,refresh=true){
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

        if (default_user_id){
            other.data.user_id = default_user_id;
        }
        if (default_options.ware_house_types){
            other.data.ware_house_types = default_options.ware_house_types;
        }
        if (default_options.ware_house_types){
            other.data.ware_house_types = default_options.ware_house_types;
        }
        if (default_options.sales_person){
            other.data.sales_person = default_options.sales_person;
        }


        Models.request_sender($http,"get","find_customer_vendors",function (response) {
            if (response.find_data !== undefined){
                let key_data = $rootScope[default_options.key_name];
                if (response.limit_action){
                    let skip_data = key_data.skip;
                    let keyword_index = Models.index_number(key_data.skip,"keyword",keyword);
                    if (keyword_index !== -1){
                        skip_data[keyword_index].amount += response.find_data.length;
                    }
                    else{
                        skip_data.push({keyword:keyword,amount:response.find_data.length});
                    }
                }


                key_data.items = key_data.items.concat(response.find_data);

                for (let item of response.find_data){
                    item.label = item.company_name;
                    item.value = item.user_id;
                    that.addOption(item);
                }
                if (refresh){
                    that.refreshOptions();
                }
                call_back(response.find_data);

            }
        },["'"+keyword+"'",skip,"'"+default_options.user_type+"'"],other);
    }

    let selectize_create = function(input) {
        return {
            value: input,
            label: input,
            address_line_1: '',
            english_address: '',
            sales_person_name: '',
            area_name: '',
            user_type: '',
        }
    };
    if (!default_options.create){
        selectize_create = false;
    }
    Models.custom_selectize(default_options.element,{
        create:selectize_create,
        searchField: ['label','alternate_name','english_address','name','sales_person_name','area_name','member_id','bangla_company_name'],
        defaultSearchField:['label','alternate_name'],
        advanceSearchOption:true,

        onChange:function(value){
            default_options.onChange(value,this);
            Models.selectize_height_reinitialized(this);
        },
        onInitialize:function () {
            let that = this;
            default_options.instance = that;
            let default_value = $(that.$input).attr("data-default-value");
            let items  = $rootScope[default_options.key_name].items;
            if (default_options.initial_load){
                if (default_value !== undefined){
                    let filter_default = Models.filter_in_array(items,{user_id:default_value});

                    if (filter_default){
                        filter_default.label = filter_default.company_name;
                        filter_default.value = filter_default.user_id;
                        that.addOption(filter_default);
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
                                that.setValue(items[0].user_id);
                            }
                            default_options.onInitialize(that);
                        },null,false);

                    }
                    else{
                        for (let item of items){
                            item.label = item.company_name;
                            item.value = item.user_id;
                            that.addOption(item);
                        }
                        if (default_options.set_first && items.length){
                            that.setValue(items[0].user_id);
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
                let template = '';
                template += '<div class="option" title="'+escape(data.area_name)+'">';
                template += escape(data.label);
                template += '<span class="uk-display-block select-option-extra">';
                if (data.user_type === "vendor"){
                    template += escape(data.address_line_1);
                }
                else{
                    template += escape(data.english_address) + ' - ' + escape(data.sales_person_name);
                }

                template += '</span>';
                template += '</div>';

                return template;

            },
            item: function(data, escape) {
                let template = '';
                template += '<div class="item" title="'+escape(data.area_name)+'">';
                template += escape(data.label);
                template += '<span class="uk-display-block select-option-extra">';
                if (data.user_type === "vendor"){
                    template += escape(data.address_line_1);
                }
                else{
                    template += escape(data.english_address) + ' - ' + escape(data.sales_person_name);
                }

                template += '</span>';
                template += '</div>';

                return template;

            }
        },
    });
    return default_options;
};

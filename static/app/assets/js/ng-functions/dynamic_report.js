Models.get_dynamic_report_templates = function ($http,$rootScope,call_back) {
    if ($rootScope.dynamic_report_templates !== undefined){
        call_back($rootScope.dynamic_report_templates);
    }
    else{
        Models.request_sender($http,"get","dynamic_report_templates",function (data) {
            if (data.find_data !== undefined){
                let dynamic_report_templates = data.find_data;
                call_back(dynamic_report_templates);
                $rootScope.dynamic_report_templates = dynamic_report_templates;
            }

        });
    }
};

Models.get_report_templates = function ($http,$rootScope,call_back) {
    if ($rootScope.report_templates !== undefined){
        call_back($rootScope.report_templates);
    }
    else{
        Models.request_sender($http,"get","report_templates",function (data) {
            if (data.find_data !== undefined){
                let report_templates = data.find_data;
                call_back(report_templates);
                $rootScope.report_templates = report_templates;
            }

        });
    }
};


Models.dynamic_columns = function(){
    let columns_options = [
        {
            label:"Amount",
            value:"amount"
        },
        {
            label:"DocumentType type",
            value:"document_type"
        },
        {
            label:"DocumentType type option",
            value:"document_type_option"
        },
        {
            label:"Branch",
            value:"branch"
        },
        {
            label:"Source",
            value:"source"
        },
        {
            label:"Time",
            value:"time"
        },

    ];
    return columns_options;
};

Models.report_columns = function(){
    let columns_options = [
        {
            name:"Amount",
            label:"amount"
        },
        {
            name:"Invoice",
            label:"sale_document_id"
        },
        {
            name:"Bill",
            label:"bill_document_id"
        },

        {
            name:"Receipt",
            label:"receipt_id"
        },

        {
            name:"Date",
            label:"time"
        },
        {
            name:"Customer",
            label:"customer_name"
        },
        {
            name:"Collection",
            label:"collection"
        },
        {
            name:"Payment",
            label:"payment"
        },

        {
            name:"Due",
            label:"due"
        },
        {
            name:"Source",
            label:"receipt_sources"
        },
        {
            name:"Source",
            label:"trail_source"
        },

        {
            name:"Bank cash",
            label:"bank_names"
        },
        {
            name:"Transaction number",
            label:"transaction_numbers"
        },
        {
            name:"Debit",
            label:"debit_amount"
        },
        {
            name:"Credit",
            label:"credit_amount"
        },










    ];
    return columns_options;
};
Models.report_column_name = function(label){
    let name = "";
    let filter = Models.filter_in_array(Models.report_columns(),{label:label});
    if (filter){
        name = filter.name;
    }
    else{
        Models.notify("column name undefined of : "+label);
    }
    return name;
};


Models.dynamic_report_manager = function ($http,$rootScope,$timeout,template_data=[]) {
    $timeout(function () {
        Models.init_requirement();
        let columns_options = Models.dynamic_columns();
        // first stage account sources of root
        let stage_data = {
            params:[
                {
                    stage_name:"First stage",
                    stage_label:"first_stage",
                    param_id: "f", /// root id none/null/0
                    param_name: "First stage"
                }
            ]
        };
        let template = $(".stage-template").html();
        if (template !== undefined) {
            template = Models.compiler(template, stage_data);
            $(".root-stage").html(template);
            setTimeout(function () {
                // reinitialize uikit margin
                altair_uikit.reinitialize_grid_margin();
            }, 290);
        }

        Models.custom_selectize(".first_stage",{
            plugins: {
                'remove_button': {
                    label: ''
                }
            },
            onInitialize:function () {
                let instance = this;
                Models.get_account_source_parents($http,$rootScope,function (data) {

                    for (let item of data){
                        item.label = item.name;
                        item.value = item.id;
                        instance.addOption(item);
                    }
                    /// assign before data first stage
                    let filter_stage = Models.filter_in_array(template_data,{stage_name:"first_stage"},true);
                    for (let stage of filter_stage){
                        let stage_params = stage.stage_params;
                        let stage_name = stage.stage_name;
                        let stage_parent = stage.stage_parent;
                        let stage_line_total_switch = stage.line_total;
                        let stage_data_show_switch = stage.data_show;
                        let stage_equation_name = stage.equation_name;
                        let stage_equation_rule = stage.equation_rule;
                        let stage_columns = stage.columns;
                        let selector = $("[name='stage["+stage_name+"]["+stage_parent+"][]']");
                        if (selector.length){
                            let stage_dropdown = selector.closest(".uk-input-group").find(".uk-button-dropdown");
                            let data_show_element = stage_dropdown.find(".data-show-switch");
                            let line_total_element = stage_dropdown.find(".line-total-switch");
                            let equation_name_element = stage_dropdown.find(".equation-name");
                            let equation_rule_element = stage_dropdown.find(".equation-rule");
                            let columns_element = stage_dropdown.find(".columns");
                            if (Number(stage_data_show_switch)) {
                                data_show_element.prop("checked",true);
                            }
                            if (Number(stage_line_total_switch)) {
                                line_total_element.prop("checked",true);
                            }
                            equation_name_element.val(stage_equation_name);
                            /// set stage before values
                            let stage_selectize = selector.get(0).selectize;
                            for (let param of stage_params){
                                stage_selectize.addItem(param);
                            }

                            // set equation rule values
                            if (equation_rule_element.length){
                                let rule_selectize = equation_rule_element.get(0).selectize;
                                let rule_options = Models.get_list_from_selectize(rule_selectize);
                                for(let rule of stage_equation_rule){
                                    let check_exist = Models.filter_in_array(rule_options,{value:rule});
                                    if (!check_exist){
                                        rule_selectize.addOption({
                                            label: rule,
                                            value:rule
                                        });
                                    }
                                    rule_selectize.addItem(rule);
                                }
                            }
                            // set columns values
                            if (columns_element.length){
                                let columns_selectize = columns_element.get(0).selectize;
                                for(let column of stage_columns){
                                    columns_selectize.addItem(column);
                                }
                            }

                        }
                    }
                });
                Models.custom_selectize(".equation-rule",{
                    create: function(input) {
                        return {
                            value: input,
                            label: input
                        }
                    },
                });
                Models.custom_selectize(".columns",{
                    options:columns_options
                });

            },
            onChange:function (values) {
                let this_element = $(this.$input);
                let parent_element = this_element.closest(".uk-width-medium-1-1");
                let child_stage = parent_element.find(".child-stage");
                child_stage.empty();
                let params_data = Models.get_list_from_selectize(this);
                let advance_selectize = this_element.closest(".uk-input-group").find(".equation-rule").get(0).selectize;
                if (advance_selectize !==  undefined){
                    advance_selectize.clearOptions();
                    if (values){
                        for (let id of values){
                            let filter = Models.filter_in_array(params_data,{id:id});
                            if (filter){
                                advance_selectize.addOption(filter);
                            }

                        }
                    }

                }
                let params = [];
                let sl = 1;
                let stage_label = "second_stage";
                if (values){
                    for (let id of values){
                        let param_info = Models.filter_in_array(params_data,{id:id});
                        if (param_info){
                            params.push({
                                stage_name:"Second stage",
                                stage_label:stage_label,
                                param_id: id,
                                param_name: param_info.name
                            });
                        }
                        else{
                            Models.notify("Param info undefined of "+ sl);
                        }
                        sl++;
                    }
                    let stage_data = {
                        params:params
                    };
                    let template = $(".stage-template").html();
                    if (template !== undefined){
                        template = Models.compiler(template,stage_data);
                        child_stage.html(template);
                        setTimeout(function() {
                            // reinitialize uikit margin
                            altair_uikit.reinitialize_grid_margin();
                        },290);
                        // second stage accounts childes
                        Models.custom_selectize("."+stage_label,{
                            plugins: {
                                'remove_button': {
                                    label: ''
                                }
                            },
                            onInitialize:function () {
                                let instance = this;
                                let this_element = $(this.$input);
                                let parent_id = this_element.attr("data-id");

                                Models.init_requirement();
                                Models.request_sender($http,"get","account_source_childes",function (response) {
                                    if (response.find_data !== undefined){
                                        for (let item of response.find_data){
                                            item.label = item.name;
                                            item.value = item.id;
                                            instance.addOption(item);
                                        }
                                        /// assign before data second stage
                                        let filter_stage = Models.filter_in_array(template_data,{stage_name:"second_stage"},true);
                                        for (let stage of filter_stage){
                                            let stage_params = stage.stage_params;
                                            let stage_name = stage.stage_name;
                                            let stage_parent = stage.stage_parent;
                                            let stage_line_total_switch = stage.line_total;
                                            let stage_data_show_switch = stage.data_show;
                                            let stage_equation_name = stage.equation_name;
                                            let stage_equation_rule = stage.equation_rule;
                                            let stage_columns = stage.columns;
                                            let selector = $("[name='stage["+stage_name+"]["+stage_parent+"][]']");
                                            if (selector.length){
                                                let stage_dropdown = selector.closest(".uk-input-group").find(".uk-button-dropdown");
                                                let data_show_element = stage_dropdown.find(".data-show-switch");
                                                let line_total_element = stage_dropdown.find(".line-total-switch");
                                                let equation_name_element = stage_dropdown.find(".equation-name");
                                                let equation_rule_element = stage_dropdown.find(".equation-rule");
                                                let columns_element = stage_dropdown.find(".columns");
                                                if (Number(stage_data_show_switch)) {
                                                    data_show_element.prop("checked",true);
                                                }
                                                if (Number(stage_line_total_switch)) {
                                                    line_total_element.prop("checked",true);
                                                }
                                                equation_name_element.val(stage_equation_name);
                                                /// set stage before values
                                                let stage_selectize = selector.get(0).selectize;
                                                for (let param of stage_params){
                                                    stage_selectize.addItem(param);
                                                }

                                                // set equation rule values
                                                if (equation_rule_element.length){
                                                    let rule_selectize = equation_rule_element.get(0).selectize;
                                                    let rule_options = Models.get_list_from_selectize(rule_selectize);
                                                    for(let rule of stage_equation_rule){
                                                        let check_exist = Models.filter_in_array(rule_options,{value:rule});
                                                        if (!check_exist){
                                                            rule_selectize.addOption({
                                                                label: rule,
                                                                value:rule
                                                            });
                                                        }
                                                        rule_selectize.addItem(rule);
                                                    }
                                                }
                                                // set columns values
                                                if (columns_element.length){
                                                    let columns_selectize = columns_element.get(0).selectize;
                                                    for(let column of stage_columns){
                                                        columns_selectize.addItem(column);
                                                    }
                                                }

                                            }
                                        }
                                    }
                                },["'"+parent_id+"'"]);

                                Models.custom_selectize(".equation-rule",{
                                    create: function(input) {
                                        return {
                                            value: input,
                                            label: input
                                        }
                                    },
                                });
                                Models.custom_selectize(".columns",{
                                    options:columns_options
                                });

                            },
                            onChange:function (values) {
                                let this_element = $(this.$input);
                                let parent_element = this_element.closest(".uk-width-medium-1-1");
                                let child_stage = parent_element.find(".child-stage");
                                child_stage.empty();
                                let params = [];
                                let params_data = Models.get_list_from_selectize(this);
                                let advance_selectize = this_element.closest(".uk-input-group").find(".equation-rule").get(0).selectize;
                                if (advance_selectize !==  undefined){
                                    advance_selectize.clearOptions();
                                    if (values){
                                        for (let id of values){
                                            let filter = Models.filter_in_array(params_data,{id:id});
                                            if (filter){
                                                advance_selectize.addOption(filter);
                                            }

                                        }
                                    }
                                }
                                let sl = 1;
                                let stage_label = "third_stage";
                                if (values) {
                                    for (let id of values) {
                                        let param_info = Models.filter_in_array(params_data, {id: id});
                                        if (param_info) {
                                            params.push({
                                                stage_name: "Third stage",
                                                stage_label: stage_label,
                                                param_id: id,
                                                param_name: param_info.name
                                            });
                                        } else {
                                            Models.notify("Param info undefined of " + sl);
                                        }
                                        sl++;
                                    }
                                    let stage_data = {
                                        params: params
                                    };
                                    let template = $(".stage-template").html();
                                    if (template !== undefined) {
                                        template = Models.compiler(template, stage_data);
                                        child_stage.html(template);
                                        setTimeout(function () {
                                            // reinitialize uikit margin
                                            altair_uikit.reinitialize_grid_margin();
                                        }, 290);

                                        // third stage document source comments
                                        Models.custom_selectize("."+stage_label, {
                                            plugins: {
                                                'remove_button': {
                                                    label: ''
                                                }
                                            },
                                            onInitialize: function () {
                                                let instance = this;
                                                let this_element = $(this.$input);
                                                let parent_id = this_element.attr("data-id");

                                                Models.init_requirement();
                                                Models.request_sender($http, "get", "map_source_comments", function (response) {
                                                    if (response.find_data !== undefined) {
                                                        for (let item of response.find_data) {
                                                            item.label = item.tag;
                                                            item.value = item.id;
                                                            instance.addOption(item);
                                                        }
                                                        /// assign before data third stage
                                                        let filter_stage = Models.filter_in_array(template_data,{stage_name:"third_stage"},true);
                                                        for (let stage of filter_stage){
                                                            let stage_params = stage.stage_params;
                                                            let stage_name = stage.stage_name;
                                                            let stage_parent = stage.stage_parent;
                                                            let stage_line_total_switch = stage.line_total;
                                                            let stage_data_show_switch = stage.data_show;
                                                            let stage_equation_name = stage.equation_name;
                                                            let stage_equation_rule = stage.equation_rule;
                                                            let selector = $("[name='stage["+stage_name+"]["+stage_parent+"][]']");
                                                            if (selector.length){
                                                                let stage_dropdown = selector.closest(".uk-input-group").find(".uk-button-dropdown");
                                                                let data_show_element = stage_dropdown.find(".data-show-switch");
                                                                let line_total_element = stage_dropdown.find(".line-total-switch");
                                                                let equation_name_element = stage_dropdown.find(".equation-name");
                                                                let equation_rule_element = stage_dropdown.find(".equation-rule");
                                                                if (Number(stage_data_show_switch)) {
                                                                    data_show_element.prop("checked",true);
                                                                }
                                                                if (Number(stage_line_total_switch)) {
                                                                    line_total_element.prop("checked",true);
                                                                }
                                                                equation_name_element.val(stage_equation_name);
                                                                /// set stage before values
                                                                let stage_selectize = selector.get(0).selectize;
                                                                for (let param of stage_params){
                                                                    stage_selectize.addItem(param);
                                                                }
                                                                // set equation rule values
                                                                if (equation_rule_element.length){
                                                                    let rule_selectize = equation_rule_element.get(0).selectize;
                                                                    let rule_options = Models.get_list_from_selectize(rule_selectize);
                                                                    for(let rule of stage_equation_rule){
                                                                        let check_exist = Models.filter_in_array(rule_options,{value:rule});
                                                                        if (!check_exist){
                                                                            rule_selectize.addOption({
                                                                                label: rule,
                                                                                value:rule
                                                                            });
                                                                        }
                                                                        rule_selectize.addItem(rule);
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                }, ["'document_comment'"]);

                                                Models.custom_selectize(".equation-rule",{
                                                    create: function(input) {
                                                        return {
                                                            value: input,
                                                            label: input
                                                        }
                                                    },
                                                });
                                                Models.custom_selectize(".columns",{
                                                    options:columns_options
                                                });

                                            },
                                            onChange:function (values) {
                                                let this_element = $(this.$input);
                                                let parent_element = this_element.closest(".uk-width-medium-1-1");
                                                let child_stage = parent_element.find(".child-stage");
                                                child_stage.empty();
                                                let params = [];
                                                let params_data = Models.get_list_from_selectize(this);
                                                let advance_selectize = this_element.closest(".uk-input-group").find(".equation-rule").get(0).selectize;
                                                if (advance_selectize !==  undefined){
                                                    advance_selectize.clearOptions();
                                                    if (values){
                                                        for (let id of values){
                                                            let filter = Models.filter_in_array(params_data,{id:id});
                                                            if (filter){
                                                                advance_selectize.addOption(filter);
                                                            }

                                                        }
                                                    }
                                                }
                                            }
                                        });
                                    }

                                }
                            }
                        });

                    }
                }

            }
        });
    });
};

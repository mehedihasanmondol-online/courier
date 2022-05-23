Models.transaction_method_selectize = function (options) {
    let default_options = {
        element:".report-type-selectize",
        default_value:null,
        onInitialize:function () {

        }
    };
    Object.assign(default_options,options);
    Models.custom_selectize(default_options.element,{
        options:[
            {
                label:"Accural (Paid and unpaid)",
                value:"accural"
            },
            {
                label:"Cash and cash equivalents",
                value:"cash_equivalent"
            },
            {
                label:"Cash only",
                value:"cash"
            },


        ],
        onInitialize:function () {
            this.setValue("accural");
            if (default_options.default_value){
                this.setValue(default_options.default_value);
            }
            default_options.onInitialize(this);
        }
    });
};

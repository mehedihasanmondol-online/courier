Models.cart_size = function () {
    let window_height = $(window).height();
    let header_height = $("#header_main").outerHeight();
    let close_tools_height = $(".cart .cart-close-tools").outerHeight();
    let heading_table_height = $(".cart .heading-table").outerHeight();
    let calculation_height = $(".cart .calculation").outerHeight();
    let hr_height = $(".cart hr").outerHeight();
    let footer_height = $(".cart-footer").outerHeight();
    footer_height = footer_height > 75 ? footer_height : 75;
    let total_other_height = header_height + close_tools_height + heading_table_height + calculation_height + hr_height + footer_height;
    let net_height = window_height - (total_other_height + header_height);
    $(".cart .pos-content .uk-overflow-container").height(net_height);
    $(".cart").css({top:header_height+"px"});

};
Models.cart_items_columns_manage = function () {
    let cart = $(".cart");
    let heading_table = cart.find(".heading-table");
    let cart_table = cart.find(".cart-table");
    let cart_table_column_1 = cart_table.find("tbody tr td:nth-of-type(1)");
    let cart_table_column_2 = cart_table.find("tbody tr td:nth-of-type(2)");
    let cart_table_column_3 = cart_table.find("tbody tr td:nth-of-type(3)");
    let cart_table_column_4 = cart_table.find("tbody tr td:nth-of-type(4)");
    let heading_table_column_1 = heading_table.find("thead tr th:nth-of-type(1)");
    let heading_table_column_2 = heading_table.find("thead tr th:nth-of-type(2)");
    let heading_table_column_3 = heading_table.find("thead tr th:nth-of-type(3)");
    let heading_table_column_4 = heading_table.find("thead tr th:nth-of-type(4)");
    heading_table_column_1.width(cart_table_column_1.width());
    heading_table_column_2.width(cart_table_column_2.width());
    heading_table_column_3.width(cart_table_column_3.width());
    heading_table_column_4.width(cart_table_column_4.width());

};

Models.add_to_cart = function ($rootScope,$scope, branch_item_id, amount = 1,replace = false,force_item_info=null,branch_item_size_id=0,branch_item_inventory_type_id=0,) {
    let item = Cookies.getJSON(branch_item_id);
    amount = Number(amount);

    let stock_ids = {
        branch_item_size_id,
        branch_item_id,
        branch_item_inventory_type_id,
    };

    if (item){
        let new_amount = 0;
        if (replace){
            new_amount = amount;
        }
        else{
            new_amount = amount+item.quantity;
        }

        /// This product info for match the stock
        let info_of_product = Models.custom_filter($scope.rows,"branch_item_id",branch_item_id);
        if (info_of_product === undefined){
            info_of_product = Models.custom_filter($scope.cart,"branch_item_id",branch_item_id);
        }

        if(info_of_product !== undefined){

            let stock = Models.stock_checker($rootScope,info_of_product,stock_ids,null,[]);

            if (new_amount > stock){
                Models.notify("Out of stock",'top-center');
                return false;

                // new_amount = Number(stock);
                $(".cart-item[data-id='"+branch_item_id+"']").find(".quantity-manager .quantity").val(new_amount);
            }
            else{
                stock = stock - new_amount;
            }

            let index = Models.index_number($scope.cart,"branch_item_id",branch_item_id);
            $scope.cart[index].quantity = new_amount;
            $scope.cart[index].branch_item_size_id = branch_item_size_id;
            $scope.cart[index].branch_item_inventory_type_id = branch_item_inventory_type_id;
            let before_info = $scope.cart[index];
        }
        Cookies.set(branch_item_id,{
            "quantity": new_amount,
            "branch_item_size_id": branch_item_size_id,
            "branch_item_inventory_type_id": branch_item_inventory_type_id,
        });
    }
    else{
        let item_info;
        if (force_item_info){
            item_info = force_item_info;
        }
        else{
            item_info = Models.custom_filter($scope.rows,"branch_item_id",branch_item_id);
        }

        let stock = Models.stock_checker($rootScope,item_info,stock_ids,null,[]);
        if (stock <= 0){
            Models.notify("Out of stock",'top-center');
            return false;
        }


        // item_info.quantity = amount;
        Cookies.set(branch_item_id,{
            "quantity": amount,
            "branch_item_size_id": branch_item_size_id,
            "branch_item_inventory_type_id": branch_item_inventory_type_id,
        });
        let new_object = Models.item_info_for_cart(item_info,1);
        new_object.branch_item_size_id = branch_item_size_id;
        new_object.branch_item_inventory_type_id = branch_item_inventory_type_id;
        $scope.cart.push(new_object);
    }
    $scope.calculate();

    // console.log(index);

};

Models.item_info_for_cart = function(item_info,amount=0){
    let new_item_info = new Object();
    Object.assign(new_item_info,item_info);
    if (amount){
        new_item_info.quantity = Number(amount);
    }
    return new_item_info;
};
Models.item_in_cart = function(item_info,$scope,$rootScope,amount=1){
    let branch_item_id = item_info.branch_item_id;
    Cookies.set(branch_item_id,{
        "quantity": amount
    });
    let new_object = item_info;
    $scope.cart.push(new_object);
    $scope.calculate();
};
Models.order_info_filter = function (order,$rootScope) {
    let order_items = order.order_items;
    let items = [];
    for(let x in order_items){
        let order_item_info = order_items[x].item_info;
        order_item_info.store_branch_item_id = order_items[x].store_branch_item_id;
        let branch_item_id = order_item_info.branch_item_id;
        let item_info = Models.custom_filter(order.items,"branch_item_id",branch_item_id);
        let merge = Models.merge(item_info,order_item_info);
        items.push(merge)
    }
    order.order_items = items;
    let order_type = order.order_type;
    if (order_type !== "pos") {
        let activate_store_id = $rootScope.basic_info.store_id;
        let store_total_info = order.total_info.stores_total[activate_store_id];
        if (store_total_info!== undefined){
            order.total_info = store_total_info;
        }

    }
    return order;
};

Models.order_total_info = function (items, extra_discount = 0) {
    let sub_total = 0;
    let total = 0;
    let vat = 0;
    let point = 0;
    let discounts = [];

    let grand_total = 0;
    let total_item = items.length;
    for (let x in items){
        let item = items[x];
        let price = item.price;
        let sale = item.sale;
        let this_vat = item.vat;
        let line_point = item.point;
        let quantity = item.quantity;

        //for gather rice grand total
        let line_total = 0;
        if (item.sale){
            line_total = item.sale*item.quantity;
        }
        else{
            line_total = item.price*item.quantity;
        }
        point += line_point;
        let line_vat = line_total*(this_vat/100);
        vat += line_vat;
        sub_total += line_total;

        if (item.sale){
            let price_line_total = item.price*item.quantity;
            let price_line_vat = price_line_total*(this_vat/100);
            let this_discount = (price_line_total+price_line_vat)-(line_total+line_vat);
            let item_in_ob = {
                "item_name": item.item_name,
                "discount": this_discount,
            };
            discounts.push(item_in_ob);
        }
    }
    total = sub_total + vat - (extra_discount);
    let object = {
        grand_total: total,
        extra_discount: extra_discount,
        sub_total: sub_total,
        vat: vat,
        point: point,
    };
    let total_item_discount = 0;
    for (let x in discounts){
        total_item_discount += discounts[x].discount;
    }
    object.total_discount = total_item_discount + extra_discount;
    object.total_item = total_item;
    object.discounts = discounts;

    return object;
};
Models.order_status_selectize = function (default_value=0,disabled=0, call_back=function () {}) {
    let order_status_list = [

        // {
        //     label: "Processing",
        //     value: "Processing",
        // },
        {
            label: "Completed",
            value: "Completed",
        },
        {
            label: "Pending",
            value: "Pending",
        },
        // {
        //     label: "Cancelled",
        //     value: "Cancelled",
        // },

    ];
    if (disabled){
        $(".order-status").addClass("uk-disabled");
    }

    Models.custom_selectize(".order-status",{
        options: order_status_list,
        onInitialize:function () {
            if (default_value){
                this.setValue(default_value);
            }
            call_back(this);
        }
    });
};
Models.point_maker = function($rootScope,object,quantity=0) {

    let point = 0;
    let item = object;
    let sale = item.sale;
    let price = item.price;
    let purchase = item.purchase;
    let rules = $rootScope.basic_info.point_rules;
    let sale_rule = Models.custom_filter(rules,"id","1");

    if (sale_rule !== undefined){
        let rule_point = sale_rule.amount;
        let exact_price = 0;
        if (sale){
            exact_price = sale;
        }
        else{
            exact_price = price;
        }
        if (quantity){
            quantity  = 1;
        }
        else{
            quantity = item.quantity;
        }
        let profit = exact_price*quantity - purchase*quantity;
        point = profit * rule_point;
    }
    else{
        point = 0
    }
    return point;

};
Models.special_items_form_data = function ($scope) {
    let special_items_form_data = [];
    let i = 0;
    $(".special-service-item").each(function () {
        let i_sl = i+1;
        let service_item = $(this);
        let special_item_info = service_item.data();
        let data_branch_item_id = special_item_info['branch_item_id'];
        if (data_branch_item_id !== "demo_item"){
            let unit_selectize = service_item.find(".document-special-service-unit").get(0).selectize;
            let unit_name = unit_selectize.getValue();
            if (data_branch_item_id !== undefined){
                let root_unit_selectize = service_item.find(".document-special-service-unit").get(0).selectize;
                let j = 0;
                service_item.find(".service-item-specification").each(function () {
                    let j_sl = j+1;
                    let specification_element = $(this);
                    let branch_item_id = specification_element.attr("data-id");
                    if (branch_item_id !== undefined){
                        let item_info = Models.filter_in_array(special_item_info.items,{branch_item_id:branch_item_id});
                        if(item_info){
                            let unit_id = 0;
                            let units = item_info.units;
                            let unit_name = root_unit_selectize.getValue();
                            if (units !== undefined){
                                let filter_unit = Models.filter_in_array(units,{unit_name:unit_name});
                                if (filter_unit){
                                    unit_id = filter_unit.id;
                                }
                                else{
                                    Models.notify(j_sl+" no. item unit not found same to  of "+i_sl+" no. row unit");
                                    return;
                                }
                            }
                            else{
                                Models.notify(j_sl+" no. item units undefined  of "+i_sl+" no. row ");
                                return;
                            }

                            let quantity = specification_element.find("[name='sp_item_quantity[]']").val();
                            quantity = Models.number_conversion(quantity,"b2e");

                            let rate = item_info.selling_price;
                            if ($scope.doc_type === "bill"){
                                rate = item_info.purchase_price;
                            }
                            let offer_price = item_info.offer_price;
                            if (Number(offer_price)){
                                rate = offer_price;
                            }
                            /// item rate convert by unit
                            if (unit_name !== ""){
                                let input_unit = Models.filter_in_array(units,{unit_name:unit_name});
                                let item_name = item_info.name;
                                if (input_unit){
                                    rate = Models.item_unit_price(rate,item_info.default_unit_id,item_info,input_unit.id);
                                }
                                else{
                                    Models.notify("Input unit info not found of "+item_name);
                                }
                            }


                            // commission
                            let commission_amount = item_info.sale_labor_cost_amount;
                            let commission_type = item_info.sale_commission_type;
                            if ($scope.doc_type === "bill"){
                                commission_amount = item_info.purchase_labor_cost_amount;
                                commission_type = item_info.purchase_commission_type;
                            }
                            if (Number(quantity)){
                                special_items_form_data = special_items_form_data.concat([
                                    {
                                        name:"rate[]",
                                        value: rate
                                    },
                                    {
                                        name:"quantity[]",
                                        value: quantity
                                    },
                                    {
                                        name:"commission[]",
                                        value: commission_amount
                                    },
                                    {
                                        name:"branch_item_id[]",
                                        value: branch_item_id
                                    },
                                    {
                                        name:"item_unit[]",
                                        value: unit_id
                                    },

                                ])
                            }


                        }
                        else{
                            Models.notify(j_sl+" no. item specification empty of "+i_sl+" no. row");
                            return;
                        }
                    }
                    else{
                        Models.notify(j_sl+" no. branch_item_id undefined of "+i_sl+" no. row");
                        return;
                    }
                    j++;

                });

            }

            i++;
        }


    });
    return special_items_form_data;
};

Models.sales_request_data_load = function ($http, $scope, $rootScope, $timeout,call_back,not_more_call_back=function () {}) {
    let data = {
        "columns": "*",
        "sql":"",
        "sql_data": {}
    };
    Object.assign(data,$scope.sales_query_data);
    let sales_collection_name = $scope.sales_collection_name;
    let sales_skip = $scope.sales_skip;
    if ($scope.sales_next_load){
        let method = "request_data_list('" + sales_collection_name + "','" + $scope.sales_limit + "','" + sales_skip + "')";

        let extra_data = Models.retrive_request_object(method);
        extra_data['query_data'] = JSON.stringify(data);
        let form_data = Models.form_data_maker("", extra_data);
        Models.$http($http, form_data, function (response, status) {
            let finds = response.data || [];
            if (finds.length) {
                for (let item of finds) {
                    /// check duplicate has been exist , but check first data length maximum 5000
                    if ($scope.sales_rows.length <= 5000){
                        if (Models.unique_checker($scope.sales_rows,item)){
                            $scope.sales_rows.push(item);
                            $scope.sales_skip += 1;
                        }
                    }
                    else{
                        $scope.sales_rows.push(item);
                        $scope.sales_skip += 1;
                    }
                }
            }
            else if($scope.sales_rows){
                not_more_call_back();
                $scope.sales_next_load = 0;
            }

            $timeout(function () {
                call_back(response, status);
            });

        });
    }

};
